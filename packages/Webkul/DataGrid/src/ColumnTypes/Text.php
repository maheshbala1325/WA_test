<?php

namespace Webkul\DataGrid\ColumnTypes;

use Webkul\DataGrid\Column;
use Webkul\DataGrid\Enums\FilterTypeEnum;

class Text extends Column
{
    /**
     * Process filter.
     */
    public function processFilter($queryBuilder, $requestedValues)
    {
        $values = is_array($requestedValues) ? $requestedValues : [$requestedValues];

        if (
            $this->filterableType === FilterTypeEnum::DROPDOWN->value
            || $this->filterableType === 'searchable_dropdown'
        ) {
            return $queryBuilder->where(function ($scopeQueryBuilder) use ($values) {
                foreach ($values as $value) {
                    if ($value === 'null' || $value === '__null__' || $value === 'unassigned') {
                        $scopeQueryBuilder->orWhereNull($this->columnName)
                            ->orWhere($this->columnName, '');
                    } else {
                        $scopeQueryBuilder->orWhere($this->columnName, $value);
                    }
                }
            });
        }

        return $queryBuilder->where(function ($scopeQueryBuilder) use ($values) {
            foreach ($values as $value) {
                if ($value === 'null' || $value === '__null__' || $value === 'unassigned') {
                    $scopeQueryBuilder->orWhereNull($this->columnName)
                        ->orWhere($this->columnName, '');
                } else {
                    $scopeQueryBuilder->orWhere($this->columnName, 'LIKE', '%'.$value.'%');
                }
            }
        });
    }
}
