<?php

namespace Webkul\DataGrid\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Webkul\DataGrid\DataGrid;

class DataGridExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    /**
     * Create a new instance.
     *
     * @return void
     */
    public function __construct(protected DataGrid $datagrid) {}

    /**
     * Query.
     */
    public function query(): mixed
    {
        return $this->datagrid->getQueryBuilder();
    }

    /**
     * Headings.
     */
    public function headings(): array
    {
        return collect($this->datagrid->getColumns())
            ->filter(fn ($column) => $column->getExportable())
            ->map(fn ($column) => $column->getLabel())
            ->toArray();
    }

    /**
     * Map each row for export.
     */
    public function map(mixed $record): array
    {
        $pipelineName = strtolower($record->pipeline_name ?? '');
        $service = strtolower($record->primary_service_interest ?? ($record->auura_services ?? ''));

        $isChitLead = str_contains($pipelineName, 'chit') || str_contains($service, 'chit');
        $isLoanLead = str_contains($pipelineName, 'loan') || str_contains($service, 'loan');
        $isInsuranceLead = str_contains($pipelineName, 'insur') || str_contains($service, 'insur');

        return collect($this->datagrid->getColumns())
            ->filter(fn ($column) => $column->getExportable())
            ->map(function ($column) use ($record, $isChitLead, $isLoanLead, $isInsuranceLead) {
                $index = $column->getIndex();

                // If Chit lead, suppress Loan and Insurance columns to '-'
                if ($isChitLead && in_array($index, [
                    'loan_type', 'loan_required_value', 'loan_duration', 'loan_cibil_score', 'loan_rate_of_interest',
                    'insurance_type', 'insurance_sum_assured', 'insurance_yearly_premium', 'insurance_monthly_premium',
                ])) {
                    return '-';
                }

                // If Loan lead, suppress Chit and Insurance columns to '-'
                if ($isLoanLead && in_array($index, [
                    'chit_type', 'chit_value', 'chit_duration', 'chit_monthly_payment', 'chit_plan',
                    'insurance_type', 'insurance_sum_assured', 'insurance_yearly_premium', 'insurance_monthly_premium',
                ])) {
                    return '-';
                }

                // If Insurance lead, suppress Chit and Loan columns to '-'
                if ($isInsuranceLead && in_array($index, [
                    'chit_type', 'chit_value', 'chit_duration', 'chit_monthly_payment', 'chit_plan',
                    'loan_type', 'loan_required_value', 'loan_duration', 'loan_cibil_score', 'loan_rate_of_interest',
                ])) {
                    return '-';
                }

                $value = $record->{$index} ?? null;

                if (
                    in_array($index, ['emails', 'contact_numbers'])
                    && is_string($value)
                ) {
                    $value = $this->extractValuesFromJson($value, false, $index === 'contact_numbers');
                }

                if ($index === 'notes' && is_string($value)) {
                    $value = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($value))));
                }

                if (in_array($index, ['tag_id', 'tags']) && ! empty($record->tag_name)) {
                    $value = $record->tag_name;
                }

                if ($value === null || $value === '' || $value === 'null' || (is_string($value) && trim($value) === '')) {
                    return '-';
                }

                return $value;
            })
            ->toArray();
    }

    /**
     * Extract 'value' fields from a JSON string.
     */
    protected function extractValuesFromJson(string $json, bool $withLabel = true, bool $isPhone = false): string
    {
        $items = json_decode($json, true);

        if (
            json_last_error() === JSON_ERROR_NONE
            && is_array($items)
        ) {
            $extracted = collect($items)
                ->map(function ($item) use ($withLabel, $isPhone) {
                    if (! is_array($item)) {
                        $val = (string) $item;
                    } else {
                        $val = $item['value'] ?? '';
                    }

                    if (! $val) {
                        return '';
                    }

                    $label = ($withLabel && is_array($item) && ! empty($item['label'])) ? " ({$item['label']})" : '';

                    if ($isPhone) {
                        $digitsOnly = preg_replace('/\D/', '', $val);
                        if (str_starts_with($val, '+') || str_starts_with($val, '0') || strlen($digitsOnly) > 10) {
                            $val = "\t".$val;
                        }
                    }

                    return "{$val}{$label}";
                })
                ->filter()
                ->implode(', ');

            return $extracted ?: '-';
        }

        return $json ?: '-';
    }
}
