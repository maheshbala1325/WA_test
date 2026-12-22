<?php

namespace Webkul\Admin\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Webkul\Admin\Models\CrmNotification;
use Webkul\Email\Models\Email;
use Webkul\Lead\Contracts\Lead;
use Webkul\User\Models\Group;
use Webkul\User\Models\User;
use Webkul\WhatsApp\Models\WhatsAppMessage;

class CrmNotificationService
{
    /**
     * Extract normalized 10-digit WhatsApp phone key from a notification redirect URL.
     */
    public static function extractWhatsAppPhoneKey(?string $redirectUrl): ?string
    {
        if (! $redirectUrl) {
            return null;
        }

        $query = parse_url($redirectUrl, PHP_URL_QUERY);
        if (! $query) {
            return null;
        }

        parse_str($query, $params);
        $rawPhone = isset($params['phone']) ? (string) $params['phone'] : '';
        $digits = preg_replace('/\D+/', '', $rawPhone);

        if ($digits === '') {
            return null;
        }

        return strlen($digits) >= 10 ? substr($digits, -10) : $digits;
    }

    /**
     * Build a stable grouping key for WhatsApp notifications per customer.
     */
    public static function whatsappGroupKey(?string $redirectUrl, ?string $title = null): string
    {
        $phoneKey = self::extractWhatsAppPhoneKey($redirectUrl);
        if ($phoneKey !== null) {
            return 'phone:'.$phoneKey;
        }

        if ($redirectUrl) {
            return 'url:'.$redirectUrl;
        }

        return 'title:'.strtolower(trim((string) $title));
    }

    /**
     * Store or update a notification (with de-duplication: only 1 unread notification per lead/record).
     */
    protected static function pushNotification(
        int $userId,
        string $type,
        string $title,
        ?string $message,
        ?string $source,
        ?string $relatedType,
        ?int $relatedId,
        ?string $redirectUrl
    ): void {
        if ($redirectUrl) {
            $parsedPath = parse_url($redirectUrl, PHP_URL_PATH);
            if ($parsedPath) {
                $parsedQuery = parse_url($redirectUrl, PHP_URL_QUERY);
                $redirectUrl = $parsedPath.($parsedQuery ? '?'.$parsedQuery : '');
            }
        }

        $existing = null;
        $matching = collect();
        $extraDuplicateIds = [];

        if ($type === 'whatsapp_received') {
            $targetKey = self::whatsappGroupKey($redirectUrl, $title);

            $candidates = CrmNotification::where('user_id', $userId)
                ->where('type', 'whatsapp_received')
                ->where('is_read', false)
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get();

            $matching = $candidates
                ->filter(fn (CrmNotification $row) => self::whatsappGroupKey($row->redirect_url, $row->title) === $targetKey)
                ->values();

            if ($matching->isNotEmpty()) {
                $existing = $matching->first();
                $extraDuplicateIds = $matching->slice(1)->pluck('id')->all();
            }
        } elseif ($relatedType && $relatedId) {
            $existing = CrmNotification::where('user_id', $userId)
                ->where('related_type', $relatedType)
                ->where('related_id', $relatedId)
                ->where('is_read', false)
                ->first();
        } else {
            $existing = CrmNotification::where('user_id', $userId)
                ->where('type', $type)
                ->where('title', $title)
                ->where('is_read', false)
                ->first();
        }

        // If an unread notification already exists for this user and lead/sender, increment count and bump to top
        if ($existing) {
            $existingCount = $matching->isNotEmpty()
                ? $matching->sum(fn (CrmNotification $row) => (int) ($row->message_count ?: 1))
                : (int) ($existing->message_count ?: 1);

            $count = $existingCount + 1;

            $existing->type = $type;
            $existing->title = $title;
            $existing->message = $message;
            $existing->message_count = $count;
            $existing->source = $source;
            $existing->related_type = $relatedType ?: $existing->related_type;
            $existing->related_id = $relatedId ?: $existing->related_id;
            $existing->redirect_url = $redirectUrl ?: $existing->redirect_url;
            $existing->is_read = false;
            $existing->read_at = null;
            $existing->created_at = now();
            $existing->updated_at = now();
            $existing->save();

            if (! empty($extraDuplicateIds)) {
                CrmNotification::whereIn('id', $extraDuplicateIds)->delete();
            }

            return;
        }

        // Otherwise, create a new unread notification
        CrmNotification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'message_count' => 1,
            'source' => $source,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'redirect_url' => $redirectUrl,
            'is_read' => false,
        ]);
    }

    /**
     * Send lead creation notification (for new leads or web form updates on existing leads).
     */
    public static function notifyLeadCreated(Lead $lead, string $source = 'Manual'): void
    {
        try {
            $userIds = self::getTargetUserIds($lead);

            $personName = $lead->person?->name;
            $title = 'Lead: '.($personName ?: ($lead->title ?: 'Lead #'.$lead->id));
            $message = 'Inquiry received from '.$source.($lead->title ? ' — '.$lead->title : '');
            $redirectUrl = route('admin.leads.view', $lead->id, false);

            foreach ($userIds as $userId) {
                self::pushNotification(
                    $userId,
                    'lead_created',
                    $title,
                    $message,
                    $source,
                    'lead',
                    $lead->id,
                    $redirectUrl
                );
            }
        } catch (\Throwable $e) {
            Log::warning('CrmNotificationService::notifyLeadCreated error: '.$e->getMessage());
        }
    }

    /**
     * Send lead enquiry notification (for new scheme or service enquiries on existing leads).
     */
    public static function notifyLeadEnquiryReceived(Lead $lead, mixed $enquiry = null, string $source = 'Web Form', ?string $customMessage = null): void
    {
        try {
            $userIds = self::getTargetUserIds($lead);

            $personName = $lead->person?->name;
            $schemeName = $enquiry?->scheme_name ?: ($enquiry?->scheme_id ?: $enquiry?->service_name);
            $title = 'Lead: '.($personName ?: ($lead->title ?: 'Lead #'.$lead->id));

            if ($schemeName && $customMessage) {
                $message = "Enquiry for '{$schemeName}' ({$source}): {$customMessage}";
            } elseif ($schemeName) {
                $message = "Enquiry for '{$schemeName}' received from {$source}.";
            } elseif ($customMessage) {
                $message = "Enquiry received from {$source}: {$customMessage}";
            } else {
                $message = 'Inquiry received from '.$source.($lead->title ? ' — '.$lead->title : '');
            }

            $redirectUrl = route('admin.leads.view', $lead->id, false);

            foreach ($userIds as $userId) {
                self::pushNotification(
                    $userId,
                    'lead_enquiry_received',
                    $title,
                    $message,
                    $source,
                    'lead',
                    $lead->id,
                    $redirectUrl
                );
            }
        } catch (\Throwable $e) {
            Log::warning('CrmNotificationService::notifyLeadEnquiryReceived error: '.$e->getMessage());
        }
    }

    /**
     * Send lead assignment notification.
     */
    public static function notifyLeadAssigned(Lead $lead, ?User $assignedBy = null): void
    {
        try {
            if (! $lead->user_id) {
                return;
            }

            $userIds = self::getTargetUserIds($lead);

            $personName = $lead->person?->name;
            $title = 'Lead Assigned: '.($personName ?: ($lead->title ?: 'Lead #'.$lead->id));
            $byText = $assignedBy ? $assignedBy->name : 'Admin';
            $message = $byText.' assigned this lead to your group/owner.';
            $redirectUrl = route('admin.leads.view', $lead->id, false);

            foreach ($userIds as $userId) {
                self::pushNotification(
                    $userId,
                    'lead_assigned',
                    $title,
                    $message,
                    'CRM Assignment',
                    'lead',
                    $lead->id,
                    $redirectUrl
                );
            }
        } catch (\Throwable $e) {
            Log::warning('CrmNotificationService::notifyLeadAssigned error: '.$e->getMessage());
        }
    }

    /**
     * Send bulk lead assignment notification (1 single consolidated notification for N leads).
     */
    public static function notifyBulkLeadsAssigned(int $assigneeUserId, int $leadCount, ?User $assignedBy = null, ?int $pipelineId = null, ?string $pipelineName = null): void
    {
        try {
            if ($leadCount <= 0 || ! $assigneeUserId) {
                return;
            }

            $byText = $assignedBy ? $assignedBy->name : 'Admin';
            $isSelf = $assignedBy && (int) $assignedBy->id === (int) $assigneeUserId;
            $pipelineLabel = $pipelineName ? " ({$pipelineName})" : '';

            if ($isSelf) {
                $title = "Claimed {$leadCount} Leads{$pipelineLabel}";
                $message = "You have successfully assigned {$leadCount} leads to yourself.";
            } else {
                $title = "{$leadCount} Leads Assigned to You{$pipelineLabel}";
                $message = "{$byText} assigned {$leadCount} leads to you.";
            }

            $queryParams = [
                'view_type' => 'table',
                'pipeline_id' => $pipelineId ?: 'all',
            ];

            $redirectUrl = route('admin.leads.index', $queryParams, false);

            self::pushNotification(
                $assigneeUserId,
                'bulk_leads_assigned',
                $title,
                $message,
                'CRM Assignment',
                'bulk_lead_assignment',
                $pipelineId,
                $redirectUrl
            );
        } catch (\Throwable $e) {
            Log::warning('CrmNotificationService::notifyBulkLeadsAssigned error: '.$e->getMessage());
        }
    }

    /**
     * Send bulk contacts assignment consolidated notification to the assignee user.
     */
    public static function notifyBulkContactsAssigned(
        int $assigneeUserId,
        int $assignedCount,
        ?User $assignedBy = null
    ): void {
        try {
            $title = $assignedCount === 1
                ? '1 Contact Assigned to You'
                : "{$assignedCount} Contacts Assigned to You";

            $byText = $assignedBy ? ' by '.$assignedBy->name : '';
            $message = "You have been assigned {$assignedCount} contact(s){$byText}.";

            $redirectUrl = route('admin.contacts.persons.index', [], false);

            self::pushNotification(
                $assigneeUserId,
                'bulk_contacts_assigned',
                $title,
                $message,
                'CRM Assignment',
                'bulk_contact_assignment',
                $assigneeUserId,
                $redirectUrl
            );
        } catch (\Throwable $e) {
            Log::warning('CrmNotificationService::notifyBulkContactsAssigned error: '.$e->getMessage());
        }
    }

    /**
     * Send lead branch transfer / assignment group notification.
     */
    public static function notifyLeadTransferredToBranch(Lead $lead, Group $targetGroup, ?User $transferredBy = null): void
    {
        try {
            $groupUserIds = DB::table('user_groups')
                ->where('group_id', $targetGroup->id)
                ->pluck('user_id')
                ->toArray();

            if (empty($groupUserIds)) {
                return;
            }

            // Exclude the agent who made the transfer
            if ($transferredBy) {
                $groupUserIds = array_diff($groupUserIds, [$transferredBy->id]);
            }

            $personName = $lead->person?->name;
            $title = 'Branch Transfer: '.($personName ?: ($lead->title ?: 'Lead #'.$lead->id));
            $byText = $transferredBy ? $transferredBy->name : 'Agent';
            $message = $byText.' transferred this lead to '.$targetGroup->name.' Branch. Open to take over.';
            $redirectUrl = route('admin.leads.view', $lead->id, false);

            foreach ($groupUserIds as $userId) {
                self::pushNotification(
                    $userId,
                    'lead_branch_transfer',
                    $title,
                    $message,
                    'Branch Routing',
                    'lead',
                    $lead->id,
                    $redirectUrl
                );
            }
        } catch (\Throwable $e) {
            Log::warning('CrmNotificationService::notifyLeadTransferredToBranch error: '.$e->getMessage());
        }
    }

    /**
     * Send WhatsApp inbound message notification (for new or existing leads in any pipeline).
     */
    public static function notifyWhatsAppReceived(WhatsAppMessage $message): void
    {
        try {
            $userIds = self::getTargetUserIds(null);

            $digits = preg_replace('/\D+/', '', (string) $message->from_number);
            $phone10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;

            $customerName = null;
            if ($phone10 !== '' && \Illuminate\Support\Facades\Schema::hasTable('customers')) {
                $customerName = \Illuminate\Support\Facades\DB::table('customers')
                    ->whereRaw("RIGHT(REPLACE(REPLACE(REPLACE(mobile_number, '+', ''), ' ', ''), '-', ''), 10) = ?", [$phone10])
                    ->value('name');
            }

            $profileName = is_array($message->raw_payload)
                ? trim((string) (data_get($message->raw_payload, '_profile_name') ?? data_get($message->raw_payload, 'contacts.0.profile.name') ?? ''))
                : '';

            $senderName = $customerName ?: ($profileName !== '' ? $profileName : $message->from_number);
            $title = 'WhatsApp: '.$senderName;
            $bodySnippet = $message->body
                ? (strlen($message->body) > 65 ? substr($message->body, 0, 62).'...' : $message->body)
                : 'New WhatsApp message received';

            $redirectUrl = route('admin.whatsapp.index', ['phone' => $message->from_number], false);

            foreach ($userIds as $userId) {
                self::pushNotification(
                    $userId,
                    'whatsapp_received',
                    $title,
                    $bodySnippet,
                    'WhatsApp',
                    'whatsapp_message',
                    $message->id,
                    $redirectUrl
                );
            }
        } catch (\Throwable $e) {
            Log::warning('CrmNotificationService::notifyWhatsAppReceived error: '.$e->getMessage());
        }
    }

    /**
     * Send Inbound Email notification (for new or existing leads in any pipeline).
     */
    public static function notifyEmailReceived(Email $email): void
    {
        try {
            $lead = $email->lead;
            $userIds = self::getTargetUserIds($lead);

            $sender = $email->name ?: ($email->from ?: 'Sender');
            $title = 'Email: '.($email->subject ?: 'Inbound Email');
            $message = 'From '.$sender.($lead ? ' ('.($lead->person?->name ?: $lead->title).')' : '');

            $relatedType = $lead ? 'lead' : 'email';
            $relatedId = $lead ? $lead->id : $email->id;

            $redirectUrl = $lead
                ? route('admin.leads.view', $lead->id, false)
                : route('admin.mail.view', ['route' => 'inbox', 'id' => $email->id], false);

            foreach ($userIds as $userId) {
                self::pushNotification(
                    $userId,
                    'email_received',
                    $title,
                    $message,
                    'Email',
                    $relatedType,
                    $relatedId,
                    $redirectUrl
                );
            }
        } catch (\Throwable $e) {
            Log::warning('CrmNotificationService::notifyEmailReceived error: '.$e->getMessage());
        }
    }

    /**
     * Send lead stage / status update notification.
     */
    public static function notifyLeadStageUpdated(Lead $lead, string $oldStageName, string $newStageName, ?User $updatedBy = null): void
    {
        try {
            $userIds = self::getTargetUserIds($lead);

            // Exclude the agent who performed the action
            if ($updatedBy) {
                $userIds = array_diff($userIds, [$updatedBy->id]);
            }

            if (empty($userIds)) {
                return;
            }

            $personName = $lead->person?->name;
            $title = 'Stage Moved: '.($personName ?: ($lead->title ?: 'Lead #'.$lead->id));
            $byText = $updatedBy ? $updatedBy->name : 'Agent';
            $message = $byText.' moved lead from '.$oldStageName.' to '.$newStageName.'.';
            $redirectUrl = route('admin.leads.view', $lead->id, false);

            foreach ($userIds as $userId) {
                self::pushNotification(
                    $userId,
                    'lead_stage_updated',
                    $title,
                    $message,
                    'Pipeline',
                    'lead',
                    $lead->id,
                    $redirectUrl
                );
            }
        } catch (\Throwable $e) {
            Log::warning('CrmNotificationService::notifyLeadStageUpdated error: '.$e->getMessage());
        }
    }

    /**
     * Helper to get target user IDs based on the assignment matrix.
     */
    protected static function getTargetUserIds(?Lead $lead = null): array
    {
        $userIds = [];

        if (! $lead || ! $lead->user_id) {
            // Unassigned Lead: Notify all active users (Admins + Agents)
            $userIds = DB::table('users')->where('status', 1)->pluck('id')->toArray();
        } else {
            // Assigned Lead: Notify only Sales Owner + Sales Group members
            $ownerId = $lead->user_id;
            $userIds[] = $ownerId;

            // Fetch groups the Sales Owner belongs to
            $groupIds = DB::table('user_groups')
                ->where('user_id', $ownerId)
                ->pluck('group_id')
                ->toArray();

            if (! empty($groupIds)) {
                // Fetch all users in these groups
                $groupUserIds = DB::table('user_groups')
                    ->whereIn('group_id', $groupIds)
                    ->pluck('user_id')
                    ->toArray();

                $userIds = array_merge($userIds, $groupUserIds);
            }
        }

        return array_values(array_unique(array_filter($userIds)));
    }

    /**
     * Helper to fetch admin / supervisor user IDs.
     */
    protected static function getAdminUserIds(): array
    {
        $adminIds = User::whereHas('role', function ($q) {
            $q->where('permission_type', 'all');
        })->pluck('id')->toArray();

        if (empty($adminIds)) {
            $allUsers = User::pluck('id')->toArray();

            return $allUsers;
        }

        return $adminIds;
    }

    /**
     * Send lead bulk import completed notification.
     */
    public static function notifyLeadImportCompleted(int $userId, int $batchId, string $fileName, int $createdCount, int $skippedCount): void
    {
        try {
            $title = 'Excel Import Completed';
            $message = "Imported {$createdCount} leads".($skippedCount > 0 ? " ({$skippedCount} duplicates skipped)" : '')." from {$fileName}.";
            $redirectUrl = route('admin.leads.view_batch_leads', $batchId, false);

            self::pushNotification(
                $userId,
                'lead_import_completed',
                $title,
                $message,
                'Batch Import',
                'import_batch',
                $batchId,
                $redirectUrl
            );
        } catch (\Throwable $e) {
            Log::warning('CrmNotificationService::notifyLeadImportCompleted error: '.$e->getMessage());
        }
    }

    /**
     * Send lead bulk import failed notification.
     */
    public static function notifyLeadImportFailed(int $userId, int $batchId, string $fileName, string $errorMessage): void
    {
        try {
            $title = 'Excel Import Failed';
            $message = "Import of {$fileName} encountered an error: {$errorMessage}";
            $redirectUrl = route('admin.leads.import_tracking', [], false);

            self::pushNotification(
                $userId,
                'lead_import_failed',
                $title,
                $message,
                'Batch Import',
                'import_batch',
                $batchId,
                $redirectUrl
            );
        } catch (\Throwable $e) {
            Log::warning('CrmNotificationService::notifyLeadImportFailed error: '.$e->getMessage());
        }
    }
}
