<?php

namespace Webkul\Lead\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Attribute\Repositories\AttributeValueRepository;
use Webkul\Attribute\Traits\CustomAttribute;
use Webkul\Lead\Contracts\Lead;

class AuuraPartnerService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected ActivityRepository $activityRepository,
        protected AttributeValueRepository $attributeValueRepository
    ) {}

    /**
     * Create partner in Auura when a lead is marked as Won in the Partner pipeline.
     */
    public function createPartnerInAuura(Lead $lead): ?string
    {
        if (! $lead->relationLoaded('pipeline') || ! $lead->relationLoaded('stage')) {
            $lead->load(['pipeline', 'stage', 'type', 'person', 'source']);
        }

        // 1. Pipeline check: strictly restricted to Partner pipeline leads
        $pipelineName = strtolower($lead->pipeline?->name ?? '');
        $stageName = strtolower($lead->stage?->name ?? '');
        $leadTypeName = strtolower($lead->type?->name ?? '');
        $isPartnerPipeline = str_contains($pipelineName, 'partner')
            || in_array((int) $lead->lead_pipeline_id, [7, 26, 161], true)
            || str_contains($leadTypeName, 'partner')
            || str_contains($stageName, 'onboard')
            || str_contains($stageName, 'onborad');

        if (! $isPartnerPipeline) {
            Log::info("[Auura Partner Creation] Skipping Lead #{$lead->id} - pipeline '{$lead->pipeline?->name}' is not Partner pipeline.");

            return null;
        }

        // 2. Idempotency: Skip if lead has already completed Auura partner creation
        $existingPartnerId = $this->getAuuraPartnerId($lead);
        if ($existingPartnerId) {
            Log::info("[Auura Partner Creation] Lead #{$lead->id} has already been created in Auura ({$existingPartnerId}). Skipping.");

            return $existingPartnerId;
        }

        $person = $lead->person;

        // 3. Extract required fields: Organization Name, Email, and Phone
        $partnerAgencyName = $this->getLeadAttributeValue($lead, 'partner_agency_name');
        $email = $this->extractCleanEmail($person);
        $phone = $this->extractCleanPhone($person);
        $emailFallbackName = $email ? ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $email)[0])) : 'Partner Agency';

        $isWhatsAppLead = ($lead->source?->name === 'WhatsApp' || $lead->source?->name === 'WhatsApp Inbound')
            || str_starts_with((string) $lead->title, 'WhatsApp Lead - ');

        $isEmailSource = strtolower($lead->source?->name ?? '') === 'email'
            || preg_match('/^(re|fwd):\s*/i', (string) ($lead->title ?? ''));

        $isSubjectOrBody = function (?string $name) use ($lead, $isEmailSource): bool {
            if (empty($name)) {
                return true;
            }
            if (preg_match('/^(re|fwd):\s*/i', $name)) {
                return true;
            }
            if ($isEmailSource) {
                $clean = strtolower(trim($name));
                // 1. Never use the email subject (lead title)
                if (! empty($lead->title) && ($clean === strtolower(trim($lead->title)) || str_starts_with(strtolower(trim($lead->title)), $clean))) {
                    return true;
                }
                // 2. Never use the email body (lead description)
                $desc = strtolower(trim((string) ($lead->description ?? '')));
                if (! empty($desc) && ($clean === $desc || (strlen($clean) > 3 && strlen($desc) < 200 && str_contains($desc, $clean)))) {
                    return true;
                }
            }

            return false;
        };

        if ($isWhatsAppLead) {
            $cleanTitle = trim(preg_replace('/^WhatsApp Lead\s*-\s*/i', '', (string) $lead->title));
            $cleanOrgName = $person?->organization?->name ? trim(preg_replace('/^WhatsApp Lead\s*-\s*/i', '', (string) $person->organization->name)) : null;
            $cleanAgencyName = $partnerAgencyName ? trim(preg_replace('/^WhatsApp Lead\s*-\s*/i', '', (string) $partnerAgencyName)) : null;

            $orgName = trim((string) (
                $cleanAgencyName
                    ?: ($cleanOrgName
                        ?: ($person?->name ?: ($cleanTitle ?: $emailFallbackName)))
            ));
        } elseif ($isEmailSource) {
            $orgName = trim((string) (
                (! empty($partnerAgencyName) && ! $isSubjectOrBody($partnerAgencyName) ? $partnerAgencyName : null)
                    ?: ((! empty($person?->organization?->name) && ! $isSubjectOrBody($person->organization->name) ? $person->organization->name : null)
                        ?: ((! empty($person?->name) && ! $isSubjectOrBody($person->name) ? $person->name : null)
                            ?: $emailFallbackName))
            ));
        } else {
            $orgName = trim((string) (
                $partnerAgencyName
                    ?: ($person?->organization?->name
                        ?: ($lead->title && $lead->title !== 'New Lead' ? $lead->title : ($person?->name ?: $emailFallbackName)))
            ));
        }

        if (empty($orgName)) {
            Log::warning("[Auura Partner Creation] Lead #{$lead->id} has no valid organization / partner name. Skipping.");
            $this->logActivityNote($lead, 'Auura Partner Creation Skipped', 'Partner onboarding to Auura skipped: Organization / Partner Name is required.');

            return null;
        }

        if (empty($email) || empty($phone)) {
            Log::warning("[Auura Partner Creation] Lead #{$lead->id} missing valid email or phone for onboarding. Skipping.", ['email' => $email, 'phone' => $phone]);
            $this->logActivityNote($lead, 'Auura Partner Creation Skipped', 'Partner onboarding to Auura skipped: Email and mobile no required for onboarding.');

            return null;
        }

        // 4. Extract optional organization details
        $rawAddress = $this->getLeadAttributeValue($lead, 'partner_address') ?: ($person?->organization?->address['address'] ?? null);
        $cityPincodeRaw = $this->getLeadAttributeValue($lead, 'city_pincode') ?: ($rawAddress ?: null);
        $location = $this->extractCityPincode($cityPincodeRaw);
        $gstNumber = $this->getLeadAttributeValue($lead, 'licensing_registration') ?: ($this->getLeadAttributeValue($lead, 'gst_number') ?: null);
        $cinNumber = $this->getLeadAttributeValue($lead, 'corporation_identification_number') ?: ($this->getLeadAttributeValue($lead, 'cin') ?: null);
        $yearOfInc = $this->getLeadAttributeValue($lead, 'year_of_incorporation');

        $organization = array_filter([
            'name' => substr($orgName, 0, 150),
            'email' => strtolower($email),
            'phone' => $phone ? (str_starts_with($phone, '+') ? $phone : "+91{$phone}") : null,
            'website' => $person?->organization?->website ?? null,
            'gstNumber' => $gstNumber,
            'corporationIdentificationNumber' => $cinNumber,
            'yearOfIncorporation' => ! empty($yearOfInc) && is_numeric($yearOfInc) ? (int) $yearOfInc : null,
            'address' => $rawAddress ?: $location['address'],
            'state' => null,
            'city' => $location['city'],
            'pincode' => $location['pincode'],
        ], fn ($val) => ! is_null($val) && $val !== '');

        // 5. Extract partner business fields
        $branchCount = null;
        $branchesRaw = $this->getLeadAttributeValue($lead, 'partner_branches');
        if (! is_null($branchesRaw) && $branchesRaw !== '' && is_numeric($branchesRaw) && (int) $branchesRaw >= 0) {
            $branchCount = (int) $branchesRaw;
        }

        $establishedYear = null;
        $yosRaw = $this->getLeadAttributeValue($lead, 'partner_years_of_service');
        if (! empty($yosRaw)) {
            $yos = trim((string) $yosRaw);
            if (preg_match('/^(19|20)\d{2}$/', $yos)) {
                $establishedYear = (int) $yos;
            } elseif (is_numeric($yos) && (int) $yos > 0) {
                $establishedYear = (int) (now()->year - (int) $yos);
            }
        }

        $customerCount = null;
        $custCountRaw = $this->getLeadAttributeValue($lead, 'customer_count') ?: $this->getLeadAttributeValue($lead, 'partner_customer_count');
        if (! is_null($custCountRaw) && $custCountRaw !== '' && is_numeric($custCountRaw) && (int) $custCountRaw >= 0) {
            $customerCount = (int) $custCountRaw;
        }

        $minChitCeiling = null;
        $minCeilingRaw = $this->getLeadAttributeValue($lead, 'minimum_chit_ceiling') ?: $this->getLeadAttributeValue($lead, 'min_chit_ceiling');
        if (! is_null($minCeilingRaw) && $minCeilingRaw !== '' && is_numeric($minCeilingRaw)) {
            $minChitCeiling = round((float) $minCeilingRaw, 2);
        }

        $maxChitCeiling = null;
        $maxCeilingRaw = $this->getLeadAttributeValue($lead, 'maximum_chit_ceiling') ?: $this->getLeadAttributeValue($lead, 'max_chit_ceiling');
        if (! is_null($maxCeilingRaw) && $maxCeilingRaw !== '' && is_numeric($maxCeilingRaw)) {
            $maxChitCeiling = round((float) $maxCeilingRaw, 2);
        }

        $serviceChargeConfigId = $this->getLeadAttributeValue($lead, 'service_charge_config_id');
        $prizeDays = $this->getLeadAttributeValue($lead, 'prize_days');
        $commissionDays = $this->getLeadAttributeValue($lead, 'commission_days');

        $payload = array_filter([
            'organization' => $organization,
            'establishedYear' => $establishedYear,
            'customerCount' => $customerCount,
            'branchCount' => $branchCount,
            'minimumChitCeiling' => $minChitCeiling,
            'maximumChitCeiling' => $maxChitCeiling,
            'serviceChargeConfigId' => ! empty($serviceChargeConfigId) ? (string) $serviceChargeConfigId : null,
            'prizeDays' => ! is_null($prizeDays) && is_numeric($prizeDays) ? (int) $prizeDays : null,
            'commissionDays' => ! is_null($commissionDays) && is_numeric($commissionDays) ? (int) $commissionDays : null,
        ], fn ($val) => ! is_null($val));

        $baseUrl = $this->getBaseUrl();

        if (empty($baseUrl)) {
            Log::warning('[Auura Partner Creation] AUURA_API_BASE_URL is not configured in .env. Skipping.');
            $this->logActivityNote($lead, 'Auura Partner Creation Skipped', 'Partner onboarding to Auura skipped: AUURA_API_BASE_URL is not configured in .env.');

            return null;
        }

        $endpoint = "{$baseUrl}/partners";

        try {
            $headers = $this->getAuuraHeaders();

            $startTime = microtime(true);
            $response = Http::withHeaders($headers)->timeout(15)->post($endpoint, $payload);
            $durationMs = (microtime(true) - $startTime) * 1000;

            $status = $response->status();
            $body = $response->json();
            $rawBody = $response->body();

            app(ExternalApiTracker::class)->record(
                'Auura Partner Creation',
                'POST',
                $endpoint,
                $headers,
                $payload,
                $status,
                $response->headers(),
                $body ?: $rawBody,
                $durationMs
            );

            // 1. Success (200 / 201 Created)
            $partnerId = $body['partnerId'] ?? $body['data']['partnerId'] ?? $body['data']['id'] ?? $body['partner']['id'] ?? null;
            if (($status === 200 || $status === 201) && ! empty($partnerId)) {
                Log::info("[Auura Partner Creation] Successfully created Partner in Auura for Lead #{$lead->id}", [
                    'partner_id' => $partnerId,
                ]);

                // Save to lead attribute_values repository (EAV safe)
                $this->attributeValueRepository->save([
                    'entity_id' => $lead->id,
                    'entity_type' => 'leads',
                    'existing_partner_id' => $partnerId,
                ]);

                // Update person contact_code if appropriate
                if ($person && (empty($person->contact_code) || str_starts_with($person->contact_code, 'P_') || str_starts_with($person->contact_code, 'PARTNER_'))) {
                    $person->update(['contact_code' => $partnerId]);
                }

                $comment = "Partner successfully created in Auura with ID: {$partnerId} (Status: IN_PROGRESS).";
                if (! empty($orgName)) {
                    $comment .= " Organization: {$orgName}.";
                }
                $this->logActivityNote($lead, 'Auura Partner Created', $comment);

                return $partnerId;
            }

            // 2. Duplicate partner (409 Conflict)
            if ($status === 409) {
                $conflictMsg = $body['message'] ?? 'Partner already exists in Auura';
                $conflictingField = $body['conflictingField'] ?? null;
                Log::notice("[Auura Partner Creation] Partner conflict for Lead #{$lead->id}", ['response' => $body]);

                // Gracefully resolve existing partner ID from Auura via Hasura GraphQL query
                $existingPartnerId = $this->findExistingAuuraPartnerId($email, $phone);
                if ($existingPartnerId) {
                    $this->attributeValueRepository->save([
                        'entity_id' => $lead->id,
                        'entity_type' => 'leads',
                        'existing_partner_id' => $existingPartnerId,
                    ]);

                    if ($person && (empty($person->contact_code) || str_starts_with($person->contact_code, 'P_') || str_starts_with($person->contact_code, 'PARTNER_'))) {
                        $person->update(['contact_code' => $existingPartnerId]);
                    }

                    $comment = "Partner already registered in Auura Application; successfully linked with ID: {$existingPartnerId}.";
                    if (! empty($orgName)) {
                        $comment .= " Organization: {$orgName}.";
                    }
                    $this->logActivityNote($lead, 'Auura Partner Created', $comment);

                    return $existingPartnerId;
                }

                // If conflict is due to organization/partner name collision, disambiguate name and retry partner creation
                $isNameConflict = $conflictingField === 'name' || stripos((string) $conflictMsg, 'name') !== false;
                if ($isNameConflict) {
                    $emailUserPart = $email ? ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $email)[0])) : "Lead #{$lead->id}";
                    $disambiguatedName = substr("{$orgName} ({$emailUserPart})", 0, 150);
                    if ($disambiguatedName === $orgName) {
                        $disambiguatedName = substr("{$orgName} #{$lead->id}", 0, 150);
                    }

                    Log::info("[Auura Partner Creation] Retrying partner creation with disambiguated organization name: '{$disambiguatedName}' for Lead #{$lead->id}");

                    $retryPayload = $payload;
                    $retryPayload['organization']['name'] = $disambiguatedName;

                    $retryStartTime = microtime(true);
                    $retryResponse = Http::withHeaders($headers)
                        ->withoutRedirecting()
                        ->timeout(15)
                        ->post($endpoint, $retryPayload);
                    $retryDurationMs = (int) round((microtime(true) - $retryStartTime) * 1000);
                    $retryStatus = $retryResponse->status();
                    $retryBody = $retryResponse->json() ?? [];

                    app(ExternalApiTracker::class)->record(
                        'Auura Partner Creation (Disambiguated Name Retry)',
                        'POST',
                        $endpoint,
                        $headers,
                        $retryPayload,
                        $retryStatus,
                        $retryResponse->headers(),
                        $retryBody ?: $retryResponse->body(),
                        $retryDurationMs
                    );

                    $retryPartnerId = $retryBody['partnerId'] ?? $retryBody['data']['partnerId'] ?? $retryBody['data']['id'] ?? $retryBody['partner']['id'] ?? null;
                    if (($retryStatus === 200 || $retryStatus === 201) && ! empty($retryPartnerId)) {
                        Log::info("[Auura Partner Creation] Successfully created Partner on retry for Lead #{$lead->id}", [
                            'partner_id' => $retryPartnerId,
                            'organization' => $disambiguatedName,
                        ]);

                        $this->attributeValueRepository->save([
                            'entity_id' => $lead->id,
                            'entity_type' => 'leads',
                            'existing_partner_id' => $retryPartnerId,
                            'partner_agency_name' => $disambiguatedName,
                        ]);

                        if ($person && (empty($person->contact_code) || str_starts_with($person->contact_code, 'P_') || str_starts_with($person->contact_code, 'PARTNER_'))) {
                            $person->update(['contact_code' => $retryPartnerId]);
                        }

                        $comment = "Partner successfully created in Auura with ID: {$retryPartnerId} (Status: IN_PROGRESS). Organization: {$disambiguatedName}.";
                        $this->logActivityNote($lead, 'Auura Partner Created', $comment);

                        return $retryPartnerId;
                    }
                }

                $this->logActivityNote($lead, 'Auura Partner Notice', "Partner conflict in Auura : {$conflictMsg}");

                return null;
            }

            // 3. Other API responses
            $errorMsg = is_array($body['message'] ?? null) ? implode(', ', $body['message']) : ($body['message'] ?? "HTTP error {$status}");
            Log::error("[Auura Partner Creation] API error for Lead #{$lead->id}", [
                'status' => $status,
                'message' => $errorMsg,
                'response_body' => $body ?: $rawBody,
            ]);
            $this->logActivityNote($lead, 'Auura Partner Creation Failed', "Auura Partners API returned error ({$status}): {$errorMsg}");

            return null;
        } catch (Exception $e) {
            Log::error("[Auura Partner Creation] Exception for Lead #{$lead->id}: {$e->getMessage()}");
            $this->logActivityNote($lead, 'Auura Partner Creation Error', "Failed to connect to Auura Partners API: {$e->getMessage()}");

            return null;
        }
    }

    /**
     * Get the Auura Partner ID associated with this lead.
     */
    public function getAuuraPartnerId(Lead $lead): ?string
    {
        $existingPartnerId = $this->getLeadAttributeValue($lead, 'existing_partner_id');
        if (! empty($existingPartnerId) && str_starts_with($existingPartnerId, 'PTR-')) {
            return $existingPartnerId;
        }

        $existingCreation = $lead->activities()
            ->where('activities.title', 'Auura Partner Created')
            ->latest('activities.id')
            ->first();

        if ($existingCreation && preg_match('/(PTR-[A-Z0-9]+)/', $existingCreation->comment, $matches)) {
            return $matches[1];
        }

        $person = $lead->person;
        if ($person && ! empty($person->contact_code) && str_starts_with($person->contact_code, 'PTR-')) {
            return $person->contact_code;
        }

        return null;
    }

    /**
     * Safely get a lead attribute value without polluting the model's dirty attributes.
     */
    public function getLeadAttributeValue(Lead $lead, string $code): mixed
    {
        $attrs = $lead->getAttributes();
        if (array_key_exists($code, $attrs) && ! is_null($attrs[$code]) && $attrs[$code] !== '') {
            return $attrs[$code];
        }

        $attrVal = $lead->attribute_values()
            ->whereHas('attribute', fn ($q) => $q->where('code', $code))
            ->first();

        if ($attrVal) {
            $attribute = $attrVal->attribute;
            $field = CustomAttribute::$attributeTypeFields[$attribute->type] ?? 'text_value';

            return $attrVal->{$field} ?? null;
        }

        return null;
    }

    /**
     * Extract and sanitize clean 10-digit phone number.
     */
    protected function extractCleanPhone($person): ?string
    {
        $raw = $this->getFirstValue($person?->contact_numbers);
        $digits = preg_replace('/\D/', '', (string) $raw);

        return strlen($digits) >= 10 ? substr($digits, -10) : (strlen($digits) > 0 ? $digits : null);
    }

    /**
     * Extract and validate primary email.
     */
    protected function extractCleanEmail($person): ?string
    {
        $raw = trim((string) $this->getFirstValue($person?->emails));

        return filter_var($raw, FILTER_VALIDATE_EMAIL) ? strtolower($raw) : null;
    }

    /**
     * Helper to get first scalar or value from contact array/json.
     */
    protected function getFirstValue($data): ?string
    {
        if (is_string($data)) {
            $data = json_decode($data, true) ?? $data;
        }

        if (is_array($data)) {
            $first = reset($data);

            return is_array($first) ? ($first['value'] ?? null) : (string) $first;
        }

        return ! empty($data) ? (string) $data : null;
    }

    /**
     * Parse city and pincode from raw location string.
     */
    public function extractCityPincode(?string $location): array
    {
        if (empty($location)) {
            return ['city' => null, 'pincode' => null, 'address' => null];
        }

        $raw = trim($location);
        $pincode = null;
        $city = null;

        // Match standard 6-digit Indian PIN code
        if (preg_match('/\b(\d{6})\b/', $raw, $matches)) {
            $pincode = $matches[1];
            $remainder = trim(preg_replace('/\b\d{6}\b/', '', $raw));
            $remainder = trim($remainder, " ,-\t\n\r\0\x0B");
            $city = ! empty($remainder) ? substr($remainder, 0, 100) : null;
        } else {
            $city = substr($raw, 0, 100);
        }

        return [
            'city' => $city ?: null,
            'pincode' => $pincode ?: null,
            'address' => substr($raw, 0, 255),
        ];
    }

    /**
     * Record an activity note under the lead timeline.
     */
    protected function logActivityNote(Lead $lead, string $title, string $comment): void
    {
        try {
            $activity = $this->activityRepository->create([
                'type' => 'note',
                'title' => $title,
                'comment' => $comment,
                'is_done' => 1,
                'user_id' => $lead->user_id ?: (auth()->guard('user')->id() ?: 1),
            ]);

            $lead->activities()->attach($activity->id);
        } catch (\Throwable $e) {
            Log::warning("[Auura Activity Note] Failed to log activity for Lead #{$lead->id}: {$e->getMessage()}");
        }
    }

    /**
     * Get the resolved Auura API base URL from configuration.
     */
    public function getBaseUrl(): ?string
    {
        $baseUrl = config('services.auura.base_url');

        return $baseUrl ? rtrim($baseUrl, '/') : null;
    }

    /**
     * Get resolved Auura API key from configuration.
     */
    public function getApiKey(): ?string
    {
        return config('services.auura.api_key');
    }

    /**
     * Get HTTP headers for Auura REST API requests.
     */
    public function getAuuraHeaders(): array
    {
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        if ($apiKey = $this->getApiKey()) {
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
     * Get the FindPartnerByEmailOrPhone GraphQL query string from its dedicated file.
     */
    public function getFindPartnerQuery(): ?string
    {
        $path = __DIR__.'/../GraphQL/queries/FindPartnerByEmailOrPhone.graphql';

        return file_exists($path) ? trim(file_get_contents($path)) : null;
    }

    /**
     * Execute a GraphQL query against Auura Hasura.
     */
    public function executeHasuraQuery(string $query, array $variables = []): ?array
    {
        $endpoint = config('services.auura.hasura_endpoint');
        $secret = config('services.auura.hasura_admin_secret');

        if (empty($endpoint) || empty($secret)) {
            Log::warning('[AuuraPartnerService] Hasura endpoint or admin secret is not configured.');

            return null;
        }

        $headers = [
            'Content-Type' => 'application/json',
            'x-hasura-admin-secret' => $secret,
        ];

        if ($apiKey = config('services.auura.api_key')) {
            $headers['x-api-key'] = $apiKey;
        }

        if ($cfId = config('services.auura.cf_access_client_id')) {
            $headers['CF-Access-Client-Id'] = $cfId;
        }

        if ($cfSecret = config('services.auura.cf_access_client_secret')) {
            $headers['CF-Access-Client-Secret'] = $cfSecret;
        }

        $payload = ['query' => $query];
        if (! empty($variables)) {
            $payload['variables'] = $variables;
        }

        try {
            $response = Http::withHeaders($headers)
                ->withoutRedirecting()
                ->timeout(10)
                ->post($endpoint, $payload);

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Throwable $e) {
            Log::warning('[AuuraPartnerService] GraphQL execution error: '.$e->getMessage());
        }

        return null;
    }

    /**
     * Find existing Auura Partner ID by email or phone via Hasura GraphQL.
     */
    public function findExistingAuuraPartnerId(?string $email, ?string $phone = null): ?string
    {
        $cleanEmail = ! empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? strtolower(trim($email)) : null;
        $cleanPhone = null;
        if (! empty($phone)) {
            $digits = preg_replace('/\D/', '', $phone);
            $cleanPhone = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
        }

        if (empty($cleanEmail) && empty($cleanPhone)) {
            return null;
        }

        $query = $this->getFindPartnerQuery();
        if (empty($query)) {
            return null;
        }

        $orConditions = [];
        if (! empty($cleanEmail)) {
            $orConditions[] = ['organization' => ['email' => ['_eq' => $cleanEmail]]];
        }
        if (! empty($cleanPhone)) {
            $orConditions[] = ['organization' => ['phone' => ['_ilike' => "%{$cleanPhone}%"]]];
        }

        $variables = [
            'where' => count($orConditions) === 1 ? $orConditions[0] : ['_or' => $orConditions],
        ];

        $data = $this->executeHasuraQuery($query, $variables);
        $partner = $data['data']['partners'][0] ?? null;

        return $partner['id'] ?? null;
    }
}
