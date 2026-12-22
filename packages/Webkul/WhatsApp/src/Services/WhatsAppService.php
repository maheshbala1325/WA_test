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
     *
     * @param  array<int|string, string|null>  $bodyExamples
     * @param  array<string, mixed>  $options
     */
    public function submitTemplate(
        string $businessAccountId,
        string $name,
        string $language,
        string $category,
        string $body,
        array $bodyExamples = [],
        array $options = []
    ): array {
        $url = "https://graph.facebook.com/{$this->apiVersion}/{$businessAccountId}/message_templates";

        $variableType = strtolower(trim((string) ($options['variable_type'] ?? 'number'))) === 'name'
            ? 'name'
            : 'number';

        $components = $this->buildSubmitTemplateComponents($body, $bodyExamples, $options, $variableType);

        $payload = [
            'name' => $name,
            'language' => $language,
            'category' => $category,
            'components' => $components,
        ];

        if ($variableType === 'name') {
            $payload['parameter_format'] = 'NAMED';
        }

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
                'submitted_components' => $components,
            ];
        } catch (\Throwable $e) {
            Log::error('WhatsApp template submission exception: '.$e->getMessage());

            return [
                'ok' => false,
                'status' => 500,
                'body' => ['error' => ['message' => $e->getMessage()]],
                'submitted_components' => $components,
            ];
        }
    }

    /**
     * Upload a sample header media file using Meta's Resumable Upload API to get a header_handle.
     *
     * @return array{ok: bool, handle?: string, message?: string}
     */
    public function uploadTemplateHeaderMedia(string $filePath, string $mimeType, int $fileSize, ?string $fileName = null): array
    {
        if (! file_exists($filePath) || $fileSize <= 0) {
            return [
                'ok' => false,
                'message' => 'Selected header media file could not be read.',
            ];
        }

        $appId = $this->resolveMetaAppId();

        if (! $appId) {
            return [
                'ok' => false,
                'message' => 'WHATSAPP_APP_ID is required to upload sample media headers for templates. Add WHATSAPP_APP_ID to your environment settings.',
            ];
        }

        try {
            $sessionQuery = http_build_query([
                'file_name' => $fileName ?: basename($filePath),
                'file_length' => $fileSize,
                'file_type' => $mimeType,
            ]);

            $sessionResponse = Http::withToken($this->accessToken)
                ->acceptJson()
                ->timeout(20)
                ->post("https://graph.facebook.com/{$this->apiVersion}/{$appId}/uploads?{$sessionQuery}");

            if (! $sessionResponse->successful() || empty($sessionResponse->json('id'))) {
                $msg = data_get($sessionResponse->json(), 'error.error_user_msg')
                    ?: data_get($sessionResponse->json(), 'error.message')
                    ?: 'Failed to start Meta resumable upload session.';

                return ['ok' => false, 'message' => $msg];
            }

            $uploadSessionId = (string) $sessionResponse->json('id');
            $binary = file_get_contents($filePath);

            if ($binary === false) {
                return ['ok' => false, 'message' => 'Unable to read uploaded file contents.'];
            }

            $uploadResponse = Http::withHeaders([
                'Authorization' => 'OAuth '.$this->accessToken,
                'file_offset' => '0',
            ])
                ->withBody($binary, $mimeType)
                ->timeout(45)
                ->post("https://graph.facebook.com/{$this->apiVersion}/{$uploadSessionId}");

            $handle = (string) $uploadResponse->json('h', '');

            if (! $uploadResponse->successful() || $handle === '') {
                $msg = data_get($uploadResponse->json(), 'error.error_user_msg')
                    ?: data_get($uploadResponse->json(), 'error.message')
                    ?: 'Failed to finalize Meta template media upload.';

                return ['ok' => false, 'message' => $msg];
            }

            return [
                'ok' => true,
                'handle' => $handle,
            ];
        } catch (\Throwable $e) {
            Log::error('WhatsApp template header media upload exception: '.$e->getMessage());

            return [
                'ok' => false,
                'message' => 'Meta media upload failed: '.$e->getMessage(),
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
                ->get($url, [
                    'limit' => $limit,
                    'fields' => 'id,name,language,category,status,rejected_reason,components',
                ]);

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

    /**
     * Resolve ordered sample values for numbered {{1}}, {{2}}, ... placeholders in a template body.
     *
     * @param  array<int|string, string|null>  $bodyExamples
     * @return list<string>
     */
    public function resolveBodyExampleValues(string $body, array $bodyExamples = []): array
    {
        if (! preg_match_all('/\{\{(\d+)\}\}/', $body, $matches) || empty($matches[1])) {
            return [];
        }

        $indices = array_values(array_unique(array_map('intval', $matches[1])));
        sort($indices);

        $isList = array_is_list($bodyExamples);
        $resolved = [];

        foreach ($indices as $pos => $index) {
            $candidate = $isList
                ? ($bodyExamples[$index - 1] ?? ($bodyExamples[$pos] ?? null))
                : ($bodyExamples["{{{$index}}}"] ?? $bodyExamples[$index] ?? $bodyExamples[(string) $index] ?? null);

            $value = trim((string) $candidate);

            if ($value === '') {
                $value = $index === 1 ? 'John' : "Sample {$index}";
            }

            $resolved[] = $value;
        }

        return $resolved;
    }

    /**
     * Build Meta template components payload from body, examples, header, footer, and buttons.
     *
     * @param  array<int|string, string|null>  $bodyExamples
     * @param  array<string, mixed>  $options
     * @return list<array<string, mixed>>
     */
    public function buildSubmitTemplateComponents(
        string $body,
        array $bodyExamples = [],
        array $options = [],
        string $variableType = 'number'
    ): array {
        $components = [];

        $headerComponent = $this->buildHeaderSubmitComponent($options, $variableType);
        if ($headerComponent !== null) {
            $components[] = $headerComponent;
        }

        $components[] = $this->buildBodySubmitComponent($body, $bodyExamples, $variableType);

        $footerText = trim((string) ($options['footer_text'] ?? ''));
        if ($footerText !== '') {
            $components[] = [
                'type' => 'FOOTER',
                'text' => $footerText,
            ];
        }

        $buttonsComponent = $this->buildButtonsSubmitComponent($options['buttons'] ?? []);
        if ($buttonsComponent !== null) {
            $components[] = $buttonsComponent;
        }

        return $components;
    }

    /**
     * Build the HEADER component for template submission when configured.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>|null
     */
    protected function buildHeaderSubmitComponent(array $options, string $variableType): ?array
    {
        $headerType = strtoupper(trim((string) ($options['header_type'] ?? 'NONE')));

        if ($headerType === 'TEXT') {
            $headerText = trim((string) ($options['header_text'] ?? ''));

            if ($headerText === '') {
                return null;
            }

            $component = [
                'type' => 'HEADER',
                'format' => 'TEXT',
                'text' => $headerText,
            ];

            $headerSample = trim((string) ($options['header_sample'] ?? ''));

            if ($variableType === 'name') {
                if (preg_match('/\{\{([a-z][a-z0-9_]*)\}\}/', $headerText, $match)) {
                    $component['example'] = [
                        'header_text_named_params' => [[
                            'param_name' => $match[1],
                            'example' => $headerSample !== '' ? $headerSample : 'John',
                        ]],
                    ];
                }
            } elseif (preg_match('/\{\{\d+\}\}/', $headerText)) {
                $component['example'] = [
                    'header_text' => [$headerSample !== '' ? $headerSample : 'John'],
                ];
            }

            return $component;
        }

        if (in_array($headerType, ['IMAGE', 'VIDEO', 'DOCUMENT'], true)) {
            $handle = trim((string) ($options['header_media_handle'] ?? ''));

            if ($handle === '') {
                return null;
            }

            return [
                'type' => 'HEADER',
                'format' => $headerType,
                'example' => [
                    'header_handle' => [$handle],
                ],
            ];
        }

        return null;
    }

    /**
     * Build the BODY component for template submission with positional or named examples.
     *
     * @param  array<int|string, string|null>  $bodyExamples
     * @return array<string, mixed>
     */
    protected function buildBodySubmitComponent(string $body, array $bodyExamples, string $variableType): array
    {
        $component = [
            'type' => 'BODY',
            'text' => $body,
        ];

        if ($variableType === 'name') {
            if (preg_match_all('/\{\{([a-z][a-z0-9_]*)\}\}/', $body, $matches) && ! empty($matches[1])) {
                $names = array_values(array_unique($matches[1]));
                $namedParams = [];

                foreach ($names as $pos => $paramName) {
                    $candidate = $bodyExamples["{{{$paramName}}}"]
                        ?? $bodyExamples[$paramName]
                        ?? (array_is_list($bodyExamples) ? ($bodyExamples[$pos] ?? null) : null);

                    $sample = trim((string) $candidate);
                    if ($sample === '') {
                        $sample = $pos === 0 ? 'John' : 'Sample '.($pos + 1);
                    }

                    $namedParams[] = [
                        'param_name' => $paramName,
                        'example' => $sample,
                    ];
                }

                $component['example'] = [
                    'body_text_named_params' => $namedParams,
                ];
            }

            return $component;
        }

        $exampleValues = $this->resolveBodyExampleValues($body, $bodyExamples);
        if ($exampleValues !== []) {
            $component['example'] = [
                'body_text' => [$exampleValues],
            ];
        }

        return $component;
    }

    /**
     * Build the BUTTONS component for template submission when buttons are provided.
     *
     * @param  mixed  $buttons
     * @return array<string, mixed>|null
     */
    protected function buildButtonsSubmitComponent(mixed $buttons): ?array
    {
        if (! is_array($buttons) || empty($buttons)) {
            return null;
        }

        $built = [];

        foreach ($buttons as $button) {
            if (! is_array($button)) {
                continue;
            }

            $type = strtoupper(trim((string) ($button['type'] ?? '')));
            $text = trim((string) ($button['text'] ?? ''));

            if ($type === 'QUICK_REPLY' && $text !== '') {
                $built[] = [
                    'type' => 'QUICK_REPLY',
                    'text' => $text,
                ];
            } elseif ($type === 'URL' && $text !== '') {
                $url = trim((string) ($button['url'] ?? ''));
                if ($url === '') {
                    continue;
                }

                $entry = [
                    'type' => 'URL',
                    'text' => $text,
                    'url' => $url,
                ];

                if (preg_match('/\{\{[^}]+\}\}/', $url)) {
                    $exampleUrl = trim((string) ($button['example'] ?? ''));
                    $entry['example'] = [
                        $exampleUrl !== '' ? $exampleUrl : preg_replace('/\{\{[^}]+\}\}/', 'sample', $url),
                    ];
                }

                $built[] = $entry;
            } elseif ($type === 'PHONE_NUMBER' && $text !== '') {
                $phone = trim((string) ($button['phone_number'] ?? ''));
                if ($phone === '') {
                    continue;
                }

                $built[] = [
                    'type' => 'PHONE_NUMBER',
                    'text' => $text,
                    'phone_number' => $phone,
                ];
            } elseif ($type === 'COPY_CODE') {
                $code = trim((string) ($button['example'] ?? ''));
                $built[] = [
                    'type' => 'COPY_CODE',
                    'example' => $code !== '' ? $code : 'SAVE10',
                ];
            }

            if (count($built) >= 10) {
                break;
            }
        }

        return $built === [] ? null : [
            'type' => 'BUTTONS',
            'buttons' => $built,
        ];
    }

    /**
     * Resolve Meta App ID from config or Graph API /app endpoint.
     */
    protected function resolveMetaAppId(): ?string
    {
        $configured = trim((string) (config('whatsapp.app_id') ?: env('WHATSAPP_APP_ID', '')));

        if ($configured !== '') {
            return $configured;
        }

        try {
            $response = Http::withToken($this->accessToken)
                ->acceptJson()
                ->timeout(10)
                ->get("https://graph.facebook.com/{$this->apiVersion}/app", [
                    'fields' => 'id',
                ]);

            $appId = trim((string) $response->json('id', ''));

            return $appId !== '' ? $appId : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Translate raw Meta Cloud API error codes/messages into concise, user-friendly text.
     */
    public static function formatFriendlyError(?string $rawError): ?string
    {
        $raw = trim((string) ($rawError ?? ''));
        if ($raw === '') {
            return null;
        }

        $lower = strtolower($raw);

        if (str_contains($raw, '131030') || str_contains($lower, 'allowed list')) {
            return 'Number not in WhatsApp test allowed list';
        }
        if (str_contains($raw, '131026') || str_contains($lower, 'undeliverable')) {
            return 'Number not on WhatsApp or unreachable';
        }
        if (str_contains($raw, '131047') || str_contains($lower, 're-engagement')) {
            return '24-hour customer reply window expired';
        }
        if (str_contains($raw, '132000') || str_contains($raw, '131051') || str_contains($lower, 'parameter')) {
            return 'Template variables mismatch';
        }
        if (str_contains($raw, '132001') || str_contains($lower, 'translation')) {
            return 'Template not approved or language mismatch';
        }
        if (str_contains($raw, '131049') || str_contains($lower, 'healthy ecosystem')) {
            return 'Blocked by WhatsApp message frequency limit';
        }
        if (str_contains($raw, '130429') || str_contains($raw, '131056') || str_contains($lower, 'rate limit')) {
            return 'Sending rate limit reached — try again shortly';
        }
        if (str_contains($raw, '190') || str_contains($lower, 'access token') || str_contains($lower, 'not configured')) {
            return 'WhatsApp API credentials invalid or expired';
        }

        $cleaned = trim((string) preg_replace('/^\(#?\d+\)\s*/', '', $raw));

        return $cleaned !== '' ? $cleaned : 'Delivery failed by WhatsApp';
    }
}
