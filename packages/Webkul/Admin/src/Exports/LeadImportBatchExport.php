<?php

namespace Webkul\Admin\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Lead\Models\Lead;
use Webkul\Lead\Models\LeadImportBatch;
use Webkul\User\Models\Group;

class LeadImportBatchExport implements FromCollection, ShouldAutoSize, WithHeadings, WithStyles
{
    protected ?LeadImportBatch $batch;

    protected array $optionsCache = [];

    /**
     * Create a new instance.
     */
    public function __construct(protected int $batchId)
    {
        $this->batch = LeadImportBatch::with('initialPipeline', 'user')->find($batchId);
        $this->optionsCache = AttributeOption::pluck('name', 'id')->toArray();
    }

    /**
     * Headings for the export spreadsheet.
     */
    public function headings(): array
    {
        return [
            // 1. Lead and Title ID
            'Lead ID',
            'Title',

            // 2. Contact Information
            'Name',
            'Mobile Number',
            'Email Address',
            'Location',

            // 3. Other Details
            'Upload Date',
            'Original File',
            'Initial Pipeline',
            'Current Pipeline',
            'Current Stage',
            'Current Status',

            // 4. About Lead
            'Branch',
            'Assigned Agent',
            'Lead Source',
            'Lead Type',

            // 5. Customer Profile
            'Customer ID',
            'Intent',
            'Occupation',
            'Monthly Income Range',
            'First Call Date',
            'Last Call Date',
            'Link Shared',

            // 6. Auura Services Fields
            'Auura Services',
            'Chit Type',
            'Chit Value',
            'Chit Duration (Months)',
            'Chit Monthly Payment',
            'Chit Plan',
            'Loan Type',
            'Required Loan Value',
            'Loan Duration',
            'Loan CIBIL Score',
            'Loan Rate of Interest',
            'Insurance Type',
            'Insurance Sum Assured',
            'Insurance Yearly Premium',
            'Insurance Monthly Premium',
        ];
    }

    /**
     * Data collection for the export.
     */
    public function collection(): Collection
    {
        $leads = Lead::where('import_batch_id', $this->batchId)
            ->with(['stage', 'pipeline', 'person', 'user', 'type', 'source'])
            ->get();

        $rows = new Collection;

        $batchCreated = $this->batch?->created_at;
        $batchFileName = $this->batch?->file_name ?? '-';
        $initialPipeline = $this->batch?->initialPipeline?->name ?? '-';

        $leadIds = $leads->pluck('id')->toArray();

        $voipCallStats = ! empty($leadIds) && Schema::hasTable('voip_calls')
            ? DB::table('voip_calls')
                ->whereIn('lead_id', $leadIds)
                ->select('lead_id', DB::raw('MIN(created_at) as first_call'), DB::raw('MAX(created_at) as last_call'))
                ->groupBy('lead_id')
                ->get()
                ->keyBy('lead_id')
            : collect();

        $activityCallStats = ! empty($leadIds)
            ? DB::table('lead_activities')
                ->join('activities', 'activities.id', '=', 'lead_activities.activity_id')
                ->whereIn('lead_activities.lead_id', $leadIds)
                ->where('activities.type', 'call')
                ->select('lead_activities.lead_id', DB::raw('MIN(activities.created_at) as first_call'), DB::raw('MAX(activities.created_at) as last_call'))
                ->groupBy('lead_activities.lead_id')
                ->get()
                ->keyBy('lead_id')
            : collect();

        $resolveFirstCall = function ($lead) use ($voipCallStats, $activityCallStats) {
            if (! empty($lead->first_call_date)) {
                return Carbon::parse($lead->first_call_date)->format('Y-m-d');
            }
            $times = array_filter([
                $voipCallStats->get($lead->id)?->first_call,
                $activityCallStats->get($lead->id)?->first_call,
            ]);
            if (! empty($times)) {
                return Carbon::parse(min($times))->format('Y-m-d H:i');
            }

            return '-';
        };

        $resolveLastCall = function ($lead) use ($voipCallStats, $activityCallStats) {
            if (! empty($lead->last_call_date)) {
                return Carbon::parse($lead->last_call_date)->format('Y-m-d');
            }
            $times = array_filter([
                $voipCallStats->get($lead->id)?->last_call,
                $activityCallStats->get($lead->id)?->last_call,
            ]);
            if (! empty($times)) {
                return Carbon::parse(max($times))->format('Y-m-d H:i');
            }

            return '-';
        };

        // Helper for option attribute labels
        $resolveOption = function ($val) {
            if (empty($val)) {
                return '-';
            }

            return $this->optionsCache[$val] ?? (string) $val;
        };

        $branchAttr = Attribute::where('entity_type', 'leads')
            ->whereIn('code', ['branch', 'branches', 'lead_branch'])
            ->first();
        $validBranchOptions = $branchAttr ? $branchAttr->options->pluck('name', 'id')->toArray() : [];
        $allGroups = Group::pluck('name', 'id')->toArray();

        $resolveBranch = function ($lead) use ($validBranchOptions, $allGroups) {
            $val = $lead->branch;
            if (! empty($val)) {
                if (isset($validBranchOptions[$val])) {
                    return $validBranchOptions[$val];
                }

                if (isset($allGroups[$val])) {
                    $grpName = $allGroups[$val];

                    return match ($grpName) {
                        'Madurai' => 'Madurai Branch',
                        'Coimbatore' => 'Coimbatore Branch',
                        'Salem' => 'Salem Branch',
                        'Chennai' => 'Chennai - Main Branch',
                        default => $grpName,
                    };
                }

                $str = trim((string) $val);
                if (! in_array(strtolower($str), ['existing customer', 'new customer', 'existing partner', 'new partner'])) {
                    return $str;
                }
            }

            if ($lead->user_id && $lead->user?->groups->isNotEmpty()) {
                $grpName = $lead->user->groups->first()->name;

                return match ($grpName) {
                    'Madurai' => 'Madurai Branch',
                    'Coimbatore' => 'Coimbatore Branch',
                    'Salem' => 'Salem Branch',
                    'Chennai' => 'Chennai - Main Branch',
                    default => $grpName,
                };
            }

            return '-';
        };

        $formatPrice = function ($val) {
            if ($val === null || $val === '') {
                return '-';
            }

            return is_numeric($val) ? number_format((float) $val, 2) : (string) $val;
        };

        $formatText = function ($val) {
            return (empty($val) && $val !== 0 && $val !== '0') ? '-' : (string) $val;
        };

        foreach ($leads as $lead) {
            // Resolve status label
            $statusLabel = 'Open';
            if ($lead->status === 0 || $lead->stage?->code === 'lost') {
                $statusLabel = 'Not Interested';
            } elseif ($lead->stage?->code === 'won') {
                $statusLabel = 'Converted';
            }

            // Contact details
            $person = $lead->person;
            $phone = '-';
            if ($person && ! empty($person->contact_numbers)) {
                $rawPhone = is_array($person->contact_numbers)
                    ? ($person->contact_numbers[0]['value'] ?? '')
                    : '';
                $phone = $rawPhone ?: '-';
            }

            $email = '-';
            if ($person && ! empty($person->emails)) {
                $rawEmail = is_array($person->emails)
                    ? ($person->emails[0]['value'] ?? '')
                    : '';
                $email = $rawEmail ?: '-';
            }

            $rows->push([
                // 1. Lead and Title ID
                $lead->id,
                $lead->title,

                // 2. Contact Information
                $person?->name ?? '-',
                $phone,
                $email,
                $formatText($lead->city_pincode),

                // 3. Other Details
                $batchCreated ? $batchCreated->format('Y-m-d H:i') : '-',
                $batchFileName,
                $initialPipeline,
                $lead->pipeline?->name ?? '-',
                $lead->stage?->name ?? '-',
                $statusLabel,

                // 4. About Lead
                $resolveBranch($lead),
                $lead->user?->name ?? 'Unassigned',
                $lead->source?->name ?? '-',
                $lead->type?->name ?? '-',

                // 5. Customer Profile
                $lead->existing_customer_id ?: '-',
                $resolveOption($lead->scheme_intent),
                $resolveOption($lead->employment_type),
                $resolveOption($lead->monthly_income_range),
                $resolveFirstCall($lead),
                $resolveLastCall($lead),
                $resolveOption($lead->link_shared),

                // 6. Auura Services Fields
                $resolveOption($lead->primary_service_interest),
                $resolveOption($lead->chit_type),
                $formatPrice($lead->chit_value),
                $formatText($lead->chit_duration),
                $formatPrice($lead->chit_monthly_payment),
                $resolveOption($lead->chit_plan),
                $resolveOption($lead->loan_type),
                $formatPrice($lead->loan_required_value),
                $formatText($lead->loan_duration),
                $formatText($lead->loan_cibil_score),
                $formatText($lead->loan_rate_of_interest),
                $resolveOption($lead->insurance_type),
                $formatPrice($lead->insurance_sum_assured),
                $formatPrice($lead->insurance_yearly_premium),
                $formatPrice($lead->insurance_monthly_premium),
            ]);
        }

        return $rows;
    }

    /**
     * Header styles.
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
