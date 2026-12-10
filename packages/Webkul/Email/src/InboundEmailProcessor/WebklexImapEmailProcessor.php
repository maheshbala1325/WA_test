<?php

namespace Webkul\Email\InboundEmailProcessor;

use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Webklex\IMAP\Facades\Client;
use Webklex\IMAP\Support\FolderCollection;
use Webklex\PHPIMAP\Message;
use Webkul\Admin\Services\CrmNotificationService;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Email\Enums\SupportedFolderEnum;
use Webkul\Email\InboundEmailProcessor\Contracts\InboundEmailProcessor;
use Webkul\Email\Repositories\AttachmentRepository;
use Webkul\Email\Repositories\EmailRepository;
use Webkul\Lead\Models\Stage;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\SourceRepository;
use Webkul\Lead\Repositories\TypeRepository;

class WebklexImapEmailProcessor implements InboundEmailProcessor
{
    /**
     * The IMAP client instance.
     */
    protected $client;

    /**
     * Create a new repository instance.
     *
     * @return void
     */
    public function __construct(
        protected EmailRepository $emailRepository,
        protected AttachmentRepository $attachmentRepository
    ) {
        try {
            $this->client = Client::make($this->getDefaultConfigs());
        } catch (\Throwable $e) {
            Log::warning('IMAP client instantiation skipped: '.$e->getMessage());
        }
    }

    /**
     * Ensure IMAP client is connected.
     */
    protected function ensureConnected(): void
    {
        try {
            if (! $this->client->isConnected()) {
                $this->client->connect();
            }
        } catch (\Throwable $e) {
            Log::warning('IMAP connection failed: '.$e->getMessage());
        }
    }

    /**
     * Close the connection.
     */
    public function __destruct()
    {
        try {
            if ($this->client && $this->client->isConnected()) {
                $this->client->disconnect();
            }
        } catch (\Throwable) {
            // Safe teardown
        }
    }

    /**
     * Process messages from all folders.
     */
    public function processMessagesFromAllFolders()
    {
        @ini_set('memory_limit', '512M');

        try {
            $this->ensureConnected();

            if (! $this->client || ! $this->client->isConnected()) {
                return;
            }

            // Target INBOX directly for fast, low-memory processing
            $inboxFolder = null;
            try {
                $inboxFolder = $this->client->getFolder('INBOX') ?: $this->client->getFolder('inbox');
            } catch (\Throwable) {
                // If direct getFolder fails, search folders
            }

            if ($inboxFolder) {
                $this->processSingleFolder($inboxFolder);
            } else {
                $rootFolders = $this->client->getFolders();
                $this->processMessagesFromLeafFolders($rootFolders);
            }
        } catch (\Exception $e) {
            Log::error('IMAP Processing Error: '.$e->getMessage());
        }
    }

    /**
     * Process a single folder safely with a tight memory footprint.
     *
     * @param  mixed  $folder
     */
    protected function processSingleFolder($folder): void
    {
        try {
            // First check for UNSEEN (unread/new) messages
            $messages = $folder->query()
                ->unseen()
                ->setFetchOrderDesc()
                ->setFetchBody(true)
                ->limit(10)
                ->get();

            // If no unseen messages found, check newest 5 messages as fallback
            if ($messages->isEmpty()) {
                $messages = $folder->query()
                    ->all()
                    ->setFetchOrderDesc()
                    ->setFetchBody(true)
                    ->limit(5)
                    ->get();
            }

            foreach ($messages as $message) {
                try {
                    $this->processMessage($message);
                } catch (\Throwable $e) {
                    Log::warning('Error processing IMAP message: '.$e->getMessage());
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Error fetching IMAP folder '.($folder->name ?? 'unknown').': '.$e->getMessage());
        }
    }

    /**
     * Process the inbound email.
     *
     * @param  ?Message  $message
     */
    public function processMessage($message = null): void
    {
        if (! $message) {
            return;
        }

        $attributes = $message->getAttributes();

        $rawMessageId = $attributes['message_id']?->first() ?: (string) $message->getMessageId();
        if (empty($rawMessageId)) {
            $rawMessageId = $message->getUid().'@'.(config('mail.domain') ?: 'kaditinnovations.com');
        }
        $messageId = trim((string) $rawMessageId, '<>');

        // Check if message already exists in database
        $existing = $this->emailRepository->findOneWhere(['message_id' => $messageId])
            ?: $this->emailRepository->findOneWhere(['message_id' => '<'.$messageId.'>'])
            ?: $this->emailRepository->findOneWhere(['unique_id' => $messageId]);

        if ($existing) {
            return;
        }

        $fromObj = $attributes['from']?->first() ?: ($message->getFrom() ? $message->getFrom()->first() : null);
        $fromEmail = $fromObj ? (string) ($fromObj->mail ?? '') : '';
        $fromName = $fromObj ? (string) ($fromObj->personal ?: $fromEmail) : '';

        $rawSubject = $attributes['subject']?->first() ?: (string) $message->getSubject();
        $subject = (string) ($rawSubject ?: 'No Subject');

        $htmlBody = $message->getHTMLBody() ?: ($message->bodies['html'] ?? '');
        $textBody = $message->getTextBody() ?: ($message->bodies['text'] ?? '');
        $body = ! empty($htmlBody) ? $htmlBody : (! empty($textBody) ? $textBody : '');

        // Find parent email by in_reply_to or references
        $email = null;
        if (isset($attributes['in_reply_to'])) {
            $inReplyTo = (string) $attributes['in_reply_to']->first();
            $cleanInReplyTo = trim($inReplyTo, '<>');

            $email = $this->emailRepository->findOneWhere(['message_id' => $cleanInReplyTo])
                ?: $this->emailRepository->findOneWhere(['message_id' => '<'.$cleanInReplyTo.'>'])
                ?: $this->emailRepository->findOneWhere([['reference_ids', 'like', '%'.$cleanInReplyTo.'%']]);
        }

        $references = [$messageId];

        if (! $email && isset($attributes['references'])) {
            array_push($references, ...$attributes['references']->all());

            foreach ($references as $reference) {
                $cleanRef = trim((string) $reference, '<>');
                if ($email = $this->emailRepository->findOneWhere(['message_id' => $cleanRef])
                    ?: $this->emailRepository->findOneWhere(['message_id' => '<'.$cleanRef.'>'])
                    ?: $this->emailRepository->findOneWhere([['reference_ids', 'like', '%'.$cleanRef.'%']])) {
                    break;
                }
            }
        }

        // If not found yet, match by base subject (e.g. "Re: test" -> "test")
        if (! $email && str_starts_with(strtolower($subject), 're:')) {
            $baseSubject = trim(substr($subject, 3));
            $email = $this->emailRepository->findOneWhere([
                'subject' => $baseSubject,
            ]);
        }

        /**
         * Maps the folder name to the supported folder in our application.
         */
        $rawFolderName = strtolower((string) ($message->getFolder()?->name ?? 'inbox'));
        $folderName = match (true) {
            str_contains($rawFolderName, 'inbox') => SupportedFolderEnum::INBOX->value,
            str_contains($rawFolderName, 'important') => SupportedFolderEnum::IMPORTANT->value,
            str_contains($rawFolderName, 'starred') => SupportedFolderEnum::STARRED->value,
            str_contains($rawFolderName, 'draft') => SupportedFolderEnum::DRAFT->value,
            str_contains($rawFolderName, 'sent') => SupportedFolderEnum::SENT->value,
            str_contains($rawFolderName, 'trash') || str_contains($rawFolderName, 'bin') => SupportedFolderEnum::TRASH->value,
            default => SupportedFolderEnum::INBOX->value,
        };

        $parentEmail = null;
        $leadId = null;

        if ($email) {
            $existingFolders = is_array($email->folders) ? $email->folders : (json_decode($email->folders, true) ?: []);
            $parentEmail = $this->emailRepository->update([
                'folders' => array_values(array_unique(array_merge($existingFolders, [SupportedFolderEnum::INBOX->value]))),
                'reference_ids' => array_values(array_unique(array_merge($email->reference_ids ?? [], $references))),
            ], $email->id);

            $leadId = $parentEmail?->lead_id;

            // If the parent email's lead is closed (won or lost), re-route to the person's active open lead
            if ($leadId) {
                $parentLead = app(LeadRepository::class)->find($leadId);
                $wonStageIds = Stage::where('code', 'won')->pluck('id')->toArray();
                $lostStageIds = Stage::where('code', 'lost')->pluck('id')->toArray();
                $closedStageIds = array_map('intval', array_merge($wonStageIds, $lostStageIds));

                if ($parentLead && (in_array((int) $parentLead->lead_pipeline_stage_id, $closedStageIds, true) || ! empty($parentLead->closed_at))) {
                    $activeLead = null;
                    if ($parentLead->person_id) {
                        $activeLead = app(LeadRepository::class)->findWhere([
                            'person_id' => $parentLead->person_id,
                        ])->whereNotIn('lead_pipeline_stage_id', $closedStageIds)->sortByDesc('id')->first();
                    }

                    if ($activeLead) {
                        $leadId = $activeLead->id;
                    }
                }
            }
        }

        // If leadId is still not found, search Contact Person by email
        if (! $leadId && ! empty($fromEmail)) {
            $person = app(PersonRepository::class)->findOneWhere([
                ['emails', 'like', '%"'.$fromEmail.'"%'],
            ]) ?: app(PersonRepository::class)->findOneWhere([
                ['emails', 'like', '%'.$fromEmail.'%'],
            ]);

            if ($person) {
                $wonStageIds = Stage::where('code', 'won')->pluck('id')->toArray();
                $lostStageIds = Stage::where('code', 'lost')->pluck('id')->toArray();
                $closedStageIds = array_merge($wonStageIds, $lostStageIds);

                $lead = app(LeadRepository::class)->findWhere([
                    'person_id' => $person->id,
                ])->whereNotIn('lead_pipeline_stage_id', $closedStageIds)->sortByDesc('id')->first();
                $leadId = $lead?->id;
            }

            // If no existing active lead found across all pipelines, create a new lead in Default Pipeline -> New stage
            if (! $leadId) {
                try {
                    $pipeline = app(PipelineRepository::class)->findOneWhere(['name' => 'Default Pipeline'])
                        ?: app(PipelineRepository::class)->getDefaultPipeline()
                        ?: app(PipelineRepository::class)->first();

                    $stage = $pipeline?->stages()->where('name', 'like', '%new%')->first()
                        ?: $pipeline?->stages()->orderBy('sort_order', 'asc')->first()
                        ?: $pipeline?->stages()->first();

                    $displayName = ! empty($fromName) ? $fromName : $fromEmail;
                    $leadTitle = ! empty($subject) && $subject !== 'No Subject' ? $subject : $displayName;

                    $leadSource = app(SourceRepository::class)->findOneWhere(['name' => 'Email'])
                        ?: app(SourceRepository::class)->first();

                    $defaultUserId = null;

                    if (! $person) {
                        $person = app(PersonRepository::class)->create([
                            'entity_type' => 'persons',
                            'user_id' => $defaultUserId,
                            'name' => $displayName,
                            'emails' => [
                                ['value' => $fromEmail, 'label' => 'work'],
                            ],
                        ]);
                    }

                    // Detect partner intent or role
                    $subjectLower = strtolower($subject ?? '');
                    $bodyLower = strtolower(is_string($body) ? $body : '');
                    $isPartner = ($person && ! empty($person->contact_code) && (
                        str_starts_with($person->contact_code, 'P_') ||
                        str_starts_with($person->contact_code, 'PARTNER_') ||
                        str_starts_with($person->contact_code, 'PTR-')
                    )) || (
                        str_contains($subjectLower, 'partner') ||
                        str_contains($subjectLower, 'partnership') ||
                        str_contains($subjectLower, 'channel partner') ||
                        str_contains($bodyLower, 'partnership') ||
                        str_contains($bodyLower, 'partner registration')
                    );

                    $leadTypeId = null;
                    if ($isPartner) {
                        $leadTypeId = app(TypeRepository::class)->findOneWhere(['name' => 'Partner'])?->id
                            ?: app(TypeRepository::class)->findOneWhere([['name', 'like', '%partner%']])?->id;

                        // Route to Partners Onboarding pipeline if available
                        $partnerPipeline = app(PipelineRepository::class)->find(7)
                            ?: app(PipelineRepository::class)->findOneWhere(['name' => 'Partners Onboarding'])
                            ?: app(PipelineRepository::class)->findOneWhere([['name', 'like', '%partner%']]);

                        if ($partnerPipeline) {
                            $pipeline = $partnerPipeline;
                            $stage = $pipeline->stages()->where('code', 'new')->first()
                                ?: $pipeline->stages()->where('name', 'like', '%new%')->first()
                                ?: $pipeline->stages()->orderBy('sort_order', 'asc')->first()
                                ?: $pipeline->stages()->first();
                        }
                    } elseif ($person && ! empty($person->contact_code) && (str_starts_with($person->contact_code, 'C_') || str_starts_with($person->contact_code, 'CUSTOMER_'))) {
                        $leadTypeId = app(TypeRepository::class)->findOneWhere(['name' => 'Customer'])?->id
                            ?: app(TypeRepository::class)->findOneWhere(['name' => 'New Business'])?->id;
                    }

                    $cleanDescription = $body;
                    if (is_string($cleanDescription) && str_contains($cleanDescription, '<') && str_contains($cleanDescription, '>')) {
                        $cleanDescription = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>'], "\n", $cleanDescription)));
                    }

                    $newLead = app(LeadRepository::class)->create([
                        'title' => $leadTitle,
                        'description' => $cleanDescription,
                        'lead_pipeline_id' => $pipeline?->id,
                        'lead_pipeline_stage_id' => $stage?->id,
                        'lead_source_id' => $leadSource?->id,
                        'lead_type_id' => $leadTypeId,
                        'person_id' => $person->id,
                        'user_id' => null,
                        'entity_type' => 'leads',
                        'status' => 1,
                    ]);

                    $leadId = $newLead?->id;

                    if ($newLead) {
                        Event::dispatch('lead.create.after', $newLead);
                    }
                } catch (\Throwable $e) {
                    Log::error('Auto lead creation from inbound email failed: '.$e->getMessage(), [
                        'from' => $fromEmail,
                        'subject' => $subject,
                    ]);
                }
            }
        }

        $email = $this->emailRepository->create([
            'from' => $fromEmail,
            'subject' => $subject,
            'name' => $fromName,
            'reply' => $body,
            'is_read' => (int) $message->flags()->has('seen'),
            'folders' => array_values(array_unique([$folderName, SupportedFolderEnum::INBOX->value])),
            'reply_to' => $this->getEmailsByAttributeCode($attributes, 'to'),
            'cc' => $this->getEmailsByAttributeCode($attributes, 'cc'),
            'bcc' => $this->getEmailsByAttributeCode($attributes, 'bcc'),
            'source' => 'email',
            'user_type' => 'person',
            'unique_id' => $messageId,
            'message_id' => $messageId,
            'reference_ids' => $references,
            'created_at' => $this->convertToDesiredTimezone($message->getDate() ? $message->getDate()->toDate() : now()),
            'parent_id' => $parentEmail?->id,
            'lead_id' => $leadId,
        ]);

        CrmNotificationService::notifyEmailReceived($email);

        if ($message->hasAttachments()) {
            $this->attachmentRepository->uploadAttachments($email, [
                'source' => 'email',
                'attachments' => $message->getAttachments(),
            ]);
        }
    }

    /**
     * Process the messages from all folders.
     *
     * @param  FolderCollection  $rootFoldersCollection
     */
    protected function processMessagesFromLeafFolders($rootFoldersCollection = null): void
    {
        $rootFoldersCollection->each(function ($folder) {
            if (! $folder->children->isEmpty()) {
                $this->processMessagesFromLeafFolders($folder->children);

                return;
            }

            $folderLower = strtolower((string) $folder->name);
            if (str_contains($folderLower, 'all mail') || str_contains($folderLower, 'spam') || str_contains($folderLower, 'trash') || str_contains($folderLower, 'bin')) {
                return;
            }

            try {
                // Fetch unseen messages with body in single query
                $messages = $folder->query()
                    ->unseen()
                    ->setFetchOrderDesc()
                    ->setFetchBody(true)
                    ->limit(10)
                    ->get();

                if ($messages->isEmpty()) {
                    $messages = $folder->query()
                        ->all()
                        ->setFetchOrderDesc()
                        ->setFetchBody(true)
                        ->limit(5)
                        ->get();
                }

                $messages->each(function ($message) {
                    try {
                        $this->processMessage($message);
                    } catch (\Throwable $e) {
                        Log::warning('Error processing IMAP message: '.$e->getMessage());
                    }
                });
            } catch (\Throwable $e) {
                Log::warning('Error fetching IMAP folder '.$folder->name.': '.$e->getMessage());
            }
        });
    }

    /**
     * Get the emails by the attribute code.
     */
    protected function getEmailsByAttributeCode(array $attributes, string $attributeCode): array
    {
        $emails = [];

        if (isset($attributes[$attributeCode])) {
            $emails = collect($attributes[$attributeCode]->all())->map(fn ($attribute) => $attribute->mail)->toArray();
        }

        return $emails;
    }

    /**
     * Convert the date to the desired timezone.
     *
     * @param  Carbon  $carbonDate
     * @param  ?string  $targetTimezone
     */
    protected function convertToDesiredTimezone($carbonDate, $targetTimezone = null)
    {
        $targetTimezone = $targetTimezone ?: config('app.timezone');

        return $carbonDate->clone()->setTimezone($targetTimezone);
    }

    /**
     * Get the default configurations.
     */
    protected function getDefaultConfigs(): array
    {
        $defaultConfig = config('imap.accounts.default') ?: [
            'host' => 'imap.gmail.com',
            'port' => 993,
            'protocol' => 'imap',
            'encryption' => 'ssl',
            'validate_cert' => true,
            'username' => '',
            'password' => '',
            'authentication' => null,
        ];

        try {
            $defaultConfig['host'] = core()->getConfigData('email.imap.account.host') ?: ($defaultConfig['host'] ?? 'imap.gmail.com');
            $defaultConfig['port'] = core()->getConfigData('email.imap.account.port') ?: ($defaultConfig['port'] ?? 993);
            $defaultConfig['encryption'] = core()->getConfigData('email.imap.account.encryption') ?: ($defaultConfig['encryption'] ?? 'ssl');
            $defaultConfig['validate_cert'] = (bool) (core()->getConfigData('email.imap.account.validate_cert') ?? true);
            $defaultConfig['username'] = core()->getConfigData('email.imap.account.username') ?: ($defaultConfig['username'] ?? '');
            $defaultConfig['password'] = core()->getConfigData('email.imap.account.password') ?: ($defaultConfig['password'] ?? '');
        } catch (\Throwable) {
            // Safe fallback if database is loading
        }

        return $defaultConfig;
    }
}
