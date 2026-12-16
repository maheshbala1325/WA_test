<x-admin::layouts>
    <x-slot:title>
        WhatsApp Settings
    </x-slot>

    <div class="flex flex-col gap-4">
        <!-- Header Bar -->
        <div class="scroll-reactive-sticky sticky top-[60px] z-[1000] flex flex-wrap items-center justify-between gap-3 rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm shadow-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div>
                <div class="text-xl font-bold text-gray-900 dark:text-white">
                    WhatsApp Cloud API Settings
                </div>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    {{ $isTenantContext ? "Workspace: {$tenant->name}" : 'Central Workspace (.env configuration)' }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('admin.whatsapp.index') }}"
                    class="secondary-button"
                >
                    Back to WhatsApp Chat
                </a>

                <button
                    type="button"
                    id="tenant-test-wa-btn"
                    class="secondary-button"
                    onclick="testTenantWhatsAppConnection()"
                >
                    Test Connection
                </button>
            </div>
        </div>

        @if (! $isTenantContext)
            <div class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900 dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-200">
                You are on the central workspace, where Meta WhatsApp credentials are loaded from <code class="font-mono font-semibold">.env</code>. You can test the active connection below.
            </div>
        @endif

        <div id="tenant-test-wa-result" class="hidden rounded-lg border px-4 py-3 text-sm"></div>

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300">
                <ul class="list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Webhook Callback Card -->
        <div class="rounded-lg border border-gray-300 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <h2 class="text-base font-bold text-gray-900 dark:text-white">Meta Webhook Configuration</h2>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                Enter this Callback URL and Verify Token in your Meta for Developers App &rarr; WhatsApp &rarr; Configuration.
            </p>

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Webhook Callback URL</label>
                    <div class="flex items-center gap-2">
                        <input
                            type="text"
                            readonly
                            value="{{ $webhookUrl }}"
                            class="w-full rounded border border-gray-300 bg-gray-50 px-3 py-2 font-mono text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200"
                        />
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">Active Verify Token</label>
                    <input
                        type="text"
                        readonly
                        value="{{ $verifyToken ?: '-' }}"
                        class="w-full rounded border border-gray-300 bg-gray-50 px-3 py-2 font-mono text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200"
                    />
                </div>
            </div>
        </div>

        <!-- Credentials Form -->
        <form
            method="POST"
            action="{{ route('admin.whatsapp.settings.update') }}"
            class="rounded-lg border border-gray-300 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900"
        >
            @csrf
            @method('PUT')

            <h2 class="mb-4 text-base font-bold text-gray-900 dark:text-white">Meta Cloud API Credentials</h2>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300" for="whatsapp_phone_number_id">
                        Phone Number ID
                    </label>
                    <input
                        id="whatsapp_phone_number_id"
                        name="whatsapp_phone_number_id"
                        type="text"
                        value="{{ old('whatsapp_phone_number_id', $phoneNumberId) }}"
                        {{ $isTenantContext ? '' : 'disabled' }}
                        placeholder="1224209670779871"
                        class="w-full rounded border border-gray-300 px-3 py-2 font-mono text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300" for="whatsapp_business_account_id">
                        WhatsApp Business Account ID (WABA)
                    </label>
                    <input
                        id="whatsapp_business_account_id"
                        name="whatsapp_business_account_id"
                        type="text"
                        value="{{ old('whatsapp_business_account_id', $businessAccountId) }}"
                        {{ $isTenantContext ? '' : 'disabled' }}
                        placeholder="2462784804230601"
                        class="w-full rounded border border-gray-300 px-3 py-2 font-mono text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300" for="whatsapp_access_token">
                        Permanent Access Token {{ $hasAccessToken ? '(leave blank to keep existing)' : '' }}
                    </label>
                    <input
                        id="whatsapp_access_token"
                        name="whatsapp_access_token"
                        type="password"
                        value=""
                        {{ $isTenantContext ? '' : 'disabled' }}
                        placeholder="{{ $hasAccessToken ? '•••••••• (saved encrypted)' : 'EAAT...' }}"
                        class="w-full rounded border border-gray-300 px-3 py-2 font-mono text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300" for="whatsapp_app_secret">
                        Meta App Secret {{ $hasAppSecret ? '(leave blank to keep existing)' : '' }}
                    </label>
                    <input
                        id="whatsapp_app_secret"
                        name="whatsapp_app_secret"
                        type="password"
                        value=""
                        {{ $isTenantContext ? '' : 'disabled' }}
                        placeholder="{{ $hasAppSecret ? '•••••••• (saved encrypted)' : 'App secret for webhook signatures' }}"
                        class="w-full rounded border border-gray-300 px-3 py-2 font-mono text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300" for="whatsapp_verify_token">
                        Webhook Verify Token *
                    </label>
                    <input
                        id="whatsapp_verify_token"
                        name="whatsapp_verify_token"
                        type="text"
                        value="{{ old('whatsapp_verify_token', $verifyToken) }}"
                        {{ $isTenantContext ? 'required' : 'disabled' }}
                        class="w-full rounded border border-gray-300 px-3 py-2 font-mono text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200"
                    />
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300" for="whatsapp_api_version">
                        Meta Graph API Version *
                    </label>
                    <input
                        id="whatsapp_api_version"
                        name="whatsapp_api_version"
                        type="text"
                        value="{{ old('whatsapp_api_version', $apiVersion) }}"
                        {{ $isTenantContext ? 'required' : 'disabled' }}
                        class="w-full rounded border border-gray-300 px-3 py-2 font-mono text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-950 dark:text-gray-200"
                    />
                </div>
            </div>

            @if ($isTenantContext)
                <div class="mt-6 flex justify-end border-t border-gray-200 pt-4 dark:border-gray-800">
                    <button type="submit" class="primary-button">
                        Save WhatsApp Settings
                    </button>
                </div>
            @endif
        </form>
    </div>

    @pushOnce('scripts')
        <script>
            async function testTenantWhatsAppConnection() {
                const btn = document.getElementById('tenant-test-wa-btn');
                const resultEl = document.getElementById('tenant-test-wa-result');
                const origText = btn.textContent;

                btn.disabled = true;
                btn.textContent = 'Testing...';
                resultEl.classList.add('hidden');

                try {
                    const resp = await fetch("{{ route('admin.whatsapp.settings.test') }}", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({
                            whatsapp_phone_number_id: document.getElementById('whatsapp_phone_number_id')?.value || '',
                            whatsapp_business_account_id: document.getElementById('whatsapp_business_account_id')?.value || '',
                            whatsapp_access_token: document.getElementById('whatsapp_access_token')?.value || '',
                            whatsapp_api_version: document.getElementById('whatsapp_api_version')?.value || '',
                        }),
                    });

                    const data = await resp.json();
                    resultEl.classList.remove('hidden', 'border-emerald-200', 'bg-emerald-50', 'text-emerald-800', 'border-red-200', 'bg-red-50', 'text-red-800');

                    if (data.ok) {
                        resultEl.classList.add('border-emerald-200', 'bg-emerald-50', 'text-emerald-800');
                    } else {
                        resultEl.classList.add('border-red-200', 'bg-red-50', 'text-red-800');
                    }

                    resultEl.textContent = data.message || (data.ok ? 'Connected!' : 'Connection failed.');
                } catch (e) {
                    resultEl.classList.remove('hidden');
                    resultEl.classList.add('border-red-200', 'bg-red-50', 'text-red-800');
                    resultEl.textContent = 'Request failed while testing WhatsApp connection.';
                } finally {
                    btn.disabled = false;
                    btn.textContent = origText;
                }
            }
        </script>
    @endPushOnce
</x-admin::layouts>
