<?php

namespace Webkul\Admin\DataGrids\Contact;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeValue;
use Webkul\Contact\Repositories\OrganizationRepository;
use Webkul\DataGrid\DataGrid;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\User\Repositories\UserRepository;

class PersonDataGrid extends DataGrid
{
    /**
     * Create a new class instance.
     *
     * @return void
     */
    public function __construct(
        protected OrganizationRepository $organizationRepository,
        protected PipelineRepository $pipelineRepository,
        protected UserRepository $userRepository
    ) {}

    /**
     * Prepare query builder.
     */
    public function prepareQueryBuilder(): Builder
    {
        $tablePrefix = DB::getTablePrefix();

        $queryBuilder = DB::table('persons')
            ->addSelect(
                'persons.id',
                DB::raw("COALESCE(NULLIF(persons.contact_code, ''), CONCAT('C_', persons.id)) as contact_code"),
                'persons.name as person_name',
                'persons.emails',
                'persons.contact_numbers',
                'organizations.name as organization',
                'organizations.id as organization_id',
                DB::raw("GREATEST(
                    COALESCE({$tablePrefix}persons.updated_at, '1970-01-01 00:00:00'),
                    COALESCE((SELECT MAX(l.updated_at) FROM {$tablePrefix}leads l WHERE l.person_id = {$tablePrefix}persons.id), '1970-01-01 00:00:00'),
                    COALESCE((SELECT MAX(a.created_at) FROM {$tablePrefix}activities a JOIN {$tablePrefix}lead_activities la ON a.id = la.activity_id JOIN {$tablePrefix}leads l ON la.lead_id = l.id WHERE l.person_id = {$tablePrefix}persons.id), '1970-01-01 00:00:00'),
                    COALESCE((SELECT MAX(a.created_at) FROM {$tablePrefix}activities a JOIN {$tablePrefix}person_activities pa ON a.id = pa.activity_id WHERE pa.person_id = {$tablePrefix}persons.id), '1970-01-01 00:00:00')
                ) as updated_at"),
                'persons.assigned_at',
                'users.id as user_id',
                'users.name as assigned_partner',
                DB::raw("(SELECT GROUP_CONCAT(DISTINCT pipe.name SEPARATOR ', ')
                          FROM {$tablePrefix}leads l
                          JOIN {$tablePrefix}lead_pipelines pipe ON l.lead_pipeline_id = pipe.id
                          WHERE l.person_id = {$tablePrefix}persons.id) as active_pipelines"),
                DB::raw("(SELECT GROUP_CONCAT(DISTINCT l.lead_pipeline_id SEPARATOR ',')
                          FROM {$tablePrefix}leads l
                          WHERE l.person_id = {$tablePrefix}persons.id) as active_pipeline_ids")
            )
            ->leftJoin('organizations', 'persons.organization_id', '=', 'organizations.id')
            ->leftJoin('users', 'persons.user_id', '=', 'users.id')
            ->groupBy('persons.id');

        /**
         * Custom (user defined) attribute values live in the EAV `attribute_values` table, so they
         * are pulled in as correlated sub-selects only when exporting. They are hidden from the
         * grid display (see prepareColumns) but included in the exported file.
         */
        if (request()->boolean('export')) {
            foreach ($this->getCustomAttributes() as $attribute) {
                if ($attribute->code === 'contact_role') {
                    $queryBuilder->addSelect(DB::raw(
                        'COALESCE('.
                            '(SELECT '.$tablePrefix.'attribute_options.name'.
                            ' FROM '.$tablePrefix.'attribute_values'.
                            ' INNER JOIN '.$tablePrefix.'attribute_options ON '.$tablePrefix.'attribute_values.integer_value = '.$tablePrefix.'attribute_options.id AND '.$tablePrefix.'attribute_options.attribute_id = '.$tablePrefix.'attribute_values.attribute_id'.
                            ' WHERE '.$tablePrefix.'attribute_values.entity_id = '.$tablePrefix.'persons.id'.
                            ' AND '.$tablePrefix.'attribute_values.attribute_id = '.(int) $attribute->id.
                            ' AND '.$tablePrefix."attribute_values.entity_type = 'persons'".
                            " AND {$tablePrefix}attribute_options.name IN ('Customer', 'Partner')".
                            ' LIMIT 1), '.
                            "CASE WHEN {$tablePrefix}persons.contact_code LIKE 'P_%' OR {$tablePrefix}persons.contact_code LIKE 'PTR-%' THEN 'Partner' WHEN {$tablePrefix}persons.contact_code LIKE 'C_%' OR {$tablePrefix}persons.contact_code LIKE 'CUSTOMER_%' THEN 'Customer' ELSE '' END".
                        ') as '.$attribute->code
                    ));
                } elseif (in_array($attribute->type, ['select', 'multiselect', 'checkbox', 'radio'])) {
                    $queryBuilder->addSelect(DB::raw(
                        '(SELECT '.$tablePrefix.'attribute_options.name'.
                        ' FROM '.$tablePrefix.'attribute_values'.
                        ' LEFT JOIN '.$tablePrefix.'attribute_options ON '.$tablePrefix.'attribute_values.integer_value = '.$tablePrefix.'attribute_options.id AND '.$tablePrefix.'attribute_options.attribute_id = '.$tablePrefix.'attribute_values.attribute_id'.
                        ' WHERE '.$tablePrefix.'attribute_values.entity_id = '.$tablePrefix.'persons.id'.
                        ' AND '.$tablePrefix.'attribute_values.attribute_id = '.(int) $attribute->id.
                        ' AND '.$tablePrefix."attribute_values.entity_type = 'persons'".
                        ' LIMIT 1) as '.$attribute->code
                    ));
                } else {
                    $valueColumn = AttributeValue::$attributeTypeFields[$attribute->type] ?? 'text_value';

                    $queryBuilder->addSelect(DB::raw(
                        '(SELECT '.$tablePrefix.'attribute_values.'.$valueColumn.
                        ' FROM '.$tablePrefix.'attribute_values'.
                        ' WHERE '.$tablePrefix.'attribute_values.entity_id = '.$tablePrefix.'persons.id'.
                        ' AND '.$tablePrefix.'attribute_values.attribute_id = '.(int) $attribute->id.
                        ' AND '.$tablePrefix."attribute_values.entity_type = 'persons'".
                        ' LIMIT 1) as '.$attribute->code
                    ));
                }
            }
        }

        $this->addFilter('id', 'persons.id');
        $this->addFilter('contact_code', DB::raw("COALESCE(NULLIF(persons.contact_code, ''), CONCAT('C_', persons.id))"));
        $this->addFilter('person_name', 'persons.name');
        $this->addFilter('organization', 'organizations.name');
        $this->addFilter('emails', 'persons.emails');
        $this->addFilter('contact_numbers', 'persons.contact_numbers');
        $this->addFilter('assigned_partner', 'users.name');
        $this->addFilter('assigned_at', 'persons.assigned_at');
        $this->addFilter('updated_at', DB::raw("GREATEST(
            COALESCE({$tablePrefix}persons.updated_at, '1970-01-01 00:00:00'),
            COALESCE((SELECT MAX(l.updated_at) FROM {$tablePrefix}leads l WHERE l.person_id = {$tablePrefix}persons.id), '1970-01-01 00:00:00'),
            COALESCE((SELECT MAX(a.created_at) FROM {$tablePrefix}activities a JOIN {$tablePrefix}lead_activities la ON a.id = la.activity_id JOIN {$tablePrefix}leads l ON la.lead_id = l.id WHERE l.person_id = {$tablePrefix}persons.id), '1970-01-01 00:00:00'),
            COALESCE((SELECT MAX(a.created_at) FROM {$tablePrefix}activities a JOIN {$tablePrefix}person_activities pa ON a.id = pa.activity_id WHERE pa.person_id = {$tablePrefix}persons.id), '1970-01-01 00:00:00')
        )"));
        $this->addFilter('active_pipelines', DB::raw("COALESCE((SELECT GROUP_CONCAT(DISTINCT pipe.name SEPARATOR ', ')
                          FROM {$tablePrefix}leads l
                          JOIN {$tablePrefix}lead_pipelines pipe ON l.lead_pipeline_id = pipe.id
                          WHERE l.person_id = {$tablePrefix}persons.id), 'Not in Pipelines')"));

        return $queryBuilder;
    }

    /**
     * Add columns.
     */
    public function prepareColumns(): void
    {
        $this->addColumn([
            'index' => 'contact_code',
            'label' => trans('admin::app.contacts.persons.index.datagrid.id'),
            'type' => 'string',
            'filterable' => true,
            'sortable' => true,
            'searchable' => true,
            'closure' => fn ($row) => $row->contact_code ?: ('C_'.$row->id),
        ]);

        $this->addColumn([
            'index' => 'person_name',
            'label' => trans('admin::app.contacts.persons.index.datagrid.name'),
            'type' => 'string',
            'sortable' => true,
            'filterable' => true,
            'searchable' => true,
        ]);

        $this->addColumn([
            'index' => 'emails',
            'label' => trans('admin::app.contacts.persons.index.datagrid.emails'),
            'type' => 'string',
            'sortable' => true,
            'filterable' => true,
            'searchable' => true,
            'closure' => fn ($row) => collect(json_decode($row->emails, true) ?? [])->pluck('value')->filter()->join(', ') ?: '-',
        ]);

        $this->addColumn([
            'index' => 'contact_numbers',
            'label' => trans('admin::app.contacts.persons.index.datagrid.contact-numbers'),
            'type' => 'string',
            'sortable' => true,
            'filterable' => true,
            'searchable' => true,
            'closure' => function ($row) {
                $numbers = collect(json_decode($row->contact_numbers, true) ?? [])
                    ->pluck('value')
                    ->filter()
                    ->map(function ($val) {
                        $clean = ltrim(preg_replace('/\D/', '', (string) $val), '0');
                        if (preg_match('/^(?:91)*([6-9]\d{9})$/', $clean, $m)) {
                            return '+91 '.substr($m[1], 0, 5).' '.substr($m[1], 5);
                        }

                        if (strlen($clean) === 10) {
                            return '+91 '.substr($clean, 0, 5).' '.substr($clean, 5);
                        }

                        return str_starts_with($val, '+') ? $val : '+91 '.$val;
                    });

                return $numbers->join(', ') ?: '-';
            },
        ]);

        $this->addColumn([
            'index' => 'organization',
            'label' => trans('admin::app.contacts.persons.index.datagrid.organization-name'),
            'type' => 'string',
            'searchable' => true,
            'filterable' => true,
            'sortable' => true,
            'closure' => fn ($row) => $row->organization ?: '-',
            'filterable_type' => 'searchable_dropdown',
            'filterable_options' => [
                'repository' => OrganizationRepository::class,
                'column' => [
                    'label' => 'name',
                    'value' => 'name',
                ],
            ],
        ]);

        $this->addColumn([
            'index' => 'active_pipelines',
            'label' => 'Pipelines',
            'type' => 'string',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'dropdown',
            'filterable_options' => function () {
                $options = $this->pipelineRepository->all(['name as label', 'name as value'])->toArray();
                array_unshift($options, [
                    'label' => 'Not in Pipelines',
                    'value' => 'Not in Pipelines',
                ]);

                return $options;
            },
            'closure' => function ($row) {
                if (empty($row->active_pipelines)) {
                    return '<span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 border border-amber-200/60 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/40">Not in Pipelines</span>';
                }

                $badges = [];
                $pipes = explode(', ', $row->active_pipelines);
                foreach ($pipes as $p) {
                    if (stripos($p, 'loan') !== false) {
                        $badges[] = '<span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300">Loan</span>';
                    } elseif (stripos($p, 'chit') !== false) {
                        $badges[] = '<span class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 border border-indigo-200 dark:bg-indigo-950/50 dark:text-indigo-300">Chit</span>';
                    } elseif (stripos($p, 'insurance') !== false) {
                        $badges[] = '<span class="inline-flex items-center rounded-full bg-purple-50 px-2 py-0.5 text-[11px] font-semibold text-purple-700 border border-purple-200 dark:bg-purple-950/50 dark:text-purple-300">Insurance</span>';
                    } else {
                        $badges[] = '<span class="inline-flex items-center rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700 border border-blue-200 dark:bg-blue-950/50 dark:text-blue-300">'.$p.'</span>';
                    }
                }

                return '<div class="flex flex-wrap gap-1">'.implode('', $badges).'</div>';
            },
        ]);

        $this->addColumn([
            'index' => 'assigned_partner',
            'label' => 'Auura Agent',
            'type' => 'string',
            'searchable' => true,
            'sortable' => true,
            'filterable' => true,
            'closure' => fn ($row) => $row->assigned_partner ?: null,
            'filterable_type' => 'dropdown',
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
                        'label' => '⭐️ My Contacts ('.$currentUser->name.')',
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
            'index' => 'assigned_at',
            'label' => 'Assigned At',
            'type' => 'date',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'date_range',
            'closure' => fn ($row) => ! empty($row->assigned_at) ? Carbon::parse($row->assigned_at)->format('d M Y, h:i A') : '--',
        ]);

        $this->addColumn([
            'index' => 'updated_at',
            'label' => 'Updated Date',
            'type' => 'date',
            'searchable' => false,
            'sortable' => true,
            'filterable' => true,
            'filterable_type' => 'date_range',
            'closure' => fn ($row) => ! empty($row->updated_at) ? Carbon::parse($row->updated_at)->format('d M Y') : '--',
        ]);

        /**
         * User defined attributes are hidden from the grid but included in the export so the data
         * entered into custom fields can be exported alongside the built-in columns.
         */
        if (request()->boolean('export')) {
            foreach ($this->getCustomAttributes() as $attribute) {
                $this->addColumn([
                    'index' => $attribute->code,
                    'label' => $attribute->name,
                    'type' => 'string',
                    'searchable' => false,
                    'sortable' => false,
                    'filterable' => false,
                    'visibility' => false,
                ]);
            }
        }
    }

    /**
     * Retrieve the user defined attributes for persons.
     */
    protected function getCustomAttributes(): Collection
    {
        static $attributes;

        return $attributes ??= Attribute::query()
            ->where('entity_type', 'persons')
            ->where('is_user_defined', 1)
            ->get();
    }

    /**
     * Prepare actions.
     */
    public function prepareActions(): void
    {
        if (bouncer()->hasPermission('contacts.persons.view')) {
            $this->addAction([
                'icon' => 'icon-eye',
                'title' => trans('admin::app.contacts.persons.index.datagrid.view'),
                'method' => 'GET',
                'url' => function ($row) {
                    return route('admin.contacts.persons.view', $row->id);
                },
            ]);
        }

        if (bouncer()->hasPermission('contacts.persons.edit')) {
            $this->addAction([
                'icon' => 'icon-edit',
                'title' => trans('admin::app.contacts.persons.index.datagrid.edit'),
                'method' => 'GET',
                'url' => function ($row) {
                    return route('admin.contacts.persons.edit', $row->id);
                },
            ]);
        }

        if (bouncer()->hasPermission('contacts.persons.delete')) {
            $this->addAction([
                'icon' => 'icon-delete',
                'title' => trans('admin::app.contacts.persons.index.datagrid.delete'),
                'method' => 'DELETE',
                'url' => function ($row) {
                    return route('admin.contacts.persons.delete', $row->id);
                },
            ]);
        }
    }

    /**
     * Prepare mass actions.
     */
    public function prepareMassActions(): void
    {
        if (bouncer()->hasPermission('contacts.persons.edit') || bouncer()->hasPermission('leads.create')) {
            $this->addMassAction([
                'title' => 'Push to Pipelines',
                'method' => 'POST',
                'url' => route('admin.contacts.pool.release_batch'),
            ]);
        }

        if (bouncer()->hasPermission('contacts.persons.edit')) {
            $currentUser = auth()->guard('user')->user();
            $userIds = bouncer()->getAuthorizedUserIds();

            $usersQuery = $this->userRepository->where('status', 1);
            if ($userIds) {
                $usersQuery = $usersQuery->whereIn('id', $userIds);
            }
            $users = $usersQuery->orderBy('name', 'asc')->get(['id', 'name']);

            $userOptions = [];
            if ($currentUser && (! $userIds || in_array($currentUser->id, $userIds))) {
                $userOptions[] = [
                    'label' => '⭐️ Assign to me ('.$currentUser->name.')',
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
                    'title' => 'Assign Auura Agent',
                    'method' => 'POST',
                    'url' => route('admin.contacts.persons.mass_assign'),
                    'options' => $userOptions,
                ]);
            }
        }

        if (bouncer()->hasPermission('contacts.persons.delete')) {
            $this->addMassAction([
                'icon' => 'icon-delete',
                'title' => trans('admin::app.contacts.persons.index.datagrid.delete'),
                'method' => 'POST',
                'url' => route('admin.contacts.persons.mass_delete'),
            ]);
        }
    }

    /**
     * Process requested filters with dual-compatibility for CUSTOMER_/C_ and PARTNER_/P_ queries.
     *
     * @return Builder
     */
    protected function processRequestedFilters(array $requestedFilters)
    {
        if (isset($requestedFilters['all'])) {
            foreach ($requestedFilters['all'] as $k => $term) {
                $termStr = (string) $term;
                if (preg_match('/^CUSTOMER_(\d+)$/i', $termStr, $m)) {
                    $requestedFilters['all'][$k] = 'C_'.$m[1];
                } elseif (preg_match('/^PARTNER_(\d+)$/i', $termStr, $m)) {
                    $requestedFilters['all'][$k] = 'P_'.$m[1];
                }
            }
        }

        if (isset($requestedFilters['contact_code'])) {
            foreach ($requestedFilters['contact_code'] as $k => $val) {
                $valStr = (string) $val;
                if (preg_match('/^CUSTOMER_(\d+)$/i', $valStr, $m)) {
                    $requestedFilters['contact_code'][$k] = 'C_'.$m[1];
                } elseif (preg_match('/^PARTNER_(\d+)$/i', $valStr, $m)) {
                    $requestedFilters['contact_code'][$k] = 'P_'.$m[1];
                }
            }
        }

        return parent::processRequestedFilters($requestedFilters);
    }
}
