<?php

namespace Webkul\Lead\Jobs;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Webkul\Admin\Services\CrmNotificationService;
use Webkul\Attribute\Models\Attribute;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Models\LeadImportBatch;
use Webkul\Lead\Models\Source;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\Lead\Repositories\PipelineRepository;
use Webkul\Lead\Repositories\TypeRepository;

class ProcessLeadImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 1;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 1800;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected int $batchId,
        protected string $relativeFilePath,
        protected int $pipelineId,
        protected int $userId
    ) {}

    /**
     * Execute the job.
     */
    public function handle(
        LeadRepository $leadRepository,
        PersonRepository $personRepository,
        PipelineRepository $pipelineRepository,
        TypeRepository $typeRepository
    ): void {
        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        $batch = LeadImportBatch::find($this->batchId);

        if (! $batch) {
            Log::error("ProcessLeadImportJob: LeadImportBatch #{$this->batchId} not found.");

            return;
        }

        $batch->update(['status' => 'processing']);

        $fullPath = Storage::disk('local')->path($this->relativeFilePath);

        if (! file_exists($fullPath)) {
            $msg = "Import file not found at: {$fullPath}";
            Log::error("ProcessLeadImportJob: {$msg}");
            $batch->update([
                'status' => 'failed',
                'error_message' => $msg,
            ]);
            CrmNotificationService::notifyLeadImportFailed($this->userId, $batch->id, $batch->file_name, $msg);

            return;
        }

        try {
            $sheets = Excel::toArray(new \stdClass, $fullPath);
            $rows = $sheets[0] ?? [];

            if (empty($rows)) {
                $batch->update([
                    'status' => 'completed',
                    'total_records' => 0,
                    'created_count' => 0,
                    'skipped_count' => 0,
                ]);

                CrmNotificationService::notifyLeadImportCompleted($this->userId, $batch->id, $batch->file_name, 0, 0);
                Storage::disk('local')->delete($this->relativeFilePath);

                return;
            }

            // Detect column indices based on header keywords
            $headerRowIndex = null;
            $colName = null;
            $colPhone = null;
            $colType = null;
            $colLocation = null;
            $colOccupation = null;
            $colMonthlyIncome = null;
            $colEmail = null;

            foreach ($rows as $rowIndex => $row) {
                if (! is_array($row)) {
                    continue;
                }

                foreach ($row as $colIndex => $cell) {
                    $cellVal = strtolower(trim((string) $cell));

                    if (in_array($cellVal, ['name', 'full name', 'customer name', 'lead name', 'client name', 'person name', 'contact name'])) {
                        $colName = $colIndex;
                        $headerRowIndex = $rowIndex;
                    } elseif (in_array($cellVal, ['mobile number', 'mobile', 'phone', 'phone number', 'contact number', 'contact', 'cell', 'whatsapp', 'telephone', 'contact_number', 'mobile_no'])) {
                        $colPhone = $colIndex;
                        $headerRowIndex = $rowIndex;
                    } elseif (in_array($cellVal, ['type', 'lead type', 'contact type', 'customer type', 'lead_type', 'user type', 'category'])) {
                        $colType = $colIndex;
                        $headerRowIndex = $rowIndex;
                    } elseif (in_array($cellVal, ['location', 'city', 'address', 'city & pincode', 'city_pincode', 'place', 'town', 'state', 'pincode'])) {
                        $colLocation = $colIndex;
                        $headerRowIndex = $rowIndex;
                    } elseif (in_array($cellVal, ['occupation', 'employment type', 'employment', 'profession', 'job', 'work', 'employment_type'])) {
                        $colOccupation = $colIndex;
                        $headerRowIndex = $rowIndex;
                    } elseif (in_array($cellVal, ['monthly income', 'monthly_income', 'income', 'monthly income range', 'monthly_income_range', 'salary', 'income range'])) {
                        $colMonthlyIncome = $colIndex;
                        $headerRowIndex = $rowIndex;
                    } elseif (in_array($cellVal, ['email address', 'email', 'mail', 'e-mail', 'email_address'])) {
                        $colEmail = $colIndex;
                        $headerRowIndex = $rowIndex;
                    }
                }

                if ($headerRowIndex !== null && ($colName !== null || $colPhone !== null || $colType !== null || $colEmail !== null)) {
                    break;
                }
            }

            // Fallback to positional if no keyword match found
            if ($headerRowIndex === null) {
                $headerRowIndex = 0;
                $firstRow = $rows[0] ?? [];
                if (count($firstRow) >= 1) {
                    $colName = 0;
                }
                if (count($firstRow) >= 2) {
                    $colPhone = 1;
                }
                if (count($firstRow) >= 3) {
                    $thirdVal = strtolower(trim((string) ($firstRow[2] ?? '')));
                    if (str_contains($thirdVal, '@')) {
                        $colEmail = 2;
                        if (count($firstRow) >= 4) {
                            $colLocation = 3;
                        }
                    } else {
                        $colType = 2;
                        if (count($firstRow) >= 4) {
                            $colLocation = 3;
                        }
                        if (count($firstRow) >= 5) {
                            $colOccupation = 4;
                        }
                        if (count($firstRow) >= 6) {
                            $colMonthlyIncome = 5;
                        }
                    }
                }
            }

            $pipeline = $pipelineRepository->findOrFail($this->pipelineId);
            $stage = $pipeline->stages()->orderBy('sort_order', 'asc')->first() ?? $pipeline->stages->first();

            if (! $stage) {
                throw new \RuntimeException('No stage found for the selected pipeline.');
            }

            $dataRows = array_slice($rows, $headerRowIndex + 1);
            if (empty($dataRows)) {
                if ($headerRowIndex === 0 && count($rows) === 1) {
                    $dataRows = $rows;
                } else {
                    $dataRows = [];
                }
            }

            $createdCount = 0;
            $skippedCount = 0;

            // Lead Types & Person Contact Roles
            $customerLeadType = $typeRepository->findOneWhere(['name' => 'Customer']) ?? $typeRepository->first();
            $partnerLeadType = $typeRepository->findOneWhere(['name' => 'Partner']) ?? $typeRepository->all()->last();

            $uploadSource = Source::firstOrCreate(['name' => 'Upload']);
            $uploadSourceId = $uploadSource->id;

            $contactRoleAttr = Attribute::where('code', 'contact_role')->where('entity_type', 'persons')->with('options')->first();
            $customerRoleOptionId = $contactRoleAttr?->options->firstWhere('name', 'Customer')?->id ?? 57;
            $partnerRoleOptionId = $contactRoleAttr?->options->firstWhere('name', 'Partner')?->id ?? 58;

            // Attribute options
            $empAttr = Attribute::where('code', 'employment_type')->where('entity_type', 'leads')->with('options')->first();
            $empOptions = $empAttr?->options ?? collect();

            $incomeAttr = Attribute::where('code', 'monthly_income_range')->where('entity_type', 'leads')->with('options')->first();
            $incomeOptions = $incomeAttr?->options ?? collect();

            $mapOccupation = function ($val) use ($empOptions) {
                if (empty($val)) {
                    return null;
                }

                $val = trim((string) $val);

                $matchingById = $empOptions->firstWhere('id', (int) $val);
                if ($matchingById) {
                    return $matchingById->id;
                }

                $matchingByName = $empOptions->first(function ($opt) use ($val) {
                    return strcasecmp(trim($opt->name), $val) === 0;
                });
                if ($matchingByName) {
                    return $matchingByName->id;
                }

                $clean = strtolower($val);
                foreach ($empOptions as $opt) {
                    $optLower = strtolower(trim($opt->name));
                    if (str_contains($optLower, $clean) || str_contains($clean, $optLower)) {
                        return $opt->id;
                    }
                }

                if (str_contains($clean, 'nri')) {
                    $nri = $empOptions->first(fn ($o) => stripos($o->name, 'nri') !== false);
                    if ($nri) {
                        return $nri->id;
                    }
                }
                if (str_contains($clean, 'professional') || str_contains($clean, 'freelance') || str_contains($clean, 'doctor') || str_contains($clean, 'lawyer') || str_contains($clean, 'ca') || str_contains($clean, 'consultant')) {
                    $prof = $empOptions->first(fn ($o) => stripos($o->name, 'professional') !== false);
                    if ($prof) {
                        return $prof->id;
                    }
                }
                if (str_contains($clean, 'business') || str_contains($clean, 'owner') || str_contains($clean, 'self-employed') || str_contains($clean, 'self employed') || str_contains($clean, 'merchant') || str_contains($clean, 'trader')) {
                    $biz = $empOptions->first(fn ($o) => stripos($o->name, 'business') !== false || stripos($o->name, 'self-employed') !== false);
                    if ($biz) {
                        return $biz->id;
                    }
                }
                if (str_contains($clean, 'salaried') || str_contains($clean, 'salary') || str_contains($clean, 'employee') || str_contains($clean, 'job') || str_contains($clean, 'corporate') || str_contains($clean, 'private') || str_contains($clean, 'govt')) {
                    $sal = $empOptions->first(fn ($o) => stripos($o->name, 'salaried') !== false || stripos($o->name, 'salary') !== false);
                    if ($sal) {
                        return $sal->id;
                    }
                }

                return null;
            };

            $mapIncome = function ($val) use ($incomeOptions) {
                if (empty($val)) {
                    return null;
                }

                $val = trim((string) $val);

                $matchingById = $incomeOptions->firstWhere('id', (int) $val);
                if ($matchingById) {
                    return $matchingById->id;
                }

                $matchingByName = $incomeOptions->first(function ($opt) use ($val) {
                    return strcasecmp(trim($opt->name), $val) === 0;
                });
                if ($matchingByName) {
                    return $matchingByName->id;
                }

                $clean = strtolower($val);

                if (str_contains($clean, 'under') || str_contains($clean, 'below') || str_contains($clean, '< 30') || str_contains($clean, '<30')) {
                    $opt = $incomeOptions->first(fn ($o) => stripos($o->name, 'under') !== false || stripos($o->name, '<') !== false);
                    if ($opt) {
                        return $opt->id;
                    }
                }
                if (str_contains($clean, '1,50,000+') || str_contains($clean, '150000+') || str_contains($clean, '1.5l+') || str_contains($clean, 'above 1.5') || str_contains($clean, 'above 150') || str_contains($clean, '> 1.5') || str_contains($clean, '> 150')) {
                    $opt = $incomeOptions->first(fn ($o) => str_contains($o->name, '1,50,000+') || str_contains($o->name, '150000+') || str_contains($o->name, '1.5L+') || stripos($o->name, 'above') !== false);
                    if ($opt) {
                        return $opt->id;
                    }
                }
                if (str_contains($clean, '75,000') || str_contains($clean, '75000') || str_contains($clean, '75k')) {
                    if (str_contains($clean, '1,50,000') || str_contains($clean, '150000') || str_contains($clean, '1.5l') || str_contains($clean, '150k')) {
                        $opt = $incomeOptions->first(fn ($o) => (str_contains($o->name, '75,000') || str_contains($o->name, '75000')) && (str_contains($o->name, '1,50,000') || str_contains($o->name, '150000')));
                        if ($opt) {
                            return $opt->id;
                        }
                    }

                    $opt = $incomeOptions->first(fn ($o) => (str_contains($o->name, '30,000') || str_contains($o->name, '30000')) && (str_contains($o->name, '75,000') || str_contains($o->name, '75000')));
                    if ($opt) {
                        return $opt->id;
                    }
                }
                if (str_contains($clean, '30,000') || str_contains($clean, '30000') || str_contains($clean, '30k')) {
                    $opt = $incomeOptions->first(fn ($o) => str_contains($o->name, '30,000') || str_contains($o->name, '30000'));
                    if ($opt) {
                        return $opt->id;
                    }
                }

                $digits = preg_replace('/[^\d]/', '', $val);
                if (! empty($digits) && is_numeric($digits)) {
                    $num = (int) $digits;
                    if ($num < 30000) {
                        $opt = $incomeOptions->first(fn ($o) => stripos($o->name, 'under') !== false || str_contains($o->name, '30,000'));
                        if ($opt) {
                            return $opt->id;
                        }
                    }
                    if ($num <= 75000) {
                        $opt = $incomeOptions->first(fn ($o) => (str_contains($o->name, '30,000') || str_contains($o->name, '30000')) && (str_contains($o->name, '75,000') || str_contains($o->name, '75000')));
                        if ($opt) {
                            return $opt->id;
                        }
                    }
                    if ($num <= 150000) {
                        $opt = $incomeOptions->first(fn ($o) => (str_contains($o->name, '75,000') || str_contains($o->name, '75000')) && (str_contains($o->name, '1,50,000') || str_contains($o->name, '150000')));
                        if ($opt) {
                            return $opt->id;
                        }
                    }

                    $opt = $incomeOptions->first(fn ($o) => str_contains($o->name, '1,50,000+') || str_contains($o->name, '150000+'));
                    if ($opt) {
                        return $opt->id;
                    }
                }

                return null;
            };

            // High-Performance In-Memory Phone & Email Index for Person Lookups
            $phoneToPersonId = [];
            $emailToPersonId = [];

            DB::table('persons')->select('id', 'contact_numbers', 'emails')->orderBy('id')->chunk(5000, function ($persons) use (&$phoneToPersonId, &$emailToPersonId) {
                foreach ($persons as $p) {
                    if (! empty($p->contact_numbers)) {
                        $phones = json_decode($p->contact_numbers, true) ?: [];
                        foreach ($phones as $item) {
                            $val = is_array($item) ? ($item['value'] ?? '') : (string) $item;
                            $digits = preg_replace('/[^\d]/', '', $val);
                            if (strlen($digits) >= 7) {
                                $key = substr($digits, -10);
                                $phoneToPersonId[$key] = $p->id;
                            }
                        }
                    }

                    if (! empty($p->emails)) {
                        $emails = json_decode($p->emails, true) ?: [];
                        foreach ($emails as $item) {
                            $val = strtolower(trim(is_array($item) ? ($item['value'] ?? '') : (string) $item));
                            if (! empty($val)) {
                                $emailToPersonId[$val] = $p->id;
                            }
                        }
                    }
                }
            });

            // In-Memory Active Lead index for current pipeline (O(1) duplicate checks)
            $activePersonIdsInPipeline = DB::table('leads')
                ->where('lead_pipeline_id', $pipeline->id)
                ->where('status', 1)
                ->whereNotNull('person_id')
                ->pluck('person_id')
                ->mapWithKeys(fn ($id) => [(int) $id => true])
                ->toArray();

            // Pre-seed sequential contact codes in-memory to prevent O(N) table scans per row
            $maxCustomerNum = 0;
            $maxPartnerNum = 0;
            $existingCodes = DB::table('persons')->whereNotNull('contact_code')->pluck('contact_code');
            foreach ($existingCodes as $c) {
                if (preg_match('/^(?:CUSTOMER_|C_)(\d+)$/i', (string) $c, $m)) {
                    $n = (int) $m[1];
                    if ($n > $maxCustomerNum) {
                        $maxCustomerNum = $n;
                    }
                } elseif (preg_match('/^(?:PARTNER_|P_)(\d+)$/i', (string) $c, $m)) {
                    $n = (int) $m[1];
                    if ($n > $maxPartnerNum) {
                        $maxPartnerNum = $n;
                    }
                }
            }

            $chunkSize = 100;
            $batchRows = array_chunk($dataRows, $chunkSize);

            foreach ($batchRows as $chunk) {
                DB::beginTransaction();

                try {
                    foreach ($chunk as $row) {
                        if (! is_array($row)) {
                            continue;
                        }

                        $name = $colName !== null && isset($row[$colName]) ? trim((string) $row[$colName]) : '';
                        $phone = $colPhone !== null && isset($row[$colPhone]) ? trim((string) $row[$colPhone]) : '';
                        $typeRaw = $colType !== null && isset($row[$colType]) ? trim((string) $row[$colType]) : '';
                        $location = $colLocation !== null && isset($row[$colLocation]) ? trim((string) $row[$colLocation]) : '';
                        $occupationRaw = $colOccupation !== null && isset($row[$colOccupation]) ? trim((string) $row[$colOccupation]) : '';
                        $monthlyIncomeRaw = $colMonthlyIncome !== null && isset($row[$colMonthlyIncome]) ? trim((string) $row[$colMonthlyIncome]) : '';
                        $email = $colEmail !== null && isset($row[$colEmail]) ? trim((string) $row[$colEmail]) : '';

                        if (empty($name) && empty($phone) && empty($email) && empty($location)) {
                            continue;
                        }

                        if (empty($name)) {
                            $name = $phone ?: ($email ?: 'Lead '.($createdCount + 1));
                        }

                        $isPartner = ! empty($typeRaw) && (stripos($typeRaw, 'partner') !== false);
                        $leadTypeId = $isPartner ? ($partnerLeadType?->id ?? 1) : ($customerLeadType?->id ?? 2);
                        $contactRoleOptionId = $isPartner ? $partnerRoleOptionId : $customerRoleOptionId;

                        $cleanDigits = preg_replace('/[^\d]/', '', $phone);
                        $phoneKey = strlen($cleanDigits) >= 7 ? substr($cleanDigits, -10) : $cleanDigits;
                        $emailKey = strtolower(trim($email));

                        $personId = null;
                        if (! empty($phoneKey) && isset($phoneToPersonId[$phoneKey])) {
                            $personId = $phoneToPersonId[$phoneKey];
                        } elseif (! empty($emailKey) && isset($emailToPersonId[$emailKey])) {
                            $personId = $emailToPersonId[$emailKey];
                        }

                        $contactCode = null;
                        if (! $personId) {
                            $contactCode = $isPartner
                                ? 'P_'.str_pad(++$maxPartnerNum, 2, '0', STR_PAD_LEFT)
                                : 'C_'.str_pad(++$maxCustomerNum, 2, '0', STR_PAD_LEFT);

                            $personData = [
                                'name' => $name,
                                'contact_code' => $contactCode,
                                'entity_type' => 'persons',
                                'user_id' => $this->userId,
                                'contact_role' => $contactRoleOptionId,
                            ];

                            if (! empty($phone)) {
                                $personData['contact_numbers'] = [
                                    ['value' => $phone, 'label' => 'work'],
                                ];
                            }

                            if (! empty($email)) {
                                $personData['emails'] = [
                                    ['value' => $email, 'label' => 'work'],
                                ];
                            }

                            $person = $personRepository->create($personData);
                            $personId = $person->id;

                            if (! empty($phoneKey)) {
                                $phoneToPersonId[$phoneKey] = $personId;
                            }
                            if (! empty($emailKey)) {
                                $emailToPersonId[$emailKey] = $personId;
                            }
                        }

                        // O(1) in-memory check for active duplicates in current pipeline
                        if (isset($activePersonIdsInPipeline[$personId])) {
                            $skippedCount++;

                            continue;
                        }

                        // Mark person as having active lead in this pipeline
                        $activePersonIdsInPipeline[$personId] = true;

                        Event::dispatch('lead.create.before');

                        $employmentTypeOptionId = $mapOccupation($occupationRaw);
                        $monthlyIncomeOptionId = $mapIncome($monthlyIncomeRaw);

                        $leadData = [
                            'title' => $name ?: 'Customer',
                            'entity_type' => 'leads',
                            'lead_pipeline_id' => $pipeline->id,
                            'lead_pipeline_stage_id' => $stage->id,
                            'lead_type_id' => $leadTypeId,
                            'lead_source_id' => $uploadSourceId,
                            'import_batch_id' => $batch->id,
                            'person_id' => $personId,
                            'user_id' => null,
                            'status' => 1,
                            'city_pincode' => $location,
                            'description' => 'Imported from Excel spreadsheet on '.Carbon::now()->toFormattedDateString().($location ? " (Location: {$location})" : ''),
                        ];

                        if ($employmentTypeOptionId) {
                            $leadData['employment_type'] = $employmentTypeOptionId;
                        }

                        if ($monthlyIncomeOptionId) {
                            $leadData['monthly_income_range'] = $monthlyIncomeOptionId;
                        }

                        if ($contactCode) {
                            if ($isPartner) {
                                $leadData['existing_partner_id'] = $contactCode;
                            } else {
                                $leadData['existing_customer_id'] = $contactCode;
                            }
                        }

                        $lead = $leadRepository->create($leadData);

                        Event::dispatch('lead.create.after', $lead);

                        $createdCount++;
                    }

                    DB::commit();

                    // Periodically update batch counts in DB for live progress visibility
                    $batch->update([
                        'created_count' => $createdCount,
                        'skipped_count' => $skippedCount,
                        'total_records' => $createdCount,
                    ]);
                } catch (\Throwable $e) {
                    DB::rollBack();
                    Log::error('Error processing lead import chunk: '.$e->getMessage(), [
                        'batch_id' => $batch->id,
                        'exception' => $e,
                    ]);
                }
            }

            // Mark batch completed
            $batch->update([
                'status' => 'completed',
                'created_count' => $createdCount,
                'skipped_count' => $skippedCount,
                'total_records' => $createdCount,
            ]);

            // Notify user via in-app notification & banner
            CrmNotificationService::notifyLeadImportCompleted(
                $this->userId,
                $batch->id,
                $batch->file_name,
                $createdCount,
                $skippedCount
            );

            // Clean up temporary spreadsheet file
            Storage::disk('local')->delete($this->relativeFilePath);
        } catch (\Throwable $e) {
            Log::error('ProcessLeadImportJob error: '.$e->getMessage(), [
                'batch_id' => $batch->id,
                'file' => $this->relativeFilePath,
                'trace' => $e->getTraceAsString(),
            ]);

            $batch->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            CrmNotificationService::notifyLeadImportFailed(
                $this->userId,
                $batch->id,
                $batch->file_name,
                $e->getMessage()
            );

            // Clean up temporary file
            Storage::disk('local')->delete($this->relativeFilePath);
        }
    }
}
