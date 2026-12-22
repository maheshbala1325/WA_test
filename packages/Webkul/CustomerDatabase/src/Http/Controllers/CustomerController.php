<?php

namespace Webkul\CustomerDatabase\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Webkul\Admin\Http\Requests\MassDestroyRequest;
use Webkul\CustomerDatabase\DataGrids\CustomerDataGrid;
use Webkul\CustomerDatabase\Models\Customer;
use Webkul\CustomerDatabase\Repositories\CustomerRepository;

class CustomerController extends Controller
{
    public function __construct(protected CustomerRepository $customerRepository) {}

    /**
     * Display the customer database listing or return DataGrid JSON.
     */
    public function index(): View|JsonResponse
    {
        if (request()->ajax()) {
            return datagrid(CustomerDataGrid::class)->process();
        }

        return view('customer_database::admin.index');
    }

    /**
     * Store a newly created customer.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateCustomer($request);

        $customer = $this->customerRepository->create($validated);

        return response()->json([
            'data' => $customer,
            'message' => trans('customer_database::app.index.create-success'),
        ]);
    }

    /**
     * Return customer details for editing.
     */
    public function edit(int $id): JsonResponse
    {
        $customer = $this->customerRepository->findOrFail($id);

        return response()->json([
            'data' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'mobile_number' => $customer->mobile_number,
                'location' => $customer->location,
                'address' => $customer->address,
                'last_visit' => $customer->last_visit
                    ? $customer->last_visit->format('Y-m-d\TH:i')
                    : '',
            ],
        ]);
    }

    /**
     * Update an existing customer.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $this->customerRepository->findOrFail($id);

        $validated = $this->validateCustomer($request);

        $customer = $this->customerRepository->update($validated, $id);

        return response()->json([
            'data' => $customer,
            'message' => trans('customer_database::app.index.update-success'),
        ]);
    }

    /**
     * Delete a single customer.
     */
    public function destroy(int $id): JsonResponse
    {
        $this->customerRepository->findOrFail($id);

        $this->customerRepository->delete($id);

        return response()->json([
            'message' => trans('customer_database::app.index.delete-success'),
        ]);
    }

    /**
     * Delete multiple selected customers.
     */
    public function massDestroy(MassDestroyRequest $request): JsonResponse
    {
        $indices = $request->input('indices', []);

        foreach ($indices as $id) {
            if ($customer = $this->customerRepository->find($id)) {
                $customer->delete();
            }
        }

        return response()->json([
            'message' => trans('customer_database::app.index.mass-delete-success'),
        ]);
    }

    /**
     * Download sample CSV template for customer bulk import.
     */
    public function downloadSample(): StreamedResponse
    {
        $headers = ['Name', 'Mobile Number', 'Location', 'Address'];
        $exampleRow = ['Priya Sharma', '9876543210', 'Tenkasi', '14, Gandhi Street, Tenkasi'];

        $callback = function () use ($headers, $exampleRow) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            fputcsv($file, $exampleRow);
            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="customers_sample_template.csv"',
        ]);
    }

    /**
     * Import customers from an uploaded Excel or CSV file.
     */
    public function import(Request $request): JsonResponse
    {
        if (! bouncer()->hasPermission('customer_database.create')) {
            return response()->json([
                'message' => trans('admin::app.common.access-denied'),
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'max:20480'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['xlsx', 'xls', 'csv', 'txt'], true)) {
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
            $rows = $this->parseSpreadsheetRows($file, $extension, $readerType);

            if (empty($rows)) {
                return response()->json([
                    'message' => 'The uploaded file is empty.',
                ], 422);
            }

            $columns = $this->detectImportColumns($rows);

            $missingHeaders = [];
            if ($columns['name'] === null) {
                $missingHeaders[] = 'Name';
            }
            if ($columns['mobile_number'] === null) {
                $missingHeaders[] = 'Mobile Number';
            }
            if ($columns['location'] === null) {
                $missingHeaders[] = 'Location';
            }
            if ($columns['address'] === null) {
                $missingHeaders[] = 'Address';
            }

            if (! empty($missingHeaders)) {
                return response()->json([
                    'message' => 'Missing required column header(s): '.implode(', ', $missingHeaders).'. Required columns are Name, Mobile Number, Location, Address.',
                ], 422);
            }

            $existingCustomersByKey = [];
            Customer::query()
                ->select(['id', 'name', 'mobile_number'])
                ->whereNotNull('mobile_number')
                ->where('mobile_number', '!=', '')
                ->orderBy('id')
                ->chunkById(1000, function ($customers) use (&$existingCustomersByKey) {
                    foreach ($customers as $customer) {
                        $dedupeKey = $this->mobileDedupeKey((string) $customer->mobile_number);

                        if ($dedupeKey !== '' && ! isset($existingCustomersByKey[$dedupeKey])) {
                            $existingCustomersByKey[$dedupeKey] = [
                                'id' => $customer->id,
                                'name' => $customer->name,
                                'mobile_number' => $customer->mobile_number,
                            ];
                        }
                    }
                });

            $headerRowIndex = $columns['header_row_index'];
            $dataRows = array_slice($rows, $headerRowIndex + 1, null, true);

            $createdCount = 0;
            $skipped = [];
            $seenInFile = [];

            foreach ($dataRows as $rowIndex => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $name = trim((string) ($row[$columns['name']] ?? ''));
                $rawMobile = trim((string) ($row[$columns['mobile_number']] ?? ''));
                $location = trim((string) ($row[$columns['location']] ?? ''));
                $address = trim((string) ($row[$columns['address']] ?? ''));

                if ($name === '' && $rawMobile === '' && $location === '' && $address === '') {
                    continue;
                }

                $excelRowNumber = (int) $rowIndex + 1;
                $missingFields = [];

                if ($name === '') {
                    $missingFields[] = 'Name';
                }
                if ($rawMobile === '') {
                    $missingFields[] = 'Mobile Number';
                }
                if ($location === '') {
                    $missingFields[] = 'Location';
                }
                if ($address === '') {
                    $missingFields[] = 'Address';
                }

                if (! empty($missingFields)) {
                    $skipped[] = [
                        'row' => $excelRowNumber,
                        'name' => $name ?: '-',
                        'mobile_number' => $rawMobile ?: '-',
                        'location' => $location ?: '-',
                        'address' => $address ?: '-',
                        'reason' => 'Missing mandatory field(s): '.implode(', ', $missingFields),
                    ];

                    continue;
                }

                $normalizedMobile = $this->normalizeTenDigitMobile($rawMobile);

                if ($normalizedMobile === null) {
                    $skipped[] = [
                        'row' => $excelRowNumber,
                        'name' => $name,
                        'mobile_number' => $rawMobile,
                        'location' => $location,
                        'address' => $address,
                        'reason' => 'Invalid mobile number (must be 10 digits after stripping 91/0)',
                    ];

                    continue;
                }

                $dedupeKey = $normalizedMobile;

                if (isset($existingCustomersByKey[$dedupeKey])) {
                    $existing = $existingCustomersByKey[$dedupeKey];
                    $skipped[] = [
                        'row' => $excelRowNumber,
                        'name' => $name,
                        'mobile_number' => $rawMobile,
                        'location' => $location,
                        'address' => $address,
                        'reason' => "Duplicate mobile number (already exists: {$existing['name']})",
                    ];

                    continue;
                }

                if (isset($seenInFile[$dedupeKey])) {
                    $skipped[] = [
                        'row' => $excelRowNumber,
                        'name' => $name,
                        'mobile_number' => $rawMobile,
                        'location' => $location,
                        'address' => $address,
                        'reason' => "Duplicate mobile number in file (row {$seenInFile[$dedupeKey]})",
                    ];

                    continue;
                }

                $this->customerRepository->create([
                    'name' => $name,
                    'mobile_number' => $normalizedMobile,
                    'location' => $location,
                    'address' => $address,
                    'last_visit' => null,
                ]);

                $seenInFile[$dedupeKey] = $excelRowNumber;
                $createdCount++;
            }

            return response()->json([
                'success' => true,
                'total' => $createdCount + count($skipped),
                'created_count' => $createdCount,
                'skipped_count' => count($skipped),
                'skipped' => $skipped,
                'message' => count($skipped) > 0
                    ? "Import completed: {$createdCount} customer(s) imported, ".count($skipped).' skipped.'
                    : "Successfully imported {$createdCount} customer(s).",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Import failed: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validate and normalize customer input.
     */
    protected function validateCustomer(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile_number' => ['required', 'string', 'max:32'],
            'location' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:1000'],
            'last_visit' => ['nullable', 'date'],
        ]);

        $normalizedMobile = $this->normalizeTenDigitMobile((string) $validated['mobile_number']);

        if ($normalizedMobile === null) {
            throw ValidationException::withMessages([
                'mobile_number' => ['The mobile number must be a valid 10-digit number (leading 91 or 0 is automatically stripped).'],
            ]);
        }

        $validated['name'] = trim($validated['name']);
        $validated['mobile_number'] = $normalizedMobile;
        $validated['location'] = trim($validated['location']);
        $validated['address'] = trim($validated['address']);
        $validated['last_visit'] = filled($validated['last_visit'] ?? null)
            ? Carbon::parse($validated['last_visit'])->format('Y-m-d H:i:s')
            : null;

        return $validated;
    }

    /**
     * Parse rows from Excel or CSV file.
     */
    protected function parseSpreadsheetRows($file, string $extension, ?string $readerType): array
    {
        try {
            $sheets = Excel::toArray(new \stdClass, $file, null, $readerType);

            return $sheets[0] ?? [];
        } catch (\Throwable $excelException) {
            if (! in_array($extension, ['csv', 'txt'], true)) {
                throw $excelException;
            }

            $rows = [];

            if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
                while (($data = fgetcsv($handle)) !== false) {
                    $rows[] = $data;
                }

                fclose($handle);
            }

            return $rows;
        }
    }

    /**
     * Locate required header column indices in the uploaded spreadsheet.
     */
    protected function detectImportColumns(array $rows): array
    {
        $columns = [
            'header_row_index' => 0,
            'name' => null,
            'mobile_number' => null,
            'location' => null,
            'address' => null,
        ];

        foreach ($rows as $rowIndex => $row) {
            if (! is_array($row)) {
                continue;
            }

            $candidate = [
                'header_row_index' => (int) $rowIndex,
                'name' => null,
                'mobile_number' => null,
                'location' => null,
                'address' => null,
            ];

            foreach ($row as $colIndex => $cell) {
                $cellVal = str_replace("\xEF\xBB\xBF", '', (string) $cell);
                $cellVal = strtolower(trim($cellVal));
                $cellVal = preg_replace('/\s+/', ' ', $cellVal);

                if (in_array($cellVal, ['name', 'customer name', 'full name', 'person name'], true)) {
                    $candidate['name'] = $colIndex;
                } elseif (in_array($cellVal, ['mobile number', 'mobile_number', 'mobile', 'phone', 'phone number', 'contact number', 'contact_number', 'whatsapp'], true)) {
                    $candidate['mobile_number'] = $colIndex;
                } elseif (in_array($cellVal, ['location', 'city', 'place', 'town'], true)) {
                    $candidate['location'] = $colIndex;
                } elseif (in_array($cellVal, ['address', 'full address', 'street address'], true)) {
                    $candidate['address'] = $colIndex;
                }
            }

            $matchedCount = count(array_filter([
                $candidate['name'],
                $candidate['mobile_number'],
                $candidate['location'],
                $candidate['address'],
            ], fn ($v) => $v !== null));

            if ($matchedCount >= 2) {
                $columns = $candidate;

                if ($matchedCount === 4) {
                    break;
                }
            }
        }

        return $columns;
    }

    /**
     * Strip non-digits and leading 0 / 91 prefixes, returning an exact 10-digit mobile number or null.
     */
    protected function normalizeTenDigitMobile(string $rawMobile): ?string
    {
        $digits = ltrim((string) preg_replace('/\D/', '', $rawMobile), '0');

        if (strlen($digits) > 10 && str_starts_with($digits, '91')) {
            $digits = ltrim(substr($digits, 2), '0');
        }

        if (strlen($digits) !== 10) {
            return null;
        }

        return $digits;
    }

    /**
     * Normalize mobile number to a comparable deduplication key (10-digit normalized when possible).
     */
    protected function mobileDedupeKey(string $rawMobile): string
    {
        $normalized = $this->normalizeTenDigitMobile($rawMobile);

        if ($normalized !== null) {
            return $normalized;
        }

        $digits = preg_replace('/\D/', '', $rawMobile);

        if ($digits === '') {
            return '';
        }

        return strlen($digits) >= 10 ? substr($digits, -10) : $digits;
    }

    /**
     * Global Mega Search endpoint for customers.
     */
    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('query', ''));
        if (mb_strlen($query) < 2) {
            return response()->json(['data' => []]);
        }

        $like = '%'.addcslashes($query, '%_\\').'%';

        $customers = Customer::query()
            ->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('mobile_number', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhere('address', 'like', $like);
            })
            ->orderByDesc('id')
            ->limit(10)
            ->get(['id', 'name', 'mobile_number', 'location', 'address', 'last_visit']);

        return response()->json([
            'data' => $customers->map(fn (Customer $c) => [
                'id'            => $c->id,
                'name'          => $c->name,
                'mobile_number' => $c->mobile_number,
                'location'      => $c->location,
                'address'       => $c->address,
                'last_visit'    => $c->last_visit?->format('Y-m-d H:i'),
            ])->values(),
        ]);
    }
}
