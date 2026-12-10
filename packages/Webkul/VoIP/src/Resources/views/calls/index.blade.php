<x-admin::layouts>
    <x-slot:title>
        @lang('voip::app.calls.title')
    </x-slot>

    <div class="flex flex-col gap-4">
        <!-- Page Header -->
        <div class="flex items-center justify-between rounded-xl border border-gray-200 bg-white px-5 py-4 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-teal-500 text-2xl text-white shadow-sm">
                    <svg class="h-6 w-6 fill-current" viewBox="0 0 24 24">
                        <path d="M6.62 10.79a15.053 15.053 0 006.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/>
                    </svg>
                </div>

                <div>
                    <h1 class="text-lg font-bold text-gray-900 dark:text-white">
                        @lang('voip::app.calls.title')
                    </h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        In-browser telephony records, lead connections, and duration logs
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('admin.voip.settings.index') }}"
                    class="secondary-button text-xs"
                >
                    VoIP Settings
                </a>
            </div>
        </div>

        <!-- Call Logs Table -->
        <div class="rounded-xl border border-gray-200 bg-white overflow-hidden shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                    <thead class="bg-gray-50 dark:bg-gray-800 text-[11px] font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="px-4 py-3">@lang('voip::app.calls.direction')</th>
                            <th class="px-4 py-3">Phone / Contact</th>
                            <th class="px-4 py-3">@lang('voip::app.calls.lead')</th>
                            <th class="px-4 py-3">@lang('voip::app.calls.agent')</th>
                            <th class="px-4 py-3">@lang('voip::app.calls.status')</th>
                            <th class="px-4 py-3">@lang('voip::app.calls.duration')</th>
                            <th class="px-4 py-3">Recording</th>
                            <th class="px-4 py-3">@lang('voip::app.calls.notes')</th>
                            <th class="px-4 py-3">@lang('voip::app.calls.date')</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                        @forelse ($calls as $call)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $call->direction === 'inbound' ? 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-300' : 'bg-teal-100 text-teal-800 dark:bg-teal-950 dark:text-teal-300' }}">
                                        {{ $call->direction === 'inbound' ? '↙ Inbound' : '↗ Outbound' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-mono font-medium text-gray-900 dark:text-white">
                                    {{ $call->to_number ?: $call->from_number }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($call->lead)
                                        <a href="{{ route('admin.leads.view', $call->lead->id) }}" class="text-teal-600 dark:text-teal-400 hover:underline font-semibold">
                                            {{ $call->lead->title }}
                                        </a>
                                    @else
                                        <span class="text-gray-400">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-medium">
                                    {{ $call->user?->name ?? 'Agent' }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold {{ in_array($call->status, ['completed', 'answered']) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300' }}">
                                        {{ ucfirst($call->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-mono">
                                    {{ $call->formatted_duration }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($call->recording_url)
                                        <div class="flex items-center gap-2">
                                            <audio controls class="h-7 w-44 rounded shadow-sm">
                                                <source src="{{ $call->recording_url }}" type="audio/wav">
                                                <source src="{{ $call->recording_url }}" type="audio/mpeg">
                                                <source src="{{ $call->recording_url }}" type="audio/webm">
                                            </audio>
                                            <a 
                                                href="{{ $call->recording_url }}" 
                                                download 
                                                target="_blank"
                                                class="p-1 rounded bg-gray-100 hover:bg-teal-50 text-gray-600 hover:text-teal-600 dark:bg-gray-800 dark:text-gray-400 transition" 
                                                title="Download Recording"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                                </svg>
                                            </a>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-gray-400 italic">No audio</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 max-w-[200px] truncate text-gray-500 dark:text-gray-400" title="{{ $call->notes }}">
                                    {{ $call->notes ?: '&mdash;' }}
                                </td>
                                <td class="px-4 py-3 text-gray-500 font-mono text-[11px]">
                                    {{ $call->created_at?->format('Y-m-d H:i') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-gray-400">
                                    @lang('voip::app.calls.no_records')
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($calls->hasPages())
                <div class="p-4 border-t dark:border-gray-800">
                    {{ $calls->links() }}
                </div>
            @endif
        </div>
    </div>
</x-admin::layouts>
