<?php

namespace Webkul\Admin\Http\Controllers\Lead;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Prettus\Repository\Criteria\RequestCriteria;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Admin\DataGrids\Lead\LeadDataGrid;
use Webkul\Admin\Exports\LeadImportBatchExport;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Http\Requests\LeadForm;
use Webkul\Admin\Http\Requests\MassDestroyRequest;
use Webkul\Admin\Http\Requests\MassUpdateRequest;
use Webkul\Admin\Http\Resources\LeadResource;
use Webkul\Admin\Http\Resources\StageResource;
use Webkul\Admin\Services\CrmNotificationService;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Attribute\Models\AttributeValue;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Attribute\Repositories\AttributeValueRepository;
use Webkul\Contact\Models\Person;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\DataGrid\ColumnTypes\Date as DateColumn;
use Webkul\DataGrid\Enums\DateRangeOptionEnum;
use Webkul\Lead\Contracts\Lead;
use Webkul\Lead\Helpers\MagicAI;
use Webkul\Lead\Jobs\ProcessLeadImportJob;
use Webkul\Lead\Models\AuuraEnquiryScheme;
use Webkul\Lead\Models\LeadImportBatch;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\ProductRepository;
use Webkul\Lead\Repositories\SourceRepository;
use Webkul\Lead\Repositories\StageRepository;
use Webkul\Lead\Repositories\TypeRepository;
use Webkul\Lead\Services\AuuraCustomerService;
use Webkul\Lead\Services\MagicAIService;
use Webkul\Quote\Repositories\QuoteItemRepository;
use Webkul\Quote\Repositories\QuoteRepository;
use Webkul\Tag\Repositories\TagRepository;
use Webkul\User\Models\Group;
use Webkul\User\Models\User;
use Webkul\User\Repositories\UserRepository;

class LeadController extends Controller
{
    /**
     * Const variable for supported types.
     */
    const SUPPORTED_TYPES = 'pdf,bmp,jpeg,jpg,png,webp';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected UserRepository $userRepository,
        protected AttributeRepository $attributeRepository,
        protected SourceRepository $sourceRepository,
        protected TypeRepository $typeRepository,
        protected PipelineRepository $pipelineRepository,
        protected StageRepository $stageRepository,
        protected LeadRepository $leadRepository,
        protected ProductRepository $productRepository,
        protected QuoteItemRepository $quoteItemRepository,
        protected QuoteRepository $quoteRepository,
        protected PersonRepository $personRepository
    ) {
        request()->request->add(['entity_type' => 'leads']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $pipelineId = request('pipeline_id');

        if ($pipelineId !== null) {
            session(['active_lead_pipeline_id' => $pipelineId]);
        } else {
            $pipelineId = session('active_lead_pipeline_id');
        }

        $currentUser = auth()->guard('user')->user();
        $isGlobalAdmin = (! $currentUser || $currentUser->view_permission === 'global' || $currentUser->role?->permission_type === 'all');

        $leadScope = request('lead_scope');

        if ($leadScope !== null) {
            session(['active_lead_scope' => $leadScope]);
        } else {
            $leadScope = session('active_lead_scope', $isGlobalAdmin ? 'all' : 'mine');
        }

        if (request()->ajax()) {
            $targetPipelineId = ($pipelineId && $pipelineId !== 'all') ? (int) $pipelineId : null;
            $syncKey = 'auura_sync_pipeline_'.($targetPipelineId ?? 'all');
            if (! cache()->has($syncKey)) {
                cache()->put($syncKey, true, now()->addMinutes(5));
                try {
                    app(AuuraCustomerService::class)->syncOpenLeadsFromAuura($targetPipelineId);
                } catch (\Throwable $e) {
                    // Fail gracefully so table loading is never interrupted
                }
            }

            return datagrid(LeadDataGrid::class)->process();
        }

        if ($pipelineId === 'all') {
            $pipeline = null;
        } elseif ($pipelineId) {
            $pipeline = $this->pipelineRepository->find($pipelineId) ?: $this->pipelineRepository->getDefaultPipeline();
        } else {
            $pipeline = $this->pipelineRepository->getDefaultPipeline();
        }

        return view('admin::leads.index', [
            'pipeline' => $pipeline,
            'pipelines' => $this->pipelineRepository->all(),
            'columns' => $this->getKanbanColumns(),
            'activeLeadScope' => $leadScope,
        ]);
    }

    /**
     * Returns a listing of the resource.
     */
    public function get($pipelineId = null): JsonResponse
    {
        $pipelineId = $pipelineId ?? request()->route('pipeline_id') ?? request()->query('pipeline_id');

        if ($pipelineId !== null) {
            session(['active_lead_pipeline_id' => $pipelineId]);
        } else {
            $pipelineId = session('active_lead_pipeline_id');
        }

        $currentUser = auth()->guard('user')->user();
        $isGlobalAdmin = (! $currentUser || $currentUser->view_permission === 'global' || $currentUser->role?->permission_type === 'all');

        $leadScope = request()->query('lead_scope');

        if ($leadScope !== null) {
            session(['active_lead_scope' => $leadScope]);
        } else {
            $leadScope = session('active_lead_scope', $isGlobalAdmin ? 'all' : 'mine');
        }

        if ($pipelineId && $pipelineId !== 'all') {
            $pipeline = $this->pipelineRepository->find($pipelineId) ?: $this->pipelineRepository->getDefaultPipeline();
        } else {
            $pipeline = $this->pipelineRepository->getDefaultPipeline();
        }

        // Sync open leads in this pipeline with Auura scheme assignments before reading stages for Kanban (throttled to 5 min cooldown)
        $syncKey = 'auura_sync_pipeline_'.($pipeline?->id ?? 'all');
        if (! cache()->has($syncKey)) {
            cache()->put($syncKey, true, now()->addMinutes(5));
            try {
                app(AuuraCustomerService::class)->syncOpenLeadsFromAuura($pipeline?->id);
            } catch (\Throwable $e) {
                // Fail gracefully so Kanban loading is never interrupted
            }
        }

        if (request()->query('pipeline_stage_id')) {
            $stages = $pipeline->stages->where('id', request()->query('pipeline_stage_id'));
        } else {
            $stages = $pipeline->stages;
        }

        $rawSearch = request()->query('search', '');
        $searchTerm = trim(request()->query('search_term', ''));
        $nullFields = [];
        if (! empty($rawSearch)) {
            $searchParts = array_filter(explode(';', $rawSearch));
            $cleanParts = [];
            foreach ($searchParts as $part) {
                if (strpos($part, ':') !== false) {
                    [$field, $val] = explode(':', $part, 2);
                    $valList = explode(',', $val);
                    if (in_array('null', $valList, true) || in_array('__null__', $valList, true) || in_array('unassigned', $valList, true)) {
                        $nullFields[] = $field;
                    } elseif ($field === 'title' && empty($searchTerm)) {
                        $searchTerm = trim($val);
                    } else {
                        $cleanParts[] = $part;
                    }
                }
            }
            request()->merge([
                'search' => ! empty($cleanParts) ? implode(';', $cleanParts) : null,
            ]);
        }

        foreach ($stages as $stage) {
            /**
             * We have to create a new instance of the lead repository every time, which is
             * why we're not using the injected one.
             */
            $query = app(LeadRepository::class)
                ->pushCriteria(app(RequestCriteria::class))
                ->where([
                    'lead_pipeline_id' => $pipeline->id,
                    'lead_pipeline_stage_id' => $stage->id,
                ]);

            if (! empty($searchTerm)) {
                $cleanSearchTerm = ltrim($searchTerm, '#');
                $query->where(function ($q) use ($searchTerm, $cleanSearchTerm) {
                    $q->where('leads.title', 'like', "%{$searchTerm}%");

                    if (is_numeric($cleanSearchTerm)) {
                        $q->orWhere('leads.id', (int) $cleanSearchTerm);
                    }

                    $q->orWhereHas('person', function ($personQ) use ($searchTerm) {
                        $personQ->where('name', 'like', "%{$searchTerm}%")
                            ->orWhere('contact_numbers', 'like', "%{$searchTerm}%")
                            ->orWhere('emails', 'like', "%{$searchTerm}%");
                    });

                    $q->orWhereHas('enquiry_schemes', function ($schemeQ) use ($searchTerm) {
                        $schemeQ->where('scheme_id', 'like', "%{$searchTerm}%")
                            ->orWhere('service_name', 'like', "%{$searchTerm}%")
                            ->orWhere('plan', 'like', "%{$searchTerm}%");
                    });

                    $q->orWhereHas('products.product', function ($productQ) use ($searchTerm) {
                        $productQ->where('name', 'like', "%{$searchTerm}%");
                    });

                    $q->orWhereHas('user', function ($userQ) use ($searchTerm) {
                        $userQ->where('name', 'like', "%{$searchTerm}%");
                    });
                });
            }

            foreach ($nullFields as $field) {
                if (str_contains($field, '.')) {
                    [$relation, $relField] = explode('.', $field, 2);
                    $query->whereDoesntHave($relation);
                } else {
                    $query->whereNull('leads.'.$field);
                }
            }

            if ($userIds = bouncer()->getAuthorizedUserIds()) {
                $otherBranchIds = bouncer()->getOtherBranchIdentifiers();

                $targetUserIds = ($leadScope === 'mine')
                    ? [$currentUser->id]
                    : $userIds;

                $query->where(function ($q) use ($targetUserIds, $otherBranchIds) {
                    $q->whereIn('leads.user_id', $targetUserIds)
                        ->orWhere(function ($subQ) use ($otherBranchIds) {
                            $subQ->whereNull('leads.user_id');

                            if (! empty($otherBranchIds)) {
                                $subQ->whereDoesntHave('attribute_values', function ($attrQ) use ($otherBranchIds) {
                                    $attrQ->whereHas('attribute', function ($a) {
                                        $a->where('entity_type', 'leads')
                                            ->whereIn('code', ['branch', 'branches', 'lead_branch']);
                                    })->where(function ($valQ) use ($otherBranchIds) {
                                        $valQ->whereIn('integer_value', $otherBranchIds)
                                            ->orWhereIn('text_value', $otherBranchIds);
                                    });
                                });
                            }
                        });
                });
            } elseif ($isGlobalAdmin && $leadScope === 'mine') {
                $query->where(function ($q) use ($currentUser) {
                    $q->where('leads.user_id', $currentUser->id)
                        ->orWhereNull('leads.user_id');
                });
            }

            $this->applyDateRangeFilters($query);

            $stage->lead_value = (clone $query)->sum('lead_value');

            $data[$stage->sort_order] = (new StageResource($stage))->jsonSerialize();

            $data[$stage->sort_order]['leads'] = [
                'data' => LeadResource::collection($paginator = $query->with([
                    'tags',
                    'type',
                    'source',
                    'user',
                    'person',
                    'person.organization',
                    'pipeline',
                    'pipeline.stages',
                    'stage',
                    'attribute_values',
                    'products.product',
                    'enquiry_schemes',
                ])->orderBy('updated_at', 'desc')->paginate(10)),

                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'from' => $paginator->firstItem(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'to' => $paginator->lastItem(),
                    'total' => $paginator->total(),
                ],
            ];
        }

        return response()->json($data ?? []);
    }

    /**
     * Ping lead view to update active viewers in cache.
     *
     * @param  int  $id
     */
    public function ping($id): JsonResponse
    {
        $user = auth()->guard('user')->user();

        if ($user) {
            $key = 'lead_viewers_'.$id;
            $viewers = cache()->get($key, []);

            $viewers[$user->id] = [
                'id' => $user->id,
                'name' => $user->name,
                'initials' => substr($user->name, 0, 1),
                'last_ping' => time(),
            ];

            // Remove viewers inactive for > 15 seconds
            $viewers = array_filter($viewers, function ($v) {
                return $v['last_ping'] >= (time() - 15);
            });

            cache()->put($key, $viewers, now()->addMinutes(1));
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Get active viewers for all leads on the board.
     */
    public function activeViewers(): JsonResponse
    {
        // Get all cache keys starting with 'lead_viewers_'
        // Since we can't easily search Redis/File cache directly for prefix in a safe cross-driver way,
        // we can fetch the active pipeline leads and check their cache keys.
        $pipeline = request('pipeline_id')
            ? $this->pipelineRepository->find(request('pipeline_id'))
            : $this->pipelineRepository->getDefaultPipeline();

        $leads = app(LeadRepository::class)
            ->where('lead_pipeline_id', $pipeline->id)
            ->get(['id']);

        $result = [];
        foreach ($leads as $lead) {
            $key = 'lead_viewers_'.$lead->id;
            $viewers = cache()->get($key, []);
            $activeViewers = array_filter($viewers, function ($v) {
                return $v['last_ping'] >= (time() - 15);
            });
            if (! empty($activeViewers)) {
                $result[$lead->id] = array_values($activeViewers);
            }
        }

        return response()->json($result);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $attributes = $this->attributeRepository
            ->where('entity_type', 'leads')
            ->whereNotIn('code', [
                'urgency_level',
                'existing_customer_id',
                'existing_partner_id',
                'lead_category',
                'lead_value',
                'expected_close_date',
                'preferred_language',
                'partner_contact_designation',
                'partner_entity_type',
                'licensing_registration',
                'operating_regions',
                'services_distributed',
                'org_structure_type',
                'expected_monthly_volume',
                'chit_type',
                'chit_value',
                'chit_duration',
                'chit_monthly_payment',
                'chit_plan',
                'loan_type',
                'loan_required_value',
                'loan_duration',
                'loan_cibil_score',
                'loan_rate_of_interest',
                'insurance_type',
                'insurance_sum_assured',
                'insurance_yearly_premium',
                'insurance_monthly_premium',
                'first_call_date',
                'last_call_date',
                'link_shared',
            ])
            ->where(function ($query) {
                $query->whereIn('code', ['description', 'title', 'lead_type_id', 'lead_source_id', 'user_id', 'branch'])
                    ->orWhere('is_user_defined', 1);
            })
            ->orderBy('sort_order', 'asc')
            ->get();

        $pipelineId = request('pipeline_id');
        if (! $pipelineId && request('stage_id')) {
            $pipelineId = $this->stageRepository->find(request('stage_id'))?->lead_pipeline_id;
        }
        if (! $pipelineId && session('active_lead_pipeline_id') && session('active_lead_pipeline_id') !== 'all') {
            $pipelineId = session('active_lead_pipeline_id');
        }

        $pipeline = $pipelineId
            ? ($this->pipelineRepository->find($pipelineId) ?: $this->pipelineRepository->getDefaultPipeline())
            : $this->pipelineRepository->getDefaultPipeline();

        $isPartnerPipeline = $pipeline && (str_contains(strtolower($pipeline->name), 'partner') || $pipeline->id == 161);

        return view('admin::leads.create', compact('attributes', 'pipeline', 'isPartnerPipeline'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(LeadForm $request): RedirectResponse|JsonResponse
    {
        Event::dispatch('lead.create.before');

        $data = $request->all();

        $data['status'] = 1;

        if (request()->has('quick_add') && empty($data['user_id'])) {
            $data['user_id'] = auth()->guard('user')->user()->id;
        }

        if (! empty($data['lead_pipeline_stage_id'])) {
            $stage = $this->stageRepository->findOrFail($data['lead_pipeline_stage_id']);

            $data['lead_pipeline_id'] = $stage->lead_pipeline_id;
        } else {
            if (empty($data['lead_pipeline_id'])) {
                $pipeline = $this->pipelineRepository->getDefaultPipeline();

                $data['lead_pipeline_id'] = $pipeline->id;
            } else {
                $pipeline = $this->pipelineRepository->findOrFail($data['lead_pipeline_id']);
            }

            $stage = $pipeline->stages()->first();

            $data['lead_pipeline_stage_id'] = $stage->id;
        }

        $targetPipeline = $this->pipelineRepository->find($data['lead_pipeline_id']);
        if ($targetPipeline) {
            $isTargetPartnerPipeline = str_contains(strtolower($targetPipeline->name), 'partner') || $targetPipeline->id == 161;
            $isTargetDefaultPipeline = $targetPipeline->is_default || $targetPipeline->id == 1;
            $isTargetProductPipeline = ! $isTargetDefaultPipeline && ! $isTargetPartnerPipeline;

            if ($isTargetPartnerPipeline) {
                if (isset($data['lead_type_id']) && (int) $data['lead_type_id'] === 2) {
                    $err = 'Customer leads cannot be placed in Partners Onboarding pipeline. They can only be placed in product pipelines (Chits, Loans, Insurance).';
                    if (request()->ajax() || request()->wantsJson()) {
                        return response()->json(['message' => $err, 'errors' => ['lead_type_id' => [$err]]], 422);
                    }
                    session()->flash('error', $err);

                    return redirect()->back()->withInput();
                }
                $data['lead_type_id'] = 1;
            } elseif ($isTargetProductPipeline) {
                if (isset($data['lead_type_id']) && (int) $data['lead_type_id'] === 1) {
                    $err = 'Partner leads cannot be placed in product pipelines (Chits, Loans, Insurance). They can only be placed in Partners Onboarding.';
                    if (request()->ajax() || request()->wantsJson()) {
                        return response()->json(['message' => $err, 'errors' => ['lead_type_id' => [$err]]], 422);
                    }
                    session()->flash('error', $err);

                    return redirect()->back()->withInput();
                }
                $data['lead_type_id'] = 2;
            }
        }

        if (isset($data['lead_type_id']) && (int) $data['lead_type_id'] === 1) {
            unset($data['products']);
        }

        if (in_array($stage->code, ['won', 'lost'])) {
            $data['closed_at'] = Carbon::now();
        }

        if ($this->isPartnerPipeline($targetPipeline) && $this->isOnboardingStage($stage)) {
            $fakeLead = new \Webkul\Lead\Models\Lead;
            $fakeLead->setRelation('person', new Person($data['person'] ?? []));
            if ($err = $this->validatePartnerOnboardingContact($fakeLead, $data)) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json([
                        'message' => $err,
                        'errors' => ['person.emails' => [$err]],
                    ], 422);
                }
                session()->flash('error', $err);

                return redirect()->back()->withInput();
            }
        }

        $existingPersonId = $this->leadRepository->findExistingPersonId($data);

        if ($existingPersonId) {
            $activeLead = $this->leadRepository->getActiveLeadInPipeline($existingPersonId, (int) $data['lead_pipeline_id']);

            if ($activeLead) {
                $pipelineName = $activeLead->pipeline?->name ?? 'this pipeline';
                $stageName = $activeLead->stage?->name ?? 'Active';
                $errorMessage = "This customer already has an active lead in {$pipelineName} (Lead #{$activeLead->id} in stage '{$stageName}'). A customer can only have one active lead per pipeline until marked Converted or Not Interested.";

                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json([
                        'message' => $errorMessage,
                        'errors' => [
                            'person' => [$errorMessage],
                        ],
                    ], 422);
                }

                session()->flash('error', $errorMessage);

                return redirect()->back()->withInput();
            }
        }

        $lead = $this->leadRepository->create($data);

        $this->detachLeadSchemesIfPartner($lead, 'created as Partner');

        Event::dispatch('lead.create.after', $lead);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'message' => trans('admin::app.leads.create-success'),
                'data' => new LeadResource($lead),
            ]);
        }

        session()->flash('success', trans('admin::app.leads.create-success'));

        if (! empty($data['lead_pipeline_id'])) {
            $params['pipeline_id'] = $data['lead_pipeline_id'];
        }

        return redirect()->route('admin.leads.index', $params ?? []);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id): View
    {
        $lead = $this->leadRepository->findOrFail($id);
        $lead->load(['products.product', 'person']);

        $this->preventUnauthorizedAccess($lead->user_id, $lead);

        $attributes = $this->attributeRepository
            ->where('entity_type', 'leads')
            ->where(function ($query) {
                $query->whereIn('code', ['description', 'title', 'lead_value', 'lead_type_id', 'lead_source_id', 'expected_close_date', 'user_id'])
                    ->orWhere('is_user_defined', 1);
            })
            ->orderBy('sort_order', 'asc')
            ->get();

        $pipelineName = strtolower($lead->pipeline?->name ?? '');
        $isPartner = stripos($pipelineName, 'partner') !== false || ($lead->lead_category === 'Business Partner');

        $customerCodes = ['city_pincode', 'existing_customer_id', 'scheme_intent', 'employment_type', 'monthly_income_range', 'urgency_level'];
        $partnerCodes = [
            'partner_agency_name',
            'partner_address',
            'partner_branches',
            'partner_years_of_service',
            'partner_commission_type',
            'partner_commission_percentage',
            'partner_preferred_customer',
            'partner_contact_designation',
            'existing_partner_id',
            'partner_entity_type',
            'org_structure_type',
            'services_distributed',
            'operating_regions',
            'licensing_registration',
            'expected_monthly_volume',
        ];

        if ($isPartner) {
            $attributes = $attributes->reject(fn ($a) => in_array($a->code, $customerCodes));
        } else {
            $attributes = $attributes->reject(fn ($a) => in_array($a->code, $partnerCodes));
        }

        return view('admin::leads.edit', compact('lead', 'attributes'));
    }

    /**
     * Display a resource.
     */
    public function view(int $id)
    {
        $lead = $this->leadRepository->findOrFail($id);
        $lead->load(['products.product', 'person', 'stage', 'enquiry_schemes']);

        /*
        // Check if customer was assigned a scheme in Auura App; if so, sync scheme and update to won (commented out per requirement)
        if ($lead->stage?->code !== 'won') {
            try {
                $synced = app(AuuraCustomerService::class)->syncCustomerSchemesFromAuura($lead);
                if ($synced) {
                    $lead->refresh();
                    $lead->load(['products.product', 'person', 'stage', 'enquiry_schemes']);
                }
            } catch (\Throwable $e) {
                // Fail gracefully so view display is never interrupted
            }
        }
        */

        $userIds = bouncer()->getAuthorizedUserIds();

        if ($userIds) {
            $otherBranchIds = bouncer()->getOtherBranchIdentifiers();

            if ($lead->user_id !== null && ! in_array($lead->user_id, $userIds)) {
                return redirect()->route('admin.leads.index');
            }

            if ($lead->user_id === null && ! empty($otherBranchIds)) {
                $leadBranch = $lead->branch;
                if ($leadBranch && in_array($leadBranch, $otherBranchIds)) {
                    return redirect()->route('admin.leads.index');
                }
            }
        }

        if ($lead->lead_pipeline_id) {
            session(['active_lead_pipeline_id' => $lead->lead_pipeline_id]);
        }

        if (request()->ajax() || request()->wantsJson()) {
            $resourceData = (new LeadResource($lead))->toArray(request());

            return response()->json([
                'data' => array_merge([
                    'id' => $lead->id,
                    'user_id' => $lead->user_id,
                    'user' => $lead->user ? ['id' => $lead->user->id, 'name' => $lead->user->name] : null,
                    'lead_pipeline_id' => $lead->lead_pipeline_id,
                    'lead_pipeline_stage_id' => $lead->lead_pipeline_stage_id,
                ], $resourceData),
            ]);
        }

        $allPipelines = $this->pipelineRepository->with('stages')->all();

        return view('admin::leads.view', compact('lead', 'allPipelines'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(LeadForm $request, int $id): RedirectResponse|JsonResponse
    {
        $existingLead = $this->leadRepository->findOrFail($id);

        $this->preventUnauthorizedAccess($existingLead->user_id, $existingLead);

        Event::dispatch('lead.update.before', $id);

        $data = $request->all();

        // Lead Type lock: if already set, non-super-admins cannot change it
        if (isset($data['lead_type_id']) && ! empty($existingLead->lead_type_id) && $existingLead->lead_type_id != $data['lead_type_id']) {
            $currentUser = auth()->guard('user')->user();
            $isSuperAdmin = $currentUser?->role?->permission_type === 'all';

            if (! $isSuperAdmin) {
                if (request()->ajax()) {
                    return response()->json([
                        'message' => 'Lead Type is permanently locked and cannot be changed.',
                    ], 422);
                }

                session()->flash('error', 'Lead Type is permanently locked and cannot be changed.');

                return redirect()->back();
            }
        }

        $existingPipeline = $existingLead->pipeline;
        $isExistingPartnerPipeline = $existingPipeline && (str_contains(strtolower($existingPipeline->name), 'partner') || in_array((int) $existingPipeline->id, [7, 26, 161], true));
        $isExistingDefaultPipeline = $existingPipeline && ($existingPipeline->is_default || $existingPipeline->id == 1);
        $isExistingProductPipeline = $existingPipeline && ! $isExistingDefaultPipeline && ! $isExistingPartnerPipeline;

        // Dedicated pipeline type locks
        if (isset($data['lead_type_id'])) {
            $newTypeId = (int) $data['lead_type_id'];
            if ($isExistingProductPipeline && $newTypeId !== 2) {
                $err = 'Leads in product pipelines (Chits, Loans, Insurance) are locked to Customer type.';
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                session()->flash('error', $err);

                return redirect()->back();
            }
            if ($isExistingPartnerPipeline && $newTypeId !== 1) {
                $err = 'Leads in Partners Onboarding pipeline are locked to Partner type.';
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                session()->flash('error', $err);

                return redirect()->back();
            }
        }

        // Auura Services Chits lock: if already set to Chits, non-super-admins cannot change it
        if (isset($data['primary_service_interest']) || isset($data['auura_services'])) {
            $currentServiceVal = $existingLead->primary_service_interest ?? $existingLead->auura_services;
            $serviceAttr = Attribute::where('entity_type', 'leads')
                ->whereIn('code', ['primary_service_interest', 'auura_services'])
                ->with('options')
                ->first();
            $chitOptionId = $serviceAttr?->options?->first(fn ($opt) => stripos($opt->name, 'chit') !== false)?->id;

            $isExistingChits = ($chitOptionId && (string) $currentServiceVal === (string) $chitOptionId)
                || (! empty($currentServiceVal) && stripos((string) $currentServiceVal, 'chit') !== false);

            $incomingServiceVal = $data['primary_service_interest'] ?? ($data['auura_services'] ?? null);
            $isIncomingChits = ($chitOptionId && (string) $incomingServiceVal === (string) $chitOptionId)
                || (! empty($incomingServiceVal) && stripos((string) $incomingServiceVal, 'chit') !== false);

            if ($isExistingChits && ! $isIncomingChits) {
                $currentUser = auth()->guard('user')->user();
                $isSuperAdmin = $currentUser?->role?->permission_type === 'all';

                if (! $isSuperAdmin) {
                    if (request()->ajax()) {
                        return response()->json([
                            'message' => 'Auura Services is locked to Chits and cannot be changed by agents.',
                        ], 422);
                    }

                    session()->flash('error', 'Auura Services is locked to Chits and cannot be changed by agents.');

                    return redirect()->back();
                }
            }
        }

        $currentStageCode = strtolower($existingLead->stage?->code ?? '');
        $currentStageName = strtolower($existingLead->stage?->name ?? '');
        $isCurrentlyProspect = str_contains($currentStageCode, 'prospect') || str_contains($currentStageName, 'prospect');

        if (in_array($currentStageCode, ['won', 'lost'], true)) {
            if (isset($data['lead_pipeline_stage_id']) && (int) $data['lead_pipeline_stage_id'] !== (int) $existingLead->lead_pipeline_stage_id) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json([
                        'message' => 'This lead is finalized as '.ucfirst($currentStageCode).' and its stage cannot be changed.',
                    ], 422);
                }

                session()->flash('error', 'This lead is finalized as '.ucfirst($currentStageCode).' and its stage cannot be changed.');

                return redirect()->back();
            }

            if (isset($data['lead_pipeline_id']) && (int) $data['lead_pipeline_id'] !== (int) $existingLead->lead_pipeline_id) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json([
                        'message' => 'This lead is finalized as '.ucfirst($currentStageCode).' and its pipeline cannot be changed.',
                    ], 422);
                }

                session()->flash('error', 'This lead is finalized as '.ucfirst($currentStageCode).' and its pipeline cannot be changed.');

                return redirect()->back();
            }

            $data['lead_pipeline_stage_id'] = $existingLead->lead_pipeline_stage_id;
            $data['lead_pipeline_id'] = $existingLead->lead_pipeline_id;
        } elseif ($isCurrentlyProspect && isset($data['lead_pipeline_stage_id']) && (int) $data['lead_pipeline_stage_id'] !== (int) $existingLead->lead_pipeline_stage_id) {
            $targetStage = $this->stageRepository->findOrFail($data['lead_pipeline_stage_id']);
            $targetStageCode = strtolower($targetStage->code ?? '');
            $targetStageName = strtolower($targetStage->name ?? '');
            $isAllowedTarget = str_contains($targetStageCode, 'prospect') || str_contains($targetStageName, 'prospect') || in_array($targetStageCode, ['won', 'lost'], true);

            if (! $isAllowedTarget) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json([
                        'message' => 'Leads in Prospect stage cannot be moved back to previous stages.',
                    ], 422);
                }

                session()->flash('error', 'Leads in Prospect stage cannot be moved back to previous stages.');

                return redirect()->back();
            }

            $stage = $targetStage;
            $data['lead_pipeline_id'] = $stage->lead_pipeline_id;
        } elseif (isset($data['lead_pipeline_stage_id'])) {
            $stage = $this->stageRepository->findOrFail($data['lead_pipeline_stage_id']);

            $data['lead_pipeline_id'] = $stage->lead_pipeline_id;
        } else {
            $data['lead_pipeline_id'] = $existingLead->lead_pipeline_id;
            $data['lead_pipeline_stage_id'] = $existingLead->lead_pipeline_stage_id;
            $stage = $existingLead->stage;
        }

        if ($existingPipeline && ! $existingPipeline->is_default && isset($data['lead_pipeline_id']) && (int) $data['lead_pipeline_id'] !== (int) $existingLead->lead_pipeline_id) {
            $err = "This lead is locked to the '{$existingPipeline->name}' pipeline and cannot be transferred to another pipeline.";
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json(['message' => $err], 422);
            }

            session()->flash('error', $err);

            return redirect()->back();
        }

        if ($existingPipeline && ($existingPipeline->is_default || $existingPipeline->id == 1) && isset($data['lead_pipeline_id']) && (int) $data['lead_pipeline_id'] !== (int) $existingLead->lead_pipeline_id) {
            $targetPipeline = $this->pipelineRepository->find($data['lead_pipeline_id']);
            if ($targetPipeline) {
                $existingPipeline = $targetPipeline;
                $isTargetPartnerPipeline = str_contains(strtolower($targetPipeline->name), 'partner') || in_array((int) $targetPipeline->id, [7, 26, 161], true);
                $isTargetProductPipeline = ! $targetPipeline->is_default && $targetPipeline->id != 1 && ! $isTargetPartnerPipeline;

                $currentLeadTypeId = $data['lead_type_id'] ?? $existingLead->lead_type_id;
                $isPartnerLead = (int) $currentLeadTypeId === 1;
                $isCustomerLead = (int) $currentLeadTypeId === 2;

                if ($isPartnerLead && $isTargetProductPipeline) {
                    $err = 'Partner leads cannot be moved to product pipelines (Chits, Loans, Insurance). They can only be moved to Partners Onboarding.';
                    if (request()->ajax() || request()->wantsJson()) {
                        return response()->json(['message' => $err], 422);
                    }
                    session()->flash('error', $err);

                    return redirect()->back();
                }

                if ($isCustomerLead && $isTargetPartnerPipeline) {
                    $err = 'Customer leads cannot be moved to Partners Onboarding pipeline. They can only be moved to product pipelines (Chits, Loans, Insurance).';
                    if (request()->ajax() || request()->wantsJson()) {
                        return response()->json(['message' => $err], 422);
                    }
                    session()->flash('error', $err);

                    return redirect()->back();
                }

                if ($isTargetPartnerPipeline) {
                    $data['lead_type_id'] = 1;
                } elseif ($isTargetProductPipeline) {
                    $data['lead_type_id'] = 2;
                }
            }
        }

        if (isset($stage) && in_array($stage->code, ['won', 'lost'], true)) {
            $assignedUserId = $data['user_id'] ?? $existingLead->user_id;

            if (empty($assignedUserId)) {
                $err = 'Please assign an agent to this lead before marking it as '.ucfirst($stage->code).'.';
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                session()->flash('error', $err);

                return redirect()->back();
            }

            $hasOpenEnquiries = $existingLead->enquiry_schemes()
                ->whereNotIn('status', ['Closed - Won', 'Closed - Lost'])
                ->exists();

            if ($hasOpenEnquiries) {
                $err = 'Please close all active scheme enquiries (mark as Closed - Won or Closed - Lost) before moving this lead to '.ucfirst($stage->code).'.';
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                session()->flash('error', $err);

                return redirect()->back();
            }
        }

        $pipeline = $existingLead->pipeline;
        $isChitPipeline = $pipeline && str_contains(strtolower($pipeline->name), 'chit');

        if (isset($stage) && $stage->code === 'won' && $isChitPipeline) {
            $existingLead->load(['products', 'enquiry_schemes']);

            $closedWonEnquiries = $existingLead->enquiry_schemes
                ->where('status', 'Closed - Won')
                ->whereNotNull('scheme_id')
                ->filter(fn ($e) => ! empty($e->scheme_id));

            foreach ($closedWonEnquiries as $enquiry) {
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
                    $leadProduct = $existingLead->products()->where('product_id', $product->id)->first();
                    if (! $leadProduct) {
                        $existingLead->products()->create([
                            'product_id' => $product->id,
                            'quantity' => 1,
                            'price' => $enquiry->chit_value ?? $product->price ?? 0,
                            'amount' => $enquiry->chit_value ?? $product->price ?? 0,
                        ]);
                    }
                }
            }

            $existingLead->load('products');
            $hasProductsInPayload = ! empty($data['products']) && is_array($data['products']) && count(array_filter($data['products'], fn ($p) => ! empty($p['product_id']))) > 0;
            if ($existingLead->products->whereNotNull('product_id')->isEmpty() && ! $hasProductsInPayload) {
                $err = 'At least one scheme must be assigned to this lead before marking it as Won.';
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                session()->flash('error', $err);

                return redirect()->back();
            }

            $totalLeadAmount = (float) $existingLead->products->sum('amount');
            if ($totalLeadAmount > 0) {
                $data['lead_value'] = $totalLeadAmount;
            }
        }

        if ($this->isPartnerPipeline($existingPipeline) && isset($stage) && $this->isOnboardingStage($stage)) {
            if ($err = $this->validatePartnerOnboardingContact($existingLead, $data)) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json(['message' => $err], 422);
                }
                session()->flash('error', $err);

                return redirect()->back()->withInput();
            }
        }

        $lead = $this->leadRepository->update($data, $id);

        $this->detachLeadSchemesIfPartner($lead, 'updated to Partner');

        Event::dispatch('lead.update.after', $lead);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'message' => trans('admin::app.leads.update-success'),
            ]);
        }

        session()->flash('success', trans('admin::app.leads.update-success'));

        if (request()->has('closed_at')) {
            return redirect()->back();
        } else {
            return redirect()->route('admin.leads.index', $data['lead_pipeline_id']);
        }
    }

    /**
     * Update the lead attributes.
     */
    public function updateAttributes(int $id)
    {
        $existingLead = $this->leadRepository->findOrFail($id);

        $this->preventUnauthorizedAccess($existingLead->user_id, $existingLead);

        $data = array_merge(['entity_type' => 'leads'], request()->all());

        // Lead Type lock: if already set, non-super-admins cannot change it
        if (isset($data['lead_type_id']) && ! empty($existingLead->lead_type_id) && $existingLead->lead_type_id != $data['lead_type_id']) {
            $currentUser = auth()->guard('user')->user();
            $isSuperAdmin = $currentUser?->role?->permission_type === 'all';

            if (! $isSuperAdmin) {
                return response()->json([
                    'message' => 'Lead Type is permanently locked and cannot be changed.',
                ], 422);
            }
        }

        $existingPipeline = $existingLead->pipeline;
        $isExistingPartnerPipeline = $existingPipeline && (str_contains(strtolower($existingPipeline->name), 'partner') || in_array((int) $existingPipeline->id, [7, 26, 161], true));
        $isExistingDefaultPipeline = $existingPipeline && ($existingPipeline->is_default || $existingPipeline->id == 1);
        $isExistingProductPipeline = $existingPipeline && ! $isExistingDefaultPipeline && ! $isExistingPartnerPipeline;

        // Dedicated pipeline type locks
        if (isset($data['lead_type_id'])) {
            $newTypeId = (int) $data['lead_type_id'];
            if ($isExistingProductPipeline && $newTypeId !== 2) {
                return response()->json([
                    'message' => 'Leads in product pipelines (Chits, Loans, Insurance) are locked to Customer type.',
                ], 422);
            }
            if ($isExistingPartnerPipeline && $newTypeId !== 1) {
                return response()->json([
                    'message' => 'Leads in Partners Onboarding pipeline are locked to Partner type.',
                ], 422);
            }
        }

        // Auura Services Chits lock: if already set to Chits, non-super-admins cannot change it
        if (isset($data['primary_service_interest']) || isset($data['auura_services'])) {
            $currentServiceVal = $existingLead->primary_service_interest ?? $existingLead->auura_services;
            $serviceAttr = Attribute::where('entity_type', 'leads')
                ->whereIn('code', ['primary_service_interest', 'auura_services'])
                ->with('options')
                ->first();
            $chitOptionId = $serviceAttr?->options?->first(fn ($opt) => stripos($opt->name, 'chit') !== false)?->id;

            $isExistingChits = ($chitOptionId && (string) $currentServiceVal === (string) $chitOptionId)
                || (! empty($currentServiceVal) && stripos((string) $currentServiceVal, 'chit') !== false);

            $incomingServiceVal = $data['primary_service_interest'] ?? ($data['auura_services'] ?? null);
            $isIncomingChits = ($chitOptionId && (string) $incomingServiceVal === (string) $chitOptionId)
                || (! empty($incomingServiceVal) && stripos((string) $incomingServiceVal, 'chit') !== false);

            if ($isExistingChits && ! $isIncomingChits) {
                $currentUser = auth()->guard('user')->user();
                $isSuperAdmin = $currentUser?->role?->permission_type === 'all';

                if (! $isSuperAdmin) {
                    return response()->json([
                        'message' => 'Auura Services is locked to Chits and cannot be changed by agents.',
                    ], 422);
                }
            }
        }

        // Branch transfer logic: if branch is set/changed, unassign lead and notify target branch group
        $branchTransferred = false;
        $targetGroupName = null;
        if (isset($data['branch']) || isset($data['branches']) || isset($data['lead_branch'])) {
            $rawBranch = $data['branch'] ?? ($data['branches'] ?? $data['lead_branch']);
            $matchedGroup = Group::find($rawBranch);
            $branchOption = null;
            if (! $matchedGroup) {
                $branchOption = AttributeOption::find($rawBranch);
                if ($branchOption) {
                    $matchedGroup = Group::all()->first(fn ($g) => stripos($branchOption->name, $g->name) !== false || stripos($g->name, $branchOption->name) !== false);
                }
            }

            if ($matchedGroup) {
                $targetGroupName = $matchedGroup->name;
                $currentUser = auth()->guard('user')->user();

                // Unassign so target branch agents can claim/self-assign from their queue
                $data['user_id'] = null;
                $branchTransferred = true;

                // Sync across all branch attribute code variants
                $branchVal = $matchedGroup->id;
                $data['branch'] = $branchVal;
                $data['branches'] = $branchVal;
                $data['lead_branch'] = $branchVal;

                // Guarantee persistence in attribute_values
                $branchAttr = Attribute::where('entity_type', 'leads')
                    ->whereIn('code', ['branch', 'branches', 'lead_branch'])
                    ->first();
                if ($branchAttr) {
                    AttributeValue::updateOrCreate(
                        [
                            'entity_type' => 'leads',
                            'entity_id' => $existingLead->id,
                            'attribute_id' => $branchAttr->id,
                        ],
                        [
                            'integer_value' => $branchVal,
                        ]
                    );
                }

                CrmNotificationService::notifyLeadTransferredToBranch($existingLead, $matchedGroup, $currentUser);

                // Record an activity note on the lead timeline
                try {
                    $activityRepo = app(ActivityRepository::class);
                    $agentName = $currentUser?->name ?: 'Agent';
                    $act = $activityRepo->create([
                        'title' => "🏢 Branch Routed: {$matchedGroup->name}",
                        'type' => 'system',
                        'comment' => "Lead was routed to {$matchedGroup->name} Branch by {$agentName}. The lead is now in {$matchedGroup->name}'s queue for self-assignment.",
                        'schedule_from' => now(),
                        'schedule_to' => now(),
                        'is_done' => 1,
                        'user_id' => $currentUser?->id ?: 1,
                    ]);
                    if (method_exists($act, 'leads')) {
                        $act->leads()->syncWithoutDetaching([$existingLead->id]);
                    }
                    Cache::forget('crm_branch_routed_lead_ids');
                } catch (\Throwable $e) {
                    Log::warning('Branch transfer activity note error: '.$e->getMessage());
                }
            }
        }

        // Auto-sync branch from assigned agent's group if lead has no branch yet
        $assignedUser = null;
        if (isset($data['user_id']) && ! empty($data['user_id'])) {
            $assignedUser = User::with('groups')->find($data['user_id']);
            $currentLeadBranch = $data['branch'] ?? ($data['branches'] ?? ($data['lead_branch'] ?? $existingLead->branch));
            if (empty($currentLeadBranch) && $assignedUser && $assignedUser->groups->isNotEmpty()) {
                $primaryGroup = $assignedUser->groups->first();
                $data['branch'] = $primaryGroup->id;
                $data['branches'] = $primaryGroup->id;
                $data['lead_branch'] = $primaryGroup->id;

                $branchAttr = Attribute::where('entity_type', 'leads')
                    ->whereIn('code', ['branch', 'branches', 'lead_branch'])
                    ->first();
                if ($branchAttr) {
                    AttributeValue::updateOrCreate(
                        [
                            'entity_type' => 'leads',
                            'entity_id' => $existingLead->id,
                            'attribute_id' => $branchAttr->id,
                        ],
                        [
                            'integer_value' => $primaryGroup->id,
                        ]
                    );
                }
            }
        }

        $attributes = $this->attributeRepository->findWhere([
            'entity_type' => 'leads',
            ['code', 'NOTIN', ['title', 'description']],
        ]);

        Event::dispatch('lead.update.before', $id);

        $lead = $this->leadRepository->update($data, $id, $attributes);

        if (isset($data['chit_value']) && (float) $data['chit_value'] > 0 && (empty($lead->lead_value) || (float) $lead->lead_value <= 0)) {
            $lead->update(['lead_value' => (float) $data['chit_value']]);
        } elseif (isset($data['lead_value']) && (float) $data['lead_value'] > 0) {
            $chitAttr = Attribute::where('code', 'chit_value')->where('entity_type', 'leads')->first();
            if ($chitAttr) {
                AttributeValue::updateOrCreate(
                    [
                        'entity_id' => $lead->id,
                        'attribute_id' => $chitAttr->id,
                        'entity_type' => 'leads',
                    ],
                    [
                        'float_value' => (float) $data['lead_value'],
                        'text_value' => (string) $data['lead_value'],
                    ]
                );
            }
        }

        $this->detachLeadSchemesIfPartner($lead, 'updated to Partner');

        Event::dispatch('lead.update.after', $lead);

        $message = $branchTransferred
            ? "Lead successfully routed to {$targetGroupName} Branch and notification sent to their agents!"
            : trans('admin::app.leads.update-success');

        $resolvedBranchId = $data['branch'] ?? ($lead->branch ?? null);
        $resolvedBranch = $resolvedBranchId ? Group::find($resolvedBranchId) : null;
        if (! $resolvedBranch && $lead->user_id) {
            $userForBranch = $assignedUser ?: User::with('groups')->find($lead->user_id);
            $resolvedBranch = $userForBranch?->groups?->first();
        }

        return response()->json([
            'message' => $message,
            'branch_transferred' => $branchTransferred,
            'target_group' => $targetGroupName,
            'user_id' => $lead->user_id,
            'user_name' => $lead->user?->name,
            'branch_id' => $resolvedBranch?->id,
            'branch_name' => $resolvedBranch?->name,
        ]);
    }

    /**
     * Update the lead stage.
     */
    public function updateStage(int $id)
    {
        $this->validate(request(), [
            'lead_pipeline_stage_id' => 'required',
        ]);

        $lead = $this->leadRepository->findOrFail($id);

        $this->preventUnauthorizedAccess($lead->user_id);

        if (in_array($lead->stage?->code, ['won', 'lost'], true)) {
            return response()->json([
                'message' => 'This lead is finalized as '.ucfirst($lead->stage->code).' and cannot be moved to another stage.',
            ], 422);
        }

        $currentStageCode = strtolower($lead->stage?->code ?? '');
        $currentStageName = strtolower($lead->stage?->name ?? '');
        $isCurrentlyProspect = str_contains($currentStageCode, 'prospect') || str_contains($currentStageName, 'prospect');

        $stage = $lead->pipeline->stages()
            ->where('id', request()->input('lead_pipeline_stage_id'))
            ->firstOrFail();

        if ($isCurrentlyProspect) {
            $targetStageCode = strtolower($stage->code ?? '');
            $targetStageName = strtolower($stage->name ?? '');
            $isAllowedTarget = str_contains($targetStageCode, 'prospect') || str_contains($targetStageName, 'prospect') || in_array($targetStageCode, ['won', 'lost'], true);

            if (! $isAllowedTarget) {
                return response()->json([
                    'message' => 'Leads in Prospect stage cannot be moved back to previous stages.',
                ], 422);
            }
        }

        if ($this->isPartnerPipeline($lead->pipeline) && $this->isOnboardingStage($stage)) {
            $inputEmail = trim((string) (request()->input('person_email') ?? request()->input('email') ?? ''));
            $inputPhone = trim((string) (request()->input('person_phone') ?? request()->input('phone') ?? ''));

            $person = $lead->person;
            if (! $person && ! empty(request()->input('person_id'))) {
                $person = app(PersonRepository::class)->find(request()->input('person_id'));
            }

            if ($person) {
                $personUpdated = false;
                $personEmails = is_array($person->emails) ? $person->emails : (json_decode($person->emails ?? '[]', true) ?: []);
                $personPhones = is_array($person->contact_numbers) ? $person->contact_numbers : (json_decode($person->contact_numbers ?? '[]', true) ?: []);

                if (! empty($inputEmail) && filter_var($inputEmail, FILTER_VALIDATE_EMAIL)) {
                    $normEmail = strtolower($inputEmail);
                    $currentPrimary = isset($personEmails[0]) ? (is_array($personEmails[0]) ? ($personEmails[0]['value'] ?? '') : (string) $personEmails[0]) : '';
                    if (strtolower($currentPrimary) !== $normEmail) {
                        $personEmails = collect($personEmails)->reject(function ($e) use ($normEmail) {
                            $v = is_array($e) ? ($e['value'] ?? '') : (string) $e;

                            return strtolower($v) === $normEmail;
                        })->values()->toArray();
                        array_unshift($personEmails, ['value' => $normEmail, 'label' => 'work']);
                        $person->emails = $personEmails;
                        $personUpdated = true;
                    }
                }

                if (! empty($inputPhone)) {
                    $cleanDigits = preg_replace('/\D/', '', $inputPhone);
                    if (strlen($cleanDigits) >= 10) {
                        $mobile10 = substr($cleanDigits, -10);
                        $currentPrimary = isset($personPhones[0]) ? (is_array($personPhones[0]) ? ($personPhones[0]['value'] ?? '') : (string) $personPhones[0]) : '';
                        $currentDigits = preg_replace('/\D/', '', $currentPrimary);
                        $current10 = strlen($currentDigits) >= 10 ? substr($currentDigits, -10) : $currentDigits;

                        if ($current10 !== $mobile10) {
                            $personPhones = collect($personPhones)->reject(function ($p) use ($mobile10) {
                                $val = is_array($p) ? ($p['value'] ?? '') : (string) $p;
                                $d = preg_replace('/\D/', '', $val);

                                return strlen($d) >= 10 && substr($d, -10) === $mobile10;
                            })->values()->toArray();
                            array_unshift($personPhones, ['value' => $mobile10, 'label' => 'work']);
                            $person->contact_numbers = $personPhones;
                            $personUpdated = true;
                        }
                    }
                }

                if ($personUpdated) {
                    $person->save();
                    app(AttributeValueRepository::class)->save([
                        'entity_id' => $person->id,
                        'emails' => $person->emails,
                        'contact_numbers' => $person->contact_numbers,
                    ]);
                    $lead->load('person');
                }
            }

            if ($err = $this->validatePartnerOnboardingContact($lead, request()->all())) {
                return response()->json([
                    'message' => $err,
                ], 422);
            }
        }

        if ($stage->code === 'won') {
            $hasOpenEnquiries = $lead->enquiry_schemes()
                ->whereNotIn('status', ['Closed - Won', 'Closed - Lost'])
                ->exists();

            if ($hasOpenEnquiries) {
                return response()->json([
                    'message' => 'Please close all active scheme enquiries (mark as Closed - Won or Closed - Lost) before moving this lead to Won.',
                ], 422);
            }
        } elseif ($stage->code === 'lost') {
            $hasOpenEnquiries = $lead->enquiry_schemes()
                ->whereNotIn('status', ['Closed - Won', 'Closed - Lost'])
                ->exists();

            if ($hasOpenEnquiries) {
                return response()->json([
                    'message' => 'Please close all active scheme enquiries (mark as Closed - Won or Closed - Lost) before moving this lead to Lost.',
                ], 422);
            }
        }

        if (in_array($stage->code, ['won', 'lost'], true)) {
            $assignedUserId = request()->input('user_id') ?: ($lead->user_id ?: auth()->guard('user')->id());

            if (empty($assignedUserId)) {
                return response()->json([
                    'message' => 'Please assign an agent to this lead before marking it as '.ucfirst($stage->code).'.',
                ], 422);
            }
        }

        if ($stage->code === 'won') {

            $pipeline = $lead->pipeline;
            $isChitPipeline = $pipeline && str_contains(strtolower($pipeline->name), 'chit');

            if ($isChitPipeline) {
                $lead->load(['products', 'enquiry_schemes']);

                $closedWonEnquiries = $lead->enquiry_schemes
                    ->where('status', 'Closed - Won')
                    ->whereNotNull('scheme_id')
                    ->filter(fn ($e) => ! empty($e->scheme_id));

                $totalAmount = 0;
                foreach ($closedWonEnquiries as $enquiry) {
                    $product = DB::table('products')->where('auura_scheme_id', $enquiry->scheme_id)->first();
                    if (! $product) {
                        $chitVal = (float) ($enquiry->chit_value ?? ($enquiry->getAttributes()['chit_value'] ?? 0));
                        $productId = DB::table('products')->insertGetId([
                            'auura_scheme_id' => $enquiry->scheme_id,
                            'name' => $enquiry->scheme_name ?: 'Chit Scheme',
                            'partner_name' => $enquiry->partner_name,
                            'chit_value' => $chitVal,
                            'price' => $chitVal,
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
                }

                $lead->load('products');

                if ($lead->products->whereNotNull('product_id')->isEmpty()) {
                    return response()->json([
                        'message' => 'At least one scheme must be assigned to this lead before marking it as Won.',
                    ], 422);
                }

                $totalAmount = (float) $lead->products->sum('amount');
            }

            $isDefaultPipeline = $pipeline && ($pipeline->is_default || $pipeline->id == 1 || str_contains(strtolower($pipeline->name), 'default'));
            $isPartnerPipeline = $this->isPartnerPipeline($pipeline);
            $isRemarksWonPipeline = $isDefaultPipeline || $isPartnerPipeline;

            if ($isRemarksWonPipeline) {
                $this->validate(request(), [
                    'remarks' => 'nullable|string',
                    'lost_reason' => 'nullable|string',
                    'closed_at' => 'required',
                ]);
            } else {
                $this->validate(request(), [
                    'lead_value' => 'required|numeric|min:0',
                    'closed_at' => 'required',
                ]);
            }
        } elseif ($stage->code === 'lost') {
            $this->validate(request(), [
                'lost_reason' => 'required',
                'closed_at' => 'required',
            ]);
        }

        Event::dispatch('lead.update.before', $id);

        $payload = request()->merge([
            'entity_type' => 'leads',
            'lead_pipeline_stage_id' => $stage->id,
        ])->only([
            'lead_value',
            'closed_at',
            'lost_reason',
            'lead_pipeline_stage_id',
            'entity_type',
        ]);

        if (isset($totalAmount) && $totalAmount > 0) {
            $payload['lead_value'] = $totalAmount;
        }

        if (! empty($assignedUserId) && (int) $lead->user_id !== (int) $assignedUserId) {
            $payload['user_id'] = $assignedUserId;
        }

        $stageRemarks = null;
        if ($stage->code === 'won' && ! empty($isRemarksWonPipeline)) {
            $stageRemarks = request()->input('remarks') ?: request()->input('lost_reason');
            if (! empty($stageRemarks)) {
                $payload['lost_reason'] = $stageRemarks;
            }
            if (! isset($payload['lead_value']) || ! is_numeric($payload['lead_value'])) {
                $payload['lead_value'] = 0;
            }
        }

        $lead = $this->leadRepository->update($payload, $id, ['lead_pipeline_stage_id', 'lead_value', 'user_id']);

        if (isset($totalAmount) && $totalAmount > 0) {
            $lead->update(['lead_value' => $totalAmount]);
        }

        if (isset($payload['lead_value']) && is_numeric($payload['lead_value'])) {
            $stageVal = (float) $payload['lead_value'];
            if ($stageVal > 0) {
                $chitAttr = Attribute::where('code', 'chit_value')->where('entity_type', 'leads')->first();
                if ($chitAttr) {
                    AttributeValue::updateOrCreate(
                        [
                            'entity_id' => $lead->id,
                            'attribute_id' => $chitAttr->id,
                            'entity_type' => 'leads',
                        ],
                        [
                            'float_value' => $stageVal,
                            'text_value' => (string) $stageVal,
                        ]
                    );
                }
            }
        }

        if ($stageRemarks) {
            try {
                $activityRepo = app(ActivityRepository::class);
                $activityRepo->create([
                    'type' => 'note',
                    'comment' => "Stage moved to Won ({$stage->name}). Reason / Remarks: {$stageRemarks}",
                    'lead_id' => $lead->id,
                    'user_id' => auth()->guard('user')->id() ?? $lead->user_id,
                    'is_done' => 1,
                ]);
            } catch (\Throwable $e) {
                Log::warning('Failed to log stage remarks note: '.$e->getMessage());
            }
        }

        Event::dispatch('lead.update.after', $lead);

        $freshLead = $lead->fresh();
        $leadResource = $freshLead ? (new LeadResource($freshLead))->toArray(request()) : null;
        $freshProducts = $leadResource['products'] ?? ($freshLead ? $freshLead->products()->with('product')->get() : collect());

        return response()->json([
            'message' => trans('admin::app.leads.update-success'),
            'lead' => $leadResource,
            'products' => $freshProducts,
        ]);
    }

    /**
     * Update the lead pipeline.
     */
    public function updatePipeline(int $id)
    {
        $this->validate(request(), [
            'lead_pipeline_id' => 'required',
        ]);

        $lead = $this->leadRepository->findOrFail($id);

        $this->preventUnauthorizedAccess($lead->user_id);

        if (in_array($lead->stage?->code, ['won', 'lost'], true)) {
            return response()->json([
                'message' => 'This lead is finalized as '.ucfirst($lead->stage->code).' and its pipeline cannot be switched.',
            ], 422);
        }

        $pipeline = $this->pipelineRepository->findOrFail(request()->input('lead_pipeline_id'));

        $currentPipeline = $lead->pipeline;
        if ($currentPipeline && (int) $currentPipeline->id !== (int) $pipeline->id && ! $currentPipeline->is_default) {
            return response()->json([
                'message' => "This lead is locked to the '{$currentPipeline->name}' pipeline and cannot be transferred to another pipeline.",
            ], 422);
        }

        $isTargetPartnerPipeline = str_contains(strtolower($pipeline->name), 'partner') || in_array((int) $pipeline->id, [7, 26, 161], true);
        $isTargetProductPipeline = ! $pipeline->is_default && $pipeline->id != 1 && ! $isTargetPartnerPipeline;

        $leadTypeName = strtolower($lead->type?->name ?? '');
        $isPartnerLead = (int) $lead->lead_type_id === 1 || str_contains($leadTypeName, 'partner');
        $isCustomerLead = (int) $lead->lead_type_id === 2 || str_contains($leadTypeName, 'customer');

        if ($isPartnerLead && $isTargetProductPipeline) {
            return response()->json([
                'message' => 'Partner leads cannot be moved to product pipelines (Chits, Loans, Insurance). They can only be moved to Partners Onboarding.',
            ], 422);
        }

        if ($isCustomerLead && $isTargetPartnerPipeline) {
            return response()->json([
                'message' => 'Customer leads cannot be moved to Partners Onboarding pipeline. They can only be moved to product pipelines (Chits, Loans, Insurance).',
            ], 422);
        }

        $targetLeadTypeId = null;
        if ($currentPipeline && ($currentPipeline->is_default || $currentPipeline->id == 1) && ! $pipeline->is_default) {
            if ($isTargetPartnerPipeline) {
                $targetLeadTypeId = 1;
            } elseif ($isTargetProductPipeline) {
                $targetLeadTypeId = 2;
            }
        }

        if ((int) $lead->lead_pipeline_id !== (int) $pipeline->id && $lead->person_id) {
            $activeLead = $this->leadRepository->getActiveLeadInPipeline($lead->person_id, $pipeline->id, $lead->id);

            if ($activeLead) {
                return response()->json([
                    'message' => "Cannot switch pipeline: This customer already has an active lead in {$pipeline->name} (Lead #{$activeLead->id} in stage '{$activeLead->stage?->name}').",
                ], 422);
            }
        }

        $stageId = request()->input('lead_pipeline_stage_id');

        if (! $stageId) {
            $stage = $pipeline->stages()->first();
            $stageId = $stage?->id;
        } else {
            $stage = $pipeline->stages()->where('id', $stageId)->firstOrFail();
        }

        $updatePayload = [
            'entity_type' => 'leads',
            'lead_pipeline_id' => $pipeline->id,
            'lead_pipeline_stage_id' => $stageId,
        ];
        $updateAttributes = ['lead_pipeline_id', 'lead_pipeline_stage_id'];

        if ($targetLeadTypeId) {
            $updatePayload['lead_type_id'] = $targetLeadTypeId;
            $updateAttributes[] = 'lead_type_id';
        }

        Event::dispatch('lead.update.before', $id);

        $lead = $this->leadRepository->update($updatePayload, $id, $updateAttributes);

        $schemesDetached = $this->detachLeadSchemesIfPartner($lead, 'moved to Partners Onboarding');

        Event::dispatch('lead.update.after', $lead);

        $successMsg = $schemesDetached
            ? 'Lead moved to Partners Onboarding and existing chit scheme(s) were detached.'
            : trans('admin::app.leads.update-success');

        session()->flash('success', $successMsg);

        return response()->json([
            'message' => $successMsg,
            'pipeline' => $pipeline->load('stages'),
            'stage_id' => $stageId,
            'lead_type_id' => $lead->lead_type_id,
            'lead_type_name' => $lead->type?->name,
            'schemes_detached' => $schemesDetached,
        ]);
    }

    /**
     * Search lead results.
     */
    public function search(): AnonymousResourceCollection
    {
        $leadRepository = $this->leadRepository;
        $userIds = bouncer()->getAuthorizedUserIds();
        $searchTerm = request()->query('query');

        if ($searchTerm || $userIds) {
            $leadRepository = $leadRepository->scopeQuery(function ($query) use ($searchTerm, $userIds) {
                if ($userIds) {
                    $otherBranchIds = bouncer()->getOtherBranchIdentifiers();

                    $query = $query->where(function ($q) use ($userIds, $otherBranchIds) {
                        $q->whereIn('leads.user_id', $userIds)
                            ->orWhere(function ($subQ) use ($otherBranchIds) {
                                $subQ->whereNull('leads.user_id');

                                if (! empty($otherBranchIds)) {
                                    $subQ->whereDoesntHave('attribute_values', function ($attrQ) use ($otherBranchIds) {
                                        $attrQ->whereHas('attribute', function ($a) {
                                            $a->where('entity_type', 'leads')
                                                ->whereIn('code', ['branch', 'branches', 'lead_branch']);
                                        })->where(function ($valQ) use ($otherBranchIds) {
                                            $valQ->whereIn('integer_value', $otherBranchIds)
                                                ->orWhereIn('text_value', $otherBranchIds);
                                        });
                                    });
                                }
                            });
                    });
                }

                if ($searchTerm) {
                    $cleanPhone = preg_replace('/\D/', '', (string) $searchTerm);

                    $query = $query->where(function ($q) use ($searchTerm, $cleanPhone) {
                        $q->where('title', 'like', '%'.$searchTerm.'%')
                            ->orWhereHas('person', function ($personQuery) use ($searchTerm, $cleanPhone) {
                                $personQuery->where('name', 'like', '%'.$searchTerm.'%')
                                    ->orWhere('emails', 'like', '%'.$searchTerm.'%')
                                    ->orWhere('contact_numbers', 'like', '%'.$searchTerm.'%');

                                if (! empty($cleanPhone) && strlen($cleanPhone) >= 4) {
                                    $personQuery->orWhere('contact_numbers', 'like', '%'.$cleanPhone.'%');
                                }
                            })
                            ->orWhereHas('user', function ($userQuery) use ($searchTerm) {
                                $userQuery->where('name', 'like', '%'.$searchTerm.'%');
                            });
                    });
                }

                return $query;
            });
        } else {
            $leadRepository = $leadRepository->pushCriteria(app(RequestCriteria::class));
        }

        $results = $leadRepository->all();

        return LeadResource::collection($results);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->preventUnauthorizedAccess($this->leadRepository->findOrFail($id)->user_id);

        try {
            Event::dispatch('lead.delete.before', $id);

            $this->leadRepository->delete($id);

            Event::dispatch('lead.delete.after', $id);

            return response()->json([
                'message' => trans('admin::app.leads.destroy-success'),
            ]);
        } catch (\Exception $exception) {
            return response()->json([
                'message' => trans('admin::app.leads.destroy-failed'),
            ], 400);
        }
    }

    /**
     * Filter leads considering authorized user IDs and branch matching for unassigned leads.
     */
    protected function filterAuthorizedLeads($leads)
    {
        $userIds = bouncer()->getAuthorizedUserIds();

        if ($userIds === null) {
            return $leads;
        }

        $otherBranchIds = bouncer()->getOtherBranchIdentifiers();

        return $leads->filter(function ($lead) use ($userIds, $otherBranchIds) {
            if (! $lead) {
                return false;
            }

            if ($lead->user_id !== null) {
                return in_array($lead->user_id, $userIds);
            }

            if (! empty($otherBranchIds)) {
                $leadBranch = $lead->branch;
                if ($leadBranch && in_array($leadBranch, $otherBranchIds)) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    /**
     * Mass update the specified resources.
     */
    public function massUpdate(MassUpdateRequest $massUpdateRequest): JsonResponse
    {
        $leads = $this->filterAuthorizedLeads(
            $this->leadRepository->findWhereIn('id', $massUpdateRequest->input('indices'))
        );

        $stageId = (int) $massUpdateRequest->input('value');
        $targetStage = $this->stageRepository->find($stageId);

        if ($this->isOnboardingStage($targetStage)) {
            foreach ($leads as $checkLead) {
                if ($this->isPartnerPipeline($checkLead->pipeline) && ($err = $this->validatePartnerOnboardingContact($checkLead))) {
                    return response()->json([
                        'message' => $err,
                    ], 422);
                }
            }
        }

        try {
            foreach ($leads as $lead) {
                if (in_array($lead->stage?->code, ['won', 'lost'], true)) {
                    continue;
                }

                Event::dispatch('lead.update.before', $lead->id);

                $lead = $this->leadRepository->find($lead->id);

                $updateData = [
                    'lead_pipeline_stage_id' => $stageId,
                ];

                if ($targetStage?->lead_pipeline_id) {
                    $updateData['lead_pipeline_id'] = $targetStage->lead_pipeline_id;
                }

                $lead?->update($updateData);

                Event::dispatch('lead.update.before', $lead->id);
            }

            return response()->json([
                'message' => trans('admin::app.leads.update-success'),
            ]);
        } catch (\Exception $th) {
            return response()->json([
                'message' => trans('admin::app.leads.update-failed'),
            ], 400);
        }
    }

    /**
     * Mass assign the specified resources to a user.
     */
    public function massAssign(MassUpdateRequest $massUpdateRequest): JsonResponse
    {
        $indices = (array) $massUpdateRequest->input('indices');
        $newUserId = (int) $massUpdateRequest->input('value');
        if (! $newUserId) {
            return response()->json([
                'message' => trans('admin::app.leads.update-failed'),
            ], 400);
        }

        try {
            $assignedCount = 0;
            $allPipelineIds = collect();
            $chunks = array_chunk($indices, 100);

            foreach ($chunks as $chunk) {
                $leads = $this->filterAuthorizedLeads(
                    $this->leadRepository->findWhereIn('id', $chunk)
                );

                foreach ($leads as $lead) {
                    if (in_array($lead->stage?->code, ['won', 'lost'], true)) {
                        continue;
                    }

                    Event::dispatch('lead.update.before', $lead->id);

                    $this->leadRepository->update([
                        'entity_id' => $lead->id,
                        'user_id' => $newUserId,
                        'suppress_individual_notifications' => true,
                    ], $lead->id);

                    Event::dispatch('lead.update.after', $lead->id);
                    $assignedCount++;
                    if ($lead->lead_pipeline_id) {
                        $allPipelineIds->push($lead->lead_pipeline_id);
                    }
                }
            }

            if ($assignedCount > 0) {
                $pipelineIds = $allPipelineIds->unique();
                $targetPipelineId = $pipelineIds->count() === 1 ? (int) $pipelineIds->first() : null;
                $targetPipelineName = $targetPipelineId ? $this->pipelineRepository->find($targetPipelineId)?->name : null;

                CrmNotificationService::notifyBulkLeadsAssigned(
                    $newUserId,
                    $assignedCount,
                    auth()->guard('user')->user(),
                    $targetPipelineId,
                    $targetPipelineName
                );
            }

            return response()->json([
                'message' => trans('admin::app.leads.mass-assign-success', ['count' => $assignedCount]),
            ]);
        } catch (\Exception $th) {
            return response()->json([
                'message' => trans('admin::app.leads.update-failed'),
            ], 400);
        }
    }

    /**
     * Mass delete the specified resources.
     */
    public function massDestroy(MassDestroyRequest $massDestroyRequest): JsonResponse
    {
        $leads = $this->filterAuthorizedLeads(
            $this->leadRepository->findWhereIn('id', $massDestroyRequest->input('indices'))
        );

        if ($leads->isEmpty()) {
            return response()->json([
                'message' => trans('admin::app.leads.destroy-failed'),
            ], 400);
        }

        try {
            foreach ($leads as $lead) {
                Event::dispatch('lead.delete.before', $lead->id);

                $this->leadRepository->delete($lead->id);

                Event::dispatch('lead.delete.after', $lead->id);
            }

            return response()->json([
                'message' => trans('admin::app.leads.destroy-success'),
            ]);
        } catch (\Exception $exception) {
            return response()->json([
                'message' => trans('admin::app.leads.destroy-failed'),
            ]);
        }
    }

    /**
     * Attach product to lead.
     */
    public function addProduct(int $leadId): JsonResponse
    {
        $lead = $this->leadRepository->findOrFail($leadId);

        $this->preventUnauthorizedAccess($lead->user_id);

        $isPartnerPipeline = (int) $lead->lead_pipeline_id === 161 || ($lead->pipeline && str_contains(strtolower($lead->pipeline->name), 'partner'));
        $isPartnerType = (int) $lead->lead_type_id === 1 || ($lead->type && str_contains(strtolower($lead->type->name), 'partner'));

        if ($isPartnerPipeline || $isPartnerType) {
            return response()->json([
                'message' => 'Schemes cannot be attached to Partner leads.',
            ], 422);
        }

        $stageCode = strtolower($lead->stage?->code ?? '');
        if (in_array($stageCode, ['won', 'lost'])) {
            return response()->json([
                'message' => 'Cannot assign schemes to a lead that is in the '.ucfirst($stageCode).' stage.',
            ], 422);
        }

        $pipelineName = strtolower($lead->pipeline?->name ?? '');
        $isChitPipeline = str_contains($pipelineName, 'chit') || $pipelineName === 'default pipeline' || $pipelineName === 'default';

        if (! $isChitPipeline) {
            $displayName = $lead->pipeline?->name ?? 'this pipeline';

            return response()->json([
                'message' => "There are no specific schemes for {$displayName}. Schemes for this pipeline will be available in an upcoming release.",
            ], 422);
        }

        $inputPartner = request()->input('partner_name');
        $leadPartner = $lead->attribute_values()->whereHas('attribute', fn ($q) => $q->where('code', 'partner_name'))->value('text_value');
        if (! empty($leadPartner) && ! empty($inputPartner) && strcasecmp($leadPartner, $inputPartner) !== 0) {
            return response()->json([
                'message' => "Unauthorized partner scheme: this lead is restricted to partner '{$leadPartner}' and cannot be assigned a scheme belonging to '{$inputPartner}'.",
            ], 403);
        }

        $rawChitValue = request()->input('chit_value') ?? request()->input('price');

        $product = $this->productRepository->updateOrCreate(
            [
                'lead_id' => $leadId,
                'product_id' => request()->input('product_id'),
            ],
            array_merge(
                request()->all(),
                [
                    'lead_id' => $leadId,
                    'amount' => request()->input('price') * request()->input('quantity'),
                ],
            )
        );
        $totalChitValue = (float) $lead->products()->sum('amount');
        if (! $totalChitValue && $rawChitValue) {
            $totalChitValue = (float) $rawChitValue;
        }

        if ($totalChitValue > 0) {
            $lead->update(['lead_value' => $totalChitValue]);

            $chitAttr = Attribute::where('code', 'chit_value')->where('entity_type', 'leads')->first();
            if ($chitAttr) {
                AttributeValue::updateOrCreate(
                    [
                        'entity_id' => $lead->id,
                        'attribute_id' => $chitAttr->id,
                        'entity_type' => 'leads',
                    ],
                    [
                        'float_value' => $totalChitValue,
                        'text_value' => (string) $totalChitValue,
                    ]
                );
            }
        }

        return response()->json([
            'data' => $product,
            'message' => trans('admin::app.leads.update-success'),
        ]);
    }

    /**
     * Remove product attached to lead.
     */
    public function removeProduct(int $id): JsonResponse
    {
        $lead = $this->leadRepository->findOrFail($id);

        $this->preventUnauthorizedAccess($lead->user_id);

        $stageCode = strtolower($lead->stage?->code ?? '');
        if (in_array($stageCode, ['won', 'lost'])) {
            return response()->json([
                'message' => 'Cannot remove schemes from a lead that is in the '.ucfirst($stageCode).' stage.',
            ], 422);
        }

        try {
            Event::dispatch('lead.product.delete.before', $id);

            $this->productRepository->deleteWhere([
                'lead_id' => $id,
                'product_id' => request()->input('product_id'),
            ]);

            $remainingChitValue = (float) ($lead->products()->sum('amount') ?: 0);
            $lead->update(['lead_value' => $remainingChitValue]);

            $chitAttr = Attribute::where('code', 'chit_value')->where('entity_type', 'leads')->first();
            if ($chitAttr) {
                AttributeValue::updateOrCreate(
                    [
                        'entity_id' => $lead->id,
                        'attribute_id' => $chitAttr->id,
                        'entity_type' => 'leads',
                    ],
                    [
                        'float_value' => $remainingChitValue,
                        'text_value' => (string) $remainingChitValue,
                    ]
                );
            }

            Event::dispatch('lead.product.delete.after', $id);

            return response()->json([
                'message' => trans('admin::app.leads.destroy-success'),
            ]);
        } catch (\Exception $exception) {
            return response()->json([
                'message' => trans('admin::app.leads.destroy-failed'),
            ]);
        }
    }

    /**
     * Kanban lookup.
     */
    public function kanbanLookup()
    {
        $params = $this->validate(request(), [
            'column' => ['required'],
            'search' => ['required', 'min:2'],
        ]);

        /**
         * Finding the first column from the collection.
         */
        $column = collect($this->getKanbanColumns())->where('index', $params['column'])->firstOrFail();

        /**
         * Fetching on the basis of column options.
         */
        $query = app($column['filterable_options']['repository'])
            ->select([$column['filterable_options']['column']['label'].' as label', $column['filterable_options']['column']['value'].' as value'])
            ->where($column['filterable_options']['column']['label'], 'LIKE', '%'.$params['search'].'%');

        if (
            ($params['column'] === 'user_id' || $column['filterable_options']['repository'] === UserRepository::class)
            && ($authorizedUserIds = bouncer()->getAuthorizedUserIds())
        ) {
            $query->whereIn('id', $authorizedUserIds);
        }

        return $query->get()
            ->map
            ->only('label', 'value');
    }

    /**
     * Get columns for the kanban view.
     */
    private function getKanbanColumns(): array
    {
        return [
            [
                'index' => 'id',
                'label' => trans('admin::app.leads.index.kanban.columns.id'),
                'type' => 'integer',
                'searchable' => false,
                'search_field' => 'in',
                'filterable' => true,
                'filterable_type' => null,
                'filterable_options' => [],
                'allow_multiple_values' => true,
                'sortable' => true,
                'visibility' => true,
            ],
            [
                'index' => 'user_id',
                'label' => trans('admin::app.leads.index.kanban.columns.sales-person'),
                'type' => 'string',
                'searchable' => false,
                'search_field' => 'in',
                'filterable' => true,
                'filterable_type' => 'dropdown',
                'filterable_options' => (function () {
                    $currentUser = auth()->guard('user')->user();
                    $userIds = bouncer()->getAuthorizedUserIds();

                    $usersQuery = $this->userRepository->where('status', 1);
                    if ($userIds) {
                        $usersQuery = $usersQuery->whereIn('id', $userIds);
                    }
                    $users = $usersQuery->orderBy('name', 'asc')->get(['id', 'name']);

                    $options = [
                        [
                            'label' => 'Unassigned',
                            'value' => 'null',
                        ],
                    ];

                    if ($currentUser && (! $userIds || in_array($currentUser->id, $userIds))) {
                        $options[] = [
                            'label' => '⭐️ My Leads ('.$currentUser->name.')',
                            'value' => (string) $currentUser->id,
                        ];
                    }

                    foreach ($users as $user) {
                        if ($currentUser && (int) $user->id === (int) $currentUser->id) {
                            continue;
                        }

                        $options[] = [
                            'label' => $user->name,
                            'value' => (string) $user->id,
                        ];
                    }

                    return $options;
                })(),
                'allow_multiple_values' => true,
                'sortable' => true,
                'visibility' => true,
            ],
            [
                'index' => 'person.id',
                'label' => trans('admin::app.leads.index.kanban.columns.contact-person'),
                'type' => 'string',
                'searchable' => false,
                'search_field' => 'in',
                'filterable' => false,
                'allow_multiple_values' => true,
                'sortable' => true,
                'visibility' => true,
            ],
            [
                'index' => 'lead_type_id',
                'label' => trans('admin::app.leads.index.kanban.columns.lead-type'),
                'type' => 'string',
                'searchable' => false,
                'search_field' => 'in',
                'filterable' => true,
                'filterable_type' => 'dropdown',
                'filterable_options' => $this->typeRepository->all(['name as label', 'id as value'])->toArray(),
                'allow_multiple_values' => true,
                'sortable' => true,
                'visibility' => true,
            ],
            [
                'index' => 'lead_source_id',
                'label' => trans('admin::app.leads.index.kanban.columns.source'),
                'type' => 'string',
                'searchable' => false,
                'search_field' => 'in',
                'filterable' => true,
                'filterable_type' => 'dropdown',
                'filterable_options' => $this->sourceRepository->all(['name as label', 'id as value'])->toArray(),
                'allow_multiple_values' => true,
                'sortable' => true,
                'visibility' => true,
            ],
            [
                'index' => 'tags.name',
                'label' => trans('admin::app.leads.index.kanban.columns.tags'),
                'type' => 'string',
                'searchable' => false,
                'search_field' => 'in',
                'filterable' => true,
                'allow_multiple_values' => true,
                'sortable' => true,
                'visibility' => true,
                'filterable_type' => 'searchable_dropdown',
                'filterable_options' => [
                    'repository' => TagRepository::class,
                    'column' => [
                        'label' => 'name',
                        'value' => 'name',
                    ],
                ],
            ],
            [
                'index' => 'assigned_date',
                'label' => 'Assigned Date',
                'type' => 'date',
                'searchable' => false,
                'search_field' => 'between',
                'filterable' => true,
                'filterable_type' => 'date_range',
                'filterable_options' => DateRangeOptionEnum::options(),
                'allow_multiple_values' => true,
                'sortable' => true,
                'visibility' => true,
            ],
            [
                'index' => 'created_at',
                'label' => trans('admin::app.leads.index.kanban.columns.created-at'),
                'type' => 'date',
                'searchable' => false,
                'search_field' => 'between',
                'filterable' => true,
                'filterable_type' => 'date_range',
                'filterable_options' => DateRangeOptionEnum::options(),
                'allow_multiple_values' => true,
                'sortable' => true,
                'visibility' => true,
            ],
        ];
    }

    /**
     * Apply the kanban date range filters to the given lead query. These filters are sent as a
     * dedicated parameter rather than through the search string, so they are applied here.
     *
     * The datagrid's date column type is reused to resolve the requested value, which keeps the
     * quick filter options, the partial ranges and the day boundaries consistent between the
     * kanban and the lead listing.
     *
     * @param  mixed  $query
     */
    private function applyDateRangeFilters($query): void
    {
        $tablePrefix = DB::getTablePrefix();

        foreach ($this->getKanbanDateColumns() as $index => $columnName) {
            $requestedDates = request($index);

            if (empty($requestedDates)) {
                continue;
            }

            $column = new DateColumn([
                'index' => $index,
                'label' => $index,
                'type' => 'date',
                'filterable' => true,
                'filterable_type' => 'date_range',
            ]);

            $column->setColumnName($columnName);

            $column->processFilter($query, $requestedDates);
        }
    }

    /**
     * Returns the kanban date columns, mapped to their qualified table column name.
     */
    private function getKanbanDateColumns(): array
    {
        return [
            'assigned_date' => 'leads.assigned_at',
            'expected_close_date' => 'leads.expected_close_date',
            'created_at' => 'leads.created_at',
        ];
    }

    /**
     * Create lead with specified AI.
     */
    public function createByAI()
    {
        $leadData = [];

        $errorMessages = [];

        foreach (request()->file('files') as $file) {
            $lead = $this->processFile($file);

            if (
                isset($lead['status'])
                && $lead['status'] === 'error'
            ) {
                $errorMessages[] = $lead['message'];
            } else {
                $leadData[] = $lead;
            }
        }

        if (isset($errorMessages[0]['code'])) {
            return response()->json(MagicAI::errorHandler($errorMessages[0]['message']));
        }

        if (
            empty($leadData)
            && ! empty($errorMessages)
        ) {
            return response()->json(MagicAI::errorHandler(implode(', ', $errorMessages)), 400);
        }

        if (empty($leadData)) {
            return response()->json(MagicAI::errorHandler(trans('admin::app.leads.no-valid-files')), 400);
        }

        return response()->json([
            'message' => trans('admin::app.leads.create-success'),
            'leads' => $this->createLeads($leadData),
        ]);
    }

    /**
     * Process file.
     *
     * @param  mixed  $file
     */
    private function processFile($file)
    {
        $validator = Validator::make(
            ['file' => $file],
            ['file' => 'required|extensions:'.str_replace(' ', '', self::SUPPORTED_TYPES)]
        );

        if ($validator->fails()) {
            return MagicAI::errorHandler($validator->errors()->first());
        }

        $base64Pdf = base64_encode(file_get_contents($file->getRealPath()));

        $extractedData = MagicAIService::extractDataFromFile($base64Pdf);

        $lead = MagicAI::mapAIDataToLead($extractedData);

        return $lead;
    }

    private function createLeads($rawLeads): array
    {
        $leads = [];

        foreach ($rawLeads as $rawLead) {
            $person = null;
            $lead = null;
            $isNewLead = false;

            // Find existing person by email
            foreach ($rawLead['person']['emails'] as $email) {
                $person = $this->personRepository
                    ->whereJsonContains('emails', [['value' => $email['value']]])
                    ->first();

                if ($person) {
                    $rawLead['person']['id'] = $person->id;
                    break;
                }
            }

            if ($person) {
                // Find existing open lead for this person
                $lead = $this->leadRepository->getModel()
                    ->where('person_id', $person->id)
                    ->where(function ($query) {
                        $query->whereNull('status')->orWhere('status', 1);
                    })
                    ->latest()
                    ->first();
            }

            if (! $lead) {
                // Create a new lead
                Event::dispatch('lead.create.before');

                $pipeline = $this->pipelineRepository->getDefaultPipeline();
                $stage = $pipeline->stages()->first();

                $lead = $this->leadRepository->create(array_merge($rawLead, [
                    'lead_pipeline_id' => $pipeline->id,
                    'lead_pipeline_stage_id' => $stage->id,
                ]));

                Event::dispatch('lead.create.after', $lead);
                $isNewLead = true;
            } else {
                // Append note to existing lead
                $activityTitle = '✨ Magic AI Data Extraction: '.($rawLead['title'] ?? 'Untitled');

                $message = '<p>Magic AI extracted data from an uploaded file:</p>';
                $message .= "<ul style='margin-top: 8px; margin-bottom: 8px; padding-left: 20px; list-style-type: disc;'>";
                if (! empty($rawLead['title'])) {
                    $message .= "<li><strong>Title:</strong> {$rawLead['title']}</li>";
                }
                if (isset($rawLead['lead_value'])) {
                    $message .= "<li><strong>Value:</strong> {$rawLead['lead_value']}</li>";
                }

                $emails = collect($rawLead['person']['emails'] ?? [])->pluck('value')->filter()->implode(', ');
                if (! empty($emails)) {
                    $message .= "<li><strong>Emails:</strong> {$emails}</li>";
                }

                $phones = collect($rawLead['person']['contact_numbers'] ?? [])->pluck('value')->filter()->implode(', ');
                if (! empty($phones)) {
                    $message .= "<li><strong>Contact Numbers:</strong> {$phones}</li>";
                }

                $message .= '</ul>';
                $activity = app(ActivityRepository::class)->create([
                    'title' => $activityTitle,
                    'type' => 'note',
                    'comment' => $message,
                    'schedule_from' => now(),
                    'schedule_to' => now(),
                    'is_done' => 1,
                    'user_id' => $lead->user_id ?? auth()->guard('user')->user()->id ?? 1,
                ]);

                if (method_exists($activity, 'leads')) {
                    $activity->leads()->syncWithoutDetaching([$lead->id]);
                }

                if ($person && method_exists($activity, 'persons')) {
                    $activity->persons()->syncWithoutDetaching([$person->id]);
                }

                $lead->touch();
            }

            $leads[] = $lead;
        }

        return $leads;
    }

    /**
     * Download sample Excel template for lead import.
     */
    public function downloadSampleExcel()
    {
        $samplePath = public_path('test_50_leads.xlsx');
        if (file_exists($samplePath)) {
            return response()->download($samplePath, 'leads_sample_template.xlsx');
        }

        $csvPath = public_path('test_50_leads.csv');
        if (file_exists($csvPath)) {
            return response()->download($csvPath, 'leads_sample_template.csv');
        }

        return response()->json(['message' => 'Sample template not found.'], 404);
    }

    /**
     * Import leads directly from Excel / CSV spreadsheet into selected pipeline.
     */
    public function importExcel(Request $request): JsonResponse
    {
        if (! bouncer()->hasPermission('leads.create')) {
            return response()->json([
                'message' => trans('admin::app.common.access-denied'),
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:20480',
            'lead_pipeline_id' => 'required|integer|exists:lead_pipelines,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['xlsx', 'xls', 'csv', 'txt'])) {
            return response()->json([
                'message' => trans('admin::app.leads.index.import-excel.invalid-header'),
            ], 422);
        }

        $pipeline = $this->pipelineRepository->findOrFail($request->input('lead_pipeline_id'));
        $currentUserId = auth()->guard('user')->id();
        $originalFileName = $file->getClientOriginalName();

        // Store file securely in local storage
        $storedName = 'lead_import_'.uniqid().'.'.$extension;
        $relativeFilePath = $file->storeAs('imports', $storedName, 'local');

        // Create tracking batch
        $batch = LeadImportBatch::create([
            'file_name' => $originalFileName,
            'lead_pipeline_id' => $pipeline->id,
            'user_id' => $currentUserId,
            'total_records' => 0,
            'created_count' => 0,
            'skipped_count' => 0,
            'status' => 'pending',
        ]);

        $isTesting = app()->environment('testing');

        if ($isTesting) {
            ProcessLeadImportJob::dispatchSync(
                $batch->id,
                $relativeFilePath,
                $pipeline->id,
                $currentUserId
            );

            $batch->refresh();

            return response()->json([
                'success' => true,
                'count' => $batch->total_records,
                'created_count' => $batch->created_count,
                'skipped_count' => $batch->skipped_count,
                'batch_id' => $batch->id,
                'pipeline_id' => $pipeline->id,
                'message' => $batch->skipped_count > 0
                    ? "Successfully imported {$batch->created_count} leads. {$batch->skipped_count} duplicate leads were skipped."
                    : "Successfully imported {$batch->created_count} leads.",
                'redirect_url' => route('admin.leads.index', ['pipeline_id' => $pipeline->id]),
            ]);
        }

        // Dispatch background queued job to database connection
        ProcessLeadImportJob::dispatch(
            $batch->id,
            $relativeFilePath,
            $pipeline->id,
            $currentUserId
        )->onConnection('database');

        // Automatically trigger background worker if not currently active
        if (PHP_OS_FAMILY !== 'Windows') {
            $runningWorkers = (int) shell_exec('pgrep -f "artisan queue:work" 2>/dev/null | wc -l');
            if ($runningWorkers === 0) {
                exec('nohup php '.base_path('artisan').' queue:work database --stop-when-empty > /dev/null 2>&1 &');
            }
        }

        return response()->json([
            'success' => true,
            'async' => true,
            'batch_id' => $batch->id,
            'message' => "File uploaded successfully! '{$originalFileName}' is being processed in the background. You'll receive a popup alert once all leads are imported.",
            'redirect_url' => route('admin.leads.import_tracking'),
        ]);
    }

    /**
     * Display lead import tracking & export page.
     */
    public function importTracking(): View|JsonResponse
    {
        if (request()->ajax() || request()->wantsJson()) {
            return $this->importHistory();
        }

        return view('admin::leads.import-tracking');
    }

    /**
     * Display batch leads full page.
     */
    public function viewBatchLeads(int $id): View
    {
        $batch = LeadImportBatch::with('initialPipeline', 'user')->findOrFail($id);

        return view('admin::leads.view-batch-leads', compact('batch'));
    }

    /**
     * Get all lead import batches with real-time status metrics.
     */
    public function importHistory(): JsonResponse
    {
        $batches = LeadImportBatch::with(['initialPipeline', 'user'])
            ->orderByDesc('id')
            ->get()
            ->map(function ($batch) {
                $leads = $batch->leads()->with(['stage', 'pipeline'])->get();

                $wonCount = 0;
                $lostCount = 0;
                $openCount = 0;
                $stageCounts = [];
                $pipelineCounts = [];

                foreach ($leads as $lead) {
                    if ($lead->status === 0 || $lead->stage?->code === 'lost') {
                        $lostCount++;
                    } elseif ($lead->stage?->code === 'won') {
                        $wonCount++;
                    } else {
                        $openCount++;
                    }

                    $stageName = $lead->stage?->name ?? 'Unknown';
                    $stageCounts[$stageName] = ($stageCounts[$stageName] ?? 0) + 1;

                    $pipelineName = $lead->pipeline?->name ?? 'Unknown';
                    $pipelineCounts[$pipelineName] = ($pipelineCounts[$pipelineName] ?? 0) + 1;
                }

                $total = $batch->total_records ?: $leads->count();
                $winRate = $total > 0 ? round(($wonCount / $total) * 100, 1) : 0;

                return [
                    'id' => $batch->id,
                    'file_name' => $batch->file_name,
                    'status' => $batch->status ?? 'completed',
                    'created_count' => $batch->created_count ?? $total,
                    'skipped_count' => $batch->skipped_count ?? 0,
                    'error_message' => $batch->error_message,
                    'created_at' => $batch->created_at->format('Y-m-d H:i'),
                    'created_at_human' => $batch->created_at->diffForHumans(),
                    'days_elapsed' => (int) $batch->created_at->diffInDays(Carbon::now()),
                    'user_name' => $batch->user?->name ?? 'Admin',
                    'initial_pipeline' => $batch->initialPipeline?->name ?? 'Default',
                    'total_records' => $total,
                    'stats' => [
                        'open' => $openCount,
                        'won' => $wonCount,
                        'lost' => $lostCount,
                        'win_rate' => $winRate,
                    ],
                    'stages' => $stageCounts,
                    'pipelines' => $pipelineCounts,
                ];
            });

        return response()->json(['batches' => $batches]);
    }

    /**
     * Get leads belonging to a specific import batch.
     */
    public function importBatchLeads(int $id): JsonResponse
    {
        $batch = LeadImportBatch::with('initialPipeline')->findOrFail($id);
        $optionsCache = AttributeOption::pluck('name', 'id')->toArray();

        $batchCreated = $batch->created_at;
        $batchFileName = $batch->file_name ?? '-';
        $initialPipeline = $batch->initialPipeline?->name ?? '-';

        $resolveOption = function ($val) use ($optionsCache) {
            if (empty($val)) {
                return '-';
            }

            return $optionsCache[$val] ?? (string) $val;
        };

        $branchAttr = Attribute::where('entity_type', 'leads')
            ->whereIn('code', ['branch', 'branches', 'lead_branch'])
            ->first();
        $validBranchOptions = $branchAttr ? $branchAttr->options->pluck('name', 'id')->toArray() : [];
        $allGroups = Group::pluck('name', 'id')->toArray();

        $resolveBranch = function ($lead) use ($validBranchOptions, $allGroups) {
            $val = $lead->branch;
            if (! empty($val)) {
                if (isset($validBranchOptions[$val])) {
                    return $validBranchOptions[$val];
                }

                if (isset($allGroups[$val])) {
                    $grpName = $allGroups[$val];

                    return match ($grpName) {
                        'Madurai' => 'Madurai Branch',
                        'Coimbatore' => 'Coimbatore Branch',
                        'Salem' => 'Salem Branch',
                        'Chennai' => 'Chennai - Main Branch',
                        default => $grpName,
                    };
                }

                $str = trim((string) $val);
                if (! in_array(strtolower($str), ['existing customer', 'new customer', 'existing partner', 'new partner'])) {
                    return $str;
                }
            }

            if ($lead->user_id && $lead->user?->groups->isNotEmpty()) {
                $grpName = $lead->user->groups->first()->name;

                return match ($grpName) {
                    'Madurai' => 'Madurai Branch',
                    'Coimbatore' => 'Coimbatore Branch',
                    'Salem' => 'Salem Branch',
                    'Chennai' => 'Chennai - Main Branch',
                    default => $grpName,
                };
            }

            return '-';
        };

        $formatPrice = function ($val) {
            if ($val === null || $val === '') {
                return '-';
            }

            return is_numeric($val) ? number_format((float) $val, 2) : (string) $val;
        };

        $formatText = function ($val) {
            return (empty($val) && $val !== 0 && $val !== '0') ? '-' : (string) $val;
        };

        $leads = $batch->leads()
            ->with(['stage', 'pipeline', 'person', 'user', 'type', 'source'])
            ->orderByDesc('id')
            ->get();

        $leadIds = $leads->pluck('id')->toArray();

        $voipCallStats = ! empty($leadIds) && Schema::hasTable('voip_calls')
            ? DB::table('voip_calls')
                ->whereIn('lead_id', $leadIds)
                ->select('lead_id', DB::raw('MIN(created_at) as first_call'), DB::raw('MAX(created_at) as last_call'))
                ->groupBy('lead_id')
                ->get()
                ->keyBy('lead_id')
            : collect();

        $activityCallStats = ! empty($leadIds)
            ? DB::table('lead_activities')
                ->join('activities', 'activities.id', '=', 'lead_activities.activity_id')
                ->whereIn('lead_activities.lead_id', $leadIds)
                ->where('activities.type', 'call')
                ->select('lead_activities.lead_id', DB::raw('MIN(activities.created_at) as first_call'), DB::raw('MAX(activities.created_at) as last_call'))
                ->groupBy('lead_activities.lead_id')
                ->get()
                ->keyBy('lead_id')
            : collect();

        $resolveFirstCall = function ($lead) use ($voipCallStats, $activityCallStats) {
            if (! empty($lead->first_call_date)) {
                return Carbon::parse($lead->first_call_date)->format('Y-m-d');
            }
            $times = array_filter([
                $voipCallStats->get($lead->id)?->first_call,
                $activityCallStats->get($lead->id)?->first_call,
            ]);
            if (! empty($times)) {
                return Carbon::parse(min($times))->format('Y-m-d H:i');
            }

            return '-';
        };

        $resolveLastCall = function ($lead) use ($voipCallStats, $activityCallStats) {
            if (! empty($lead->last_call_date)) {
                return Carbon::parse($lead->last_call_date)->format('Y-m-d');
            }
            $times = array_filter([
                $voipCallStats->get($lead->id)?->last_call,
                $activityCallStats->get($lead->id)?->last_call,
            ]);
            if (! empty($times)) {
                return Carbon::parse(max($times))->format('Y-m-d H:i');
            }

            return '-';
        };

        $mappedLeads = $leads->map(function ($lead) use ($batchCreated, $batchFileName, $initialPipeline, $resolveOption, $formatPrice, $formatText, $resolveFirstCall, $resolveLastCall, $resolveBranch) {
            $statusLabel = 'Open';
            if ($lead->status === 0 || $lead->stage?->code === 'lost') {
                $statusLabel = 'Not Interested';
            } elseif ($lead->stage?->code === 'won') {
                $statusLabel = 'Converted';
            }

            $phone = '-';
            if ($lead->person && ! empty($lead->person->contact_numbers)) {
                $raw = is_array($lead->person->contact_numbers) ? ($lead->person->contact_numbers[0]['value'] ?? '') : '';
                $phone = $raw ?: '-';
            }

            $email = '-';
            if ($lead->person && ! empty($lead->person->emails)) {
                $rawEmail = is_array($lead->person->emails) ? ($lead->person->emails[0]['value'] ?? '') : '';
                $email = $rawEmail ?: '-';
            }

            return [
                // 1. Lead and Title ID
                'id' => $lead->id,
                'title' => $lead->title,
                'view_url' => route('admin.leads.view', $lead->id, false),

                // 2. Contact Information
                'person_name' => $lead->person?->name ?? '-',
                'phone' => $phone,
                'email' => $email,
                'location' => $lead->city_pincode ?: '-',

                // 3. Other Details
                'upload_date' => $batchCreated ? $batchCreated->format('Y-m-d H:i') : '-',
                'original_file' => $batchFileName,
                'initial_pipeline' => $initialPipeline,
                'current_pipeline' => $lead->pipeline?->name ?? '-',
                'current_stage' => $lead->stage?->name ?? '-',
                'status' => $statusLabel,

                // 4. About Lead
                'branch' => $resolveBranch($lead),
                'agent_name' => $lead->user?->name ?? 'Unassigned',
                'source_name' => $lead->source?->name ?? '-',
                'type_name' => $lead->type?->name ?? '-',

                // 5. Customer Profile
                'customer_id' => $lead->existing_customer_id ?: '-',
                'scheme_intent' => $resolveOption($lead->scheme_intent),
                'employment_type' => $resolveOption($lead->employment_type),
                'monthly_income_range' => $resolveOption($lead->monthly_income_range),
                'first_call_date' => $resolveFirstCall($lead),
                'last_call_date' => $resolveLastCall($lead),
                'link_shared' => $resolveOption($lead->link_shared),
                'feedback' => $resolveOption($lead->link_shared),

                // 6. Auura Services Fields
                'service_interest' => $resolveOption($lead->primary_service_interest),
                'chit_type' => $resolveOption($lead->chit_type),
                'chit_value' => $formatPrice($lead->chit_value),
                'chit_duration' => $formatText($lead->chit_duration),
                'chit_monthly_payment' => $formatPrice($lead->chit_monthly_payment),
                'chit_plan' => $resolveOption($lead->chit_plan),
                'loan_type' => $resolveOption($lead->loan_type),
                'loan_required_value' => $formatPrice($lead->loan_required_value),
                'loan_duration' => $formatText($lead->loan_duration),
                'loan_cibil_score' => $formatText($lead->loan_cibil_score),
                'loan_rate_of_interest' => $formatText($lead->loan_rate_of_interest),
                'insurance_type' => $resolveOption($lead->insurance_type),
                'insurance_sum_assured' => $formatPrice($lead->insurance_sum_assured),
                'insurance_yearly_premium' => $formatPrice($lead->insurance_yearly_premium),
                'insurance_monthly_premium' => $formatPrice($lead->insurance_monthly_premium),
            ];
        });

        return response()->json([
            'batch' => [
                'id' => $batch->id,
                'file_name' => $batch->file_name,
                'created_at' => $batch->created_at->format('M d, Y h:i A'),
                'total_records' => $batch->total_records ?: $leads->count(),
            ],
            'leads' => $mappedLeads,
        ]);
    }

    /**
     * Export leads belonging to a specific import batch.
     */
    public function exportBatchLeads(int $id)
    {
        $batch = LeadImportBatch::findOrFail($id);

        $cleanName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($batch->file_name, PATHINFO_FILENAME));
        $dateStr = $batch->created_at->format('Y_m_d');
        $filename = "import_tracking_{$cleanName}_{$dateStr}.xlsx";

        return Excel::download(
            new LeadImportBatchExport($id),
            $filename
        );
    }

    /**
     * Search candidate leads for merging with the given source lead.
     */
    public function searchMergeTargets(int $id): JsonResponse
    {
        $query = trim((string) request('query', ''));
        $sourceLead = $this->leadRepository->find($id);

        if (! $sourceLead) {
            return response()->json(['data' => []]);
        }

        $leadQuery = $this->leadRepository->getModel()
            ->with(['person', 'stage', 'pipeline', 'user'])
            ->where('id', '!=', $id);

        if (! empty($query)) {
            $cleanId = preg_replace('/[^0-9]/', '', $query);

            $leadQuery->where(function ($q) use ($query, $cleanId) {
                if (! empty($cleanId)) {
                    $q->orWhere('id', (int) $cleanId);
                }

                $q->orWhere('title', 'like', "%{$query}%")
                    ->orWhereHas('person', function ($personQ) use ($query) {
                        $personQ->where('name', 'like', "%{$query}%")
                            ->orWhere('emails', 'like', "%{$query}%")
                            ->orWhere('contact_numbers', 'like', "%{$query}%");
                    });
            });
        } else {
            $person = $sourceLead->person;
            $phones = [];
            $emails = [];
            if ($person) {
                if (! empty($person->contact_numbers) && is_array($person->contact_numbers)) {
                    foreach ($person->contact_numbers as $c) {
                        $val = is_array($c) ? ($c['value'] ?? '') : (string) $c;
                        $digits = preg_replace('/\D/', '', $val);
                        if (strlen($digits) >= 10) {
                            $phones[] = substr($digits, -10);
                        }
                    }
                }
                if (! empty($person->emails) && is_array($person->emails)) {
                    foreach ($person->emails as $e) {
                        $val = is_array($e) ? ($e['value'] ?? '') : (string) $e;
                        if (! empty($val)) {
                            $emails[] = $val;
                        }
                    }
                }
            }

            if (! empty($phones) || ! empty($emails)) {
                $leadQuery->where(function ($q) use ($phones, $emails) {
                    $q->whereHas('person', function ($personQ) use ($phones, $emails) {
                        foreach ($phones as $phone) {
                            $personQ->orWhere('contact_numbers', 'like', "%{$phone}%");
                        }
                        foreach ($emails as $email) {
                            $personQ->orWhere('emails', 'like', "%{$email}%");
                        }
                    });
                });
            } else {
                $leadQuery->orderBy('updated_at', 'desc')->limit(5);
            }
        }

        $results = $leadQuery->orderBy('updated_at', 'desc')->limit(5)->get();

        $data = $results->map(function ($lead) {
            $person = $lead->person;
            $phone = '';
            $email = '';
            if ($person) {
                if (! empty($person->contact_numbers) && is_array($person->contact_numbers)) {
                    $first = $person->contact_numbers[0] ?? null;
                    $phone = is_array($first) ? ($first['value'] ?? '') : (string) $first;
                }
                if (! empty($person->emails) && is_array($person->emails)) {
                    $first = $person->emails[0] ?? null;
                    $email = is_array($first) ? ($first['value'] ?? '') : (string) $first;
                }
            }

            $numericVal = (float) ($lead->lead_value ?? 0);

            return [
                'id' => $lead->id,
                'title' => $lead->title,
                'lead_value' => $numericVal > 0 ? core()->formatBasePrice($lead->lead_value) : null,
                'stage_name' => $lead->stage?->name ?: 'In Progress',
                'pipeline_name' => $lead->pipeline?->name ?: 'Default Pipeline',
                'agent_name' => $lead->user?->name ?: 'Unassigned',
                'person_name' => $person?->name ?: 'No Contact',
                'phone' => $phone,
                'email' => $email,
                'created_at_human' => $lead->created_at ? $lead->created_at->diffForHumans() : '',
            ];
        });

        return response()->json([
            'data' => $data,
        ]);
    }

    /**
     * Merge the source lead into a target lead.
     */
    public function merge(int $id): JsonResponse
    {
        $targetLeadId = (int) request('target_lead_id');

        if (empty($targetLeadId) || $targetLeadId === $id) {
            return response()->json([
                'message' => 'Invalid target lead selected for merging.',
            ], 422);
        }

        $sourceLead = $this->leadRepository->find($id);
        $targetLead = $this->leadRepository->find($targetLeadId);

        if (! $sourceLead || ! $targetLead) {
            return response()->json([
                'message' => 'Source or target lead could not be found.',
            ], 404);
        }

        try {
            DB::beginTransaction();

            Event::dispatch('lead.merge.before', ['source' => $sourceLead, 'target' => $targetLead]);

            // 1. Transfer Activities from Source Lead to Target Lead
            $sourceActivityIds = DB::table('lead_activities')
                ->where('lead_id', $sourceLead->id)
                ->pluck('activity_id')
                ->toArray();

            if (! empty($sourceActivityIds)) {
                $targetActivityIds = DB::table('lead_activities')
                    ->where('lead_id', $targetLead->id)
                    ->pluck('activity_id')
                    ->toArray();

                $newActivityIds = array_diff($sourceActivityIds, $targetActivityIds);

                if (! empty($newActivityIds)) {
                    $insertData = array_map(fn ($actId) => [
                        'lead_id' => $targetLead->id,
                        'activity_id' => $actId,
                    ], $newActivityIds);

                    DB::table('lead_activities')->insert($insertData);
                }

                DB::table('lead_activities')->where('lead_id', $sourceLead->id)->delete();
            }

            // 2. Transfer Emails
            DB::table('emails')
                ->where('lead_id', $sourceLead->id)
                ->update(['lead_id' => $targetLead->id]);

            // 3. Transfer WhatsApp Messages (if table exists)
            if (Schema::hasTable('whatsapp_messages')) {
                DB::table('whatsapp_messages')
                    ->where('lead_id', $sourceLead->id)
                    ->update(['lead_id' => $targetLead->id]);
            }

            // 4. Transfer Quotes
            if (Schema::hasTable('lead_quotes')) {
                $sourceQuoteIds = DB::table('lead_quotes')->where('lead_id', $sourceLead->id)->pluck('quote_id')->toArray();
                $targetQuoteIds = DB::table('lead_quotes')->where('lead_id', $targetLead->id)->pluck('quote_id')->toArray();
                $newQuoteIds = array_diff($sourceQuoteIds, $targetQuoteIds);
                if (! empty($newQuoteIds)) {
                    $quoteInserts = array_map(fn ($qId) => ['lead_id' => $targetLead->id, 'quote_id' => $qId], $newQuoteIds);
                    DB::table('lead_quotes')->insert($quoteInserts);
                }
                DB::table('lead_quotes')->where('lead_id', $sourceLead->id)->delete();
            }
            if (Schema::hasTable('quotes') && Schema::hasColumn('quotes', 'lead_id')) {
                DB::table('quotes')->where('lead_id', $sourceLead->id)->update(['lead_id' => $targetLead->id]);
            }

            // 5. Transfer Products
            if (Schema::hasTable('lead_products')) {
                $sourceProducts = DB::table('lead_products')->where('lead_id', $sourceLead->id)->get();
                foreach ($sourceProducts as $p) {
                    $exists = DB::table('lead_products')
                        ->where('lead_id', $targetLead->id)
                        ->where('product_id', $p->product_id)
                        ->exists();

                    if (! $exists) {
                        $pArr = (array) $p;
                        unset($pArr['id']);
                        $pArr['lead_id'] = $targetLead->id;
                        DB::table('lead_products')->insert($pArr);
                    }
                }
                DB::table('lead_products')->where('lead_id', $sourceLead->id)->delete();
            }

            // 6. Transfer Tags
            if (Schema::hasTable('lead_tags')) {
                $sourceTagIds = DB::table('lead_tags')->where('lead_id', $sourceLead->id)->pluck('tag_id')->toArray();
                $targetTagIds = DB::table('lead_tags')->where('lead_id', $targetLead->id)->pluck('tag_id')->toArray();
                $newTagIds = array_diff($sourceTagIds, $targetTagIds);
                if (! empty($newTagIds)) {
                    $tagInserts = array_map(fn ($tId) => ['lead_id' => $targetLead->id, 'tag_id' => $tId], $newTagIds);
                    DB::table('lead_tags')->insert($tagInserts);
                }
                DB::table('lead_tags')->where('lead_id', $sourceLead->id)->delete();
            }

            // 7. Enrich Contact Person (Phone numbers & Emails)
            $sourcePerson = $sourceLead->person;
            $targetPerson = $targetLead->person;

            if ($sourcePerson && $targetPerson && $sourcePerson->id !== $targetPerson->id) {
                $targetPhones = is_array($targetPerson->contact_numbers) ? $targetPerson->contact_numbers : [];
                $targetEmails = is_array($targetPerson->emails) ? $targetPerson->emails : [];
                $sourcePhones = is_array($sourcePerson->contact_numbers) ? $sourcePerson->contact_numbers : [];
                $sourceEmails = is_array($sourcePerson->emails) ? $sourcePerson->emails : [];

                $existingPhoneValues = array_map(fn ($c) => is_array($c) ? ($c['value'] ?? '') : (string) $c, $targetPhones);
                $existingEmailValues = array_map(fn ($e) => is_array($e) ? ($e['value'] ?? '') : (string) $e, $targetEmails);

                foreach ($sourcePhones as $sp) {
                    $val = is_array($sp) ? ($sp['value'] ?? '') : (string) $sp;
                    if (! empty($val) && ! in_array($val, $existingPhoneValues, true)) {
                        $targetPhones[] = is_array($sp) ? $sp : ['value' => $val, 'label' => 'other'];
                        $existingPhoneValues[] = $val;
                    }
                }

                foreach ($sourceEmails as $se) {
                    $val = is_array($se) ? ($se['value'] ?? '') : (string) $se;
                    if (! empty($val) && ! in_array($val, $existingEmailValues, true)) {
                        $targetEmails[] = is_array($se) ? $se : ['value' => $val, 'label' => 'other'];
                        $existingEmailValues[] = $val;
                    }
                }

                $targetPerson->contact_numbers = $targetPhones;
                $targetPerson->emails = $targetEmails;
                $targetPerson->save();
            }

            // 8. Log System Audit Activity on Target Lead
            $currentUser = auth()->guard('user')->user();
            $activityTitle = "Merged Lead #{$sourceLead->id}";
            $activityComment = "<p>Consolidated all WhatsApp chats, emails, notes, calls, and files from duplicate Lead <strong>#{$sourceLead->id} ({$sourceLead->title})</strong> into this lead.</p>";

            $activity = app(ActivityRepository::class)->create([
                'title' => $activityTitle,
                'type' => 'note',
                'comment' => $activityComment,
                'schedule_from' => null,
                'schedule_to' => null,
                'is_done' => 1,
                'user_id' => $currentUser?->id ?? 1,
            ]);

            if (method_exists($activity, 'leads')) {
                $activity->leads()->syncWithoutDetaching([$targetLead->id]);
            }

            // 9. Safely Delete Source Lead
            $this->leadRepository->delete($sourceLead->id);

            // 10. Update target lead timestamp and forget activity cache
            $targetLead->touch();
            Cache::forget('lead_activity_'.$targetLead->id);
            Cache::forget('lead_activity_'.$sourceLead->id);

            Event::dispatch('lead.merge.after', ['target' => $targetLead, 'source_id' => $id]);

            DB::commit();

            session()->flash('success', "Lead #{$id} was successfully merged into Lead #{$targetLead->id}.");

            return response()->json([
                'success' => true,
                'message' => "Lead #{$id} was successfully merged into Lead #{$targetLead->id}.",
                'redirect_url' => route('admin.leads.view', $targetLead->id, false),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Lead merge failed: '.$e->getMessage(), ['source_id' => $id, 'target_id' => $targetLeadId]);

            return response()->json([
                'message' => 'Failed to merge leads: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the status of an Auura Scheme Enquiry.
     */
    public function updateEnquirySchemeStatus(Request $request, int $id, int $enquiryId): JsonResponse
    {
        $allowedStatuses = ['New', 'Opened', 'Consulted', 'Awaiting', 'Closed - Won', 'Closed - Lost'];

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:'.implode(',', $allowedStatuses),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $enquiry = AuuraEnquiryScheme::where('lead_id', $id)
            ->where('id', $enquiryId)
            ->firstOrFail();

        $oldStatus = $enquiry->status;
        $newStatus = $request->input('status');

        if (in_array($oldStatus, ['Closed - Won', 'Closed - Lost'], true)) {
            return response()->json([
                'success' => false,
                'message' => "This enquiry is finalized as {$oldStatus} and its status cannot be changed.",
            ], 422);
        }

        $enquiry->update(['status' => $newStatus]);

        $lead = $this->leadRepository->find($id);
        $assignedProduct = null;
        $assignmentResult = null;

        // When marked as Closed - Won and enquiry has a scheme_id, assign scheme to lead and call Auura API
        if ($newStatus === 'Closed - Won' && ! empty($enquiry->scheme_id) && $lead) {
            try {
                // 1. Ensure product exists in CRM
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

                // 2. Attach product to lead_products if not already attached
                $leadProduct = $lead->products()->where('product_id', $product->id)->first();
                if (! $leadProduct) {
                    $leadProduct = $lead->products()->create([
                        'product_id' => $product->id,
                        'quantity' => 1,
                        'price' => $enquiry->chit_value ?? $product->price ?? 0,
                        'amount' => $enquiry->chit_value ?? $product->price ?? 0,
                    ]);
                }

                // 3. Recalculate lead value
                $lead->unsetRelation('products');
                $lead->load('products');
                $newLeadValue = (float) $lead->products->sum('amount');
                if ($newLeadValue > 0) {
                    $lead->update(['lead_value' => $newLeadValue]);
                }

                // 4. Scheme assignment in Auura:
                // Managed in CRM DB (lead_products). If lead is already Won, sync to Auura immediately.
                // Otherwise, Auura customer and scheme assignment will be created when the lead attains the Won stage.
                if ($lead->stage?->code === 'won') {
                    $auuraService = app(AuuraCustomerService::class);
                    $customerId = $auuraService->getAuuraCustomerId($lead);
                    if (empty($customerId)) {
                        $customerId = $auuraService->migrateLeadToAuura($lead);
                    }

                    if (! empty($customerId)) {
                        $assignmentResult = $auuraService->assignCustomerToScheme(
                            $enquiry->scheme_id,
                            $customerId,
                            $lead,
                            $leadProduct,
                            $product->name
                        );
                    }
                }

                $assignedProduct = [
                    'id' => $leadProduct->id,
                    'lead_id' => $leadProduct->lead_id,
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'scheme_id' => $enquiry->scheme_id,
                    'auura_scheme_id' => $enquiry->scheme_id,
                    'partner_name' => $product->partner_name ?? $enquiry->partner_name,
                    'chit_value' => $product->chit_value ?? $enquiry->chit_value ?? 0,
                    'price' => $product->price ?? $enquiry->chit_value ?? 0,
                    'amount' => $enquiry->chit_value ?? $product->price ?? 0,
                    'quantity' => 1,
                    'chit_type' => $product->chit_type,
                    'auction_method' => $product->auction_method,
                    'start_date' => ! empty($product->start_date) ? Carbon::parse($product->start_date)->format('d M Y') : null,
                    'max_ceiling_value' => $product->max_ceiling_value,
                    'min_ceiling_value' => $product->min_ceiling_value,
                    'auura_assignment_id' => $leadProduct->auura_assignment_id ?? null,
                ];
            } catch (\Throwable $e) {
                Log::error('[Auura Scheme Assignment on Enquiry Closed-Won] Failed: '.$e->getMessage(), [
                    'lead_id' => $id,
                    'enquiry_id' => $enquiryId,
                ]);
            }
        }

        // Record activity note on lead timeline safely
        if ($lead) {
            try {
                $comment = "Scheme enquiry '{$enquiry->scheme_name}' status changed from '{$oldStatus}' to '{$newStatus}'.";
                if ($newStatus === 'Closed - Won' && $assignedProduct) {
                    $comment .= " Scheme '{$assignedProduct['name']}' has been assigned to this lead.";
                }

                $activity = app(ActivityRepository::class)->create([
                    'title' => 'Auura Scheme Enquiry Status Updated',
                    'type' => 'note',
                    'comment' => $comment,
                    'is_done' => 1,
                    'user_id' => auth()->guard('user')->user()?->id ?? 1,
                    'schedule_from' => now(),
                    'schedule_to' => now(),
                ]);

                if (method_exists($activity, 'leads')) {
                    $activity->leads()->syncWithoutDetaching([$lead->id]);
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to log activity note for scheme enquiry status change: '.$e->getMessage());
            }
        }

        // Check if any enquiry on this lead is still open
        $lead?->load('enquiry_schemes');
        $hasOpenEnquiries = $lead?->enquiry_schemes
            ? $lead->enquiry_schemes->contains(fn ($e) => ! in_array($e->status, ['Closed - Won', 'Closed - Lost']))
            : false;

        $msg = "Enquiry status updated to {$newStatus}.";
        if ($newStatus === 'Closed - Won' && $assignedProduct) {
            $msg .= " Scheme '{$assignedProduct['name']}' assigned to lead.";
        }

        $refreshedProducts = $lead ? $lead->fresh()->products()->with('product')->get()->map(function ($lp) {
            $p = $lp->product;

            return [
                'id' => $lp->id,
                'lead_id' => $lp->lead_id,
                'product_id' => $lp->product_id,
                'name' => $lp->name ?? $p?->name,
                'partner_name' => $p?->partner_name,
                'chit_value' => $p?->chit_value,
                'chit_type' => $p?->chit_type,
                'auction_method' => $p?->auction_method,
                'start_date' => ! empty($p?->start_date) ? Carbon::parse($p->start_date)->format('d M Y') : null,
                'max_ceiling_value' => $p?->max_ceiling_value,
                'min_ceiling_value' => $p?->min_ceiling_value,
                'quantity' => $lp->quantity ?? 1,
                'price' => $lp->price ?? $p?->chit_value ?? 0,
                'amount' => $lp->amount ?? $p?->chit_value ?? 0,
                'auura_scheme_id' => $p?->auura_scheme_id,
                'auura_assignment_id' => $lp->auura_assignment_id,
                'product' => $p,
            ];
        })->values()->toArray() : [];

        return response()->json([
            'success' => true,
            'status' => $newStatus,
            'has_open_enquiries' => $hasOpenEnquiries,
            'assigned_product' => $assignedProduct,
            'assignment_result' => $assignmentResult,
            'products' => $refreshedProducts,
            'message' => $msg,
            'lead_user_id' => $lead?->fresh()->user_id,
        ]);
    }

    /**
     * Detach schemes if lead is or becomes a Partner or in Partners Onboarding pipeline.
     */
    protected function detachLeadSchemesIfPartner(Lead $lead, string $reason = 'moved to Partners Onboarding'): bool
    {
        $isPartnerPipeline = (int) $lead->lead_pipeline_id === 161 || ($lead->pipeline && str_contains(strtolower($lead->pipeline->name), 'partner'));
        $isPartnerType = (int) $lead->lead_type_id === 1 || ($lead->type && str_contains(strtolower($lead->type->name), 'partner'));

        if (! ($isPartnerPipeline || $isPartnerType)) {
            return false;
        }

        if (! $lead->products()->exists()) {
            return false;
        }

        $lead->products()->delete();

        try {
            $activityRepo = app(ActivityRepository::class);
            $currentUser = auth()->guard('user')->user();
            $agentName = $currentUser?->name ?: 'Agent';
            $activity = $activityRepo->create([
                'title' => '📋 Chit Schemes Detached',
                'type' => 'note',
                'comment' => "Chit scheme(s) detached as lead was {$reason} by {$agentName}.",
                'schedule_from' => now(),
                'schedule_to' => now(),
                'is_done' => 1,
                'user_id' => $currentUser?->id ?: ($lead->user_id ?? 1),
            ]);

            if (method_exists($activity, 'leads')) {
                $activity->leads()->syncWithoutDetaching([$lead->id]);
            }

            if ($lead->person_id && method_exists($activity, 'persons')) {
                $activity->persons()->syncWithoutDetaching([$lead->person_id]);
            }
        } catch (\Throwable $e) {
            Log::warning('Detaching schemes activity log error: '.$e->getMessage());
        }

        return true;
    }

    /**
     * Determine if a pipeline is a partner pipeline.
     */
    protected function isPartnerPipeline($pipeline): bool
    {
        if (! $pipeline) {
            return false;
        }

        return str_contains(strtolower($pipeline->name), 'partner')
            || in_array((int) $pipeline->id, [7, 26, 161], true);
    }

    /**
     * Determine if a stage represents the onboarding / won stage.
     */
    protected function isOnboardingStage($stage): bool
    {
        if (! $stage) {
            return false;
        }

        $code = strtolower($stage->code ?? '');
        $name = strtolower($stage->name ?? '');

        return $code === 'won' || str_contains($name, 'onboard');
    }

    /**
     * Validate whether a partner lead has mandatory email and phone for onboarding.
     */
    protected function validatePartnerOnboardingContact($lead, array $data = []): ?string
    {
        $person = $lead->person;
        if (! $person && ! empty($data['person_id'])) {
            $person = app(PersonRepository::class)->find($data['person_id']);
        }

        $rawEmails = $data['person']['emails'] ?? ($data['emails'] ?? $person?->emails);
        if (is_string($rawEmails)) {
            $rawEmails = json_decode($rawEmails, true) ?? $rawEmails;
        }
        $validEmail = null;
        if (is_array($rawEmails)) {
            foreach ($rawEmails as $emailItem) {
                $val = is_array($emailItem) ? ($emailItem['value'] ?? '') : (string) $emailItem;
                if (! empty($val) && filter_var($val, FILTER_VALIDATE_EMAIL)) {
                    $validEmail = strtolower($val);
                    break;
                }
            }
        } elseif (! empty($rawEmails) && filter_var($rawEmails, FILTER_VALIDATE_EMAIL)) {
            $validEmail = strtolower($rawEmails);
        }

        if (empty($validEmail)) {
            $fallbackEmail = $data['person_email'] ?? $data['email'] ?? null;
            if (! empty($fallbackEmail) && filter_var($fallbackEmail, FILTER_VALIDATE_EMAIL)) {
                $validEmail = strtolower($fallbackEmail);
            }
        }

        $rawPhones = $data['person']['contact_numbers'] ?? ($data['contact_numbers'] ?? $person?->contact_numbers);
        if (is_string($rawPhones)) {
            $rawPhones = json_decode($rawPhones, true) ?? $rawPhones;
        }
        $validPhone = null;
        if (is_array($rawPhones)) {
            foreach ($rawPhones as $phoneItem) {
                $val = is_array($phoneItem) ? ($phoneItem['value'] ?? '') : (string) $phoneItem;
                $digits = preg_replace('/\D/', '', (string) $val);
                if (strlen($digits) >= 10) {
                    $validPhone = substr($digits, -10);
                    break;
                }
            }
        } elseif (! empty($rawPhones)) {
            $digits = preg_replace('/\D/', '', (string) $rawPhones);
            if (strlen($digits) >= 10) {
                $validPhone = substr($digits, -10);
            }
        }

        if (empty($validPhone)) {
            $fallbackPhone = $data['person_phone'] ?? $data['phone'] ?? null;
            if (! empty($fallbackPhone)) {
                $digits = preg_replace('/\D/', '', (string) $fallbackPhone);
                if (strlen($digits) >= 10) {
                    $validPhone = substr($digits, -10);
                }
            }
        }

        if (empty($validEmail) || empty($validPhone)) {
            return 'Email and mobile no required for onboarding.';
        }

        return null;
    }
}
