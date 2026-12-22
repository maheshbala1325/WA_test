<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class AiTextService
{
    /**
     * Generate a structured JSON response using the configured primary AI provider,
     * automatically falling back to the secondary provider if configured.
     *
     * @param  array<string, mixed>  $geminiSchema
     * @return array{provider: string, model: string, data: array<string, mixed>}
     */
    public function generateJson(
        string $systemPrompt,
        string $userPrompt,
        array $geminiSchema = [],
        float $temperature = 0.4
    ): array {
        $providers = $this->resolveProviderOrder();

        if ($providers === []) {
            throw new RuntimeException('No AI API key is configured. Set GEMINI_API_KEY or GROQ_API_KEY in environment variables.');
        }

        $errors = [];

        foreach ($providers as $provider) {
            try {
                return match ($provider) {
                    'gemini' => $this->callGemini($systemPrompt, $userPrompt, $geminiSchema, $temperature),
                    'groq' => $this->callGroq($systemPrompt, $userPrompt, $temperature),
                    default => throw new RuntimeException("Unsupported AI provider: {$provider}"),
                };
            } catch (Throwable $e) {
                $errors[] = "{$provider}: {$e->getMessage()}";

                Log::warning('AI provider request failed', [
                    'provider' => $provider,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        throw new RuntimeException('AI generation failed across configured providers. '.implode(' | ', $errors));
    }

    /**
     * Generate a short, low-latency plain-text completion preferring Groq first for speed.
     *
     * @return array{provider: string, model: string, text: string}
     */
    public function generateFastText(
        string $systemPrompt,
        string $userPrompt,
        float $temperature = 0.2,
        int $maxTokens = 200,
        int $timeoutSeconds = 5
    ): array {
        $providers = $this->resolveFastProviderOrder();

        if ($providers === []) {
            throw new RuntimeException('No AI API key is configured. Set GEMINI_API_KEY or GROQ_API_KEY in environment variables.');
        }

        $errors = [];

        foreach ($providers as $provider) {
            try {
                $response = match ($provider) {
                    'groq' => $this->postGroq(
                        $systemPrompt,
                        $userPrompt,
                        $temperature,
                        false,
                        $maxTokens,
                        $timeoutSeconds,
                        (string) config('services.ai.groq.fast_model', 'llama-3.1-8b-instant')
                    ),
                    'gemini' => $this->postGemini($systemPrompt, $userPrompt, [], $temperature, false, $maxTokens, $timeoutSeconds),
                    default => throw new RuntimeException("Unsupported AI provider: {$provider}"),
                };

                $text = trim($response['text']);
                if ($text === '') {
                    throw new RuntimeException('Empty completion returned.');
                }

                return [
                    'provider' => $provider,
                    'model' => $response['model'],
                    'text' => $text,
                ];
            } catch (Throwable $e) {
                $errors[] = "{$provider}: {$e->getMessage()}";

                Log::warning('AI fast completion request failed', [
                    'provider' => $provider,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        throw new RuntimeException('AI fast completion failed across configured providers. '.implode(' | ', $errors));
    }

    /**
     * Determine configured providers in priority order (primary, then fallback).
     *
     * @return list<string>
     */
    protected function resolveProviderOrder(): array
    {
        $primary = strtolower(trim((string) config('services.ai.primary', 'gemini')));
        $fallback = strtolower(trim((string) config('services.ai.fallback', 'groq')));

        return $this->filterConfiguredProviders([$primary, $fallback]);
    }

    /**
     * Prefer Groq first for ultra-low-latency inline completions, falling back to configured order.
     *
     * @return list<string>
     */
    protected function resolveFastProviderOrder(): array
    {
        return $this->filterConfiguredProviders(['groq', ...$this->resolveProviderOrder()]);
    }

    /**
     * Filter unique provider names to those with a non-empty API key.
     *
     * @param  list<string>  $candidates
     * @return list<string>
     */
    protected function filterConfiguredProviders(array $candidates): array
    {
        $unique = array_values(array_unique(array_filter($candidates)));

        return array_values(array_filter(
            $unique,
            fn (string $provider): bool => ! empty(config("services.ai.{$provider}.api_key"))
        ));
    }

    /**
     * Call Google Gemini generateContent REST API in JSON mode.
     *
     * @param  array<string, mixed>  $geminiSchema
     * @return array{provider: string, model: string, data: array<string, mixed>}
     */
    protected function callGemini(
        string $systemPrompt,
        string $userPrompt,
        array $geminiSchema,
        float $temperature
    ): array {
        $result = $this->postGemini($systemPrompt, $userPrompt, $geminiSchema, $temperature, true);

        return [
            'provider' => 'gemini',
            'model' => $result['model'],
            'data' => $this->decodeJsonPayload($result['text']),
        ];
    }

    /**
     * Execute Google Gemini generateContent request in JSON or plain-text mode.
     *
     * @param  array<string, mixed>  $geminiSchema
     * @return array{model: string, text: string}
     */
    protected function postGemini(
        string $systemPrompt,
        string $userPrompt,
        array $geminiSchema,
        float $temperature,
        bool $jsonMode,
        ?int $maxOutputTokens = null,
        ?int $timeoutOverride = null
    ): array {
        $apiKey = (string) config('services.ai.gemini.api_key');
        $model = (string) config('services.ai.gemini.model', 'gemini-3.5-flash-lite');
        $baseUrl = rtrim((string) config('services.ai.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $timeout = max(3, $timeoutOverride ?? (int) config('services.ai.timeout', 25));

        $generationConfig = [
            'temperature' => $temperature,
        ];

        if ($jsonMode) {
            $generationConfig['responseMimeType'] = 'application/json';
            if ($geminiSchema !== []) {
                $generationConfig['responseSchema'] = $geminiSchema;
            }
        }

        if ($maxOutputTokens !== null) {
            $generationConfig['maxOutputTokens'] = $maxOutputTokens;
        }

        $response = Http::timeout($timeout)
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->post("{$baseUrl}/models/{$model}:generateContent", [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $userPrompt]],
                    ],
                ],
                'generationConfig' => $generationConfig,
            ]);

        if (! $response->successful()) {
            $msg = data_get($response->json(), 'error.message') ?: "HTTP {$response->status()}";

            throw new RuntimeException($msg);
        }

        return [
            'model' => $model,
            'text' => (string) data_get($response->json(), 'candidates.0.content.parts.0.text', ''),
        ];
    }

    /**
     * Call Groq OpenAI-compatible chat completions REST API in JSON mode.
     *
     * @return array{provider: string, model: string, data: array<string, mixed>}
     */
    protected function callGroq(string $systemPrompt, string $userPrompt, float $temperature): array
    {
        $result = $this->postGroq($systemPrompt, $userPrompt, $temperature, true);

        return [
            'provider' => 'groq',
            'model' => $result['model'],
            'data' => $this->decodeJsonPayload($result['text']),
        ];
    }

    /**
     * Execute Groq chat completions request in JSON or plain-text mode.
     *
     * @return array{model: string, text: string}
     */
    protected function postGroq(
        string $systemPrompt,
        string $userPrompt,
        float $temperature,
        bool $jsonMode,
        ?int $maxTokens = null,
        ?int $timeoutOverride = null,
        ?string $modelOverride = null
    ): array {
        $apiKey = (string) config('services.ai.groq.api_key');
        $model = $modelOverride ?: (string) config('services.ai.groq.model', 'openai/gpt-oss-20b');
        $baseUrl = rtrim((string) config('services.ai.groq.base_url', 'https://api.groq.com/openai/v1'), '/');
        $timeout = max(3, $timeoutOverride ?? (int) config('services.ai.timeout', 25));

        $payload = [
            'model' => $model,
            'temperature' => $temperature,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
        ];

        if (str_contains(strtolower($model), 'gpt-oss')) {
            $payload['reasoning_effort'] = 'low';
        }

        if ($jsonMode) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        if ($maxTokens !== null) {
            $payload['max_tokens'] = $maxTokens;
        }

        $response = Http::timeout($timeout)
            ->withToken($apiKey)
            ->acceptJson()
            ->post("{$baseUrl}/chat/completions", $payload);

        if (! $response->successful()) {
            $msg = data_get($response->json(), 'error.message') ?: "HTTP {$response->status()}";

            throw new RuntimeException($msg);
        }

        return [
            'model' => $model,
            'text' => (string) data_get($response->json(), 'choices.0.message.content', ''),
        ];
    }

    /**
     * Parse JSON text returned by an LLM, stripping optional markdown fences.
     *
     * @return array<string, mixed>
     */
    protected function decodeJsonPayload(string $rawText): array
    {
        $trimmed = trim($rawText);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $trimmed, $matches)) {
            $trimmed = trim($matches[1]);
        }

        $decoded = json_decode($trimmed, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('AI returned an invalid JSON response.');
        }

        return $decoded;
    }
}
