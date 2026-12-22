<?php

namespace Webkul\Admin\DataGrids\Lead;

use Carbon\Carbon;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeValue;
use Webkul\Contract\Repositories\Pipeline;
use Webkul\DataGrid\DataGrid;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\SourceRepository;
use Webkul\Lead\Repositories\StageRepository;
use Webkul\Lead\Repositories\TypeRepository;
use Webkul\Tag\Repositories\TagRepository;
use Webkul\User\Repositories\UserRepository;

class LeadDataGrid extends DataGrid
{
    /**
     * Pipeline instance.
     *
     * @var Pipeline
     */
    protected $pipeline;

    /**
     * Create data grid instance.
     *
     * @return void
     */
    public function __construct(
        protected PipelineRepository $pipelineRepository,
        protected StageRepository $stageRepository,
        protected SourceRepository $sourceRepository,
        protected TypeRepository $typeRepository,
        protected UserRepository $userRepository,
        protected TagRepository $tagRepository,
    ) {
        $pipelineId = request('pipeline_id');
        if ($pipelineId === null) {
            $pipelineId = session('active_lead_pipeline_id');
        }

        if ($pipelineId === 'all') {
            $this->pipeline = null;
        } elseif ($pipelineId) {
            $this->pipeline = $this->pipelineRepository->find($pipelineId) ?: $this->pipelineRepository->getDefaultPipeline();
        } else {
            $this->pipeline = $this->pipelineRepository->getDefaultPipeline();
        }
    }

    /**
     * Prepare query builder.
     */
    public function prepareQueryBuilder(): Builder
    {
        $tablePrefix = DB::getTablePrefix();

        $queryBuilder = DB::table('leads')
            ->addSelect(
                'leads.id',
                'leads.title',
                'leads.status',
                'leads.lead_value',
                'leads.expected_close_date',
                'lead_sources.name as lead_source_name',
                'lead_types.name as lead_type_name',
                'lead_pipelines.name as pipeline_name',
                'leads.created_at',
                'leads.assigned_at',
                'lead_pipeline_stages.name as stage',
                'lead_tags.tag_id as tag_id',
                'users.id as user_id',
                'users.name as sales_person',
                'persons.id as person_id',
                'persons.name as person_name',
                'persons.contact_numbers',
                'persons.emails',
                DB::raw('COALESCE(
                    (
                        SELECT GROUP_CONCAT('.$tablePrefix.'tags.name ORDER BY '.$tablePrefix.'tags.id ASC SEPARATOR ", ")
                        FROM '.$tablePrefix.'lead_tags
                        JOIN '.$tablePrefix.'tags ON '.$tablePrefix.'tags.id = '.$tablePrefix.'lead_tags.tag_id
                        WHERE '.$tablePrefix.'lead_tags.lead_id = '.$tablePrefix.'leads.id
                    ),
                    (
                        SELECT GROUP_CONCAT('.$tablePrefix.'pt.name ORDER BY '.$tablePrefix.'pt.id ASC SEPARATOR ", ")
                        FROM '.$tablePrefix.'person_tags prt
                        JOIN '.$tablePrefix.'tags pt ON pt.id = prt.tag_id
                        WHERE prt.person_id = '.$tablePrefix.'leads.person_id
                    )
                ) as tag_name'),
                'lead_pipelines.rotten_days as pipeline_rotten_days',
                'lead_pipeline_stages.code as stage_code',
                DB::raw('CASE WHEN DATEDIFF(NOW(),'.$tablePrefix.'leads.created_at) >='.$tablePrefix.'lead_pipelines.rotten_days THEN 1 ELSE 0 END as rotten_lead'),
                DB::raw('COALESCE(
                    (
                        SELECT GROUP_CONCAT(
                            CONCAT(DATE_FORMAT('.$tablePrefix.'act.created_at, "%d-%m-%Y %H:%i"), ": ", REPLACE(REPLACE('.$tablePrefix.'act.comment, "\r", " "), "\n", " "))
                            ORDER BY '.$tablePrefix.'act.created_at DESC
                            SEPARATOR " | "
                        )
                        FROM '.$tablePrefix.'activities act
                        JOIN '.$tablePrefix.'lead_activities la ON la.activity_id = act.id
                        WHERE la.lead_id = '.$tablePrefix.'leads.id
                          AND act.type = "note"
                    ),
                    '.$tablePrefix.'leads.description
                ) as notes'),
            )
            ->leftJoin('users', 'leads.user_id', '=', 'users.id')
            ->leftJoin('persons', 'leads.person_id', '=', 'persons.id')
            ->leftJoin('lead_types', 'leads.lead_type_id', '=', 'lead_types.id')
            ->leftJoin('lead_pipeline_stages', 'leads.lead_pipeline_stage_id', '=', 'lead_pipeline_stages.id')
            ->leftJoin('lead_sources', 'leads.lead_source_id', '=', 'lead_sources.id')
            ->leftJoin('lead_pipelines', 'leads.lead_pipeline_id', '=', 'lead_pipelines.id')
            ->leftJoin('lead_tags', 'leads.id', '=', 'lead_tags.lead_id')
            ->leftJoin('tags', 'tags.id', '=', 'lead_tags.tag_id')
            ->groupBy('leads.id')
            ->when($this->pipeline, fn ($q) => $q->where('leads.lead_pipeline_id', $this->pipeline->id));

        /**
         * Custom (user defined) attribute values live in the EAV `attribute_values` table.
         * Pulled in for both web table view and export.
         */
        foreach ($this->getCustomAttributes() as $attribute) {
            if (in_array($attribute->code, ['branch', 'branches', 'lead_branch'])) {
                $queryBuilder->addSelect(DB::raw(
                    $this->getBranchSelectExpression((int) $attribute->id).' as '.$attribute->code
                ));
            } elseif (in_array($attribute->type, ['select', 'multiselect', 'checkbox', 'radio'])) {
                $queryBuilder->addSelect(DB::raw(
                    '(SELECT COALESCE('.$tablePrefix.'attribute_options.name, '.$tablePrefix.'attribute_values.text_value)'.
                    ' FROM '.$tablePrefix.'attribute_values'.
                    ' LEFT JOIN '.$tablePrefix.'attribute_options ON ('.$tablePrefix.'attribute_values.integer_value = '.$tablePrefix.'attribute_options.id OR '.$tablePrefix.'attribute_values.text_value = CAST('.$tablePrefix.'attribute_options.id AS CHAR)) AND '.$tablePrefix.'attribute_options.attribute_id = '.(int) $attribute->id.
                    ' WHERE '.$tablePrefix.'attribute_values.entity_id = '.$tablePrefix.'leads.id'.
                    ' AND '.$tablePrefix.'attribute_values.attribute_id = '.(int) $attribute->id.
                    ' AND '.$tablePrefix."attribute_values.entity_type = 'leads'".
                    ' LIMIT 1) as '.$attribute->code
                ));
            } else {
                $valueColumn = AttributeValue::$attributeTypeFields[$attribute->type] ?? 'text_value';

                if ($attribute->code === 'city_pincode') {
                    $personAttrId = Attribute::where('code', 'city_pincode')->where('entity_type', 'persons')->value('id') ?? 109;

                    $queryBuilder->addSelect(DB::raw(
                        'COALESCE(
                            (SELECT '.$tablePrefix.'attribute_values.'.$valueColumn.
                            ' FROM '.$tablePrefix.'attribute_values'.
                            ' WHERE '.$tablePrefix.'attribute_values.entity_id = '.$tablePrefix.'leads.id'.
                            ' AND '.$tablePrefix.'attribute_values.attribute_id = '.(int) $attribute->id.
                            ' AND '.$tablePrefix."attribute_values.entity_type = 'leads'".
                            ' LIMIT 1),
                            (SELECT '.$tablePrefix.'attribute_values.'.$valueColumn.
                            ' FROM '.$tablePrefix.'attribute_values'.
                            ' WHERE '.$tablePrefix.'attribute_values.entity_id = '.$tablePrefix.'leads.person_id'.
                            ' AND '.$tablePrefix.'attribute_values.attribute_id = '.(int) $personAttrId.
                            ' AND '.$tablePrefix."attribute_values.entity_type = 'persons'".
                            ' LIMIT 1)
                        ) as '.$attribute->code
                    ));
                } else {
                    $queryBuilder->addSelect(DB::raw(
                        '(SELECT '.$tablePrefix.'attribute_values.'.$valueColumn.
                        ' FROM '.$tablePrefix.'attribute_values'.
                        ' WHERE '.$tablePrefix.'attribute_values.entity_id = '.$tablePrefix.'leads.id'.
                        ' AND '.$tablePrefix.'attribute_values.attribute_id = '.(int) $attribute->id.
                        ' AND '.$tablePrefix."attribute_values.entity_type = 'leads'".
                        ' LIMIT 1) as '.$attribute->code
                    ));
                }
            }
        }

        $currentUser = auth()->guard('user')->user();
        $isGlobalAdmin = (! $currentUser || $currentUser->view_permission === 'global' || $currentUser->role?->permission_type === 'all');
        $leadScope = request('lead_scope') ?? session('active_lead_scope', $isGlobalAdmin ? 'all' : 'mine');

        if ($userIds = bouncer()->getAuthorizedUserIds()) {
            $otherBranchIds = bouncer()->getOtherBranchIdentifiers();

            $targetUserIds = ($leadScope === 'mine')
                ? [$currentUser->id]
                : $userIds;

            $queryBuilder->where(function ($q) use ($targetUserIds, $otherBranchIds) {
                $q->whereIn('leads.user_id', $targetUserIds)
                    ->orWhere(function ($subQ) use ($otherBranchIds) {
                        $subQ->whereNull('leads.user_id');

                        if (! empty($otherBranchIds)) {
                            $subQ->whereNotExists(function ($notExistsQ) use ($otherBranchIds) {
                                $notExistsQ->select(DB::raw(1))
                                    ->from('attribute_values')
                                    ->join('attributes', 'attribute_values.attribute_id', '=', 'attributes.id')
                                    ->whereColumn('attribute_values.entity_id', 'leads.id')
                                    ->where('attribute_values.entity_type', 'leads')
                                    ->whereIn('attributes.code', ['branch', 'branches', 'lead_branch'])
                                    ->where(function ($valQ) use ($otherBranchIds) {
                                        $valQ->whereIn('attribute_values.integer_value', $otherBranchIds)
                                            ->orWhereIn('attribute_values.text_value', $otherBranchIds);
                                    });
                            });
                        }
                    });
            });
        } elseif ($isGlobalAdmin && $leadScope === 'mine') {
            $queryBuilder->where(function ($q) use ($currentUser) {
                $q->where('leads.user_id', $currentUser->id)
                    ->orWhereNull('leads.user_id');
            });
        }

        if (! is_null(request()->input('rotten_lead.in'))) {
            $queryBuilder->havingRaw($tablePrefix.'rotten_lead = ?', [
                (int) request()->input('rotten_lead.in'),
            ]);
        }

        $this->addFilter('id', 'leads.id');
        $this->addFilter('user', 'leads.user_id');
        $this->addFilter('sales_person', 'users.name');
        $this->addFilter('lead_source_name', 'lead_sources.id');
        $this->addFilter('lead_type_name', 'lead_types.id');
        $this->addFilter('person_name', 'persons.name');
        $this->addFilter('contact_numbers', 'persons.contact_numbers');
        $this->addFilter('emails', 'persons.emails');
        $this->addFilter('type', 'lead_pipeline_stages.code');
        $this->addFilter('stage', 'lead_pipeline_stages.id');
        $this->addFilter('tag_name', 'tags.name');
        $this->addFilter('tag_id', 'lead_tags.tag_id');
        $this->addFilter('lead_value', 'leads.lead_value');
        $this->addFilter('expected_close_date', 'leads.expected_close_date');
        $this->addFilter('created_at', 'leads.created_at');
        $this->addFilter('assigned_date', 'leads.assigned_at');
        $this->addFilter('pipeline_name', 'lead_pipelines.id');
        $this->addFilter('rotten_lead', DB::raw('DATEDIFF(NOW(), '.$tablePrefix.'leads.created_at) >= '.$tablePrefix.'lead_pipelines.rotten_days'));

        /**
         * Register filter expressions for all custom EAV attributes so WHERE filtering
         * works smoothly without "unknown column in where clause" errors.
         */
        foreach ($this->getCustomAttributes() as $attribute) {
            if (in_array($attribute->code, ['branch', 'branches', 'lead_branch'])) {
                $this->addFilter($attribute->code, DB::raw(
                    $this->getBranchSelectExpression((int) $attribute->id)
                ));
            } elseif (in_array($attribute->type, ['select', 'multiselect', 'checkbox', 'radio'])) {
                $this->addFilter($attribute->code, DB::raw(
                    '(SELECT COALESCE('.$tablePrefix.'attribute_options.name, '.$tablePrefix.'attribute_values.text_value)'.
                    ' FROM '.$tablePrefix.'attribute_values'.
                    ' LEFT JOIN '.$tablePrefix.'attribute_options ON ('.$tablePrefix.'attribute_values.integer_value = '.$tablePrefix.'attribute_options.id OR '.$tablePrefix.'attribute_values.text_value = CAST('.$tablePrefix.'attribute_options.id AS CHAR)) AND '.$tablePrefix.'attribute_options.attribute_id = '.(int) $attribute->id.
                    ' WHERE '.$tablePrefix.'attribute_values.entity_id = '.$tablePrefix.'leads.id'.
                    ' AND '.$tablePrefix.'attribute_values.attribute_id = '.(int) $attribute->id.
                    ' AND '.$tablePrefix."attribute_values.entity_type = 'leads'".
                    ' LIMIT 1)'
                ));
            } else {
                $valueColumn = AttributeValue::$attributeTypeFields[$attribute->type] ?? 'text_value';

                $this->addFilter($attribute->code, DB::raw(
                    '(SELECT '.$tablePrefix.'attribute_values.'.$valueColumn.
                    ' FROM '.$tablePrefix.'attribute_values'.
                    ' WHERE '.$tablePrefix.'attribute_values.entity_id = '.$tablePrefix.'leads.id'.
                    ' AND '.$tablePrefix.'attribute_values.attribute_id = '.(int) $attribute->id.
                    ' AND '.$tablePrefix."attribute_values.entity_type = 'leads'".
                    ' LIMIT 1)'
                ));
            }
        }

        return $queryBuilder;
    }

    /**
     * Process requested sorting.
     *
     * @param  array  $requestedSort
     * @return Builder
     */
    protected function processRequestedSorting($requestedSort)
    {
        if (empty($requestedSort['column']) || empty($requestedSort['order'])) {
            return $this->queryBuilder
                ->orderByRaw('CASE WHEN leads.user_id IS NULL THEN 0 ELSE 1 END ASC')
                ->orderBy('leads.id', 'desc');
        }

        $sortColumn = $requestedSort['column'];
        $sortOrder = strtolower($requestedSort['order']) === 'asc' ? 'asc' : 'desc';

        // Check if there is a matching column mapping in defined columns
        $column = collect($this->columns)->first(fn ($col) => $col->getIndex() === $sortColumn);

        if ($column && $column->getColumnName()) {
            $columnName = $column->getColumnName();
            if ($columnName instanceof Expression) {
                return $this->queryBuilder->orderBy($columnName, $sortOrder);
            }

            return $this->queryBuilder->orderBy($columnName, $sortOrder);
        }

        return $this->queryBuilder->orderBy($sortColumn, $sortOrder);
    }

    /**
     * Prepare columns.
     */
    public function prepareColumns(): void
    {
        $customAttributes = $this->getCustomAttributes()->reject(function ($attr) {
            return in_array($attr->code, [
                'lead_category',
                'existing_customer_id',
                'urgency_level',
                'preferred_language',
            ]);
        });

        $pipelineName = $this->pipeline ? strtolower($this->pipeline->name) : '';
        $isPartnerPipeline = str_contains($pipelineName, 'partner');

        if (! $isPartnerPipeline) {
            $customAttributes = $customAttributes->reject(function ($attr) {
                $code = $attr->code;

                return str_starts_with($code, 'partner_') || in_array($code, [
                    'licensing_registration',
                    'org_structure_type',
                    'operating_regions',
                    'services_distributed',
                    'expected_monthly_volume',
                    'existing_partner_id',
                ]);
            });
        }

        if ($this->pipeline) {
            $customAttributes = $customAttributes->filter(function ($attr) use ($pipelineName) {
                $code = $attr->code;

                if (str_contains($pipelineName, 'loan')) {
                    if (str_starts_with($code, 'chit_') || str_starts_with($code, 'insurance_') || in_array($code, ['scheme_intent'])) {
                        return false;
                    }
                } elseif (str_contains($pipelineName, 'chit')) {
                    if (str_starts_with($code, 'loan_') || str_starts_with($code, 'insurance_')) {
                        return false;
                    }
                } elseif (str_contains($pipelineName, 'insurance')) {
                    if (str_starts_with($code, 'loan_') || str_starts_with($code, 'chit_') || in_array($code, ['scheme_intent'])) {
                        return false;
                    }
                } elseif (str_contains($pipelineName, 'partner')) {
                    if (str_starts_with($code, 'loan_') || str_starts_with($code, 'chit_') || str_starts_with($code, 'insurance_') || in_array($code, ['scheme_intent'])) {
                        return false;
                    }
                }

                return true;
            });
        }

        $addedCustomCodes = [];

        // 1. Lead & Contact Information
        $this->addColumn([
            'index' => 'id',
            'label' => trans('admin::app.leads.index.datagrid.id'),
            'type' => 'integer',
            'searchable' => true,
            'sortable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'person_name',
            'label' => trans('admin::app.leads.index.datagrid.contact-person'),
            'type' => 'string',
            'searchable' => true,
            'sortable' => true,
            'filterable' => false,
            'closure' => function ($row) {
                if (! $row->person_id) {
                    return '--';
                }

                $route = route('admin.contacts.persons.view', $row->person_id);

                return "<a class=\"text-brandColor font-semibold transition-all hover:underline\" href='".$route."'>".e($row->person_name).'</a>';
            },
        ]);

        $this->addColumn([
            'index' => 'contact_numbers',
            'label' => 'Mobile Number',
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => false,
            'closure' => function ($row) {
                $numbers = collect(json_decode($row->contact_numbers, true) ?? [])
                    ->pluck('value')
                    ->filter()
                    ->map(function ($val) {
                        $clean = preg_replace('/\D/', '', (string) $val);
                        if (strlen($clean) === 10) {
                            return '+91 '.substr($clean, 0, 5).' '.substr($clean, 5);
                        }

                        return str_starts_with($val, '+') ? $val : '+91 '.$val;
                    });

                return $numbers->join(', ') ?: '--';
            },
        ]);

        $this->addColumn([
            'index' => 'emails',
            'label' => 'Email',
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => false,
            'closure' => fn ($row) => collect(json_decode($row->emails, true) ?? [])->pluck('value')->filter()->join(', ') ?: '--',
        ]);

        $locAttr = $customAttributes->firstWhere('code', 'city_pincode');
        if ($locAttr) {
            $this->addColumn([
                'index' => 'city_pincode',
                'label' => 'Location / City',
                'type' => 'string',
                'searchable' => true,
                'sortable' => true,
                'filterable' => true,
                'closure' => fn ($row) => $row->city_pincode ?: '--',
            ]);
            $addedCustomCodes[] = 'city_pincode';
        }

        $this->addColumn([
            'index' => 'title',
            'label' => trans('admin::app.leads.index.datagrid.subject'),
            'type' => 'string',
            'searchable' => true,
            'sortable' => true,
            'filterable' => false,
        ]);

        if (! $this->pipeline) {
            $this->addColumn([
                'index' => 'pipeline_name',
                'label' => trans('admin::app.leads.index.datagrid.pipeline') ?: 'Pipeline',
                'type' => 'string',
                'searchable' => false,
                'sortable' => true,
                'filterable' => true,
                'filterable_type' => 'dropdown',
                'closure' => fn ($row) => $row->pipeline_name ?: '--',
                'filterable_options' => $this->pipelineRepository->all(['name as label', 'id as value'])->toArray(),
            ]);
        }

        $this->addColumn([
            'index' => 'stage',
            'label' => trans('admin::app.leads.index.datagrid.stage'),
            'type' => 'string',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'dropdown',
            'filterable_options' => function () {
                $options = $this->pipeline ? $this->pipeline->stages->map(function ($stage) {
                    return [
                        'value' => $stage->id,
                        'label' => $stage->name,
                        'clean_name' => $stage->name,
                        'pipeline_id' => $stage->lead_pipeline_id,
                    ];
                })
                    ->values()
                    ->all()
                    : $this->stageRepository->with('pipeline')->all()
                        ->map(fn ($st) => [
                            'value' => $st->id,
                            'label' => $st->name.($st->pipeline ? ' ('.$st->pipeline->name.')' : ''),
                            'clean_name' => $st->name,
                            'pipeline_id' => $st->lead_pipeline_id,
                        ])
                        ->values()
                        ->toArray();

                array_unshift($options, [
                    'value' => 'null',
                    'label' => 'No Stage / Unassigned',
                    'clean_name' => 'No Stage / Unassigned',
                    'pipeline_id' => null,
                ]);

                return $options;
            },
        ]);

        $branchAttr = $customAttributes->firstWhere('code', 'branch');
        if ($branchAttr) {
            $branchOptions = $branchAttr->options->map(fn ($opt) => [
                'label' => $opt->name,
                'value' => $opt->name,
            ])->values()->toArray();

            $this->addColumn([
                'index' => 'branch',
                'label' => 'Branch',
                'type' => 'string',
                'searchable' => true,
                'sortable' => true,
                'filterable' => true,
                'filterable_type' => 'dropdown',
                'filterable_options' => $branchOptions,
                'closure' => function ($row) {
                    if (empty($row->branch)) {
                        return '--';
                    }

                    $branch = trim((string) $row->branch);
                    if (in_array(strtolower($branch), ['existing customer', 'new customer', 'existing partner', 'new partner'])) {
                        return '--';
                    }

                    return $branch;
                },
            ]);
            $addedCustomCodes[] = 'branch';
        }

        $this->addColumn([
            'index' => 'sales_person',
            'label' => 'Sales Agent',
            'type' => 'string',
            'searchable' => true,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'dropdown',
            'closure' => fn ($row) => $row->sales_person ?: '--',
            'filterable_options' => function () {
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
                        'value' => $currentUser->name,
                    ];
                }

                foreach ($users as $user) {
                    if ($currentUser && (int) $user->id === (int) $currentUser->id) {
                        continue;
                    }

                    $options[] = [
                        'label' => $user->name,
                        'value' => $user->name,
                    ];
                }

                return $options;
            },
        ]);

        $this->addColumn([
            'index' => 'lead_type_name',
            'label' => 'Type',
            'type' => 'string',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'dropdown',
            'closure' => fn ($row) => $row->lead_type_name ?: '--',
            'filterable_options' => $this->typeRepository->all(['name as label', 'id as value'])->toArray(),
        ]);

        $this->addColumn([
            'index' => 'lead_source_name',
            'label' => trans('admin::app.leads.index.datagrid.source'),
            'type' => 'string',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'dropdown',
            'closure' => fn ($row) => $row->lead_source_name ?: '--',
            'filterable_options' => $this->sourceRepository->all(['name as label', 'id as value'])->toArray(),
        ]);

        // 2. Customer Profile & Service Attributes (Structured in Lead Details Order)
        $orderedAttributeConfigs = [
            // Customer Profile
            'scheme_intent' => ['label' => 'Intent', 'type' => 'string', 'filterable' => false],
            'employment_type' => ['label' => 'Occupation', 'type' => 'string', 'filterable' => true],
            'monthly_income_range' => ['label' => 'Monthly Income', 'type' => 'string', 'filterable' => true],
            'first_call_date' => ['label' => 'First Call Date', 'type' => 'date', 'filterable' => true, 'filterable_type' => 'date_range'],
            'last_call_date' => ['label' => 'Last Call Date', 'type' => 'date', 'filterable' => true, 'filterable_type' => 'date_range'],
            'primary_service_interest' => ['label' => 'Service Interest', 'type' => 'string', 'filterable' => true],

            // Chit Details
            'chit_type' => ['label' => 'Chit Type', 'type' => 'string', 'filterable' => true],
            'chit_value' => ['label' => 'Chit Value (₹)', 'type' => 'string', 'filterable' => true],
            'chit_duration' => ['label' => 'Duration (Months)', 'type' => 'string', 'filterable' => false],
            'chit_monthly_payment' => ['label' => 'Monthly Payment (₹)', 'type' => 'string', 'filterable' => false],
            'chit_plan' => ['label' => 'Plan', 'type' => 'string', 'filterable' => false],

            // Loan Details
            'loan_type' => ['label' => 'Loan Type', 'type' => 'string', 'filterable' => true],
            'loan_required_value' => ['label' => 'Required Loan Value (₹)', 'type' => 'string', 'filterable' => true],
            'loan_duration' => ['label' => 'Duration / Tenure', 'type' => 'string', 'filterable' => false],
            'loan_cibil_score' => ['label' => 'CIBIL Score', 'type' => 'string', 'filterable' => false],
            'loan_rate_of_interest' => ['label' => 'Rate of Interest (%)', 'type' => 'string', 'filterable' => false],

            // Insurance Details
            'insurance_type' => ['label' => 'Insurance Type', 'type' => 'string', 'filterable' => true],
            'insurance_sum_assured' => ['label' => 'Sum Assured (₹)', 'type' => 'string', 'filterable' => true],
            'insurance_yearly_premium' => ['label' => 'Yearly Premium (₹)', 'type' => 'string', 'filterable' => false],
            'insurance_monthly_premium' => ['label' => 'Monthly Premium (₹)', 'type' => 'string', 'filterable' => false],
        ];

        foreach ($orderedAttributeConfigs as $code => $config) {
            $attribute = $customAttributes->firstWhere('code', $code);
            if ($attribute) {
                $columnDef = [
                    'index' => $attribute->code,
                    'label' => $config['label'] ?? $attribute->name,
                    'type' => $config['type'] ?? ($attribute->type === 'date' ? 'date' : 'string'),
                    'searchable' => true,
                    'sortable' => true,
                    'filterable' => $config['filterable'] ?? true,
                    'closure' => function ($row) use ($attribute) {
                        $val = $row->{$attribute->code};
                        if (empty($val) && $attribute->code === 'chit_value' && ! empty($row->lead_value) && (float) $row->lead_value > 0) {
                            $val = $row->lead_value;
                        }
                        if (empty($val)) {
                            return '--';
                        }
                        if ($attribute->code === 'chit_value' && is_numeric($val)) {
                            return '₹'.number_format((float) $val, 2);
                        }

                        return $val;
                    },
                ];

                if (! empty($config['filterable_type'])) {
                    $columnDef['filterable_type'] = $config['filterable_type'];
                } elseif ($columnDef['filterable'] && in_array($attribute->type, ['select', 'multiselect', 'radio', 'checkbox']) && $attribute->options && $attribute->options->isNotEmpty()) {
                    $columnDef['filterable_type'] = 'dropdown';
                    $columnDef['filterable_options'] = $attribute->options->map(fn ($opt) => [
                        'label' => $opt->name,
                        'value' => $opt->name,
                    ])->values()->toArray();
                }

                $this->addColumn($columnDef);
                $addedCustomCodes[] = $attribute->code;
            }
        }

        $this->addColumn([
            'index' => 'assigned_date',
            'label' => 'Assigned Date',
            'type' => 'date',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'date_range',
            'closure' => fn ($row) => ! empty($row->assigned_at) ? Carbon::parse($row->assigned_at)->format('d M Y') : '--',
        ]);

        $this->addColumn([
            'index' => 'tag_id',
            'label' => 'Tags',
            'type' => 'string',
            'searchable' => false,
            'sortable' => false,
            'filterable' => true,
            'filterable_type' => 'searchable_dropdown',
            'filterable_options' => [
                'repository' => TagRepository::class,
                'column' => [
                    'label' => 'name',
                    'value' => 'id',
                ],
            ],
            'closure' => fn ($row) => $row->tag_name ?: '--',
        ]);

        $this->addColumn([
            'index' => 'created_at',
            'label' => trans('admin::app.leads.index.datagrid.created-at'),
            'type' => 'date',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'date_range',
            'closure' => fn ($row) => ! empty($row->created_at) ? Carbon::parse($row->created_at)->format('d M Y') : '--',
        ]);

        // Add any remaining custom attributes if present
        foreach ($customAttributes as $attribute) {
            if (in_array($attribute->code, $addedCustomCodes)) {
                continue;
            }

            $this->addColumn([
                'index' => $attribute->code,
                'label' => $attribute->name,
                'type' => $attribute->type === 'date' ? 'date' : 'string',
                'searchable' => true,
                'sortable' => true,
                'filterable' => true,
                'closure' => fn ($row) => $row->{$attribute->code} ?: '--',
            ]);
        }

        $this->addColumn([
            'index' => 'notes',
            'label' => 'Notes',
            'type' => 'string',
            'searchable' => false,
            'sortable' => false,
            'filterable' => false,
            'visibility' => false,
            'exportable' => true,
            'closure' => fn ($row) => ! empty($row->notes) ? trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($row->notes)))) : '--',
        ]);
    }

    /**
     * Retrieve the user defined attributes for leads.
     */
    protected function getCustomAttributes(): Collection
    {
        static $attributes;

        return $attributes ??= Attribute::with('options')
            ->where('entity_type', 'leads')
            ->where('is_user_defined', 1)
            ->get();
    }

    /**
     * Build SQL expression to resolve assigned branch name accurately.
     */
    protected function getBranchSelectExpression(int $attributeId): string
    {
        $tablePrefix = DB::getTablePrefix();

        return 'COALESCE(
            (SELECT COALESCE(
                bo.name,
                CASE 
                    WHEN bg.name = "Madurai" THEN "Madurai Branch"
                    WHEN bg.name = "Coimbatore" THEN "Coimbatore Branch"
                    WHEN bg.name = "Salem" THEN "Salem Branch"
                    WHEN bg.name = "Chennai" THEN "Chennai - Main Branch"
                    ELSE bg.name
                END,
                CASE 
                    WHEN av.text_value NOT LIKE "%Customer%" AND av.text_value NOT LIKE "%Partner%" 
                    THEN av.text_value 
                    ELSE NULL 
                END
            )
            FROM '.$tablePrefix.'attribute_values av
            LEFT JOIN '.$tablePrefix.'attribute_options bo ON (av.integer_value = bo.id OR av.text_value = CAST(bo.id AS CHAR)) AND bo.attribute_id = '.$attributeId.'
            LEFT JOIN `'.$tablePrefix.'groups` bg ON (av.integer_value = bg.id OR av.text_value = CAST(bg.id AS CHAR))
            WHERE av.entity_id = '.$tablePrefix.'leads.id
              AND av.attribute_id = '.$attributeId.'
              AND av.entity_type = "leads"
            LIMIT 1),
            (SELECT CASE 
                WHEN ubg.name = "Madurai" THEN "Madurai Branch"
                WHEN ubg.name = "Coimbatore" THEN "Coimbatore Branch"
                WHEN ubg.name = "Salem" THEN "Salem Branch"
                WHEN ubg.name = "Chennai" THEN "Chennai - Main Branch"
                ELSE ubg.name
            END
            FROM '.$tablePrefix.'user_groups ug
            JOIN `'.$tablePrefix.'groups` ubg ON ubg.id = ug.group_id
            WHERE ug.user_id = '.$tablePrefix.'leads.user_id
            LIMIT 1)
        )';
    }

    /**
     * Prepare actions.
     */
    public function prepareActions(): void
    {
        if (bouncer()->hasPermission('leads.view')) {
            $this->addAction([
                'icon' => 'icon-eye',
                'title' => trans('admin::app.leads.index.datagrid.view'),
                'method' => 'GET',
                'url' => fn ($row) => route('admin.leads.view', $row->id),
            ]);
        }

        if (bouncer()->hasPermission('leads.delete')) {
            $this->addAction([
                'icon' => 'icon-delete',
                'title' => trans('admin::app.leads.index.datagrid.delete'),
                'method' => 'delete',
                'url' => fn ($row) => route('admin.leads.delete', $row->id),
            ]);
        }
    }

    /**
     * Prepare mass actions.
     */
    public function prepareMassActions(): void
    {
        $this->addMassAction([
            'icon' => 'icon-delete',
            'title' => trans('admin::app.leads.index.datagrid.mass-delete'),
            'method' => 'POST',
            'url' => route('admin.leads.mass_delete'),
        ]);

        $stageOptions = $this->pipeline
            ? $this->pipeline->stages->map(fn ($stage) => [
                'label' => $this->pipeline->name.' – '.$stage->name,
                'value' => $stage->id,
            ])->values()->toArray()
            : $this->stageRepository
                ->with('pipeline')
                ->all()
                ->sortBy([
                    fn ($a, $b) => strcmp($a->pipeline?->name ?? '', $b->pipeline?->name ?? ''),
                    fn ($a, $b) => $a->sort_order <=> $b->sort_order,
                ])
                ->map(fn ($stage) => [
                    'label' => ($stage->pipeline?->name ? $stage->pipeline->name.' – ' : '').$stage->name,
                    'value' => $stage->id,
                ])
                ->values()
                ->toArray();

        $this->addMassAction([
            'title' => trans('admin::app.leads.index.datagrid.mass-update'),
            'url' => route('admin.leads.mass_update'),
            'method' => 'POST',
            'options' => $stageOptions,
        ]);

        $currentUser = auth()->guard('user')->user();
        $userIds = bouncer()->getAuthorizedUserIds();

        $usersQuery = $this->userRepository->where('status', 1);
        if ($userIds) {
            $usersQuery = $usersQuery->whereIn('id', $userIds);
        }
        $users = $usersQuery->orderBy('name', 'asc')->get(['id', 'name']);

        $userOptions = [];
        if ($currentUser) {
            $userOptions[] = [
                'label' => '⭐️ '.trans('admin::app.leads.index.datagrid.assign-to-me').' ('.$currentUser->name.')',
                'value' => $currentUser->id,
            ];
        }

        foreach ($users as $user) {
            if ($currentUser && (int) $user->id === (int) $currentUser->id) {
                continue;
            }
            $userOptions[] = [
                'label' => $user->name,
                'value' => $user->id,
            ];
        }

        if (! empty($userOptions)) {
            $this->addMassAction([
                'title' => trans('admin::app.leads.index.datagrid.mass-assign'),
                'url' => route('admin.leads.mass_assign'),
                'method' => 'POST',
                'options' => $userOptions,
            ]);
        }
    }
}
