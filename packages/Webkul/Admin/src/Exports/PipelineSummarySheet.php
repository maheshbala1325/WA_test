<?php

namespace Webkul\Admin\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PipelineSummarySheet implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected array $summaryRows,
        protected array $meta = []
    ) {}

    public function title(): string
    {
        return 'Pipeline Stage Summary';
    }

    public function headings(): array
    {
        return [
            'Pipeline Name',
            'Stage Name',
            'Lead Count',
        ];
    }

    public function collection(): Collection
    {
        if (empty($this->summaryRows)) {
            return collect([
                [
                    'pipeline_name' => 'No active pipeline data in this timeframe',
                    'stage_name' => '-',
                    'lead_count' => 0,
                ],
            ]);
        }

        return collect($this->summaryRows);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E40AF'], // Navy / Blue
                ],
            ],
        ];
    }
}
