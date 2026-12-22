<?php

namespace Webkul\WhatsApp\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Webkul\Admin\Services\CrmNotificationService;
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

    public function handle(WhatsAppMediaService $mediaService): void
    {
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

        $contactName = trim((string) data_get($this->value, 'contacts.0.profile.name', ''));

        $rawPayload = is_array($this->message) ? $this->message : [];
        if ($contactName !== '') {
            $rawPayload['_profile_name'] = $contactName;
        }

        $waMsg = WhatsAppMessage::create([
            'lead_id' => null,
            'person_id' => null,
            'wa_message_id' => $this->message['id'] ?? null,
            'direction' => 'inbound',
            'from_number' => $from,
            'to_number' => data_get($this->value, 'metadata.display_phone_number'),
            'type' => $type,
            'body' => $body,
            'media_url' => $mediaUrl,
            'status' => 'received',
            'raw_payload' => $rawPayload,
            'sent_at' => isset($this->message['timestamp'])
                ? date('Y-m-d H:i:s', (int) $this->message['timestamp'])
                : now(),
        ]);

        $this->recordBroadcastReply($waMsg, $from);

        CrmNotificationService::notifyWhatsAppReceived($waMsg);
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
