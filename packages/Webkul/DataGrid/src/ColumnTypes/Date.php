<?php

namespace Webkul\DataGrid\ColumnTypes;

use Webkul\DataGrid\Column;
use Webkul\DataGrid\Enums\DateRangeOptionEnum;
use Webkul\DataGrid\Enums\FilterTypeEnum;
use Webkul\DataGrid\Exceptions\InvalidColumnException;

class Date extends Column
{
    /**
     * Set filterable type.
     */
    public function setFilterableType(?string $filterableType): void
    {
        if (
            $filterableType
            && ($filterableType !== FilterTypeEnum::DATE_RANGE->value)
        ) {
            throw new InvalidColumnException('Date filters will only work with `date_range` type. Either remove the `filterable_type` or set it to `date_range`.');
        }

        parent::setFilterableType($filterableType);
    }

    /**
     * Set filterable options.
     */
    public function setFilterableOptions(mixed $filterableOptions): void
    {
        if (empty($filterableOptions)) {
            $filterableOptions = DateRangeOptionEnum::options();
        }

        parent::setFilterableOptions($filterableOptions);
    }

    /**
     * Process filter.
     */
    public function processFilter($queryBuilder, $requestedDates)
    {
        return $queryBuilder->where(function ($scopeQueryBuilder) use ($requestedDates) {
            if (is_string($requestedDates)) {
                $rangeOption = collect($this->filterableOptions)->firstWhere('name', $requestedDates);

                $requestedDates = ! $rangeOption
                    ? [[$requestedDates, $requestedDates]]
                    : [[$rangeOption['from'], $rangeOption['to']]];
            } elseif (is_array($requestedDates) && count($requestedDates) === 1 && is_string($requestedDates[0]) && ! str_contains($requestedDates[0], ',')) {
                $presetName = $requestedDates[0];
                $rangeOption = collect($this->filterableOptions)->firstWhere('name', $presetName);

                if ($rangeOption) {
                    $requestedDates = [[$rangeOption['from'], $rangeOption['to']]];
                }
            }

            foreach ($requestedDates as $value) {
                if (is_string($value) && str_contains($value, ',')) {
                    $value = explode(',', $value);
                }

                $from = $value[0] ?? '';
                $to = $value[1] ?? '';

                $fromVal = ($from !== '' && ! str_contains($from, ':')) ? $from.' 00:00:00' : $from;
                $toVal = ($to !== '' && ! str_contains($to, ':')) ? $to.' 23:59:59' : $to;

                if ($fromVal !== '' && $toVal !== '') {
                    $scopeQueryBuilder->whereBetween($this->columnName, [
                        $fromVal,
                        $toVal,
                    ]);
                } elseif ($fromVal !== '') {
                    $scopeQueryBuilder->where($this->columnName, '>=', $fromVal);
                } elseif ($toVal !== '') {
                    $scopeQueryBuilder->where($this->columnName, '<=', $toVal);
                }
            }
        });
    }
}
