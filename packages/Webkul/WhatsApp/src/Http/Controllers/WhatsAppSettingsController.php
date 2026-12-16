<?php

namespace Webkul\WhatsApp\Http\Controllers;

use App\Services\TenancyManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Webkul\WhatsApp\Services\WhatsAppMediaService;
use Webkul\WhatsApp\Services\WhatsAppService;

class WhatsAppSettingsController extends Controller
{
    public function __construct(protected TenancyManager $tenancy) {}

    public function edit(Request $request): View
    {
        $tenant = $this->tenancy->tenant();
        $webhookUrl = $request->getSchemeAndHttpHost().'/webhook/whatsapp';

        return view('whatsapp::admin.settings', [
            'tenant' => $tenant,
            'isTenantContext' => (bool) $tenant,
            'webhookUrl' => $webhookUrl,
            'phoneNumberId' => $tenant ? $tenant->whatsapp_phone_number_id : config('whatsapp.phone_number_id'),
            'businessAccountId' => $tenant ? $tenant->whatsapp_business_account_id : config('whatsapp.business_account_id'),
            'hasAccessToken' => $tenant ? ! empty($tenant->whatsapp_access_token) : ! empty(config('whatsapp.access_token')),
            'hasAppSecret' => $tenant ? ! empty($tenant->whatsapp_app_secret) : ! empty(config('whatsapp.app_secret')),
            'verifyToken' => $tenant ? ($tenant->whatsapp_verify_token ?: Str::random(24)) : config('whatsapp.verify_token'),
            'apiVersion' => $tenant ? ($tenant->whatsapp_api_version ?: 'v21.0') : config('whatsapp.api_version', 'v21.0'),
            'autoCreateLead' => $tenant ? (bool) $tenant->whatsapp_auto_create_lead : (bool) config('whatsapp.auto_create_lead', true),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->tenancy->tenant();

        if (! $tenant) {
            return redirect()
                ->route('admin.whatsapp.settings.edit')
                ->with('warning', 'WhatsApp credentials on the central workspace are managed in .env.');
        }

        $validated = $request->validate([
            'whatsapp_phone_number_id' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('central.tenants', 'whatsapp_phone_number_id')->ignore($tenant->id),
            ],
            'whatsapp_business_account_id' => ['nullable', 'string', 'max:100'],
            'whatsapp_access_token' => ['nullable', 'string'],
            'whatsapp_app_secret' => ['nullable', 'string', 'max:255'],
            'whatsapp_verify_token' => [
                'required',
                'string',
                'max:128',
                Rule::unique('central.tenants', 'whatsapp_verify_token')->ignore($tenant->id),
            ],
            'whatsapp_api_version' => ['required', 'string', 'max:32'],
            'whatsapp_auto_create_lead' => ['nullable', 'boolean'],
        ]);

        $updates = [
            'whatsapp_phone_number_id' => filled($validated['whatsapp_phone_number_id'] ?? null)
                ? trim($validated['whatsapp_phone_number_id'])
                : null,
            'whatsapp_business_account_id' => filled($validated['whatsapp_business_account_id'] ?? null)
                ? trim($validated['whatsapp_business_account_id'])
                : null,
            'whatsapp_verify_token' => trim($validated['whatsapp_verify_token']),
            'whatsapp_api_version' => trim($validated['whatsapp_api_version']) ?: 'v21.0',
        ];

        if (filled($validated['whatsapp_access_token'] ?? null)) {
            $updates['whatsapp_access_token'] = trim($validated['whatsapp_access_token']);
        }

        if (filled($validated['whatsapp_app_secret'] ?? null)) {
            $updates['whatsapp_app_secret'] = trim($validated['whatsapp_app_secret']);
        }

        $tenant->update($updates);
        $tenant->refresh();

        Config::set('whatsapp.phone_number_id', $tenant->whatsapp_phone_number_id);
        Config::set('whatsapp.business_account_id', $tenant->whatsapp_business_account_id);
        Config::set('whatsapp.access_token', $tenant->whatsapp_access_token);
        Config::set('whatsapp.verify_token', $tenant->whatsapp_verify_token);
        Config::set('whatsapp.app_secret', $tenant->whatsapp_app_secret);
        Config::set('whatsapp.api_version', $tenant->whatsapp_api_version ?: 'v21.0');
        Config::set('whatsapp.auto_create_lead', (bool) $tenant->whatsapp_auto_create_lead);

        app()->forgetInstance(WhatsAppService::class);
        app()->forgetInstance(WhatsAppMediaService::class);

        return redirect()
            ->route('admin.whatsapp.settings.edit')
            ->with('success', 'WhatsApp settings saved successfully.');
    }

    public function test(Request $request): JsonResponse
    {
        $tenant = $this->tenancy->tenant();

        $phoneNumberId = filled($request->input('whatsapp_phone_number_id'))
            ? trim((string) $request->input('whatsapp_phone_number_id'))
            : ($tenant ? $tenant->whatsapp_phone_number_id : config('whatsapp.phone_number_id'));

        $businessAccountId = filled($request->input('whatsapp_business_account_id'))
            ? trim((string) $request->input('whatsapp_business_account_id'))
            : ($tenant ? $tenant->whatsapp_business_account_id : config('whatsapp.business_account_id'));

        $accessToken = filled($request->input('whatsapp_access_token'))
            ? trim((string) $request->input('whatsapp_access_token'))
            : ($tenant ? $tenant->whatsapp_access_token : config('whatsapp.access_token'));

        $apiVersion = filled($request->input('whatsapp_api_version'))
            ? trim((string) $request->input('whatsapp_api_version'))
            : ($tenant ? ($tenant->whatsapp_api_version ?: 'v21.0') : config('whatsapp.api_version', 'v21.0'));

        $result = WhatsAppService::verifyCredentials(
            $phoneNumberId,
            $accessToken,
            $businessAccountId,
            $apiVersion
        );

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
