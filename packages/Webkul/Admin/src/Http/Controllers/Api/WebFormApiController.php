<?php

namespace Webkul\Admin\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Admin\Services\CrmNotificationService;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Models\Stage;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\SourceRepository;
use Webkul\Lead\Repositories\TypeRepository;

class WebFormApiController extends Controller
{
    public function __construct(
        protected LeadRepository $leadRepository,
        protected PersonRepository $personRepository,
        protected PipelineRepository $pipelineRepository,
        protected SourceRepository $sourceRepository,
        protected TypeRepository $typeRepository,
        protected ActivityRepository $activityRepository,
    ) {}

    /**
     * Ingest web form submissions and perform Omnichannel Identity Resolution.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
            'name' => 'nullable|string|max:255',
            'title' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $rawPhone = (string) $request->input('phone', '');
        $cleanPhone = preg_replace('/\D/', '', $rawPhone);
        $phone10 = strlen($cleanPhone) >= 10 ? substr($cleanPhone, -10) : $cleanPhone;
        $email = trim((string) $request->input('email', ''));
        $name = trim((string) $request->input('name', '')) ?: ($email ?: ($rawPhone ?: 'Prospect'));
        $message = trim((string) $request->input('message', ''));
        $sourceName = trim((string) $request->input('source', 'Web Form'));
        $amount = (float) ($request->input('amount') ?? $request->input('lead_value', 0));
        $rawService = trim((string) $request->input('service', ''));
        $rawPipeline = trim((string) ($request->input('pipeline') ?? $request->input('lead_pipeline_id', '')));

        if (empty($phone10) && empty($email)) {
            return response()->json([
                'success' => false,
                'message' => 'A valid 10-digit mobile number or email is required to create a lead.',
            ], 400);
        }

        // 1. Identity Resolution: Find matching Person by last 10 digits of phone or email
        $person = null;

        if (! empty($phone10)) {
            $person = $this->personRepository->getModel()
                ->where('contact_numbers', 'like', "%{$phone10}%")
                ->first();
        }

        if (! $person && ! empty($email)) {
            $person = $this->personRepository->getModel()
                ->where('emails', 'like', "%{$email}%")
                ->first();
        }

        // 2. Resolve Pipeline
        $pipeline = null;

        if (! empty($rawPipeline)) {
            if (is_numeric($rawPipeline)) {
                $pipeline = $this->pipelineRepository->find((int) $rawPipeline);
            } elseif (in_array(strtolower($rawPipeline), ['all', 'default'])) {
                $pipeline = $this->pipelineRepository->getDefaultPipeline();
            } else {
                $cleanRaw = strtolower($rawPipeline);
                // Exact or standard singular/plural match first
                $pipeline = $this->pipelineRepository->getModel()
                    ->whereRaw('LOWER(name) = ?', [$cleanRaw])
                    ->first()
                    ?? $this->pipelineRepository->getModel()
                        ->whereRaw('LOWER(name) = ?', [rtrim($cleanRaw, 's')])
                        ->first()
                    ?? $this->pipelineRepository->getModel()
                        ->whereRaw('LOWER(name) = ?', [$cleanRaw.'s'])
                        ->first()
                    ?? $this->pipelineRepository->getModel()
                        ->where('name', 'like', "%{$rawPipeline}%")
                        ->first();
            }
        }

        // If pipeline not found by input, infer from service name
        if (! $pipeline && ! empty($rawService)) {
            $lowerService = strtolower($rawService);
            if (str_contains($lowerService, 'chit')) {
                $pipeline = $this->pipelineRepository->getModel()->where('name', 'Chits')->first();
            } elseif (str_contains($lowerService, 'loan') || str_contains($lowerService, 'lap')) {
                $pipeline = $this->pipelineRepository->getModel()->where('name', 'Loans')->first();
            } elseif (str_contains($lowerService, 'insurance')) {
                $pipeline = $this->pipelineRepository->getModel()->where('name', 'Insurance')->first();
            }
        }

        // Fallback to Default Pipeline
        if (! $pipeline) {
            $pipeline = $this->pipelineRepository->getDefaultPipeline();
        }

        // Enforce that email is strictly mandatory for Partner pipeline
        if ($pipeline && str_contains(strtolower($pipeline->name), 'partner') && empty($email)) {
            return response()->json([
                'success' => false,
                'message' => 'Email is mandatory for the Partner pipeline.',
                'errors' => [
                    'email' => ['Email is mandatory for the Partner pipeline.'],
                ],
            ], 422);
        }

        $stage = $pipeline?->stages()->first();
        $stageId = $stage?->id;

        // 3. Resolve Source & Type
        $source = $this->sourceRepository->findOneByField('name', $sourceName)
            ?? $this->sourceRepository->findOneByField('name', 'Web Form')
            ?? $this->sourceRepository->first();

        $isPartnerPipe = $pipeline && (str_contains(strtolower($pipeline->name), 'partner') || $pipeline->id == 161);

        // Default Type is Customer (id: 2) unless specified or if in Partner pipeline
        $defaultTypeName = $isPartnerPipe ? 'Partner' : 'Customer';
        $typeName = trim((string) $request->input('type', $defaultTypeName));
        $type = $this->typeRepository->findOneByField('name', $typeName)
            ?? ($isPartnerPipe ? ($this->typeRepository->findOneByField('name', 'Partner') ?? $this->typeRepository->find(1)) : ($this->typeRepository->findOneByField('name', 'Customer') ?? $this->typeRepository->find(2)))
            ?? $this->typeRepository->first();

        // Title resolution: Generate meaningful content describing the enquiry
        $title = trim((string) $request->input('title', ''));
        if (empty($title)) {
            $titleParts = [];

            if (! empty($rawService)) {
                $titleParts[] = "{$rawService} Enquiry";
                if ($amount > 0) {
                    $titleParts[] = '(₹'.number_format($amount).')';
                }
            } elseif (! empty($message)) {
                $titleParts[] = Str::limit($message, 50);
            } elseif ($pipeline) {
                $titleParts[] = "{$pipeline->name} Enquiry";
            } else {
                $titleParts[] = 'Customer Enquiry';
            }

            $title = implode(' ', $titleParts);
        }

        // 4. Map Service & Sub-type Attributes
        $attributesData = [];
        $lowerPipelineName = strtolower($pipeline?->name ?? '');
        $lowerService = strtolower($rawService);

        if (str_contains($lowerPipelineName, 'chit') || str_contains($lowerService, 'chit')) {
            $primaryOpt = $this->findAttributeOptionId('primary_service_interest', 'Chits');
            if ($primaryOpt) {
                $attributesData['primary_service_interest'] = $primaryOpt;
            }

            $chitTypeOpt = $this->findAttributeOptionId('chit_type', 'Chits');
            if ($chitTypeOpt) {
                $attributesData['chit_type'] = $chitTypeOpt;
            }

            $planInput = $request->input('plan') ?? $request->input('chit_plan');
            if ($planInput) {
                $planOpt = $this->findAttributeOptionId('chit_plan', (string) $planInput);
                if ($planOpt) {
                    $attributesData['chit_plan'] = $planOpt;
                }
            }

            if ($amount > 0) {
                $attributesData['chit_value'] = $amount;
            }
        } elseif (str_contains($lowerPipelineName, 'loan') || str_contains($lowerService, 'loan') || str_contains($lowerService, 'lap')) {
            $primaryOpt = $this->findAttributeOptionId('primary_service_interest', 'Loans');
            if ($primaryOpt) {
                $attributesData['primary_service_interest'] = $primaryOpt;
            }

            $loanTypeInput = $rawService ?: ($request->input('loan_type') ?? '');
            if ($loanTypeInput) {
                if (strtolower($loanTypeInput) === 'lap') {
                    $loanTypeInput = 'Loan Against Property';
                }
                $loanTypeOpt = $this->findAttributeOptionId('loan_type', (string) $loanTypeInput);
                if ($loanTypeOpt) {
                    $attributesData['loan_type'] = $loanTypeOpt;
                }
            }

            if ($amount > 0) {
                $attributesData['loan_required_value'] = $amount;
            }
        } elseif (str_contains($lowerPipelineName, 'insurance') || str_contains($lowerService, 'insurance')) {
            $primaryOpt = $this->findAttributeOptionId('primary_service_interest', 'Insurance');
            if ($primaryOpt) {
                $attributesData['primary_service_interest'] = $primaryOpt;
            }

            $insTypeInput = $rawService ?: ($request->input('insurance_type') ?? '');
            if ($insTypeInput) {
                $insTypeOpt = $this->findAttributeOptionId('insurance_type', (string) $insTypeInput);
                if ($insTypeOpt) {
                    $attributesData['insurance_type'] = $insTypeOpt;
                }
            }

            if ($amount > 0) {
                $attributesData['insurance_sum_assured'] = $amount;
            }
        } elseif ($isPartnerPipe) {
            $partnerAgencyInput = trim((string) ($request->input('partner_agency_name')
                ?? $request->input('agency_name')
                ?? $request->input('company_name')
                ?? $request->input('organization', '')));

            if (! empty($partnerAgencyInput)) {
                $attributesData['partner_agency_name'] = $partnerAgencyInput;
            } elseif (! empty($title) && ! in_array(strtolower($title), ['new lead', 'prospect', 'customer enquiry', 'partner enquiry', 'partners onboarding enquiry'])) {
                $attributesData['partner_agency_name'] = $title;
            }
        }

        $isNewLead = false;
        $lead = null;

        // 5. Match or Create Person & Lead
        if ($person) {
            // Find all stages that represent 'won' (closed-won / converted)
            $wonStageIds = Stage::where('code', 'won')->pluck('id')->map(fn ($id) => (int) $id)->toArray();

            // A lead persists and accepts repeat enquiries and scheme assignations at any stage
            // until it reaches 'won'. No duplicate lead is created while any non-won lead exists.
            $nonWonLeadsQuery = $this->leadRepository->getModel()
                ->where('person_id', $person->id)
                ->where(function ($q) use ($wonStageIds) {
                    $q->whereNull('lead_pipeline_stage_id')
                        ->orWhereNotIn('lead_pipeline_stage_id', $wonStageIds);
                });

            // Find existing non-won lead strictly in the matching pipeline
            $lead = (clone $nonWonLeadsQuery)
                ->where('lead_pipeline_id', $pipeline?->id)
                ->latest()
                ->first();

            if ($lead) {
                // If lead was previously marked lost or inactive, reactivate it with this fresh inbound enquiry
                $lostStageIds = Stage::where('code', 'lost')->pluck('id')->map(fn ($id) => (int) $id)->toArray();
                $wasLost = in_array((int) $lead->lead_pipeline_stage_id, $lostStageIds, true);

                if ($wasLost || ! empty($lead->closed_at) || (int) $lead->status === 0) {
                    $lead->closed_at = null;
                    $lead->status = 1;
                    if ($wasLost && $stageId) {
                        $lead->lead_pipeline_stage_id = $stageId;
                    }
                    $lead->save();
                }

                // If lead had no value assigned yet, update with enquiry amount/chit_value
                if ($amount > 0 && ((float) $lead->lead_value == 0)) {
                    $lead->lead_value = $amount;
                    $lead->save();
                }

                // If lead previously had a generic or redundant title, update to meaningful enquiry content
                if (str_starts_with($lead->title ?? '', 'Lead -') || str_contains($lead->title ?? '', " - {$person->name} - ")) {
                    $lead->title = $title;
                    $lead->save();
                }
            } else {
                // If person only has won leads (or no leads in pipeline), create a fresh lead
                Event::dispatch('lead.create.before');

                $lead = $this->leadRepository->create(array_merge([
                    'entity_type' => 'leads',
                    'title' => $title,
                    'description' => $message,
                    'lead_value' => $amount,
                    'status' => 1,
                    'lead_pipeline_id' => $pipeline?->id,
                    'lead_pipeline_stage_id' => $stageId,
                    'lead_source_id' => $source?->id,
                    'lead_type_id' => $type?->id,
                    'user_id' => $request->input('user_id'),
                    'person_id' => $person->id,
                ], $attributesData));

                Event::dispatch('lead.create.after', $lead);
                $isNewLead = true;
            }
        } else {
            Event::dispatch('lead.create.before');

            $personPayload = [
                'name' => $name,
                'emails' => ! empty($email) ? [['value' => $email, 'label' => 'work']] : [],
                'contact_numbers' => ! empty($rawPhone) ? [['value' => $rawPhone, 'label' => 'mobile']] : [],
            ];

            $lead = $this->leadRepository->create(array_merge([
                'entity_type' => 'leads',
                'title' => $title,
                'description' => $message,
                'lead_value' => $amount,
                'status' => 1,
                'lead_pipeline_id' => $pipeline?->id,
                'lead_pipeline_stage_id' => $stageId,
                'lead_source_id' => $source?->id,
                'lead_type_id' => $type?->id,
                'user_id' => $request->input('user_id'),
                'person' => $personPayload,
            ], $attributesData));

            $person = $lead->person;
            Event::dispatch('lead.create.after', $lead);
            $isNewLead = true;
        }

        // 6. Record Activity Note under Lead
        if ($lead) {
            $activityTitle = $isNewLead
                ? "Web Form Lead Submission: {$title}"
                : "New Enquiry: {$title}";

            $activityComment = ! empty($message)
                ? $message
                : "Lead submitted via {$sourceName}.";

            $activity = $this->activityRepository->create([
                'title' => $activityTitle,
                'type' => 'note',
                'comment' => $activityComment,
                'additional' => json_encode($request->except(['_token'])),
                'schedule_from' => now(),
                'schedule_to' => now(),
                'is_done' => 1,
                'user_id' => $lead->user_id ?? 1,
            ]);

            if (method_exists($activity, 'leads')) {
                $activity->leads()->syncWithoutDetaching([$lead->id]);
            }

            if ($person && method_exists($activity, 'persons')) {
                $activity->persons()->syncWithoutDetaching([$person->id]);
            }

            $lead->touch();
        }

        if (! $isNewLead) {
            if ($lead) {
                CrmNotificationService::notifyLeadCreated($lead, $sourceName);
            }

            return response()->json([
                'success' => true,
                'is_new_lead' => false,
                'lead_id' => $lead?->id,
                'person_id' => $person?->id,
                'person_name' => $person?->name,
                'pipeline_id' => $lead?->lead_pipeline_id ?? $pipeline?->id,
                'pipeline_name' => $lead?->pipeline?->name ?? $pipeline?->name,
                'stage_name' => $lead?->stage?->name ?? 'New',
                'service' => $rawService ?: ($pipeline ? "{$pipeline->name} Enquiry" : 'General Enquiry'),
                'message' => 'Enquiry successfully recorded and linked to existing active lead.',
            ], 200);
        }

        return response()->json([
            'success' => true,
            'is_new_lead' => true,
            'lead_id' => $lead?->id,
            'person_id' => $person?->id,
            'person_name' => $person?->name,
            'lead_type' => $type?->name ?? 'Customer',
            'pipeline_id' => $pipeline?->id,
            'pipeline_name' => $pipeline?->name,
            'stage_name' => $stage?->name ?? 'New',
            'service' => $rawService ?: ($pipeline ? "{$pipeline->name} Enquiry" : 'General Enquiry'),
            'source' => $source?->name ?? 'Web Form',
            'message' => 'New lead created successfully.',
        ], 201);
    }

    /**
     * Find Attribute Option ID by code and option name.
     */
    protected function findAttributeOptionId(string $attributeCode, string $optionName): ?int
    {
        $opt = AttributeOption::whereHas('attribute', function ($q) use ($attributeCode) {
            $q->where('code', $attributeCode)->where('entity_type', 'leads');
        })
            ->where('name', 'like', "%{$optionName}%")
            ->first();

        return $opt?->id;
    }
}
