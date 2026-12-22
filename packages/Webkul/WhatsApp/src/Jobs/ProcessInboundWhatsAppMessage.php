<?php

namespace Webkul\WhatsApp\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Activity\Repositories\FileRepository;
use Webkul\Admin\Services\CrmNotificationService;
use Webkul\Contact\Models\Person;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\Stage;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\TypeRepository;
use Webkul\WhatsApp\Models\WhatsAppMessage;
use Webkul\WhatsApp\Services\WhatsAppMediaService;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastCampaign;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastLog;

class ProcessInboundWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 15;

    /**
     * @param  array  $message  The single message object from Meta's payload (entry.changes.value.messages[n])
     * @param  array  $value  The parent 'value' object, needed for metadata (display number) and contact profile name
     */
    public function __construct(
        protected array $message,
        protected array $value,
    ) {}

    public function handle(
        LeadRepository $leadRepository,
        PersonRepository $personRepository,
        PipelineRepository $pipelineRepository,
        WhatsAppMediaService $mediaService,
    ): void {
        $from = $this->message['from'] ?? null;

        if (! $from) {
            return;
        }

        // Idempotency guard - Meta can redeliver the same webhook event
        // on transient failures, so skip if we've already stored it.
        if (
            isset($this->message['id'])
            && WhatsAppMessage::where('wa_message_id', $this->message['id'])->exists()
        ) {
            return;
        }

        $type = $this->message['type'] ?? 'text';

        $body = match ($type) {
            'text' => data_get($this->message, 'text.body'),
            'button' => data_get($this->message, 'button.text'),
            'interactive' => data_get($this->message, 'interactive.button_reply.title')
                ?? data_get($this->message, 'interactive.list_reply.title'),
            default => null,
        };

        $mediaUrl = null;

        if (in_array($type, ['image', 'video', 'audio', 'document'], true)) {
            $mediaId = data_get($this->message, "{$type}.id");

            if ($mediaId) {
                $mediaUrl = $mediaService->fetchAndStore($mediaId, $type);
            }

            // Documents/images can carry a caption alongside the file.
            $body = $body ?? data_get($this->message, "{$type}.caption");
        }

        $contactName = data_get($this->value, 'contacts.0.profile.name');

        [$leadId, $personId] = $this->resolveContact($leadRepository, $personRepository, $pipelineRepository, $from, $contactName);

        $waMsg = WhatsAppMessage::create([
            'lead_id' => $leadId,
            'person_id' => $personId,
            'wa_message_id' => $this->message['id'] ?? null,
            'direction' => 'inbound',
            'from_number' => $from,
            'to_number' => data_get($this->value, 'metadata.display_phone_number'),
            'type' => $type,
            'body' => $body,
            'media_url' => $mediaUrl,
            'status' => 'received',
            'raw_payload' => $this->message,
            'sent_at' => isset($this->message['timestamp'])
                ? date('Y-m-d H:i:s', (int) $this->message['timestamp'])
                : now(),
        ]);

        $this->recordBroadcastReply($waMsg, $from);

        CrmNotificationService::notifyWhatsAppReceived($waMsg);

        if ($leadId) {
            // Reset agent activity cache so lead immediately reflects as Awaiting Response (Idle)
            Cache::forget('lead_activity_'.$leadId);

            // Touch the lead so updated_at reflects the latest customer interaction immediately
            Lead::where('id', $leadId)->update(['updated_at' => now()]);

            $snippet = mb_strimwidth($body ?: ($type.' attachment'), 0, 60, '...');
            $activity = app(ActivityRepository::class)->create([
                'title' => "💬 WhatsApp Message: {$snippet}",
                'type' => 'whatsapp',
                'comment' => "<strong>WhatsApp from +{$from}:</strong><br>".nl2br(e($body ?: "[{$type}]")),
                'additional' => json_encode(['wa_message_id' => $this->message['id'] ?? null, 'from' => $from]),
                'schedule_from' => now(),
                'schedule_to' => now(),
                'is_done' => 1,
                'user_id' => null,
            ]);

            if (method_exists($activity, 'leads')) {
                $activity->leads()->syncWithoutDetaching([$leadId]);
            }

            if ($personId && method_exists($activity, 'persons')) {
                $activity->persons()->syncWithoutDetaching([$personId]);
            }

            if ($mediaUrl && ! empty($activity->id)) {
                try {
                    $fileName = basename(parse_url($mediaUrl, PHP_URL_PATH) ?: 'attachment');
                    $path = app(WhatsAppMediaService::class)->getRelativePath($mediaUrl) ?: $mediaUrl;

                    app(FileRepository::class)->create([
                        'name' => $fileName,
                        'path' => $path,
                        'activity_id' => $activity->id,
                    ]);
                } catch (\Throwable $e) {
                    Log::warning('WhatsApp media activity file link skipped', ['error' => $e->getMessage()]);
                }
            }
        }
    }

    /**
     * @return array{0: int|null, 1: int|null} [leadId, personId]
     */
    protected function resolveContact(
        LeadRepository $leadRepository,
        PersonRepository $personRepository,
        PipelineRepository $pipelineRepository,
        string $waNumber,
        ?string $contactName,
    ): array {
        try {
            $cleanWaNumber = ltrim(preg_replace('/\D/', '', (string) $waNumber), '0');
            $phone10 = null;
            if (preg_match('/^(?:91)*([6-9]\d{9})$/', $cleanWaNumber, $m)) {
                $phone10 = $m[1];
            } else {
                $phone10 = strlen($cleanWaNumber) >= 10 ? substr($cleanWaNumber, -10) : $cleanWaNumber;
            }

            $wonStageIds = Stage::where('code', 'won')->pluck('id')->toArray();
            $lostStageIds = Stage::where('code', 'lost')->pluck('id')->toArray();
            $closedStageIds = array_map('intval', array_merge($wonStageIds, $lostStageIds));

            // 1. Search for existing Person by contact numbers (matching last 10 digits)
            $person = Person::where('contact_numbers', 'like', "%{$phone10}%")->first();

            // 2. If not found directly, check previous WhatsApp messages from this number
            if (! $person) {
                $prevMsg = WhatsAppMessage::where(function ($q) use ($phone10, $waNumber) {
                    $q->where('from_number', 'like', "%{$phone10}%")
                        ->orWhere('to_number', 'like', "%{$phone10}%")
                        ->orWhere('from_number', $waNumber);
                })->whereNotNull('person_id')->latest()->first();

                if ($prevMsg?->person_id) {
                    $person = Person::find($prevMsg->person_id);
                }
            }

            // 3. If person found, check if an open lead exists for this person
            if ($person) {
                $lead = Lead::where('person_id', $person->id)
                    ->where(function ($q) use ($closedStageIds) {
                        $q->whereNull('lead_pipeline_stage_id')
                            ->orWhereNotIn('lead_pipeline_stage_id', $closedStageIds);
                    })
                    ->where(function ($q) {
                        $q->whereNull('status')->orWhere('status', 1);
                    })
                    ->latest('id')
                    ->first();

                if (! $lead) {
                    $lead = Lead::where('person_id', $person->id)
                        ->whereNotIn('lead_pipeline_stage_id', $closedStageIds)
                        ->latest('id')
                        ->first();
                }

                if ($lead && ! in_array((int) $lead->lead_pipeline_stage_id, $closedStageIds, true) && empty($lead->closed_at)) {
                    return [$lead->id, $person->id];
                }
            }

            // 4. Check if an existing active Lead was already linked to this WhatsApp phone number
            $prevLeadMsg = WhatsAppMessage::where(function ($q) use ($phone10, $waNumber) {
                $q->where('from_number', 'like', "%{$phone10}%")
                    ->orWhere('to_number', 'like', "%{$phone10}%")
                    ->orWhere('from_number', $waNumber);
            })->whereNotNull('lead_id')->latest()->first();

            if ($prevLeadMsg?->lead_id) {
                $existingLead = Lead::find($prevLeadMsg->lead_id);
                if ($existingLead && ! in_array((int) $existingLead->lead_pipeline_stage_id, $closedStageIds, true) && empty($existingLead->closed_at)) {
                    return [$existingLead->id, $existingLead->person_id ?: $person?->id];
                }
            }

            $defaultUserId = null;

            if (! $person) {
                $person = $personRepository->create([
                    'name' => $contactName ?: $phone10,
                    'emails' => [],
                    'contact_numbers' => [['value' => $phone10, 'label' => 'whatsapp']],
                    'entity_type' => 'persons',
                    'user_id' => $defaultUserId,
                ]);
            }

            if (! config('whatsapp.auto_create_lead', true)) {
                return [null, $person?->id];
            }

            $pipeline = config('whatsapp.default_pipeline_id')
                ? $pipelineRepository->find(config('whatsapp.default_pipeline_id'))
                : ($pipelineRepository->findOneWhere(['name' => 'Default Pipeline'])
                    ?: $pipelineRepository->getDefaultPipeline()
                    ?: $pipelineRepository->first());

            $stageId = $pipeline?->stages()->where('name', 'like', '%new%')->first()?->id
                ?: $pipeline?->stages()->orderBy('sort_order', 'asc')->first()?->id;

            // Inherit lead_type_id if person already has a role/contact_code, otherwise leave null for triage
            $leadTypeId = null;
            if ($person && ! empty($person->contact_code)) {
                if (str_starts_with($person->contact_code, 'P_') || str_starts_with($person->contact_code, 'PARTNER_') || str_starts_with($person->contact_code, 'PTR-')) {
                    $leadTypeId = app(TypeRepository::class)->findOneWhere(['name' => 'Partner'])?->id
                        ?: app(TypeRepository::class)->findOneWhere([['name', 'like', '%partner%']])?->id;
                } elseif (str_starts_with($person->contact_code, 'C_') || str_starts_with($person->contact_code, 'CUSTOMER_')) {
                    $leadTypeId = app(TypeRepository::class)->findOneWhere(['name' => 'Customer'])?->id
                        ?: app(TypeRepository::class)->findOneWhere(['name' => 'New Business'])?->id;
                }
            }

            $displayContact = $contactName ?: ($person->name ?: $phone10);

            $lead = $leadRepository->create([
                'title' => 'WhatsApp Lead - '.$displayContact,
                'description' => 'Incoming WhatsApp inquiry from '.$phone10,
                'lead_source_id' => $this->resolveSourceId(),
                'lead_pipeline_id' => $pipeline?->id,
                'lead_pipeline_stage_id' => $stageId,
                'lead_type_id' => $leadTypeId,
                'person_id' => $person->id,
                'user_id' => null,
                'entity_type' => 'leads',
                'status' => 1,
            ]);

            return [$lead->id, $person->id];
        } catch (\Throwable $e) {
            Log::error('Inbound WhatsApp resolveContact error: '.$e->getMessage(), [
                'waNumber' => $waNumber,
            ]);

            return [null, $person?->id ?? null];
        }
    }

    protected function resolveSourceId(): ?int
    {
        return DB::table('lead_sources')
            ->where('name', 'like', '%WhatsApp%')
            ->value('id') ?? DB::table('lead_sources')->value('id');
    }

    /**
     * Attribute an inbound WhatsApp message to its originating broadcast log
     * using Meta's quoted context ID or a 7-day phone fallback.
     */
    protected function recordBroadcastReply(WhatsAppMessage $waMsg, string $from): void
    {
        try {
            if (! Schema::hasTable('whatsapp_broadcast_logs') || ! Schema::hasColumn('whatsapp_broadcast_logs', 'replied_at')) {
                return;
            }

            $broadcastLog = null;
            $contextId = data_get($this->message, 'context.id');

            if (is_string($contextId) && $contextId !== '') {
                $broadcastLog = WhatsAppBroadcastLog::where('wa_message_id', $contextId)->first();
            }

            if (! $broadcastLog) {
                $digits = preg_replace('/\D+/', '', $from);
                $phone10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;

                if ($phone10 !== '') {
                    $broadcastLog = WhatsAppBroadcastLog::query()
                        ->whereIn('status', ['sent', 'delivered', 'read'])
                        ->whereRaw("RIGHT(REPLACE(REPLACE(REPLACE(mobile_number, '+', ''), ' ', ''), '-', ''), 10) = ?", [$phone10])
                        ->whereRaw('COALESCE(sent_at, created_at) >= ?', [now()->subDays(7)])
                        ->orderByRaw('COALESCE(sent_at, created_at) DESC')
                        ->orderByDesc('id')
                        ->first();
                }
            }

            if (! $broadcastLog || $broadcastLog->replied_at !== null) {
                return;
            }

            $updates = ['replied_at' => $waMsg->sent_at ?? now()];

            if (Schema::hasColumn('whatsapp_broadcast_logs', 'reply_message_id')) {
                $updates['reply_message_id'] = $waMsg->wa_message_id ?: (string) $waMsg->id;
            }

            $broadcastLog->update($updates);

            if (Schema::hasColumn('whatsapp_broadcast_campaigns', 'replied_count')) {
                WhatsAppBroadcastCampaign::where('id', $broadcastLog->campaign_id)->update([
                    'replied_count' => WhatsAppBroadcastLog::where('campaign_id', $broadcastLog->campaign_id)
                        ->whereNotNull('replied_at')
                        ->count(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to attribute broadcast reply: '.$e->getMessage());
        }
    }
}
