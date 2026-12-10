<?php

namespace Webkul\Lead\Repositories;

use Carbon\Carbon;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Webkul\Admin\Notifications\Lead\LeadAssigned;
use Webkul\Admin\Notifications\Lead\NewLeadCreated;
use Webkul\Admin\Services\CrmNotificationService;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Attribute\Repositories\AttributeValueRepository;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Core\Eloquent\Repository;
use Webkul\Lead\Contracts\Lead;
use Webkul\Lead\Models\LeadStageLedger;
use Webkul\Lead\Models\Type;
use Webkul\User\Models\User;

class LeadRepository extends Repository
{
    /**
     * Searchable fields.
     */
    protected $fieldSearchable = [
        'title',
        'lead_value',
        'status',
        'user_id',
        'user.name',
        'person_id',
        'person.name',
        'lead_source_id',
        'lead_type_id',
        'lead_pipeline_id',
        'lead_pipeline_stage_id',
        'tags.name',
        'created_at',
        'closed_at',
        'expected_close_date',
    ];

    /**
     * Create a new repository instance.
     *
     * @return void
     */
    public function __construct(
        protected StageRepository $stageRepository,
        protected PersonRepository $personRepository,
        protected ProductRepository $productRepository,
        protected AttributeRepository $attributeRepository,
        protected AttributeValueRepository $attributeValueRepository,
        Container $container
    ) {
        parent::__construct($container);
    }

    /**
     * Specify model class name.
     *
     * @return mixed
     */
    public function model()
    {
        return Lead::class;
    }

    /**
     * Get leads query.
     *
     * @param  int  $pipelineId
     * @param  int  $pipelineStageId
     * @param  string  $term
     * @param  string  $createdAtRange
     * @return mixed
     */
    public function getLeadsQuery($pipelineId, $pipelineStageId, $term, $createdAtRange)
    {
        return $this->with([
            'attribute_values',
            'pipeline',
            'stage',
        ])->scopeQuery(function ($query) use ($pipelineId, $pipelineStageId, $term, $createdAtRange) {
            return $query->select(
                'leads.id as id',
                'leads.created_at as created_at',
                'title',
                'lead_value',
                'persons.name as person_name',
                'leads.person_id as person_id',
                'lead_pipelines.id as lead_pipeline_id',
                'lead_pipeline_stages.name as status',
                'lead_pipeline_stages.id as lead_pipeline_stage_id'
            )
                ->addSelect(DB::raw('DATEDIFF('.DB::getTablePrefix().'leads.created_at + INTERVAL lead_pipelines.rotten_days DAY, now()) as rotten_days'))
                ->leftJoin('persons', 'leads.person_id', '=', 'persons.id')
                ->leftJoin('lead_pipelines', 'leads.lead_pipeline_id', '=', 'lead_pipelines.id')
                ->leftJoin('lead_pipeline_stages', 'leads.lead_pipeline_stage_id', '=', 'lead_pipeline_stages.id')
                ->where('title', 'like', "%$term%")
                ->where('leads.lead_pipeline_id', $pipelineId)
                ->where('leads.lead_pipeline_stage_id', $pipelineStageId)
                ->when($createdAtRange, function ($query) use ($createdAtRange) {
                    return $query->whereBetween('leads.created_at', $createdAtRange);
                })
                ->where(function ($query) {
                    if ($userIds = bouncer()->getAuthorizedUserIds()) {
                        $query->where(function ($q) use ($userIds) {
                            $q->whereIn('leads.user_id', $userIds)
                                ->orWhereNull('leads.user_id');
                        });
                    }
                });
        });
    }

    /**
     * Create.
     *
     * @return Lead
     */
    public function create(array $data)
    {
        foreach (['user_id', 'lead_source_id', 'lead_type_id', 'lead_pipeline_id', 'lead_pipeline_stage_id', 'expected_close_date'] as $field) {
            if (isset($data[$field]) && is_string($data[$field]) && trim($data[$field]) === '') {
                $data[$field] = null;
            }
        }

        if (isset($data['person'])) {
            if (isset($data['person']['organization_id']) && is_string($data['person']['organization_id']) && trim($data['person']['organization_id']) === '') {
                $data['person']['organization_id'] = null;
            }

            $leadUserId = ! empty($data['user_id']) ? (int) $data['user_id'] : null;

            $person = $this->resolveOrCreatePerson($data['person'], $leadUserId);

            $data['person_id'] = $person->id;
        }

        if (empty($data['title'])) {
            $personName = $person->name ?? ($data['person']['name'] ?? null);
            $data['title'] = $personName ?: 'New Lead';
        }

        if (empty($data['expected_close_date'])) {
            $data['expected_close_date'] = null;
        }

        if (! empty($data['user_id']) && empty($data['assigned_at'])) {
            $data['assigned_at'] = now();
        }

        $defaultPipeline = null;
        $defaultStageId = null;

        if (empty($data['lead_pipeline_id']) || empty($data['lead_pipeline_stage_id'])) {
            $defaultPipeline = app(PipelineRepository::class)->getDefaultPipeline();
            $defaultStageId = $defaultPipeline?->stages()->orderBy('sort_order')->value('id');
        }

        $initialPipelineId = $data['lead_pipeline_id'] ?? $defaultPipeline?->id;

        $lead = parent::create(array_merge([
            'lead_pipeline_id' => $defaultPipeline?->id,
            'original_pipeline_id' => $data['original_pipeline_id'] ?? $initialPipelineId,
            'lead_pipeline_stage_id' => $defaultStageId,
        ], $data));

        $this->syncPartnerAgencyAndOrganization($lead, $data);

        if (empty($data['city_pincode']) && ! empty($data['person_id'])) {
            $linkedPerson = (isset($person) && $person->id == $data['person_id']) ? $person : $this->personRepository->find($data['person_id']);
            if ($linkedPerson?->city_pincode) {
                $data['city_pincode'] = $linkedPerson->city_pincode;
            }
        }

        $this->attributeValueRepository->save(array_merge($data, [
            'entity_id' => $lead->id,
            'entity_type' => 'leads',
        ]));

        if (isset($data['products'])) {
            foreach ($data['products'] as $product) {
                $this->productRepository->create(array_merge($product, [
                    'lead_id' => $lead->id,
                    'amount' => $product['price'] * $product['quantity'],
                ]));
            }
        }

        $hasAgent = ! empty($lead->user_id);
        $hasBranch = ! empty($data['branch']) || ! empty($data['branches']) || ! empty($data['lead_branch']);

        if ($hasAgent || $hasBranch) {
            $this->autoAdvanceStageOnFirstAssignment($lead, null);
        }

        if ($lead->person_id && array_key_exists('user_id', $data) && ! empty($data['user_id'])) {
            $this->personRepository->update([
                'entity_type' => 'persons',
                'user_id' => (int) $data['user_id'],
                'assigned_at' => $data['assigned_at'] ?? now(),
            ], $lead->person_id);
        }

        $this->syncPersonContactCodeFromLeadType($lead, $data);

        $suppressIndividualNotifications = ($data['suppress_individual_notifications'] ?? false) || ! empty($data['import_batch_id']);

        if (! $suppressIndividualNotifications) {
            $this->notifyAdminOnLeadCreated($lead);
            CrmNotificationService::notifyLeadCreated($lead, $data['source_label'] ?? ($lead->source?->name ?? 'Manual'));
        }

        return $lead;
    }

    /**
     * Update.
     *
     * @param  int  $id
     * @param  array|Collection  $attributes
     * @return Lead
     */
    public function update(array $data, $id, $attributes = [])
    {
        $previousLead = $this->find($id);
        $previousUserId = $previousLead?->user_id;
        $previousStage = $previousLead?->stage;
        $previousPipelineId = $previousLead?->lead_pipeline_id;

        if (empty($previousLead?->original_pipeline_id) && ! empty($previousPipelineId)) {
            $data['original_pipeline_id'] = $previousPipelineId;
        } elseif (isset($data['original_pipeline_id'])) {
            unset($data['original_pipeline_id']);
        }

        /**
         * If a person is provided, create or update the person and set the `person_id`.
         * Be cautious, as a lead can be updated without providing person data.
         * For example, in the lead Kanban section, when switching stages, only the stage will be updated.
         */
        if (isset($data['person'])) {
            if (! empty($data['person']['id'])) {
                $person = $this->personRepository->findOrFail($data['person']['id']);

                $this->personRepository->update(array_merge(['entity_type' => 'persons'], $data['person']), $person->id);
            } else {
                $leadUserId = ! empty($data['user_id']) ? (int) $data['user_id'] : null;

                $person = $this->resolveOrCreatePerson($data['person'], $leadUserId);
            }

            $data['person_id'] = $person->id;
        }

        if ($previousStage && in_array($previousStage->code, ['won', 'lost'], true)) {
            unset($data['lead_pipeline_stage_id'], $data['lead_pipeline_id']);
        } elseif (isset($data['lead_pipeline_stage_id'])) {
            $stage = $this->stageRepository->find($data['lead_pipeline_stage_id']);

            if (in_array($stage->code, ['won', 'lost'])) {
                $data['closed_at'] = $data['closed_at'] ?? Carbon::now();
            } else {
                $data['closed_at'] = null;
            }
        }

        if (empty($data['expected_close_date'])) {
            $data['expected_close_date'] = null;
        }

        if (array_key_exists('user_id', $data)) {
            $newUserId = ! empty($data['user_id']) ? (int) $data['user_id'] : null;
            if ($newUserId && $newUserId !== (int) $previousUserId) {
                $data['assigned_at'] = now();
            } elseif (! $newUserId) {
                $data['assigned_at'] = null;
            }
        }

        $lead = parent::update($data, $id);

        if ($lead->person_id && array_key_exists('user_id', $data)) {
            $newUserId = ! empty($data['user_id']) ? (int) $data['user_id'] : null;

            if ($newUserId) {
                $this->personRepository->update([
                    'entity_type' => 'persons',
                    'user_id' => $newUserId,
                    'assigned_at' => $data['assigned_at'] ?? now(),
                ], $lead->person_id);
            } else {
                $hasOtherAssignedLead = $lead->person?->leads()
                    ->where('id', '!=', $lead->id)
                    ->whereNotNull('user_id')
                    ->whereNotIn('lead_pipeline_stage_id', function ($query) {
                        $query->select('id')->from('lead_pipeline_stages')->whereIn('code', ['won', 'lost']);
                    })
                    ->exists();

                if (! $hasOtherAssignedLead) {
                    $this->personRepository->update([
                        'entity_type' => 'persons',
                        'user_id' => null,
                        'assigned_at' => null,
                    ], $lead->person_id);
                }
            }
        }

        $this->syncPartnerAgencyAndOrganization($lead, $data);

        /**
         * If attributes are provided, only save the provided attributes and return.
         * A collection of attributes may also be provided, which will be treated as valid,
         * regardless of whether it is empty or not.
         */
        if (! empty($attributes)) {
            /**
             * If attributes are provided as an array, then fetch the attributes from the database;
             * otherwise, use the provided collection of attributes.
             */
            if (is_array($attributes)) {
                $conditions = ['entity_type' => $data['entity_type']];

                if (isset($data['quick_add'])) {
                    $conditions['quick_add'] = 1;
                }

                $attributes = $this->attributeRepository->where($conditions)
                    ->whereIn('code', $attributes)
                    ->get();
            }

            $this->attributeValueRepository->save(array_merge($data, [
                'entity_id' => $lead->id,
            ]), $attributes);

            $this->syncPersonContactCodeFromLeadType($lead, $data);

            if (isset($data['user_id']) && $data['user_id'] && (int) $data['user_id'] !== (int) $previousUserId) {
                if (! ($data['suppress_individual_notifications'] ?? false)) {
                    $this->notifyAgentOnLeadAssigned($lead, $previousUserId);
                    CrmNotificationService::notifyLeadAssigned($lead, auth()->guard('user')->user());
                }
                $this->autoAdvanceStageOnFirstAssignment($lead, $previousUserId);
            }

            if (isset($data['lead_pipeline_stage_id']) && $previousStage && (int) $data['lead_pipeline_stage_id'] !== (int) $previousStage->id) {
                $newStage = $this->stageRepository->find($data['lead_pipeline_stage_id']);
                if ($newStage) {
                    if (! ($data['suppress_individual_notifications'] ?? false)) {
                        CrmNotificationService::notifyLeadStageUpdated($lead, $previousStage->name, $newStage->name, auth()->guard('user')->user());
                    }
                    $this->recordStageLedgerEntry($lead, $previousStage, $newStage);
                }
            }

            return $lead;
        }

        $this->attributeValueRepository->save(array_merge($data, [
            'entity_id' => $lead->id,
            'entity_type' => 'leads',
        ]));

        $previousProductIds = $lead->products()->pluck('id');

        if (isset($data['products'])) {
            foreach ($data['products'] as $productId => $productInputs) {
                if (Str::contains($productId, 'product_')) {
                    $this->productRepository->create(array_merge([
                        'lead_id' => $lead->id,
                    ], $productInputs));
                } else {
                    if (is_numeric($index = $previousProductIds->search($productId))) {
                        $previousProductIds->forget($index);
                    }

                    $this->productRepository->update($productInputs, $productId);
                }
            }
        }

        $this->syncPersonContactCodeFromLeadType($lead, $data);

        if (isset($data['user_id']) && $data['user_id'] && (int) $data['user_id'] !== (int) $previousUserId) {
            if (! ($data['suppress_individual_notifications'] ?? false)) {
                $this->notifyAgentOnLeadAssigned($lead, $previousUserId);
                CrmNotificationService::notifyLeadAssigned($lead, auth()->guard('user')->user());
            }
            $this->autoAdvanceStageOnFirstAssignment($lead, $previousUserId);
        }

        if (isset($data['lead_pipeline_stage_id']) && $previousStage && (int) $data['lead_pipeline_stage_id'] !== (int) $previousStage->id) {
            $newStage = $this->stageRepository->find($data['lead_pipeline_stage_id']);
            if ($newStage) {
                if (! ($data['suppress_individual_notifications'] ?? false)) {
                    CrmNotificationService::notifyLeadStageUpdated($lead, $previousStage->name, $newStage->name, auth()->guard('user')->user());
                }
                $this->recordStageLedgerEntry($lead, $previousStage, $newStage);
            }
        }

        return $lead;
    }

    /**
     * Automatically advance a lead from Stage 1 to Stage 2 when first assigned to a sales owner or routed to a branch.
     * Completely dynamic with zero hardcoded stage IDs or names.
     */
    protected function autoAdvanceStageOnFirstAssignment(Lead $lead, $previousUserId = null): void
    {
        if (! empty($previousUserId)) {
            return;
        }

        $pipeline = $lead->pipeline;

        if (! $pipeline && $lead->lead_pipeline_id) {
            $pipeline = app(PipelineRepository::class)->find($lead->lead_pipeline_id);
        }

        if (! $pipeline) {
            $pipeline = app(PipelineRepository::class)->getDefaultPipeline();
        }

        if (! $pipeline) {
            return;
        }

        $stages = $pipeline->stages()->orderBy('sort_order', 'asc')->get();

        $stage1 = $stages->first();
        $stage2 = $stages->skip(1)->first();

        if ($stage1 && $stage2 && (empty($lead->lead_pipeline_stage_id) || (int) $lead->lead_pipeline_stage_id === (int) $stage1->id)) {
            DB::table('leads')->where('id', $lead->id)->update(['lead_pipeline_stage_id' => $stage2->id]);
            $lead->lead_pipeline_stage_id = $stage2->id;
            $this->recordStageLedgerEntry($lead, $stage1, $stage2);
        }
    }

    /**
     * Record a stage movement in the cumulative daily ledger.
     */
    protected function recordStageLedgerEntry(Lead $lead, $previousStage, $newStage, $user = null): void
    {
        try {
            $actor = $user ?: auth()->guard('user')->user();
            LeadStageLedger::create([
                'lead_id' => $lead->id,
                'lead_title' => $lead->title ?: ($lead->person?->name ?: 'Lead #'.$lead->id),
                'lead_pipeline_id' => $lead->lead_pipeline_id ?: ($newStage?->lead_pipeline_id ?? 1),
                'user_id' => $actor?->id ?: $lead->user_id,
                'agent_name' => $actor?->name ?: ($lead->user?->name ?: 'System'),
                'previous_stage_id' => $previousStage?->id,
                'previous_stage_name' => $previousStage?->name ?: 'Initial',
                'current_stage_id' => $newStage->id,
                'current_stage_name' => $newStage->name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('recordStageLedgerEntry error: '.$e->getMessage());
        }
    }

    /**
     * Sync or auto-generate Person Contact Code when Lead Type is set.
     */
    protected function syncPersonContactCodeFromLeadType(Lead $lead, array $data): void
    {
        $personId = $data['person_id'] ?? $lead->person_id;
        $typeId = $data['lead_type_id'] ?? $lead->lead_type_id;

        if (! $personId || ! $typeId) {
            return;
        }

        $typeName = strtolower(Type::find($typeId)?->name ?? '');
        $person = $this->personRepository->find($personId);

        if ($person) {
            $isPartnerLead = str_contains($typeName, 'partner');
            $isCustomerLead = ! $isPartnerLead;

            $code = $person->contact_code;

            $hasPartnerCode = ! empty($code) && (str_starts_with($code, 'P_') || str_contains($code, 'PARTNER') || str_starts_with($code, 'PTR-'));
            $hasCustomerCode = ! empty($code) && (str_starts_with($code, 'C_') || str_contains($code, 'CUSTOMER'));

            if ($isPartnerLead) {
                if (! $hasPartnerCode) {
                    $code = $this->personRepository->generateContactCode('Business Partner', $person->id);
                    $person->contact_code = $code;
                    $person->save();
                }

                $this->attributeValueRepository->save([
                    'entity_id' => $person->id,
                    'entity_type' => 'persons',
                    'contact_role' => 58,
                ]);
            } elseif ($isCustomerLead) {
                if (! $hasCustomerCode) {
                    $code = $this->personRepository->generateContactCode('Customer', $person->id);
                    $person->contact_code = $code;
                    $person->save();
                }

                $this->attributeValueRepository->save([
                    'entity_id' => $person->id,
                    'entity_type' => 'persons',
                    'contact_role' => 57,
                ]);
            }

            if (! empty($code)) {
                $isPartnerCode = str_starts_with($code, 'P_') || str_contains($code, 'PARTNER') || str_starts_with($code, 'PTR-');
                $isCustomerCode = str_starts_with($code, 'C_') || str_contains($code, 'CUSTOMER');

                $leadAttributeData = [
                    'entity_id' => $lead->id,
                    'entity_type' => 'leads',
                ];

                if ($isPartnerCode) {
                    $leadAttributeData['existing_partner_id'] = $code;
                    $leadAttributeData['existing_customer_id'] = null;
                } elseif ($isCustomerCode) {
                    $leadAttributeData['existing_customer_id'] = $code;
                    $leadAttributeData['existing_partner_id'] = null;
                }

                $this->attributeValueRepository->save($leadAttributeData);
            }
        }
    }

    /**
     * Notify admin email when a new lead is created.
     */
    protected function notifyAdminOnLeadCreated(Lead $lead): void
    {
        if (! config('mail.notify_admin_on_lead_create', false)) {
            return;
        }

        try {
            $adminEmails = User::whereHas('role', function ($q) {
                $q->where('permission_type', 'all');
            })->pluck('email')->filter()->unique()->toArray();

            if (empty($adminEmails)) {
                $firstUser = User::first();
                if ($firstUser?->email) {
                    $adminEmails = [$firstUser->email];
                }
            }

            foreach ($adminEmails as $email) {
                Mail::to($email)->queue(new NewLeadCreated($lead));
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to send admin lead creation notification: '.$e->getMessage());
        }
    }

    /**
     * Notify agent when a lead is assigned.
     */
    protected function notifyAgentOnLeadAssigned(Lead $lead, ?int $previousUserId = null): void
    {
        try {
            if (! $lead->user || ! $lead->user->email) {
                return;
            }

            $currentAuthUser = auth()->guard('user')->user();

            Mail::to($lead->user->email)->queue(
                new LeadAssigned($lead, $currentAuthUser)
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to send agent lead assigned notification: '.$e->getMessage());
        }
    }

    /**
     * Resolve an existing Person by normalized 10-digit phone or email, or create a new one.
     */
    protected function resolveOrCreatePerson(array $personData, $leadUserId = null)
    {
        $leadUserId = ! empty($leadUserId) ? (int) $leadUserId : null;

        if (! empty($personData['id'])) {
            return $this->personRepository->findOrFail($personData['id']);
        }

        $existingPerson = null;

        $rawEmail = $personData['emails'][0]['value'] ?? ($personData['emails']['value'] ?? null);
        if (! empty($rawEmail) && is_string($rawEmail)) {
            $existingPerson = $this->personRepository->getModel()->where('emails', 'like', '%'.$rawEmail.'%')->first();
        }

        if (! $existingPerson) {
            $rawPhone = $personData['contact_numbers'][0]['value'] ?? ($personData['contact_numbers']['value'] ?? null);
            if (! empty($rawPhone) && is_string($rawPhone)) {
                $cleanPhone = preg_replace('/\D/', '', $rawPhone);
                $phone10 = strlen($cleanPhone) >= 10 ? substr($cleanPhone, -10) : $cleanPhone;
                if (! empty($phone10)) {
                    $existingPerson = $this->personRepository->getModel()->where('contact_numbers', 'like', '%'.$phone10.'%')->first();
                }
            }
        }

        if ($existingPerson) {
            return $existingPerson;
        }

        return $this->personRepository->create(array_merge($personData, [
            'entity_type' => 'persons',
            'user_id' => $leadUserId ?? auth()->guard('user')->id(),
        ]));
    }

    /**
     * Find active lead for a person in a pipeline (not won and not lost).
     */
    public function getActiveLeadInPipeline(int $personId, int $pipelineId, ?int $excludeLeadId = null): ?Lead
    {
        return $this->model
            ->where('person_id', $personId)
            ->where('lead_pipeline_id', $pipelineId)
            ->when($excludeLeadId, fn ($q) => $q->where('id', '!=', $excludeLeadId))
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', 1);
            })
            ->whereNull('closed_at')
            ->whereDoesntHave('stage', function ($q) {
                $q->whereIn('code', ['won', 'lost']);
            })
            ->with(['stage', 'pipeline'])
            ->latest('id')
            ->first();
    }

    /**
     * Find an existing person ID from payload data (by id, email, or normalized phone).
     */
    public function findExistingPersonId(array $data): ?int
    {
        if (! empty($data['person_id'])) {
            return (int) $data['person_id'];
        }

        if (! empty($data['person']['id'])) {
            return (int) $data['person']['id'];
        }

        if (! empty($data['person']) && is_array($data['person'])) {
            $rawEmail = $data['person']['emails'][0]['value'] ?? ($data['person']['emails']['value'] ?? null);
            if (! empty($rawEmail) && is_string($rawEmail)) {
                $person = $this->personRepository->getModel()->where('emails', 'like', '%'.$rawEmail.'%')->first();
                if ($person) {
                    return $person->id;
                }
            }

            $rawPhone = $data['person']['contact_numbers'][0]['value'] ?? ($data['person']['contact_numbers']['value'] ?? null);
            if (! empty($rawPhone) && is_string($rawPhone)) {
                $cleanPhone = preg_replace('/\D/', '', $rawPhone);
                $phone10 = strlen($cleanPhone) >= 10 ? substr($cleanPhone, -10) : $cleanPhone;
                if (! empty($phone10)) {
                    $person = $this->personRepository->getModel()->where('contact_numbers', 'like', '%'.$phone10.'%')->first();
                    if ($person) {
                        return $person->id;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Map and synchronize Lead Partner/Agency Name with Person Organization Name.
     */
    protected function syncPartnerAgencyAndOrganization(Lead $lead, array &$data = []): void
    {
        $person = $lead->person;
        if (! $person && ! empty($data['person_id'])) {
            $person = $this->personRepository->find($data['person_id']);
        }

        if (! $person) {
            return;
        }

        $partnerAgencyName = trim((string) ($data['partner_agency_name'] ?? ''));

        $isEmailSource = strtolower($lead->source?->name ?? '') === 'email'
            || preg_match('/^(re|fwd):\s*/i', (string) ($data['title'] ?? $lead->title ?? ''));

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

        // Case 1: Partner / Agency Name is provided on the lead and is not subject or body
        if (! empty($partnerAgencyName) && ! $isSubjectOrBody($partnerAgencyName)) {
            if (empty($person->organization_id) || $person->organization?->name !== $partnerAgencyName) {
                $organization = $this->personRepository->fetchOrCreateOrganizationByName($partnerAgencyName);
                $person->update(['organization_id' => $organization->id]);
            }
        } elseif ($person->organization_id && ! $isSubjectOrBody($person->organization?->name)) {
            // Case 2: Person has an organization, and it is not subject or body
            $orgName = $person->organization->name;
            $data['partner_agency_name'] = $orgName;
        } else {
            // Case 3: Both partner_agency_name and organization are blank or came from subject/body, but lead is in Partner pipeline
            $pipeline = $lead->pipeline ?? (! empty($data['lead_pipeline_id']) ? app(PipelineRepository::class)->find($data['lead_pipeline_id']) : null);
            $isPartnerLead = ($pipeline && (str_contains(strtolower($pipeline->name), 'partner') || in_array((int) $pipeline->id, [7, 26, 161], true)))
                || ($lead->lead_type_id == 1 || ($data['lead_type_id'] ?? null) == 1)
                || str_contains(strtolower($lead->type?->name ?? ''), 'partner');

            if ($isPartnerLead) {
                $candidateTitle = trim((string) ($data['title'] ?? $lead->title ?? ''));
                $personName = trim((string) ($person->name ?? ''));
                $firstEmail = null;
                if (is_array($person->emails) && ! empty($person->emails)) {
                    $firstEmail = is_array($person->emails[0]) ? ($person->emails[0]['value'] ?? '') : (string) $person->emails[0];
                }

                $isWhatsApp = ($lead->source?->name === 'WhatsApp' || $lead->source?->name === 'WhatsApp Inbound')
                    || str_starts_with($candidateTitle, 'WhatsApp Lead - ');

                if ($isWhatsApp) {
                    $partnerAgencyName = ! empty($personName)
                        ? $personName
                        : trim(preg_replace('/^WhatsApp Lead\s*-\s*/i', '', $candidateTitle));
                } elseif ($isEmailSource) {
                    if (! empty($personName) && ! $isSubjectOrBody($personName)) {
                        $partnerAgencyName = $personName;
                    } elseif (! empty($firstEmail)) {
                        $emailUser = ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $firstEmail)[0]));
                        $partnerAgencyName = $emailUser;
                    } else {
                        $partnerAgencyName = 'Partner';
                    }
                } elseif (! empty($candidateTitle) && ! in_array(strtolower($candidateTitle), ['new lead', 'prospect', 'customer enquiry', 'partner enquiry', 'partners onboarding enquiry'], true)) {
                    $partnerAgencyName = $candidateTitle;
                } elseif (! empty($personName)) {
                    $partnerAgencyName = $personName;
                } elseif (! empty($firstEmail)) {
                    $emailUser = ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $firstEmail)[0]));
                    $partnerAgencyName = $emailUser;
                } else {
                    $partnerAgencyName = 'Partner';
                }

                if (! empty($partnerAgencyName)) {
                    $data['partner_agency_name'] = $partnerAgencyName;
                    $organization = $this->personRepository->fetchOrCreateOrganizationByName($partnerAgencyName);
                    $person->update(['organization_id' => $organization->id]);
                }
            }
        }
    }
}
