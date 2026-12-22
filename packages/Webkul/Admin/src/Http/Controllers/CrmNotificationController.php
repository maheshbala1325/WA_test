<?php

namespace Webkul\Admin\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Webkul\Admin\Models\CrmNotification;
use Webkul\Admin\Services\CrmNotificationService;
use Webkul\Lead\Models\Lead;

class CrmNotificationController extends Controller
{
    /**
     * Get recent notifications and unread count for the current user.
     */
    public function feed(): JsonResponse
    {
        $userId = auth()->guard('user')->id();

        if (! $userId) {
            return response()->json([
                'unread_count' => 0,
                'notifications' => [],
            ]);
        }

        $allUnread = CrmNotification::where('user_id', $userId)
            ->where('is_read', false)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $unreadCount = self::consolidateUnreadWhatsApp($allUnread)->count();

        $rawItems = CrmNotification::where('user_id', $userId)
            ->orderBy('is_read', 'asc')
            ->orderBy('updated_at', 'desc')
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get();

        $rawItems = self::consolidateUnreadWhatsApp($rawItems)->take(25)->values();

        $leadIds = [];
        foreach ($rawItems as $item) {
            if ($item->related_type === 'lead' && $item->related_id) {
                $leadIds[] = (int) $item->related_id;
            } elseif (preg_match('#/leads/view/(\d+)#', (string) $item->redirect_url, $m)) {
                $leadIds[] = (int) $m[1];
            }
        }
        $leadIds = array_unique(array_filter($leadIds));

        $leadsMap = [];
        if (! empty($leadIds)) {
            $leadsMap = Lead::with(['person', 'stage', 'pipeline', 'source'])
                ->whereIn('id', $leadIds)
                ->get()
                ->keyBy('id');
        }

        $notifications = $rawItems->map(function ($item) use ($leadsMap) {
            $latestTime = $item->updated_at ?: $item->created_at;

            $leadId = null;
            if ($item->related_type === 'lead' && $item->related_id) {
                $leadId = (int) $item->related_id;
            } elseif (preg_match('#/leads/view/(\d+)#', (string) $item->redirect_url, $m)) {
                $leadId = (int) $m[1];
            }

            $lead = $leadId && isset($leadsMap[$leadId]) ? $leadsMap[$leadId] : null;
            $personName = $lead?->person?->name ?: null;

            // Determine badge label and icon based on type
            $icon = '🔔';
            $categoryLabel = 'Notification';
            $accentColor = '#3b82f6';

            switch ($item->type) {
                case 'whatsapp_received':
                    $icon = '💬';
                    $categoryLabel = 'New WhatsApp Message';
                    $accentColor = '#22c55e';
                    break;
                case 'email_received':
                    $icon = '✉️';
                    $categoryLabel = 'New Inbound Email';
                    $accentColor = '#3b82f6';
                    break;
                case 'lead_created':
                    $icon = '🔔';
                    $categoryLabel = 'New Lead Received';
                    $accentColor = '#f97316';
                    break;
                case 'lead_enquiry_received':
                case 'enquiry_received':
                    $icon = '📋';
                    $categoryLabel = 'New Enquiry Received';
                    $accentColor = '#f97316';
                    break;
                case 'lead_assigned':
                    $icon = '👤';
                    $categoryLabel = 'New Lead Assigned';
                    $accentColor = '#8b5cf6';
                    break;
                case 'lead_branch_transfer':
                    $icon = '🏢';
                    $categoryLabel = 'Branch Queue Alert';
                    $accentColor = '#0284c7';
                    break;
                case 'lead_stage_updated':
                    $icon = '🔄';
                    $categoryLabel = 'Lead Stage Updated';
                    $accentColor = '#eab308';
                    break;
                case 'lead_import_completed':
                    $icon = '📊';
                    $categoryLabel = 'Import Completed';
                    $accentColor = '#10b981';
                    break;
                case 'lead_import_failed':
                    $icon = '⚠️';
                    $categoryLabel = 'Import Failed';
                    $accentColor = '#ef4444';
                    break;
                case 'bulk_leads_assigned':
                    $icon = '📦';
                    $categoryLabel = 'Bulk Assignment';
                    $accentColor = '#8b5cf6';
                    break;
                default:
                    $icon = '🔔';
                    $categoryLabel = $item->source ?: 'CRM Alert';
                    $accentColor = '#3b82f6';
                    break;
            }

            $subtitleParts = [];
            if ($lead) {
                if ($lead->pipeline?->name) {
                    $subtitleParts[] = $lead->pipeline->name;
                }
                if ($lead->stage?->name) {
                    $subtitleParts[] = $lead->stage->name;
                }
            } elseif ($item->source) {
                $subtitleParts[] = $item->source;
            }
            $subtitle = implode(' • ', $subtitleParts);

            $displayCustomerName = $personName ?: ($lead?->title ?: null);
            if (! $displayCustomerName && $item->type === 'whatsapp_received') {
                $rawTitle = (string) ($item->title ?? '');
                $displayCustomerName = str_starts_with($rawTitle, 'WhatsApp: ')
                    ? trim(substr($rawTitle, strlen('WhatsApp: ')))
                    : ($rawTitle ?: null);
            }

            return [
                'id' => $item->id,
                'type' => $item->type,
                'title' => $item->title,
                'message' => $item->message,
                'message_count' => (int) ($item->message_count ?? 1),
                'source' => $item->source,
                'related_type' => $item->related_type,
                'related_id' => $item->related_id,
                'lead_id' => $leadId,
                'customer_name' => $displayCustomerName,
                'subtitle' => $subtitle,
                'icon' => $icon,
                'category_label' => $categoryLabel,
                'accent_color' => $accentColor,
                'redirect_url' => $this->sanitizeRedirectUrl($item->redirect_url),
                'is_read' => (bool) $item->is_read,
                'time_ago' => $latestTime ? $latestTime->diffForHumans() : '',
                'created_at' => $latestTime ? $latestTime->toIso8601String() : null,
            ];
        });

        return response()->json([
            'unread_count' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markAsRead(int $id): JsonResponse
    {
        $userId = auth()->guard('user')->id();

        $notification = CrmNotification::where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if ($notification) {
            $now = now();
            $notification->update([
                'is_read' => true,
                'read_at' => $now,
            ]);

            if ($notification->type === 'whatsapp_received') {
                $targetKey = CrmNotificationService::whatsappGroupKey($notification->redirect_url, $notification->title);

                CrmNotification::where('user_id', $userId)
                    ->where('type', 'whatsapp_received')
                    ->where('is_read', false)
                    ->where('id', '!=', $notification->id)
                    ->get()
                    ->filter(fn (CrmNotification $row) => CrmNotificationService::whatsappGroupKey($row->redirect_url, $row->title) === $targetKey)
                    ->each(fn (CrmNotification $row) => $row->update([
                        'is_read' => true,
                        'read_at' => $now,
                    ]));
            }
        }

        return response()->json([
            'success' => true,
            'redirect_url' => $notification?->redirect_url,
        ]);
    }

    /**
     * Mark all unread notifications as read.
     */
    public function markAllAsRead(): JsonResponse
    {
        $userId = auth()->guard('user')->id();

        if ($userId) {
            CrmNotification::where('user_id', $userId)
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
        }

        return response()->json([
            'success' => true,
        ]);
    }

    /**
     * Clear all read notifications (leaving unread notifications intact).
     */
    public function clearRead(): JsonResponse
    {
        $userId = auth()->guard('user')->id();

        if ($userId) {
            CrmNotification::where('user_id', $userId)
                ->where('is_read', true)
                ->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Read notifications cleared successfully.',
        ]);
    }

    /**
     * Collapse multiple unread WhatsApp notifications from the same customer into one item with summed message_count.
     *
     * @param  \Illuminate\Support\Collection<int, CrmNotification>  $items
     * @return \Illuminate\Support\Collection<int, CrmNotification>
     */
    public static function consolidateUnreadWhatsApp(\Illuminate\Support\Collection $items): \Illuminate\Support\Collection
    {
        $groupedWhatsApp = [];
        $result = [];

        foreach ($items as $item) {
            if (! $item->is_read && $item->type === 'whatsapp_received') {
                $key = CrmNotificationService::whatsappGroupKey($item->redirect_url, $item->title);
                $count = (int) ($item->message_count ?: 1);

                if (isset($groupedWhatsApp[$key])) {
                    $primary = $groupedWhatsApp[$key];
                    $primary->message_count = (int) ($primary->message_count ?: 1) + $count;

                    continue;
                }

                $clone = clone $item;
                $clone->message_count = $count;
                $groupedWhatsApp[$key] = $clone;
                $result[] = $clone;

                continue;
            }

            $result[] = $item;
        }

        return collect($result);
    }

    /**
     * Sanitize redirect URL to ensure it is always a root-relative path (preventing host hijacking to .test or other domains).
     */
    protected function sanitizeRedirectUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $parsedPath = parse_url($url, PHP_URL_PATH);
        if ($parsedPath) {
            $parsedQuery = parse_url($url, PHP_URL_QUERY);

            return $parsedPath.($parsedQuery ? '?'.$parsedQuery : '');
        }

        return $url;
    }
}
