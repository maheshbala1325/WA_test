<?php

namespace Webkul\WhatsAppBroadcast\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Webkul\WhatsApp\Models\WhatsAppMessage;
use Webkul\WhatsApp\Services\WhatsAppService;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastCampaign;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastLog;

class ProcessWhatsAppBroadcastJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public int $campaignId) {}

    public function handle(WhatsAppService $whatsAppService): void
    {
        $campaign = WhatsAppBroadcastCampaign::find($this->campaignId);

        if (! $campaign) {
            return;
        }

        $phoneNumberId = config('whatsapp.phone_number_id');
        $accessToken = config('whatsapp.access_token');
        $missingCredentials = empty($phoneNumberId) || empty($accessToken);

        $logs = WhatsAppBroadcastLog::where('campaign_id', $campaign->id)
            ->where('status', 'queued')
            ->orderBy('id')
            ->get();

        foreach ($logs as $log) {
            if ($missingCredentials) {
                $log->update([
                    'status' => 'failed',
                    'error_message' => 'Meta WhatsApp credentials (WHATSAPP_PHONE_NUMBER_ID / WHATSAPP_ACCESS_TOKEN) are not configured.',
                ]);

                continue;
            }

            try {
                $components = is_array($campaign->template_components)
                    ? $campaign->template_components
                    : [];

                $result = $whatsAppService->sendTemplate(
                    $log->mobile_number,
                    $campaign->template_name,
                    $campaign->template_language ?: 'en_US',
                    $components
                );

                $waMessageId = data_get($result, 'body.messages.0.id');

                if (! empty($result['ok']) && $waMessageId) {
                    $log->update([
                        'status' => 'sent',
                        'wa_message_id' => $waMessageId,
                        'sent_at' => now(),
                        'error_message' => null,
                    ]);

                    WhatsAppMessage::create([
                        'wa_message_id' => $waMessageId,
                        'direction' => 'outbound',
                        'from_number' => $phoneNumberId,
                        'to_number' => $whatsAppService->normalizeNumber($log->mobile_number),
                        'type' => 'template',
                        'body' => "[Template: {$campaign->template_name}]",
                        'status' => 'sent',
                        'raw_payload' => $result['body'] ?? null,
                        'sent_at' => now(),
                    ]);
                } else {
                    $errorMessage = data_get($result, 'body.error.error_user_msg')
                        ?: data_get($result, 'body.error.message')
                        ?: 'Meta API rejected template message.';

                    $log->update([
                        'status' => 'failed',
                        'error_message' => $errorMessage,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::error('WhatsApp broadcast send exception', [
                    'campaign_id' => $campaign->id,
                    'log_id' => $log->id,
                    'error' => $e->getMessage(),
                ]);

                $log->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
            }
        }

        $counts = WhatsAppBroadcastLog::where('campaign_id', $campaign->id)
            ->selectRaw("
                SUM(CASE WHEN status IN ('sent', 'delivered', 'read') THEN 1 ELSE 0 END) as sent_count,
                SUM(CASE WHEN status IN ('delivered', 'read') THEN 1 ELSE 0 END) as delivered_count,
                SUM(CASE WHEN status = 'read' THEN 1 ELSE 0 END) as read_count,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
            ")
            ->first();

        $sentCount = (int) ($counts->sent_count ?? 0);
        $deliveredCount = (int) ($counts->delivered_count ?? 0);
        $readCount = (int) ($counts->read_count ?? 0);
        $failedCount = (int) ($counts->failed_count ?? 0);

        $finalStatus = ($sentCount === 0 && $failedCount > 0) ? 'failed' : 'completed';

        $campaign->update([
            'sent_count' => $sentCount,
            'delivered_count' => $deliveredCount,
            'read_count' => $readCount,
            'failed_count' => $failedCount,
            'status' => $finalStatus,
        ]);
    }
}
