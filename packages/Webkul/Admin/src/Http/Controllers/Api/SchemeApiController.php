<?php

namespace Webkul\Admin\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Product\Services\AuuraSchemeService;

class SchemeApiController extends Controller
{
    /**
     * Ingest or update schemes from Auura Application.
     */
    public function sync(Request $request): JsonResponse
    {
        $schemesData = $request->input('schemes');

        // Handle single object payload as well as array
        if (empty($schemesData)) {
            $singleScheme = $request->only([
                'auura_scheme_id',
                'name',
                'partner_name',
                'chit_value',
                'chit_type',
                'auction_method',
                'start_date',
                'max_ceiling_value',
                'min_ceiling_value',
                'description',
            ]);

            if (! empty($singleScheme['name'])) {
                $schemesData = [$singleScheme];
            }
        }

        if (empty($schemesData) || ! is_array($schemesData)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or empty schemes payload.',
            ], 422);
        }

        $now = now();
        $syncedCount = 0;

        foreach ($schemesData as $item) {
            if (empty($item['name'])) {
                continue;
            }

            $externalId = $item['auura_scheme_id'] ?? null;
            $name = trim($item['name']);

            $data = [
                'name' => $name,
                'partner_name' => $item['partner_name'] ?? null,
                'chit_value' => isset($item['chit_value']) ? (float) $item['chit_value'] : null,
                'chit_type' => $item['chit_type'] ?? null,
                'auction_method' => $item['auction_method'] ?? null,
                'start_date' => ! empty($item['start_date']) ? date('Y-m-d', strtotime($item['start_date'])) : null,
                'max_ceiling_value' => (! empty($item['max_ceiling_value']) && is_numeric($item['max_ceiling_value']) && (float) $item['max_ceiling_value'] > 0) ? (float) $item['max_ceiling_value'] : null,
                'min_ceiling_value' => (! empty($item['min_ceiling_value']) && is_numeric($item['min_ceiling_value']) && (float) $item['min_ceiling_value'] > 0) ? (float) $item['min_ceiling_value'] : null,
                'auura_scheme_id' => $externalId,
                'description' => $item['description'] ?? null,
                'price' => isset($item['chit_value']) ? (float) $item['chit_value'] : 0,
                'updated_at' => $now,
            ];

            // Match by external ID or Scheme Name
            $existing = null;
            if ($externalId) {
                $existing = DB::table('products')->where('auura_scheme_id', $externalId)->first();
            }

            if (! $existing) {
                $existing = DB::table('products')->where('name', $name)->first();
            }

            if ($existing) {
                DB::table('products')->where('id', $existing->id)->update($data);
            } else {
                $data['created_at'] = $now;
                DB::table('products')->insert($data);
            }

            $syncedCount++;
        }

        return response()->json([
            'success' => true,
            'message' => "Successfully synced {$syncedCount} schemes.",
            'synced_count' => $syncedCount,
        ]);
    }

    /**
     * Secure GraphQL proxy endpoint for schemes.
     */
    public function graphql(Request $request, AuuraSchemeService $schemeService): JsonResponse
    {
        $query = $request->input('query');
        $variables = $request->input('variables', []);

        $result = $schemeService->fetchActiveSchemes($query, $variables);

        return response()->json($result, $result['success'] ? 200 : ($result['status'] ?? 400));
    }
}
