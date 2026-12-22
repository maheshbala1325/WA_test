<?php

namespace Webkul\WhatsAppDashboard\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Webkul\WhatsAppDashboard\Services\DashboardMetricsService;

class DashboardController extends Controller
{
    public function __construct(protected DashboardMetricsService $metricsService) {}

    /**
     * Render the WhatsApp & Broadcast Dashboard.
     */
    public function index(Request $request): View
    {
        $range = (string) $request->query('range', 'all');
        $metrics = $this->metricsService->getMetrics($range);

        return view('whatsapp_dashboard::admin.index', [
            'initialMetrics' => $metrics,
        ]);
    }

    /**
     * Return JSON metrics for reactive date-range switches and refresh.
     */
    public function stats(Request $request): JsonResponse
    {
        $range = (string) $request->query('range', 'all');

        return response()->json([
            'data' => $this->metricsService->getMetrics($range),
        ]);
    }

    /**
     * Return recipient breakdown rows for a clicked broadcast KPI card.
     */
    public function kpiDetails(Request $request): JsonResponse
    {
        $metric = (string) $request->query('metric', '');
        if (! in_array($metric, ['sent', 'delivered', 'read', 'replied', 'failed'], true)) {
            return response()->json([
                'message' => 'Invalid KPI metric requested.',
            ], 422);
        }

        $rawCampaignId = $request->query('campaign_id');
        $campaignId = is_numeric($rawCampaignId) && (int) $rawCampaignId > 0
            ? (int) $rawCampaignId
            : null;

        $search = trim((string) $request->query('search', ''));
        $limit = max(1, min(500, (int) $request->query('limit', 200)));
        $offset = max(0, (int) $request->query('offset', 0));

        return response()->json([
            'data' => $this->metricsService->getKpiBreakdown($metric, $campaignId, $search, $limit, $offset),
        ]);
    }
}
