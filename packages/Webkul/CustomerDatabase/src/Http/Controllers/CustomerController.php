<?php

namespace Webkul\CustomerDatabase\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Webkul\Admin\Http\Requests\MassDestroyRequest;
use Webkul\CustomerDatabase\DataGrids\CustomerDataGrid;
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
     * Validate and normalize customer input.
     */
    protected function validateCustomer(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile_number' => ['required', 'string', 'max:32'],
            'location' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'last_visit' => ['nullable', 'date'],
        ]);

        $validated['location'] = filled($validated['location'] ?? null)
            ? trim($validated['location'])
            : null;
        $validated['address'] = filled($validated['address'] ?? null)
            ? trim($validated['address'])
            : null;
        $validated['last_visit'] = filled($validated['last_visit'] ?? null)
            ? Carbon::parse($validated['last_visit'])->format('Y-m-d H:i:s')
            : null;

        return $validated;
    }
}
