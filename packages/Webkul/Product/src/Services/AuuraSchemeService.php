<?php

namespace Webkul\Product\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Webkul\Lead\Services\ExternalApiTracker;

class AuuraSchemeService
{
    /**
     * Get the SchemeDetails GraphQL query string from its dedicated file.
     */
    public function getSchemeDetailsQuery(): ?string
    {
        $path = __DIR__.'/../GraphQL/queries/SchemeDetails.graphql';

        return file_exists($path) ? trim(file_get_contents($path)) : null;
    }

    /**
     * Fetch active schemes from Auura Hasura GraphQL.
     */
    public function fetchActiveSchemes(?string $query = null, array $variables = []): array
    {
        $endpoint = $this->getHasuraEndpoint();
        $secret = $this->getHasuraAdminSecret();

        if (empty($endpoint)) {
            Log::warning('[AuuraSchemeService] AUURA_HASURA_ENDPOINT is not configured in .env or environment.');

            return [
                'success' => false,
                'status' => 500,
                'message' => 'AUURA_HASURA_ENDPOINT is not configured in .env',
            ];
        }

        $query = ! empty($query) ? trim($query) : $this->getSchemeDetailsQuery();

        if (empty($query)) {
            Log::warning('[AuuraSchemeService] SchemeDetails.graphql query file is missing or empty.');

            return [
                'success' => false,
                'status' => 500,
                'message' => 'SchemeDetails.graphql query file is missing or empty.',
            ];
        }

        $headers = $this->getGraphQLHeaders($secret);

        $payload = [
            'query' => $query,
        ];

        if (! empty($variables)) {
            $payload['variables'] = $variables;
        }

        try {
            $startTime = microtime(true);
            $response = Http::withHeaders($headers)
                ->withoutRedirecting()
                ->timeout(12)
                ->post($endpoint, $payload);
            $durationMs = (microtime(true) - $startTime) * 1000;

            $status = $response->status();
            $body = $response->body();
            $json = $response->json();

            if (class_exists(ExternalApiTracker::class)) {
                app(ExternalApiTracker::class)->record(
                    'Auura GraphQL Query',
                    'POST',
                    $endpoint,
                    $headers,
                    $payload,
                    $status,
                    $response->headers(),
                    $json ?: substr($body, 0, 1000),
                    $durationMs
                );
            }

            // Detect Cloudflare Zero Trust Access Interception
            if ($status === 302 || str_contains($body, 'cloudflareaccess.com')) {
                return [
                    'success' => false,
                    'status' => $status,
                    'endpoint' => $endpoint,
                    'is_cloudflare' => true,
                    'query' => $query,
                    'message' => 'Cloudflare Zero Trust Access intercepted the server request (HTTP 302). Cloudflare Service Token or direct browser session required.',
                    'raw_response' => substr($body, 0, 2000),
                ];
            }

            if ($status !== 200 || ! empty($json['errors'])) {
                return [
                    'success' => false,
                    'status' => $status,
                    'endpoint' => $endpoint,
                    'query' => $query,
                    'errors' => $json['errors'] ?? null,
                    'message' => ! empty($json['errors']) ? 'GraphQL Error: '.json_encode($json['errors']) : 'HTTP Error '.$status,
                    'raw_response' => substr($body, 0, 2000),
                ];
            }

            $rawSchemes = $json['data']['schemes'] ?? [];
            $totalCount = $json['data']['schemes_aggregate']['aggregate']['count'] ?? count($rawSchemes);
            $mappedSchemes = [];
            $activeExternalIds = [];
            $now = now();
            $hasStatusColumn = Schema::hasColumn('products', 'status');

            foreach ($rawSchemes as $item) {
                if (empty($item['name'])) {
                    continue;
                }

                $externalId = $item['id'] ?? null;
                if ($externalId) {
                    $activeExternalIds[] = $externalId;
                }
                $name = trim($item['name']);
                $partnerName = $item['partner']['organization']['name'] ?? null;
                $chitValue = isset($item['total_chit_value']) ? (float) $item['total_chit_value'] : null;
                $chitType = $item['chit_type'] ?? null;
                $auctionMethod = $item['auction_type'] ?? null;
                $startDate = ! empty($item['start_date']) ? date('Y-m-d', strtotime($item['start_date'])) : null;
                $maxCeiling = (! empty($item['partner']['chit_max']) && is_numeric($item['partner']['chit_max']) && (float) $item['partner']['chit_max'] > 0)
                    ? (float) $item['partner']['chit_max']
                    : null;
                $minCeiling = (! empty($item['partner']['chit_min']) && is_numeric($item['partner']['chit_min']) && (float) $item['partner']['chit_min'] > 0)
                    ? (float) $item['partner']['chit_min']
                    : null;

                $dbData = [
                    'auura_scheme_id' => $externalId,
                    'name' => $name,
                    'partner_name' => $partnerName,
                    'chit_value' => $chitValue,
                    'chit_type' => $chitType,
                    'auction_method' => $auctionMethod,
                    'start_date' => $startDate,
                    'max_ceiling_value' => $maxCeiling,
                    'min_ceiling_value' => $minCeiling,
                    'price' => $chitValue ?? 0,
                    'updated_at' => $now,
                ];

                if ($hasStatusColumn) {
                    $dbData['status'] = 'ACTIVE';
                }

                // Sync into products table uniquely by auura_scheme_id
                $existing = null;
                if ($externalId) {
                    $existing = DB::table('products')->where('auura_scheme_id', $externalId)->first();
                }

                if ($existing) {
                    DB::table('products')->where('id', $existing->id)->update($dbData);
                    $productId = $existing->id;
                } else {
                    $dbData['created_at'] = $now;
                    $productId = DB::table('products')->insertGetId($dbData);
                }

                $mapped = array_merge($dbData, [
                    'id' => $productId,
                ]);

                $mappedSchemes[] = $mapped;
            }

            // Mark any schemes not in the active GraphQL response as INACTIVE so the UI Datagrid only displays ACTIVE schemes
            if ($hasStatusColumn) {
                if (! empty($activeExternalIds)) {
                    DB::table('products')
                        ->where(function ($q) use ($activeExternalIds) {
                            $q->whereNotIn('auura_scheme_id', $activeExternalIds)
                                ->orWhereNull('auura_scheme_id');
                        })
                        ->update(['status' => 'INACTIVE']);
                } else {
                    DB::table('products')->whereNull('auura_scheme_id')->update(['status' => 'INACTIVE']);
                }
            }

            if (! empty($activeExternalIds)) {
                cache()->put('auura_active_scheme_external_ids', $activeExternalIds, 60);
            }

            return [
                'success' => true,
                'status' => 200,
                'endpoint' => $endpoint,
                'query' => $query,
                'count' => count($mappedSchemes),
                'total_count' => $totalCount,
                'schemes' => $mappedSchemes,
                'raw_response' => $json,
            ];
        } catch (\Throwable $e) {
            Log::error('AuuraSchemeService fetchActiveSchemes Exception: '.$e->getMessage());

            return [
                'success' => false,
                'status' => 500,
                'endpoint' => $endpoint,
                'query' => $query,
                'error' => $e->getMessage(),
                'message' => $e->getMessage(),
                'raw_response' => $e->getTraceAsString(),
            ];
        }
    }

    /**
     * Get active scheme external IDs from GraphQL (cached for 60 seconds).
     */
    public function getActiveSchemeExternalIds(bool $forceRefresh = false): array
    {
        if ($forceRefresh) {
            cache()->forget('auura_active_scheme_external_ids');
        }

        return cache()->remember('auura_active_scheme_external_ids', 60, function () {
            $result = $this->fetchActiveSchemes();

            if (! empty($result['schemes'])) {
                $ids = array_values(array_filter(array_column($result['schemes'], 'auura_scheme_id')));
                if (! empty($ids)) {
                    return $ids;
                }
            }

            return DB::table('products')
                ->where('status', 'ACTIVE')
                ->whereNotNull('auura_scheme_id')
                ->pluck('auura_scheme_id')
                ->toArray();
        });
    }

    /**
    /**
     * Get the SchemeFullDetails GraphQL query string from its dedicated file.
     */
    public function getSchemeFullDetailsQuery(): ?string
    {
        $path = __DIR__.'/../GraphQL/queries/SchemeFullDetails.graphql';

        return file_exists($path) ? trim(file_get_contents($path)) : null;
    }

    /**
     * Get the CustomerAssignedSchemes GraphQL query string from its dedicated file.
     */
    public function getCustomerAssignedSchemesQuery(): ?string
    {
        $path = __DIR__.'/../GraphQL/queries/CustomerAssignedSchemes.graphql';

        return file_exists($path) ? trim(file_get_contents($path)) : null;
    }

    /**
     * Fetch complete scheme details including charges, partner, and assignments.
     */
    public function getSchemeFullDetails(string $schemeId): ?array
    {
        $endpoint = $this->getHasuraEndpoint();
        $secret = $this->getHasuraAdminSecret();

        if (empty($endpoint)) {
            return null;
        }

        $query = $this->getSchemeFullDetailsQuery();

        if (empty($query)) {
            return null;
        }

        $headers = $this->getGraphQLHeaders($secret);

        try {
            $response = Http::withHeaders($headers)
                ->timeout(12)
                ->post($endpoint, [
                    'query' => $query,
                    'variables' => ['id' => $schemeId],
                ]);

            if (! $response->successful()) {
                return null;
            }

            $json = $response->json();
            $schemes = $json['data']['schemes'] ?? [];

            return ! empty($schemes[0]) ? $schemes[0] : null;
        } catch (\Throwable $e) {
            Log::error("[AuuraSchemeService] Error fetching scheme details for {$schemeId}: ".$e->getMessage());

            return null;
        }
    }

    /**
     * Fetch schemes assigned to customer(s) in Auura via Hasura GraphQL.
     * Automatically registers/updates the corresponding product in the CRM products table.
     */
    public function fetchCustomerAssignedSchemes(string|array $customerIds): array
    {
        $endpoint = $this->getHasuraEndpoint();
        $secret = $this->getHasuraAdminSecret();

        $ids = array_values(array_filter(array_unique((array) $customerIds)));

        if (empty($endpoint) || empty($ids)) {
            return [];
        }

        $query = $this->getCustomerAssignedSchemesQuery();

        if (empty($query)) {
            Log::error('[AuuraSchemeService] CustomerAssignedSchemes.graphql query file not found.');

            return [];
        }

        $headers = $this->getGraphQLHeaders($secret);

        try {
            $response = Http::withHeaders($headers)
                ->timeout(12)
                ->post($endpoint, [
                    'query' => $query,
                    'variables' => ['customerIds' => $ids],
                ]);

            if (! $response->successful()) {
                Log::warning('[AuuraSchemeService] Failed fetching assigned schemes: HTTP '.$response->status());

                return [];
            }

            $json = $response->json();
            $assignments = $json['data']['scheme_customers'] ?? [];

            if (empty($assignments)) {
                return [];
            }

            $results = [];
            $now = now();

            foreach ($assignments as $item) {
                $scheme = $item['scheme'] ?? null;
                if (! $scheme || empty($scheme['name'])) {
                    continue;
                }

                $externalSchemeId = $scheme['id'] ?? $item['scheme_id'];
                $schemeName = trim($scheme['name']);
                $partnerName = $scheme['partner']['organization']['name'] ?? null;
                $chitValue = isset($scheme['total_chit_value']) ? (float) $scheme['total_chit_value'] : 0.0;
                $chitType = $scheme['chit_type'] ?? null;
                $auctionMethod = $scheme['auction_type'] ?? null;
                $startDate = ! empty($scheme['start_date']) ? date('Y-m-d', strtotime($scheme['start_date'])) : null;
                $maxCeiling = (! empty($scheme['partner']['chit_max']) && is_numeric($scheme['partner']['chit_max']) && (float) $scheme['partner']['chit_max'] > 0)
                    ? (float) $scheme['partner']['chit_max']
                    : null;
                $minCeiling = (! empty($scheme['partner']['chit_min']) && is_numeric($scheme['partner']['chit_min']) && (float) $scheme['partner']['chit_min'] > 0)
                    ? (float) $scheme['partner']['chit_min']
                    : null;

                $dbData = [
                    'auura_scheme_id' => $externalSchemeId,
                    'name' => $schemeName,
                    'partner_name' => $partnerName,
                    'chit_value' => $chitValue,
                    'chit_type' => $chitType,
                    'auction_method' => $auctionMethod,
                    'start_date' => $startDate,
                    'max_ceiling_value' => $maxCeiling,
                    'min_ceiling_value' => $minCeiling,
                    'price' => $chitValue,
                    'updated_at' => $now,
                ];

                $existing = null;
                if ($externalSchemeId) {
                    $existing = DB::table('products')->where('auura_scheme_id', $externalSchemeId)->first();
                }
                if (! $existing) {
                    $existing = DB::table('products')->where('name', $schemeName)->first();
                }

                if ($existing) {
                    DB::table('products')->where('id', $existing->id)->update($dbData);
                    $productId = $existing->id;
                } else {
                    $dbData['created_at'] = $now;
                    $productId = DB::table('products')->insertGetId($dbData);
                }

                $results[] = [
                    'assignment_id' => $item['id'],
                    'customer_id' => $item['customer_id'],
                    'scheme_id' => $externalSchemeId,
                    'scheme_name' => $schemeName,
                    'chit_value' => $chitValue,
                    'product_id' => $productId,
                    'scheme' => $scheme,
                ];
            }

            return $results;
        } catch (\Throwable $e) {
            $targetIds = implode(', ', $ids);
            Log::error("[AuuraSchemeService] Exception fetching assigned schemes for Customer(s) {$targetIds}: ".$e->getMessage());

            return [];
        }
    }

    /**
     * Build HTTP headers for Auura GraphQL and API requests.
     */
    protected function getGraphQLHeaders(?string $secret = null): array
    {
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        if (! empty($secret)) {
            $headers['x-hasura-admin-secret'] = $secret;
        }

        if ($apiKey = config('services.auura.api_key')) {
            $headers['x-api-key'] = $apiKey;
        }

        if ($cfId = config('services.auura.cf_access_client_id')) {
            $headers['CF-Access-Client-Id'] = $cfId;
        }

        if ($cfSecret = config('services.auura.cf_access_client_secret')) {
            $headers['CF-Access-Client-Secret'] = $cfSecret;
        }

        return $headers;
    }

    /**
     * Get the Hasura GraphQL endpoint from configuration.
     */
    public function getHasuraEndpoint(): ?string
    {
        $endpoint = config('services.auura.hasura_endpoint');

        if (! empty($endpoint)) {
            return rtrim($endpoint, '/');
        }

        // Derive from AUURA_API_BASE_URL if configured without hardcoding
        $baseUrl = config('services.auura.base_url');

        if (! empty($baseUrl)) {
            $parsed = parse_url($baseUrl);
            if (! empty($parsed['scheme']) && ! empty($parsed['host'])) {
                return "{$parsed['scheme']}://{$parsed['host']}/web/v1/graphql";
            }
        }

        return null;
    }

    /**
     * Get the Hasura admin secret from configuration.
     */
    public function getHasuraAdminSecret(): ?string
    {
        return config('services.auura.hasura_admin_secret');
    }
}
