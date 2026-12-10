<?php

namespace Webkul\Lead\Services;

use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Lead\Contracts\Lead;
use Webkul\Product\Services\AuuraSchemeService;

class AuuraCustomerService
{
    /**
     * Create a new service instance.
     */
    public function __construct(
        protected ActivityRepository $activityRepository
    ) {}

    /**
     * Migrate customer to Auura when a lead is marked as Won.
     */
    public function migrateLeadToAuura(Lead $lead): ?string
    {
        // Auura record creation is strictly restricted to Chit pipeline leads or Auura App enquiry leads
        if (! $this->isChitOrAuuraLead($lead)) {
            Log::info("[Auura Migration] Skipping Lead #{$lead->id} - pipeline '{$lead->pipeline?->name}' is not Chit pipeline and not an Auura App enquiry.");

            return null;
        }

        $person = $lead->person;

        // Idempotency: Skip if lead has already completed Auura migration
        $existingMigration = $lead->activities()
            ->where('activities.title', 'Auura Migration Completed')
            ->latest('activities.id')
            ->first();

        if ($existingMigration) {
            preg_match('/(CUS-[A-Z0-9]+)/', $existingMigration->comment, $matches);
            $auuraId = $matches[1] ?? 'RECORDED';
            Log::info("[Auura Migration] Lead #{$lead->id} has already been migrated to Auura ({$auuraId}). Skipping.");

            return $auuraId;
        }

        // Reuse existing Auura Customer ID if this person already has one from another won lead
        if ($person) {
            $priorActivity = $person->leads()
                ->where('leads.id', '!=', $lead->id)
                ->with('activities')
                ->get()
                ->flatMap->activities
                ->where('title', 'Auura Migration Completed')
                ->first();

            if ($priorActivity && preg_match('/(CUS-[A-Z0-9]+)/', $priorActivity->comment, $matches)) {
                $priorAuuraId = $matches[1];
                Log::info("[Auura Migration] Person #{$person->id} already has Auura Customer ID ({$priorAuuraId}) from another lead. Reusing.");

                $this->logActivityNote($lead, 'Auura Migration Reused', "Existing Auura Customer ID linked: {$priorAuuraId}");

                return $priorAuuraId;
            }
        }

        $name = trim($person?->name ?: $lead->title);
        $phone = $this->extractCleanPhone($person);
        $email = $this->extractCleanEmail($person);

        if (empty($name)) {
            Log::warning("[Auura Migration] Lead #{$lead->id} has no valid customer name. Skipping migration.");

            return null;
        }

        if (empty($phone) || strlen($phone) !== 10) {
            Log::warning("[Auura Migration] Lead #{$lead->id} missing valid 10-digit phone. Skipping.", ['phone' => $phone]);
            $this->logActivityNote($lead, 'Auura Migration Skipped', 'Customer migration to Auura skipped: A valid 10-digit phone number is required.');

            return null;
        }

        $locationRaw = $lead->city_pincode ?: ($person?->city_pincode ?: null);
        $location = $this->extractCityPincode($locationRaw);

        $profile = array_filter([
            'occupation' => ! empty($person?->job_title) ? substr($person->job_title, 0, 100) : null,
            'city' => $location['city'],
            'pincode' => $location['pincode'],
            'address' => $location['address'],
        ]);

        $payload = array_filter([
            'name' => substr($name, 0, 150),
            'phone' => $phone,
            'email' => $email ? strtolower($email) : null,
            'profile' => ! empty($profile) ? $profile : null,
        ]);

        $baseUrl = $this->getBaseUrl();

        if (empty($baseUrl)) {
            Log::warning('[Auura Customer Migration] AUURA_API_BASE_URL is not configured in .env.');

            return null;
        }

        $endpoint = "{$baseUrl}/customers";

        try {
            $headers = $this->getAuuraHeaders();
            $startTime = microtime(true);
            $response = Http::withHeaders($headers)->timeout(15)->post($endpoint, $payload);
            $durationMs = (microtime(true) - $startTime) * 1000;

            $status = $response->status();
            $body = $response->json();
            $rawBody = $response->body();

            app(ExternalApiTracker::class)->record(
                'Auura Customer Migration',
                'POST',
                $endpoint,
                $headers,
                $payload,
                $status,
                $response->headers(),
                $body ?: $rawBody,
                $durationMs
            );

            // 1. Success (201 Created)
            if ($status === 201 && ! empty($body['data']['id'])) {
                $customerId = $body['data']['id'];

                Log::info("[Auura Migration] Successfully migrated Lead #{$lead->id}", [
                    'auura_customer_id' => $customerId,
                    'crm_customer_id' => $lead->existing_customer_id,
                ]);

                // CRM Customer ID (CUSTOMER_XX) persists untouched in both person.contact_code and lead.existing_customer_id
                // Auura Customer ID is tracked in Lead Timeline notes:
                $display = implode(', ', array_filter([$location['city'], $location['pincode']]));
                $comment = "Customer successfully migrated to Auura with ID: {$customerId}";
                if (! empty($display)) {
                    $comment .= " (Location: {$display})";
                }
                $this->logActivityNote($lead, 'Auura Migration Completed', $comment);

                return $customerId;
            }

            // 2. Duplicate customer (409 Conflict)
            if ($status === 409) {
                Log::notice("[Auura Migration] Customer already exists in Auura for Lead #{$lead->id}", ['phone' => $phone]);

                $existingCustomerId = $this->findAuuraCustomerIdByPhoneOrEmail($phone, $email);
                if ($existingCustomerId) {
                    Log::info("[Auura Migration] Linked existing Auura Customer ID {$existingCustomerId} for Lead #{$lead->id}");
                    $this->logActivityNote(
                        $lead,
                        'Auura Migration Completed',
                        "Customer already registered in Auura Application; successfully linked with ID: {$existingCustomerId}"
                    );

                    return $existingCustomerId;
                }

                $this->logActivityNote($lead, 'Auura Migration Notice', "Customer with phone {$phone} already exists in Auura ");

                return null;
            }

            // 3. Other API responses
            $errorMsg = is_array($body['message'] ?? null) ? implode(', ', $body['message']) : ($body['message'] ?? 'Validation error');
            Log::error("[Auura Migration] API error for Lead #{$lead->id}", ['status' => $status, 'message' => $errorMsg]);
            $this->logActivityNote($lead, 'Auura Migration Failed', "Auura API returned error ({$status}): {$errorMsg}");

            return null;
        } catch (Exception $e) {
            Log::error("[Auura Migration] Exception for Lead #{$lead->id}: {$e->getMessage()}");

            return null;
        }
    }

    /**
     * Update customer location (city/pincode) in Auura for an existing customer.
     */
    public function updateAuuraCustomerLocation(Lead $lead): ?bool
    {
        $customerId = $this->getAuuraCustomerId($lead);

        if (! $customerId) {
            return null;
        }

        $locationRaw = $lead->city_pincode ?: ($lead->person?->city_pincode ?: null);
        $location = $this->extractCityPincode($locationRaw);

        $profile = array_filter([
            'city' => $location['city'],
            'pincode' => $location['pincode'],
            'address' => $location['address'],
        ]);

        if (empty($profile)) {
            return null;
        }

        $display = implode(', ', array_filter([$location['city'], $location['pincode']])) ?: $location['address'];

        // Avoid redundant PATCH calls if this exact location was already recorded
        $lastNote = $lead->activities()
            ->whereIn('activities.title', ['Auura Location Updated', 'Auura Migration Completed'])
            ->latest('activities.id')
            ->first();

        if ($lastNote && str_contains((string) $lastNote->comment, (string) $display)) {
            Log::info("[Auura Migration] Location '{$display}' already up-to-date in Auura for Customer {$customerId}. Skipping PATCH.");

            return true;
        }

        $baseUrl = $this->getBaseUrl();

        if (empty($baseUrl)) {
            Log::warning('[Auura Customer Location Update] AUURA_API_BASE_URL is not configured in .env.');

            return false;
        }

        $endpoint = "{$baseUrl}/customers/{$customerId}";

        try {
            $headers = $this->getAuuraHeaders();
            $startTime = microtime(true);
            $response = Http::withHeaders($headers)->timeout(10)->patch($endpoint, ['profile' => $profile]);
            $durationMs = (microtime(true) - $startTime) * 1000;

            app(ExternalApiTracker::class)->record(
                'Auura Customer Location Update',
                'PATCH',
                $endpoint,
                $headers,
                ['profile' => $profile],
                $response->status(),
                $response->headers(),
                $response->json() ?: $response->body(),
                $durationMs
            );

            if ($response->successful()) {
                Log::info("[Auura Migration] Location successfully updated in Auura for Customer {$customerId}", [
                    'profile' => $profile,
                ]);

                $this->logActivityNote(
                    $lead,
                    'Auura Location Updated',
                    "Customer location updated in Auura: {$display} (ID: {$customerId})"
                );

                return true;
            }

            Log::error("[Auura Migration] Failed to update location in Auura for Customer {$customerId}", [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return false;
        } catch (Exception $e) {
            Log::error("[Auura Migration] Exception updating location for Customer {$customerId}: {$e->getMessage()}");

            return false;
        }
    }

    /**
     * Get the Auura Customer ID associated with this lead or person.
     */
    public function getAuuraCustomerId(Lead $lead): ?string
    {
        // 1. Check if lead activity has recorded migration
        $existingMigration = $lead->activities()
            ->whereIn('activities.title', ['Auura Migration Completed', 'Auura Migration Reused'])
            ->latest('activities.id')
            ->first();

        if ($existingMigration && preg_match('/(CUS-[A-Z0-9]+)/', $existingMigration->comment, $matches)) {
            return $matches[1];
        }

        // 2. Check if lead existing_customer_id starts with CUS-
        if (! empty($lead->existing_customer_id) && preg_match('/(CUS-[A-Z0-9]+)/', $lead->existing_customer_id, $matches)) {
            return $matches[1];
        }

        // 3. Check if person's contact_code starts with CUS-
        $person = $lead->person;
        if (! empty($person?->contact_code) && preg_match('/(CUS-[A-Z0-9]+)/', $person->contact_code, $matches)) {
            return $matches[1];
        }

        // 4. Check if person's other leads have migration
        if ($person) {
            $priorActivity = $person->leads()
                ->with('activities')
                ->get()
                ->flatMap->activities
                ->whereIn('title', ['Auura Migration Completed', 'Auura Migration Reused'])
                ->first();

            if ($priorActivity && preg_match('/(CUS-[A-Z0-9]+)/', $priorActivity->comment, $matches)) {
                return $matches[1];
            }
        }

        // 5. Look up via Auura Hasura by phone or email
        $phone = $this->extractCleanPhone($person);
        $email = $this->extractCleanEmail($person);
        $hasuraCustomerId = $this->findAuuraCustomerIdByPhoneOrEmail($phone, $email);

        if ($hasuraCustomerId) {
            $this->logActivityNote(
                $lead,
                'Auura Migration Completed',
                "Existing Auura Customer linked with ID: {$hasuraCustomerId}"
            );

            return $hasuraCustomerId;
        }

        return null;
    }

    /**
     * Backward-compatible alias for migrateLeadToAuura.
     */
    public function syncLeadToAuura(Lead $lead): ?string
    {
        return $this->migrateLeadToAuura($lead);
    }

    /**
     * Extract and sanitize clean 10-digit phone number.
     */
    protected function extractCleanPhone($person): ?string
    {
        $raw = $this->getFirstValue($person?->contact_numbers);
        $digits = preg_replace('/\D/', '', (string) $raw);

        return strlen($digits) >= 10 ? substr($digits, -10) : null;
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
     * Assign all schemes attached to a lead to Auura for this customer.
     */
    public function assignLeadSchemesToAuura(Lead $lead): array
    {
        // Scheme assignments in Auura only allowed for Chit pipeline or Auura App leads
        if (! $this->isChitOrAuuraLead($lead)) {
            return [];
        }

        // Auto-sync all enquiry schemes with scheme_id to lead_products (ensuring all enquiry schemes + chosen schemes are attached)
        $enquirySchemes = $lead->enquiry_schemes()
            ->whereNotNull('scheme_id')
            ->where('scheme_id', '!=', '')
            ->where('status', '!=', 'Closed - Lost')
            ->get();

        foreach ($enquirySchemes as $enquiry) {
            $product = DB::table('products')->where('auura_scheme_id', $enquiry->scheme_id)->first();
            if (! $product) {
                $productId = DB::table('products')->insertGetId([
                    'auura_scheme_id' => $enquiry->scheme_id,
                    'name' => $enquiry->scheme_name ?: 'Chit Scheme',
                    'partner_name' => $enquiry->partner_name,
                    'chit_value' => $enquiry->chit_value ?? 0,
                    'price' => $enquiry->chit_value ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $product = DB::table('products')->find($productId);
            }

            if ($product) {
                $alreadyAttached = $lead->products()
                    ->where(function ($query) use ($product, $enquiry) {
                        $query->where('product_id', $product->id)
                            ->orWhereHas('product', function ($sub) use ($enquiry) {
                                $sub->where('auura_scheme_id', $enquiry->scheme_id);
                            });
                    })
                    ->exists();

                if (! $alreadyAttached) {
                    $chitVal = (float) ($enquiry->chit_value ?? ($enquiry->getAttributes()['chit_value'] ?? ($product->price ?? 0)));
                    $lead->products()->create([
                        'product_id' => $product->id,
                        'quantity' => 1,
                        'price' => $chitVal,
                        'amount' => $chitVal,
                    ]);
                }
            }

            if ($enquiry->status !== 'Closed - Lost' && $enquiry->status !== 'Closed - Won') {
                $enquiry->update(['status' => 'Closed - Won']);
            }
        }

        $lead->unsetRelation('products');
        $totalChitValue = (float) $lead->products()->sum('amount');
        if ($totalChitValue > 0) {
            $lead->update(['lead_value' => $totalChitValue]);
        }

        $leadProducts = $lead->products()->with('product')->get();

        if ($leadProducts->isEmpty()) {
            return [];
        }

        // Filter products with Auura Scheme ID that have not been assigned yet
        $pendingSchemes = $leadProducts->filter(function ($leadProduct) {
            return ! empty($leadProduct->product?->auura_scheme_id) && empty($leadProduct->auura_assignment_id);
        });

        if ($pendingSchemes->isEmpty()) {
            return [];
        }

        // Ensure customer exists in Auura
        $customerId = $this->getAuuraCustomerId($lead);
        if (empty($customerId)) {
            $customerId = $this->migrateLeadToAuura($lead);
        }

        if (empty($customerId)) {
            Log::warning("[Auura Scheme Assignment] Lead #{$lead->id} has schemes but customer could not be created in Auura.");
            $this->logActivityNote(
                $lead,
                'Auura Scheme Assignment Skipped',
                'Scheme assignment skipped: Customer could not be created in Auura (valid phone number required).'
            );

            return [];
        }

        $results = [];

        foreach ($pendingSchemes as $leadProduct) {
            $product = $leadProduct->product;
            $schemeId = $product->auura_scheme_id;
            $schemeName = $product->name;

            $assignmentResult = $this->assignCustomerToScheme($schemeId, $customerId, $lead, $leadProduct, $schemeName);
            $results[] = $assignmentResult;
        }

        return $results;
    }

    /**
     * Call Auura API: POST /api/schemes/{schemeId}/assignments
     */
    public function assignCustomerToScheme(
        string $schemeId,
        string $customerId,
        ?Lead $lead = null,
        $leadProduct = null,
        ?string $schemeName = null
    ): array {
        $baseUrl = $this->getBaseUrl();

        if (empty($baseUrl)) {
            Log::warning('[Auura Customer Scheme Assignment] AUURA_API_BASE_URL is not configured in .env.');

            return [
                'success' => false,
                'status' => 500,
                'message' => 'AUURA_API_BASE_URL is not configured in .env',
            ];
        }

        $endpoint = "{$baseUrl}/schemes/{$schemeId}/assignments";

        $headers = $this->getAuuraHeaders();

        try {
            $startTime = microtime(true);
            $response = Http::withHeaders($headers)
                ->timeout(12)
                ->post($endpoint, [
                    'customerId' => $customerId,
                ]);
            $durationMs = (microtime(true) - $startTime) * 1000;

            $json = $response->json();
            $status = $response->status();

            app(ExternalApiTracker::class)->record(
                'Auura Scheme Assignment',
                'POST',
                $endpoint,
                $headers,
                ['customerId' => $customerId],
                $status,
                $response->headers(),
                $json ?: $response->body(),
                $durationMs
            );

            if ($response->successful()) {
                $assignmentData = $json['data'] ?? [];
                $assignmentId = $assignmentData['id'] ?? null;

                if ($leadProduct && $assignmentId) {
                    $leadProduct->update([
                        'auura_assignment_id' => $assignmentId,
                    ]);
                }

                if ($lead) {
                    $lead->enquiry_schemes()
                        ->where('scheme_id', $schemeId)
                        ->whereNotIn('status', ['Closed - Won', 'Closed - Lost'])
                        ->update(['status' => 'Closed - Won']);
                }

                $displayName = $schemeName ?: $schemeId;

                session()->flash('success', "Auura Scheme Assigned: {$displayName} (Assignment ID: {$assignmentId})");

                if ($lead) {
                    $this->logActivityNote(
                        $lead,
                        'Auura Scheme Assigned',
                        "🎉 Customer {$customerId} assigned to Scheme '{$displayName}' ({$schemeId}). Assignment ID: {$assignmentId}"
                    );
                }

                return [
                    'success' => true,
                    'status' => $status,
                    'assignment_id' => $assignmentId,
                    'data' => $assignmentData,
                ];
            }

            // If already assigned (409 Conflict or error message indicates existing assignment)
            if ($status === 409 || ($status >= 400 && str_contains(strtolower($json['message'] ?? ''), 'already assigned'))) {
                $existingAssignmentId = $this->findSchemeAssignmentId($schemeId, $customerId);
                if ($existingAssignmentId) {
                    if ($leadProduct) {
                        $leadProduct->update([
                            'auura_assignment_id' => $existingAssignmentId,
                        ]);
                    }

                    if ($lead) {
                        $lead->enquiry_schemes()
                            ->where('scheme_id', $schemeId)
                            ->whereNotIn('status', ['Closed - Won', 'Closed - Lost'])
                            ->update(['status' => 'Closed - Won']);
                    }

                    $displayName = $schemeName ?: $schemeId;
                    if ($lead) {
                        $this->logActivityNote(
                            $lead,
                            'Auura Scheme Assigned',
                            "🎉 Customer {$customerId} already assigned to Scheme '{$displayName}' ({$schemeId}) in Auura. Assignment ID: {$existingAssignmentId}"
                        );
                    }

                    return [
                        'success' => true,
                        'status' => 200,
                        'assignment_id' => $existingAssignmentId,
                        'data' => ['id' => $existingAssignmentId],
                    ];
                }
            }

            $errorMessage = $json['message'] ?? "HTTP Error {$status}";
            session()->flash('warning', "Auura Scheme Assignment Failed ({$status}): {$errorMessage}");

            Log::error("[Auura Scheme Assignment] Failed to assign Customer {$customerId} to Scheme {$schemeId}: {$errorMessage}", [
                'status' => $status,
                'response' => $json,
            ]);

            if ($lead) {
                $displayName = $schemeName ?: $schemeId;
                $this->logActivityNote(
                    $lead,
                    'Auura Scheme Assignment Failed',
                    "⚠️ Could not assign Customer {$customerId} to Scheme '{$displayName}' ({$schemeId}): {$errorMessage}"
                );
            }

            return [
                'success' => false,
                'status' => $status,
                'message' => $errorMessage,
                'data' => $json,
            ];
        } catch (Exception $e) {
            Log::error("[Auura Scheme Assignment] Exception assigning Customer {$customerId} to Scheme {$schemeId}: {$e->getMessage()}");

            if ($lead) {
                $displayName = $schemeName ?: $schemeId;
                $this->logActivityNote(
                    $lead,
                    'Auura Scheme Assignment Error',
                    "⚠️ Error assigning Customer {$customerId} to Scheme '{$displayName}' ({$schemeId}): {$e->getMessage()}"
                );
            }

            return [
                'success' => false,
                'status' => 500,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Call Auura API: PATCH /api/schemes/{schemeId}/assignments/{assignmentId}/cancel
     */
    public function cancelSchemeAssignment(string $schemeId, string $assignmentId, ?Lead $lead = null): array
    {
        $baseUrl = $this->getBaseUrl();

        if (empty($baseUrl)) {
            Log::warning('[Auura Scheme Assignment Cancel] AUURA_API_BASE_URL is not configured in .env.');

            return [
                'success' => false,
                'status' => 500,
                'message' => 'AUURA_API_BASE_URL is not configured in .env',
            ];
        }

        $endpoint = "{$baseUrl}/schemes/{$schemeId}/assignments/{$assignmentId}/cancel";

        try {
            $response = Http::withHeaders($this->getAuuraHeaders())->timeout(12)->patch($endpoint);

            $json = $response->json();
            $status = $response->status();

            if ($response->successful()) {
                if ($lead) {
                    $this->logActivityNote(
                        $lead,
                        'Auura Scheme Assignment Cancelled',
                        "Assignment {$assignmentId} for Scheme {$schemeId} was successfully cancelled in Auura."
                    );
                }

                return [
                    'success' => true,
                    'status' => $status,
                    'data' => $json,
                ];
            }

            return [
                'success' => false,
                'status' => $status,
                'message' => $json['message'] ?? "HTTP Error {$status}",
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'status' => 500,
                'message' => $e->getMessage(),
            ];
        }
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
                'user_id' => $lead->user_id ?: (auth()->guard('user')->user()?->id ?: 1),
            ]);

            $lead->activities()->attach($activity->id);
        } catch (Exception $e) {
            Log::warning("[Auura Migration] Could not attach activity note to Lead #{$lead->id}: {$e->getMessage()}");
        }
    }

    /**
     * Sync schemes assigned to this customer in Auura App back into CRM.
     * When scheme assignments exist in Auura Hasura:
     * 1. Attaches scheme(s) to the lead products (with auura_assignment_id).
     * 2. Automatically updates lead to Won stage if not already won.
     * 3. Sets lead_value and closed_at.
     * 4. Logs a timeline activity note.
     */
    public function syncCustomerSchemesFromAuura(Lead $lead): bool
    {
        $customerId = $this->getAuuraCustomerId($lead);

        if (empty($customerId)) {
            return false;
        }

        try {
            $schemeService = app(AuuraSchemeService::class);
            $assignments = $schemeService->fetchCustomerAssignedSchemes($customerId);

            if (empty($assignments)) {
                return false;
            }

            return $this->applySchemeAssignmentsToLead($lead, $customerId, $assignments);
        } catch (\Throwable $e) {
            Log::error("[Auura Reverse Sync] Error syncing customer schemes for Lead #{$lead->id}: ".$e->getMessage());

            return false;
        }
    }

    /**
     * Apply scheme assignments from Auura Hasura to a lead.
     */
    public function applySchemeAssignmentsToLead(Lead $lead, string $customerId, array $assignments): bool
    {
        try {
            $lead->load(['products.product', 'pipeline.stages', 'stage']);
            $existingProducts = $lead->products;
            $newAttached = 0;
            $schemeNames = [];

            foreach ($assignments as $assignment) {
                $assignmentId = $assignment['assignment_id'];
                $productId = $assignment['product_id'];
                $chitValue = $assignment['chit_value'];
                $schemeName = $assignment['scheme_name'];

                // Check if already attached to this lead
                $existing = $existingProducts->first(function ($lp) use ($assignmentId, $productId) {
                    return (! empty($lp->auura_assignment_id) && $lp->auura_assignment_id === $assignmentId)
                        || ($lp->product_id === $productId);
                });

                if (! $existing) {
                    $lead->products()->create([
                        'product_id' => $productId,
                        'quantity' => 1,
                        'price' => $chitValue,
                        'amount' => $chitValue,
                        'auura_assignment_id' => $assignmentId,
                    ]);
                    $newAttached++;
                    $schemeNames[] = $schemeName;
                } elseif (empty($existing->auura_assignment_id) && ! empty($assignmentId)) {
                    $existing->update(['auura_assignment_id' => $assignmentId]);
                }
            }

            // Reload products to calculate total value
            $lead->unsetRelation('products');
            $lead->load('products');
            $totalLeadValue = (float) $lead->products->sum('amount');
            if ($totalLeadValue <= 0 && ! empty($assignments[0]['chit_value'])) {
                $totalLeadValue = (float) $assignments[0]['chit_value'];
            }

            /*
            // If not already in 'won' stage, transition to 'won' (commented out per requirement: scheme assignment in Auura app should not automatically mark lead as won)
            $currentStageCode = strtolower($lead->stage?->code ?? '');
            if ($currentStageCode !== 'won') {
                $wonStage = $lead->pipeline?->stages()->where('code', 'won')->first();

                if ($wonStage) {
                    $lead->update([
                        'lead_pipeline_stage_id' => $wonStage->id,
                        'lead_value' => $totalLeadValue,
                        'status' => 1,
                        'closed_at' => now(),
                    ]);

                    $lead->load('products.product');
                    $attachedList = $lead->products->map(fn ($p) => $p->product?->name)->filter()->implode(', ') ?: (! empty($schemeNames) ? implode(', ', $schemeNames) : 'Assigned Scheme');
                    $this->logActivityNote(
                        $lead,
                        'Auura Scheme Assigned from App',
                        "🎉 Customer {$customerId} was assigned scheme '{$attachedList}' in Auura App. Lead automatically moved to Won stage with value: ".core()->formatBasePrice($totalLeadValue)
                    );

                    Log::info("[Auura Reverse Sync] Lead #{$lead->id} automatically transitioned to Won stage after scheme assignment in Auura App.", [
                        'customer_id' => $customerId,
                        'lead_value' => $totalLeadValue,
                        'schemes' => $schemeNames,
                    ]);

                    return true;
                }
            } elseif ($newAttached > 0) {
            */
            if ($newAttached > 0) {
                // Update lead value and record note when new schemes are attached
                $lead->update(['lead_value' => $totalLeadValue]);
                $this->logActivityNote(
                    $lead,
                    'Auura Scheme Assigned from App',
                    'Scheme assigned in Auura App: '.implode(', ', $schemeNames).'. Total value updated to: '.core()->formatBasePrice($totalLeadValue)
                );

                return true;
            }

            return false;
        } catch (\Throwable $e) {
            Log::error("[Auura Reverse Sync] Error applying assignments for Lead #{$lead->id}: ".$e->getMessage());

            return false;
        }
    }

    /**
     * Batch sync open leads in a pipeline (or all open leads) against Auura Hasura.
     * Detects any schemes assigned in the Auura App, attaches them to the lead,
     * updates the lead to Won, and logs the timeline activity note.
     */
    public function syncOpenLeadsFromAuura(?int $pipelineId = null): int
    {
        try {
            $query = \Webkul\Lead\Models\Lead::query()
                ->whereHas('stage', function ($q) {
                    $q->whereNotIn('code', ['won', 'lost']);
                })
                ->whereHas('activities', function ($q) {
                    $q->whereIn('title', ['Auura Migration Completed', 'Auura Migration Reused']);
                });

            if ($pipelineId) {
                $query->where('lead_pipeline_id', $pipelineId);
            }

            $openLeads = $query->with(['activities', 'pipeline.stages', 'stage'])->get();

            if ($openLeads->isEmpty()) {
                return 0;
            }

            $customerMap = [];
            foreach ($openLeads as $lead) {
                $customerId = $this->getAuuraCustomerId($lead);
                if ($customerId) {
                    $customerMap[$customerId][] = $lead;
                }
            }

            if (empty($customerMap)) {
                return 0;
            }

            $schemeService = app(AuuraSchemeService::class);
            $assignments = $schemeService->fetchCustomerAssignedSchemes(array_keys($customerMap));

            if (empty($assignments)) {
                return 0;
            }

            $assignmentsByCustomer = [];
            foreach ($assignments as $assignment) {
                $assignmentsByCustomer[$assignment['customer_id']][] = $assignment;
            }

            $syncedCount = 0;
            foreach ($assignmentsByCustomer as $customerId => $custAssignments) {
                if (empty($customerMap[$customerId])) {
                    continue;
                }

                foreach ($customerMap[$customerId] as $lead) {
                    if ($this->applySchemeAssignmentsToLead($lead, $customerId, $custAssignments)) {
                        $syncedCount++;
                    }
                }
            }

            return $syncedCount;
        } catch (\Throwable $e) {
            Log::error('[Auura Reverse Sync Batch] Error batch syncing open leads: '.$e->getMessage());

            return 0;
        }
    }

    /**
     * Get default HTTP headers for Auura REST API requests.
     */
    protected function getAuuraHeaders(): array
    {
        $headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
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

        return $headers;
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
     * Determine whether a lead belongs to Chit pipeline, has Auura App source, has enquiry schemes, or has Chit products.
     */
    public function isChitOrAuuraLead(Lead $lead): bool
    {
        $pipelineName = strtolower($lead->pipeline?->name ?? '');
        if (str_contains($pipelineName, 'chit')) {
            return true;
        }

        if (($lead->source?->name ?? '') === 'Auura App') {
            return true;
        }

        if ($lead->relationLoaded('enquiry_schemes') ? $lead->enquiry_schemes->isNotEmpty() : $lead->enquiry_schemes()->exists()) {
            return true;
        }

        if ($lead->products()->whereHas('product', fn ($q) => $q->whereNotNull('auura_scheme_id'))->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Get the FindCustomerByPhoneOrEmail GraphQL query string from its dedicated file.
     */
    public function getFindCustomerQuery(): ?string
    {
        $path = __DIR__.'/../GraphQL/queries/FindCustomerByPhoneOrEmail.graphql';

        return file_exists($path) ? trim(file_get_contents($path)) : null;
    }

    /**
     * Get the FindSchemeAssignment GraphQL query string from its dedicated file.
     */
    public function getFindSchemeAssignmentQuery(): ?string
    {
        $path = __DIR__.'/../GraphQL/queries/FindSchemeAssignment.graphql';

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
            Log::warning('[AuuraCustomerService] Hasura endpoint or admin secret is not configured.');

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
            Log::warning('[AuuraCustomerService] GraphQL execution error: '.$e->getMessage());
        }

        return null;
    }

    /**
     * Find existing Auura Customer ID by phone number or email via Hasura GraphQL.
     */
    public function findAuuraCustomerIdByPhoneOrEmail(?string $phone, ?string $email = null): ?string
    {
        $clean10 = null;
        if (! empty($phone)) {
            $digits = preg_replace('/\D/', '', $phone);
            $clean10 = strlen($digits) >= 10 ? substr($digits, -10) : $digits;
        }

        $cleanEmail = ! empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? strtolower(trim($email)) : null;

        if (empty($clean10) && empty($cleanEmail)) {
            return null;
        }

        $orConditions = [];
        if (! empty($clean10)) {
            $orConditions[] = ['phone' => ['_eq' => $clean10]];
            $orConditions[] = ['phone' => ['_ilike' => "%{$clean10}%"]];
        }

        if (! empty($cleanEmail)) {
            $orConditions[] = ['email' => ['_ilike' => $cleanEmail]];
        }

        $query = $this->getFindCustomerQuery();
        if (empty($query)) {
            Log::warning('[AuuraCustomerService] FindCustomerByPhoneOrEmail.graphql query file is missing.');

            return null;
        }

        $response = $this->executeHasuraQuery($query, [
            'where' => [
                '_or' => $orConditions,
            ],
        ]);

        $customerId = $response['data']['customers'][0]['id'] ?? null;

        return ! empty($customerId) ? $customerId : null;
    }

    /**
     * Find existing scheme assignment ID in Auura Hasura.
     */
    public function findSchemeAssignmentId(string $schemeId, string $customerId): ?string
    {
        $query = $this->getFindSchemeAssignmentQuery();
        if (empty($query)) {
            Log::warning('[AuuraCustomerService] FindSchemeAssignment.graphql query file is missing.');

            return null;
        }

        $response = $this->executeHasuraQuery($query, [
            'schemeId' => trim($schemeId),
            'customerId' => trim($customerId),
        ]);

        $assignmentId = $response['data']['scheme_customers'][0]['id'] ?? null;

        return ! empty($assignmentId) ? $assignmentId : null;
    }
}
