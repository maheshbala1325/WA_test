<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('whatsapp_dashboard', 'whatsapp_dashboard::app.menu.title') }}
    </x-slot>

    @pushOnce('styles')
        <style>
            .wa-dash-shell {
                display: flex;
                flex-direction: column;
                gap: 0.75rem;
            }

            .wa-dash-frozen {
                display: flex;
                flex-direction: column;
                gap: 0.75rem;
            }

            .wa-dash-scroll-area {
                display: flex;
                flex-direction: column;
                gap: 0.75rem;
            }

            .wa-campaigns-card {
                display: flex;
                flex-direction: column;
                overflow: hidden;
            }

            .wa-dash-kpis-5 {
                display: grid;
                grid-template-columns: repeat(1, minmax(0, 1fr));
                gap: 0.75rem;
            }

            @media (min-width: 640px) {
                .wa-dash-kpis-5 {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }

            @media (min-width: 1024px) {
                .wa-dash-shell {
                    height: calc(100vh - 90px);
                    overflow: hidden;
                }

                .wa-dash-frozen {
                    flex-shrink: 0;
                }

                .wa-dash-scroll-area {
                    flex: 1 1 0%;
                    min-height: 0;
                    overflow-y: auto;
                    padding-right: 2px;
                }

                .wa-campaigns-card {
                    flex: 1 1 0%;
                    min-height: 410px;
                }

                .wa-campaigns-scroll {
                    flex: 1 1 0%;
                    min-height: 364px;
                    max-height: none;
                }

                .wa-dash-kpis-5 {
                    grid-template-columns: repeat(5, minmax(0, 1fr));
                }
            }

            .wa-campaigns-scroll {
                max-height: 364px;
                overflow-y: auto;
            }

            .wa-campaigns-scroll thead th {
                position: sticky;
                top: 0;
                z-index: 10;
            }

            .wa-campaign-row:hover td {
                background-color: #f9fafb;
            }

            .dark .wa-campaign-row:hover td {
                background-color: #030712;
            }

            .wa-campaign-selected td,
            .wa-campaign-selected:hover td {
                background-color: #dbeafe !important;
            }

            .wa-campaign-selected td:first-child {
                box-shadow: inset 4px 0 0 #2563eb;
            }

            .dark .wa-campaign-selected td,
            .dark .wa-campaign-selected:hover td {
                background-color: rgba(30, 58, 138, 0.45) !important;
            }

            .dark .wa-campaign-selected td:first-child {
                box-shadow: inset 4px 0 0 #60a5fa;
            }

            .wa-kpi-card {
                text-align: left;
                cursor: pointer;
                border-radius: 12px;
                border: 1px solid var(--attio-border);
                background-color: var(--attio-surface);
                padding: 15px 16px;
                box-shadow: 0 1px 2px rgba(9, 9, 11, 0.03);
                transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.12s ease;
            }

            .wa-kpi-card:hover {
                border-color: #93c5fd;
                box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
                transform: translateY(-1px);
            }

            .dark .wa-kpi-card:hover {
                border-color: #3b82f6;
            }

            .wa-kpi-card-active {
                border-color: #0284c7 !important;
                box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.14);
            }

            .wa-kpi-label {
                font-size: 12px;
                font-weight: 500;
                color: var(--attio-text-muted);
            }

            .wa-kpi-value {
                margin-top: 6px;
                font-size: 24px;
                font-weight: 600;
                letter-spacing: -0.02em;
                font-variant-numeric: tabular-nums;
                line-height: 1.2;
            }

            .wa-kpi-sub {
                margin-top: 4px;
                font-size: 12px;
                color: var(--attio-text-muted);
            }

            .wa-modal-backdrop {
                position: fixed;
                inset: 0;
                z-index: 10002;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 1rem;
                animation: waModalFadeIn 0.14s ease-out both;
            }

            .wa-modal-panel {
                width: 100%;
                max-width: 720px;
                max-height: 85vh;
                display: flex;
                flex-direction: column;
                animation: waModalPopIn 0.16s cubic-bezier(0.16, 1, 0.3, 1) both;
            }

            .wa-modal-scroll {
                height: clamp(320px, 55vh, 480px);
                min-height: 0;
                overflow-y: auto;
                overflow-x: auto;
            }

            @keyframes waModalFadeIn {
                from {
                    opacity: 0;
                }
                to {
                    opacity: 1;
                }
            }

            @keyframes waModalPopIn {
                from {
                    opacity: 0;
                    transform: translateY(6px) scale(0.985);
                }
                to {
                    opacity: 1;
                    transform: translateY(0) scale(1);
                }
            }
        </style>
    @endPushOnce

    <v-whatsapp-dashboard
        :initial-metrics='@json($initialMetrics)'
        kpi-details-url="{{ route('admin.whatsapp_dashboard.kpi_details') }}"
        chat-url="{{ \Illuminate\Support\Facades\Route::has('admin.whatsapp.index') ? route('admin.whatsapp.index') : '' }}"
    ></v-whatsapp-dashboard>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-whatsapp-dashboard-template"
        >
            <div class="wa-dash-shell">
                <!-- Frozen Top Section: Header + KPI Cards -->
                <div class="wa-dash-frozen">
                    <!-- Open Attio Page Header Bar -->
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h1 class="attio-page-title">
                            @lang('whatsapp_dashboard::app.index.title')
                        </h1>
                    </div>

                    <!-- Row 1: Broadcast KPIs (Sent, Delivered, Read, Replied, Failed) -->
                    <div class="wa-dash-kpis-5">
                        <button
                            type="button"
                            class="wa-kpi-card"
                            :class="{ 'wa-kpi-card-active': kpiModal.open && kpiModal.metric === 'sent' }"
                            @click="openKpiModal('sent')"
                        >
                            <span class="wa-kpi-label">
                                Messages Sent
                            </span>
                            <p class="wa-kpi-value text-gray-900 dark:text-white">
                                @{{ formatNumber(activeBroadcastStats.sent_count) }}
                            </p>
                            <p class="wa-kpi-sub">
                                <template v-if="selectedCampaign">
                                    Selected campaign &middot; @{{ formatNumber(activeBroadcastStats.recipients_count) }} @{{ activeBroadcastStats.recipients_count === 1 ? 'customer' : 'customers' }}
                                </template>
                                <template v-else>
                                    @{{ formatNumber(activeBroadcastStats.campaigns_count) }} @{{ activeBroadcastStats.campaigns_count === 1 ? 'campaign' : 'campaigns' }} &middot; @{{ formatNumber(activeBroadcastStats.recipients_count) }} @{{ activeBroadcastStats.recipients_count === 1 ? 'customer' : 'customers' }}
                                </template>
                            </p>
                        </button>

                        <button
                            type="button"
                            class="wa-kpi-card"
                            :class="{ 'wa-kpi-card-active': kpiModal.open && kpiModal.metric === 'delivered' }"
                            @click="openKpiModal('delivered')"
                        >
                            <span class="wa-kpi-label">
                                Delivered
                            </span>
                            <p class="wa-kpi-value text-emerald-600 dark:text-emerald-400">
                                @{{ formatNumber(activeBroadcastStats.delivered_count) }}
                            </p>
                            <p class="wa-kpi-sub">
                                Received by customers
                            </p>
                        </button>

                        <button
                            type="button"
                            class="wa-kpi-card"
                            :class="{ 'wa-kpi-card-active': kpiModal.open && kpiModal.metric === 'read' }"
                            @click="openKpiModal('read')"
                        >
                            <span class="wa-kpi-label">
                                Messages Read
                            </span>
                            <p class="wa-kpi-value text-indigo-600 dark:text-indigo-400">
                                @{{ formatNumber(activeBroadcastStats.read_count) }}
                            </p>
                            <p class="wa-kpi-sub">
                                Opened by customers
                            </p>
                        </button>

                        <button
                            type="button"
                            class="wa-kpi-card"
                            :class="{ 'wa-kpi-card-active': kpiModal.open && kpiModal.metric === 'replied' }"
                            @click="openKpiModal('replied')"
                        >
                            <span class="wa-kpi-label">
                                Broadcast Replies
                            </span>
                            <p class="wa-kpi-value text-cyan-600 dark:text-cyan-400">
                                @{{ formatNumber(activeBroadcastStats.replied_count) }}
                            </p>
                            <p class="wa-kpi-sub">
                                Customers who replied
                            </p>
                        </button>

                        <button
                            type="button"
                            class="wa-kpi-card"
                            :class="{ 'wa-kpi-card-active': kpiModal.open && kpiModal.metric === 'failed' }"
                            @click="openKpiModal('failed')"
                        >
                            <span class="wa-kpi-label">
                                Failed
                            </span>
                            <p class="wa-kpi-value text-red-600 dark:text-red-400">
                                @{{ formatNumber(activeBroadcastStats.failed_count) }}
                            </p>
                            <p class="wa-kpi-sub">
                                <template v-if="activeBroadcastStats.processing_count > 0">
                                    Processing: @{{ formatNumber(activeBroadcastStats.processing_count) }} campaigns
                                </template>
                                <template v-else>
                                    Undelivered messages
                                </template>
                            </p>
                        </button>
                    </div>
                </div>

                <!-- Scrollable Lower Area -->
                <div class="wa-dash-scroll-area">
                    <!-- Recent Broadcast Campaigns (Scrollable + Clickable) -->
                    <div class="wa-campaigns-card attio-grid-card">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 px-4 py-3 dark:border-gray-800">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">
                                    Recent Broadcast Campaigns
                                </p>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <button
                                    v-if="selectedCampaign"
                                    type="button"
                                    class="attio-btn-outline"
                                    style="height: 28px; padding: 0 10px; font-size: 12px;"
                                    @click="selectedCampaignId = null"
                                >
                                    Reset to All
                                </button>
                                @if (\Illuminate\Support\Facades\Route::has('admin.whatsapp_broadcast.index'))
                                    <a href="{{ route('admin.whatsapp_broadcast.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:underline dark:text-blue-400">
                                        <span>Open Broadcasts</span>
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M7 17 17 7"></path>
                                            <path d="M7 7h10v10"></path>
                                        </svg>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="wa-campaigns-scroll overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="attio-table-head">
                                    <tr>
                                        <th class="bg-gray-50 px-4 py-2.5 font-medium dark:bg-gray-950">Campaign</th>
                                        <th class="bg-gray-50 px-3 py-2.5 font-medium dark:bg-gray-950">Message</th>
                                        <th class="bg-gray-50 px-3 py-2.5 font-medium dark:bg-gray-950">Audience</th>
                                        <th class="bg-gray-50 px-3 py-2.5 font-medium dark:bg-gray-950">Sent By</th>
                                        <th class="bg-gray-50 px-3 py-2.5 font-medium dark:bg-gray-950">Sent At</th>
                                        <th class="bg-gray-50 px-3 py-2.5 font-medium dark:bg-gray-950">Health</th>
                                        <th class="bg-gray-50 px-4 py-2.5 font-medium dark:bg-gray-950">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr v-if="! metrics.recent_campaigns.length">
                                        <td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                            No broadcast campaigns yet.
                                        </td>
                                    </tr>
                                    <tr
                                        v-for="c in metrics.recent_campaigns"
                                        :key="c.id"
                                        class="wa-campaign-row cursor-pointer transition-colors"
                                        :class="{ 'wa-campaign-selected': selectedCampaignId === c.id }"
                                        @click="selectCampaign(c)"
                                    >
                                        <td class="px-4 py-2.5">
                                            <div
                                                class="truncate font-medium"
                                                :class="selectedCampaignId === c.id ? 'text-blue-700 dark:text-blue-300' : 'text-gray-900 dark:text-white'"
                                                style="max-width: 190px;"
                                                :title="c.name"
                                            >
                                                @{{ c.name }}
                                            </div>
                                            <div class="flex items-center gap-1.5 mt-0.5">
                                                <span class="truncate text-xs text-gray-500 dark:text-gray-400" style="max-width: 150px;" :title="c.template_name">
                                                    @{{ c.template_name }}
                                                </span>
                                                <span
                                                    v-if="c.template_category"
                                                    class="attio-count-pill"
                                                    style="height: 18px; padding: 0 6px; font-size: 10px;"
                                                >
                                                    @{{ c.template_category }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                            <div class="truncate" style="max-width: 220px;" :title="c.message_preview || c.template_name">
                                                @{{ c.message_preview || 'Template: ' + c.template_name }}
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div class="font-medium text-gray-900 dark:text-white">
                                                @{{ formatNumber(c.recipients_count) }} @{{ c.recipients_count === 1 ? 'customer' : 'customers' }}
                                            </div>
                                            <div v-if="c.audience_preview" class="truncate text-xs text-gray-500 dark:text-gray-400" style="max-width: 160px;" :title="c.audience_preview">
                                                @{{ c.audience_preview }}
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-2.5 text-gray-700 dark:text-gray-300">
                                            @{{ c.created_by_name || 'System' }}
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-2.5 tabular-nums text-xs text-gray-500 dark:text-gray-400">
                                            @{{ formatShortDate(c.created_at) }}
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div class="flex overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800" style="width: 112px; height: 6px;" :title="healthSummary(c)">
                                                <div
                                                    v-for="seg in healthSegments(c)"
                                                    :key="seg.key"
                                                    :style="{ width: seg.pct + '%', backgroundColor: seg.color }"
                                                ></div>
                                            </div>
                                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                                @{{ healthSummary(c) }}
                                            </p>
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <span
                                                class="attio-status-pill"
                                                :class="attioCampaignStatusClass(c.status)"
                                            >
                                                <span class="attio-status-dot"></span>
                                                <span>@{{ titleCase(c.status) }}</span>
                                            </span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Customers Awaiting Reply -->
                    <div class="attio-grid-card flex-shrink-0">
                        <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3 dark:border-gray-800">
                            <div class="flex items-center gap-2">
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">
                                    Customers Awaiting Reply
                                </p>
                                <span v-if="metrics.pending_enquiries.length" class="attio-count-pill">
                                    @{{ metrics.pending_enquiries.length }}
                                </span>
                            </div>
                            @if (\Illuminate\Support\Facades\Route::has('admin.whatsapp.index'))
                                <a href="{{ route('admin.whatsapp.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-blue-600 hover:underline dark:text-blue-400">
                                    <span>Reply in Chat</span>
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M7 17 17 7"></path>
                                        <path d="M7 7h10v10"></path>
                                    </svg>
                                </a>
                            @endif
                        </div>

                        <div class="max-h-60 overflow-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="attio-table-head">
                                    <tr>
                                        <th class="px-4 py-2.5 font-medium">Customer</th>
                                        <th class="px-3 py-2.5 font-medium">Last Inbound Message</th>
                                        <th class="px-3 py-2.5 font-medium">Broadcast Message</th>
                                        <th class="px-4 py-2.5 text-right font-medium">Received</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr v-if="! metrics.pending_enquiries.length">
                                        <td colspan="4" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">
                                            All customer conversations have been replied to.
                                        </td>
                                    </tr>
                                    <tr
                                        v-for="item in metrics.pending_enquiries"
                                        :key="item.id"
                                        class="attio-table-row cursor-pointer transition-colors hover:bg-gray-50 dark:hover:bg-gray-900/50"
                                        @click="openCustomerChat(item)"
                                    >
                                        <td class="px-4 py-2.5">
                                            <div class="flex items-center gap-2.5">
                                                <span class="attio-avatar-mono">
                                                    @{{ initials(item.customer_name || item.phone) }}
                                                </span>
                                                <div>
                                                    <p class="font-medium text-gray-900 dark:text-white">
                                                        @{{ item.customer_name || item.phone }}
                                                    </p>
                                                    <p v-if="item.customer_name" class="text-xs text-gray-500 dark:text-gray-400">
                                                        @{{ item.phone }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 text-gray-700 dark:text-gray-300">
                                            <div class="truncate" style="max-width: 320px;" :title="item.last_message">
                                                @{{ item.last_message }}
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <div v-if="item.broadcast_campaign_name || item.broadcast_template_name" style="max-width: 280px;">
                                                <p
                                                    class="truncate font-medium text-gray-900 dark:text-white"
                                                    :title="item.broadcast_campaign_name || item.broadcast_template_name"
                                                >
                                                    @{{ item.broadcast_campaign_name || item.broadcast_template_name }}
                                                </p>
                                                <p
                                                    class="truncate text-xs text-gray-500 dark:text-gray-400"
                                                    :title="item.broadcast_message_preview || item.broadcast_template_name"
                                                >
                                                    @{{ item.broadcast_message_preview || item.broadcast_template_name }}
                                                </p>
                                            </div>
                                            <span v-else class="text-xs text-gray-400 dark:text-gray-500">&mdash;</span>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-xs text-gray-500 dark:text-gray-400">
                                            @{{ formatShortDate(item.received_at) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- KPI Recipient Breakdown Modal -->
                <div
                    v-if="kpiModal.open"
                    class="wa-modal-backdrop attio-modal-overlay"
                    @click.self="closeKpiModal"
                >
                    <div
                        class="wa-modal-panel attio-modal-card overflow-hidden"
                        :style="{ maxWidth: selectedCampaign ? '640px' : '740px' }"
                    >
                        <!-- Modal Header -->
                        <div class="attio-modal-header flex-wrap">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="attio-modal-title">
                                        @{{ activeModalMeta.title }}
                                    </h3>
                                    <span
                                        class="attio-count-pill"
                                        :class="activeModalMeta.badgeClass"
                                    >
                                        @{{ formatNumber(kpiModal.total) }}
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                    <template v-if="selectedCampaign">
                                        Campaign: <span class="font-medium text-gray-700 dark:text-gray-200">@{{ selectedCampaign.name }}</span>
                                    </template>
                                    <template v-else>
                                        All broadcast campaigns
                                    </template>
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                <a
                                    v-if="kpiModal.metric === 'replied' && chatUrl"
                                    :href="chatUrl"
                                    class="attio-btn-outline"
                                    style="height: 30px; padding: 0 10px; font-size: 12px;"
                                >
                                    Open Chat
                                </a>
                                <button
                                    type="button"
                                    class="attio-icon-btn"
                                    @click="closeKpiModal"
                                    aria-label="Close modal"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M18 6 6 18"></path>
                                        <path d="m6 6 12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Search Bar -->
                        <div class="attio-card-toolbar">
                            <div class="attio-input-wrap w-full">
                                <svg class="attio-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <path d="m21 21-4.3-4.3"></path>
                                </svg>
                                <input
                                    type="text"
                                    v-model="kpiModal.search"
                                    placeholder="Search customer name, phone number, or campaign..."
                                    class="attio-input has-icon"
                                    @input="onModalSearchInput"
                                >
                            </div>
                        </div>

                        <!-- Modal Table Body -->
                        <div
                            ref="kpiModalScroll"
                            class="wa-modal-scroll"
                            @scroll="onKpiModalScroll"
                        >
                            <div v-if="kpiModal.loading" class="flex h-full items-center justify-center px-4 text-center text-xs text-gray-500 dark:text-gray-400">
                                Loading recipient details...
                            </div>

                            <div v-else-if="kpiModal.error" class="flex h-full items-center justify-center px-4 text-center text-xs text-red-600 dark:text-red-400">
                                @{{ kpiModal.error }}
                            </div>

                            <table v-else class="w-full text-left text-xs">
                                <thead class="attio-table-head sticky top-0 z-10">
                                    <tr>
                                        <th class="px-4 py-2 font-medium">Customer</th>
                                        <th v-if="! selectedCampaign" class="px-3 py-2 font-medium">Campaign</th>

                                        <template v-if="kpiModal.metric === 'sent'">
                                            <th class="px-3 py-2 font-medium">Status</th>
                                            <th class="px-4 py-2 text-right font-medium">Sent At</th>
                                        </template>

                                        <template v-else-if="kpiModal.metric === 'delivered'">
                                            <th class="px-3 py-2 font-medium">Read Status</th>
                                            <th class="px-4 py-2 text-right font-medium">Delivered At</th>
                                        </template>

                                        <template v-else-if="kpiModal.metric === 'read'">
                                            <th class="px-4 py-2 text-right font-medium">Read At</th>
                                        </template>

                                        <template v-else-if="kpiModal.metric === 'replied'">
                                            <th class="px-3 py-2 font-medium">Reply Message</th>
                                            <th class="px-4 py-2 text-right font-medium">Replied At</th>
                                        </template>

                                        <template v-else-if="kpiModal.metric === 'failed'">
                                            <th class="px-3 py-2 font-medium">Failure Reason</th>
                                            <th class="px-4 py-2 text-right font-medium">Time</th>
                                        </template>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr v-if="! kpiModal.items.length">
                                        <td :colspan="modalColSpan" class="px-4 py-10 text-center text-gray-500 dark:text-gray-400">
                                            @{{ activeModalMeta.emptyText }}
                                        </td>
                                    </tr>
                                    <tr
                                        v-for="item in kpiModal.items"
                                        :key="item.id"
                                        class="attio-table-row"
                                    >
                                        <td class="px-4 py-2">
                                            <div class="flex items-center gap-2.5">
                                                <span class="attio-avatar-mono">
                                                    @{{ initials(item.customer_name || item.mobile_number) }}
                                                </span>
                                                <div class="min-w-0">
                                                    <p class="truncate font-medium text-gray-900 dark:text-white" style="max-width: 180px;">
                                                        @{{ item.customer_name || item.mobile_number }}
                                                    </p>
                                                    <p v-if="item.customer_name" class="text-xs text-gray-500 dark:text-gray-400">
                                                        @{{ item.mobile_number }}
                                                    </p>
                                                </div>
                                            </div>
                                        </td>

                                        <td v-if="! selectedCampaign" class="px-3 py-2">
                                            <div class="truncate font-medium text-gray-800 dark:text-gray-200" style="max-width: 160px;" :title="item.campaign_name">
                                                @{{ item.campaign_name }}
                                            </div>
                                            <div class="truncate text-xs text-gray-500 dark:text-gray-400" style="max-width: 160px;" :title="item.template_name">
                                                @{{ item.template_name }}
                                            </div>
                                        </td>

                                        <template v-if="kpiModal.metric === 'sent'">
                                            <td class="px-3 py-2">
                                                <span
                                                    class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                                                    :class="logStatusClass(item.status)"
                                                >
                                                    @{{ titleCase(item.status) }}
                                                </span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-2 text-right tabular-nums text-xs text-gray-500 dark:text-gray-400">
                                                @{{ formatShortDate(item.sent_at || item.created_at) }}
                                            </td>
                                        </template>

                                        <template v-else-if="kpiModal.metric === 'delivered'">
                                            <td class="px-3 py-2">
                                                <span
                                                    v-if="item.status === 'read' || item.read_at"
                                                    class="inline-flex rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300"
                                                >
                                                    Read
                                                </span>
                                                <span
                                                    v-else
                                                    class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                                                >
                                                    Not read yet
                                                </span>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-2 text-right tabular-nums text-xs text-gray-500 dark:text-gray-400">
                                                @{{ formatShortDate(item.delivered_at || item.read_at || item.sent_at) }}
                                            </td>
                                        </template>

                                        <template v-else-if="kpiModal.metric === 'read'">
                                            <td class="whitespace-nowrap px-4 py-2 text-right tabular-nums text-xs text-gray-500 dark:text-gray-400">
                                                @{{ formatShortDate(item.read_at || item.delivered_at) }}
                                            </td>
                                        </template>

                                        <template v-else-if="kpiModal.metric === 'replied'">
                                            <td class="px-3 py-2 text-gray-700 dark:text-gray-300">
                                                <div class="truncate" style="max-width: 240px;" :title="item.reply_message || 'Customer replied'">
                                                    @{{ item.reply_message || 'Replied to broadcast' }}
                                                </div>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-2 text-right tabular-nums text-xs text-gray-500 dark:text-gray-400">
                                                @{{ formatShortDate(item.replied_at) }}
                                            </td>
                                        </template>

                                        <template v-else-if="kpiModal.metric === 'failed'">
                                            <td class="px-3 py-2 text-red-600 dark:text-red-400">
                                                <div class="max-w-xs break-words">
                                                    @{{ item.error_message || 'Delivery failed' }}
                                                </div>
                                            </td>
                                            <td class="whitespace-nowrap px-4 py-2 text-right tabular-nums text-xs text-gray-500 dark:text-gray-400">
                                                @{{ formatShortDate(item.sent_at || item.created_at) }}
                                            </td>
                                        </template>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Modal Footer -->
                        <div class="attio-modal-footer text-xs text-gray-500 dark:text-gray-400" style="justify-content: space-between;">
                            <div class="flex items-center gap-2.5">
                                <span>
                                    Showing @{{ formatNumber(kpiModal.items.length) }} of @{{ formatNumber(kpiModal.total) }} @{{ kpiModal.total === 1 ? 'record' : 'records' }}
                                </span>
                                <button
                                    v-if="kpiModal.hasMore"
                                    type="button"
                                    class="attio-btn-outline"
                                    style="height: 26px; padding: 0 9px; font-size: 11.5px;"
                                    :disabled="kpiModal.loadingMore"
                                    @click="loadMoreKpiDetails"
                                >
                                    @{{ kpiModal.loadingMore ? 'Loading...' : 'Load more' }}
                                </button>
                            </div>
                            <button
                                type="button"
                                class="attio-btn-outline"
                                style="height: 30px; padding: 0 12px; font-size: 12px;"
                                @click="closeKpiModal"
                            >
                                Done
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </script>

        <script type="module">
            app.component('v-whatsapp-dashboard', {
                template: '#v-whatsapp-dashboard-template',

                props: {
                    initialMetrics: {
                        type: Object,
                        required: true,
                    },
                    kpiDetailsUrl: {
                        type: String,
                        required: true,
                    },
                    chatUrl: {
                        type: String,
                        default: '',
                    },
                },

                data() {
                    return {
                        metrics: this.initialMetrics,
                        selectedCampaignId: null,
                        kpiModal: {
                            open: false,
                            metric: 'sent',
                            search: '',
                            loading: false,
                            loadingMore: false,
                            hasMore: false,
                            error: null,
                            total: 0,
                            items: [],
                        },
                        searchTimer: null,
                    };
                },

                mounted() {
                    window.addEventListener('keydown', this.handleKeydown);
                },

                beforeUnmount() {
                    window.removeEventListener('keydown', this.handleKeydown);
                    if (this.searchTimer) {
                        clearTimeout(this.searchTimer);
                    }
                },

                computed: {
                    activeModalMeta() {
                        const map = {
                            sent: {
                                title: 'Messages Sent',
                                badgeClass: 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200',
                                emptyText: 'No sent broadcast messages found.',
                            },
                            delivered: {
                                title: 'Delivered Messages',
                                badgeClass: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300',
                                emptyText: 'No delivered broadcast messages found.',
                            },
                            read: {
                                title: 'Messages Read',
                                badgeClass: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300',
                                emptyText: 'No read broadcast messages found.',
                            },
                            replied: {
                                title: 'Broadcast Replies',
                                badgeClass: 'bg-cyan-50 text-cyan-700 dark:bg-cyan-950/60 dark:text-cyan-300',
                                emptyText: 'No customer replies to broadcasts yet.',
                            },
                            failed: {
                                title: 'Failed Messages',
                                badgeClass: 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300',
                                emptyText: 'No failed broadcast deliveries found.',
                            },
                        };

                        return map[this.kpiModal.metric] || map.sent;
                    },

                    modalColSpan() {
                        const base = this.selectedCampaign ? 1 : 2;
                        if (this.kpiModal.metric === 'read') {
                            return base + 1;
                        }

                        return base + 2;
                    },

                    selectedCampaign() {
                        if (! this.selectedCampaignId) {
                            return null;
                        }

                        const list = Array.isArray(this.metrics?.recent_campaigns) ? this.metrics.recent_campaigns : [];

                        return list.find(c => Number(c.id) === Number(this.selectedCampaignId)) || null;
                    },

                    activeBroadcastStats() {
                        if (! this.selectedCampaign) {
                            return this.metrics.broadcast || {};
                        }

                        const c = this.selectedCampaign;

                        return {
                            campaigns_count: 1,
                            processing_count: String(c.status || '').toLowerCase() === 'processing' ? 1 : 0,
                            recipients_count: c.recipients_count || 0,
                            sent_count: c.sent_count || 0,
                            delivered_count: c.delivered_count || 0,
                            read_count: c.read_count || 0,
                            replied_count: c.replied_count || 0,
                            failed_count: c.failed_count || 0,
                            delivery_rate: c.delivery_rate || 0,
                            read_rate: c.read_rate || 0,
                            reply_rate: c.reply_rate || 0,
                            failure_rate: c.failure_rate || 0,
                        };
                    },
                },

                methods: {
                    formatNumber(value) {
                        return Number(value || 0).toLocaleString();
                    },

                    formatShortDate(value) {
                        if (! value) {
                            return '-';
                        }
                        const d = new Date(value);
                        if (Number.isNaN(d.getTime())) {
                            return value;
                        }

                        return d.toLocaleString(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
                    },

                    campaignStatusClass(status) {
                        const lower = String(status || '').toLowerCase();
                        if (lower === 'completed') {
                            return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300';
                        }
                        if (lower === 'failed') {
                            return 'bg-red-50 text-red-700 dark:bg-red-950/50 dark:text-red-300';
                        }

                        return 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300';
                    },

                    attioCampaignStatusClass(status) {
                        const lower = String(status || '').toLowerCase();
                        if (lower === 'completed') {
                            return 'is-approved';
                        }
                        if (lower === 'failed') {
                            return 'is-rejected';
                        }

                        return 'is-pending';
                    },

                    titleCase(value) {
                        const str = String(value || '').trim();
                        if (! str) {
                            return '—';
                        }

                        return str.charAt(0).toUpperCase() + str.slice(1).toLowerCase();
                    },

                    initials(name) {
                        const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
                        if (! parts.length) {
                            return '?';
                        }
                        if (parts.length >= 2) {
                            return (parts[0][0] + parts[1][0]).toUpperCase();
                        }

                        return parts[0].slice(0, 2).toUpperCase();
                    },

                    selectCampaign(campaign) {
                        if (! campaign || ! campaign.id) {
                            return;
                        }

                        this.selectedCampaignId = Number(this.selectedCampaignId) === Number(campaign.id)
                            ? null
                            : campaign.id;
                    },

                    openCustomerChat(item) {
                        if (! this.chatUrl || ! item?.phone) {
                            return;
                        }

                        const sep = this.chatUrl.includes('?') ? '&' : '?';
                        window.location.href = `${this.chatUrl}${sep}phone=${encodeURIComponent(item.phone)}`;
                    },

                    healthSegments(campaign) {
                        const total = Math.max(1, Number(campaign.recipients_count || 0));
                        const replied = Math.min(total, Number(campaign.replied_count || 0));
                        const read = Math.max(0, Math.min(total, Number(campaign.read_count || 0)) - replied);
                        const delivered = Math.max(0, Math.min(total, Number(campaign.delivered_count || 0)) - read - replied);
                        const failed = Math.min(total, Number(campaign.failed_count || 0));
                        const sentPending = Math.max(0, Math.min(total, Number(campaign.sent_count || 0)) - delivered - read - replied);

                        return [
                            { key: 'replied', pct: (replied / total) * 100, color: '#06b6d4' },
                            { key: 'read', pct: (read / total) * 100, color: '#6366f1' },
                            { key: 'delivered', pct: (delivered / total) * 100, color: '#10b981' },
                            { key: 'sent', pct: (sentPending / total) * 100, color: '#93c5fd' },
                            { key: 'failed', pct: (failed / total) * 100, color: '#ef4444' },
                        ].filter(seg => seg.pct > 0);
                    },

                    healthSummary(campaign) {
                        const parts = [];
                        if (Number(campaign.replied_count || 0) > 0) {
                            parts.push(campaign.replied_count + (campaign.replied_count === 1 ? ' reply' : ' replies'));
                        }
                        if (Number(campaign.read_count || 0) > 0) {
                            parts.push(campaign.read_rate + '% read');
                        } else if (Number(campaign.delivered_count || 0) > 0) {
                            parts.push(campaign.delivery_rate + '% delivered');
                        }
                        if (Number(campaign.failed_count || 0) > 0) {
                            parts.push(campaign.failed_count + ' failed');
                        }

                        if (! parts.length) {
                            return Number(campaign.sent_count || 0) > 0 ? 'Sent · awaiting delivery' : 'Queued';
                        }

                        return parts.join(' · ');
                    },

                    logStatusClass(status) {
                        const lower = String(status || '').toLowerCase();
                        if (lower === 'read') {
                            return 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300';
                        }
                        if (lower === 'delivered') {
                            return 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
                        }
                        if (lower === 'failed') {
                            return 'bg-red-50 text-red-700 dark:bg-red-950/60 dark:text-red-300';
                        }

                        return 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300';
                    },

                    handleKeydown(event) {
                        if (event.key === 'Escape' && this.kpiModal.open) {
                            this.closeKpiModal();
                        }
                    },

                    openKpiModal(metric) {
                        this.kpiModal.open = true;
                        this.kpiModal.metric = metric;
                        this.kpiModal.search = '';
                        this.kpiModal.items = [];
                        this.kpiModal.total = 0;
                        this.kpiModal.hasMore = false;
                        this.kpiModal.loadingMore = false;
                        this.fetchKpiDetails(false);
                    },

                    closeKpiModal() {
                        this.kpiModal.open = false;
                        if (this.searchTimer) {
                            clearTimeout(this.searchTimer);
                            this.searchTimer = null;
                        }
                    },

                    onModalSearchInput() {
                        if (this.searchTimer) {
                            clearTimeout(this.searchTimer);
                        }
                        this.searchTimer = setTimeout(() => {
                            this.fetchKpiDetails(false);
                        }, 250);
                    },

                    onKpiModalScroll(event) {
                        const el = event?.target;
                        if (! el || this.kpiModal.loading || this.kpiModal.loadingMore || ! this.kpiModal.hasMore) {
                            return;
                        }
                        if (el.scrollTop + el.clientHeight >= el.scrollHeight - 80) {
                            this.loadMoreKpiDetails();
                        }
                    },

                    loadMoreKpiDetails() {
                        if (this.kpiModal.loading || this.kpiModal.loadingMore || ! this.kpiModal.hasMore) {
                            return;
                        }
                        this.fetchKpiDetails(true);
                    },

                    async fetchKpiDetails(append = false) {
                        if (append) {
                            this.kpiModal.loadingMore = true;
                        } else {
                            this.kpiModal.loading = true;
                            this.kpiModal.error = null;
                        }

                        try {
                            const offset = append ? this.kpiModal.items.length : 0;
                            const params = new URLSearchParams({
                                metric: this.kpiModal.metric,
                                limit: '200',
                                offset: String(offset),
                            });

                            if (this.selectedCampaignId) {
                                params.set('campaign_id', String(this.selectedCampaignId));
                            }
                            if (this.kpiModal.search.trim() !== '') {
                                params.set('search', this.kpiModal.search.trim());
                            }

                            const res = await fetch(this.kpiDetailsUrl + '?' + params.toString(), {
                                headers: {
                                    Accept: 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                            });

                            if (! res.ok) {
                                throw new Error('Unable to load KPI recipient details.');
                            }

                            const payload = await res.json();
                            const data = payload?.data || {};
                            const nextItems = Array.isArray(data.items) ? data.items : [];
                            this.kpiModal.total = Number(data.total || 0);
                            this.kpiModal.hasMore = Boolean(data.has_more);
                            this.kpiModal.items = append
                                ? [...this.kpiModal.items, ...nextItems]
                                : nextItems;
                        } catch (err) {
                            this.kpiModal.error = err?.message || 'Failed to load recipient details.';
                        } finally {
                            this.kpiModal.loading = false;
                            this.kpiModal.loadingMore = false;
                        }
                    },
                },
            });
        </script>
    @endPushOnce
</x-admin::layouts>
