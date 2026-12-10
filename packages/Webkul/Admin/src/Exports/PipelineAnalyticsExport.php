<?php

namespace Webkul\Admin\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PipelineAnalyticsExport implements WithMultipleSheets
{
    public function __construct(
        protected array $summaryRows,
        protected array $ledgerRows,
        protected array $meta = []
    ) {}

    public function sheets(): array
    {
        return [
            new PipelineSummarySheet($this->summaryRows, $this->meta),
            new PipelineLedgerSheet($this->ledgerRows, $this->meta),
        ];
    }
}
