<?php

namespace Webkul\Admin\DataGrids\Product;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webkul\DataGrid\DataGrid;
use Webkul\Product\Services\AuuraSchemeService;

class ProductDataGrid extends DataGrid
{
    /**
     * Default sort column of datagrid.
     *
     * @var ?string
     */
    protected $sortColumn = 'start_date';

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
    protected $itemsPerPage = 20;

    /**
     * Prepare query builder.
     */
    public function prepareQueryBuilder(): Builder
    {
        $activeSchemeIds = app(AuuraSchemeService::class)->getActiveSchemeExternalIds();

        $queryBuilder = DB::table('products')
            ->select(
                'products.id',
                'products.name',
                'products.partner_name',
                'products.chit_value',
                'products.chit_type',
                'products.auction_method',
                'products.start_date',
                'products.max_ceiling_value',
                'products.min_ceiling_value',
                'products.auura_scheme_id'
            )
            ->whereNotNull('products.auura_scheme_id');

        if (Schema::hasColumn('products', 'status')) {
            $queryBuilder->where('products.status', 'ACTIVE');
        }

        if (! empty($activeSchemeIds)) {
            $queryBuilder->whereIn('products.auura_scheme_id', $activeSchemeIds);
        }

        $this->addFilter('id', 'products.id');
        $this->addFilter('name', 'products.name');
        $this->addFilter('partner_name', 'products.partner_name');
        $this->addFilter('chit_value', 'products.chit_value');
        $this->addFilter('chit_type', 'products.chit_type');
        $this->addFilter('auction_method', 'products.auction_method');
        $this->addFilter('start_date', 'products.start_date');
        $this->addFilter('max_ceiling_value', 'products.max_ceiling_value');
        $this->addFilter('min_ceiling_value', 'products.min_ceiling_value');
        if (Schema::hasColumn('products', 'status')) {
            $this->addFilter('status', 'products.status');
        }

        return $queryBuilder;
    }

    /**
     * Add columns.
     */
    public function prepareColumns(): void
    {
        $this->addColumn([
            'index' => 'name',
            'label' => 'Scheme Name',
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
            'closure' => fn ($row) => '<a href="'.route('admin.products.view', $row->id).'" class="font-semibold text-brandColor hover:underline">'.e($row->name).'</a>',
        ]);

        $this->addColumn([
            'index' => 'partner_name',
            'label' => 'Partner Name',
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
            'closure' => fn ($row) => $row->partner_name ?: '-',
        ]);

        $this->addColumn([
            'index' => 'chit_value',
            'label' => 'Chit Value',
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
            'closure' => function ($row) {
                if (is_null($row->chit_value)) {
                    return '-';
                }

                return '₹'.number_format((float) $row->chit_value, 2);
            },
        ]);

        $this->addColumn([
            'index' => 'chit_type',
            'label' => 'Chit Type',
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
            'closure' => fn ($row) => $row->chit_type ?: '-',
        ]);

        $this->addColumn([
            'index' => 'auction_method',
            'label' => 'Auction Method',
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
            'closure' => fn ($row) => $row->auction_method ?: '-',
        ]);

        $this->addColumn([
            'index' => 'start_date',
            'label' => 'Start Date',
            'type' => 'date',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
            'closure' => function ($row) {
                if (empty($row->start_date)) {
                    return '-';
                }

                return Carbon::parse($row->start_date)->format('d M Y');
            },
        ]);

        $this->addColumn([
            'index' => 'max_ceiling_value',
            'label' => 'Max Ceiling (%)',
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
            'closure' => function ($row) {
                if (is_null($row->max_ceiling_value) || $row->max_ceiling_value === '' || (float) $row->max_ceiling_value <= 0) {
                    return '-';
                }

                $val = (float) $row->max_ceiling_value;

                return ($val == (int) $val ? (int) $val : number_format($val, 2)).'%';
            },
        ]);

        $this->addColumn([
            'index' => 'min_ceiling_value',
            'label' => 'Min Ceiling (%)',
            'type' => 'string',
            'sortable' => true,
            'searchable' => true,
            'filterable' => true,
            'closure' => function ($row) {
                if (is_null($row->min_ceiling_value) || $row->min_ceiling_value === '' || (float) $row->min_ceiling_value <= 0) {
                    return '-';
                }

                $val = (float) $row->min_ceiling_value;

                return ($val == (int) $val ? (int) $val : number_format($val, 2)).'%';
            },
        ]);
    }

    /**
     * Prepare actions.
     */
    public function prepareActions(): void
    {
        $this->addAction([
            'icon' => 'icon-eye',
            'title' => 'View Scheme Details',
            'method' => 'GET',
            'url' => fn ($row) => route('admin.products.view', $row->id),
        ]);
    }

    /**
     * Prepare mass actions.
     */
    public function prepareMassActions(): void {}
}
