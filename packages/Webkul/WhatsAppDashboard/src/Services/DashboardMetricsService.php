<?php

namespace Webkul\WhatsAppDashboard\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Webkul\CustomerDatabase\Models\Customer;
use Webkul\WhatsApp\Models\WhatsAppMessage;
use Webkul\WhatsApp\Services\WhatsAppService;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastCampaign;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastLog;
use Webkul\WhatsAppBroadcast\Models\WhatsAppTemplate;

class DashboardMetricsService
{
    /** @var array<string, bool> */
    protected array $tableExistsCache = [];

    /** @var array<string, bool> */
    protected array $columnExistsCache = [];

    protected function hasTableCached(string $table): bool
    {
        return $this->tableExistsCache[$table] ??= Schema::hasTable($table);
    }

    protected function hasColumnCached(string $table, string $column): bool
    {
        return $this->columnExistsCache[$table.'.'.$column] ??= Schema::hasColumn($table, $column);
    }

    /**
     * Gather WhatsApp & Broadcast KPIs for the requested range.
     *
     * @return array<string, mixed>
     */
    public function getMetrics(string $range = 'all'): array
    {
        $normalizedRange = in_array($range, ['today', '7d', '30d', 'all'], true) ? $range : 'all';
        $startDate = $this->resolveStartDate($normalizedRange);

        $broadcast = $this->getBroadcastSummary($startDate);
        $chat = $this->getChatAndEnquiryMetrics($startDate);
        $customers = $this->getCustomerMetrics($startDate);

        return [
            'range'             => $normalizedRange,
            'generated_at'      => now()->toIso8601String(),
            'broadcast'         => $broadcast,
            'chat'              => $chat,
            'customers'         => $customers,
            'recent_campaigns'  => $this->getRecentCampaigns($startDate),
            'pending_enquiries' => $chat['pending_list'],
        ];
    }

    protected function resolveStartDate(string $range): ?Carbon
    {
        return match ($range) {
            'today' => now()->startOfDay(),
            '7d'    => now()->subDays(6)->startOfDay(),
            '30d'   => now()->subDays(29)->startOfDay(),
            default => null,
        };
    }

    /**
     * @return array<string, int|float>
     */
    protected function getBroadcastSummary(?Carbon $startDate): array
    {
        if (! $this->hasTableCached('whatsapp_broadcast_campaigns')) {
            return [
                'campaigns_count'  => 0,
                'processing_count' => 0,
                'recipients_count' => 0,
                'sent_count'       => 0,
                'delivered_count'  => 0,
                'read_count'       => 0,
                'replied_count'    => 0,
                'failed_count'     => 0,
                'delivery_rate'    => 0.0,
                'read_rate'        => 0.0,
                'reply_rate'       => 0.0,
                'failure_rate'     => 0.0,
            ];
        }

        $hasRepliedCol = $this->hasColumnCached('whatsapp_broadcast_campaigns', 'replied_count');
        $repliedSelect = $hasRepliedCol
            ? 'COALESCE(SUM(replied_count), 0) as replied_count'
            : '0 as replied_count';

        $query = WhatsAppBroadcastCampaign::query();
        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }

        $row = $query->selectRaw("
            COUNT(*) as campaigns_count,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as processing_count,
            COALESCE(SUM(recipients_count), 0) as recipients_count,
            COALESCE(SUM(sent_count), 0) as sent_count,
            COALESCE(SUM(delivered_count), 0) as delivered_count,
            COALESCE(SUM(read_count), 0) as read_count,
            {$repliedSelect},
            COALESCE(SUM(failed_count), 0) as failed_count
        ", ['processing'])->first();

        $recipients = (int) ($row->recipients_count ?? 0);
        $sent = (int) ($row->sent_count ?? 0);
        $delivered = (int) ($row->delivered_count ?? 0);
        $read = (int) ($row->read_count ?? 0);
        $replied = (int) ($row->replied_count ?? 0);
        $failed = (int) ($row->failed_count ?? 0);

        $effectiveDelivered = max($delivered, $read);

        return [
            'campaigns_count'  => (int) ($row->campaigns_count ?? 0),
            'processing_count' => (int) ($row->processing_count ?? 0),
            'recipients_count' => $recipients,
            'sent_count'       => $sent,
            'delivered_count'  => $effectiveDelivered,
            'read_count'       => $read,
            'replied_count'    => $replied,
            'failed_count'     => $failed,
            'delivery_rate'    => $sent > 0 ? round(($effectiveDelivered / $sent) * 100, 1) : 0.0,
            'read_rate'        => $effectiveDelivered > 0 ? round(($read / $effectiveDelivered) * 100, 1) : 0.0,
            'reply_rate'       => $effectiveDelivered > 0 ? round(($replied / $effectiveDelivered) * 100, 1) : 0.0,
            'failure_rate'     => $recipients > 0 ? round(($failed / $recipients) * 100, 1) : 0.0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getChatAndEnquiryMetrics(?Carbon $startDate): array
    {
        if (! $this->hasTableCached('whatsapp_messages')) {
            return [
                'inbound_count'     => 0,
                'outbound_count'    => 0,
                'active_contacts'   => 0,
                'needs_reply_count' => 0,
                'pending_list'      => [],
            ];
        }

        $msgQuery = WhatsAppMessage::query();
        if ($startDate) {
            $msgQuery->where('created_at', '>=', $startDate);
        }

        $counts = (clone $msgQuery)->selectRaw("
            SUM(CASE WHEN direction = 'inbound' THEN 1 ELSE 0 END) as inbound_count,
            SUM(CASE WHEN direction = 'outbound' THEN 1 ELSE 0 END) as outbound_count
        ")->first();

        $activeContacts = (int) ((clone $msgQuery)
            ->selectRaw("COUNT(DISTINCT RIGHT(REPLACE(REPLACE(CASE WHEN direction = 'inbound' THEN from_number ELSE to_number END, '+', ''), ' ', ''), 10)) as total")
            ->value('total') ?? 0);

        $pendingData = $this->getPendingInboundConversations();

        return [
            'inbound_count'     => (int) ($counts->inbound_count ?? 0),
            'outbound_count'    => (int) ($counts->outbound_count ?? 0),
            'active_contacts'   => $activeContacts,
            'needs_reply_count' => $pendingData['count'],
            'pending_list'      => $pendingData['items'],
        ];
    }

    /**
     * Identify conversations whose latest message is inbound (awaiting reply).
     *
     * @return array{count: int, items: list<array<string, mixed>>}
     */
    protected function getPendingInboundConversations(): array
    {
        $peerExpr = "RIGHT(REPLACE(REPLACE(CASE WHEN direction = 'inbound' THEN from_number ELSE to_number END, '+', ''), ' ', ''), 10)";

        $latestPerPeer = DB::table('whatsapp_messages')
            ->selectRaw("{$peerExpr} as peer_key, MAX(id) as latest_id")
            ->whereRaw("TRIM(CASE WHEN direction = 'inbound' THEN from_number ELSE to_number END) != ''")
            ->groupByRaw($peerExpr);

        $latestInboundIds = DB::table('whatsapp_messages as wm')
            ->joinSub($latestPerPeer, 'lp', fn ($join) => $join->on('wm.id', '=', 'lp.latest_id'))
            ->where('wm.direction', 'inbound')
            ->orderByDesc('wm.id')
            ->select([
                'wm.id',
                'wm.wa_message_id',
                'wm.from_number',
                'wm.body',
                'wm.type',
                'wm.raw_payload',
                'wm.sent_at',
                'wm.created_at',
                'lp.peer_key',
            ]);

        $totalCount = (clone $latestInboundIds)->count();
        $rows = $latestInboundIds->limit(8)->get();

        $customerNames = $this->lookupCustomerNamesByPeerKeys(
            $rows->pluck('peer_key')->filter()->unique()->values()->all()
        );

        $decodedPayloads = [];
        foreach ($rows as $row) {
            if (! empty($row->raw_payload)) {
                $decoded = is_string($row->raw_payload) ? json_decode($row->raw_payload, true) : $row->raw_payload;
                $decodedPayloads[(int) $row->id] = is_array($decoded) ? $decoded : [];
            } else {
                $decodedPayloads[(int) $row->id] = [];
            }
        }

        $broadcastContextMap = $this->resolvePendingBroadcastContext($rows, $decodedPayloads);

        $items = $rows->map(function ($row) use ($customerNames, $decodedPayloads, $broadcastContextMap) {
            $body = trim((string) ($row->body ?? ''));
            if ($body === '') {
                $body = '['.strtoupper((string) ($row->type ?: 'message')).']';
            }

            $decoded = $decodedPayloads[(int) $row->id] ?? [];
            $customerName = $customerNames[$row->peer_key] ?? null;
            if (! $customerName && ! empty($decoded)) {
                $profile = trim((string) (data_get($decoded, '_profile_name') ?? data_get($decoded, 'contacts.0.profile.name') ?? ''));
                if ($profile !== '' && preg_replace('/\D+/', '', $profile) !== (string) $row->peer_key) {
                    $customerName = $profile;
                }
            }

            $broadcast = $broadcastContextMap[(int) $row->id] ?? null;

            return [
                'id'                        => (int) $row->id,
                'phone'                     => (string) $row->from_number,
                'customer_name'             => $customerName,
                'last_message'              => $body,
                'broadcast_campaign_name'   => $broadcast['campaign_name'] ?? null,
                'broadcast_template_name'   => $broadcast['template_name'] ?? null,
                'broadcast_message_preview' => $broadcast['message_preview'] ?? null,
                'received_at'               => $row->created_at ? Carbon::parse($row->created_at)->toIso8601String() : null,
            ];
        })->values()->all();

        return [
            'count' => $totalCount,
            'items' => $items,
        ];
    }

    /**
     * Resolve the originating broadcast campaign & message snippet for each pending inbound row.
     *
     * @param  \Illuminate\Support\Collection<int, object>  $rows
     * @param  array<int, array<string, mixed>>  $decodedPayloads
     * @return array<int, array{campaign_name: string, template_name: string, message_preview: ?string}>
     */
    protected function resolvePendingBroadcastContext(\Illuminate\Support\Collection $rows, array $decodedPayloads): array
    {
        if (
            $rows->isEmpty()
            || ! $this->hasTableCached('whatsapp_broadcast_logs')
            || ! $this->hasTableCached('whatsapp_broadcast_campaigns')
        ) {
            return [];
        }

        $contextIdsByRow = [];
        $replyRefsByRow = [];
        foreach ($rows as $row) {
            $rowId = (int) $row->id;
            $contextId = data_get($decodedPayloads[$rowId] ?? [], 'context.id');
            if (is_string($contextId) && $contextId !== '') {
                $contextIdsByRow[$rowId] = $contextId;
            }

            $refs = array_values(array_filter([
                ! empty($row->wa_message_id) ? (string) $row->wa_message_id : null,
                (string) $rowId,
            ]));
            if (! empty($refs)) {
                $replyRefsByRow[$rowId] = $refs;
            }
        }

        $byContextWaId = [];
        $uniqueContextIds = array_values(array_unique(array_values($contextIdsByRow)));
        if (! empty($uniqueContextIds)) {
            $contextLogs = DB::table('whatsapp_broadcast_logs as wbl')
                ->join('whatsapp_broadcast_campaigns as wbc', 'wbc.id', '=', 'wbl.campaign_id')
                ->whereIn('wbl.wa_message_id', $uniqueContextIds)
                ->get(['wbl.wa_message_id', 'wbc.name as campaign_name', 'wbc.template_name', 'wbc.template_language']);

            foreach ($contextLogs as $log) {
                $byContextWaId[(string) $log->wa_message_id] = $log;
            }
        }

        $byReplyMsgId = [];
        $allReplyRefs = array_values(array_unique(array_merge(...array_values($replyRefsByRow) ?: [[]])));
        if (! empty($allReplyRefs) && $this->hasColumnCached('whatsapp_broadcast_logs', 'reply_message_id')) {
            $replyLogs = DB::table('whatsapp_broadcast_logs as wbl')
                ->join('whatsapp_broadcast_campaigns as wbc', 'wbc.id', '=', 'wbl.campaign_id')
                ->whereIn('wbl.reply_message_id', $allReplyRefs)
                ->orderByDesc('wbl.id')
                ->get(['wbl.reply_message_id', 'wbc.name as campaign_name', 'wbc.template_name', 'wbc.template_language']);

            foreach ($replyLogs as $log) {
                $key = (string) $log->reply_message_id;
                if (! isset($byReplyMsgId[$key])) {
                    $byReplyMsgId[$key] = $log;
                }
            }
        }

        $matchedByRow = [];
        $fallbackPeerKeys = [];
        foreach ($rows as $row) {
            $rowId = (int) $row->id;

            if (isset($contextIdsByRow[$rowId]) && isset($byContextWaId[$contextIdsByRow[$rowId]])) {
                $matchedByRow[$rowId] = $byContextWaId[$contextIdsByRow[$rowId]];

                continue;
            }

            foreach ($replyRefsByRow[$rowId] ?? [] as $ref) {
                if (isset($byReplyMsgId[$ref])) {
                    $matchedByRow[$rowId] = $byReplyMsgId[$ref];
                    break;
                }
            }

            if (! isset($matchedByRow[$rowId]) && ! empty($row->peer_key)) {
                $fallbackPeerKeys[] = (string) $row->peer_key;
            }
        }

        $fallbackPeerKeys = array_values(array_unique($fallbackPeerKeys));
        if (! empty($fallbackPeerKeys)) {
            $placeholders = implode(', ', array_fill(0, count($fallbackPeerKeys), '?'));
            $peerSqlExpr = "RIGHT(REPLACE(REPLACE(REPLACE(wbl.mobile_number, '+', ''), ' ', ''), '-', ''), 10)";

            $recentLogs = DB::table('whatsapp_broadcast_logs as wbl')
                ->join('whatsapp_broadcast_campaigns as wbc', 'wbc.id', '=', 'wbl.campaign_id')
                ->whereIn('wbl.status', ['sent', 'delivered', 'read'])
                ->whereRaw("{$peerSqlExpr} IN ({$placeholders})", $fallbackPeerKeys)
                ->whereRaw('COALESCE(wbl.sent_at, wbl.created_at) >= ?', [now()->subDays(7)])
                ->orderByRaw('COALESCE(wbl.sent_at, wbl.created_at) DESC')
                ->orderByDesc('wbl.id')
                ->get([
                    DB::raw("{$peerSqlExpr} as peer_key"),
                    DB::raw('COALESCE(wbl.sent_at, wbl.created_at) as effective_sent_at'),
                    'wbc.name as campaign_name',
                    'wbc.template_name',
                    'wbc.template_language',
                ])
                ->groupBy('peer_key');

            foreach ($rows as $row) {
                $rowId = (int) $row->id;
                if (isset($matchedByRow[$rowId]) || empty($row->peer_key)) {
                    continue;
                }

                $rowTime = $row->sent_at ?? $row->created_at;
                $candidates = $recentLogs->get((string) $row->peer_key, collect());
                $picked = $candidates->first(function ($candidate) use ($rowTime) {
                    if (! $rowTime || empty($candidate->effective_sent_at)) {
                        return true;
                    }

                    return Carbon::parse($candidate->effective_sent_at)->lte(Carbon::parse($rowTime));
                }) ?? $candidates->first();

                if ($picked) {
                    $matchedByRow[$rowId] = $picked;
                }
            }
        }

        if (empty($matchedByRow)) {
            return [];
        }

        $templatesByExact = [];
        $templatesByName = [];
        if ($this->hasTableCached('whatsapp_templates')) {
            $tplNames = collect($matchedByRow)->pluck('template_name')->filter()->unique()->values()->all();
            if (! empty($tplNames)) {
                $templates = WhatsAppTemplate::whereIn('name', $tplNames)
                    ->get(['name', 'language', 'body']);

                foreach ($templates as $tpl) {
                    $templatesByExact[$tpl->name.'|'.$tpl->language] = $tpl;
                    if (! isset($templatesByName[$tpl->name])) {
                        $templatesByName[$tpl->name] = $tpl;
                    }
                }
            }
        }

        $result = [];
        foreach ($matchedByRow as $rowId => $match) {
            $tplName = (string) ($match->template_name ?? '');
            $tplLang = (string) ($match->template_language ?? '');
            $tpl = $templatesByExact[$tplName.'|'.$tplLang]
                ?? $templatesByName[$tplName]
                ?? null;

            $rawBody = trim(preg_replace('/\s+/', ' ', (string) ($tpl?->body ?? '')));

            $result[$rowId] = [
                'campaign_name'   => (string) ($match->campaign_name ?? ''),
                'template_name'   => $tplName,
                'message_preview' => $rawBody !== '' ? Str::limit($rawBody, 70) : null,
            ];
        }

        return $result;
    }

    /**
     * @param  list<string>  $peerKeys
     * @return array<string, string>
     */
    protected function lookupCustomerNamesByPeerKeys(array $peerKeys): array
    {
        $cleanKeys = array_values(array_unique(array_filter(array_map(
            fn ($k) => preg_replace('/\D+/', '', (string) $k),
            $peerKeys
        ))));

        if (empty($cleanKeys) || ! $this->hasTableCached('customers')) {
            return [];
        }

        $map = [];
        foreach (array_chunk($cleanKeys, 500) as $chunk) {
            $placeholders = implode(', ', array_fill(0, count($chunk), '?'));

            $customers = DB::table('customers')
                ->select(['name', 'mobile_number'])
                ->whereNotNull('mobile_number')
                ->whereRaw(
                    "RIGHT(REPLACE(REPLACE(REPLACE(mobile_number, '+', ''), ' ', ''), '-', ''), 10) IN ({$placeholders})",
                    $chunk
                )
                ->get();

            foreach ($customers as $customer) {
                $digits = preg_replace('/\D+/', '', (string) $customer->mobile_number);
                if ($digits === '') {
                    continue;
                }
                $key = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
                if (! isset($map[$key])) {
                    $map[$key] = (string) $customer->name;
                }
            }
        }

        return $map;
    }

    /**
     * @return array<string, int>
     */
    protected function getCustomerMetrics(?Carbon $startDate): array
    {
        if (! $this->hasTableCached('customers')) {
            return [
                'total_customers' => 0,
                'new_customers'   => 0,
            ];
        }

        $total = Customer::count();
        $newCount = $startDate ? Customer::where('created_at', '>=', $startDate)->count() : $total;

        return [
            'total_customers' => $total,
            'new_customers'   => $newCount,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function getRecentCampaigns(?Carbon $startDate): array
    {
        if (! $this->hasTableCached('whatsapp_broadcast_campaigns')) {
            return [];
        }

        $hasRepliedCol = $this->hasColumnCached('whatsapp_broadcast_campaigns', 'replied_count');

        $query = WhatsAppBroadcastCampaign::query();
        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }

        $campaigns = $query->orderByDesc('id')
            ->limit(100)
            ->get();

        if ($campaigns->isEmpty()) {
            return [];
        }

        $templatesByExact = [];
        $templatesByName = [];
        if ($this->hasTableCached('whatsapp_templates')) {
            $templateNames = $campaigns->pluck('template_name')->filter()->unique()->values()->all();
            if (! empty($templateNames)) {
                $templates = WhatsAppTemplate::whereIn('name', $templateNames)
                    ->get(['name', 'language', 'category', 'body']);

                foreach ($templates as $tpl) {
                    $templatesByExact[$tpl->name.'|'.$tpl->language] = $tpl;
                    if (! isset($templatesByName[$tpl->name])) {
                        $templatesByName[$tpl->name] = $tpl;
                    }
                }
            }
        }

        $creatorsById = [];
        if ($this->hasTableCached('users')) {
            $creatorIds = $campaigns->pluck('created_by')->filter()->unique()->values()->all();
            if (! empty($creatorIds)) {
                $creatorsById = DB::table('users')
                    ->whereIn('id', $creatorIds)
                    ->pluck('name', 'id')
                    ->all();
            }
        }

        $audienceSamples = [];
        if ($this->hasTableCached('whatsapp_broadcast_logs')) {
            $campaignIds = $campaigns->pluck('id')->all();

            // Fetch only the first 2 log IDs per campaign instead of loading every campaign log into PHP.
            $firstIds = DB::table('whatsapp_broadcast_logs')
                ->whereIn('campaign_id', $campaignIds)
                ->groupBy('campaign_id')
                ->selectRaw('MIN(id) as min_id')
                ->pluck('min_id')
                ->all();

            $secondIds = [];
            if (! empty($firstIds)) {
                $secondIds = DB::table('whatsapp_broadcast_logs')
                    ->whereIn('campaign_id', $campaignIds)
                    ->whereNotIn('id', $firstIds)
                    ->groupBy('campaign_id')
                    ->selectRaw('MIN(id) as min_id')
                    ->pluck('min_id')
                    ->all();
            }

            $sampleIds = array_values(array_unique(array_merge($firstIds, $secondIds)));
            $logRows = ! empty($sampleIds)
                ? WhatsAppBroadcastLog::query()
                    ->whereIn('id', $sampleIds)
                    ->orderBy('id')
                    ->get(['campaign_id', 'customer_name', 'mobile_number'])
                : collect();

            foreach ($logRows as $log) {
                $cid = (int) $log->campaign_id;
                if (! isset($audienceSamples[$cid])) {
                    $audienceSamples[$cid] = [];
                }
                if (count($audienceSamples[$cid]) >= 2) {
                    continue;
                }
                $label = trim((string) ($log->customer_name ?? ''));
                if ($label === '') {
                    $label = (string) $log->mobile_number;
                }
                if ($label !== '') {
                    $audienceSamples[$cid][] = $label;
                }
            }
        }

        return $campaigns->map(function (WhatsAppBroadcastCampaign $c) use (
            $hasRepliedCol,
            $templatesByExact,
            $templatesByName,
            $creatorsById,
            $audienceSamples
        ) {
            $recipients = (int) $c->recipients_count;
            $sent = (int) $c->sent_count;
            $read = (int) $c->read_count;
            $delivered = max((int) $c->delivered_count, $read);
            $replied = $hasRepliedCol ? (int) ($c->replied_count ?? 0) : 0;
            $failed = (int) $c->failed_count;

            $tpl = $templatesByExact[$c->template_name.'|'.$c->template_language]
                ?? $templatesByName[$c->template_name]
                ?? null;

            $rawBody = trim(preg_replace('/\s+/', ' ', (string) ($tpl?->body ?? '')));
            $messagePreview = $rawBody !== '' ? Str::limit($rawBody, 80) : null;

            $samples = $audienceSamples[$c->id] ?? [];
            $audiencePreview = null;
            if (! empty($samples)) {
                $extra = max(0, $recipients - count($samples));
                $audiencePreview = implode(', ', $samples).($extra > 0 ? " +{$extra}" : '');
            }

            return [
                'id'                => $c->id,
                'name'              => $c->name,
                'template_name'     => $c->template_name,
                'template_language' => $c->template_language,
                'template_category' => $tpl?->category ? strtoupper((string) $tpl->category) : null,
                'message_preview'   => $messagePreview,
                'created_by_name'   => $c->created_by ? ($creatorsById[$c->created_by] ?? 'Team') : 'System',
                'audience_preview'  => $audiencePreview,
                'recipients_count'  => $recipients,
                'sent_count'        => $sent,
                'delivered_count'   => $delivered,
                'read_count'        => $read,
                'replied_count'     => $replied,
                'failed_count'      => $failed,
                'delivery_rate'     => $sent > 0 ? round(($delivered / $sent) * 100, 1) : 0.0,
                'read_rate'         => $delivered > 0 ? round(($read / $delivered) * 100, 1) : 0.0,
                'reply_rate'        => $delivered > 0 ? round(($replied / $delivered) * 100, 1) : 0.0,
                'failure_rate'      => $recipients > 0 ? round(($failed / $recipients) * 100, 1) : 0.0,
                'status'            => $c->status,
                'created_at'        => $c->created_at?->toIso8601String(),
            ];
        })->values()->all();
    }

    /**
     * Fetch recipient-level breakdown for a clicked broadcast KPI card.
     *
     * @return array<string, mixed>
     */
    public function getKpiBreakdown(
        string $metric,
        ?int $campaignId = null,
        string $search = '',
        int $limit = 200,
        int $offset = 0
    ): array {
        if (! $this->hasTableCached('whatsapp_broadcast_logs') || ! $this->hasTableCached('whatsapp_broadcast_campaigns')) {
            return [
                'metric'        => $metric,
                'campaign_id'   => $campaignId,
                'campaign_name' => null,
                'total'         => 0,
                'has_more'      => false,
                'items'         => [],
            ];
        }

        $campaignName = null;
        if ($campaignId) {
            $campaignName = WhatsAppBroadcastCampaign::where('id', $campaignId)->value('name');
        }

        $hasRepliedAt = $this->hasColumnCached('whatsapp_broadcast_logs', 'replied_at');
        $hasReplyMsgId = $this->hasColumnCached('whatsapp_broadcast_logs', 'reply_message_id');

        if ($metric === 'replied' && ! $hasRepliedAt) {
            return [
                'metric'        => $metric,
                'campaign_id'   => $campaignId,
                'campaign_name' => $campaignName,
                'total'         => 0,
                'has_more'      => false,
                'items'         => [],
            ];
        }

        $query = DB::table('whatsapp_broadcast_logs as wbl')
            ->join('whatsapp_broadcast_campaigns as wbc', 'wbc.id', '=', 'wbl.campaign_id');

        if ($campaignId) {
            $query->where('wbl.campaign_id', $campaignId);
        }

        match ($metric) {
            'sent'      => $query->whereIn('wbl.status', ['sent', 'delivered', 'read']),
            'delivered' => $query->whereIn('wbl.status', ['delivered', 'read']),
            'read'      => $query->where('wbl.status', 'read'),
            'replied'   => $query->whereNotNull('wbl.replied_at'),
            'failed'    => $query->where('wbl.status', 'failed'),
            default     => $query->whereRaw('1 = 0'),
        };

        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($q) use ($like) {
                $q->where('wbl.customer_name', 'like', $like)
                    ->orWhere('wbl.mobile_number', 'like', $like)
                    ->orWhere('wbc.name', 'like', $like)
                    ->orWhere('wbl.error_message', 'like', $like);
            });
        }

        $total = (clone $query)->count();

        $orderCol = match ($metric) {
            'delivered' => 'wbl.delivered_at',
            'read'      => 'wbl.read_at',
            'replied'   => 'wbl.replied_at',
            'sent'      => 'wbl.sent_at',
            default     => 'wbl.updated_at',
        };

        $selectCols = [
            'wbl.id',
            'wbl.campaign_id',
            'wbl.customer_name',
            'wbl.mobile_number',
            'wbl.status',
            'wbl.error_message',
            'wbl.sent_at',
            'wbl.delivered_at',
            'wbl.read_at',
            'wbl.created_at',
            'wbc.name as campaign_name',
            'wbc.template_name as template_name',
        ];

        if ($hasRepliedAt) {
            $selectCols[] = 'wbl.replied_at';
        }
        if ($hasReplyMsgId) {
            $selectCols[] = 'wbl.reply_message_id';
        }

        $rows = $query
            ->orderByDesc($orderCol)
            ->orderByDesc('wbl.id')
            ->offset($offset)
            ->limit($limit)
            ->get($selectCols);

        // Fallback customer names from CustomerDatabase when log.customer_name is empty.
        $missingPeerKeys = [];
        foreach ($rows as $row) {
            if (trim((string) ($row->customer_name ?? '')) === '') {
                $digits = preg_replace('/\D+/', '', (string) $row->mobile_number);
                if ($digits !== '') {
                    $missingPeerKeys[] = substr($digits, -10);
                }
            }
        }
        $fallbackNames = ! empty($missingPeerKeys)
            ? $this->lookupCustomerNamesByPeerKeys(array_values(array_unique($missingPeerKeys)))
            : [];

        // Fetch reply message snippets when viewing Broadcast Replies.
        $replyMessages = [];
        if ($metric === 'replied' && $hasReplyMsgId && $this->hasTableCached('whatsapp_messages')) {
            $replyRefIds = $rows->pluck('reply_message_id')->filter()->unique()->values()->all();
            if (! empty($replyRefIds)) {
                $numericIds = array_values(array_filter($replyRefIds, fn ($v) => ctype_digit((string) $v)));

                $msgQuery = DB::table('whatsapp_messages')
                    ->select(['id', 'wa_message_id', 'body', 'type'])
                    ->whereIn('wa_message_id', $replyRefIds);

                if (! empty($numericIds)) {
                    $msgQuery->orWhereIn('id', array_map('intval', $numericIds));
                }

                foreach ($msgQuery->get() as $msg) {
                    $snippet = trim((string) ($msg->body ?? ''));
                    if ($snippet === '') {
                        $snippet = '['.strtoupper((string) ($msg->type ?: 'message')).']';
                    }
                    if (! empty($msg->wa_message_id)) {
                        $replyMessages[(string) $msg->wa_message_id] = $snippet;
                    }
                    $replyMessages[(string) $msg->id] = $snippet;
                }
            }
        }

        $items = $rows->map(function ($row) use ($fallbackNames, $replyMessages, $hasRepliedAt, $hasReplyMsgId) {
            $name = trim((string) ($row->customer_name ?? ''));
            if ($name === '') {
                $digits = preg_replace('/\D+/', '', (string) $row->mobile_number);
                $peerKey = $digits !== '' ? substr($digits, -10) : '';
                $name = $fallbackNames[$peerKey] ?? '';
            }

            $replyMsgId = $hasReplyMsgId ? ($row->reply_message_id ?? null) : null;
            $replyText = $replyMsgId ? ($replyMessages[(string) $replyMsgId] ?? null) : null;

            return [
                'id'            => (int) $row->id,
                'campaign_id'   => (int) $row->campaign_id,
                'campaign_name' => (string) $row->campaign_name,
                'template_name' => (string) $row->template_name,
                'customer_name' => $name !== '' ? $name : null,
                'mobile_number' => (string) $row->mobile_number,
                'status'        => (string) $row->status,
                'error_message' => WhatsAppService::formatFriendlyError($row->error_message),
                'sent_at'       => $row->sent_at ? Carbon::parse($row->sent_at)->toIso8601String() : null,
                'delivered_at'  => $row->delivered_at ? Carbon::parse($row->delivered_at)->toIso8601String() : null,
                'read_at'       => $row->read_at ? Carbon::parse($row->read_at)->toIso8601String() : null,
                'replied_at'    => ($hasRepliedAt && ! empty($row->replied_at))
                    ? Carbon::parse($row->replied_at)->toIso8601String()
                    : null,
                'reply_message' => $replyText,
                'created_at'    => $row->created_at ? Carbon::parse($row->created_at)->toIso8601String() : null,
            ];
        })->values()->all();

        return [
            'metric'        => $metric,
            'campaign_id'   => $campaignId,
            'campaign_name' => $campaignName,
            'total'         => $total,
            'has_more'      => ($offset + count($items)) < $total,
            'items'         => $items,
        ];
    }
}
