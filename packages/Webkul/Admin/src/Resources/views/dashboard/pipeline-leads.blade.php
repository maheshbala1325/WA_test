<x-admin::layouts>
    <x-slot:title>
        {{ $pageTitle }}
    </x-slot>

    <div class="flex flex-col gap-5 pb-16">
        <!-- Top Breadcrumbs & Back Navigation -->
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div class="flex items-center gap-3">
                <a
                    href="{{ route('admin.dashboard.index') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition-all shadow-2xs"
                >
                    <span>←</span>
                    <span>Back to Dashboard</span>
                </a>

                <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-400">/</span>
                    <span class="text-xs font-semibold text-gray-500">{{ $pipeline->name }}</span>
                    <span class="text-xs text-gray-400">/</span>
                    <span class="text-xs font-bold text-gray-900 dark:text-white">{{ $stageName }}</span>
                </div>
            </div>

            <!-- Total matching count badge -->
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 text-xs font-bold">
                <span>Total: {{ number_format($leads->total()) }} Leads</span>
            </div>
        </div>

        <!-- Filter Context Summary Banner -->
        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3 flex-wrap">
                <div class="flex items-center gap-2">
                    <span class="text-lg">📊</span>
                    <div>
                        <h1 class="text-base font-bold text-gray-900 dark:text-white tracking-tight">
                            {{ $pipeline->name }} &bull; {{ $stageName }}
                        </h1>
                        <p class="text-xs text-gray-400 mt-0.5">
                            Period: <strong>{{ \Carbon\Carbon::parse($startDate)->format('d M Y') }}</strong> to <strong>{{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}</strong>
                            @if ($selectedUserId)
                                &bull; Agent ID: <strong>#{{ $selectedUserId }}</strong>
                            @else
                                &bull; Filter: <strong>All Agents</strong>
                            @endif
                        </p>
                    </div>
                </div>

                @if ($isPending)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-extrabold bg-amber-50 text-amber-800 border border-amber-300 dark:bg-amber-950/50 dark:text-amber-200 dark:border-amber-700">
                        <span>⏱️</span>
                        <span>Previous Days' Carried-Over Backlog</span>
                    </span>
                @endif
            </div>

            <!-- Search input form -->
            <form method="GET" action="{{ route('admin.dashboard.pipeline_leads') }}" class="flex items-center gap-2">
                <input type="hidden" name="pipeline_id" value="{{ $pipeline->id }}">
                <input type="hidden" name="stage_id" value="{{ request('stage_id') }}">
                <input type="hidden" name="is_pending" value="{{ request('is_pending') }}">
                <input type="hidden" name="user_id" value="{{ request('user_id') }}">
                <input type="hidden" name="date_range" value="{{ request('date_range', $dateRange) }}">
                <input type="hidden" name="start_date" value="{{ $startDate }}">
                <input type="hidden" name="end_date" value="{{ $endDate }}">

                <div class="relative">
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search contact, title..."
                        class="pl-8 pr-3 py-1.5 rounded-lg border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs text-gray-800 dark:text-gray-100 placeholder-gray-400 focus:outline-blue-500 shadow-2xs"
                    >
                    <span class="absolute left-2.5 top-2 text-gray-400 text-xs">🔍</span>
                </div>

                <button
                    type="submit"
                    class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-2xs transition-all cursor-pointer"
                >
                    Search
                </button>

                @if (request('search'))
                    <a
                        href="{{ route('admin.dashboard.pipeline_leads', request()->except('search')) }}"
                        class="px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 text-gray-500 hover:text-gray-900 text-xs font-semibold"
                        title="Clear search"
                    >
                        ✕
                    </a>
                @endif
            </form>
        </div>

        <!-- Leads Table -->
        <div class="rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-900 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-gray-50/70 dark:bg-gray-800/50 text-[11px] font-bold text-gray-600 dark:text-gray-300 uppercase tracking-wider border-b border-gray-200 dark:border-gray-800">
                            <th scope="col" class="py-3 px-4 min-w-[200px]">Lead / Contact</th>
                            <th scope="col" class="py-3 px-4 min-w-[140px]">Phone & Email</th>
                            <th scope="col" class="py-3 px-4 min-w-[130px]">Source / Channel</th>
                            <th scope="col" class="py-3 px-4 min-w-[150px]">Current Stage</th>
                            <th scope="col" class="py-3 px-4 min-w-[130px]">Assigned Agent</th>
                            <th scope="col" class="py-3 px-4 min-w-[120px]">Created Date</th>
                            <th scope="col" class="py-3 px-4 min-w-[100px] text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($leads as $lead)
                            @php
                                $person = $lead->person;
                                $emails = is_array($person?->emails) ? $person->emails : (json_decode($person?->emails ?? '[]', true) ?: []);
                                $contactEmail = !empty($emails) ? (is_array($emails[0]) ? ($emails[0]['value'] ?? '') : $emails[0]) : '';
                                
                                $contactNumbers = is_array($person?->contact_numbers) ? $person->contact_numbers : (json_decode($person?->contact_numbers ?? '[]', true) ?: []);
                                $rawContactPhone = !empty($contactNumbers) ? (is_array($contactNumbers[0]) ? ($contactNumbers[0]['value'] ?? '') : $contactNumbers[0]) : '';
                                $cleanCP = ltrim(preg_replace('/\D/', '', (string) $rawContactPhone), '0');
                                $p10 = null;
                                if (preg_match('/^(?:91)*([6-9]\d{9})$/', $cleanCP, $m)) {
                                    $p10 = $m[1];
                                } elseif (strlen($cleanCP) === 10) {
                                    $p10 = $cleanCP;
                                }
                                $contactPhone = $p10 ? ('+91 ' . substr($p10, 0, 5) . ' ' . substr($p10, 5)) : ($rawContactPhone ? (str_starts_with($rawContactPhone, '+') ? $rawContactPhone : '+91 ' . $rawContactPhone) : '');
                                $telPhone = $p10 ? ('+91' . $p10) : ($cleanCP ? '+' . $cleanCP : $rawContactPhone);
                            @endphp
                            <tr class="hover:bg-blue-50/30 dark:hover:bg-blue-950/20 transition-colors">
                                <!-- Col 1: Lead / Contact -->
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2.5">
                                        <div class="h-8 w-8 rounded-full bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 font-bold flex items-center justify-center shrink-0 text-xs">
                                            {{ strtoupper(substr($person?->name ?: ($lead->title ?: 'L'), 0, 2)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <a
                                                href="{{ route('admin.leads.view', $lead->id) }}"
                                                class="font-bold text-gray-900 dark:text-white hover:text-blue-600 transition-colors truncate block"
                                            >
                                                {{ $person?->name ?: $lead->title }}
                                            </a>
                                            <span class="text-[10px] font-mono text-gray-400">
                                                LD-#{{ $lead->id }} &bull; {{ $lead->title }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <!-- Col 2: Phone & Email -->
                                <td class="py-3 px-4">
                                    <div class="flex flex-col gap-0.5">
                                        @if ($contactPhone)
                                            <a href="tel:{{ $telPhone }}" class="font-mono text-gray-700 dark:text-gray-300 hover:text-blue-600 flex items-center gap-1">
                                                <span>📞</span> {{ $contactPhone }}
                                            </a>
                                        @else
                                            <span class="text-gray-400">No phone</span>
                                        @endif

                                        @if ($contactEmail)
                                            <span class="text-[10px] text-gray-400 truncate max-w-[140px]" title="{{ $contactEmail }}">
                                                ✉️ {{ $contactEmail }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <!-- Col 3: Source -->
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                                        <span>📄</span>
                                        <span>{{ $lead->source?->name ?: 'Direct' }}</span>
                                    </span>
                                </td>

                                <!-- Col 4: Stage -->
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @php
                                        $stageCode = $lead->stage?->code;
                                        $isWon = $stageCode === 'won';
                                        $isLost = $stageCode === 'lost';
                                    @endphp
                                    @if ($isWon)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-50 text-blue-700 border border-blue-200">
                                            ✓ Customers won by partners
                                        </span>
                                    @elseif ($isLost)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">
                                            ✕ Customers deferred
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            ● {{ $lead->stage?->name ?: 'Active' }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Col 5: Agent -->
                                <td class="py-3 px-4 whitespace-nowrap">
                                    @if ($lead->user)
                                        <span class="font-medium text-gray-800 dark:text-gray-200 flex items-center gap-1">
                                            <span>👤</span>
                                            <span>{{ $lead->user->name }}</span>
                                        </span>
                                    @else
                                        <span class="text-amber-600 dark:text-amber-400 font-bold">Unassigned</span>
                                    @endif
                                </td>

                                <!-- Col 6: Created Date -->
                                <td class="py-3 px-4 whitespace-nowrap text-gray-500 font-mono text-[11px]">
                                    {{ $lead->created_at->format('d M Y') }}
                                </td>

                                <!-- Col 7: Action -->
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    <a
                                        href="{{ route('admin.leads.view', $lead->id) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 transition-all"
                                    >
                                        <span>View</span>
                                        <span>➔</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-16 text-center text-gray-400">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <span class="text-3xl">📋</span>
                                        <span class="font-semibold text-sm">No leads found matching this filter</span>
                                        <span class="text-xs text-gray-400">Try changing your search term or adjusting the date range.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Links -->
            @if ($leads->hasPages())
                <div class="p-4 border-t border-gray-200 dark:border-gray-800 flex justify-between items-center">
                    {{ $leads->links() }}
                </div>
            @endif
        </div>
    </div>
</x-admin::layouts>
