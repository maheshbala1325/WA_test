<x-admin::layouts>
    <x-slot:title>
        Superadmin Executive Dashboard
    </x-slot>

    <!-- Superadmin Vue Dashboard Component -->
    <v-superadmin-dashboard></v-superadmin-dashboard>

    @pushOnce('scripts')
        <script type="module" src="{{ vite()->asset('js/chart.js') }}"></script>

        <script type="text/x-template" id="v-superadmin-dashboard-template">
            <div class="flex flex-col gap-4">
                <!-- Top Control & Filter Bar -->
                <div class="flex items-center justify-between gap-4 flex-wrap">
                    <div class="flex flex-col gap-1">
                        <div class="flex items-center gap-2">
                            <h1 class="text-xl font-bold dark:text-white">
                                Superadmin Executive Dashboard
                            </h1>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                Live Operations
                            </span>
                        </div>
                        <p class="text-xs text-gray-500">
                            Executive operations center, stage SLA bottleneck triage & financial vertical performance
                        </p>
                    </div>

                    <!-- Filter Controls -->
                    <div class="flex items-center gap-2 flex-wrap">
                        <!-- Quick Time Range Presets -->
                        <select 
                            v-model="selectedTimePreset" 
                            @change="applyTimePreset"
                            class="custom-select flex min-h-[39px] w-[140px] rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-normal text-gray-600 transition-all hover:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                        >
                            <option value="today">Today</option>
                            <option value="this_week">This Week</option>
                            <option value="last_week">Last Week</option>
                            <option value="this_month">This Month</option>
                        </select>

                        <!-- Pipeline Selector -->
                        @if ($pipelines->count() > 1)
                            <select
                                class="custom-select flex min-h-[39px] w-[160px] rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-normal text-gray-600 transition-all hover:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                                v-model="filters.pipeline_id"
                                @change="fetchDashboardStats"
                            >
                                <option value="">All Pipelines</option>
                                @foreach ($pipelines as $pipeline)
                                    <option value="{{ $pipeline->id }}">{{ $pipeline->name }}</option>
                                @endforeach
                            </select>
                        @endif

                        <!-- Date Range Pickers -->
                        <x-admin::flat-picker.date class="!w-[130px]" ::allow-input="false" ::max-date="filters.end">
                            <input
                                class="flex min-h-[39px] w-full rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-600 transition-all hover:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                                v-model="filters.start"
                                @change="fetchDashboardStats"
                                placeholder="@lang('admin::app.dashboard.index.start-date')"
                            />
                        </x-admin::flat-picker.date>

                        <x-admin::flat-picker.date class="!w-[130px]" ::allow-input="false" ::max-date="filters.end">
                            <input
                                class="flex min-h-[39px] w-full rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-600 transition-all hover:border-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300"
                                v-model="filters.end"
                                @change="fetchDashboardStats"
                                placeholder="@lang('admin::app.dashboard.index.end-date')"
                            />
                        </x-admin::flat-picker.date>
                    </div>
                </div>

                <!-- Secondary Filter Bar (Sources, Agents, Branch) -->
                <div class="flex items-center gap-3 p-3 rounded-lg border border-gray-300 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-xs flex-wrap">
                    <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Filters:</span>
                    
                    <!-- Lead Source Filter -->
                    <select 
                        v-model="filters.source" 
                        @change="fetchDashboardStats"
                        class="text-xs rounded-md border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-800 dark:text-gray-200 px-2.5 py-1.5 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                    >
                        <option value="">All Lead Sources</option>
                        @foreach ($sources as $src)
                            <option value="{{ $src->id }}">{{ $src->name }}</option>
                        @endforeach
                    </select>

                    <!-- Executive / Agent Filter -->
                    <select 
                        v-model="filters.agent_id" 
                        @change="fetchDashboardStats"
                        class="text-xs rounded-md border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-800 dark:text-gray-200 px-2.5 py-1.5 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                    >
                        <option value="">All Executives & Agents</option>
                        @foreach ($agents as $ag)
                            <option value="{{ $ag->id }}">{{ $ag->name }}</option>
                        @endforeach
                    </select>

                    <!-- Branch Filter -->
                    <select 
                        v-model="filters.branch" 
                        @change="fetchDashboardStats"
                        class="text-xs rounded-md border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-800 dark:text-gray-200 px-2.5 py-1.5 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                    >
                        <option value="">All Branches</option>
                        @foreach ($branches as $br)
                            <option value="{{ $br->id }}">{{ $br->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- 2-Column Dashboard Body Grid Layout -->
                <div class="mt-1 flex gap-4 max-xl:flex-wrap">
                    <!-- Left Section (Wide ~70%) -->
                    <div class="flex flex-1 flex-col gap-4 max-xl:flex-auto">
                        <!-- Hero Section: Inbound Lead Velocity & Pipeline Portfolio Value -->
                        <div class="rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                            <div class="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-800">
                                <div>
                                    <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                        Inbound Lead Velocity & Pipeline Trajectory
                                    </h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        Daily inbound lead volume trends & arrivals
                                    </p>
                                </div>
                            </div>

                            <!-- Velocity Chart Canvas -->
                            <div class="mt-4 relative h-[200px] w-full">
                                <canvas id="superadmin_velocity_chart" style="height: 200px; width: 100%;"></canvas>
                            </div>
                        </div>

                        <!-- Top Operational KPI Alert Bar (5 Metric Cards) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-3">
                            <div class="flex flex-col gap-1.5 rounded-lg border border-gray-300 bg-white p-3.5 dark:border-gray-800 dark:bg-gray-900">
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total Leads Captured</p>
                                <p class="text-xl font-bold text-gray-900 dark:text-white">@{{ kpis.total_leads_captured || 0 }}</p>
                                <p class="text-[10px] text-blue-600 dark:text-blue-400 font-medium">Inbound Volume</p>
                            </div>

                            <div class="flex flex-col gap-1.5 rounded-lg border border-amber-300 bg-white p-3.5 dark:border-amber-900/50 dark:bg-gray-900">
                                <p class="text-xs font-semibold text-amber-700 dark:text-amber-400">Triage Bottleneck</p>
                                <p class="text-xl font-bold text-amber-600 dark:text-amber-400">@{{ kpis.triage_bottlenecks || 0 }}</p>
                                <p class="text-[10px] text-amber-600 font-medium">Unassigned > 3h</p>
                            </div>

                            <div class="flex flex-col gap-1.5 rounded-lg border border-gray-300 bg-white p-3.5 dark:border-gray-800 dark:bg-gray-900">
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Agent Followup Load</p>
                                <p class="text-xl font-bold text-gray-900 dark:text-white">@{{ kpis.agent_followup_load || 0 }}</p>
                                <p class="text-[10px] text-purple-600 dark:text-purple-400 font-medium">Active Tasks</p>
                            </div>

                            <div class="flex flex-col gap-1.5 rounded-lg border border-orange-300 bg-white p-3.5 dark:border-orange-900/50 dark:bg-gray-900">
                                <p class="text-xs font-semibold text-orange-700 dark:text-orange-400">Stagnant Leads</p>
                                <p class="text-xl font-bold text-orange-600 dark:text-orange-400">@{{ kpis.stagnant_leads_alert || 0 }}</p>
                                <p class="text-[10px] text-orange-600 font-medium">> 7 Days Inactive</p>
                            </div>

                            <div class="flex flex-col gap-1.5 rounded-lg border border-rose-300 bg-white p-3.5 dark:border-rose-900/50 dark:bg-gray-900">
                                <p class="text-xs font-semibold text-rose-700 dark:text-rose-400">Escalations</p>
                                <p class="text-xl font-bold text-rose-600 dark:text-rose-400">@{{ kpis.active_escalations_pending || 0 }}</p>
                                <p class="text-[10px] text-rose-600 font-medium">Awaiting Decision</p>
                            </div>
                        </div>

                        <!-- 👨‍💼 Agent Efficiency Widget Table -->
                        <div class="rounded-lg border border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900 p-4">
                            <div class="flex items-center justify-between mb-3">
                                <div>
                                    <p class="text-base font-semibold dark:text-gray-300">
                                        Agent Efficiency
                                    </p>
                                    <p class="text-xs text-gray-500">Monitor executive efficiency, scheduled agendas, and overdue bottlenecks</p>
                                </div>
                                <span class="text-xs text-gray-500 font-medium">@{{ agentMonitoring.length }} Agents</span>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs text-gray-700 dark:text-gray-300">
                                    <thead class="bg-gray-50 dark:bg-gray-800/70 text-[11px] text-gray-600 dark:text-gray-400 font-bold border-b border-gray-200 dark:border-gray-800">
                                        <tr>
                                            <th class="px-4 py-3 min-w-[180px]">Executive / Agent Name</th>
                                            <th class="px-3 py-3 text-center min-w-[130px]">Total Active Assigned Leads</th>
                                            <th class="px-3 py-3 text-center min-w-[130px]">Scheduled Followups (Today)</th>
                                            <th class="px-3 py-3 text-center min-w-[110px]">Overdue Followups</th>
                                            <th class="px-3 py-3 text-center min-w-[140px]">Stagnant Leads (> 7 Days Inactive)</th>
                                            <th class="px-3 py-3 text-center min-w-[110px]">Escalated Tickets</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                        <tr v-for="agent in agentMonitoring" :key="agent.id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/40">
                                            <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">
                                                @{{ agent.name }}
                                                <div class="text-[10px] text-gray-400 font-normal">@{{ agent.email }}</div>
                                            </td>
                                            <td class="px-3 py-3 text-center font-bold text-blue-600">@{{ agent.total_active_leads }}</td>
                                            <td class="px-3 py-3 text-center font-bold text-purple-600">@{{ agent.scheduled_today }}</td>
                                            <td class="px-3 py-3 text-center font-bold" :class="agent.overdue_followups > 0 ? 'text-red-600' : 'text-gray-400'">
                                                @{{ agent.overdue_followups }}
                                            </td>
                                            <td class="px-3 py-3 text-center font-bold" :class="agent.stagnant_leads > 0 ? 'text-orange-600' : 'text-gray-400'">
                                                @{{ agent.stagnant_leads }}
                                            </td>
                                            <td class="px-3 py-3 text-center font-bold" :class="agent.escalated_tickets > 0 ? 'text-rose-600' : 'text-gray-400'">
                                                @{{ agent.escalated_tickets }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- 🏢 Matrix 1: B2C Customer Service Pipeline Matrix -->
                        <div class="rounded-lg border border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900 p-4">
                            <div class="flex items-center justify-between mb-3">
                                <div>
                                    <p class="text-base font-semibold dark:text-gray-300">
                                        Customer Service Pipeline
                                    </p>
                                    <p class="text-xs text-gray-500">Tracks direct customer sales, external partner handoffs, partner-driven conversions, and customer escalations.</p>
                                </div>
                                <span class="text-xs font-semibold px-2 py-1 bg-gray-100 dark:bg-gray-800 rounded">B2C Pipeline</span>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs text-gray-700 dark:text-gray-300">
                                    <thead class="bg-gray-50 dark:bg-gray-800/70 text-[11px] text-gray-600 dark:text-gray-400 font-bold border-b border-gray-200 dark:border-gray-800">
                                        <tr>
                                            <th class="px-3.5 py-3 min-w-[140px]">Service Vertical</th>
                                            <th class="px-3 py-3 text-center min-w-[100px]">New Customers</th>
                                            <th class="px-3 py-3 text-center min-w-[120px]">New Customers (Handed to Partner)</th>
                                            <th class="px-3 py-3 text-center min-w-[130px] text-emerald-600">New Customers (Converted by Partner)</th>
                                            <th class="px-3 py-3 text-center min-w-[130px]">Existing Customers (New Scheme / Cross-sell)</th>
                                            <th class="px-3 py-3 text-center min-w-[120px]">Existing Customers (Handed to Partner)</th>
                                            <th class="px-3 py-3 text-center min-w-[130px] text-emerald-600">Existing Customers (Converted by Partner)</th>
                                            <th class="px-3 py-3 text-center min-w-[110px] text-rose-600">Customer Issues Escalated</th>
                                            <th class="px-3 py-3 text-center min-w-[120px] font-extrabold text-blue-600">Total Active Customer Volume</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 font-medium">
                                        <tr v-for="row in b2cMatrix.rows" :key="row.vertical" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/40">
                                            <td class="px-3.5 py-3 font-bold text-gray-900 dark:text-white">@{{ row.vertical }}</td>
                                            <td class="px-3 py-3 text-center">@{{ row.new_customers }}</td>
                                            <td class="px-3 py-3 text-center">@{{ row.new_handed_to_partner }}</td>
                                            <td class="px-3 py-3 text-center text-emerald-600 font-bold">@{{ row.new_converted_by_partner }}</td>
                                            <td class="px-3 py-3 text-center">@{{ row.existing_customers }}</td>
                                            <td class="px-3 py-3 text-center">@{{ row.existing_handed_to_partner }}</td>
                                            <td class="px-3 py-3 text-center text-emerald-600 font-bold">@{{ row.existing_converted_partner }}</td>
                                            <td class="px-3 py-3 text-center" :class="row.customer_escalated > 0 ? 'text-rose-600 font-bold' : 'text-gray-400'">
                                                @{{ row.customer_escalated }}
                                            </td>
                                            <td class="px-3 py-3 text-center font-extrabold text-blue-600">@{{ row.total_volume }}</td>
                                        </tr>
                                    </tbody>
                                    <tfoot class="bg-gray-100 dark:bg-gray-800 font-bold text-gray-900 dark:text-white border-t-2 border-gray-300 dark:border-gray-700">
                                        <tr>
                                            <td class="px-3.5 py-3 uppercase text-xs">Total</td>
                                            <td class="px-3 py-3 text-center">@{{ b2cMatrix.totals.new_customers }}</td>
                                            <td class="px-3 py-3 text-center">@{{ b2cMatrix.totals.new_handed_to_partner }}</td>
                                            <td class="px-3 py-3 text-center text-emerald-600 font-extrabold">@{{ b2cMatrix.totals.new_converted_by_partner }}</td>
                                            <td class="px-3 py-3 text-center">@{{ b2cMatrix.totals.existing_customers }}</td>
                                            <td class="px-3 py-3 text-center">@{{ b2cMatrix.totals.existing_handed_to_partner }}</td>
                                            <td class="px-3 py-3 text-center text-emerald-600 font-extrabold">@{{ b2cMatrix.totals.existing_converted_partner }}</td>
                                            <td class="px-3 py-3 text-center text-rose-600 font-extrabold">@{{ b2cMatrix.totals.customer_escalated }}</td>
                                            <td class="px-3 py-3 text-center text-blue-600 font-extrabold">@{{ b2cMatrix.totals.total_volume }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <!-- 🤝 Matrix 2: B2B Partner Operations & Channel Performance Matrix -->
                        <div class="rounded-lg border border-gray-300 bg-white dark:border-gray-800 dark:bg-gray-900 p-4">
                            <div class="flex items-center justify-between mb-3">
                                <div>
                                    <p class="text-base font-semibold dark:text-gray-300">
                                        Partner Operations
                                    </p>
                                    <p class="text-xs text-gray-500">Tracks partner distribution inquiries, onboarding conversion, partner-driven revenue conversion, and B2B escalations.</p>
                                </div>
                                <span class="text-xs font-semibold px-2 py-1 bg-gray-100 dark:bg-gray-800 rounded">B2B Channel Ops</span>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs text-gray-700 dark:text-gray-300">
                                    <thead class="bg-gray-50 dark:bg-gray-800/70 text-[11px] text-gray-600 dark:text-gray-400 font-bold border-b border-gray-200 dark:border-gray-800">
                                        <tr>
                                            <th class="px-3.5 py-3 min-w-[140px]">Service Vertical</th>
                                            <th class="px-3 py-3 text-center min-w-[110px]">New Partner Inquiries</th>
                                            <th class="px-3 py-3 text-center min-w-[110px]">Existing Partner Inquiries</th>
                                            <th class="px-3 py-3 text-center min-w-[130px] text-blue-600">New Partner Onboarding Inquiries</th>
                                            <th class="px-3 py-3 text-center min-w-[130px] text-emerald-600 font-bold">Successfully Onboarded Partners</th>
                                            <th class="px-3 py-3 text-center min-w-[140px] font-bold">Total Customers Converted by Partners</th>
                                            <th class="px-3 py-3 text-center min-w-[120px] text-rose-600 font-bold">Partner Escalations to Superadmin</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 font-medium">
                                        <tr v-for="row in b2bMatrix.rows" :key="row.vertical" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/40">
                                            <td class="px-3.5 py-3 font-bold text-gray-900 dark:text-white">@{{ row.vertical }}</td>
                                            <td class="px-3 py-3 text-center">@{{ row.new_partner_inquiries }}</td>
                                            <td class="px-3 py-3 text-center">@{{ row.existing_partner_inquiries }}</td>
                                            <td class="px-3 py-3 text-center text-blue-600 font-bold">@{{ row.onboarding_inquiries }}</td>
                                            <td class="px-3 py-3 text-center text-emerald-600 font-bold">@{{ row.onboarded_partners }}</td>
                                            <td class="px-3 py-3 text-center font-bold">@{{ row.converted_by_partners }}</td>
                                            <td class="px-3 py-3 text-center" :class="row.partner_escalations > 0 ? 'text-rose-600 font-bold' : 'text-gray-400'">
                                                @{{ row.partner_escalations }}
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot class="bg-gray-100 dark:bg-gray-800 font-bold text-gray-900 dark:text-white border-t-2 border-gray-300 dark:border-gray-700">
                                        <tr>
                                            <td class="px-3.5 py-3 uppercase text-xs">Total</td>
                                            <td class="px-3 py-3 text-center">@{{ b2bMatrix.totals.new_partner_inquiries }}</td>
                                            <td class="px-3 py-3 text-center">@{{ b2bMatrix.totals.existing_partner_inquiries }}</td>
                                            <td class="px-3 py-3 text-center text-blue-600">@{{ b2bMatrix.totals.onboarding_inquiries }}</td>
                                            <td class="px-3 py-3 text-center text-emerald-600 font-extrabold">@{{ b2bMatrix.totals.onboarded_partners }}</td>
                                            <td class="px-3 py-3 text-center font-extrabold">@{{ b2bMatrix.totals.converted_by_partners }}</td>
                                            <td class="px-3 py-3 text-center text-rose-600 font-extrabold">@{{ b2bMatrix.totals.partner_escalations }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Right Section (Sidebar ~30%) -->
                    <div class="flex w-[378px] max-w-full flex-col gap-4 max-sm:w-full">
                        <!-- 1. Pipeline Conversion Funnel -->
                        <div class="rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                            <div class="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-800">
                                <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                                    Pipeline Conversion Funnel
                                </h3>
                                <span class="text-xs font-semibold text-blue-600 dark:text-blue-400">
                                    @{{ kpis.total_leads_captured || 0 }} Leads
                                </span>
                            </div>

                            <div class="mt-4 flex flex-col gap-3">
                                <div v-for="stage in stageFunnel" :key="stage.id" class="flex flex-col gap-1">
                                    <div class="flex items-center justify-between text-xs font-medium">
                                        <span class="text-gray-700 dark:text-gray-300 truncate max-w-[200px]">
                                            @{{ stage.name }}
                                        </span>
                                        <span class="font-bold text-gray-900 dark:text-white">
                                            @{{ stage.count }} <span class="text-[10px] text-gray-400 font-normal">(@{{ stage.percentage }}%)</span>
                                        </span>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden">
                                        <div 
                                            class="h-full rounded-full bg-gradient-to-r from-blue-500 to-indigo-600 transition-all duration-500"
                                            :style="{ width: (stage.percentage > 0 ? stage.percentage : 2) + '%' }"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Lead Inflow by Channel (Donut Chart) -->
                        <div class="rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                            <div class="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-800">
                                <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                                    Lead Inflow by Channel
                                </h3>
                                <span class="text-xs text-gray-500 dark:text-gray-400">Source Mix</span>
                            </div>

                            <div class="mt-4 relative h-[180px] w-full flex items-center justify-center">
                                <canvas id="superadmin_sources_chart" style="height: 180px; width: 100%;"></canvas>
                            </div>

                            <div class="mt-4 grid grid-cols-2 gap-2 text-xs">
                                <div 
                                    v-for="(src, idx) in channelInflow" 
                                    :key="src.id"
                                    class="flex items-center justify-between p-2 rounded bg-gray-50 dark:bg-gray-800/60 border border-gray-100 dark:border-gray-800"
                                >
                                    <span class="text-gray-600 dark:text-gray-300 truncate">@{{ src.name }}</span>
                                    <span class="font-bold text-gray-900 dark:text-white">@{{ src.count }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- 🏢 3. Regional Branch Volume Breakdown -->
                        <div class="rounded-lg border border-gray-300 bg-white p-4 dark:border-gray-800 dark:bg-gray-900 shadow-2xs">
                            <div class="flex items-center justify-between border-b border-gray-200 pb-3 dark:border-gray-800">
                                <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                    <span>🏢</span> Regional Branch Volume
                                </h3>
                                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400">@{{ branchDistribution.length }} Branches</span>
                            </div>

                            <div class="mt-4 flex flex-col gap-3">
                                <div 
                                    v-for="branch in branchDistribution" 
                                    :key="branch.name"
                                    class="flex flex-col gap-1"
                                >
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-gray-700 dark:text-gray-300 font-medium truncate max-w-[200px]">@{{ branch.name }}</span>
                                        <span class="font-bold text-blue-600 dark:text-blue-400">@{{ branch.count }} leads (@{{ branch.percentage }}%)</span>
                                    </div>
                                    <div class="w-full h-1.5 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                                        <div 
                                            class="h-full rounded-full bg-gradient-to-r from-blue-500 to-indigo-600 transition-all duration-500"
                                            :style="{ width: (branch.percentage > 0 ? branch.percentage : 3) + '%' }"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </script>

        <script type="module">
            app.component('v-superadmin-dashboard', {
                template: '#v-superadmin-dashboard-template',

                data() {
                    return {
                        isLoading: true,
                        selectedTimePreset: 'this_month',
                        filters: {
                            start: "{{ $startDate->format('Y-m-d') }}",
                            end: "{{ $endDate->format('Y-m-d') }}",
                            pipeline_id: "{{ $defaultPipeline?->id }}",
                            source: '',
                            agent_id: '',
                            branch: '',
                        },
                        kpis: {},
                        portfolio: {},
                        velocity: { labels: [], data: [] },
                        channelInflow: [],
                        stageFunnel: [],
                        branchDistribution: [],
                        verticalDistribution: [],
                        agentMonitoring: [],
                        b2cMatrix: { rows: [], totals: {} },
                        b2bMatrix: { rows: [], totals: {} },
                        velocityChart: null,
                        sourcesChart: null,
                    }
                },

                mounted() {
                    this.fetchDashboardStats();
                },

                methods: {
                    fetchDashboardStats() {
                        this.isLoading = true;

                        const params = {
                            start: this.filters.start,
                            end: this.filters.end,
                            pipeline_id: this.filters.pipeline_id,
                            sources: this.filters.source ? [this.filters.source] : [],
                            agents: this.filters.agent_id ? [this.filters.agent_id] : [],
                            branch: this.filters.branch,
                        };

                        this.$axios.get("{{ route('admin.dashboard.super_admin.stats') }}", { params })
                            .then(response => {
                                this.kpis = response.data.kpis;
                                this.portfolio = response.data.portfolio || {};
                                this.velocity = response.data.velocity || { labels: [], data: [] };
                                this.channelInflow = response.data.channel_inflow || [];
                                this.stageFunnel = response.data.stage_funnel || [];
                                this.branchDistribution = response.data.branch_distribution || [];
                                this.verticalDistribution = response.data.vertical_distribution || [];
                                this.agentMonitoring = response.data.agent_monitoring || [];
                                this.b2cMatrix = response.data.b2c_matrix || { rows: [], totals: {} };
                                this.b2bMatrix = response.data.b2b_matrix || { rows: [], totals: {} };
                                this.isLoading = false;

                                setTimeout(() => {
                                    this.renderVelocityChart();
                                    this.renderSourcesChart();
                                }, 100);
                            })
                            .catch(error => {
                                console.error('Error loading Superadmin stats:', error);
                                this.isLoading = false;
                            });
                    },

                    renderVelocityChart() {
                        const ChartClass = window.Chart || (typeof Chart !== 'undefined' ? Chart : null);
                        const canvas = document.getElementById('superadmin_velocity_chart');
                        if (! canvas || ! ChartClass) {
                            setTimeout(() => this.renderVelocityChart(), 200);
                            return;
                        }

                        if (this.velocityChart) {
                            this.velocityChart.destroy();
                        }

                        const ctx = canvas.getContext('2d');
                        this.velocityChart = new ChartClass(ctx, {
                            type: 'line',
                            data: {
                                labels: this.velocity.labels || [],
                                datasets: [{
                                    label: 'Inbound Leads',
                                    data: this.velocity.data || [],
                                    borderColor: '#3B82F6',
                                    backgroundColor: 'rgba(59, 130, 246, 0.12)',
                                    borderWidth: 2.5,
                                    tension: 0.3,
                                    fill: true,
                                    pointRadius: 3,
                                    pointBackgroundColor: '#2563EB',
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { display: false }
                                },
                                scales: {
                                    x: {
                                        grid: { display: false },
                                        ticks: { font: { size: 10 }, maxRotation: 45 }
                                    },
                                    y: {
                                        beginAtZero: true,
                                        ticks: { precision: 0, font: { size: 10 } },
                                        grid: { color: 'rgba(156, 163, 175, 0.15)' }
                                    }
                                }
                            }
                        });
                    },

                    renderSourcesChart() {
                        const ChartClass = window.Chart || (typeof Chart !== 'undefined' ? Chart : null);
                        const canvas = document.getElementById('superadmin_sources_chart');
                        if (! canvas || ! ChartClass) {
                            setTimeout(() => this.renderSourcesChart(), 200);
                            return;
                        }

                        if (this.sourcesChart) {
                            this.sourcesChart.destroy();
                        }

                        const labels = (this.channelInflow || []).map(s => s.name);
                        const data = (this.channelInflow || []).map(s => s.count);
                        const colors = ['#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#EC4899', '#6366F1', '#14B8A6'];

                        const ctx = canvas.getContext('2d');
                        this.sourcesChart = new ChartClass(ctx, {
                            type: 'doughnut',
                            data: {
                                labels: labels.length > 0 ? labels : ['No Data'],
                                datasets: [{
                                    data: data.length > 0 && data.some(v => v > 0) ? data : [1],
                                    backgroundColor: colors.slice(0, Math.max(1, labels.length)),
                                    borderWidth: 2,
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '65%',
                                plugins: {
                                    legend: { display: false }
                                }
                            }
                        });
                    },

                    applyTimePreset() {
                        const now = new Date();
                        let start = new Date();
                        let end = new Date();

                        if (this.selectedTimePreset === 'today') {
                            start = new Date(now.setHours(0,0,0,0));
                            end = new Date(now.setHours(23,59,59,999));
                        } else if (this.selectedTimePreset === 'this_week') {
                            const firstDay = now.getDate() - now.getDay();
                            start = new Date(now.setDate(firstDay));
                            end = new Date();
                        } else if (this.selectedTimePreset === 'last_week') {
                            const prevSun = now.getDate() - now.getDay() - 7;
                            start = new Date(now.setDate(prevSun));
                            const prevSat = new Date(start);
                            prevSat.setDate(start.getDate() + 6);
                            end = prevSat;
                        } else if (this.selectedTimePreset === 'this_month') {
                            start = new Date(now.getFullYear(), now.getMonth(), 1);
                            end = new Date();
                        } else if (this.selectedTimePreset === 'last_30_days') {
                            start = new Date(now.setDate(now.getDate() - 30));
                            end = new Date();
                        }

                        this.filters.start = start.toISOString().split('T')[0];
                        this.filters.end = end.toISOString().split('T')[0];
                        this.fetchDashboardStats();
                    },
                }
            });
        </script>
    @endPushOnce
</x-admin::layouts>
