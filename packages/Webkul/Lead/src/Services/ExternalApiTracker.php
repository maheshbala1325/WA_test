<?php

namespace Webkul\Lead\Services;

use Barryvdh\Debugbar\Facades\Debugbar;
use DebugBar\DataCollector\MessagesCollector;
use Illuminate\Support\Facades\Log;

class ExternalApiTracker
{
    /**
     * Recorded external API calls for the current request lifecycle.
     */
    protected array $calls = [];

    /**
     * Mask sensitive header values to prevent secrets from being exposed in logs or inspect output.
     */
    public function sanitizeHeaders(array $headers): array
    {
        $sensitiveKeys = [
            'secret',
            'key',
            'auth',
            'token',
            'password',
        ];
        $sanitized = [];

        foreach ($headers as $key => $value) {
            $lowerKey = strtolower((string) $key);
            $isSensitive = false;

            foreach ($sensitiveKeys as $sensitive) {
                if (str_contains($lowerKey, $sensitive)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $sanitized[$key] = empty($value) ? '[EMPTY / NOT_SET]' : '[SECRET_HIDDEN_FOR_SECURITY]';
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    /**
     * Mask sensitive payload keys if present.
     */
    public function sanitizeData(mixed $data): mixed
    {
        if (! is_array($data)) {
            return $data;
        }

        $sensitiveKeys = ['password', 'secret', 'token', 'access_token', 'api_key', 'api_access_key'];
        $sanitized = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);
            $isSensitive = false;

            foreach ($sensitiveKeys as $sensitive) {
                if (str_contains($lowerKey, $sensitive)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive && is_string($value)) {
                $sanitized[$key] = empty($value) ? '[EMPTY / NOT_SET]' : '[SECRET_HIDDEN_FOR_SECURITY]';
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->sanitizeData($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    /**
     * Sanitize endpoint URLs to restrict domain names and host infrastructure from logs.
     */
    public function sanitizeUrl(string $url): string
    {
        $parsed = parse_url($url);

        if (! empty($parsed['host'])) {
            $path = $parsed['path'] ?? '/';

            if (! empty($parsed['query'])) {
                parse_str($parsed['query'], $queryParams);
                $sanitizedQuery = [];

                foreach ($queryParams as $paramKey => $paramVal) {
                    $lowerKey = strtolower((string) $paramKey);
                    $isSensitive = false;

                    foreach (['secret', 'key', 'auth', 'token', 'password'] as $term) {
                        if (str_contains($lowerKey, $term)) {
                            $isSensitive = true;
                            break;
                        }
                    }

                    $sanitizedQuery[$paramKey] = $isSensitive
                        ? (empty($paramVal) ? '[EMPTY / NOT_SET]' : '[SECRET_HIDDEN_FOR_SECURITY]')
                        : $paramVal;
                }

                $path .= '?'.http_build_query($sanitizedQuery);
            }

            $prefix = str_contains(strtolower($parsed['host']), 'auura') ? '[AUURA_ENDPOINT]' : '[EXTERNAL_ENDPOINT]';

            return $prefix.$path;
        }

        return $url;
    }

    /**
     * Record an external API transaction and broadcast to Debugbar and logs.
     */
    public function record(
        string $serviceName,
        string $method,
        string $url,
        array $requestHeaders,
        mixed $payload,
        int $statusCode,
        array $responseHeaders,
        mixed $responseBody,
        float $durationMs = 0
    ): array {
        $sanitizedRequestHeaders = $this->sanitizeHeaders($requestHeaders);
        $sanitizedPayload = $this->sanitizeData($payload);
        $sanitizedUrl = $this->sanitizeUrl($url);

        $entry = [
            'service' => $serviceName,
            'method' => strtoupper($method),
            'url' => $sanitizedUrl,
            'request_headers' => $sanitizedRequestHeaders,
            'payload' => $sanitizedPayload,
            'status_code' => $statusCode,
            'response_headers' => $responseHeaders,
            'response_body' => $responseBody,
            'duration_ms' => round($durationMs, 2),
            'timestamp' => now()->toIso8601String(),
        ];

        $this->calls[] = $entry;

        // 1. Dedicated Auura API collector tab in Debugbar
        if (class_exists(Debugbar::class) && app()->bound('debugbar')) {
            $debugbar = app('debugbar');

            if (! $debugbar->hasCollector('auura_api')) {
                $debugbar->addCollector(new MessagesCollector('auura_api'));
            }

            $collector = $debugbar->getCollector('auura_api');
            $statusLabel = $statusCode >= 200 && $statusCode < 300 ? 'info' : 'error';

            $collector->addMessage([
                'Transaction' => "{$entry['method']} {$entry['url']} [{$statusCode}]",
                'Service' => $serviceName,
                'Duration' => "{$entry['duration_ms']} ms",
                'Request Headers' => $sanitizedRequestHeaders,
                'Request Payload' => $sanitizedPayload,
                'Response Status' => $statusCode,
                'Response Headers' => $responseHeaders,
                'Response Body' => $responseBody,
            ], $statusLabel);

            // Also push to standard Messages collector for direct visibility
            Debugbar::addMessage([
                'Transaction' => "{$entry['method']} {$entry['url']} [{$statusCode}]",
                'Service' => $serviceName,
                'Duration' => "{$entry['duration_ms']} ms",
                'Headers' => $sanitizedRequestHeaders,
                'Payload' => $sanitizedPayload,
                'Status' => $statusCode,
                'Response' => $responseBody,
            ], 'Auura API');
        }

        // 2. Streamlined Monolog log entry with sensitive credentials excluded from disk logs
        $logMethod = $statusCode >= 400 ? 'error' : 'info';

        $diskSafeHeaders = array_filter(
            $sanitizedRequestHeaders,
            function ($key) {
                $lower = strtolower((string) $key);
                foreach (['secret', 'key', 'auth', 'token'] as $term) {
                    if (str_contains($lower, $term)) {
                        return false;
                    }
                }

                return true;
            },
            ARRAY_FILTER_USE_KEY
        );

        Log::$logMethod("[Auura API Tracker] {$serviceName}: {$entry['method']} {$sanitizedUrl} (HTTP {$statusCode}) in {$entry['duration_ms']}ms", [
            'service' => $serviceName,
            'url' => $sanitizedUrl,
            'headers' => $diskSafeHeaders,
            'payload' => $sanitizedPayload,
            'status_code' => $statusCode,
            'response' => $responseBody,
        ]);

        return $entry;
    }

    /**
     * Retrieve all recorded calls for this request.
     */
    public function getCalls(): array
    {
        return $this->calls;
    }

    /**
     * Retrieve the most recent recorded call.
     */
    public function getLastCall(): ?array
    {
        return ! empty($this->calls) ? end($this->calls) : null;
    }

    /**
     * Clear recorded calls.
     */
    public function clear(): void
    {
        $this->calls = [];
    }
}
