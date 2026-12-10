<?php

namespace Webkul\Lead\Listeners;

use Exception;
use Illuminate\Support\Facades\Log;
use Webkul\Lead\Contracts\Lead;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Services\AuuraCustomerService;
use Webkul\Lead\Services\AuuraPartnerService;

class AuuraLeadWonListener
{
    /**
     * Create a new listener instance.
     */
    public function __construct(
        protected AuuraCustomerService $auuraCustomerService,
        protected AuuraPartnerService $auuraPartnerService,
        protected LeadRepository $leadRepository
    ) {}

    /**
     * Handle lead create or update event.
     * Automatically migrates customer to Auura if lead is in 'won' stage (Chit pipeline),
     * or creates partner in Auura if lead is in 'won' stage (Partner pipeline).
     *
     * @param  Lead|int  $lead
     */
    public function handle($lead): void
    {
        try {
            if (is_numeric($lead)) {
                $lead = $this->leadRepository->find($lead);
            }

            if (! $lead instanceof Lead) {
                return;
            }

            // Ensure stage, pipeline, and type relations reflect current database state
            if ($lead->relationLoaded('stage')) {
                $lead->unsetRelation('stage');
            }
            if ($lead->relationLoaded('pipeline')) {
                $lead->unsetRelation('pipeline');
            }
            if ($lead->relationLoaded('type')) {
                $lead->unsetRelation('type');
            }
            $lead->load(['stage', 'pipeline', 'type']);

            $pipelineName = strtolower($lead->pipeline?->name ?? '');
            $isChitPipeline = str_contains($pipelineName, 'chit');
            $isAuuraAppLead = ($lead->source?->name ?? '') === 'Auura App'
                || ($lead->relationLoaded('enquiry_schemes') ? $lead->enquiry_schemes->isNotEmpty() : $lead->enquiry_schemes()->exists());

            // 1. Chit Pipeline / Auura App Enquiry: On Won stage, migrate customer to Auura and assign schemes
            if ($isChitPipeline || $isAuuraAppLead) {
                if ($lead->stage?->code === 'won') {
                    $this->auuraCustomerService->migrateLeadToAuura($lead);
                    $this->auuraCustomerService->assignLeadSchemesToAuura($lead);
                }

                // If customer is already in Auura, sync any city/pincode location updates
                $this->auuraCustomerService->updateAuuraCustomerLocation($lead);

                return;
            }

            // 2. Partner Pipeline / Onboarding: On Won stage, create Partner in Auura
            $stageName = strtolower($lead->stage?->name ?? '');
            $leadTypeName = strtolower($lead->type?->name ?? '');

            $isPartnerLead = str_contains($pipelineName, 'partner')
                || in_array((int) $lead->lead_pipeline_id, [7, 26, 161], true)
                || str_contains($leadTypeName, 'partner')
                || str_contains($stageName, 'onboard')
                || str_contains($stageName, 'onborad');

            if ($isPartnerLead) {
                if ($lead->stage?->code === 'won') {
                    $this->auuraPartnerService->createPartnerInAuura($lead);
                }

                return;
            }
        } catch (Exception $e) {
            Log::error('[Auura Migration] Listener caught error processing Lead: '.$e->getMessage(), [
                'exception' => $e,
            ]);
        }
    }
}
