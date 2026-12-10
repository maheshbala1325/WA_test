<?php

namespace Webkul\Admin\Http\Controllers\Contact\Persons;

use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Webkul\Admin\DataGrids\Contact\PersonDataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Http\Requests\AttributeForm;
use Webkul\Admin\Http\Requests\MassDestroyRequest;
use Webkul\Admin\Http\Requests\MassUpdateRequest;
use Webkul\Admin\Http\Resources\PersonResource;
use Webkul\Admin\Services\CrmNotificationService;
use Webkul\Attribute\Models\Attribute;
use Webkul\Contact\Repositories\PersonRepository;
use Webkul\Lead\Repositories\LeadRepository;

class PersonController extends Controller
{
    /**
     * Create a new class instance.
     *
     * @return void
     */
    public function __construct(
        protected PersonRepository $personRepository,
        protected LeadRepository $leadRepository
    ) {
        request()->request->add(['entity_type' => 'persons']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(PersonDataGrid::class)->process();
        }

        return view('admin::contacts.persons.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('admin::contacts.persons.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AttributeForm $request): RedirectResponse
    {
        Event::dispatch('contacts.person.create.before');

        $person = $this->personRepository->create($request->all());

        Event::dispatch('contacts.person.create.after', $person);

        session()->flash('success', trans('admin::app.contacts.persons.index.create-success'));

        return redirect()->route('admin.contacts.persons.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(int $id): View
    {
        $person = $this->personRepository->findOrFail($id);

        return view('admin::contacts.persons.view', compact('person'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id): View
    {
        $person = $this->personRepository->findOrFail($id);

        return view('admin::contacts.persons.edit', compact('person'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AttributeForm $request, int $id): RedirectResponse
    {
        $person = $this->personRepository->findOrFail($id);

        $this->preventUnauthorizedAccess($person->user_id);

        Event::dispatch('contacts.person.update.before', $id);

        $person = $this->personRepository->update($request->all(), $id);

        Event::dispatch('contacts.person.update.after', $person);

        session()->flash('success', trans('admin::app.contacts.persons.index.update-success'));

        return redirect()->route('admin.contacts.persons.index');
    }

    /**
     * Search person to use in autocomplete.
     */
    public function search(): JsonResource
    {
        $query = request('query');

        if ($query) {
            $clean = preg_replace('/\D/', '', (string) $query);
            $phone10 = strlen($clean) >= 10 ? substr($clean, -10) : $clean;

            $persons = $this->personRepository->scopeQuery(function ($q) use ($query, $phone10) {
                return $q->where(function ($subQ) use ($query, $phone10) {
                    $subQ->where('name', 'like', "%{$query}%")
                        ->orWhere('emails', 'like', "%{$query}%")
                        ->orWhere('contact_numbers', 'like', "%{$query}%")
                        ->orWhere('contact_code', 'like', "%{$query}%");

                    if (! empty($phone10)) {
                        $subQ->orWhere('contact_numbers', 'like', "%{$phone10}%");
                    }

                    if (preg_match('/^CUSTOMER_(\d+)$/i', (string) $query, $m)) {
                        $subQ->orWhere('contact_code', 'like', "%C_{$m[1]}%");
                    } elseif (preg_match('/^C_(\d+)$/i', (string) $query, $m)) {
                        $subQ->orWhere('contact_code', 'like', "%CUSTOMER_{$m[1]}%");
                    } elseif (preg_match('/^PARTNER_(\d+)$/i', (string) $query, $m)) {
                        $subQ->orWhere('contact_code', 'like', "%P_{$m[1]}%");
                    } elseif (preg_match('/^P_(\d+)$/i', (string) $query, $m)) {
                        $subQ->orWhere('contact_code', 'like', "%PARTNER_{$m[1]}%");
                    }

                    if (ctype_digit((string) $query)) {
                        $subQ->orWhere('id', (int) $query);
                    }
                });
            })->all();
        } else {
            $persons = $this->personRepository->all();
        }

        return PersonResource::collection($persons);
    }

    /**
     * Get summary of leads linked to a person.
     */
    public function leadsSummary(int $id): JsonResponse
    {
        $person = $this->personRepository->findOrFail($id);

        $this->preventUnauthorizedAccess($person->user_id);

        $leads = $person->leads()->with(['pipeline', 'stage'])->get();

        $currentUser = auth()->guard('user')->user();
        $canCascadeDelete = $currentUser?->role?->permission_type === 'all'
            || bouncer()->hasPermission('contacts.persons.delete');

        return response()->json([
            'person' => [
                'id' => $person->id,
                'name' => $person->name,
                'contact_code' => $person->contact_code,
            ],
            'leads_count' => $leads->count(),
            'can_cascade_delete' => $canCascadeDelete,
            'leads' => $leads->map(function ($lead) {
                return [
                    'id' => $lead->id,
                    'title' => $lead->title,
                    'lead_value' => (float) $lead->lead_value,
                    'formatted_lead_value' => core()->formatBasePrice($lead->lead_value, 2),
                    'pipeline' => [
                        'id' => $lead->pipeline?->id,
                        'name' => $lead->pipeline?->name ?? 'Default Pipeline',
                    ],
                    'stage' => [
                        'id' => $lead->stage?->id,
                        'name' => $lead->stage?->name ?? 'Stage',
                        'code' => $lead->stage?->code ?? 'lead',
                    ],
                ];
            }),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $person = $this->personRepository->findOrFail($id);

        $this->preventUnauthorizedAccess($person->user_id);

        $leadsCount = $person->leads()->count();

        if ($leadsCount > 0) {
            $cascadeLeads = request()->boolean('cascade_leads');

            if (! $cascadeLeads) {
                return response()->json([
                    'message' => trans('admin::app.contacts.persons.index.delete-failed'),
                    'leads_count' => $leadsCount,
                ], 400);
            }

            $currentUser = auth()->guard('user')->user();
            $canCascadeDelete = $currentUser?->role?->permission_type === 'all'
                || bouncer()->hasPermission('contacts.persons.delete');

            if (! $canCascadeDelete) {
                return response()->json([
                    'message' => trans('admin::app.contacts.persons.index.admin-only-warning'),
                ], 403);
            }

            try {
                DB::transaction(function () use ($person) {
                    foreach ($person->leads as $lead) {
                        $this->leadRepository->delete($lead->id);
                    }

                    Event::dispatch('contacts.person.delete.before', $person);

                    $person->delete();

                    Event::dispatch('contacts.person.delete.after', $person);
                });

                return response()->json([
                    'message' => trans('admin::app.contacts.persons.index.delete-with-leads-success', ['count' => $leadsCount]),
                ], 200);
            } catch (Exception $exception) {
                return response()->json([
                    'message' => trans('admin::app.contacts.persons.index.delete-failed'),
                ], 400);
            }
        }

        try {
            Event::dispatch('contacts.person.delete.before', $person);

            $person->delete();

            Event::dispatch('contacts.person.delete.after', $person);

            return response()->json([
                'message' => trans('admin::app.contacts.persons.index.delete-success'),
            ], 200);

        } catch (Exception $exception) {
            return response()->json([
                'message' => trans('admin::app.contacts.persons.index.delete-failed'),
            ], 400);
        }
    }

    /**
     * Mass destroy the specified resources from storage.
     */
    public function massDestroy(MassDestroyRequest $request): JsonResponse
    {
        try {
            $rawIndices = (array) $request->input('indices', []);

            if (empty($rawIndices)) {
                return response()->json([
                    'message' => trans('admin::app.contacts.persons.index.no-selection'),
                ], 400);
            }

            $allRequestedPersons = $this->personRepository->findWhereIn('id', $rawIndices);

            $persons = $this->filterAuthorizedRecords($allRequestedPersons);
            $unauthorizedCount = $allRequestedPersons->count() - $persons->count();

            $cascadeLeads = request()->boolean('cascade_leads');
            $deletedCount = 0;
            $blockedCount = 0;

            foreach ($persons as $person) {
                $leadsCount = $person->leads()->count();

                if ($leadsCount > 0 && ! $cascadeLeads) {
                    $blockedCount++;

                    continue;
                }

                DB::transaction(function () use ($person) {
                    foreach ($person->leads as $lead) {
                        $this->leadRepository->delete($lead->id);
                    }

                    Event::dispatch('contact.person.delete.before', $person);

                    $this->personRepository->delete($person->id);

                    Event::dispatch('contact.person.delete.after', $person);
                });

                $deletedCount++;
            }

            $statusCode = 200;

            switch (true) {
                case $deletedCount > 0 && $blockedCount === 0 && $unauthorizedCount === 0:
                    $message = trans('admin::app.contacts.persons.index.all-delete-success');

                    break;

                case $deletedCount > 0 && ($blockedCount > 0 || $unauthorizedCount > 0):
                    if ($blockedCount > 0 && $unauthorizedCount === 0) {
                        $message = trans('admin::app.contacts.persons.index.partial-delete-warning');
                    } else {
                        $message = trans('admin::app.contacts.persons.index.partial-delete-unauthorized-warning');
                    }

                    break;

                case $deletedCount === 0 && $blockedCount > 0:
                    $message = trans('admin::app.contacts.persons.index.none-delete-warning');

                    $statusCode = 400;

                    break;

                case $deletedCount === 0 && $unauthorizedCount > 0:
                    $message = trans('admin::app.contacts.persons.index.unauthorized-delete-warning');

                    $statusCode = 403;

                    break;

                default:
                    $message = trans('admin::app.contacts.persons.index.no-selection');

                    $statusCode = 400;

                    break;
            }

            return response()->json(['message' => $message], $statusCode);
        } catch (Exception $exception) {
            return response()->json([
                'message' => trans('admin::app.contacts.persons.index.delete-failed'),
            ], 400);
        }
    }

    /**
     * Mass assign the specified contacts to a partner/agent.
     */
    public function massAssign(MassUpdateRequest $request): JsonResponse
    {
        $indices = (array) $request->input('indices');
        $newUserId = (int) $request->input('value');

        if (! $newUserId) {
            return response()->json([
                'message' => trans('admin::app.contacts.persons.index.update-failed'),
            ], 400);
        }

        // Validate that target user exists and the current authenticated user has authority to assign to this user
        $authorizedUserIds = bouncer()->getAuthorizedUserIds();
        if ($authorizedUserIds !== null && ! in_array($newUserId, $authorizedUserIds)) {
            return response()->json([
                'message' => 'Unauthorized user selection.',
            ], 403);
        }

        try {
            $assignedCount = 0;
            $chunks = array_chunk($indices, 100);
            $now = now();

            foreach ($chunks as $chunk) {
                $persons = $this->personRepository->findWhereIn('id', $chunk);

                if ($authorizedUserIds !== null) {
                    $persons = $persons->filter(function ($person) use ($authorizedUserIds) {
                        return is_null($person->user_id) || in_array($person->user_id, $authorizedUserIds);
                    })->values();
                }

                foreach ($persons as $person) {
                    Event::dispatch('contacts.person.update.before', $person->id);

                    $this->personRepository->update([
                        'entity_type' => 'persons',
                        'user_id' => $newUserId,
                        'assigned_at' => $now,
                    ], $person->id);

                    // Sync user_id to active leads of this person
                    foreach ($person->leads as $lead) {
                        if (in_array($lead->stage?->code, ['won', 'lost'], true)) {
                            continue;
                        }

                        $this->leadRepository->update([
                            'entity_id' => $lead->id,
                            'user_id' => $newUserId,
                            'suppress_individual_notifications' => true,
                        ], $lead->id);
                    }

                    Event::dispatch('contacts.person.update.after', $person);

                    $assignedCount++;
                }
            }

            if ($assignedCount > 0) {
                CrmNotificationService::notifyBulkContactsAssigned(
                    $newUserId,
                    $assignedCount,
                    auth()->guard('user')->user()
                );
            }

            return response()->json([
                'message' => $assignedCount === 1
                    ? '1 Contact assigned successfully.'
                    : "{$assignedCount} Contacts assigned successfully.",
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Mass assignment failed: '.$e->getMessage(),
            ], 400);
        }
    }

    /**
     * Download sample Excel/CSV template for contacts import.
     */
    public function downloadSample()
    {
        $headers = ['Name', 'Contact Number', 'Location', 'Type'];
        $exampleRow = ['Gayathri Thomas', '+91 9623826224', 'Palakkad', 'Customer'];

        $callback = function () use ($headers, $exampleRow) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            fputcsv($file, $exampleRow);
            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="contacts_sample_template.csv"',
        ]);
    }

    /**
     * Import contacts from Excel / CSV spreadsheet.
     */
    public function import(Request $request): JsonResponse
    {
        if (! bouncer()->hasPermission('contacts.persons.create')) {
            return response()->json([
                'message' => trans('admin::app.common.access-denied'),
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:20480',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['xlsx', 'xls', 'csv', 'txt'])) {
            return response()->json([
                'message' => 'Invalid file format. Please upload an Excel (.xlsx, .xls) or CSV file.',
            ], 422);
        }

        $readerType = match ($extension) {
            'xlsx' => \Maatwebsite\Excel\Excel::XLSX,
            'xls' => \Maatwebsite\Excel\Excel::XLS,
            'csv', 'txt' => \Maatwebsite\Excel\Excel::CSV,
            default => null,
        };

        try {
            $rows = [];

            try {
                $sheets = Excel::toArray(new \stdClass, $file, null, $readerType);
                $rows = $sheets[0] ?? [];
            } catch (Exception $excelException) {
                if (in_array($extension, ['csv', 'txt'])) {
                    if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
                        while (($data = fgetcsv($handle)) !== false) {
                            $rows[] = $data;
                        }
                        fclose($handle);
                    }
                } else {
                    throw $excelException;
                }
            }

            if (empty($rows)) {
                return response()->json([
                    'message' => 'The uploaded file is empty.',
                ], 422);
            }

            // Identify header columns
            $headerRowIndex = null;
            $colName = null;
            $colPhone = null;
            $colLocation = null;
            $colType = null;

            foreach ($rows as $rowIndex => $row) {
                if (! is_array($row)) {
                    continue;
                }

                foreach ($row as $colIndex => $cell) {
                    $cellVal = strtolower(trim((string) $cell));

                    if (in_array($cellVal, ['name', 'full name', 'person name', 'contact name', 'customer name'])) {
                        $colName = $colIndex;
                        $headerRowIndex = $rowIndex;
                    } elseif (in_array($cellVal, ['contact number', 'contact_number', 'mobile', 'mobile number', 'phone', 'phone number', 'cell', 'whatsapp'])) {
                        $colPhone = $colIndex;
                        $headerRowIndex = $rowIndex;
                    } elseif (in_array($cellVal, ['location', 'city', 'city_pincode', 'place', 'town', 'address'])) {
                        $colLocation = $colIndex;
                        $headerRowIndex = $rowIndex;
                    } elseif (in_array($cellVal, ['type', 'contact type', 'role', 'contact_role', 'category', 'user type'])) {
                        $colType = $colIndex;
                        $headerRowIndex = $rowIndex;
                    }
                }

                if ($colName !== null && $colPhone !== null) {
                    break;
                }
            }

            if ($colName === null || $colPhone === null) {
                return response()->json([
                    'message' => 'Could not detect required columns. Please ensure your file has "Name" and "Contact Number" headers.',
                ], 422);
            }

            $dataRows = array_slice($rows, $headerRowIndex + 1);

            // Fetch attributes for mapping
            $contactRoleAttr = Attribute::where('code', 'contact_role')->where('entity_type', 'persons')->with('options')->first();
            $customerOptionId = $contactRoleAttr?->options->firstWhere('name', 'Customer')?->id;
            $partnerOptionId = $contactRoleAttr?->options->firstWhere('name', 'Partner')?->id;

            $created = [];
            $skipped = [];
            $currentUserId = auth()->guard('user')->id();

            foreach ($dataRows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $rawName = trim((string) ($row[$colName] ?? ''));
                $rawPhone = trim((string) ($row[$colPhone] ?? ''));
                $rawLocation = $colLocation !== null ? trim((string) ($row[$colLocation] ?? '')) : '';
                $rawType = $colType !== null ? trim((string) ($row[$colType] ?? '')) : '';

                if (empty($rawName) && empty($rawPhone)) {
                    continue;
                }

                if (empty($rawName)) {
                    $rawName = 'Unknown Contact';
                }

                // Sanitize digits for duplicate check
                $digits = preg_replace('/[^\d]/', '', $rawPhone);
                if (strlen($digits) < 7) {
                    $skipped[] = [
                        'name' => $rawName,
                        'phone' => $rawPhone ?: 'Empty',
                        'reason' => 'Invalid phone number format',
                        'lead_id' => null,
                        'lead_title' => null,
                        'lead_stage' => null,
                        'lead_pipeline' => null,
                        'lead_agent' => null,
                        'updated_at' => null,
                    ];

                    continue;
                }

                $last10 = substr($digits, -10);

                // Check for existing person with this phone number
                $existingPerson = DB::table('persons')
                    ->where('contact_numbers', 'LIKE', '%'.$last10.'%')
                    ->first();

                if ($existingPerson) {
                    // Check for existing lead linked to this person or phone
                    $existingLead = DB::table('leads')
                        ->leftJoin('lead_pipeline_stages', 'leads.lead_pipeline_stage_id', '=', 'lead_pipeline_stages.id')
                        ->leftJoin('lead_pipelines', 'leads.lead_pipeline_id', '=', 'lead_pipelines.id')
                        ->leftJoin('users', 'leads.user_id', '=', 'users.id')
                        ->where('leads.person_id', $existingPerson->id)
                        ->select(
                            'leads.id',
                            'leads.title',
                            'leads.updated_at',
                            'lead_pipeline_stages.name as stage_name',
                            'lead_pipelines.name as pipeline_name',
                            'users.name as agent_name'
                        )
                        ->orderByDesc('leads.id')
                        ->first();

                    $skipped[] = [
                        'name' => $rawName,
                        'phone' => $rawPhone,
                        'reason' => 'Phone number already exists in CRM',
                        'existing_person_name' => $existingPerson->name,
                        'lead_id' => $existingLead?->id,
                        'lead_title' => $existingLead?->title,
                        'lead_stage' => $existingLead?->stage_name,
                        'lead_pipeline' => $existingLead?->pipeline_name,
                        'lead_agent' => $existingLead?->agent_name,
                        'updated_at' => $existingLead?->updated_at ? Carbon::parse($existingLead->updated_at)->format('d M Y, h:i A') : ($existingPerson->updated_at ? Carbon::parse($existingPerson->updated_at)->format('d M Y, h:i A') : null),
                    ];

                    continue;
                }

                // Determine Contact Role Option ID (leave null/blank if not explicitly Partner or Customer)
                $roleOptionId = null;
                if (! empty($rawType)) {
                    if (stripos($rawType, 'partner') !== false && $partnerOptionId) {
                        $roleOptionId = $partnerOptionId;
                    } elseif (stripos($rawType, 'customer') !== false && $customerOptionId) {
                        $roleOptionId = $customerOptionId;
                    }
                }

                // Prepare person payload (newly imported contacts start as Unassigned)
                $personData = [
                    'name' => $rawName,
                    'contact_numbers' => [
                        [
                            'label' => 'work',
                            'value' => $rawPhone,
                        ],
                    ],
                    'emails' => [],
                    'user_id' => null,
                    'assigned_at' => null,
                    'contact_role' => $roleOptionId,
                    'city_pincode' => $rawLocation,
                    'entity_type' => 'persons',
                ];

                $person = $this->personRepository->create($personData);

                $created[] = [
                    'id' => $person->id,
                    'name' => $person->name,
                    'phone' => $rawPhone,
                    'location' => $rawLocation,
                    'type' => $rawType,
                    'created_at' => now()->format('d M Y, h:i A'),
                ];
            }

            return response()->json([
                'success' => true,
                'total' => count($created) + count($skipped),
                'created_count' => count($created),
                'skipped_count' => count($skipped),
                'created' => $created,
                'skipped' => $skipped,
                'message' => count($skipped) > 0
                    ? 'Import completed: '.count($created).' contacts created, '.count($skipped).' duplicate/invalid skipped.'
                    : 'Successfully imported '.count($created).' contacts.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Import failed: '.$e->getMessage(),
            ], 500);
        }
    }
}
