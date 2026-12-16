<?php

namespace Webkul\WhatsApp\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected string $baseUrl;

    public function __construct(
        protected ?string $phoneNumberId,
        protected ?string $accessToken,
        protected string $apiVersion = 'v25.0',
    ) {
        $this->baseUrl = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}";
    }

    /**
     * Send a free-form text message.
     */
    public function sendText(string $to, string $body): array
    {
        return $this->post('/messages', [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->normalizeNumber($to),
            'type' => 'text',
            'text' => ['body' => $body],
        ]);
    }

    /**
     * Send a pre-approved message template.
     */
    public function sendTemplate(string $to, string $templateName, string $languageCode = 'en_US', array $components = []): array
    {
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->normalizeNumber($to),
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => $languageCode],
            ],
        ];

        if (! empty($components)) {
            $payload['template']['components'] = $components;
        }

        $result = $this->post('/messages', $payload);

        // If template translation was not found (error 132001), auto-fallback between 'en_US' and 'en'
        if (! $result['ok'] && data_get($result, 'body.error.code') === 132001) {
            $fallbackLang = ($languageCode === 'en_US') ? 'en' : ($languageCode === 'en' ? 'en_US' : null);
            if ($fallbackLang) {
                $payload['template']['language']['code'] = $fallbackLang;
                $result = $this->post('/messages', $payload);
            }
        }

        return $result;
    }

    /**
     * Upload a local media file directly to Meta Cloud API.
     * Returns the Meta media ID or null on failure.
     */
    public function uploadMedia(string $filePath, string $mimeType): ?string
    {
        $url = "https://graph.facebook.com/{$this->apiVersion}/{$this->phoneNumberId}/media";

        try {
            $response = Http::withToken($this->accessToken)
                ->attach('file', file_get_contents($filePath), basename($filePath), [
                    'Content-Type' => $mimeType,
                ])
                ->post($url, [
                    'messaging_product' => 'whatsapp',
                    'type' => $mimeType,
                ]);

            if ($response->successful()) {
                return $response->json('id');
            }

            Log::warning('Meta media upload returned non-200', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Meta media upload exception: '.$e->getMessage());
        }

        return null;
    }

    /**
     * Send a media message by Meta uploaded media ID.
     */
    public function sendMediaById(string $to, string $type, string $mediaId, ?string $caption = null): array
    {
        $mediaObject = ['id' => $mediaId];

        if ($caption && in_array($type, ['image', 'video', 'document'], true)) {
            $mediaObject['caption'] = $caption;
        }

        return $this->post('/messages', [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->normalizeNumber($to),
            'type' => $type,
            $type => $mediaObject,
        ]);
    }

    /**
     * Send a media message (image, document, video, audio) by public URL.
     */
    public function sendMedia(string $to, string $type, string $mediaUrl, ?string $caption = null): array
    {
        $mediaObject = ['link' => $mediaUrl];

        if ($caption && in_array($type, ['image', 'video', 'document'], true)) {
            $mediaObject['caption'] = $caption;
        }

        return $this->post('/messages', [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $this->normalizeNumber($to),
            'type' => $type,
            $type => $mediaObject,
        ]);
    }

    /**
     * Submit a new message template to Meta WhatsApp Business Management API.
     */
    public function submitTemplate(
        string $businessAccountId,
        string $name,
        string $language,
        string $category,
        string $body
    ): array {
        $url = "https://graph.facebook.com/{$this->apiVersion}/{$businessAccountId}/message_templates";

        $payload = [
            'name' => $name,
            'language' => $language,
            'category' => $category,
            'components' => [
                [
                    'type' => 'BODY',
                    'text' => $body,
                ],
            ],
        ];

        try {
            $response = Http::withToken($this->accessToken)
                ->acceptJson()
                ->timeout(20)
                ->post($url, $payload);

            if ($response->failed()) {
                Log::error('WhatsApp template submission failed', [
                    'payload' => $payload,
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);
            }

            return [
                'ok' => $response->successful(),
                'status' => $response->status(),
                'body' => $response->json(),
            ];
        } catch (\Throwable $e) {
            Log::error('WhatsApp template submission exception: '.$e->getMessage());

            return [
                'ok' => false,
                'status' => 500,
                'body' => ['error' => ['message' => $e->getMessage()]],
            ];
        }
    }

    /**
     * Fetch message templates from Meta WhatsApp Business Management API.
     */
    public function fetchTemplates(string $businessAccountId, int $limit = 100): array
    {
        $url = "https://graph.facebook.com/{$this->apiVersion}/{$businessAccountId}/message_templates";

        try {
            $response = Http::withToken($this->accessToken)
                ->acceptJson()
                ->timeout(20)
                ->get($url, ['limit' => $limit]);

            if ($response->failed()) {
                Log::error('WhatsApp template fetch failed', [
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);
            }

            return [
                'ok' => $response->successful(),
                'status' => $response->status(),
                'body' => $response->json(),
            ];
        } catch (\Throwable $e) {
            Log::error('WhatsApp template fetch exception: '.$e->getMessage());

            return [
                'ok' => false,
                'status' => 500,
                'body' => ['error' => ['message' => $e->getMessage()]],
            ];
        }
    }

    /**
     * Mark an inbound message as read.
     */
    public function markAsRead(string $waMessageId): array
    {
        return $this->post('/messages', [
            'messaging_product' => 'whatsapp',
            'status' => 'read',
            'message_id' => $waMessageId,
        ]);
    }

    /**
     * Resolve a Meta media ID to temporary download URL.
     */
    public function getMediaMeta(string $mediaId): ?array
    {
        $url = "https://graph.facebook.com/{$this->apiVersion}/{$mediaId}";

        $response = Http::withToken($this->accessToken)
            ->withHeaders(['User-Agent' => 'curl/7.68.0'])
            ->timeout(15)
            ->get($url);

        if ($response->failed()) {
            Log::error('WhatsApp media meta lookup failed', [
                'media_id' => $mediaId,
                'response' => $response->json(),
            ]);

            return null;
        }

        return $response->json();
    }

    /**
     * Download the raw bytes for a media URL.
     */
    public function downloadMediaBytes(string $mediaUrl): ?string
    {
        $response = Http::withToken($this->accessToken)
            ->withHeaders(['User-Agent' => 'curl/7.68.0'])
            ->timeout(30)
            ->get($mediaUrl);

        if ($response->failed()) {
            Log::error('WhatsApp media download failed', ['url' => $mediaUrl]);

            return null;
        }

        return $response->body();
    }

    protected function post(string $path, array $payload): array
    {
        $response = Http::withToken($this->accessToken)
            ->acceptJson()
            ->post($this->baseUrl.$path, $payload);

        if ($response->failed()) {
            Log::error('WhatsApp API error', [
                'payload' => $payload,
                'response' => $response->json(),
                'status' => $response->status(),
            ]);
        }

        return [
            'ok' => $response->successful(),
            'body' => $response->json(),
        ];
    }

    /**
     * Normalize number to international format.
     * Automatically ensures standard country code format (e.g. '91' for India).
     * Strips duplicate country code (e.g. 9191... -> 91...).
     */
    public function normalizeNumber(string $number, ?string $countryCode = null): string
    {
        $cleaned = ltrim(preg_replace('/[^0-9]/', '', $number), '0');

        if ($countryCode) {
            $cleanCode = ltrim(preg_replace('/[^0-9]/', '', $countryCode), '0');
            if ($cleanCode && ! str_starts_with($cleaned, $cleanCode)) {
                $cleaned = $cleanCode.$cleaned;
            }

            // If an explicit non-India country code was specified, do not apply Indian 91 normalization
            if ($cleanCode && $cleanCode !== '91') {
                return $cleaned;
            }
        }

        // Strip duplicate 91 (e.g. 9191...) and ensure single 91 prefix for Indian 10-digit mobile
        if (preg_match('/^(?:91)+([6-9]\d{9})$/', $cleaned, $matches)) {
            return '91'.$matches[1];
        }

        // If exactly 10 digits starting with 6-9 and no country code (default India)
        if (strlen($cleaned) === 10 && preg_match('/^[6-9]/', $cleaned) && (! $countryCode || $countryCode === '91')) {
            if (! str_starts_with($cleaned, '91')) {
                return '91'.$cleaned;
            }
        }

        return $cleaned;
    }

    /**
     * Verify Meta WhatsApp Cloud API credentials (Phone Number ID + optional WABA ID).
     *
     * @return array{ok: bool, message: string}
     */
    public static function verifyCredentials(
        ?string $phoneNumberId,
        ?string $accessToken,
        ?string $businessAccountId = null,
        ?string $apiVersion = 'v21.0'
    ): array {
        $phoneNumberId = trim((string) $phoneNumberId);
        $accessToken = trim((string) $accessToken);
        $businessAccountId = trim((string) $businessAccountId);
        $version = preg_match('/^v\d+(\.\d+)?$/', (string) $apiVersion) ? (string) $apiVersion : 'v21.0';

        if ($phoneNumberId === '' || $accessToken === '') {
            return [
                'ok' => false,
                'message' => 'Phone Number ID and Permanent Access Token are required to test the Meta connection.',
            ];
        }

        try {
            $response = Http::withToken($accessToken)
                ->timeout(10)
                ->get("https://graph.facebook.com/{$version}/{$phoneNumberId}", [
                    'fields' => 'id,display_phone_number,verified_name,quality_rating',
                ]);

            if (! $response->successful()) {
                $body = $response->json();
                $error = data_get($body, 'error.error_user_msg')
                    ?: data_get($body, 'error.message')
                    ?: "Meta API returned HTTP {$response->status()}.";

                return [
                    'ok' => false,
                    'message' => $error,
                ];
            }

            $data = $response->json();
            $displayNumber = $data['display_phone_number'] ?? $phoneNumberId;
            $verifiedName = $data['verified_name'] ?? 'Verified';
            $quality = $data['quality_rating'] ?? 'UNKNOWN';

            if ($businessAccountId !== '') {
                $wabaResponse = Http::withToken($accessToken)
                    ->timeout(10)
                    ->get("https://graph.facebook.com/{$version}/{$businessAccountId}", [
                        'fields' => 'id,name',
                    ]);

                if (! $wabaResponse->successful()) {
                    $wabaErr = data_get($wabaResponse->json(), 'error.message') ?: 'Invalid WABA ID.';

                    return [
                        'ok' => false,
                        'message' => "Phone Number ID OK ({$displayNumber}), but WABA check failed: {$wabaErr}",
                    ];
                }
            }

            return [
                'ok' => true,
                'message' => "Connected! Number: {$displayNumber} | Verified Name: {$verifiedName} | Quality: {$quality}",
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Could not reach Meta Graph API: '.$e->getMessage(),
            ];
        }
    }
}
