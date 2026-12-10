@php
    $isAuuraApp = ($lead->source?->name === 'Auura App');
    $rawEnquiries = $lead->enquiry_schemes ?? collect();

    $pipelineName = $lead->pipeline?->name ?? 'General';
    $isChits = str_contains(strtolower($pipelineName), 'chit');

    $formattedEnquiries = $rawEnquiries->map(function ($e) {
        return [
            'id' => $e->id,
            'lead_id' => $e->lead_id,
            'scheme_id' => $e->scheme_id,
            'scheme_name' => $e->scheme_name ?: 'Chit Scheme',
            'partner_name' => $e->partner_name,
            'chit_value' => $e->chit_value !== null ? (float) $e->chit_value : null,
            'plan' => $e->plan,
            'service_name' => $e->service_name ?: ($e->scheme_name ?: 'General Enquiry'),
            'status' => $e->status,
            'notes' => $e->notes,
            'created_at_formatted' => $e->created_at?->format('d M Y, h:i A') ?? 'N/A',
            'scheme_details' => $e->scheme_details ?? [],
        ];
    });
@endphp

<v-auura-enquiries
    :lead-id="{{ $lead->id }}"
    :initial-enquiries='@json($formattedEnquiries)'
    :is-auura-app="{{ $isAuuraApp ? 'true' : 'false' }}"
    :is-chits="{{ $isChits ? 'true' : 'false' }}"
    pipeline-name="{{ $pipelineName }}"
    lead-source-name="{{ $lead->source?->name ?? 'Web Form' }}"
>
</v-auura-enquiries>

@pushOnce('scripts')
    <script type="text/x-template" id="v-auura-enquiries-template">
        <div class="flex flex-col gap-4 p-2">
            <!-- Header Card -->
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-100 pb-4 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-red-500 to-rose-600 text-white font-extrabold text-xl shadow-sm shadow-red-200 dark:shadow-none">
                            A
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                @{{ tabTitle }}
                                <span
                                    v-if="enquiries && enquiries.length"
                                    class="inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700 dark:bg-red-950/50 dark:text-red-300"
                                >
                                    @{{ enquiries.length }} @{{ enquiries.length === 1 ? 'Enquiry' : 'Enquiries' }}
                                </span>
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                @{{ tabSubtitle }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span
                            v-if="isAuuraApp"
                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-400"
                        >
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            Source: Auura App
                        </span>
                        <span
                            v-else
                            class="inline-flex items-center gap-1.5 rounded-full bg-gray-50 border border-gray-200 px-3 py-1 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300"
                        >
                            Source: @{{ leadSourceName }}
                        </span>
                    </div>
                </div>

                <!-- Guardrail Notice Banner (Fully Reactive) -->
                <div
                    v-if="enquiries && enquiries.length"
                    id="auura-guardrail-banner"
                    class="mt-4 flex items-start gap-3 rounded-lg p-3.5 text-xs transition-all"
                    :class="hasOpenEnquiries
                        ? 'border border-amber-200 bg-amber-50/80 text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200'
                        : 'border border-emerald-200 bg-emerald-50/90 text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-200'"
                >
                    <span id="auura-guardrail-icon" class="shrink-0 flex items-center pt-0.5">
                        <svg
                            v-if="hasOpenEnquiries"
                            class="w-4 h-4 text-amber-600 dark:text-amber-400"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                        <svg
                            v-else
                            class="w-4 h-4 text-emerald-600 dark:text-emerald-400"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <div id="auura-guardrail-text">
                        <template v-if="hasOpenEnquiries">
                            <strong class="font-semibold">Stage Progression Guardrail:</strong>
                            <span> All enquiries on this lead must be updated to <strong>Closed - Won</strong> or <strong>Closed - Lost</strong> before moving this lead to the Won or Lost stage.</span>
                        </template>
                        <template v-else>
                            <strong class="font-semibold">Stage Progression Guardrail Satisfied:</strong>
                            <span> All enquiries on this lead are marked as <strong>Closed</strong>. You can now move this lead to the <strong>Won</strong> or <strong>Lost</strong> stage.</span>
                        </template>
                    </div>
                </div>

                <!-- Enquiries Table Section -->
                <div class="mt-5">
                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-50/80 text-gray-600 uppercase text-[10px] tracking-wider dark:bg-gray-800/60 dark:text-gray-400 border-b border-gray-200 dark:border-gray-800">
                                <tr>
                                    <template v-if="hasChitSchemes">
                                        <th class="py-3 px-4">Scheme & Partner</th>
                                        <th class="py-3 px-4">Chit Value</th>
                                        <th class="py-3 px-4">Plan</th>
                                        <th class="py-3 px-4">Enquiry Date</th>
                                        <th class="py-3 px-4 text-center">Status</th>
                                        <th class="py-3 px-4 text-center">Details</th>
                                    </template>
                                    <template v-else>
                                        <th class="py-3 px-4">Enquiry Service</th>
                                        <th class="py-3 px-4">Enquiry Date</th>
                                        <th class="py-3 px-4">Notes / Remarks</th>
                                        <th class="py-3 px-4 text-center">Status</th>
                                    </template>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <template v-if="enquiries && enquiries.length">
                                    <template v-for="enquiry in enquiries" :key="enquiry.id">
                                        <tr class="hover:bg-gray-50/50 transition-colors dark:hover:bg-gray-800/30">
                                            <!-- Chit Pipeline Columns -->
                                            <template v-if="hasChitSchemes">
                                                <!-- Scheme & Partner -->
                                                <td class="py-3.5 px-4">
                                                    <div class="flex flex-col gap-0.5">
                                                        <div class="flex items-center gap-2">
                                                            <span class="font-semibold text-gray-900 text-sm dark:text-white">
                                                                @{{ enquiry.scheme_name || 'Chit Scheme' }}
                                                            </span>
                                                        </div>
                                                        <span v-if="enquiry.partner_name" class="text-[11px] text-gray-500 dark:text-gray-400">
                                                            Partner: <strong class="text-gray-700 dark:text-gray-300">@{{ enquiry.partner_name }}</strong>
                                                        </span>
                                                    </div>
                                                </td>

                                                <!-- Chit Value -->
                                                <td class="py-3.5 px-4 font-semibold text-gray-900 dark:text-white">
                                                    <span v-if="enquiry.chit_value !== null">
                                                        ₹@{{ Number(enquiry.chit_value).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
                                                    </span>
                                                    <span v-else class="text-gray-400 font-normal">—</span>
                                                </td>

                                                <!-- Plan -->
                                                <td class="py-3.5 px-4">
                                                    <span v-if="enquiry.plan" class="inline-block rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                        @{{ enquiry.plan }}
                                                    </span>
                                                    <span v-else class="text-gray-400 font-normal">—</span>
                                                </td>
                                            </template>

                                            <!-- Non-Chit Pipeline Columns -->
                                            <template v-else>
                                                <td class="py-3.5 px-4">
                                                    <div class="flex items-center gap-2">
                                                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-gray-100 text-sm font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                                            📋
                                                        </span>
                                                        <div class="flex flex-col">
                                                            <span class="font-semibold text-gray-900 text-sm dark:text-white">
                                                                @{{ enquiry.service_name || enquiry.scheme_name || 'General Enquiry' }}
                                                            </span>
                                                            <span class="text-[11px] text-gray-500 dark:text-gray-400">
                                                                Pipeline: @{{ pipelineName }}
                                                            </span>
                                                        </div>
                                                    </div>
                                                </td>
                                            </template>

                                            <!-- Enquiry Date -->
                                            <td class="py-3.5 px-4 text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                                @{{ enquiry.created_at_formatted || 'N/A' }}
                                            </td>

                                            <template v-if="!hasChitSchemes">
                                                <td class="py-3.5 px-4 max-w-xs">
                                                    <p v-if="enquiry.notes" class="text-gray-700 text-xs dark:text-gray-300 line-clamp-2" :title="enquiry.notes">
                                                        @{{ enquiry.notes }}
                                                    </p>
                                                    <span v-else class="text-gray-400 font-normal">—</span>
                                                </td>
                                            </template>

                                            <!-- Status Column: Fully Reactive Locked Badge / Select -->
                                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                                <div :id="'enquiry-status-container-' + enquiry.id" class="relative inline-flex items-center justify-center">
                                                    <!-- Locked Status Badge -->
                                                    <span
                                                        v-if="isClosed(enquiry.status)"
                                                        class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1 text-xs font-semibold shadow-sm"
                                                        :class="statusClasses[enquiry.status] || 'bg-gray-50 text-gray-700 border-gray-200'"
                                                        :title="'Finalized as ' + enquiry.status + ' (locked)'"
                                                    >
                                                        <svg class="w-3.5 h-3.5 text-current shrink-0 inline-block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                            <rect x="5" y="11" width="14" height="10" rx="2" />
                                                            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                                        </svg>
                                                        @{{ enquiry.status }}
                                                    </span>

                                                    <!-- Interactive Status Select -->
                                                    <template v-else>
                                                        <select
                                                            :id="'enquiry-status-select-' + enquiry.id"
                                                            :value="enquiry.status"
                                                            :disabled="isUpdating[enquiry.id]"
                                                            @change="updateStatus(enquiry, $event)"
                                                            class="appearance-none cursor-pointer rounded-full border px-3.5 py-1 pr-6 text-xs font-semibold shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-1 transition-all"
                                                            :class="statusClasses[enquiry.status] || 'bg-blue-50 text-blue-700 border-blue-200'"
                                                            style="background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2212%22%20height%3D%2212%22%20viewBox%3D%220%200%2020%2020%22%20fill%3D%22currentColor%22%3E%3Cpath%20fill-rule%3D%22evenodd%22%20d%3D%22M5.293%207.293a1%201%200%20011.414%200L10%2010.586l3.293-3.293a1%201%200%20111.414%201.414l-4%204a1%201%200%2001-1.414%200l-4-4a1%201%200%20010-1.414z%22%20clip-rule%3D%22evenodd%22%2F%3E%3C%2Fsvg%3E'); background-repeat: no-repeat; background-position: right 0.45rem center; background-size: 0.7rem 0.7rem;"
                                                        >
                                                            <option
                                                                v-for="statusOpt in allowedStatuses"
                                                                :key="statusOpt"
                                                                :value="statusOpt"
                                                                class="bg-white text-gray-800 dark:bg-gray-800 dark:text-gray-200 font-normal py-1"
                                                            >
                                                                @{{ statusOpt }}
                                                            </option>
                                                        </select>
                                                        <span
                                                            v-if="isUpdating[enquiry.id]"
                                                            class="absolute right-1.5 h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"
                                                        ></span>
                                                    </template>
                                                </div>
                                            </td>

                                            <!-- Details Action Button (Chit Pipeline Only) -->
                                            <td v-if="hasChitSchemes" class="py-3.5 px-4 text-center whitespace-nowrap">
                                                <button
                                                    type="button"
                                                    @click="toggleCard(enquiry.id)"
                                                    :id="'toggle-btn-' + enquiry.id"
                                                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 shadow-xs hover:border-brandColor hover:text-brandColor dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:border-brandColor transition-all cursor-pointer group"
                                                    title="View clean scheme & consultation details"
                                                >
                                                    <svg class="w-3.5 h-3.5 text-gray-400 group-hover:text-brandColor shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                                    </svg>
                                                    <span>@{{ expandedCards[enquiry.id] ? 'Hide' : 'Details' }}</span>
                                                </button>
                                            </td>
                                        </tr>

                                        <!-- Expanded Details Card Row -->
                                        <tr
                                            v-if="hasChitSchemes && expandedCards[enquiry.id]"
                                            :id="'enquiry-card-' + enquiry.id"
                                            class="bg-gradient-to-r from-blue-50/20 via-slate-50/30 to-transparent dark:from-blue-950/20 dark:via-slate-900/40 dark:to-transparent border-b border-gray-200 dark:border-gray-800"
                                        >
                                            <td colspan="6" class="p-4 sm:p-5">
                                                <div class="rounded-xl border border-blue-100/80 bg-white p-5 shadow-sm dark:border-blue-950 dark:bg-gray-900 flex flex-col gap-4">
                                                    <!-- Card Header -->
                                                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3 dark:border-gray-800">
                                                        <div class="flex items-center gap-3">
                                                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-brandColor dark:bg-blue-950/60 shadow-xs">
                                                                <svg class="w-5 h-5 text-brandColor" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.5M4.5 21V10.5M3 21h18M3 10.5h18" />
                                                                </svg>
                                                            </div>
                                                            <div>
                                                                <div class="flex items-center gap-2">
                                                                    <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                                                                        @{{ enquiry.scheme_name || 'Chit Scheme' }}
                                                                    </h4>
                                                                    <span
                                                                        v-if="enquiry.plan"
                                                                        class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300 border border-slate-200 dark:border-slate-700"
                                                                    >
                                                                        @{{ enquiry.plan }} Plan
                                                                    </span>
                                                                </div>
                                                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                                                    Partner: <strong class="text-gray-700 dark:text-gray-300">@{{ enquiry.partner_name || '—' }}</strong>
                                                                </p>
                                                            </div>
                                                        </div>

                                                        <div class="flex items-center gap-2">
                                                            <span
                                                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold shadow-xs"
                                                                :class="statusClasses[enquiry.status] || ''"
                                                            >
                                                                <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                                                                Status: @{{ enquiry.status }}
                                                            </span>
                                                            <button
                                                                type="button"
                                                                @click="toggleCard(enquiry.id)"
                                                                class="rounded-lg border border-gray-200 bg-gray-50 p-1.5 text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 cursor-pointer text-xs"
                                                                title="Close details card"
                                                            >
                                                                ✕
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <!-- Key metrics grid -->
                                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                                        <!-- Chit Value -->
                                                        <div class="rounded-lg border border-emerald-200/70 bg-emerald-50/60 p-3 dark:border-emerald-900/50 dark:bg-emerald-950/30">
                                                            <span class="text-[10px] uppercase font-bold tracking-wider text-emerald-800 dark:text-emerald-300 block">Total Chit Value</span>
                                                            <span class="text-base font-extrabold font-mono text-emerald-700 dark:text-emerald-400 mt-1 block">
                                                                @{{ enquiry.chit_value !== null ? '₹' + Number(enquiry.chit_value).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '—' }}
                                                            </span>
                                                        </div>

                                                        <!-- Plan -->
                                                        <div class="rounded-lg border border-gray-200 bg-gray-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                                                            <span class="text-[10px] uppercase font-bold tracking-wider text-gray-500 dark:text-gray-400 block">Scheme Plan</span>
                                                            <span class="text-xs font-semibold text-gray-900 dark:text-white mt-1 block">
                                                                @{{ enquiry.plan || 'Standard' }}
                                                            </span>
                                                        </div>

                                                        <!-- Enquiry Date -->
                                                        <div class="rounded-lg border border-gray-200 bg-gray-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                                                            <span class="text-[10px] uppercase font-bold tracking-wider text-gray-500 dark:text-gray-400 block">Enquiry Date & Time</span>
                                                            <span class="text-xs font-semibold text-gray-900 dark:text-white mt-1 block">
                                                                @{{ enquiry.created_at_formatted || 'N/A' }}
                                                            </span>
                                                        </div>

                                                        <!-- Scheme Type / Method -->
                                                        <div class="rounded-lg border border-gray-200 bg-gray-50/70 p-3 dark:border-gray-800 dark:bg-gray-800/40">
                                                            <span class="text-[10px] uppercase font-bold tracking-wider text-gray-500 dark:text-gray-400 block">Chit Type / Auction</span>
                                                            <span class="text-xs font-semibold text-gray-900 dark:text-white mt-1 block">
                                                                @{{ (enquiry.scheme_details && enquiry.scheme_details.chit_type) || enquiry.plan || 'Standard' }}
                                                                @{{ (enquiry.scheme_details && enquiry.scheme_details.auction_type) ? '• ' + enquiry.scheme_details.auction_type : '' }}
                                                            </span>
                                                        </div>
                                                    </div>

                                                    <!-- Notes & Remarks Section -->
                                                    <div class="rounded-xl border border-amber-200/80 bg-amber-50/50 p-4 dark:border-amber-900/60 dark:bg-amber-950/25">
                                                        <div class="flex items-center gap-2 mb-2">
                                                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-amber-200/70 text-amber-900 dark:bg-amber-900/80 dark:text-amber-200">
                                                                <svg class="w-3 h-3 text-amber-800 dark:text-amber-200 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v4.77z" />
                                                                </svg>
                                                            </span>
                                                            <h5 class="text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-200">
                                                                Customer Notes & Consultation Remarks
                                                            </h5>
                                                        </div>
                                                        <div
                                                            v-if="enquiry.notes"
                                                            class="rounded-lg bg-white/80 p-3.5 text-xs text-gray-800 dark:bg-gray-900/80 dark:text-gray-200 border border-amber-100 dark:border-amber-950/60 leading-relaxed whitespace-pre-wrap font-sans"
                                                        >
                                                            @{{ enquiry.notes }}
                                                        </div>
                                                        <p v-else class="text-xs text-gray-500 dark:text-gray-400 italic pl-1">
                                                            No special notes or remarks recorded for this enquiry.
                                                        </p>
                                                    </div>

                                                    <!-- Finalized Status Notice -->
                                                    <div
                                                        v-if="isClosed(enquiry.status)"
                                                        class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400 pt-1"
                                                    >
                                                        <svg class="w-3.5 h-3.5 text-gray-500 shrink-0 inline-block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                            <rect x="5" y="11" width="14" height="10" rx="2" />
                                                            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                                                        </svg>
                                                        <span>This enquiry was closed as <strong>@{{ enquiry.status }}</strong> and is finalized.</span>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </template>

                                <!-- Empty State Row -->
                                <tr v-else>
                                    <td :colspan="hasChitSchemes ? 6 : 4" class="py-12 text-center text-gray-500 dark:text-gray-400">
                                        <div class="flex flex-col items-center justify-center gap-2">
                                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 text-gray-400 text-lg dark:bg-gray-800 dark:text-gray-500">
                                                📋
                                            </div>
                                            <span class="font-semibold text-xs text-gray-800 dark:text-gray-200">
                                                No enquiries recorded right now
                                            </span>
                                            <span class="text-[11px] text-gray-500 dark:text-gray-400 max-w-sm">
                                                <template v-if="isAuuraApp">
                                                    Customer enquiries submitted via the Auura Mobile & Web App will appear here in real time.
                                                </template>
                                                <template v-else>
                                                    This lead was created from source <strong>@{{ leadSourceName }}</strong>. Any enquiries submitted for this contact will be logged here.
                                                </template>
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-auura-enquiries', {
            template: '#v-auura-enquiries-template',

            props: {
                leadId: {
                    type: Number,
                    required: true,
                },
                initialEnquiries: {
                    type: Array,
                    default: () => [],
                },
                isAuuraApp: {
                    type: Boolean,
                    default: false,
                },
                isChits: {
                    type: Boolean,
                    default: true,
                },
                pipelineName: {
                    type: String,
                    default: 'Chits',
                },
                leadSourceName: {
                    type: String,
                    default: 'Web Form',
                },
            },

            data() {
                return {
                    enquiries: this.initialEnquiries ? JSON.parse(JSON.stringify(this.initialEnquiries)) : [],
                    isUpdating: {},
                    expandedCards: {},
                    statusClasses: {
                        'New': 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800',
                        'Opened': 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800',
                        'Consulted': 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
                        'Awaiting': 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800',
                        'Closed - Won': 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
                        'Closed - Lost': 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
                    },
                    allowedStatuses: ['New', 'Opened', 'Consulted', 'Awaiting', 'Closed - Won', 'Closed - Lost'],
                };
            },

            computed: {
                hasOpenEnquiries() {
                    if (!this.enquiries || !this.enquiries.length) return false;
                    return this.enquiries.some(e => !this.isClosed(e.status));
                },

                hasChitSchemes() {
                    return this.isChits || this.enquiries.some(e => Boolean(e.scheme_id || e.chit_value));
                },

                tabTitle() {
                    return this.isChits ? 'Auura Scheme Enquiries' : `Auura ${this.pipelineName} Enquiries`;
                },

                tabSubtitle() {
                    return this.isChits
                        ? 'Track multi-scheme enquiries and manage customer consultation status directly inside CRM.'
                        : `Track ${this.pipelineName} enquiries and manage customer consultation status directly inside CRM.`;
                },
            },

            mounted() {
                // Ensure session-level cache retains latest statuses even across v-activities remounts
                window.__AUURA_ENQUIRIES_CACHE__ = window.__AUURA_ENQUIRIES_CACHE__ || {};
                if (window.__AUURA_ENQUIRIES_CACHE__[this.leadId]) {
                    this.enquiries = JSON.parse(JSON.stringify(window.__AUURA_ENQUIRIES_CACHE__[this.leadId]));
                } else {
                    window.__AUURA_ENQUIRIES_CACHE__[this.leadId] = JSON.parse(JSON.stringify(this.enquiries));
                }

                this.$emitter.on('auura-enquiry-status-updated', (payload) => {
                    if (!payload || !payload.enquiry_id) return;
                    const found = this.enquiries.find(e => e.id == payload.enquiry_id);
                    if (found && found.status !== payload.status) {
                        found.status = payload.status;
                        window.__AUURA_ENQUIRIES_CACHE__[this.leadId] = JSON.parse(JSON.stringify(this.enquiries));
                    }
                });
            },

            methods: {
                isClosed(status) {
                    return ['Closed - Won', 'Closed - Lost'].includes(status);
                },

                toggleCard(enquiryId) {
                    this.expandedCards[enquiryId] = !this.expandedCards[enquiryId];
                },

                updateStatus(enquiry, event) {
                    const newStatus = event.target.value;
                    const oldStatus = enquiry.status;

                    if (this.isClosed(oldStatus)) {
                        return;
                    }

                    this.isUpdating[enquiry.id] = true;

                    this.$axios.put(`/admin/leads/${this.leadId}/enquiry-schemes/${enquiry.id}/status`, {
                        status: newStatus,
                    })
                    .then(response => {
                        this.isUpdating[enquiry.id] = false;
                        const data = response.data;

                        if (data.success) {
                            enquiry.status = newStatus;

                            // Update session cache so any remount preserves Closed - Lost
                            window.__AUURA_ENQUIRIES_CACHE__ = window.__AUURA_ENQUIRIES_CACHE__ || {};
                            window.__AUURA_ENQUIRIES_CACHE__[this.leadId] = JSON.parse(JSON.stringify(this.enquiries));

                            if (data.products && Array.isArray(data.products)) {
                                this.$emitter.emit('lead-products-updated', data.products);
                            }

                            if (data.assigned_product) {
                                this.$emitter.emit('lead-product-added', data.assigned_product);
                            }

                            this.$emitter.emit('refresh-lead-products');

                            this.$emitter.emit('auura-enquiry-status-updated', {
                                enquiry_id: enquiry.id,
                                status: newStatus,
                                has_open_enquiries: this.hasOpenEnquiries,
                                assigned_product: data.assigned_product,
                                products: data.products,
                                lead_user_id: data.lead_user_id,
                            });

                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: data.message || `Enquiry marked as ${newStatus}.`
                            });
                        } else {
                            event.target.value = oldStatus;
                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: data.message || 'Failed to update enquiry status.'
                            });
                        }
                    })
                    .catch(error => {
                        this.isUpdating[enquiry.id] = false;
                        event.target.value = oldStatus;
                        const errorMsg = error.response?.data?.message || 'Failed to update enquiry status.';
                        this.$emitter.emit('add-flash', { type: 'error', message: errorMsg });
                    });
                },
            },
        });

        // Backward-compatible window shim
        window.updateAuuraEnquiryStatus = function(leadId, enquiryId, selectEl) {
            const component = window.app?._instance?.proxy;
            // Let the Vue component handle it natively
        };
    </script>
@endPushOnce
