@extends('super-admin.layout')

@section('title', 'Tenants — Super Admin')

@section('content')
    @if (! empty($onboardingSummary))
        <div class="alert alert-info">
            <div style="font-weight:700; font-size:15px; margin-bottom:8px;">
                Tenant Ready: {{ $onboardingSummary['tenant_name'] }}
            </div>
            <div class="grid-2" style="gap:10px; font-size:13px;">
                <div>
                    <strong>Login URL:</strong>
                    <a href="{{ $onboardingSummary['login_url'] }}" target="_blank" class="mono">{{ $onboardingSummary['login_url'] }}</a>
                </div>
                <div>
                    <strong>Database:</strong> <span class="mono">{{ $onboardingSummary['database'] }}</span>
                </div>
                <div>
                    <strong>Admin Email:</strong> <span class="mono">{{ $onboardingSummary['admin_email'] }}</span>
                </div>
                <div>
                    <strong>Initial Password:</strong> <span class="mono">{{ $onboardingSummary['admin_password'] }}</span>
                </div>
                <div>
                    <strong>Meta Webhook URL:</strong> <span class="mono">{{ $onboardingSummary['webhook_url'] }}</span>
                </div>
                <div>
                    <strong>Verify Token:</strong> <span class="mono">{{ $onboardingSummary['verify_token'] }}</span>
                </div>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <div>
                <h1 style="margin:0; font-size:19px;">Onboarded Tenants ({{ $tenants->count() }})</h1>
                <p style="margin:2px 0 0; font-size:13px; color:#64748b;">
                    Each tenant runs in an isolated MySQL database, session, media folder, and Meta WhatsApp configuration.
                </p>
            </div>

            <a href="{{ route('super_admin.tenants.create') }}" class="btn btn-primary">
                + Onboard Tenant
            </a>
        </div>

        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Tenant</th>
                        <th>Workspace URL</th>
                        <th>Database</th>
                        <th>WhatsApp</th>
                        <th>Modules</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tenants as $tenant)
                        @php
                            $primaryDomain = $tenant->primaryDomain()?->domain;
                            $workspaceUrl = $primaryDomain ? "{$scheme}://{$primaryDomain}{$portSuffix}/admin/login" : null;
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight:700; color:#0f172a;">{{ $tenant->name }}</div>
                                <div class="mono" style="color:#64748b;">slug: {{ $tenant->slug }}</div>
                                @if ($tenant->last_error)
                                    <div style="color:#b91c1c; font-size:11.5px; margin-top:4px; max-width:260px;">
                                        Error: {{ \Illuminate\Support\Str::limit($tenant->last_error, 90) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @if ($workspaceUrl)
                                    <a href="{{ $workspaceUrl }}" target="_blank" class="mono">{{ $primaryDomain }}{{ $portSuffix }}</a>
                                @else
                                    <span style="color:#94a3b8;">-</span>
                                @endif
                            </td>
                            <td>
                                <span class="mono">{{ $tenant->database }}</span>
                                <div style="font-size:11.5px; color:#64748b;">
                                    {{ $tenant->provisioned_at ? 'Provisioned '.$tenant->provisioned_at->diffForHumans() : 'Not provisioned' }}
                                </div>
                            </td>
                            <td>
                                @if ($tenant->hasWhatsAppCredentials())
                                    <span class="pill pill-active">Configured</span>
                                    <div class="mono" style="color:#64748b; margin-top:3px;">ID: {{ $tenant->whatsapp_phone_number_id }}</div>
                                @else
                                    <span class="pill pill-muted">Pending</span>
                                @endif
                            </td>
                            <td>
                                @foreach (($tenant->enabled_modules ?: array_keys($availableModules)) as $mod)
                                    <span class="pill pill-muted" style="margin:1px 2px 1px 0;">
                                        {{ $availableModules[$mod] ?? $mod }}
                                    </span>
                                @endforeach
                            </td>
                            <td>
                                @php
                                    $pillClass = match ($tenant->status) {
                                        'active' => 'pill-active',
                                        'trial' => 'pill-trial',
                                        default => 'pill-suspended',
                                    };
                                @endphp
                                <span class="pill {{ $pillClass }}">{{ ucfirst($tenant->status) }}</span>
                            </td>
                            <td style="text-align:right; white-space:nowrap;">
                                <div style="display:inline-flex; gap:6px; align-items:center;">
                                    <a href="{{ route('super_admin.tenants.edit', $tenant) }}" class="btn btn-secondary btn-sm">Edit</a>

                                    <form method="POST" action="{{ route('super_admin.tenants.migrate', $tenant) }}" style="margin:0;">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary btn-sm" title="Run pending tenant DB migrations">Sync DB</button>
                                    </form>

                                    <form method="POST" action="{{ route('super_admin.tenants.toggle_status', $tenant) }}" style="margin:0;">
                                        @csrf
                                        @if ($tenant->status === 'suspended')
                                            <button type="submit" class="btn btn-success btn-sm">Activate</button>
                                        @else
                                            <button type="submit" class="btn btn-warning btn-sm">Suspend</button>
                                        @endif
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center; padding:40px; color:#64748b;">
                                No tenants onboarded yet. Click <strong>+ Onboard Tenant</strong> to provision your first workspace.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
