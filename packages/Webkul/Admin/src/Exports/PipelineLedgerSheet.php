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

class PipelineLedgerSheet implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        protected array $ledgerRows,
        protected array $meta = []
    ) {}

    public function title(): string
    {
        return 'Stage Transition Ledger';
    }

    public function headings(): array
    {
        return [
            'Timestamp',
            'Lead ID',
            'Customer Name',
            'Contact Number',
            'Pipeline',
            'Previous Stage',
            'New Stage',
            'Agent Name',
        ];
    }

    public function collection(): Collection
    {
        if (empty($this->ledgerRows)) {
            return collect([
                [
                    'timestamp' => 'No stage transitions recorded in this timeframe',
                    'lead_id' => '-',
                    'customer_name' => '-',
                    'contact_number' => '-',
                    'pipeline' => '-',
                    'previous_stage' => '-',
                    'current_stage' => '-',
                    'agent_name' => '-',
                ],
            ]);
        }

        return collect($this->ledgerRows);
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
                    'startColor' => ['rgb' => '581C87'], // Deep Purple
                ],
            ],
        ];
    }
}
