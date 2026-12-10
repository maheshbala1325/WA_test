<?php

namespace Webkul\DataGrid\Enums;

use Carbon\CarbonInterface;

enum DateRangeOptionEnum: string
{
    /**
     * Today.
     */
    case TODAY = 'today';

    /**
     * Yesterday.
     */
    case YESTERDAY = 'yesterday';

    /**
     * This week.
     */
    case THIS_WEEK = 'this_week';

    /**
     * Last week.
     */
    case LAST_WEEK = 'last_week';

    /**
     * This month.
     */
    case THIS_MONTH = 'this_month';

    /**
     * Last month.
     */
    case LAST_MONTH = 'last_month';

    /**
     * Last three months.
     */
    case LAST_THREE_MONTHS = 'last_three_months';

    /**
     * Last six months.
     */
    case LAST_SIX_MONTHS = 'last_six_months';

    /**
     * This year.
     */
    case THIS_YEAR = 'this_year';

    /**
     * Get options.
     */
    public static function options(string $format = 'Y-m-d H:i:s'): array
    {
        return [
            [
                'name' => self::TODAY->value,
                'label' => trans('admin::app.components.datagrid.filters.date-options.today'),
                'from' => now()->today()->format($format),
                'to' => now()->endOfDay()->format($format),
            ],
            [
                'name' => self::YESTERDAY->value,
                'label' => trans('admin::app.components.datagrid.filters.date-options.yesterday'),
                'from' => now()->yesterday()->format($format),
                'to' => now()->today()->subSecond(1)->format($format),
            ],
            [
                'name' => self::THIS_WEEK->value,
                'label' => trans('admin::app.components.datagrid.filters.date-options.this-week'),
                'from' => now()->startOfWeek(CarbonInterface::SUNDAY)->format($format),
                'to' => now()->endOfWeek(CarbonInterface::SATURDAY)->format($format),
            ],
            [
                'name' => self::LAST_WEEK->value,
                'label' => trans('admin::app.components.datagrid.filters.date-options.last-week'),
                'from' => now()->subWeek()->startOfWeek(CarbonInterface::SUNDAY)->format($format),
                'to' => now()->subWeek()->endOfWeek(CarbonInterface::SATURDAY)->format($format),
            ],
            [
                'name' => self::THIS_MONTH->value,
                'label' => trans('admin::app.components.datagrid.filters.date-options.this-month'),
                'from' => now()->startOfMonth()->format($format),
                'to' => now()->endOfMonth()->format($format),
            ],
        ];
    }
}
