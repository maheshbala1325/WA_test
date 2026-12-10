<x-admin::layouts>
    <x-slot:title>
        {{ menu()->getLabel('dashboard', 'Agent Operations Dashboard') }}
    </x-slot>

    <!-- Agent Operations Root Vue Component -->
    <v-agent-operations-dashboard></v-agent-operations-dashboard>

    @pushOnce('styles')
        <style>
            .split-operational-desk {
                display: grid !important;
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) !important;
                gap: 20px !important;
                align-items: start !important;
            }
            @media (max-width: 768px) {
                .split-operational-desk {
                    grid-template-columns: minmax(0, 1fr) !important;
                }
            }
            .my-work-table-container {
                position: relative;
            }
            .my-work-table-container table {
                border-collapse: separate !important;
                border-spacing: 0 !important;
            }
            .my-work-table-container thead th {
                position: sticky !important;
                top: 0 !important;
                z-index: 40 !important;
                background-color: #f8fafc !important;
                border-bottom: 1px solid #e2e8f0 !important;
                box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            }
            .dark .my-work-table-container thead th {
                background-color: #111827 !important;
                border-bottom: 1px solid #1f2937 !important;
            }
            .my-work-table-container tbody td {
                border-bottom: 1px solid #f1f5f9;
            }
            .dark .my-work-table-container tbody td {
                border-bottom: 1px solid #1f2937;
            }
        </style>
    @endPushOnce

    @pushOnce('scripts')
        <script type="text/x-template" id="v-agent-operations-dashboard-template">
            <div class="flex flex-col gap-5 pb-16">
                <style>
                    .split-operational-desk {
                        display: grid !important;
                        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) !important;
                        gap: 20px !important;
                        align-items: start !important;
                    }
                    @media (max-width: 768px) {
                        .split-operational-desk {
                            grid-template-columns: minmax(0, 1fr) !important;
                        }
                    }
                </style>
                <!-- 1. Header Greeting & Presence Bar -->
                <div class="flex items-center justify-between gap-4 flex-wrap">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">
                            @{{ greetingText }}, {{ $user->name ?? 'Agent 1' }}
                        </h1>
                    </div>

                </div>

                <!-- 2. Top Metric & Pipeline Cards Grid -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px;">
                    <div
                        v-for="card in topMetricCards"
                        :key="card.id || card.name"
                        class="p-3.5 rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 select-none flex flex-col justify-between"
                        style="min-height: 106px;"
                    >
                        <!-- Top Header -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 truncate block">
                                    @{{ card.name }}
                                </span>
                                <span 
                                    v-if="card.isNewLeads && card.count > 0" 
                                    class="inline-block text-[10px] font-bold text-amber-600 dark:text-amber-400 mt-0.5"
                                >
                                    @{{ card.count }} pending
                                </span>
                                <span 
                                    v-else-if="card.count > 0" 
                                    class="inline-block text-[10px] font-medium text-emerald-600 dark:text-emerald-400 mt-0.5"
                                >
                                    Active pipeline
                                </span>
                                <span 
                                    v-else 
                                    class="inline-block text-[10px] text-gray-400 mt-0.5"
                                >
                                    0 active
                                </span>
                            </div>
                            <div
                                :style="{ backgroundColor: card.iconBg, color: card.iconColor }"
                                class="h-8 w-8 rounded-lg flex items-center justify-center shrink-0 shadow-2xs"
                            >
                                <!-- New Leads Icon (User with Plus Badge) -->
                                <svg v-if="card.iconType === 'new_leads'" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="8.5" cy="7" r="4"></circle>
                                    <line x1="20" y1="8" x2="20" y2="14"></line>
                                    <line x1="23" y1="11" x2="17" y2="11"></line>
                                </svg>

                                <!-- Chits Icon (Stacked Coins / Chit Fund Wealth Pool) -->
                                <svg v-else-if="card.iconType === 'chits'" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <ellipse cx="12" cy="5" rx="8" ry="3"></ellipse>
                                    <path d="M4 5v5c0 1.66 3.58 3 8 3s8-1.34 8-3V5"></path>
                                    <path d="M4 10v5c0 1.66 3.58 3 8 3s8-1.34 8-3v-5"></path>
                                    <path d="M4 15v4c0 1.66 3.58 3 8 3s8-1.34 8-3v-4"></path>
                                </svg>

                                <!-- Loans Icon (Bank / Landmark Credit Disbursement) -->
                                <svg v-else-if="card.iconType === 'loans'" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="3" y1="22" x2="21" y2="22"></line>
                                    <line x1="6" y1="18" x2="6" y2="11"></line>
                                    <line x1="10" y1="18" x2="10" y2="11"></line>
                                    <line x1="14" y1="18" x2="14" y2="11"></line>
                                    <line x1="18" y1="18" x2="18" y2="11"></line>
                                    <polygon points="12 2 20 7 4 7"></polygon>
                                </svg>

                                <!-- Insurance Icon (Shield Check / Policy Protection) -->
                                <svg v-else-if="card.iconType === 'insurance'" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                    <polyline points="9 12 11 14 15 10"></polyline>
                                </svg>

                                <!-- Partners Onboarding / Channel Icon (Partner Agent / Network) -->
                                <svg v-else-if="card.iconType === 'partners'" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <polyline points="16 11 18 13 22 9"></polyline>
                                </svg>

                                <!-- Default / General Pipeline Icon (Sales Pipeline Funnel) -->
                                <svg v-else class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                                </svg>
                            </div>
                        </div>

                        <!-- Bottom Metric & Status Tag -->
                        <div class="flex items-baseline justify-between mt-3 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <div class="text-2xl font-black text-gray-900 dark:text-white leading-none">
                                @{{ card.count }}
                            </div>
                            <span 
                                v-if="card.isNewLeads && card.count > 0"
                                class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-rose-100 dark:bg-rose-900/40 text-rose-700 dark:text-rose-300"
                            >
                                Action req.
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 3. Pipeline Analytics, Donut Chart & Cumulative Daily Ledger (Positioned between Cards and My Work) -->
                <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-sm p-5 flex flex-col gap-5">
                    <!-- Section Header & Controls -->
                    <div class="flex items-center justify-between gap-4 flex-wrap pb-4 border-b border-gray-100 dark:border-gray-800">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xl">📊</span>
                                <h2 class="text-base font-bold text-gray-900 dark:text-white tracking-tight">
                                    Pipeline Performance & Work Analytics
                                </h2>
                            </div>
                            <p class="text-xs text-gray-400 mt-0.5">
                                Track agent stage progression, pending follow-ups, and live stage distribution
                            </p>
                        </div>

                        <!-- Controls: Pipeline Selector, Agent Selector, Timeframe Filter -->
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <!-- Pipeline Selector Dropdown -->
                            <div class="flex items-center gap-1.5">
                                <label class="text-xs font-semibold text-gray-500">Pipeline:</label>
                                <select
                                    v-model="selectedPipelineId"
                                    @change="fetchPipelineAnalytics"
                                    class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs font-bold text-gray-800 dark:text-gray-100 focus:outline-blue-500 shadow-2xs"
                                >
                                    <option v-for="pipe in analyticsPipelines" :key="pipe.id" :value="pipe.id">
                                        @{{ pipe.name }}
                                    </option>
                                </select>
                            </div>

                            <!-- Agent Selector Dropdown (for Managers/Admins) -->
                            <div v-if="isAnalyticsSuperAdmin" class="flex items-center gap-1.5">
                                <label class="text-xs font-semibold text-gray-500">Agent:</label>
                                <select
                                    v-model="selectedAnalyticsUserId"
                                    @change="fetchPipelineAnalytics"
                                    class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs font-bold text-gray-800 dark:text-gray-100 focus:outline-blue-500 shadow-2xs"
                                >
                                    <option value="all">👥 All Agents</option>
                                    <option v-for="agent in analyticsAgents" :key="agent.id" :value="agent.id">
                                        👤 @{{ agent.name }}
                                    </option>
                                </select>
                            </div>

                            <!-- Timeframe Presets Pill Selector -->
                            <div class="flex items-center p-0.5 bg-gray-100 dark:bg-gray-800 rounded-lg text-xs font-semibold">
                                <button
                                    type="button"
                                    @click="setAnalyticsDateRange('today')"
                                    :class="analyticsDateRange === 'today' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-xs font-bold' : 'text-gray-600 hover:text-gray-900'"
                                    class="px-2.5 py-1 rounded-md transition-all cursor-pointer text-xs"
                                >
                                    Today
                                </button>
                                <button
                                    type="button"
                                    @click="setAnalyticsDateRange('yesterday')"
                                    :class="analyticsDateRange === 'yesterday' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-xs font-bold' : 'text-gray-600 hover:text-gray-900'"
                                    class="px-2.5 py-1 rounded-md transition-all cursor-pointer text-xs"
                                >
                                    Yesterday
                                </button>
                                <button
                                    type="button"
                                    @click="setAnalyticsDateRange('week')"
                                    :class="analyticsDateRange === 'week' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-xs font-bold' : 'text-gray-600 hover:text-gray-900'"
                                    class="px-2.5 py-1 rounded-md transition-all cursor-pointer text-xs"
                                >
                                    This Week
                                </button>
                                <button
                                    type="button"
                                    @click="setAnalyticsDateRange('month')"
                                    :class="analyticsDateRange === 'month' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-xs font-bold' : 'text-gray-600 hover:text-gray-900'"
                                    class="px-2.5 py-1 rounded-md transition-all cursor-pointer text-xs"
                                >
                                    This Month
                                </button>
                                <button
                                    type="button"
                                    @click="analyticsDateRange = 'day'; updateAnalyticsDates(); fetchPipelineAnalytics()"
                                    :class="analyticsDateRange === 'day' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-xs font-bold' : 'text-gray-600 hover:text-gray-900'"
                                    class="px-2.5 py-1 rounded-md transition-all cursor-pointer text-xs"
                                >
                                    Single Day
                                </button>
                                <button
                                    type="button"
                                    @click="analyticsDateRange = 'custom'"
                                    :class="analyticsDateRange === 'custom' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-xs font-bold' : 'text-gray-600 hover:text-gray-900'"
                                    class="px-2.5 py-1 rounded-md transition-all cursor-pointer text-xs"
                                >
                                    Custom Range
                                </button>
                            </div>

                            <!-- Single Day Date Picker -->
                            <div v-if="analyticsDateRange === 'day'" class="flex items-center gap-1.5">
                                <input
                                    type="date"
                                    v-model="analyticsSingleDay"
                                    @change="fetchPipelineAnalytics"
                                    class="px-2 py-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs text-gray-800 dark:text-gray-100"
                                >
                            </div>

                            <!-- Custom Date Range Picker (From -> To) -->
                            <div v-if="analyticsDateRange === 'custom'" class="flex items-center gap-1.5 text-xs">
                                <input
                                    type="date"
                                    v-model="analyticsStartDate"
                                    class="px-2 py-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs text-gray-800 dark:text-gray-100"
                                >
                                <span class="text-gray-400">to</span>
                                <input
                                    type="date"
                                    v-model="analyticsEndDate"
                                    class="px-2 py-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs text-gray-800 dark:text-gray-100"
                                >
                                <button
                                    type="button"
                                    @click="fetchPipelineAnalytics"
                                    class="px-2.5 py-1 rounded-md bg-blue-600 text-white font-bold hover:bg-blue-700 text-xs"
                                >
                                    Apply
                                </button>
                            </div>

                            <!-- Excel Download Button -->
                            <button
                                type="button"
                                @click="exportPipelineAnalytics"
                                :disabled="isExportingAnalytics"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-emerald-300 dark:border-emerald-700 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-xs font-bold transition-all shadow-2xs cursor-pointer disabled:opacity-50"
                                title="Download Excel for current filter"
                            >
                                <span v-if="isExportingAnalytics" class="animate-spin text-xs">⏳</span>
                                <span v-else class="text-xs">📥</span>
                                <span>Export Excel</span>
                            </button>
                        </div>
                    </div>

                    <!-- Flow Equation KPI Banner: Backlog Leads + New Assigned - Reached Out = Unattended -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-gray-50/70 dark:bg-gray-800/40 p-3 rounded-xl border border-gray-100 dark:border-gray-800">
                        <!-- Step 1: Backlog Leads -->
                        <div class="flex items-center gap-3 p-2.5 rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-2xs">
                            <span class="h-9 w-9 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-600 flex items-center justify-center font-bold text-base shrink-0">
                                📥
                            </span>
                            <div class="min-w-0">
                                <div class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Backlog Leads</div>
                                <div class="text-lg font-black text-gray-900 dark:text-white">
                                    @{{ flowOpeningBalance }}
                                </div>
                                <div class="text-[10px] text-gray-400 truncate">Unassigned pool</div>
                            </div>
                        </div>

                        <!-- Step 2: New Assigned -->
                        <div class="flex items-center gap-3 p-2.5 rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-2xs">
                            <span class="h-9 w-9 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 flex items-center justify-center font-bold text-base shrink-0">
                                📋
                            </span>
                            <div class="min-w-0">
                                <div class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">New Assigned</div>
                                <div class="text-lg font-black text-emerald-600 dark:text-emerald-400">
                                    @{{ flowNewAssigned }}
                                </div>
                                <div class="text-[10px] text-gray-400 truncate">Assigned in period</div>
                            </div>
                        </div>

                        <!-- Step 3: Reached Out -->
                        <div class="flex items-center gap-3 p-2.5 rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-2xs">
                            <span class="h-9 w-9 rounded-lg bg-purple-50 dark:bg-purple-950/40 text-purple-600 flex items-center justify-center font-bold text-base shrink-0">
                                ⚡
                            </span>
                            <div class="min-w-0">
                                <div class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Reached Out</div>
                                <div class="text-lg font-black text-purple-600 dark:text-purple-400">
                                    @{{ flowTransitionedActive }}
                                </div>
                                <div class="text-[10px] text-gray-400 truncate">Progressed to working stages</div>
                            </div>
                        </div>

                        <!-- Step 4: Unattended -->
                        <div class="flex items-center gap-3 p-2.5 rounded-lg bg-amber-50/60 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 shadow-2xs">
                            <span class="h-9 w-9 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-base shrink-0">
                                ⏱️
                            </span>
                            <div class="min-w-0">
                                <div class="text-[11px] font-extrabold text-amber-800 dark:text-amber-200 uppercase tracking-wider">Unattended</div>
                                <div class="text-lg font-black text-amber-700 dark:text-amber-300">
                                    @{{ flowPendingTally }}
                                </div>
                                <div class="text-[10px] text-amber-600 dark:text-amber-400 truncate font-semibold">Awaiting first contact</div>
                            </div>
                        </div>
                    </div>

                    <!-- Split Desk: Left = Donut Chart + Slices Legend | Right = Cumulative Stage Ledger -->
                    <div style="display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 20px; align-items: start;">
                        <!-- Left Card: Pipeline Donut Chart -->
                        <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4 flex flex-col gap-4 shadow-xs">
                            <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                                        @{{ analyticsData.selected_pipeline_name || 'Pipeline' }} &bull; Stage Breakdown
                                    </h3>
                                    <p class="text-[11px] text-gray-400">
                                        Click any slice or stage to view matching leads
                                    </p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    Total: @{{ donutTotalLeads }}
                                </span>
                            </div>

                            <!-- Donut Graphic + Center Label -->
                            <div class="flex items-center justify-center py-2 relative">
                                <svg class="w-48 h-48 transform -rotate-90" viewBox="0 0 160 160">
                                    <!-- Background circle track (preserves before stroke-width 24, lights up in stage color when hovered) -->
                                    <circle
                                        cx="80"
                                        cy="80"
                                        r="60"
                                        :stroke="(hoveredSlice && donutTotalLeads === 0) ? hoveredSlice.color : '#f1f5f9'"
                                        stroke-width="24"
                                        fill="transparent"
                                        class="dark:stroke-gray-800 transition-colors duration-200"
                                    />

                                    <!-- Reactive Donut Segments via SVG Dasharray (preserves before stroke-width 24) -->
                                    <template v-for="(slice, sIdx) in donutSlices" :key="slice.stage_id">
                                        <circle
                                            v-if="slice.count > 0"
                                            cx="80"
                                            cy="80"
                                            r="60"
                                            fill="transparent"
                                            :stroke="slice.color"
                                            stroke-width="24"
                                            :stroke-dasharray="getSliceDashArray(slice)"
                                            :stroke-dashoffset="getSliceDashOffset(sIdx)"
                                            class="transition-all duration-300 cursor-pointer hover:opacity-80"
                                            @click="goToSliceLeads(slice)"
                                            @mouseenter="hoveredSlice = slice"
                                            @mouseleave="hoveredSlice = null"
                                        />
                                    </template>
                                </svg>

                                <!-- Donut Center Stat -->
                                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none text-center">
                                    <div style="max-width: 90px; width: 90px; margin: 0 auto; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center;">
                                        <span class="text-2xl font-black text-gray-900 dark:text-white leading-none mb-1">
                                            @{{ hoveredSlice ? hoveredSlice.count : donutTotalLeads }}
                                        </span>
                                        <span
                                            class="font-bold text-gray-500 dark:text-gray-400"
                                            style="font-size: 8.5px; line-height: 1.15; word-break: break-word; overflow-wrap: break-word; white-space: normal; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; max-height: 32px;"
                                        >
                                            @{{ hoveredSlice ? hoveredSlice.name : 'Total Leads' }}
                                        </span>
                                        <span v-if="hoveredSlice" class="text-[10px] font-extrabold text-blue-600 mt-0.5">
                                            @{{ hoveredSlice.percentage }}%
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Stage Legend List (Clickable Drill-down rows) -->
                            <div class="space-y-1.5 max-h-[220px] overflow-y-auto pr-1">
                                <div
                                    v-for="slice in donutSlices"
                                    :key="slice.stage_id"
                                    @click="goToSliceLeads(slice)"
                                    @mouseenter="hoveredSlice = slice"
                                    @mouseleave="hoveredSlice = null"
                                    :class="(hoveredSlice && hoveredSlice.stage_id === slice.stage_id) ? 'bg-blue-50/70 border-blue-200' : 'bg-gray-50/40 hover:bg-gray-50 border-gray-100'"
                                    class="px-2.5 py-1.5 rounded-lg border transition-all cursor-pointer flex items-center justify-between text-xs group"
                                >
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="h-3 w-3 rounded-full shrink-0" :style="{ backgroundColor: slice.color }"></span>
                                        <span class="font-bold text-gray-800 dark:text-gray-200 truncate">
                                            @{{ slice.name }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="font-mono font-bold text-gray-900 dark:text-white">
                                            @{{ slice.count }}
                                        </span>
                                        <span class="text-[10px] font-semibold text-gray-400 min-w-[32px] text-right">
                                            (@{{ slice.percentage }}%)
                                        </span>
                                        <span class="text-gray-400 group-hover:text-blue-600 transition-colors text-[11px]">
                                            ➔
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Card: Cumulative Stage Movement Ledger -->
                        <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 p-4 flex flex-col gap-3 shadow-xs">
                            <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                                        Cumulative Daily Stage Ledger
                                    </h3>
                                    <p class="text-[11px] text-gray-400">
                                        Real-time chronological audit of agent stage transitions
                                    </p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                    @{{ ledgerEntries.length }} Recorded
                                </span>
                            </div>

                            <!-- Ledger Table Container -->
                            <div style="max-height: 420px; overflow-y: auto;" class="pr-1">
                                <div v-if="ledgerEntries.length === 0" class="py-12 text-center text-xs text-gray-400">
                                    No stage movements recorded for this pipeline in the selected timeframe.
                                </div>
                                <div v-else class="space-y-2">
                                    <div
                                        v-for="entry in ledgerEntries"
                                        :key="entry.id"
                                        class="p-2.5 rounded-lg border border-gray-100 dark:border-gray-800 bg-gray-50/40 dark:bg-gray-800/30 flex flex-col gap-1.5 hover:shadow-2xs transition-all"
                                    >
                                        <!-- Top Row: Customer Name (Link to Lead), Phone (Plain Text, Not Clickable), and Timestamp -->
                                        <div class="flex items-center justify-between gap-2 flex-wrap text-xs">
                                            <div class="flex items-center gap-2 min-w-0 flex-wrap">
                                                <a
                                                    :href="entry.view_url"
                                                    class="font-bold text-gray-900 dark:text-white hover:text-blue-600 transition-colors"
                                                >
                                                    @{{ entry.person_name || entry.lead_title }}
                                                </a>
                                                <span v-if="entry.person_phone" class="inline-flex items-center gap-1 text-[11px] text-gray-600 dark:text-gray-300 font-medium select-text">
                                                    <svg class="w-3 h-3 text-gray-400 dark:text-gray-500 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                                    </svg>
                                                    @{{ entry.person_phone }}
                                                </span>
                                                <span class="text-[10px] font-mono text-gray-400">
                                                    #@{{ entry.lead_id }}
                                                </span>
                                            </div>
                                            <span class="text-[10px] text-gray-400 font-mono shrink-0">
                                                @{{ entry.timestamp_human }}
                                            </span>
                                        </div>

                                        <!-- Second Row: Lead Title / Inquiry Subject if different from Person Name -->
                                        <div v-if="entry.person_name && entry.lead_title && entry.person_name !== entry.lead_title" class="text-[11px] text-gray-500 dark:text-gray-400 truncate -mt-0.5">
                                            <a :href="entry.view_url" class="hover:text-blue-600 transition-colors">
                                                @{{ entry.lead_title }}
                                            </a>
                                        </div>

                                        <!-- Third Row: Stage Transition (Clickable to Lead) & Agent Name -->
                                        <div class="flex items-center justify-between gap-2 flex-wrap pt-0.5">
                                            <a :href="entry.view_url" class="flex items-center gap-1.5 text-xs hover:opacity-85 transition-opacity">
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                                                    @{{ entry.previous_stage }}
                                                </span>
                                                <span class="text-blue-500 font-bold text-xs">➔</span>
                                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-100 dark:bg-blue-900/60 text-blue-800 dark:text-blue-200">
                                                    @{{ entry.current_stage }}
                                                </span>
                                            </a>

                                            <span class="text-[11px] font-medium text-purple-600 dark:text-purple-400 flex items-center gap-1 shrink-0">
                                                <span>👤</span>
                                                <span>@{{ entry.agent_name }}</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. My Work Section (Segmented Queue Tabs + Sort + 5-Col Table) -->
                <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-sm overflow-hidden flex flex-col">
                    <!-- Section Header with Segmented Tabs -->
                    <div class="p-4 border-b border-gray-200 dark:border-gray-800 flex flex-wrap items-center justify-between gap-4 bg-gray-50/40 dark:bg-gray-900/40">
                        <!-- Left Title & Subtitle + Tabs -->
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-6 flex-wrap">
                            <div>
                                <h2 class="text-base font-bold text-gray-900 dark:text-white tracking-tight">
                                    My Work
                                </h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                    Leads assigned to you, your team, or waiting to be claimed.
                                </p>
                            </div>

                            <!-- Segmented Pill Control for Tabs -->
                            <div style="background-color: #e2e8f0; padding: 4px; border-radius: 12px; display: inline-flex; align-items: center; gap: 4px;" class="dark:bg-gray-800 text-xs font-semibold">
                                <!-- Tab 1: My Leads -->
                                <button
                                    type="button"
                                    @click="activeTab = 'mine'"
                                    :style="activeTab === 'mine' ? 'background-color: #ffffff !important; color: #dc2626 !important; font-weight: 700; box-shadow: 0 1px 3px rgba(0,0,0,0.1);' : 'background-color: transparent !important; color: #0f172a !important; font-weight: 600;'"
                                    style="padding: 6px 14px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: all 0.15s ease;"
                                >
                                    <span>My Leads</span>
                                    <span 
                                        :style="activeTab === 'mine' ? 'background-color: #e2e8f0 !important; color: #334155 !important;' : 'background-color: #dc2626 !important; color: #ffffff !important; box-shadow: 0 1px 2px rgba(220,38,38,0.3);'"
                                        style="height: 20px; min-width: 20px; padding: 0 6px; border-radius: 9999px; font-size: 11px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; line-height: 1;"
                                    >
                                        @{{ stats.my_leads_count || (stats.my_leads || []).length }}
                                    </span>
                                </button>

                                <!-- Tab 2: Group Leads -->
                                <button
                                    type="button"
                                    @click="activeTab = 'group'"
                                    :style="activeTab === 'group' ? 'background-color: #ffffff !important; color: #dc2626 !important; font-weight: 700; box-shadow: 0 1px 3px rgba(0,0,0,0.1);' : 'background-color: transparent !important; color: #0f172a !important; font-weight: 600;'"
                                    style="padding: 6px 14px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: all 0.15s ease;"
                                >
                                    <span>Group Leads</span>
                                    <span 
                                        :style="activeTab === 'group' ? 'background-color: #e2e8f0 !important; color: #334155 !important;' : 'background-color: #dc2626 !important; color: #ffffff !important; box-shadow: 0 1px 2px rgba(220,38,38,0.3);'"
                                        style="height: 20px; min-width: 20px; padding: 0 6px; border-radius: 9999px; font-size: 11px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; line-height: 1;"
                                    >
                                        @{{ stats.group_leads_count || (stats.group_leads || []).length }}
                                    </span>
                                </button>

                                <!-- Tab 3: New Leads -->
                                <button
                                    type="button"
                                    @click="activeTab = 'unassigned'"
                                    :style="activeTab === 'unassigned' ? 'background-color: #ffffff !important; color: #dc2626 !important; font-weight: 700; box-shadow: 0 1px 3px rgba(0,0,0,0.1);' : 'background-color: transparent !important; color: #0f172a !important; font-weight: 600;'"
                                    style="padding: 6px 14px; border-radius: 8px; border: none; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: all 0.15s ease;"
                                >
                                    <span>New Leads</span>
                                    <span 
                                        :style="activeTab === 'unassigned' ? 'background-color: #e2e8f0 !important; color: #334155 !important;' : 'background-color: #dc2626 !important; color: #ffffff !important; box-shadow: 0 1px 2px rgba(220,38,38,0.3);'"
                                        style="height: 20px; min-width: 20px; padding: 0 6px; border-radius: 9999px; font-size: 11px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; line-height: 1;"
                                    >
                                        @{{ stats.unassigned_count || (stats.unassigned_leads || []).length }}
                                    </span>
                                </button>
                            </div>
                        </div>

                        <!-- Right Controls: Vertical Filter Pill (Clear) -->
                        <div v-if="selectedPipelineFilter" class="flex items-center gap-2.5 ml-auto">
                            <!-- Active Pipeline / Vertical Filter Chip -->
                            <div 
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800"
                            >
                                <span>Vertical: <strong>@{{ selectedPipelineFilter }}</strong></span>
                                <button
                                    type="button"
                                    @click="selectedPipelineFilter = ''"
                                    class="text-blue-500 hover:text-blue-700 dark:hover:text-blue-200 font-bold ml-0.5"
                                    title="Clear filter"
                                >
                                    ✕
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 5-Column Interactive Leads Table (Max 6 rows visible, inner vertical scroll for others) -->
                    <div class="my-work-table-container relative overflow-x-auto overflow-y-auto" style="max-height: 410px;">
                        <table class="w-full text-left text-xs border-separate border-spacing-0" style="border-collapse: separate !important; border-spacing: 0 !important;">
                            <thead class="bg-slate-50 dark:bg-gray-900">
                                <tr class="text-[11px] font-bold text-gray-600 dark:text-gray-300 uppercase tracking-wider">
                                    <th scope="col" style="position: sticky; top: 0; z-index: 40; background-color: #f8fafc;" class="sticky top-0 z-40 py-3 px-4 w-[28%] min-w-[200px] bg-slate-50 dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800">
                                        CONTACT & IDENTIFICATION
                                    </th>
                                    <th scope="col" style="position: sticky; top: 0; z-index: 40; background-color: #f8fafc;" class="sticky top-0 z-40 py-3 px-3 w-[14%] min-w-[110px] bg-slate-50 dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800">
                                        SOURCE / CHANNEL
                                    </th>
                                    <th scope="col" style="position: sticky; top: 0; z-index: 40; background-color: #f8fafc;" class="sticky top-0 z-40 py-3 px-3 w-[32%] min-w-[180px] bg-slate-50 dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800">
                                        LATEST INTERACTION NOTE
                                    </th>
                                    <th scope="col" style="position: sticky; top: 0; z-index: 40; background-color: #f8fafc;" class="sticky top-0 z-40 py-3 px-3 w-[14%] min-w-[110px] bg-slate-50 dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800">
                                        STATUS
                                    </th>
                                    <th scope="col" style="position: sticky; top: 0; z-index: 40; background-color: #f8fafc;" class="sticky top-0 z-40 py-3 px-4 w-[12%] min-w-[90px] text-right bg-slate-50 dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800">
                                        TIME
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <!-- Empty state -->
                                <tr v-if="currentTabLeads.length === 0">
                                    <td colspan="5" class="py-12 text-center text-gray-400 dark:text-gray-500">
                                        <div class="flex flex-col items-center justify-center gap-1.5">
                                            <span class="text-2xl">📋</span>
                                            <span class="font-medium">No leads currently in this queue</span>
                                            <span v-if="selectedPipelineFilter" class="text-[11px] text-blue-500 cursor-pointer hover:underline" @click="selectedPipelineFilter = ''">
                                                Clear vertical filter to view all
                                            </span>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Lead Row -->
                                <tr
                                    v-for="lead in currentTabLeads"
                                    :key="lead.id"
                                    @click="goToLead(lead.id)"
                                    :class="activeViewers[lead.id] ? 'bg-red-50/40 dark:bg-red-950/20' : 'bg-white dark:bg-gray-900 hover:bg-blue-50/40 dark:hover:bg-blue-950/20'"
                                    class="transition-colors cursor-pointer group"
                                >
                                    <!-- Col 1: CONTACT & IDENTIFICATION -->
                                    <td class="py-3 px-4 border-b border-gray-100 dark:border-gray-800" :style="activeViewers[lead.id] ? 'border-left: 3px solid #f87171 !important;' : ''">
                                        <div class="flex items-center gap-3">
                                            <!-- If Active Viewer on Lead: Show Eye Avatar + Red Counter + Popover on Hover/Click (Exact Match to User Screenshot 2) -->
                                            <div
                                                v-if="activeViewers[lead.id]"
                                                class="relative shrink-0"
                                                @mouseenter="hoveredViewerLeadId = lead.id"
                                                @mouseleave="hoveredViewerLeadId = null"
                                                @click.stop="toggleViewerPopover(lead.id)"
                                            >
                                                <div 
                                                    style="background-color: #eff6ff; color: #1e40af; border: 1.5px solid #bfdbfe;"
                                                    class="h-9 w-9 rounded-xl flex items-center justify-center font-bold text-sm shadow-2xs group-hover:scale-105 transition-transform cursor-pointer"
                                                    title="Click to view active agents"
                                                >
                                                    👁️
                                                </div>
                                                <!-- Red Badge Counter on Avatar -->
                                                <span
                                                    style="background-color: #ef4444; color: #ffffff; border: 2px solid #ffffff;"
                                                    class="absolute -bottom-1 -right-1 h-4 min-w-[16px] px-1 rounded-full text-[9px] font-black flex items-center justify-center shadow-xs"
                                                >
                                                    @{{ activeViewers[lead.id].count || 1 }}
                                                </span>

                                                <!-- Viewer Details Popover (Exact Match to User Screenshot 2) -->
                                                <div
                                                    v-if="hoveredViewerLeadId === lead.id || openViewerPopoverLeadId === lead.id"
                                                    style="min-width: 210px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);"
                                                    class="absolute left-0 top-full mt-1.5 z-50 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3 text-left animate-in fade-in zoom-in-95 duration-100"
                                                    @click.stop
                                                >
                                                    <div class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-2">
                                                        Currently Viewing this lead
                                                    </div>
                                                    <div class="space-y-1.5">
                                                        <div
                                                            v-for="viewerName in (activeViewers[lead.id].users && activeViewers[lead.id].users.length ? activeViewers[lead.id].users : [activeViewers[lead.id].user_name || 'Agent'])"
                                                            :key="viewerName"
                                                            class="text-xs font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2"
                                                        >
                                                            <span class="h-2 w-2 rounded-full bg-emerald-500 inline-block shrink-0 animate-pulse"></span>
                                                            <span>@{{ viewerName }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Otherwise Standard Circle Avatar with Initials -->
                                            <div
                                                v-else
                                                :style="{ backgroundColor: getAvatarColor(lead.person_name).bg, color: getAvatarColor(lead.person_name).text }"
                                                class="h-9 w-9 rounded-full flex items-center justify-center font-bold text-xs shadow-2xs group-hover:scale-105 transition-transform shrink-0"
                                            >
                                                @{{ getInitials(lead.person_name) }}
                                            </div>

                                            <!-- Name, Vertical Tag & Phone -->
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <a
                                                        :href="'{{ route('admin.leads.view', 'replaceId', false) }}'.replace('replaceId', lead.id)"
                                                        @click.stop
                                                        class="text-xs font-bold text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 transition-colors truncate"
                                                    >
                                                        @{{ lead.person_name }}
                                                    </a>
                                                    <!-- Vertical category badge -->
                                                    <span
                                                        v-if="lead.category"
                                                        :style="{ backgroundColor: getVerticalBadgeStyle(lead.category).bg, color: getVerticalBadgeStyle(lead.category).text, borderColor: getVerticalBadgeStyle(lead.category).border }"
                                                        class="text-[10px] font-bold px-1.5 py-0.5 rounded border leading-tight shrink-0"
                                                    >
                                                        @{{ lead.category }}
                                                    </span>
                                                </div>

                                                <div class="flex items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                                    <span v-if="lead.phone" class="inline-flex items-center gap-1 font-mono">
                                                        <svg class="w-3 h-3 text-gray-400 dark:text-gray-500 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                                        </svg>
                                                        <span>@{{ lead.phone }}</span>
                                                    </span>
                                                    <span v-else class="text-gray-400">No phone</span>

                                                    <span v-if="activeTab === 'group' && lead.agent_name" class="text-gray-300 dark:text-gray-600">•</span>
                                                    <span v-if="activeTab === 'group' && lead.agent_name" class="font-medium text-purple-600 dark:text-purple-400 truncate max-w-[120px]">
                                                        👤 @{{ lead.agent_name }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Col 2: SOURCE / CHANNEL -->
                                    <td class="py-3 px-3 whitespace-nowrap border-b border-gray-100 dark:border-gray-800">
                                        <div class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-medium text-[11px]">
                                            <span>@{{ getSourceIcon(lead.source_name).icon }}</span>
                                            <span>@{{ getSourceIcon(lead.source_name).label }}</span>
                                        </div>
                                    </td>

                                    <!-- Col 3: LATEST INTERACTION NOTE (Wrapped into max 2 lines for single-page view) -->
                                    <td class="py-3 px-3 border-b border-gray-100 dark:border-gray-800">
                                        <div class="flex items-start gap-1.5 text-gray-600 dark:text-gray-300" :title="lead.latest_note">
                                            <span class="text-gray-400 text-xs shrink-0 mt-0.5">💬</span>
                                            <span
                                                class="text-xs whitespace-normal break-words leading-relaxed"
                                                style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
                                            >
                                                @{{ lead.latest_note || 'Inquiry received — awaiting outreach' }}
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Col 4: STATUS -->
                                    <td class="py-3 px-3 whitespace-nowrap border-b border-gray-100 dark:border-gray-800">
                                        <!-- If unassigned queue, allow 1-click Claim -->
                                        <div v-if="activeTab === 'unassigned'">
                                            <button
                                                type="button"
                                                @click.stop="claimLead(lead.id)"
                                                :disabled="claimingId === lead.id"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-2xs transition-all cursor-pointer disabled:opacity-50"
                                            >
                                                <span v-if="claimingId === lead.id" class="animate-spin">↻</span>
                                                <span v-else class="inline-flex items-center gap-1.5 text-white font-bold">
                                                    <svg class="w-3.5 h-3.5 text-white shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                                        <line x1="12" y1="5" x2="12" y2="19"></line>
                                                        <line x1="5" y1="12" x2="19" y2="12"></line>
                                                    </svg>
                                                    Claim
                                                </span>
                                            </button>
                                        </div>

                                        <!-- If assigned or group, show Stage Pill & Activity Dot -->
                                        <div v-else class="flex items-center gap-2">
                                            <!-- Viewing Alert Pill if agent is active -->
                                            <span
                                                v-if="activeViewers[lead.id]"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-200 border border-amber-300 dark:border-amber-700"
                                                :title="'Viewing: ' + (activeViewers[lead.id].users || [activeViewers[lead.id].user_name]).join(', ')"
                                            >
                                                <span class="relative flex h-2 w-2">
                                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
                                                </span>
                                                <span>Viewing (@{{ activeViewers[lead.id].count || 1 }})</span>
                                            </span>

                                            <span
                                                v-else-if="lead.has_activity || lead.is_completed"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800"
                                            >
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                <span>@{{ lead.stage_name || 'Contacted' }}</span>
                                            </span>

                                            <span
                                                v-else
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800"
                                            >
                                                <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>
                                                <span>@{{ lead.stage_name || 'New' }}</span>
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Col 5: TIME -->
                                    <td class="py-3 px-4 text-right whitespace-nowrap border-b border-gray-100 dark:border-gray-800">
                                        <div class="flex items-center justify-end gap-2">
                                            <span class="text-[11px] text-gray-500 dark:text-gray-400 font-medium">
                                                @{{ lead.created_at_human }}
                                            </span>
                                            <span class="text-gray-400 text-xs group-hover:text-blue-600 group-hover:translate-x-0.5 transition-all">
                                                ➔
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 4. Middle Operational Split: Follow-up Queue (Left) + Recent Activity (Right) -->
                <div class="split-operational-desk" style="display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 20px; align-items: start;">
                    <!-- Left: Follow-up Queue (Urgency List) -->
                    <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-sm flex flex-col overflow-hidden h-full">
                        <!-- Header with Status Filter Pills -->
                        <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-2 bg-gray-50/50 dark:bg-gray-900/50">
                            <div class="flex items-center gap-2">
                                <span style="color: #3b82f6;" class="text-base">⏱️</span>
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                                        Follow-up Queue
                                    </h3>
                                    <p class="text-[11px] text-gray-400">
                                        Sorted by urgency & SLA status
                                    </p>
                                </div>
                            </div>

                            <!-- Filter Pills: All, Overdue, Upcoming, Completed -->
                            <div class="flex items-center gap-1 bg-gray-100 dark:bg-gray-800 p-0.5 rounded-lg text-xs font-semibold">
                                <button 
                                    type="button"
                                    @click="followupFilter = 'all'"
                                    :class="followupFilter === 'all' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-xs' : 'text-gray-500 hover:text-gray-900'"
                                    class="px-2 py-1 rounded-md transition-all cursor-pointer text-[11px]"
                                >
                                    All (@{{ followupCounts.all }})
                                </button>
                                <button 
                                    type="button"
                                    @click="followupFilter = 'overdue'"
                                    :class="followupFilter === 'overdue' ? 'bg-red-500 text-white shadow-xs' : 'text-red-600 hover:bg-red-50'"
                                    class="px-2 py-1 rounded-md transition-all cursor-pointer text-[11px] font-bold"
                                >
                                    🔴 Overdue (@{{ followupCounts.overdue }})
                                </button>
                                <button 
                                    type="button"
                                    @click="followupFilter = 'upcoming'"
                                    :class="followupFilter === 'upcoming' ? 'bg-blue-600 text-white shadow-xs' : 'text-blue-600 hover:bg-blue-50'"
                                    class="px-2 py-1 rounded-md transition-all cursor-pointer text-[11px]"
                                >
                                    🔵 Upcoming (@{{ followupCounts.upcoming }})
                                </button>
                                <button 
                                    type="button"
                                    @click="followupFilter = 'completed'"
                                    :class="followupFilter === 'completed' ? 'bg-emerald-600 text-white shadow-xs' : 'text-emerald-700 hover:bg-emerald-50'"
                                    class="px-2 py-1 rounded-md transition-all cursor-pointer text-[11px]"
                                >
                                    🟢 Done (@{{ followupCounts.completed }})
                                </button>
                            </div>
                        </div>

                        <!-- High-Contrast Alert Banner for Overdue Actions (Matching Reference Image) -->
                        <div 
                            v-if="followupCounts.overdue > 0 && (followupFilter === 'all' || followupFilter === 'overdue')" 
                            style="margin: 12px 14px 0 14px; padding: 10px 14px; border-radius: 8px; background-color: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.3); display: flex; align-items: center; justify-content: space-between;"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span style="display: flex; align-items: center; justify-content: center; height: 26px; width: 26px; border-radius: 6px; background-color: rgba(239, 68, 68, 0.2); color: #dc2626; font-size: 13px; font-weight: bold; shrink-0;">⚠️</span>
                                <div class="min-w-0">
                                    <div style="font-size: 12px; font-weight: 800; color: #dc2626;" class="truncate">
                                        @{{ followupCounts.overdue }} Overdue Action@{{ followupCounts.overdue > 1 ? 's' : '' }} — missed SLA
                                    </div>
                                    <div style="font-size: 10px; color: #b91c1c; opacity: 0.9;" class="truncate">
                                        Breached scheduled response commitment. Immediate action required.
                                    </div>
                                </div>
                            </div>
                            <div style="font-size: 16px; font-weight: 900; color: #dc2626; margin-left: 8px;">
                                @{{ followupCounts.overdue }}
                            </div>
                        </div>

                        <!-- Follow-up Items Container -->
                        <div style="max-height: 505px; overflow-y: auto;" class="p-3.5 flex-1 pr-2">
                            <div v-if="filteredFollowups.length === 0" class="py-12 text-center text-xs text-gray-400">
                                <span v-if="followupFilter === 'overdue'">🎉 Zero overdue tasks! You are on top of all SLAs.</span>
                                <span v-else-if="followupFilter === 'upcoming'">✨ No upcoming follow-ups scheduled!</span>
                                <span v-else-if="followupFilter === 'completed'">No completed follow-ups recorded recently.</span>
                                <span v-else>✨ No follow-ups scheduled!</span>
                            </div>
                            <div v-else class="space-y-2">
                                <div
                                    v-for="item in filteredFollowups"
                                    :key="item.id"
                                    :style="item.status === 'overdue' ? 'background-color: rgba(254, 242, 242, 0.6); border: 1px solid rgba(248, 113, 113, 0.35);' : (item.status === 'completed' ? 'background-color: rgba(249, 250, 251, 0.8); border: 1px solid #e5e7eb; opacity: 0.75;' : 'background-color: #ffffff; border: 1px solid #e5e7eb;')"
                                    class="p-2.5 rounded-lg transition-all flex items-center justify-between gap-2.5 hover:shadow-xs"
                                >
                                    <!-- Left Section: Severity Pill + Person Name + Lead Code + Title -->
                                    <div class="flex items-center gap-2 min-w-0 flex-1">
                                        <!-- Severity / State Badge (Exact Match to Image 2) -->
                                        <span 
                                            v-if="item.status === 'overdue' && item.severity === 'CRITICAL'"
                                            style="padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: 800; background-color: rgba(220, 38, 38, 0.12); color: #dc2626; border: 1px solid rgba(220, 38, 38, 0.4); letter-spacing: 0.5px; shrink-0;"
                                        >
                                            CRITICAL
                                        </span>
                                        <span 
                                            v-else-if="item.status === 'overdue'"
                                            style="padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: 800; background-color: rgba(217, 119, 6, 0.12); color: #b45309; border: 1px solid rgba(217, 119, 6, 0.4); letter-spacing: 0.5px; shrink-0;"
                                        >
                                            HIGH
                                        </span>
                                        <span 
                                            v-else-if="item.status === 'upcoming' && item.severity === 'TODAY'"
                                            style="padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: 800; background-color: rgba(37, 99, 235, 0.1); color: #2563eb; border: 1px solid rgba(37, 99, 235, 0.3); letter-spacing: 0.5px; shrink-0;"
                                        >
                                            TODAY
                                        </span>
                                        <span 
                                            v-else-if="item.status === 'upcoming'"
                                            style="padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: 700; background-color: rgba(107, 114, 128, 0.1); color: #4b5563; border: 1px solid rgba(107, 114, 128, 0.25); letter-spacing: 0.5px; shrink-0;"
                                        >
                                            UPCOMING
                                        </span>
                                        <span 
                                            v-else
                                            style="padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: 800; background-color: rgba(34, 197, 94, 0.15); color: #15803d; border: 1px solid rgba(34, 197, 94, 0.4); letter-spacing: 0.5px; shrink-0;"
                                        >
                                            ✓ DONE
                                        </span>

                                        <!-- Person Name -->
                                        <a 
                                            v-if="item.lead_id"
                                            :href="'{{ route('admin.leads.view', 'replaceId', false) }}'.replace('replaceId', item.lead_id)"
                                            :class="item.status === 'completed' ? 'line-through text-gray-400' : 'text-gray-900 dark:text-white hover:text-blue-600'"
                                            class="text-xs font-bold truncate shrink-0 max-w-[120px]"
                                        >
                                            @{{ item.person_name }}
                                        </a>
                                        <span v-else class="text-xs font-bold text-gray-900 truncate shrink-0">
                                            @{{ item.person_name }}
                                        </span>

                                        <!-- Lead Code (LD-XXXXX like Image 2) -->
                                        <span v-if="item.lead_code" class="text-[10px] font-mono text-gray-400 shrink-0">
                                            @{{ item.lead_code }}
                                        </span>

                                        <!-- Task Title -->
                                        <span class="text-[11px] text-gray-500 truncate min-w-0">
                                            @{{ item.title }}
                                        </span>
                                    </div>

                                    <!-- Right Section: Timer / Overdue Duration + Quick Action Buttons -->
                                    <div class="flex items-center gap-2 shrink-0">
                                        <!-- Overdue Duration / Timer in Bold Red for Overdue -->
                                        <span 
                                            :style="item.status === 'overdue' ? 'color: #dc2626; font-weight: 800;' : (item.status === 'completed' ? 'color: #15803d; font-weight: 600;' : 'color: #2563eb; font-weight: 700;')"
                                            class="text-[11px] whitespace-nowrap"
                                        >
                                            @{{ item.due_human }}
                                        </span>

                                        <!-- Call button -->
                                        <a
                                            v-if="item.phone && item.status !== 'completed'"
                                            :href="'tel:' + item.phone"
                                            style="background-color: #2563eb; color: #ffffff;"
                                            class="px-2 py-0.5 text-[11px] font-bold rounded hover:opacity-90 transition-all flex items-center gap-1.5"
                                            title="Call Customer"
                                        >
                                            <svg class="w-3 h-3 text-white shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                                            </svg>
                                            <span>Call</span>
                                        </a>

                                        <!-- Quick Mark Done button -->
                                        <button
                                            v-if="item.status !== 'completed'"
                                            type="button"
                                            @click="markFollowupDone(item)"
                                            style="border: 1px solid #86efac; background-color: #f0fdf4; color: #16a34a;"
                                            class="px-2 py-0.5 text-[11px] font-bold rounded hover:bg-emerald-100 transition-all cursor-pointer flex items-center gap-0.5"
                                            title="Mark follow-up as completed"
                                        >
                                            <span>✓</span> Done
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Recent Agent Activity Feed with Filter Pills -->
                    <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-sm flex flex-col overflow-hidden h-full">
                        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-3 bg-gray-50/50 dark:bg-gray-900/50">
                            <div>
                                <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                                    Recent Agent Activity
                                </h3>
                                <p class="text-[11px] text-gray-400">
                                    Emails, WhatsApp, calls, notes, and stage moves
                                </p>
                            </div>

                            <!-- Activity Type Filter Pills -->
                            <div class="flex flex-wrap gap-1">
                                <button
                                    v-for="filter in activityFilters"
                                    :key="filter.key"
                                    type="button"
                                    @click="activeActivityFilter = filter.key"
                                    :style="activeActivityFilter === filter.key ? 'background-color: #eff6ff !important; color: #2563eb !important; border-color: #93c5fd !important; font-weight: 700;' : 'background-color: #ffffff; color: #6b7280; border-color: #e5e7eb; font-weight: 500;'"
                                    class="px-2.5 py-0.5 text-[11px] rounded-full border transition-all cursor-pointer"
                                >
                                    @{{ filter.label }}
                                </button>
                            </div>
                        </div>

                        <div style="max-height: 505px; overflow-y: auto;" class="p-4 flex-1 pr-2">
                            <div v-if="filteredActivities.length === 0" class="py-12 text-center text-xs text-gray-400">
                                No recent activity in this category.
                            </div>
                            <div v-else class="space-y-2">
                                <div
                                    v-for="act in filteredActivities"
                                    :key="act.id"
                                    @click="act.lead_id && goToLead(act.lead_id)"
                                    :class="act.lead_id ? 'cursor-pointer hover:border-blue-300 dark:hover:border-blue-700' : ''"
                                    class="p-2.5 rounded-lg border border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-900 hover:bg-gray-50/80 dark:hover:bg-gray-800/40 transition-all shadow-xs"
                                >
                                    <!-- Row 1: Prominent Lead Title & Contact Name Header + Timestamp -->
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-1.5 min-w-0 truncate">
                                            <a 
                                                v-if="act.lead_id"
                                                :href="'{{ route('admin.leads.view', 'replaceId', false) }}'.replace('replaceId', act.lead_id)"
                                                class="text-xs font-bold text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 hover:underline truncate"
                                            >
                                                @{{ act.lead_title }}
                                            </a>
                                            <span v-else class="text-xs font-bold text-gray-900 dark:text-white truncate">
                                                @{{ act.lead_title }}
                                            </span>
                                            <span v-if="act.person_name && act.person_name !== act.lead_title" class="text-[11px] font-medium text-gray-500 dark:text-gray-400 shrink-0">
                                                • @{{ act.person_name }}
                                            </span>
                                        </div>
                                        <span class="text-[11px] text-gray-400 shrink-0 font-medium whitespace-nowrap">
                                            @{{ act.created_at_human }}
                                        </span>
                                    </div>

                                    <!-- Row 2: Action Title / Subject & Outbound Badge -->
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="text-[11px] font-semibold text-gray-800 dark:text-gray-200 truncate">
                                            @{{ act.title }}
                                        </span>
                                        <span 
                                            v-if="act.direction === 'outbound'"
                                            class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200/80 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800 shrink-0"
                                        >
                                            Sent
                                        </span>
                                    </div>

                                    <!-- Row 3: Message Body / Transition Preview (Compact 11px) -->
                                    <div v-if="act.from_stage || act.to_stage || act.comment" class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <template v-if="act.type === 'stage_change' || act.from_stage || act.to_stage || (act.comment && act.comment.includes('→'))">
                                            <div style="background-color: #f8fafc; border: 1px solid #e2e8f0;" class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-[10px]">
                                                <span style="color: #64748b; font-size: 10px; font-weight: 500;">
                                                    @{{ act.title && act.title.toLowerCase().includes('stage') ? 'Moved from' : 'Changed from' }}
                                                </span>
                                                <!-- Old Stage / Field Value (From) -->
                                                <span style="background-color: #ffffff; color: #334155; border: 1px solid #cbd5e1; font-size: 10px; font-weight: 600;" class="px-1.5 py-0.5 rounded shadow-2xs">
                                                    @{{ act.from_stage || (act.comment ? act.comment.split('→')[0].trim() : 'Blank') }}
                                                </span>
                                                <!-- Arrow -->
                                                <span style="color: #4f46e5; font-weight: 700; font-size: 11px;">➔</span>
                                                <!-- New Stage / Field Value (To) -->
                                                <span style="background-color: #4f46e5; color: #ffffff; border: 1px solid #4338ca; font-size: 10px; font-weight: 700;" class="px-1.5 py-0.5 rounded shadow-2xs">
                                                    @{{ act.to_stage || (act.comment && act.comment.includes('→') ? act.comment.split('→')[1].trim() : 'Updated') }}
                                                </span>
                                            </div>
                                        </template>
                                        <template v-else>
                                            <p class="line-clamp-2 leading-relaxed text-[11px] text-gray-600 dark:text-gray-300">
                                                @{{ act.comment }}
                                            </p>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


            </div>
        </script>

        <script type="module">
            app.component('v-agent-operations-dashboard', {
                template: '#v-agent-operations-dashboard-template',

                data() {
                    return {
                        isLoading: true,
                        showPresencePopover: false,
                        activeTab: 'mine', // 'mine', 'group', 'unassigned'
                        activeDateRange: 'all_time',
                        presenceStatus: 'online',
                        claimingId: null,
                        activeActivityFilter: 'all',
                        followupFilter: 'all',

                        activeViewers: {},
                        presenceChannel: null,
                        viewersPollTimer: null,
                        isFetchingStats: false,
                        lastFetchTimestamp: Date.now(),
                        isUserIdle: false,
                        idleTimer: null,
                        visibilityHandler: null,
                        focusHandler: null,
                        activityHandler: null,
                        reloadDatagridsHandler: null,

                        dateRangeOptions: [
                            { key: 'today', label: 'Today' },
                            { key: 'this_month', label: 'This Month' },
                            { key: 'this_year', label: 'This Year' },
                            { key: 'all_time', label: 'All Time' },
                        ],

                        activityFilters: [
                            { key: 'all', label: 'All' },
                            { key: 'call', label: 'Calls' },
                            { key: 'whatsapp', label: 'WhatsApp' },
                            { key: 'email', label: 'Emails' },
                            { key: 'note', label: 'Notes' },
                            { key: 'stage_change', label: 'Stage Moves' },
                        ],

                        stats: {
                            date_range: 'all_time',
                            online_agents_count: 1,
                            unassigned_count: 0,
                            my_leads_count: 0,
                            group_leads_count: 0,
                            kpis: {},
                            unassigned_leads: [],
                            my_leads: [],
                            group_leads: [],
                            followup_queue: [],
                            recent_activity: [],
                            category_breakdown: {},
                        },

                        sortBy: 'latest',
                        selectedPipelineFilter: '',
                        showSortDropdown: false,
                        hoveredViewerLeadId: null,
                        openViewerPopoverLeadId: null,

                        // Pipeline Analytics & Donut Chart
                        pipelineAnalyticsLoading: false,
                        isExportingAnalytics: false,
                        selectedPipelineId: parseInt(sessionStorage.getItem('dashboard_selected_pipeline_id')) || 1,
                        selectedAnalyticsUserId: 'all',
                        analyticsDateRange: 'today',
                        analyticsSingleDay: new Date().toISOString().slice(0, 10),
                        analyticsStartDate: new Date().toISOString().slice(0, 10),
                        analyticsEndDate: new Date().toISOString().slice(0, 10),
                        analyticsData: {
                            pipelines: [],
                            agents: [],
                            is_super_admin: false,
                            donut_chart: { slices: [], total_leads: 0 },
                            inventory_flow: { opening_balance: 0, new_assigned: 0, transitioned_active: 0, pending_tally: 0 },
                            ledger: [],
                        },
                        hoveredSlice: null,
                    };
                },

                computed: {
                    greetingText() {
                        const hour = new Date().getHours();
                        if (hour < 12) return 'Good morning';
                        if (hour < 17) return 'Good afternoon';
                        return 'Good evening';
                    },

                    topMetricCards() {
                        const list = [];
                        list.push({
                            id: 'new_leads',
                            name: 'New Leads',
                            count: this.stats.unassigned_count || 0,
                            icon: '👤⁺',
                            iconType: 'new_leads',
                            iconBg: '#faf5ff',
                            iconColor: '#9333ea',
                            isNewLeads: true,
                        });

                        const pipes = this.stats.pipelines && this.stats.pipelines.length
                            ? this.stats.pipelines
                            : Object.entries(this.stats.category_breakdown || {}).map(([name, count], i) => ({ id: i, name, count }));

                        pipes.forEach((pipe, idx) => {
                            const meta = this.getPipelineMeta(pipe.name, idx);
                            list.push({
                                id: pipe.id || pipe.name,
                                name: pipe.name,
                                count: pipe.count || 0,
                                icon: meta.icon,
                                iconType: meta.iconType,
                                iconBg: meta.iconBg,
                                iconColor: meta.iconColor,
                                isNewLeads: false,
                            });
                        });

                        return list;
                    },

                    currentTabLeads() {
                        let leads = [];
                        if (this.activeTab === 'mine') {
                            leads = this.stats.my_leads || [];
                        } else if (this.activeTab === 'group') {
                            leads = this.stats.group_leads || [];
                        } else {
                            leads = this.stats.unassigned_leads || [];
                        }

                        if (this.selectedPipelineFilter) {
                            leads = leads.filter(l => (l.category || '').toLowerCase() === this.selectedPipelineFilter.toLowerCase());
                        }

                        return [...leads].sort((a, b) => {
                            if (this.sortBy === 'oldest') {
                                return (a.sort_timestamp || 0) - (b.sort_timestamp || 0);
                            }
                            if (this.sortBy === 'name') {
                                return (a.person_name || '').localeCompare(b.person_name || '');
                            }
                            return (b.sort_timestamp || 0) - (a.sort_timestamp || 0);
                        });
                    },

                    formattedDateRange() {
                        const match = this.dateRangeOptions.find(o => o.key === this.activeDateRange);
                        return match ? match.label : 'All Time';
                    },

                    filteredActivities() {
                        if (!this.stats.recent_activity) return [];
                        if (this.activeActivityFilter === 'all') {
                            return this.stats.recent_activity;
                        }
                        return this.stats.recent_activity.filter(a => a.type === this.activeActivityFilter);
                    },

                    filteredFollowups() {
                        if (!this.stats.followup_queue) return [];
                        if (this.followupFilter === 'all') {
                            return this.stats.followup_queue;
                        }
                        return this.stats.followup_queue.filter(item => item.status === this.followupFilter);
                    },

                    followupCounts() {
                        return this.stats.followup_counts || {
                            all: (this.stats.followup_queue || []).length,
                            overdue: (this.stats.followup_queue || []).filter(i => i.status === 'overdue').length,
                            upcoming: (this.stats.followup_queue || []).filter(i => i.status === 'upcoming').length,
                            completed: (this.stats.followup_queue || []).filter(i => i.status === 'completed').length,
                        };
                    },

                    donutSlices() {
                        return (this.analyticsData && this.analyticsData.donut_chart && this.analyticsData.donut_chart.slices)
                            ? this.analyticsData.donut_chart.slices
                            : [];
                    },

                    donutTotalLeads() {
                        return (this.analyticsData && this.analyticsData.donut_chart && this.analyticsData.donut_chart.total_leads)
                            ? this.analyticsData.donut_chart.total_leads
                            : 0;
                    },

                    flowOpeningBalance() {
                        return (this.analyticsData && this.analyticsData.inventory_flow && this.analyticsData.inventory_flow.opening_balance)
                            ? this.analyticsData.inventory_flow.opening_balance
                            : 0;
                    },

                    flowNewAssigned() {
                        return (this.analyticsData && this.analyticsData.inventory_flow && this.analyticsData.inventory_flow.new_assigned)
                            ? this.analyticsData.inventory_flow.new_assigned
                            : 0;
                    },

                    flowTransitionedActive() {
                        return (this.analyticsData && this.analyticsData.inventory_flow && this.analyticsData.inventory_flow.transitioned_active)
                            ? this.analyticsData.inventory_flow.transitioned_active
                            : 0;
                    },

                    flowPendingTally() {
                        return (this.analyticsData && this.analyticsData.inventory_flow && this.analyticsData.inventory_flow.pending_tally)
                            ? this.analyticsData.inventory_flow.pending_tally
                            : 0;
                    },

                    ledgerEntries() {
                        return (this.analyticsData && this.analyticsData.ledger)
                            ? this.analyticsData.ledger
                            : [];
                    },

                    analyticsPipelines() {
                        return (this.analyticsData && this.analyticsData.pipelines)
                            ? this.analyticsData.pipelines
                            : [];
                    },

                    analyticsAgents() {
                        return (this.analyticsData && this.analyticsData.agents)
                            ? this.analyticsData.agents
                            : [];
                    },

                    isAnalyticsSuperAdmin() {
                        return !!(this.analyticsData && this.analyticsData.is_super_admin);
                    }
                },

                mounted() {
                    // Real-Time Cross-Tab Synchronization via BroadcastChannel (0ms delay)
                    if (typeof BroadcastChannel !== 'undefined') {
                        this.presenceChannel = new BroadcastChannel('crm_lead_presence');
                        this.presenceChannel.onmessage = (event) => {
                            const data = event.data || {};
                            if (data.type === 'viewing' && data.lead_id) {
                                const current = this.activeViewers[data.lead_id] || { count: 0, users: [] };
                                const users = [...(current.users || [])];
                                const userName = data.user_name || 'Agent';
                                if (!users.includes(userName)) {
                                    users.push(userName);
                                }
                                this.activeViewers = {
                                    ...this.activeViewers,
                                    [data.lead_id]: {
                                        user_id: data.user_id,
                                        user_name: userName,
                                        count: users.length,
                                        users: users,
                                    }
                                };
                            } else if (data.type === 'leave' && data.lead_id) {
                                const updated = { ...this.activeViewers };
                                delete updated[data.lead_id];
                                this.activeViewers = updated;
                            } else if (data.type === 'lead_completed' && data.leadId) {
                                if (data.isCompleted) {
                                    this.stats.unassigned_leads = (this.stats.unassigned_leads || []).filter(l => l.id !== data.leadId);
                                    this.stats.my_leads = (this.stats.my_leads || []).filter(l => l.id !== data.leadId);
                                    this.stats.group_leads = (this.stats.group_leads || []).filter(l => l.id !== data.leadId);
                                    if (this.stats.unassigned_count && this.stats.unassigned_count > 0) this.stats.unassigned_count--;
                                    if (this.stats.my_leads_count && this.stats.my_leads_count > 0) this.stats.my_leads_count--;
                                    if (this.stats.group_leads_count && this.stats.group_leads_count > 0) this.stats.group_leads_count--;
                                }
                            } else if (data.type === 'agent_presence_updated' && data.agentId) {
                                if (this.stats.online_agents) {
                                    const targetAg = this.stats.online_agents.find(a => a.id == data.agentId);
                                    if (targetAg) {
                                        targetAg.status = data.status;
                                    }
                                }
                            } else if (data.type === 'lead_activity_recorded' && data.leadId) {
                                const isCustomerReply = ['whatsapp_reply', 'email_reply', 'outbound_reply'].includes(data.activityType);
                                if (isCustomerReply) {
                                    const filterOut = (list) => {
                                        if (!list) return [];
                                        return list.filter(l => l.id != data.leadId);
                                    };
                                    const beforeMyCount = (this.stats.my_leads || []).length;
                                    const beforeGroupCount = (this.stats.group_leads || []).length;

                                    this.stats.my_leads = filterOut(this.stats.my_leads);
                                    this.stats.group_leads = filterOut(this.stats.group_leads);

                                    if (this.stats.my_leads.length < beforeMyCount && this.stats.my_leads_count > 0) this.stats.my_leads_count--;
                                    if (this.stats.group_leads.length < beforeGroupCount && this.stats.group_leads_count > 0) this.stats.group_leads_count--;
                                }
                                this.fetchStats(true);
                            }
                        };
                    }

                    this.fetchStats();
                    this.fetchActiveViewers();
                    this.fetchPipelineAnalytics();
                    this.lastFetchTimestamp = Date.now();

                    // 1. Lightweight viewer presence polling (auto-pauses when hidden or idle)
                    this.startViewersPolling();

                    // 2. Event-Driven Refresh: Auto-refresh instantly when WhatsApp, Email, or Assignment arrives
                    if (this.$emitter) {
                        this.reloadDatagridsHandler = () => {
                            this.fetchStats(true);
                            this.fetchActiveViewers();
                        };
                        this.$emitter.on('reload-datagrids', this.reloadDatagridsHandler);
                    }

                    // 3. Tab Focus Refresh (Throttled): Refresh when returning to tab if away > 60 seconds
                    this.focusHandler = () => {
                        this.resetIdleTimer();
                        const elapsed = (Date.now() - this.lastFetchTimestamp) / 1000;
                        if (elapsed >= 60) {
                            this.fetchStats(true);
                            this.fetchActiveViewers();
                        }
                    };
                    window.addEventListener('focus', this.focusHandler);

                    // 4. Tab Visibility API: Instantly kill network calls when tab is minimized or hidden
                    this.visibilityHandler = () => {
                        if (document.hidden) {
                            this.stopViewersPolling();
                        } else {
                            this.resetIdleTimer();
                            this.startViewersPolling();
                            const elapsed = (Date.now() - this.lastFetchTimestamp) / 1000;
                            if (elapsed >= 60) {
                                this.fetchStats(true);
                            }
                        }
                    };
                    document.addEventListener('visibilitychange', this.visibilityHandler);

                    // 5. Inactivity / Idle Detector (3 minutes): Pause all polling if away from keyboard
                    this.setupIdleDetection();

                    document.addEventListener('click', (e) => {
                        const popoverContainer = this.$el?.querySelector('.relative');
                        if (popoverContainer && !popoverContainer.contains(e.target)) {
                            this.showPresencePopover = false;
                        }
                        this.openViewerPopoverLeadId = null;
                    });
                },

                beforeUnmount() {
                    this.stopViewersPolling();

                    if (this.idleTimer) {
                        clearTimeout(this.idleTimer);
                    }
                    if (this.presenceChannel) {
                        this.presenceChannel.close();
                    }
                    if (this.$emitter && this.reloadDatagridsHandler) {
                        this.$emitter.off('reload-datagrids', this.reloadDatagridsHandler);
                    }
                    if (this.focusHandler) {
                        window.removeEventListener('focus', this.focusHandler);
                    }
                    if (this.visibilityHandler) {
                        document.removeEventListener('visibilitychange', this.visibilityHandler);
                    }
                    if (this.activityHandler) {
                        window.removeEventListener('mousemove', this.activityHandler);
                        window.removeEventListener('keydown', this.activityHandler);
                        window.removeEventListener('scroll', this.activityHandler);
                        window.removeEventListener('touchstart', this.activityHandler);
                    }
                },

                methods: {
                    toggleViewerPopover(leadId) {
                        this.openViewerPopoverLeadId = this.openViewerPopoverLeadId === leadId ? null : leadId;
                    },

                    fetchActiveViewers() {
                        this.$axios.get("{{ route('admin.lead_presence.active_viewers') }}")
                            .then((res) => {
                                if (res.data && res.data.viewers) {
                                    this.activeViewers = res.data.viewers;
                                }
                            })
                            .catch(() => {});
                    },

                    fetchStats(silent = false) {
                        if (this.isFetchingStats) return;
                        this.isFetchingStats = true;
                        if (!silent) this.isLoading = true;

                        this.$axios.get("{{ route('admin.dashboard.sales_owner.stats') }}", {
                            params: {
                                date_range: this.activeDateRange
                            }
                        })
                        .then((response) => {
                            this.stats = response.data;
                            this.lastFetchTimestamp = Date.now();
                            if (response.data.active_viewers) {
                                this.activeViewers = response.data.active_viewers;
                            }
                            if (!silent || !this.presenceStatus) {
                                this.presenceStatus = response.data.agent_presence || 'online';
                            }
                        })
                        .catch((error) => {
                            console.error('Error loading dashboard stats:', error);
                        })
                        .finally(() => {
                            this.isFetchingStats = false;
                            if (!silent) this.isLoading = false;
                        });
                    },

                    startViewersPolling() {
                        if (this.viewersPollTimer || document.hidden || this.isUserIdle) return;
                        this.viewersPollTimer = setInterval(() => {
                            if (!document.hidden && !this.isUserIdle) {
                                this.fetchActiveViewers();
                            }
                        }, 5000);
                    },

                    stopViewersPolling() {
                        if (this.viewersPollTimer) {
                            clearInterval(this.viewersPollTimer);
                            this.viewersPollTimer = null;
                        }
                    },

                    setupIdleDetection() {
                        this.resetIdleTimer();
                        let lastMove = 0;
                        this.activityHandler = () => {
                            const now = Date.now();
                            if (now - lastMove < 2000) return; // throttle to every 2s
                            lastMove = now;
                            this.resetIdleTimer();
                        };

                        window.addEventListener('mousemove', this.activityHandler, { passive: true });
                        window.addEventListener('keydown', this.activityHandler, { passive: true });
                        window.addEventListener('scroll', this.activityHandler, { passive: true });
                        window.addEventListener('touchstart', this.activityHandler, { passive: true });
                    },

                    resetIdleTimer() {
                        if (this.isUserIdle) {
                            this.isUserIdle = false;
                            this.startViewersPolling();
                            const elapsed = (Date.now() - this.lastFetchTimestamp) / 1000;
                            if (elapsed >= 60) {
                                this.fetchStats(true);
                            }
                        }

                        if (this.idleTimer) {
                            clearTimeout(this.idleTimer);
                        }

                        // Mark idle after 3 minutes (180,000 ms) of inactivity
                        this.idleTimer = setTimeout(() => {
                            this.isUserIdle = true;
                            this.stopViewersPolling();
                        }, 180000);
                    },

                    selectPresence(status) {
                        this.presenceStatus = status;
                        this.showPresencePopover = false;

                        // Immediately update local status in the group agents list
                        if (this.stats.online_agents) {
                            const me = this.stats.online_agents.find(a => a.is_current);
                            if (me) me.status = status;
                        }

                        // Broadcast to other tabs in real-time
                        if (this.presenceChannel) {
                            this.presenceChannel.postMessage({
                                type: 'agent_presence_updated',
                                agentId: {{ auth()->guard('user')->id() ?? 'null' }},
                                status: status
                            });
                        }

                        this.updatePresence();
                    },

                    updatePresence() {
                        this.$axios.post("{{ route('admin.dashboard.sales_owner.presence') }}", {
                            presence: this.presenceStatus
                        })
                        .then((response) => {
                            if (this.$emitter) {
                                this.$emitter.emit('add-flash', {
                                    type: 'success',
                                    message: 'Status updated to ' + this.presenceStatus
                                });
                            }
                        })
                        .catch((error) => {
                            console.error('Error updating presence:', error);
                        });
                    },

                    claimLead(leadId) {
                        this.claimingId = leadId;

                        this.$axios.post("{{ route('admin.dashboard.sales_owner.claim', 'replaceId') }}".replace('replaceId', leadId))
                        .then((response) => {
                            this.claimingId = null;

                            // Immediately remove claimed lead from unassigned queue
                            this.stats.unassigned_leads = (this.stats.unassigned_leads || []).filter(l => l.id !== leadId);
                            if (this.stats.unassigned_count && this.stats.unassigned_count > 0) {
                                this.stats.unassigned_count--;
                            }

                            if (this.$emitter) {
                                this.$emitter.emit('add-flash', {
                                    type: 'success',
                                    message: response.data.message || 'Lead claimed successfully!'
                                });
                            }

                            // Refresh dashboard data to update the counts and queues
                            this.fetchStats(true);
                        })
                        .catch((error) => {
                            this.claimingId = null;
                            const msg = error.response?.data?.message || 'Error claiming lead.';
                            if (this.$emitter) {
                                this.$emitter.emit('add-flash', {
                                    type: 'error',
                                    message: msg
                                });
                            }
                        });
                    },

                    getActivityIcon(type) {
                        switch (type) {
                            case 'call': return '📞';
                            case 'whatsapp': return '💬';
                            case 'email': return '✉️';
                            case 'note': return '📝';
                            case 'stage_change': return '🔄';
                            default: return '⚡';
                        }
                    },

                    getActivityIconStyle(type) {
                        switch (type) {
                            case 'call': return 'background-color: #eff6ff; color: #2563eb;';
                            case 'whatsapp': return 'background-color: #f0fdf4; color: #16a34a;';
                            case 'email': return 'background-color: #faf5ff; color: #9333ea;';
                            case 'note': return 'background-color: #fffbeb; color: #d97706;';
                            case 'stage_change': return 'background-color: #f5f3ff; color: #6366f1;';
                            default: return 'background-color: #f3f4f6; color: #374151;';
                        }
                    },

                    handleCardClick(card) {
                        if (card.isNewLeads) {
                            this.activeTab = 'unassigned';
                            this.selectedPipelineFilter = '';
                        } else {
                            if (this.selectedPipelineFilter === card.name) {
                                this.selectedPipelineFilter = '';
                            } else {
                                this.selectedPipelineFilter = card.name;
                                if (this.activeTab === 'unassigned') {
                                    this.activeTab = 'mine';
                                }
                            }
                        }
                    },

                    isCardActive(card) {
                        if (card.isNewLeads) {
                            return this.activeTab === 'unassigned' && !this.selectedPipelineFilter;
                        }
                        return this.selectedPipelineFilter === card.name;
                    },

                    getInitials(name) {
                        if (!name) return 'L';
                        const parts = name.trim().split(/\s+/);
                        if (parts.length >= 2) {
                            return (parts[0][0] + parts[1][0]).toUpperCase();
                        }
                        return name.slice(0, 2).toUpperCase();
                    },

                    getAvatarColor(name) {
                        const colors = [
                            { bg: '#f3e8ff', text: '#7e22ce' }, // purple
                            { bg: '#fef3c7', text: '#b45309' }, // amber
                            { bg: '#dcfce7', text: '#15803d' }, // green
                            { bg: '#eff6ff', text: '#1d4ed8' }, // blue
                            { bg: '#cffafe', text: '#0e7490' }, // cyan
                            { bg: '#fce7f3', text: '#be185d' }, // pink
                        ];
                        let hash = 0;
                        for (let i = 0; i < (name || '').length; i++) {
                            hash = name.charCodeAt(i) + ((hash << 5) - hash);
                        }
                        return colors[Math.abs(hash) % colors.length];
                    },

                    getVerticalBadgeStyle(category) {
                        const cat = (category || '').toLowerCase();
                        if (cat.includes('chit')) {
                            return { bg: '#fef3c7', text: '#92400e', border: '#fde68a' };
                        }
                        if (cat.includes('loan')) {
                            return { bg: '#eff6ff', text: '#1e40af', border: '#bfdbfe' };
                        }
                        if (cat.includes('insur')) {
                            return { bg: '#ecfdf5', text: '#065f46', border: '#a7f3d0' };
                        }
                        if (cat.includes('partner') && cat.includes('onboard')) {
                            return { bg: '#faf5ff', text: '#6b21a8', border: '#e9d5ff' };
                        }
                        if (cat.includes('partner')) {
                            return { bg: '#fdf2f8', text: '#9d174d', border: '#fbcfe8' };
                        }
                        if (cat.includes('enquir') || cat.includes('customer')) {
                            return { bg: '#ecfeff', text: '#155e75', border: '#a5f3fc' };
                        }
                        return { bg: '#f3f4f6', text: '#374151', border: '#e5e7eb' };
                    },

                    getSourceIcon(source) {
                        const src = (source || '').toLowerCase();
                        if (src.includes('whatsapp')) return { icon: '💬', label: 'WhatsApp' };
                        if (src.includes('phone') || src.includes('call')) return { icon: '📞', label: 'Phone' };
                        if (src.includes('mail')) return { icon: '✉️', label: 'Email' };
                        if (src.includes('form')) return { icon: '📄', label: 'Web Form' };
                        if (src.includes('web')) return { icon: '🌐', label: 'Web' };
                        if (src.includes('direct')) return { icon: '👤', label: 'Direct' };
                        if (src.includes('upload')) return { icon: '📁', label: 'Upload' };
                        return { icon: '📄', label: source || 'Web Form' };
                    },

                    getPipelineMeta(name, index = 0) {
                        const lower = (name || '').toLowerCase();
                        if (lower.includes('chit')) {
                            return { borderColor: '#f59e0b', iconBg: '#fef3c7', iconColor: '#b45309', icon: '🪙', iconType: 'chits', subtitle: 'Chit Funds' };
                        }
                        if (lower.includes('loan')) {
                            return { borderColor: '#3b82f6', iconBg: '#eff6ff', iconColor: '#1d4ed8', icon: '💸', iconType: 'loans', subtitle: 'Borrowing & Credit' };
                        }
                        if (lower.includes('insur')) {
                            return { borderColor: '#10b981', iconBg: '#ecfdf5', iconColor: '#047857', icon: '🛡️', iconType: 'insurance', subtitle: 'Policy & Protection' };
                        }
                        if (lower.includes('onboard')) {
                            return { borderColor: '#8b5cf6', iconBg: '#faf5ff', iconColor: '#7e22ce', icon: '🤝', iconType: 'partners', subtitle: 'Partner Onboarding' };
                        }
                        if (lower.includes('partner') && lower.includes('enquir')) {
                            return { borderColor: '#ec4899', iconBg: '#fdf2f8', iconColor: '#be185d', icon: '💬', iconType: 'partners', subtitle: 'Partner Enquiry' };
                        }
                        if (lower.includes('partner')) {
                            return { borderColor: '#ec4899', iconBg: '#fdf2f8', iconColor: '#be185d', icon: '💬', iconType: 'partners', subtitle: 'Partner Channel' };
                        }
                        if (lower.includes('customer') || lower.includes('enquir')) {
                            return { borderColor: '#06b6d4', iconBg: '#ecfeff', iconColor: '#0e7490', icon: '👤', iconType: 'new_leads', subtitle: 'Customer Enquiry' };
                        }

                        // Dynamic palette rotation for any custom CRM pipeline
                        const palette = [
                            { borderColor: '#6366f1', iconBg: '#e0e7ff', iconColor: '#4338ca', icon: '📁', iconType: 'default', subtitle: 'Pipeline Leads' },
                            { borderColor: '#ec4899', iconBg: '#fce7f3', iconColor: '#be185d', icon: '📊', iconType: 'default', subtitle: 'Pipeline Leads' },
                            { borderColor: '#14b8a6', iconBg: '#ccfbf1', iconColor: '#0f766e', icon: '🚀', iconType: 'default', subtitle: 'Pipeline Leads' },
                            { borderColor: '#f97316', iconBg: '#ffedd5', iconColor: '#c2410c', icon: '💼', iconType: 'default', subtitle: 'Pipeline Leads' },
                            { borderColor: '#84cc16', iconBg: '#ecfccb', iconColor: '#4d7c0f', icon: '🌱', iconType: 'default', subtitle: 'Pipeline Leads' },
                        ];
                        return palette[index % palette.length];
                    },

                    getCategoryMeta(name) {
                        return this.getPipelineMeta(name, 0);
                    },

                    goToLead(id) {
                        window.location.href = "{{ route('admin.leads.view', 'replaceId', false) }}".replace('replaceId', id);
                    },

                    getCategoryPercentage(count) {
                        const total = this.stats.kpis?.total_assigned_leads || 0;
                        if (total === 0 || !count) return 0;
                        return Math.round((count / total) * 100);
                    },

                    getCardStyle(lead) {
                        if (!lead.is_branch_queue && (lead.has_activity || lead.is_completed)) {
                            return 'border-left: 5px solid #22c55e !important; background-color: rgba(34, 197, 94, 0.08) !important; border-color: #86efac;';
                        }
                        if (this.activeViewers[lead.id]) {
                            return 'border-left: 5px solid #eab308 !important; background-color: rgba(254, 240, 138, 0.22) !important; border-color: #facc15;';
                        }
                        return 'border-left: 5px solid #ef4444 !important; background-color: #ffffff;';
                    },

                    toggleLeadComplete(lead) {
                        this.$axios.post("{{ route('admin.dashboard.toggle_lead_complete', 'replaceId') }}".replace('replaceId', lead.id))
                            .then((res) => {
                                lead.is_completed = res.data.is_completed;
                                if (lead.is_completed) {
                                    // Completed lead disappears from all 3 tabs immediately
                                    this.stats.unassigned_leads = (this.stats.unassigned_leads || []).filter(l => l.id !== lead.id);
                                    this.stats.my_leads = (this.stats.my_leads || []).filter(l => l.id !== lead.id);
                                    this.stats.group_leads = (this.stats.group_leads || []).filter(l => l.id !== lead.id);

                                    if (this.stats.unassigned_count && this.stats.unassigned_count > 0) this.stats.unassigned_count--;
                                    if (this.stats.my_leads_count && this.stats.my_leads_count > 0) this.stats.my_leads_count--;
                                    if (this.stats.group_leads_count && this.stats.group_leads_count > 0) this.stats.group_leads_count--;
                                }
                                if (this.$emitter) {
                                    this.$emitter.emit('add-flash', {
                                        type: 'success',
                                        message: lead.is_completed ? 'Lead marked as completed and removed from queue' : 'Lead reopened'
                                    });
                                }
                            })
                            .catch(() => {
                                if (this.$emitter) {
                                    this.$emitter.emit('add-flash', {
                                        type: 'error',
                                        message: 'Failed to update lead status'
                                    });
                                }
                            });
                    },

                    markFollowupDone(item) {
                        this.$axios.post("{{ route('admin.dashboard.reminders.done', 'replaceId') }}".replace('replaceId', item.id))
                            .then(() => {
                                item.status = 'completed';
                                item.is_done = true;
                                item.severity = 'DONE';
                                const now = new Date();
                                const datePart = now.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
                                const timePart = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: true });
                                item.due_human = `Done: ${datePart}, ${timePart}`;
                                if (this.stats.followup_counts) {
                                    if (item.is_overdue && this.stats.followup_counts.overdue > 0) {
                                        this.stats.followup_counts.overdue--;
                                    } else if (this.stats.followup_counts.upcoming > 0) {
                                        this.stats.followup_counts.upcoming--;
                                    }
                                    this.stats.followup_counts.completed++;
                                }
                                if (this.$emitter) {
                                    this.$emitter.emit('add-flash', {
                                        type: 'success',
                                        message: 'Follow-up marked as completed'
                                    });
                                }
                            })
                            .catch(() => {
                                if (this.$emitter) {
                                    this.$emitter.emit('add-flash', {
                                        type: 'error',
                                        message: 'Failed to complete follow-up'
                                    });
                                }
                            });
                    },

                    setAnalyticsDateRange(range) {
                        this.analyticsDateRange = range;
                        this.updateAnalyticsDates();
                        this.fetchPipelineAnalytics();
                    },

                    updateAnalyticsDates() {
                        const now = new Date();
                        const toYMD = (d) => {
                            const year = d.getFullYear();
                            const month = String(d.getMonth() + 1).padStart(2, '0');
                            const day = String(d.getDate()).padStart(2, '0');
                            return `${year}-${month}-${day}`;
                        };

                        if (this.analyticsDateRange === 'today') {
                            this.analyticsStartDate = toYMD(now);
                            this.analyticsEndDate = toYMD(now);
                        } else if (this.analyticsDateRange === 'yesterday') {
                            const y = new Date(now);
                            y.setDate(y.getDate() - 1);
                            this.analyticsStartDate = toYMD(y);
                            this.analyticsEndDate = toYMD(y);
                        } else if (this.analyticsDateRange === 'week') {
                            const day = now.getDay();
                            const diffToMonday = (day === 0 ? -6 : 1) - day;
                            const monday = new Date(now);
                            monday.setDate(now.getDate() + diffToMonday);
                            const sunday = new Date(monday);
                            sunday.setDate(monday.getDate() + 6);
                            this.analyticsStartDate = toYMD(monday);
                            this.analyticsEndDate = toYMD(sunday);
                        } else if (this.analyticsDateRange === 'month') {
                            const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
                            const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);
                            this.analyticsStartDate = toYMD(firstDay);
                            this.analyticsEndDate = toYMD(lastDay);
                        } else if (this.analyticsDateRange === 'day') {
                            this.analyticsStartDate = this.analyticsSingleDay;
                            this.analyticsEndDate = this.analyticsSingleDay;
                        }
                    },

                    fetchPipelineAnalytics() {
                        if (this.selectedPipelineId) {
                            sessionStorage.setItem('dashboard_selected_pipeline_id', this.selectedPipelineId);
                        }

                        this.pipelineAnalyticsLoading = true;
                        this.$axios.get("{{ route('admin.dashboard.pipeline_analytics') }}", {
                            params: {
                                pipeline_id: this.selectedPipelineId,
                                user_id: this.selectedAnalyticsUserId,
                                date_range: this.analyticsDateRange,
                                start_date: this.analyticsDateRange === 'day' ? this.analyticsSingleDay : this.analyticsStartDate,
                                end_date: this.analyticsDateRange === 'day' ? this.analyticsSingleDay : this.analyticsEndDate,
                            }
                        })
                        .then((res) => {
                            this.analyticsData = res.data;
                            if (res.data.start_date) {
                                this.analyticsStartDate = res.data.start_date;
                            }
                            if (res.data.end_date) {
                                this.analyticsEndDate = res.data.end_date;
                            }
                            if (res.data.selected_pipeline_id) {
                                this.selectedPipelineId = res.data.selected_pipeline_id;
                                sessionStorage.setItem('dashboard_selected_pipeline_id', this.selectedPipelineId);
                            }
                            this.pipelineAnalyticsLoading = false;
                        })
                        .catch((err) => {
                            this.pipelineAnalyticsLoading = false;
                            console.error('Failed to load pipeline analytics', err);
                        });
                    },

                    exportPipelineAnalytics() {
                        this.isExportingAnalytics = true;
                        const params = new URLSearchParams({
                            pipeline_id: this.selectedPipelineId || '',
                            user_id: this.selectedAnalyticsUserId || '',
                            date_range: this.analyticsDateRange || 'today',
                            start_date: this.analyticsDateRange === 'day' ? this.analyticsSingleDay : (this.analyticsStartDate || ''),
                            end_date: this.analyticsDateRange === 'day' ? this.analyticsSingleDay : (this.analyticsEndDate || ''),
                            single_day: this.analyticsSingleDay || '',
                        });

                        window.location.href = "{{ route('admin.dashboard.pipeline_analytics.export') }}?" + params.toString();

                        setTimeout(() => {
                            this.isExportingAnalytics = false;
                        }, 2500);
                    },

                    goToSliceLeads(slice) {
                        let url = "{{ route('admin.dashboard.pipeline_leads') }}";
                        const params = new URLSearchParams();
                        params.append('pipeline_id', this.selectedPipelineId);
                        if (slice.is_pending_followup) {
                            params.append('stage_id', 'pending_followups');
                            params.append('is_pending', '1');
                        } else {
                            params.append('stage_id', slice.stage_id);
                        }
                        if (this.selectedAnalyticsUserId && this.selectedAnalyticsUserId !== 'all') {
                            params.append('user_id', this.selectedAnalyticsUserId);
                        }
                        params.append('date_range', this.analyticsDateRange);

                        let sDate = this.analyticsStartDate;
                        let eDate = this.analyticsEndDate;
                        if (this.analyticsDateRange === 'day') {
                            sDate = this.analyticsSingleDay;
                            eDate = this.analyticsSingleDay;
                        } else if (this.analyticsData && this.analyticsData.start_date && this.analyticsData.end_date) {
                            sDate = this.analyticsData.start_date;
                            eDate = this.analyticsData.end_date;
                        }
                        if (sDate) params.append('start_date', sDate);
                        if (eDate) params.append('end_date', eDate);

                        window.location.href = url + '?' + params.toString();
                    },

                    getSliceDashArray(slice) {
                        const total = this.donutTotalLeads;
                        const C = 2 * Math.PI * 60;
                        if (total <= 0 || !slice || !slice.count) return `0 ${C}`;
                        const len = (slice.count / total) * C;
                        return `${len} ${C - len}`;
                    },

                    getSliceDashOffset(index) {
                        const total = this.donutTotalLeads;
                        if (total <= 0) return 0;
                        const slices = this.donutSlices;
                        let cumulative = 0;
                        for (let i = 0; i < index; i++) {
                            cumulative += (slices[i] && slices[i].count) ? slices[i].count : 0;
                        }
                        const C = 2 * Math.PI * 60;
                        return - (cumulative / total) * C;
                    }
                }
            });
        </script>
    @endPushOnce
</x-admin::layouts>
