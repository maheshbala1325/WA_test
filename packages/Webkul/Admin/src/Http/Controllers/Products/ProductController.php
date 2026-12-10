<?php

namespace Webkul\Admin\Http\Controllers\Products;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Webkul\Admin\DataGrids\Product\ProductDataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Http\Requests\AttributeForm;
use Webkul\Admin\Http\Requests\MassDestroyRequest;
use Webkul\Admin\Http\Resources\ProductResource;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Product\Services\AuuraSchemeService;

class ProductController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(protected ProductRepository $productRepository)
    {
        request()->request->add(['entity_type' => 'products']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(ProductDataGrid::class)->process();
        }

        return view('admin::products.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('admin::products.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AttributeForm $request)
    {
        Event::dispatch('product.create.before');

        $product = $this->productRepository->create($request->all());

        Event::dispatch('product.create.after', $product);

        if (request()->ajax()) {
            return response()->json([
                'data' => $product,
                'message' => trans('admin::app.products.index.create-success'),
            ]);
        }

        session()->flash('success', trans('admin::app.products.index.create-success'));

        return redirect()->route('admin.products.index');
    }

    /**
     * Show the form for viewing the specified resource.
     */
    public function view(int|string $id): View
    {
        $product = is_numeric($id)
            ? $this->productRepository->find($id)
            : $this->productRepository->findOneWhere(['auura_scheme_id' => $id]);

        if (! $product) {
            $product = $this->productRepository->findOrFail((int) $id);
        }

        $schemeDetails = null;
        if (! empty($product->auura_scheme_id)) {
            $schemeDetails = app(AuuraSchemeService::class)->getSchemeFullDetails($product->auura_scheme_id);
        }

        $assignedLeads = DB::table('lead_products')
            ->join('leads', 'lead_products.lead_id', '=', 'leads.id')
            ->leftJoin('persons', 'leads.person_id', '=', 'persons.id')
            ->leftJoin('lead_pipeline_stages', 'leads.lead_pipeline_stage_id', '=', 'lead_pipeline_stages.id')
            ->where('lead_products.product_id', $product->id)
            ->select(
                'leads.id as lead_id',
                'leads.title as lead_title',
                'persons.name as person_name',
                'persons.emails',
                'persons.contact_numbers',
                'lead_pipeline_stages.name as stage_name',
                'lead_pipeline_stages.code as stage_code',
                'lead_products.auura_assignment_id',
                'lead_products.created_at'
            )
            ->orderByDesc('lead_products.id')
            ->get();

        return view('admin::products.view', compact('product', 'schemeDetails', 'assignedLeads'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id): View|JsonResponse
    {
        $product = $this->productRepository->findOrFail($id);

        $inventories = $product->inventories()
            ->with('location')
            ->get()
            ->map(function ($inventory) {
                return [
                    'id' => $inventory->id,
                    'name' => $inventory->location->name,
                    'warehouse_id' => $inventory->warehouse_id,
                    'warehouse_location_id' => $inventory->warehouse_location_id,
                    'in_stock' => $inventory->in_stock,
                    'allocated' => $inventory->allocated,
                ];
            });

        return view('admin::products.edit', compact('product', 'inventories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AttributeForm $request, int $id)
    {
        Event::dispatch('product.update.before', $id);

        $product = $this->productRepository->update($request->all(), $id);

        Event::dispatch('product.update.after', $product);

        if (request()->ajax()) {
            return response()->json([
                'message' => trans('admin::app.products.index.update-success'),
            ]);
        }

        session()->flash('success', trans('admin::app.products.index.update-success'));

        return redirect()->route('admin.products.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function storeInventories(int $id, ?int $warehouseId = null): JsonResponse
    {
        $this->validate(request(), [
            'inventories' => 'array',
            'inventories.*.warehouse_location_id' => 'required',
            'inventories.*.warehouse_id' => 'required',
            'inventories.*.in_stock' => 'required|integer|min:0',
            'inventories.*.allocated' => 'required|integer|min:0',
        ]);

        $product = $this->productRepository->findOrFail($id);

        Event::dispatch('product.update.before', $id);

        $this->productRepository->saveInventories(request()->all(), $id, $warehouseId);

        Event::dispatch('product.update.after', $product);

        return new JsonResponse([
            'message' => trans('admin::app.products.index.update-success'),
        ], 200);
    }

    /**
     * Search product results
     */
    public function search(): JsonResource
    {
        $searchTerm = trim((string) request()->input('query', ''));
        $limit = (int) request()->input('limit', 5);

        // Check pipeline or lead context: Chit schemes are exclusive to Chits pipeline
        $pipelineId = request()->input('pipeline_id');
        $leadId = request()->input('lead_id');

        $pipeline = null;
        if (! empty($leadId)) {
            $lead = DB::table('leads')->where('id', $leadId)->first();
            if ($lead && $lead->lead_pipeline_id) {
                $pipeline = DB::table('lead_pipelines')->where('id', $lead->lead_pipeline_id)->first();
            }
        }

        if (! $pipeline && ! empty($pipelineId)) {
            $pipeline = DB::table('lead_pipelines')->where('id', $pipelineId)->first();
        }

        if ($pipeline) {
            $pipelineName = strtolower($pipeline->name ?? '');
            $isChitPipeline = str_contains($pipelineName, 'chit') || $pipelineName === 'default pipeline' || $pipelineName === 'default';

            if (! $isChitPipeline) {
                // There are no specific schemes for non-chit pipelines (Loans, Insurance, etc.).
                // Stop the Chit scheme GraphQL call and return empty collection.
                $emptyPaginator = new LengthAwarePaginator(
                    collect([]),
                    0,
                    $limit,
                    1,
                    ['path' => request()->url(), 'query' => request()->query()]
                );

                return ProductResource::collection($emptyPaginator);
            }
        }

        // Auto-sync active schemes from Auura GraphQL if empty or if requested (strictly for Chit schemes)
        if (request()->boolean('sync') || DB::table('products')->count() === 0) {
            try {
                app(AuuraSchemeService::class)->fetchActiveSchemes();
            } catch (\Throwable $e) {
                // Log and continue with local products
            }
        }

        $excludedIds = request()->input('exclude_ids', []);
        if (is_string($excludedIds)) {
            $excludedIds = array_filter(array_map('trim', explode(',', $excludedIds)));
        }

        $query = $this->productRepository->scopeQuery(function ($model) use ($searchTerm, $excludedIds) {
            $q = $model->newQuery();

            if (Schema::hasColumn('products', 'status')) {
                $q->where('products.status', 'ACTIVE');
            }

            $q->whereNotNull('products.auura_scheme_id');

            if (! empty($searchTerm)) {
                $cleanNumber = preg_replace('/[^\d.]/', '', $searchTerm);

                $q->where(function ($sub) use ($searchTerm, $cleanNumber) {
                    $sub->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('partner_name', 'like', "%{$searchTerm}%")
                        ->orWhere('chit_type', 'like', "%{$searchTerm}%")
                        ->orWhere('auction_method', 'like', "%{$searchTerm}%")
                        ->orWhere('auura_scheme_id', 'like', "%{$searchTerm}%");

                    if (! empty($cleanNumber) && is_numeric($cleanNumber)) {
                        $sub->orWhere('chit_value', 'like', "%{$cleanNumber}%");
                    }
                });
            }

            if (! empty($excludedIds)) {
                $q->whereNotIn('products.id', (array) $excludedIds);
            }

            return $q->orderBy('created_at', 'desc');
        });

        $paginator = $query->paginate($limit);

        return ProductResource::collection($paginator);
    }

    /**
     * Returns product inventories grouped by warehouse.
     */
    public function warehouses(int $id): JsonResponse
    {
        $warehouses = $this->productRepository->getInventoriesGroupedByWarehouse($id);

        return response()->json(array_values($warehouses));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $product = $this->productRepository->findOrFail($id);

        try {
            Event::dispatch('settings.products.delete.before', $id);

            $product->delete($id);

            Event::dispatch('settings.products.delete.after', $id);

            return new JsonResponse([
                'message' => trans('admin::app.products.index.delete-success'),
            ], 200);
        } catch (\Exception $exception) {
            return new JsonResponse([
                'message' => trans('admin::app.products.index.delete-failed'),
            ], 400);
        }
    }

    /**
     * Mass Delete the specified resources.
     */
    public function massDestroy(MassDestroyRequest $massDestroyRequest): JsonResponse
    {
        $indices = $massDestroyRequest->input('indices');

        foreach ($indices as $index) {
            Event::dispatch('product.delete.before', $index);

            $this->productRepository->delete($index);

            Event::dispatch('product.delete.after', $index);
        }

        return new JsonResponse([
            'message' => trans('admin::app.products.index.delete-success'),
        ]);
    }

    /**
     * Execute GraphQL query securely through AuuraSchemeService.
     */
    public function graphql(Request $request, AuuraSchemeService $schemeService): JsonResponse
    {
        $query = $request->input('query');
        $variables = $request->input('variables', []);

        $result = $schemeService->fetchActiveSchemes($query, $variables);

        return response()->json($result, $result['success'] ? 200 : ($result['status'] ?? 400));
    }

    /**
     * Return active schemes directly from Auura GraphQL.
     */
    public function activeSchemes(Request $request, AuuraSchemeService $schemeService): JsonResponse
    {
        return $this->graphql($request, $schemeService);
    }

    /**
     * Backward-compatible sync action.
     */
    public function syncAuura(Request $request, AuuraSchemeService $schemeService): JsonResponse
    {
        return $this->graphql($request, $schemeService);
    }
}
