<?php

namespace Webkul\Admin\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Webkul\Activity\Models\Activity;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Admin\Services\CrmNotificationService;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Models\AuuraEnquiryScheme;
use Webkul\Lead\Models\Stage;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\SourceRepository;
use Webkul\Lead\Repositories\TypeRepository;
use Webkul\Lead\Services\AuuraCustomerService;
use Webkul\Product\Services\AuuraSchemeService;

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

        // Scheme parameters from Auura App (supports schemeId or scheme_id)
        $rawSchemeId = trim((string) ($request->input('schemeId') ?? $request->input('scheme_id') ?? $request->input('scheme', '')));
        $inputSchemeName = trim((string) ($request->input('schemeName') ?? $request->input('scheme_name', '')));
        $inputPartnerName = trim((string) ($request->input('partnerName') ?? $request->input('partner_name', '')));
        $inputChitValue = $request->input('chitValue') !== null
            ? (float) $request->input('chitValue')
            : ($request->input('chit_value') !== null ? (float) $request->input('chit_value') : null);
        $plan = trim((string) ($request->input('plan') ?? $request->input('chit_plan', '')));

        // Automatically resolve scheme metadata from products if scheme_id is provided
        $resolvedSchemeName = $inputSchemeName;
        $resolvedPartnerName = $inputPartnerName;
        $resolvedChitValue = $inputChitValue ?? ($amount > 0 ? $amount : null);

        if (! empty($rawSchemeId)) {
            $product = DB::table('products')->where('auura_scheme_id', $rawSchemeId)->first();
            if (! $product && ! empty($inputSchemeName)) {
                $product = DB::table('products')->where('name', $inputSchemeName)->first();
            }

            if ($product) {
                // Check scheme lifecycle eligibility
                if ((isset($product->status) && in_array(strtoupper($product->status), ['INACTIVE', 'CLOSED', 'EXPIRED', 'TERMINATED'], true))
                    || (isset($product->is_active) && ! $product->is_active)
                    || (isset($product->description) && str_contains(strtoupper($product->description), '[INACTIVE]'))
                ) {
                    return response()->json([
                        'success' => false,
                        'message' => "The selected scheme '{$rawSchemeId}' is no longer eligible for new enquiries.",
                        'errors' => [
                            'schemeId' => ["The selected scheme '{$rawSchemeId}' is no longer eligible for new enquiries."],
                        ],
                    ], 422);
                }

                $resolvedSchemeName = $resolvedSchemeName ?: $product->name;
                $resolvedPartnerName = $resolvedPartnerName ?: $product->partner_name;
                $resolvedChitValue = $resolvedChitValue ?: (float) ($product->chit_value ?? $product->price);
            } else {
                // Fetch directly from Auura Hasura GraphQL via AuuraSchemeService
                try {
                    $schemeService = app(AuuraSchemeService::class);
                    $schemeData = $schemeService->getSchemeFullDetails($rawSchemeId);

                    if ($schemeData) {
                        if (isset($schemeData['status']) && in_array(strtoupper($schemeData['status']), ['INACTIVE', 'CLOSED', 'EXPIRED', 'TERMINATED'], true)) {
                            return response()->json([
                                'success' => false,
                                'message' => "The selected scheme '{$rawSchemeId}' is {$schemeData['status']} and no longer eligible for new enquiries.",
                                'errors' => [
                                    'schemeId' => ["The selected scheme '{$rawSchemeId}' is no longer eligible for new enquiries."],
                                ],
                            ], 422);
                        }
                        $resolvedSchemeName = $resolvedSchemeName ?: ($schemeData['name'] ?? null);
                        $resolvedPartnerName = $resolvedPartnerName ?: ($schemeData['partner']['organization']['name'] ?? null);
                        $resolvedChitValue = $resolvedChitValue ?: (isset($schemeData['total_chit_value']) ? (float) $schemeData['total_chit_value'] : null);

                        // Cache in products table for fast lookups
                        DB::table('products')->updateOrInsert(
                            ['auura_scheme_id' => $rawSchemeId],
                            [
                                'name' => $resolvedSchemeName,
                                'partner_name' => $resolvedPartnerName,
                                'chit_value' => $resolvedChitValue,
                                'price' => $resolvedChitValue ?? 0,
                                'chit_type' => $schemeData['chit_type'] ?? null,
                                'auction_method' => $schemeData['auction_type'] ?? null,
                                'start_date' => ! empty($schemeData['start_date']) ? date('Y-m-d', strtotime($schemeData['start_date'])) : null,
                                'max_ceiling_value' => (! empty($schemeData['partner']['chit_max']) && is_numeric($schemeData['partner']['chit_max']) && (float) $schemeData['partner']['chit_max'] > 0) ? (float) $schemeData['partner']['chit_max'] : null,
                                'min_ceiling_value' => (! empty($schemeData['partner']['chit_min']) && is_numeric($schemeData['partner']['chit_min']) && (float) $schemeData['partner']['chit_min'] > 0) ? (float) $schemeData['partner']['chit_min'] : null,
                                'updated_at' => now(),
                                'created_at' => now(),
                            ]
                        );
                    }
                } catch (\Throwable $e) {
                    Log::warning('[WebFormApiController] Could not fetch scheme details via GraphQL for '.$rawSchemeId.': '.$e->getMessage());
                }
            }

            if ($resolvedChitValue && $amount == 0) {
                $amount = $resolvedChitValue;
            }
        }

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

        // If pipeline still not resolved, infer from schemeId (schemes belong to Chits)
        if (! $pipeline && ! empty($rawSchemeId)) {
            $pipeline = $this->pipelineRepository->getModel()->where('name', 'Chits')->first();
        }

        // Fallback to Default Pipeline
        if (! $pipeline) {
            $pipeline = $this->pipelineRepository->getDefaultPipeline();
        }

        // Enforce that schemeId is strictly mandatory for Chits pipeline
        if ($pipeline && str_contains(strtolower($pipeline->name), 'chit') && empty($rawSchemeId)) {
            return response()->json([
                'success' => false,
                'message' => 'The schemeId field is mandatory for Chits pipeline enquiries.',
                'errors' => [
                    'schemeId' => ['The schemeId field is mandatory for Chits pipeline enquiries.'],
                ],
            ], 422);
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

        // Title resolution: Generate meaningful content describing the enquiry instead of redundant "Auura App - Name - Pipeline"
        $title = trim((string) $request->input('title', ''));
        if (empty($title)) {
            $titleParts = [];

            // If pipeline is Loans or Insurance, prioritize the loan/insurance service in title
            if ($pipeline && ! str_contains(strtolower($pipeline->name), 'chit')) {
                if (! empty($rawService)) {
                    $titleParts[] = "{$rawService} Enquiry";
                } else {
                    $titleParts[] = "{$pipeline->name} Enquiry";
                }
                if ($amount > 0) {
                    $titleParts[] = '(₹'.number_format($amount).')';
                }
            } else {
                // 1. Chit Scheme enquiry
                if (! empty($resolvedSchemeName)) {
                    $titleParts[] = $resolvedSchemeName;
                    if (! empty($rawSchemeId) && $rawSchemeId !== $resolvedSchemeName) {
                        $titleParts[] = "({$rawSchemeId})";
                    }
                } elseif (! empty($rawSchemeId)) {
                    $titleParts[] = "Scheme {$rawSchemeId}";
                }

                if (! empty($plan)) {
                    $titleParts[] = "• {$plan} Plan";
                }

                if ($amount > 0) {
                    $titleParts[] = '(₹'.number_format($amount).')';
                }
            }

            // 2. Service enquiry (Loans / Insurance / etc.)
            if (empty($titleParts) && ! empty($rawService)) {
                $titleParts[] = "{$rawService} Enquiry";
                if ($amount > 0) {
                    $titleParts[] = '(₹'.number_format($amount).')';
                }
            }

            // 3. Fallback: message or pipeline enquiry
            if (empty($titleParts)) {
                if (! empty($message)) {
                    $titleParts[] = Str::limit($message, 50);
                } elseif ($pipeline) {
                    $titleParts[] = "{$pipeline->name} Enquiry";
                } else {
                    $titleParts[] = 'Customer Enquiry';
                }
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

                // If lead previously had a generic or redundant title (like "Auura App - Name - Pipeline"), update to meaningful enquiry content
                if (str_starts_with($lead->title ?? '', 'Auura App -') || str_starts_with($lead->title ?? '', 'Lead -') || str_contains($lead->title ?? '', " - {$person->name} - ")) {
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

        // 6. Record Scheme or Service Enquiry & Activity Note under Lead
        $enquiryScheme = null;
        $shouldRecordEnquiry = ! empty($rawSchemeId)
            || ! empty($resolvedSchemeName)
            || ! empty($rawService)
            || ($sourceName === 'Auura App')
            || ! $isNewLead;

        if ($lead && $shouldRecordEnquiry) {
            $serviceNameVal = $rawService ?: ($pipeline ? "{$pipeline->name} Enquiry" : 'General Enquiry');

            $enquiryScheme = AuuraEnquiryScheme::create([
                'lead_id' => $lead->id,
                'person_id' => $person?->id,
                'scheme_id' => ! empty($rawSchemeId) ? $rawSchemeId : null,
                'service_name' => ! empty($rawSchemeId) ? ($rawService ?: null) : $serviceNameVal,
                'plan' => ! empty($plan) ? $plan : null,
                'status' => 'New',
                'notes' => ! empty($message) ? $message : null,
            ]);
        }

        if ($lead) {
            $activityTitle = $isNewLead
                ? "📱 Auura App Lead Submission: {$title}"
                : ($enquiryScheme
                    ? '📱 New Auura App Enquiry: '.($enquiryScheme->scheme_name ?: $title)
                    : "📱 New Auura App Inquiry: {$title}");

            $activityComment = ! empty($message)
                ? $message
                : ($enquiryScheme
                    ? "Enquiry for '{$enquiryScheme->scheme_name}' submitted from Auura App."
                    : 'Lead submitted from Auura App.');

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
            // Trigger CRM in-app notification for repeat/subsequent enquiry on existing lead
            if ($lead) {
                if ($enquiryScheme) {
                    CrmNotificationService::notifyLeadEnquiryReceived($lead, $enquiryScheme, $sourceName, $message);
                } else {
                    CrmNotificationService::notifyLeadCreated($lead, $sourceName);
                }
            }

            // Return 200 OK with enquiry details linked to existing active lead
            $resp = [
                'success' => true,
                'is_new_lead' => false,
                'lead_id' => $lead?->id,
                'enquiry_id' => $enquiryScheme?->id,
                'person_id' => $person?->id,
                'person_name' => $person?->name,
                'pipeline_id' => $lead?->lead_pipeline_id ?? $pipeline?->id,
                'pipeline_name' => $lead?->pipeline?->name ?? $pipeline?->name,
                'stage_name' => $lead?->stage?->name ?? 'New',
                'service' => $rawService ?: ($enquiryScheme?->scheme_name ?: ($pipeline ? "{$pipeline->name} Enquiry" : 'General Enquiry')),
                'enquiry_status' => $enquiryScheme?->status ?? 'New',
                'message' => 'Enquiry successfully recorded and linked to existing active lead.',
            ];

            if (! empty($enquiryScheme?->scheme_id)) {
                $resp['schemeId'] = $enquiryScheme->scheme_id;
                $resp['scheme_name'] = $enquiryScheme->scheme_name;
            }

            return response()->json($resp, 200);
        }

        $resp = [
            'success' => true,
            'is_new_lead' => true,
            'lead_id' => $lead?->id,
            'enquiry_id' => $enquiryScheme?->id,
            'person_id' => $person?->id,
            'person_name' => $person?->name,
            'lead_type' => $type?->name ?? 'Customer',
            'pipeline_id' => $pipeline?->id,
            'pipeline_name' => $pipeline?->name,
            'stage_name' => $stage?->name ?? 'New',
            'service' => $rawService ?: ($enquiryScheme?->scheme_name ?: ($pipeline ? "{$pipeline->name} Enquiry" : 'General Enquiry')),
            'enquiry_status' => $enquiryScheme?->status ?? 'New',
            'source' => $source?->name ?? 'Web Form',
            'message' => 'New lead created successfully.',
        ];

        if (! empty($enquiryScheme?->scheme_id)) {
            $resp['schemeId'] = $enquiryScheme->scheme_id;
            $resp['scheme_name'] = $enquiryScheme->scheme_name;
        }

        return response()->json($resp, 201);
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

    /**
     * Trigger fallback sync of Auura assigned schemes for a lead or customer.
     */
    public function syncAuuraSchemes(Request $request): JsonResponse
    {
        $leadId = $request->input('lead_id');
        $customerId = $request->input('customer_id');
        $phone = $request->input('phone');

        $lead = null;

        if ($leadId) {
            $lead = $this->leadRepository->find($leadId);
        } elseif ($customerId) {
            // Find lead by Auura customer ID recorded in activities
            $activity = Activity::whereIn('title', ['Auura Migration Completed', 'Auura Migration Reused'])
                ->where('comment', 'like', "%{$customerId}%")
                ->latest('id')
                ->first();

            if ($activity) {
                $lead = $activity->leads()->latest('leads.id')->first();
            }
        } elseif ($phone) {
            $cleanPhone = preg_replace('/\D/', '', (string) $phone);
            $phone10 = strlen($cleanPhone) >= 10 ? substr($cleanPhone, -10) : $cleanPhone;

            $person = $this->personRepository->getModel()
                ->where('contact_numbers', 'like', "%{$phone10}%")
                ->first();

            if ($person) {
                $lead = $person->leads()->latest('leads.id')->first();
            }
        }

        if (! $lead) {
            return response()->json([
                'success' => false,
                'message' => 'Lead not found for the provided parameters.',
            ], 404);
        }

        $service = app(AuuraCustomerService::class);
        $synced = $service->syncCustomerSchemesFromAuura($lead);
        $lead->refresh();
        $lead->load(['products.product', 'stage', 'pipeline']);

        return response()->json([
            'success' => true,
            'lead_id' => $lead->id,
            'title' => $lead->title,
            'stage' => $lead->stage?->name,
            'stage_code' => $lead->stage?->code,
            'lead_value' => (float) $lead->lead_value,
            'schemes_synced' => $synced,
            'assigned_schemes' => $lead->products->map(fn ($p) => [
                'name' => $p->product?->name,
                'auura_scheme_id' => $p->product?->auura_scheme_id,
                'auura_assignment_id' => $p->auura_assignment_id,
                'price' => (float) $p->price,
            ]),
            'message' => $synced ? 'Schemes synced successfully and lead updated to Won stage.' : 'No new assigned schemes to sync or lead already up-to-date.',
        ]);
    }

    /**
     * Fetch customer scheme enquiries for Auura Mobile / Web App.
     */
    public function getEnquiries(Request $request): JsonResponse
    {
        $phone = $request->query('phone');
        $customerId = $request->query('customer_id') ?? $request->query('customerId');
        $enquiryId = $request->query('enquiry_id') ?? $request->query('enquiryId');
        $leadId = $request->query('lead_id') ?? $request->query('leadId');
        $schemeId = $request->query('schemeId') ?? $request->query('scheme_id');

        $query = AuuraEnquiryScheme::query()
            ->with(['lead.pipeline', 'lead.stage', 'person']);

        if (! empty($enquiryId)) {
            $query->where('id', $enquiryId);
        } elseif (! empty($leadId)) {
            $query->where('lead_id', $leadId);
        } elseif (! empty($schemeId)) {
            $query->where('scheme_id', $schemeId);
        } elseif (! empty($phone)) {
            $cleanPhone = preg_replace('/\D/', '', (string) $phone);
            $phone10 = strlen($cleanPhone) >= 10 ? substr($cleanPhone, -10) : $cleanPhone;

            $query->whereHas('person', function ($q) use ($phone10) {
                $q->where('contact_numbers', 'like', "%{$phone10}%");
            });
        } elseif (! empty($customerId)) {
            $activity = Activity::whereIn('title', ['Auura Migration Completed', 'Auura Migration Reused'])
                ->where('comment', 'like', "%{$customerId}%")
                ->latest('id')
                ->first();

            $linkedLeadId = $activity?->leads()->latest('leads.id')->value('leads.id');

            if ($linkedLeadId) {
                $query->where('lead_id', $linkedLeadId);
            } else {
                return response()->json([
                    'success' => true,
                    'count' => 0,
                    'data' => [],
                ]);
            }
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Please provide phone, customer_id, lead_id, enquiry_id, or schemeId.',
            ], 400);
        }

        $enquiries = $query->orderBy('id', 'desc')->get();

        return response()->json([
            'success' => true,
            'count' => $enquiries->count(),
            'data' => $enquiries->map(function ($item) {
                $enq = [
                    'enquiry_id' => $item->id,
                    'lead_id' => $item->lead_id,
                    'person_id' => $item->person_id,
                    'pipeline' => $item->lead?->pipeline?->name,
                    'service' => $item->scheme_name,
                    'status' => $item->status,
                    'notes' => $item->notes,
                    'enquired_at' => $item->created_at?->format('Y-m-d H:i:s'),
                    'last_updated' => $item->updated_at?->format('Y-m-d H:i:s'),
                ];

                if (! empty($item->scheme_id)) {
                    $enq['schemeId'] = $item->scheme_id;
                    $enq['scheme_name'] = $item->scheme_name;
                    $enq['partner_name'] = $item->partner_name;
                    $enq['chit_value'] = $item->chit_value !== null ? (float) $item->chit_value : null;
                    $enq['plan'] = $item->plan;
                }

                return $enq;
            }),
        ]);
    }
}
