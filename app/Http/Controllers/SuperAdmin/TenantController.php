<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\TenantProvisioner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Webkul\WhatsApp\Services\WhatsAppService;

class TenantController extends Controller
{
    public function __construct(protected TenantProvisioner $provisioner) {}

    public function index(Request $request): View
    {
        $tenants = Tenant::with('domains')
            ->orderByDesc('id')
            ->get();

        $port = $request->getPort();
        $scheme = $request->getScheme();
        $portSuffix = ($port && ! in_array((int) $port, [80, 443], true)) ? ':'.$port : '';

        return view('super-admin.tenants.index', [
            'tenants' => $tenants,
            'scheme' => $scheme,
            'portSuffix' => $portSuffix,
            'availableModules' => config('tenancy.available_modules', []),
            'onboardingSummary' => $request->session()->pull('onboarding_summary'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('super-admin.tenants.form', [
            'tenant' => null,
            'timezones' => timezone_identifiers_list(),
            'availableModules' => config('tenancy.available_modules', []),
            'defaultDomainSuffix' => '.localhost',
            'suggestedVerifyToken' => Str::random(24),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $slug = Str::slug((string) $request->input('slug'));
        $request->merge(['slug' => $slug]);

        $domainInput = strtolower(trim((string) $request->input('domain', '')));
        if ($domainInput === '' && $slug !== '') {
            $domainInput = $slug.'.localhost';
        }
        $request->merge(['domain' => $domainInput]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9-]+$/', Rule::unique('central.tenants', 'slug')],
            'domain' => ['required', 'string', 'max:255', Rule::unique('central.tenant_domains', 'domain')],
            'status' => ['required', Rule::in(['active', 'trial', 'suspended'])],
            'timezone' => ['required', 'string', 'max:64', 'timezone'],
            'currency' => ['required', 'string', 'max:16'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'min:6', 'max:100'],
            'enabled_modules' => ['required', 'array', 'min:1'],
            'enabled_modules.*' => ['string', Rule::in(array_keys(config('tenancy.available_modules', [])))],
            'max_users' => ['nullable', 'integer', 'min:1'],
            'whatsapp_phone_number_id' => ['nullable', 'string', 'max:100', Rule::unique('central.tenants', 'whatsapp_phone_number_id')],
            'whatsapp_business_account_id' => ['nullable', 'string', 'max:100'],
            'whatsapp_access_token' => ['nullable', 'string'],
            'whatsapp_verify_token' => ['nullable', 'string', 'max:128', Rule::unique('central.tenants', 'whatsapp_verify_token')],
            'whatsapp_app_secret' => ['nullable', 'string', 'max:255'],
            'whatsapp_api_version' => ['nullable', 'string', 'max:32'],
            'whatsapp_auto_create_lead' => ['nullable', 'boolean'],
        ], [
            'enabled_modules.required' => 'Please select at least one enabled module for this tenant.',
            'enabled_modules.min' => 'Please select at least one enabled module for this tenant.',
        ]);

        try {
            $tenant = $this->provisioner->provision($validated);
        } catch (\Throwable $e) {
            return back()
                ->withInput($request->except('admin_password'))
                ->withErrors(['provision' => $e->getMessage()]);
        }

        $port = $request->getPort();
        $scheme = $request->getScheme();
        $portSuffix = ($port && ! in_array((int) $port, [80, 443], true)) ? ':'.$port : '';
        $primaryDomain = $tenant->primaryDomain()?->domain;
        $loginUrl = $primaryDomain ? "{$scheme}://{$primaryDomain}{$portSuffix}/admin/login" : '';
        $webhookUrl = $primaryDomain ? "{$scheme}://{$primaryDomain}{$portSuffix}/webhook/whatsapp" : '';

        $request->session()->put('onboarding_summary', [
            'tenant_name' => $tenant->name,
            'login_url' => $loginUrl,
            'admin_email' => strtolower(trim($validated['admin_email'])),
            'admin_password' => $validated['admin_password'],
            'database' => $tenant->database,
            'webhook_url' => $webhookUrl,
            'verify_token' => $tenant->whatsapp_verify_token,
        ]);

        return redirect()
            ->route('super_admin.dashboard')
            ->with('success', "Tenant '{$tenant->name}' onboarded and provisioned successfully.");
    }

    public function edit(Tenant $tenant): View
    {
        $tenant->load('domains');

        return view('super-admin.tenants.form', [
            'tenant' => $tenant,
            'primaryAdmin' => $this->provisioner->getPrimaryAdmin($tenant),
            'timezones' => timezone_identifiers_list(),
            'availableModules' => config('tenancy.available_modules', []),
            'defaultDomainSuffix' => '.localhost',
            'suggestedVerifyToken' => $tenant->whatsapp_verify_token ?: Str::random(24),
        ]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $primaryDomain = $tenant->primaryDomain();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'domain' => [
                'required',
                'string',
                'max:255',
                Rule::unique('central.tenant_domains', 'domain')->ignore($primaryDomain?->id),
            ],
            'status' => ['required', Rule::in(['active', 'trial', 'suspended'])],
            'timezone' => ['required', 'string', 'max:64', 'timezone'],
            'currency' => ['required', 'string', 'max:16'],
            'enabled_modules' => ['required', 'array', 'min:1'],
            'enabled_modules.*' => ['string', Rule::in(array_keys(config('tenancy.available_modules', [])))],
            'max_users' => ['nullable', 'integer', 'min:1'],
            'admin_password' => ['nullable', 'string', 'min:6', 'max:100'],
            'whatsapp_phone_number_id' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('central.tenants', 'whatsapp_phone_number_id')->ignore($tenant->id),
            ],
            'whatsapp_business_account_id' => ['nullable', 'string', 'max:100'],
            'whatsapp_access_token' => ['nullable', 'string'],
            'whatsapp_verify_token' => ['nullable', 'string', 'max:128', Rule::unique('central.tenants', 'whatsapp_verify_token')->ignore($tenant->id)],
            'whatsapp_app_secret' => ['nullable', 'string', 'max:255'],
            'whatsapp_api_version' => ['nullable', 'string', 'max:32'],
            'whatsapp_auto_create_lead' => ['nullable', 'boolean'],
        ], [
            'enabled_modules.required' => 'Please select at least one enabled module for this tenant.',
            'enabled_modules.min' => 'Please select at least one enabled module for this tenant.',
        ]);

        $updates = [
            'name' => trim($validated['name']),
            'status' => $validated['status'],
            'timezone' => $validated['timezone'],
            'currency' => $validated['currency'],
            'enabled_modules' => $validated['enabled_modules'] ?? [],
            'max_users' => filled($validated['max_users'] ?? null) ? (int) $validated['max_users'] : null,
            'whatsapp_phone_number_id' => filled($validated['whatsapp_phone_number_id'] ?? null) ? trim($validated['whatsapp_phone_number_id']) : null,
            'whatsapp_business_account_id' => filled($validated['whatsapp_business_account_id'] ?? null) ? trim($validated['whatsapp_business_account_id']) : null,
            'whatsapp_verify_token' => filled($validated['whatsapp_verify_token'] ?? null) ? trim($validated['whatsapp_verify_token']) : $tenant->whatsapp_verify_token,
            'whatsapp_api_version' => filled($validated['whatsapp_api_version'] ?? null) ? trim($validated['whatsapp_api_version']) : 'v21.0',
        ];

        if (filled($validated['whatsapp_access_token'] ?? null)) {
            $updates['whatsapp_access_token'] = trim($validated['whatsapp_access_token']);
        }

        if (filled($validated['whatsapp_app_secret'] ?? null)) {
            $updates['whatsapp_app_secret'] = trim($validated['whatsapp_app_secret']);
        }

        $tenant->update($updates);

        $domainValue = strtolower(trim($validated['domain']));
        if ($primaryDomain) {
            $primaryDomain->update(['domain' => $domainValue]);
        } else {
            $tenant->domains()->create(['domain' => $domainValue, 'is_primary' => true]);
        }

        $passwordReset = false;

        if (filled($validated['admin_password'] ?? null)) {
            try {
                $this->provisioner->resetPrimaryAdminPassword($tenant, (string) $validated['admin_password']);
                $passwordReset = true;
            } catch (\Throwable $e) {
                return back()
                    ->withInput($request->except('admin_password'))
                    ->withErrors(['admin_password' => "Tenant settings saved, but failed to reset admin password: {$e->getMessage()}"]);
            }
        }

        return redirect()
            ->route('super_admin.dashboard')
            ->with('success', $passwordReset
                ? "Tenant '{$tenant->name}' updated and administrator password reset successfully."
                : "Tenant '{$tenant->name}' updated successfully.");
    }

    public function toggleStatus(Tenant $tenant): RedirectResponse
    {
        $newStatus = $tenant->status === 'suspended' ? 'active' : 'suspended';
        $tenant->update(['status' => $newStatus]);

        return redirect()
            ->route('super_admin.dashboard')
            ->with('success', "Tenant '{$tenant->name}' status changed to {$newStatus}.");
    }

    public function migrate(Tenant $tenant): RedirectResponse
    {
        try {
            $this->provisioner->migrateTenant($tenant);

            return redirect()
                ->route('super_admin.dashboard')
                ->with('success', "Migrations synced for '{$tenant->name}' ({$tenant->database}).");
        } catch (\Throwable $e) {
            return redirect()
                ->route('super_admin.dashboard')
                ->withErrors(['provision' => "Migration failed for '{$tenant->name}': {$e->getMessage()}"]);
        }
    }

    public function testWhatsApp(Request $request): JsonResponse
    {
        $tenantId = $request->input('tenant_id');
        $tenant = $tenantId ? Tenant::find($tenantId) : null;

        $phoneNumberId = filled($request->input('whatsapp_phone_number_id'))
            ? trim((string) $request->input('whatsapp_phone_number_id'))
            : $tenant?->whatsapp_phone_number_id;

        $businessAccountId = filled($request->input('whatsapp_business_account_id'))
            ? trim((string) $request->input('whatsapp_business_account_id'))
            : $tenant?->whatsapp_business_account_id;

        $accessToken = filled($request->input('whatsapp_access_token'))
            ? trim((string) $request->input('whatsapp_access_token'))
            : $tenant?->whatsapp_access_token;

        $apiVersion = filled($request->input('whatsapp_api_version'))
            ? trim((string) $request->input('whatsapp_api_version'))
            : ($tenant?->whatsapp_api_version ?: 'v21.0');

        $result = WhatsAppService::verifyCredentials(
            $phoneNumberId,
            $accessToken,
            $businessAccountId,
            $apiVersion
        );

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function destroy(Request $request, Tenant $tenant): RedirectResponse
    {
        $confirmSlug = trim((string) $request->input('confirm_slug', ''));

        if ($confirmSlug !== $tenant->slug) {
            return back()->withErrors([
                'confirm_slug' => "Please type '{$tenant->slug}' exactly to confirm tenant deletion.",
            ]);
        }

        $tenantName = $tenant->name;

        try {
            $this->provisioner->destroy($tenant);

            return redirect()
                ->route('super_admin.dashboard')
                ->with('success', "Tenant '{$tenantName}' and its database/files were permanently deleted.");
        } catch (\Throwable $e) {
            return back()->withErrors([
                'provision' => "Failed to delete tenant '{$tenantName}': {$e->getMessage()}",
            ]);
        }
    }
}
