<x-admin::layouts>
    <x-slot:title>
        @lang('voip::app.settings.title')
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
                        @lang('voip::app.settings.title')
                    </h1>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        @lang('voip::app.settings.description')
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('admin.voip.calls.index') }}"
                    class="secondary-button text-xs"
                >
                    View Call Logs
                </a>
            </div>
        </div>

        <!-- Settings Form -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Agent Credentials Card -->
            <div class="md:col-span-2 rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white border-b pb-3 mb-4 dark:border-gray-800">
                    Agent SIP Extension Credentials
                </h3>

                <form id="voip-settings-form" onsubmit="saveVoipSettings(event)" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            @lang('voip::app.settings.extension')
                        </label>
                        <input
                            type="text"
                            name="voip_extension"
                            value="{{ $user->voip_extension ?? '1001' }}"
                            placeholder="e.g. 1001"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                        <p class="text-[11px] text-gray-500 mt-1">@lang('voip::app.settings.extension_help')</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                            @lang('voip::app.settings.password')
                        </label>
                        <input
                            type="password"
                            name="voip_password"
                            value="{{ $user->voip_password ?? 'SecretPass1001!' }}"
                            placeholder="SIP Secret"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-teal-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                    </div>

                    <div class="flex items-center gap-2 pt-2">
                        <input
                            type="checkbox"
                            id="voip_enabled"
                            name="voip_enabled"
                            value="1"
                            {{ ($user->voip_enabled ?? true) ? 'checked' : '' }}
                            class="h-4 w-4 rounded border-gray-300 text-teal-600 focus:ring-teal-500"
                        />
                        <label for="voip_enabled" class="text-xs font-medium text-gray-700 dark:text-gray-300">
                            @lang('voip::app.settings.enabled')
                        </label>
                    </div>

                    <div class="pt-4">
                        <button
                            type="submit"
                            class="primary-button !bg-teal-600 hover:!bg-teal-700 text-xs px-5 py-2.5 font-bold"
                        >
                            @lang('voip::app.settings.save')
                        </button>
                    </div>
                </form>
            </div>

            <!-- Server Connection Status Card -->
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white border-b pb-3 mb-4 dark:border-gray-800">
                    PBX Server Status
                </h3>

                <div class="space-y-3 text-xs">
                    <div class="flex justify-between items-center py-1 border-b dark:border-gray-800">
                        <span class="text-gray-500">WSS Server:</span>
                        <span class="font-mono text-gray-800 dark:text-gray-200 truncate max-w-[150px]">{{ config('voip.wss_server') }}</span>
                    </div>

                    <div class="flex justify-between items-center py-1 border-b dark:border-gray-800">
                        <span class="text-gray-500">SIP Realm / Domain:</span>
                        <span class="font-mono text-gray-800 dark:text-gray-200">{{ config('voip.sip_domain') }}</span>
                    </div>

                    <div class="flex justify-between items-center py-1 border-b dark:border-gray-800">
                        <span class="text-gray-500">WebRTC Mode:</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                            {{ config('voip.simulator_mode') ? 'Simulator Ready' : 'Live WSS' }}
                        </span>
                    </div>

                    <div class="mt-4 p-3 rounded-lg bg-teal-50 dark:bg-teal-950/40 border border-teal-200 dark:border-teal-800/50 text-[11px] text-teal-800 dark:text-teal-300">
                        💡 <strong>DevOps Note:</strong> Once the Asterisk PBX WebRTC WSS server is live, updating <code>VOIP_WSS_SERVER</code> in <code>.env</code> immediately connects the softphone.
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        function saveVoipSettings(e) {
            e.preventDefault();
            const form = document.getElementById('voip-settings-form');
            const formData = new FormData(form);

            axios.post("{{ route('admin.voip.settings.credentials') }}", formData)
                .then(response => {
                    alert(response.data.message || 'Saved successfully');
                    window.location.reload();
                })
                .catch(err => {
                    alert('Failed to save settings: ' + (err.response?.data?.message || err.message));
                });
        }
    </script>
    @endpush
</x-admin::layouts>
