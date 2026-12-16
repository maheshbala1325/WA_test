<?php

namespace Webkul\WhatsApp\Http\Controllers;

use App\Models\Tenant;
use App\Services\TenancyManager;
use Barryvdh\Debugbar\Facades\Debugbar;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Webkul\WhatsApp\Jobs\ProcessInboundWhatsAppMessage;
use Webkul\WhatsApp\Models\WhatsAppMessage;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastCampaign;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastLog;

class WebhookController extends Controller
{
    /**
     * GET /webhook/whatsapp
     * Meta calls this to verify the webhook.
     */
    public function verify(Request $request)
    {
        if (class_exists(Debugbar::class)) {
            Debugbar::disable();
        }

        $mode = $request->input('hub_mode')
            ?? $request->input('hub.mode')
            ?? $request->query('hub_mode')
            ?? $request->query('hub.mode')
            ?? ($_GET['hub_mode'] ?? null)
            ?? ($_GET['hub.mode'] ?? null);

        $token = $request->input('hub_verify_token')
            ?? $request->input('hub.verify_token')
            ?? $request->query('hub_verify_token')
            ?? $request->query('hub.verify_token')
            ?? ($_GET['hub_verify_token'] ?? null)
            ?? ($_GET['hub.verify_token'] ?? null);

        $challenge = $request->input('hub_challenge')
            ?? $request->input('hub.challenge')
            ?? $request->query('hub_challenge')
            ?? $request->query('hub.challenge')
            ?? ($_GET['hub_challenge'] ?? null)
            ?? ($_GET['hub.challenge'] ?? null);

        $tenancy = app(TenancyManager::class);
        $initializedHere = false;

        if (! $tenancy->check() && is_string($token) && $token !== '') {
            $matchedTenant = Tenant::with('domains')
                ->where('whatsapp_verify_token', $token)
                ->first();

            if ($matchedTenant && $matchedTenant->isActive()) {
                $tenancy->initialize($matchedTenant, $request);
                $initializedHere = true;
            }
        }

        try {
            $expected = config('whatsapp.verify_token');

            if ($mode === 'subscribe' && is_string($expected) && $expected !== '' && is_string($token) && hash_equals($expected, $token)) {
                return response((string) $challenge, 200, [
                    'Content-Type' => 'text/plain; charset=utf-8',
                ]);
            }

            return response('Forbidden', 403, [
                'Content-Type' => 'text/plain; charset=utf-8',
            ]);
        } finally {
            if ($initializedHere) {
                $tenancy->end();
            }
        }
    }

    /**
     * POST /webhook/whatsapp
     * Inbound message processing.
     */
    public function handle(Request $request)
    {
        if (class_exists(Debugbar::class)) {
            Debugbar::disable();
        }

        $tenancy = app(TenancyManager::class);
        $initializedHere = false;
        $payload = $request->all();

        if (! $tenancy->check()) {
            $phoneNumberId = data_get($payload, 'entry.0.changes.0.value.metadata.phone_number_id');

            if (is_string($phoneNumberId) && $phoneNumberId !== '') {
                $matchedTenant = Tenant::with('domains')
                    ->where('whatsapp_phone_number_id', $phoneNumberId)
                    ->first();

                if ($matchedTenant) {
                    if (! $matchedTenant->isActive()) {
                        return response('Workspace suspended', 403, ['Content-Type' => 'text/plain']);
                    }

                    $tenancy->initialize($matchedTenant, $request);
                    $initializedHere = true;
                }
            }
        }

        try {
            if (! $this->verifySignature($request)) {
                Log::warning('WhatsApp webhook: invalid signature');

                return response('Invalid signature', 403, ['Content-Type' => 'text/plain']);
            }

            foreach (data_get($payload, 'entry', []) as $entry) {
                foreach (data_get($entry, 'changes', []) as $change) {
                    $value = data_get($change, 'value', []);

                    foreach (data_get($value, 'messages', []) as $message) {
                        ProcessInboundWhatsAppMessage::dispatchSync($message, $value);
                    }

                    foreach (data_get($value, 'statuses', []) as $status) {
                        $this->handleStatusUpdate($status);
                    }
                }
            }

            return response('EVENT_RECEIVED', 200, ['Content-Type' => 'text/plain']);
        } finally {
            if ($initializedHere) {
                $tenancy->end();
            }
        }
    }

    protected function handleStatusUpdate(array $status): void
    {
        $waMessageId = $status['id'] ?? null;

        if (! $waMessageId) {
            return;
        }

        $newStatus = $status['status'] ?? 'sent';

        WhatsAppMessage::where('wa_message_id', $waMessageId)
            ->update(['status' => $newStatus]);

        $broadcastLog = WhatsAppBroadcastLog::where('wa_message_id', $waMessageId)->first();

        if (! $broadcastLog) {
            return;
        }

        $updates = ['status' => $newStatus];

        if ($newStatus === 'delivered' && ! $broadcastLog->delivered_at) {
            $updates['delivered_at'] = now();
        } elseif ($newStatus === 'read' && ! $broadcastLog->read_at) {
            $updates['read_at'] = now();
            if (! $broadcastLog->delivered_at) {
                $updates['delivered_at'] = now();
            }
        } elseif ($newStatus === 'failed') {
            $updates['error_message'] = data_get($status, 'errors.0.message')
                ?: data_get($status, 'errors.0.title')
                ?: $broadcastLog->error_message;
        }

        $broadcastLog->update($updates);

        $campaignId = $broadcastLog->campaign_id;

        WhatsAppBroadcastCampaign::where('id', $campaignId)->update([
            'sent_count' => WhatsAppBroadcastLog::where('campaign_id', $campaignId)->whereIn('status', ['sent', 'delivered', 'read'])->count(),
            'delivered_count' => WhatsAppBroadcastLog::where('campaign_id', $campaignId)->whereIn('status', ['delivered', 'read'])->count(),
            'read_count' => WhatsAppBroadcastLog::where('campaign_id', $campaignId)->where('status', 'read')->count(),
            'failed_count' => WhatsAppBroadcastLog::where('campaign_id', $campaignId)->where('status', 'failed')->count(),
        ]);
    }

    protected function verifySignature(Request $request): bool
    {
        $secret = config('whatsapp.app_secret');

        if (! $secret) {
            return false;
        }

        $signature = $request->header('X-Hub-Signature-256', '');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $signature);
    }
}
