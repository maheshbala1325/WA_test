<x-admin::layouts>
    <x-slot:title>
        {{ strip_tags($schemeDetails['name'] ?? $product->name) }} - Scheme Details
    </x-slot>

    @php
        $scheme = $schemeDetails ?? [];
        $partner = $scheme['partner'] ?? [];
        $org = $partner['organization'] ?? [];
        $charges = $scheme['scheme_charges'] ?? [];
        $serviceConfig = $scheme['service_charge_config'] ?? [];

        // Filter out dummy/test mock charges (Document Charge, Cancellation Charge, Other Charge, Bonus)
        // keeping only legitimate charges like Enrolment Fee
        $ignoredCharges = ['document charge', 'cancellation charge', 'other charge', 'bonus'];
        $filteredCharges = collect($charges)->filter(function($charge) use ($ignoredCharges) {
            $name = strtolower(trim($charge['charge_type']['name'] ?? ''));
            return !in_array($name, $ignoredCharges);
        })->values();

        $assignedCount = $scheme['assigned']['aggregate']['count'] ?? ($assignedLeads ? $assignedLeads->whereNotNull('auura_assignment_id')->count() : 0);
        $totalMembers = (int) ($scheme['total_members'] ?? 0);
        $totalChitValue = (float) ($scheme['total_chit_value'] ?? $product->chit_value ?? 0);
        $durationMonths = (int) ($scheme['duration_months'] ?? 0);
        $monthlyInstallment = ($durationMonths > 0) ? ($totalChitValue / $durationMonths) : 0;
        $vacancies = max(0, $totalMembers - $assignedCount);

        $formatDate = function($date) {
            return !empty($date) ? \Carbon\Carbon::parse($date)->format('d M Y') : '-';
        };

        $formatPrice = function($val) {
            return !is_null($val) && $val !== '' ? '₹' . number_format((float)$val, 0) : '-';
        };
    @endphp

    <div class="flex flex-col gap-4">
        <!-- Header Navigation Bar -->
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-gray-200 bg-white p-4 shadow-xs dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('admin.products.index') }}"
                    class="inline-flex items-center gap-1.5 rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                >
                    <i class="icon-arrow-left text-sm"></i>
                    Back to Schemes
                </a>

                <div class="h-5 w-px bg-gray-200 dark:bg-gray-700"></div>

                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-bold text-gray-900 dark:text-white capitalize">
                        {{ $scheme['name'] ?? $product->name }}
                    </h1>

                    @if(!empty($scheme['status']) || !empty($product->auura_scheme_id))
                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            {{ strtoupper($scheme['status'] ?? 'ACTIVE') }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('admin.products.index') }}"
                    class="secondary-button text-xs"
                >
                    View All Schemes
                </a>
            </div>
        </div>

        <!-- Balanced 2x2 Grid Layout Eliminating Whitespace -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <!-- Top Left: Basic Information & Partner Organization -->
            <div class="flex flex-col justify-between rounded-lg border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                        <div>
                            <h2 class="text-base font-bold text-gray-900 dark:text-white">Basic Information</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Core scheme identity and classification</p>
                        </div>

                        <span class="inline-flex items-center gap-1.5 rounded-md border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            <i class="icon-setting text-xs"></i>
                            Scheme Identity
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <!-- Scheme Name -->
                        <div>
                            <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Scheme Name</span>
                            <span class="font-semibold text-gray-900 dark:text-white capitalize">
                                {{ $scheme['name'] ?? $product->name }}
                            </span>
                        </div>

                        <!-- Group Number -->
                        <div>
                            <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Group Number</span>
                            <span class="font-semibold text-gray-900 dark:text-white font-mono">
                                {{ $scheme['group_number'] ?? ($product->ticket_number ?? '-') }}
                            </span>
                        </div>

                        <!-- Chit Type -->
                        <div>
                            <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Chit Type</span>
                            @if(!empty($scheme['chit_type']) || !empty($product->chit_type))
                                <span class="inline-flex items-center rounded bg-blue-50 px-2 py-0.5 text-xs font-bold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                    {{ ucfirst(strtolower($scheme['chit_type'] ?? $product->chit_type)) }}
                                </span>
                            @else
                                <span class="text-gray-700 dark:text-gray-300">-</span>
                            @endif
                        </div>

                        <!-- Auction Type -->
                        <div>
                            <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Auction Type</span>
                            @if(!empty($scheme['auction_type']) || !empty($product->auction_method))
                                <span class="inline-flex items-center rounded bg-purple-50 px-2 py-0.5 text-xs font-bold text-purple-700 dark:bg-purple-900/30 dark:text-purple-300">
                                    {{ ucfirst(strtolower($scheme['auction_type'] ?? $product->auction_method)) }}
                                </span>
                            @else
                                <span class="text-gray-700 dark:text-gray-300">-</span>
                            @endif
                        </div>

                        <!-- Partner Organization with Est. Year -->
                        <div class="col-span-2">
                            <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Partner Organization</span>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-gray-900 dark:text-white">
                                    {{ $org['name'] ?? $product->partner_name ?? '-' }}
                                </span>
                                @if(!empty($partner['est_year']))
                                    <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800">
                                        Est. {{ $partner['est_year'] }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="col-span-2">
                            <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-0.5">Description</span>
                            <p class="text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed text-xs">
                                {{ $scheme['description'] ?: ($product->description ?: '-') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top Right: Financial Overview & Scheme Capacity -->
            <div class="flex flex-col justify-between rounded-lg border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                        <div>
                            <h2 class="text-base font-bold text-gray-900 dark:text-white">Financial Overview</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Chit fund value, installments and capacity</p>
                        </div>

                        <span class="inline-flex items-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                            {{ $formatPrice($totalChitValue) }} Chit Fund
                        </span>
                    </div>

                    <!-- 2x2 Metric Cards Grid -->
                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <!-- Total Chit Value -->
                        <div class="rounded-lg bg-emerald-50/60 p-3 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/40">
                            <span class="block text-xs font-semibold text-emerald-800 dark:text-emerald-400 mb-0.5">Total Chit Value</span>
                            <span class="text-lg font-extrabold text-emerald-900 dark:text-emerald-200">
                                {{ $formatPrice($totalChitValue) }}
                            </span>
                        </div>

                        <!-- Monthly Installment -->
                        <div class="rounded-lg bg-blue-50/60 p-3 dark:bg-blue-950/20 border border-blue-100 dark:border-blue-900/40">
                            <span class="block text-xs font-semibold text-blue-800 dark:text-blue-400 mb-0.5">Monthly Installment</span>
                            <span class="text-lg font-extrabold text-blue-900 dark:text-blue-200">
                                {{ $monthlyInstallment > 0 ? $formatPrice($monthlyInstallment) : '-' }} @if($monthlyInstallment > 0)<span class="text-xs font-normal">/ mo</span>@endif
                            </span>
                        </div>

                        <!-- Duration -->
                        <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800">
                            <span class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-0.5">Duration</span>
                            <span class="text-lg font-extrabold text-gray-900 dark:text-white">
                                {{ $durationMonths > 0 ? $durationMonths . ' Months' : '-' }}
                            </span>
                        </div>

                        <!-- Total Members -->
                        <div class="rounded-lg bg-purple-50/50 p-3 dark:bg-purple-950/20 border border-purple-100 dark:border-purple-900/40">
                            <span class="block text-xs font-semibold text-purple-800 dark:text-purple-400 mb-0.5">Total Members</span>
                            <span class="text-lg font-extrabold text-purple-900 dark:text-purple-200">
                                {{ $totalMembers > 0 ? $totalMembers . ' Members' : '-' }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Scheme Capacity & Progress Bar -->
                <div class="rounded-lg border border-gray-100 bg-gray-50 p-3.5 dark:border-gray-800 dark:bg-gray-800/40">
                    <div class="flex items-center justify-between text-xs font-semibold mb-1.5">
                        <span class="text-gray-700 dark:text-gray-300">
                            Capacity & Enrollment: <strong class="text-emerald-700 dark:text-emerald-400">{{ $assignedCount }} / {{ $totalMembers > 0 ? $totalMembers : '-' }} Assigned</strong>
                        </span>
                        <span class="text-xs font-bold text-gray-500 dark:text-gray-400">
                            {{ $vacancies }} Vacanc{{ $vacancies === 1 ? 'y' : 'ies' }} Available
                        </span>
                    </div>

                    @php
                        $percent = $totalMembers > 0 ? min(100, round(($assignedCount / $totalMembers) * 100)) : 0;
                    @endphp
                    <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                        <div
                            class="h-full rounded-full transition-all duration-300 {{ $percent >= 100 ? 'bg-red-500' : ($percent >= 75 ? 'bg-amber-500' : 'bg-emerald-500') }}"
                            style="width: {{ max(5, $percent) }}%"
                        ></div>
                    </div>
                </div>
            </div>

            <!-- Bottom Left: Auction Schedule & Ceilings -->
            <div class="flex flex-col justify-between rounded-lg border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                        <div>
                            <h2 class="text-base font-bold text-gray-900 dark:text-white">Auction Schedule & Ceilings</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Auction cycle dates and bidding thresholds</p>
                        </div>

                        <span class="inline-flex items-center gap-1 rounded bg-purple-50 px-2 py-0.5 text-xs font-semibold text-purple-700 dark:bg-purple-950 dark:text-purple-300">
                            Schedule
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs sm:grid-cols-3">
                        <!-- Start Date -->
                        <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800">
                            <span class="block text-gray-500 dark:text-gray-400 mb-1">Start Date</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">
                                {{ $formatDate($scheme['start_date'] ?? $product->start_date) }}
                            </span>
                        </div>

                        <!-- 1st Auction Date -->
                        <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800">
                            <span class="block text-gray-500 dark:text-gray-400 mb-1">1st Auction Date</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">
                                {{ $formatDate($scheme['first_auction_date'] ?? $scheme['start_date'] ?? $product->start_date) }}
                            </span>
                        </div>

                        <!-- Regular Auction Date -->
                        <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800">
                            <span class="block text-gray-500 dark:text-gray-400 mb-1">Regular Auction Date</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">
                                {{ $formatDate($scheme['regular_auction_date'] ?? null) }}
                            </span>
                        </div>

                        <!-- Max Ceiling (%) -->
                        <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800">
                            <span class="block text-gray-500 dark:text-gray-400 mb-1">Max Ceiling (%)</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">
                                {{ !empty($partner['chit_max']) ? $partner['chit_max'].'%' : ($product->max_ceiling_value ? (float)$product->max_ceiling_value.'%' : '-') }}
                            </span>
                        </div>

                        <!-- Min Ceiling (%) -->
                        <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800">
                            <span class="block text-gray-500 dark:text-gray-400 mb-1">Min Ceiling (%)</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">
                                {{ !empty($partner['chit_min']) ? $partner['chit_min'].'%' : ($product->min_ceiling_value ? (float)$product->min_ceiling_value.'%' : '-') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Right: Commission, Revenue & Charges -->
            <div class="flex flex-col justify-between rounded-lg border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-gray-900">
                <div>
                    <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                        <div>
                            <h2 class="text-base font-bold text-gray-900 dark:text-white">Revenue & Charges</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Settlement timeline and scheme fees</p>
                        </div>

                        <span class="inline-flex items-center gap-1 rounded bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700 dark:bg-blue-950 dark:text-blue-300">
                            Revenue Terms
                        </span>
                    </div>

                    <!-- Revenue Configuration Metrics -->
                    <div class="grid grid-cols-1 gap-3 text-xs sm:grid-cols-3 mb-4">
                        <!-- Commission Settlement -->
                        <div class="rounded-lg bg-gray-50 p-3 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800">
                            <span class="block text-gray-500 dark:text-gray-400 mb-1">Settlement</span>
                            <span class="text-sm font-bold text-gray-900 dark:text-white">
                                {{ !empty($scheme['commission_days'] ?? $partner['commission_days']) ? ($scheme['commission_days'] ?? $partner['commission_days']) . ' Days' : '-' }}
                            </span>
                        </div>

                        <!-- Service Percentage -->
                        <div class="rounded-lg bg-indigo-50/50 p-3 dark:bg-indigo-950/20 border border-indigo-100 dark:border-indigo-900/40">
                            <span class="block text-indigo-700 dark:text-indigo-400 mb-1">Service Fee</span>
                            <span class="text-sm font-bold text-indigo-900 dark:text-indigo-200">
                                {{ !empty($serviceConfig['service_percentage']) ? $serviceConfig['service_percentage'] . '%' : '-' }}
                            </span>
                        </div>

                        <!-- Auura Revenue Share -->
                        <div class="rounded-lg bg-emerald-50/50 p-3 dark:bg-emerald-950/20 border border-emerald-100 dark:border-emerald-900/40">
                            <span class="block text-emerald-700 dark:text-emerald-400 mb-1">Auura Share</span>
                            <span class="text-sm font-bold text-emerald-800 dark:text-emerald-300">
                                {{ !empty($serviceConfig['auura_percentage']) ? $serviceConfig['auura_percentage'] . '%' : '-' }}
                            </span>
                        </div>
                    </div>

                    <!-- Applicable Charges List / Table -->
                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Applicable Scheme Charges</span>
                            <span class="rounded bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-700 dark:bg-amber-950 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                {{ count($filteredCharges) }} {{ count($filteredCharges) === 1 ? 'Charge' : 'Charges' }}
                            </span>
                        </div>

                        @if($filteredCharges->isNotEmpty())
                            <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-800">
                                <table class="w-full text-left text-xs">
                                    <thead class="bg-gray-50 text-gray-600 dark:bg-gray-800 dark:text-gray-300 border-b border-gray-200 dark:border-gray-800">
                                        <tr>
                                            <th class="py-2 px-3 font-semibold">Charge Type</th>
                                            <th class="py-2 px-3 text-right font-semibold">Amount / Percentage</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-800 dark:text-gray-200">
                                        @foreach($filteredCharges as $charge)
                                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50">
                                                <td class="py-2 px-3 font-medium">
                                                    {{ $charge['charge_type']['name'] ?? 'Charge' }}
                                                </td>
                                                <td class="py-2 px-3 text-right font-bold text-gray-900 dark:text-white font-mono">
                                                    @if(!empty($charge['amount']))
                                                        ₹{{ number_format((float) $charge['amount'], 2) }}
                                                    @elseif(!empty($charge['percentage']))
                                                        {{ $charge['percentage'] }}%
                                                    @else
                                                        -
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="py-3 text-center text-xs text-gray-400 italic rounded-lg border border-dashed border-gray-200 dark:border-gray-800">
                                No additional charges configured.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Associated Customer Leads Section -->
        <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-xs dark:border-gray-800 dark:bg-gray-900">
            <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Associated Customer Enquiries & Leads</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Customers who selected or enrolled in this scheme</p>
                </div>

                <span class="inline-flex items-center gap-1 rounded bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                    {{ count($assignedLeads) }} {{ count($assignedLeads) === 1 ? 'Customer Lead' : 'Customer Leads' }}
                </span>
            </div>

            @if($assignedLeads->isNotEmpty())
                <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-800">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-gray-50 text-gray-600 dark:bg-gray-800 dark:text-gray-300 border-b border-gray-200 dark:border-gray-800">
                            <tr>
                                <th class="py-2.5 px-3 font-semibold">Lead / Title</th>
                                <th class="py-2.5 px-3 font-semibold">Customer</th>
                                <th class="py-2.5 px-3 font-semibold">Stage</th>
                                <th class="py-2.5 px-3 font-semibold">Assignment ID</th>
                                <th class="py-2.5 px-3 text-right font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-gray-800 dark:text-gray-200">
                            @foreach($assignedLeads as $lead)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50">
                                    <td class="py-2.5 px-3 font-medium">
                                        <a href="{{ route('admin.leads.view', $lead->lead_id) }}" class="text-brandColor hover:underline">
                                            #{{ $lead->lead_id }} - {{ $lead->lead_title }}
                                        </a>
                                    </td>
                                    <td class="py-2.5 px-3 font-semibold text-gray-900 dark:text-white">
                                        {{ $lead->person_name ?: '—' }}
                                    </td>
                                    <td class="py-2.5 px-3">
                                        <span class="inline-flex items-center rounded px-2 py-0.5 text-[11px] font-semibold bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                                            {{ $lead->stage_name ?: 'New' }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-gray-500 text-[11px]">
                                        {{ $lead->auura_assignment_id ?: 'Pending Won' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right">
                                        <a href="{{ route('admin.leads.view', $lead->lead_id) }}" class="text-xs font-semibold text-brandColor hover:underline">
                                            View Lead
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="py-6 text-center text-xs text-gray-400 italic rounded-lg border border-dashed border-gray-200 dark:border-gray-800">
                    No customer enquiries or leads are currently associated with this scheme.
                </div>
            @endif
        </div>
    </div>
</x-admin::layouts>