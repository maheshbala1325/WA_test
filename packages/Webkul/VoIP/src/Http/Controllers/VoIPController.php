<?php

namespace Webkul\VoIP\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\User\Repositories\UserRepository;

class VoIPController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected LeadRepository $leadRepository,
        protected PersonRepository $personRepository,
        protected UserRepository $userRepository
    ) {}

    /**
     * Get the authenticated agent's WebRTC SIP configuration.
     */
    public function getConfig(): JsonResponse
    {
        $user = auth()->guard('user')->user();

        $extension = $user->voip_extension ?: ($user->id ? str_pad($user->id, 4, '100', STR_PAD_LEFT) : '1001');
        $password = $user->voip_password ?: 'SecretPass'.$extension.'!';

        return response()->json([
            'status' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'extension' => $extension,
                'password' => $password,
                'enabled' => (bool) ($user->voip_enabled ?? true),
            ],
            'server' => [
                'wss_url' => config('voip.wss_server', 'wss://pbx.yourdomain.com:8089/ws'),
                'sip_domain' => config('voip.sip_domain', 'pbx.yourdomain.com'),
                'simulator_mode' => (bool) config('voip.simulator_mode', true),
                'auto_record' => (bool) config('voip.auto_record', true),
            ],
        ]);
    }

    /**
     * Lookup Lead or Contact Person by phone number.
     */
    public function lookup(Request $request): JsonResponse
    {
        $phone = trim($request->input('phone', ''));

        if (empty($phone)) {
            return response()->json([
                'found' => false,
                'message' => 'No phone number provided',
            ]);
        }

        // Clean phone string for matching
        $digitsOnly = preg_replace('/[^0-9]/', '', $phone);
        $lastTen = substr($digitsOnly, -10);

        // Search in Leads
        $lead = $this->leadRepository->getModel()
            ->whereHas('person', function ($query) use ($lastTen) {
                $query->where('contact_numbers', 'like', "%{$lastTen}%");
            })
            ->orWhere('title', 'like', "%{$phone}%")
            ->with(['person', 'user', 'stage'])
            ->latest('id')
            ->first();

        // Search Person directly if not matched via Lead
        $person = null;
        if (! $lead) {
            $person = $this->personRepository->getModel()
                ->where('contact_numbers', 'like', "%{$lastTen}%")
                ->orWhere('name', 'like', "%{$phone}%")
                ->first();
        } else {
            $person = $lead->person;
        }

        return response()->json([
            'found' => (bool) ($lead || $person),
            'lead' => $lead ? [
                'id' => $lead->id,
                'title' => $lead->title,
                'lead_value' => $lead->lead_value,
                'stage' => $lead->stage?->name,
                'url' => route('admin.leads.view', $lead->id),
            ] : null,
            'person' => $person ? [
                'id' => $person->id,
                'name' => $person->name,
                'emails' => $person->emails,
            ] : null,
        ]);
    }

    /**
     * Render the VoIP settings page.
     */
    public function settings()
    {
        $user = auth()->guard('user')->user();

        return view('voip::settings.index', compact('user'));
    }

    /**
     * Update agent's personal VoIP credentials.
     */
    public function updateCredentials(Request $request): JsonResponse
    {
        $request->validate([
            'voip_extension' => 'nullable|string|max:30',
            'voip_password' => 'nullable|string|max:255',
            'voip_enabled' => 'nullable|boolean',
        ]);

        $user = auth()->guard('user')->user();

        $this->userRepository->update([
            'voip_extension' => $request->input('voip_extension'),
            'voip_password' => $request->input('voip_password'),
            'voip_enabled' => $request->boolean('voip_enabled', true),
        ], $user->id);

        return response()->json([
            'status' => true,
            'message' => trans('voip::app.settings.credentials_updated'),
        ]);
    }
}
