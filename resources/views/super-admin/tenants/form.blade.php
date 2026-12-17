@extends('super-admin.layout')

@section('title', $tenant ? "Edit Tenant: {$tenant->name}" : 'Onboard New Tenant')

@section('content')
    @php
        $isEdit = (bool) $tenant;
        $selectedModules = session()->hasOldInput()
            ? (array) old('enabled_modules', [])
            : ($tenant?->enabled_modules ?? array_keys($availableModules));
        $primaryDomain = $tenant?->primaryDomain()?->domain;
    @endphp

    <div class="card" style="overflow: visible;">
        <div class="card-header">
            <div>
                <h1 style="margin:0; font-size:19px;">
                    {{ $isEdit ? "Edit Tenant: {$tenant->name}" : 'Onboard New Tenant' }}
                </h1>
            </div>

            <a href="{{ route('super_admin.dashboard') }}" class="btn btn-secondary">Back to Tenants</a>
        </div>

        <div class="card-body">
            <form
                method="POST"
                action="{{ $isEdit ? route('super_admin.tenants.update', $tenant) : route('super_admin.tenants.store') }}"
            >
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="section-title" style="margin-top:0;">1. Workspace Identity & Defaults</div>
                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label" for="name">Company / Tenant Name *</label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name', $tenant?->name) }}"
                            required
                            placeholder="Acme Finance"
                            class="form-control"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="slug">Subdomain Slug *</label>
                        <input
                            id="slug"
                            type="text"
                            name="slug"
                            value="{{ old('slug', $tenant?->slug) }}"
                            {{ $isEdit ? 'readonly' : 'required' }}
                            placeholder="acme"
                            class="form-control mono"
                            oninput="if (!document.getElementById('domain').dataset.touched) { document.getElementById('domain').value = this.value ? (this.value.toLowerCase().replace(/[^a-z0-9-]/g, '') + '.localhost') : ''; }"
                        >
                        <div class="help-text">Lowercase letters, numbers, hyphens only.</div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="domain">Workspace Host / Domain *</label>
                        <input
                            id="domain"
                            type="text"
                            name="domain"
                            value="{{ old('domain', $primaryDomain) }}"
                            required
                            placeholder="acme.localhost"
                            class="form-control mono"
                            oninput="this.dataset.touched = '1';"
                        >
                        <div class="help-text">Local: <span class="mono">acme.localhost</span> • Prod: <span class="mono">acme.yourcrm.com</span></div>
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label" for="status">Status *</label>
                        <select id="status" name="status" class="form-control">
                            @foreach (['active' => 'Active', 'trial' => 'Trial', 'suspended' => 'Suspended'] as $val => $label)
                                <option value="{{ $val }}" @selected(old('status', $tenant?->status ?? 'active') === $val)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group" style="position:relative;" id="timezone-dropdown-wrapper">
                        <label class="form-label" for="timezone-toggle">Timezone *</label>
                        @php
                            $selectedTimezone = old('timezone', $tenant?->timezone ?? 'Asia/Kolkata');
                            $tzList = $timezones ?? timezone_identifiers_list();
                            if ($selectedTimezone && ! in_array($selectedTimezone, $tzList, true)) {
                                array_unshift($tzList, $selectedTimezone);
                            }
                        @endphp
                        <input type="hidden" id="timezone" name="timezone" value="{{ $selectedTimezone }}" required>

                        <button
                            type="button"
                            id="timezone-toggle"
                            class="form-control"
                            style="display:flex; align-items:center; justify-content:space-between; text-align:left; cursor:pointer;"
                            onclick="toggleTimezoneDropdown()"
                        >
                            <span id="timezone-selected-label">{{ $selectedTimezone }}</span>
                            <span style="color:#64748b; font-size:11px;">&#9662;</span>
                        </button>

                        <div
                            id="timezone-menu"
                            style="display:none; position:absolute; left:0; right:0; top:calc(100% + 4px); z-index:50; background:#fff; border:1px solid #cbd5e1; border-radius:8px; box-shadow:0 10px 25px rgba(15, 23, 42, 0.12);"
                        >
                            <div style="padding:8px; border-bottom:1px solid #e2e8f0;">
                                <input
                                    type="text"
                                    id="timezone-search"
                                    placeholder="Search timezone (e.g. Asia/Kolkata)..."
                                    class="form-control"
                                    style="padding:6px 9px; font-size:12.5px;"
                                    oninput="filterTimezoneOptions(this.value)"
                                >
                            </div>

                            <div id="timezone-options-list" style="max-height:420px; overflow-y:auto; padding:4px 0;">
                                @foreach ($tzList as $tz)
                                    <button
                                        type="button"
                                        data-tz="{{ $tz }}"
                                        class="tz-option-btn"
                                        onclick="selectTimezone('{{ $tz }}')"
                                        style="display:block; width:100%; text-align:left; padding:6px 12px; border:0; background:{{ $selectedTimezone === $tz ? '#e0f2fe' : 'transparent' }}; color:{{ $selectedTimezone === $tz ? '#0369a1' : '#0f172a' }}; font-weight:{{ $selectedTimezone === $tz ? '600' : '400' }}; font-size:13px; cursor:pointer;"
                                    >
                                        {{ $tz }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="currency">Currency *</label>
                        <input
                            id="currency"
                            type="text"
                            name="currency"
                            value="{{ old('currency', $tenant?->currency ?? 'INR') }}"
                            required
                            class="form-control"
                        >
                    </div>
                </div>

                <div class="section-title">2. {{ $isEdit ? 'Tenant Administrator Account' : 'First Tenant Administrator Account' }}</div>
                @if (! $isEdit)
                    <div class="grid-3">
                        <div class="form-group">
                            <label class="form-label" for="admin_name">Admin Name *</label>
                            <input
                                id="admin_name"
                                type="text"
                                name="admin_name"
                                value="{{ old('admin_name') }}"
                                required
                                placeholder="Priya Sharma"
                                class="form-control"
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="admin_email">Admin Login Email *</label>
                            <input
                                id="admin_email"
                                type="email"
                                name="admin_email"
                                value="{{ old('admin_email') }}"
                                required
                                placeholder="admin@acme.com"
                                class="form-control"
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="admin_password">Initial Password *</label>
                            <div style="display:flex; gap:6px; align-items:center;">
                                <input
                                    id="admin_password"
                                    type="password"
                                    name="admin_password"
                                    value=""
                                    required
                                    minlength="6"
                                    autocomplete="new-password"
                                    placeholder="Min 6 characters"
                                    class="form-control"
                                >
                                <button
                                    type="button"
                                    id="toggle-admin-password-btn"
                                    class="btn btn-secondary btn-sm"
                                    style="white-space:nowrap; height:38px;"
                                    onclick="toggleAdminPassword()"
                                >
                                    Show
                                </button>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="grid-3">
                        <div class="form-group">
                            <label class="form-label" for="admin_name_view">Admin Name</label>
                            <input
                                id="admin_name_view"
                                type="text"
                                value="{{ $primaryAdmin['name'] ?? '-' }}"
                                readonly
                                class="form-control"
                                style="background:#f8fafc; color:#334155;"
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="admin_email_view">Admin Login Email</label>
                            <input
                                id="admin_email_view"
                                type="text"
                                value="{{ $primaryAdmin['email'] ?? '-' }}"
                                readonly
                                class="form-control mono"
                                style="background:#f8fafc; color:#334155;"
                            >
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="admin_password">Reset Admin Password (optional)</label>
                            <div style="display:flex; gap:6px; align-items:center;">
                                <input
                                    id="admin_password"
                                    type="password"
                                    name="admin_password"
                                    value=""
                                    minlength="6"
                                    autocomplete="new-password"
                                    placeholder="Leave blank to keep current"
                                    class="form-control"
                                >
                                <button
                                    type="button"
                                    id="toggle-admin-password-btn"
                                    class="btn btn-secondary btn-sm"
                                    style="white-space:nowrap; height:38px;"
                                    onclick="toggleAdminPassword()"
                                >
                                    Show
                                </button>
                            </div>
                            <div class="help-text">Enter a new password only if you want to reset the admin's password.</div>
                        </div>
                    </div>
                @endif

                <div class="section-title">3. Modules &amp; Quotas</div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Enabled Modules *</label>
                        <div style="display:flex; flex-direction:column; gap:7px; padding-top:4px;">
                            @foreach ($availableModules as $modKey => $modLabel)
                                <label style="display:flex; align-items:center; gap:8px; font-size:13.5px; cursor:pointer;">
                                    <input
                                        type="checkbox"
                                        name="enabled_modules[]"
                                        value="{{ $modKey }}"
                                        @checked(in_array($modKey, (array) $selectedModules, true))
                                    >
                                    <span>{{ $modLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="max_users">Max Users (optional)</label>
                        <input
                            id="max_users"
                            type="number"
                            min="1"
                            name="max_users"
                            value="{{ old('max_users', $tenant?->max_users) }}"
                            placeholder="Unlimited"
                            class="form-control"
                        >
                    </div>
                </div>

                <div class="section-title" style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                    <span>4. Meta WhatsApp Cloud API Credentials (Optional at Onboarding)</span>
                    <button
                        type="button"
                        id="test-wa-btn"
                        class="btn btn-secondary btn-sm"
                        onclick="testWhatsAppConnection()"
                    >
                        Test WhatsApp Connection
                    </button>
                </div>

                <div id="test-wa-result" style="display:none; margin-bottom:12px;" class="alert"></div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label" for="whatsapp_phone_number_id">Phone Number ID</label>
                        <input
                            id="whatsapp_phone_number_id"
                            type="text"
                            name="whatsapp_phone_number_id"
                            value="{{ old('whatsapp_phone_number_id', $tenant?->whatsapp_phone_number_id) }}"
                            placeholder="1224209670779871"
                            class="form-control mono"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="whatsapp_business_account_id">WhatsApp Business Account ID (WABA)</label>
                        <input
                            id="whatsapp_business_account_id"
                            type="text"
                            name="whatsapp_business_account_id"
                            value="{{ old('whatsapp_business_account_id', $tenant?->whatsapp_business_account_id) }}"
                            placeholder="2462784804230601"
                            class="form-control mono"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="whatsapp_access_token">
                            Permanent Access Token {{ $isEdit && $tenant?->whatsapp_access_token ? '(leave blank to keep existing)' : '' }}
                        </label>
                        <input
                            id="whatsapp_access_token"
                            type="password"
                            name="whatsapp_access_token"
                            value=""
                            placeholder="{{ $isEdit && $tenant?->whatsapp_access_token ? '•••••••• (encrypted)' : 'EAAT...' }}"
                            class="form-control mono"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="whatsapp_app_secret">
                            Meta App Secret {{ $isEdit && $tenant?->whatsapp_app_secret ? '(leave blank to keep existing)' : '' }}
                        </label>
                        <input
                            id="whatsapp_app_secret"
                            type="password"
                            name="whatsapp_app_secret"
                            value=""
                            placeholder="{{ $isEdit && $tenant?->whatsapp_app_secret ? '•••••••• (encrypted)' : 'App secret for webhook signatures' }}"
                            class="form-control mono"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="whatsapp_verify_token">Webhook Verify Token</label>
                        <input
                            id="whatsapp_verify_token"
                            type="text"
                            name="whatsapp_verify_token"
                            value="{{ old('whatsapp_verify_token', $tenant?->whatsapp_verify_token ?? $suggestedVerifyToken) }}"
                            class="form-control mono"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="whatsapp_api_version">Meta Graph API Version</label>
                        <input
                            id="whatsapp_api_version"
                            type="text"
                            name="whatsapp_api_version"
                            value="{{ old('whatsapp_api_version', $tenant?->whatsapp_api_version ?? 'v21.0') }}"
                            class="form-control mono"
                        >
                    </div>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:22px; padding-top:16px; border-top:1px solid #e2e8f0;">
                    <a href="{{ route('super_admin.dashboard') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        {{ $isEdit ? 'Save Tenant Changes' : 'Create & Provision Tenant' }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($isEdit)
        <div class="card" style="margin-top:20px; border-color:#fecaca;">
            <div class="card-header" style="background:#fef2f2; border-bottom-color:#fecaca;">
                <div>
                    <h2 style="margin:0; font-size:16px; color:#991b1b;">Danger Zone — Delete Tenant</h2>
                    <p style="margin:2px 0 0; font-size:12.5px; color:#7f1d1d;">
                        Permanently removes central records, drops database <span class="mono">{{ $tenant->database }}</span>, and deletes tenant media &amp; session folders. This cannot be undone.
                    </p>
                </div>
            </div>

            <div class="card-body">
                <form method="POST" action="{{ route('super_admin.tenants.destroy', $tenant) }}">
                    @csrf
                    @method('DELETE')

                    <div style="display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap;">
                        <div class="form-group" style="margin-bottom:0; flex:1; min-width:260px;">
                            <label class="form-label" for="confirm_slug" style="color:#991b1b;">
                                Type <span class="mono">{{ $tenant->slug }}</span> to confirm deletion
                            </label>
                            <input
                                id="confirm_slug"
                                type="text"
                                name="confirm_slug"
                                required
                                placeholder="{{ $tenant->slug }}"
                                class="form-control mono"
                            >
                        </div>

                        <button
                            type="submit"
                            class="btn"
                            style="background:#dc2626; color:#fff; border-color:#dc2626;"
                        >
                            Delete Tenant Permanently
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        function toggleTimezoneDropdown() {
            const menu = document.getElementById('timezone-menu');
            const search = document.getElementById('timezone-search');
            if (!menu) return;

            const isOpen = menu.style.display === 'block';
            menu.style.display = isOpen ? 'none' : 'block';

            if (!isOpen) {
                if (search) {
                    search.value = '';
                    filterTimezoneOptions('');
                    search.focus();
                }

                const currentVal = document.getElementById('timezone')?.value;
                const activeBtn = Array.from(document.querySelectorAll('.tz-option-btn'))
                    .find(btn => btn.dataset.tz === currentVal);
                if (activeBtn) {
                    activeBtn.scrollIntoView({ block: 'nearest' });
                }
            }
        }

        function filterTimezoneOptions(query) {
            const term = (query || '').trim().toLowerCase();
            document.querySelectorAll('.tz-option-btn').forEach(btn => {
                const match = btn.dataset.tz.toLowerCase().includes(term);
                btn.style.display = match ? 'block' : 'none';
            });
        }

        function selectTimezone(tz) {
            const hidden = document.getElementById('timezone');
            const label = document.getElementById('timezone-selected-label');
            const menu = document.getElementById('timezone-menu');

            if (hidden) hidden.value = tz;
            if (label) label.textContent = tz;

            document.querySelectorAll('.tz-option-btn').forEach(btn => {
                const active = btn.dataset.tz === tz;
                btn.style.background = active ? '#e0f2fe' : 'transparent';
                btn.style.color = active ? '#0369a1' : '#0f172a';
                btn.style.fontWeight = active ? '600' : '400';
            });

            if (menu) menu.style.display = 'none';
        }

        document.addEventListener('click', function (e) {
            const wrapper = document.getElementById('timezone-dropdown-wrapper');
            const menu = document.getElementById('timezone-menu');
            if (wrapper && menu && !wrapper.contains(e.target)) {
                menu.style.display = 'none';
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const menu = document.getElementById('timezone-menu');
                if (menu) menu.style.display = 'none';
            }
        });

        function toggleAdminPassword() {
            const input = document.getElementById('admin_password');
            const btn = document.getElementById('toggle-admin-password-btn');

            if (!input || !btn) return;

            if (input.type === 'password') {
                input.type = 'text';
                btn.textContent = 'Hide';
            } else {
                input.type = 'password';
                btn.textContent = 'Show';
            }
        }

        async function testWhatsAppConnection() {
            const btn = document.getElementById('test-wa-btn');
            const resultEl = document.getElementById('test-wa-result');
            const origText = btn.textContent;

            btn.disabled = true;
            btn.textContent = 'Testing...';
            resultEl.style.display = 'none';
            resultEl.className = 'alert';

            try {
                const resp = await fetch("{{ route('super_admin.tenants.test_whatsapp') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({
                        tenant_id: {{ $tenant?->id ? (int) $tenant->id : 'null' }},
                        whatsapp_phone_number_id: document.getElementById('whatsapp_phone_number_id').value,
                        whatsapp_business_account_id: document.getElementById('whatsapp_business_account_id').value,
                        whatsapp_access_token: document.getElementById('whatsapp_access_token').value,
                        whatsapp_api_version: document.getElementById('whatsapp_api_version').value,
                    }),
                });

                const data = await resp.json();
                resultEl.style.display = 'block';
                resultEl.className = data.ok ? 'alert alert-success' : 'alert alert-error';
                resultEl.textContent = data.message || (data.ok ? 'Connected!' : 'Connection failed.');
            } catch (err) {
                resultEl.style.display = 'block';
                resultEl.className = 'alert alert-error';
                resultEl.textContent = 'Request failed while testing WhatsApp connection.';
            } finally {
                btn.disabled = false;
                btn.textContent = origText;
            }
        }
    </script>
@endsection
