<?php

namespace Webkul\CustomerDatabase\DataGrids;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\DataGrid\DataGrid;
use Webkul\DataGrid\Enums\DateRangeOptionEnum;

class CustomerDataGrid extends DataGrid
{
    /**
     * Default sort column of datagrid.
     *
     * @var ?string
     */
    protected $sortColumn = 'id';

    /**
     * Default sort order of datagrid.
     *
     * @var string
     */
    protected $sortOrder = 'desc';

    /**
     * Default items per page.
     *
     * @var int
     */
    protected $itemsPerPage = 50;

    /**
     * Prepare query builder.
     */
    public function prepareQueryBuilder(): Builder
    {
        $queryBuilder = DB::table('customers')
            ->select(
                'customers.id',
                'customers.name',
                'customers.mobile_number',
                'customers.location',
                'customers.address',
                'customers.last_visit',
                'customers.created_at'
            );

        $this->addFilter('id', 'customers.id');
        $this->addFilter('name', 'customers.name');
        $this->addFilter('mobile_number', 'customers.mobile_number');
        $this->addFilter('location', 'customers.location');
        $this->addFilter('address', 'customers.address');
        $this->addFilter('last_visit', 'customers.last_visit');
        $this->addFilter('created_at', 'customers.created_at');

        return $queryBuilder;
    }

    /**
     * Add columns.
     */
    public function prepareColumns(): void
    {
        $this->addColumn([
            'index' => 'name',
            'label' => trans('customer_database::app.index.datagrid.name'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'mobile_number',
            'label' => trans('customer_database::app.index.datagrid.mobile-number'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
        ]);

        $this->addColumn([
            'index' => 'location',
            'label' => trans('customer_database::app.index.datagrid.location'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
            'filterable_type' => 'dropdown',
            'filterable_options' => function () {
                return DB::table('customers')
                    ->whereNotNull('location')
                    ->where('location', '!=', '')
                    ->distinct()
                    ->orderBy('location')
                    ->pluck('location')
                    ->map(fn ($location) => [
                        'label' => $location,
                        'value' => $location,
                    ])
                    ->values()
                    ->all();
            },
            'closure' => fn ($row) => $row->location ?: '-',
        ]);

        $this->addColumn([
            'index' => 'address',
            'label' => trans('customer_database::app.index.datagrid.address'),
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
            'closure' => fn ($row) => $row->address ?: '-',
        ]);

        $this->addColumn([
            'index' => 'last_visit',
            'label' => trans('customer_database::app.index.datagrid.last-visit'),
            'type' => 'date',
            'sortable' => true,
            'searchable' => false,
            'filterable' => true,
            'closure' => fn ($row) => ! empty($row->last_visit)
                ? Carbon::parse($row->last_visit)->format('Y-m-d H:i')
                : '-',
        ]);

        $this->addColumn([
            'index' => 'created_at',
            'label' => trans('customer_database::app.index.datagrid.customer-added'),
            'type' => 'date',
            'sortable' => true,
            'searchable' => false,
            'filterable' => true,
            'filterable_options' => fn () => array_merge(
                DateRangeOptionEnum::options(),
                [[
                    'name'  => 'recently_added',
                    'label' => 'Recently added',
                    'from'  => now()->subDays(7)->format('Y-m-d H:i:s'),
                    'to'    => now()->endOfDay()->format('Y-m-d H:i:s'),
                ]]
            ),
            'closure' => fn ($row) => ! empty($row->created_at)
                ? Carbon::parse($row->created_at)->format('Y-m-d H:i')
                : '-',
        ]);
    }

    /**
     * Prepare actions.
     */
    public function prepareActions(): void
    {
        if (bouncer()->hasPermission('customer_database.edit')) {
            $this->addAction([
                'index' => 'edit',
                'icon' => 'icon-edit',
                'title' => trans('customer_database::app.index.datagrid.edit'),
                'method' => 'GET',
                'url' => fn ($row) => route('admin.customer_database.edit', $row->id),
            ]);
        }

        if (bouncer()->hasPermission('customer_database.delete')) {
            $this->addAction([
                'index' => 'delete',
                'icon' => 'icon-delete',
                'title' => trans('customer_database::app.index.datagrid.delete'),
                'method' => 'DELETE',
                'url' => fn ($row) => route('admin.customer_database.delete', $row->id),
            ]);
        }
    }

    /**
     * Prepare mass actions.
     */
    public function prepareMassActions(): void
    {
        if (bouncer()->hasPermission('whatsapp_broadcast.create')) {
            $this->addMassAction([
                'icon' => 'icon-message',
                'title' => trans('customer_database::app.index.datagrid.broadcast-message'),
                'method' => 'POST',
                'url' => route('admin.whatsapp_broadcast.campaigns.prepare'),
            ]);
        }

        if (bouncer()->hasPermission('customer_database.delete')) {
            $this->addMassAction([
                'icon' => 'icon-delete',
                'title' => trans('customer_database::app.index.datagrid.delete'),
                'method' => 'POST',
                'url' => route('admin.customer_database.mass_delete'),
            ]);
        }
    }
}
