<?php

namespace Webkul\Admin\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadPresenceController extends Controller
{
    /**
     * Stale heartbeat threshold in seconds (e.g. 45s).
     */
    protected int $staleThresholdSeconds = 45;

    /**
     * Clean up stale viewer records older than 45 seconds.
     */
    protected function cleanStaleViewers(): void
    {
        DB::table('lead_viewers')
            ->where('last_heartbeat', '<', now()->subSeconds($this->staleThresholdSeconds))
            ->delete();
    }

    /**
     * Heartbeat ping when an agent enters or stays on a lead view page.
     */
    public function heartbeat(Request $request, int $leadId): JsonResponse
    {
        $user = auth()->guard('user')->user();

        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        DB::table('lead_viewers')->updateOrInsert(
            [
                'lead_id' => $leadId,
                'user_id' => $user->id,
            ],
            [
                'user_name' => $user->name,
                'last_heartbeat' => now(),
                'updated_at' => now(),
            ]
        );

        $this->cleanStaleViewers();

        $activeViewers = DB::table('lead_viewers')
            ->where('lead_id', $leadId)
            ->where('user_id', '!=', $user->id)
            ->get();

        return response()->json([
            'success' => true,
            'lead_id' => $leadId,
            'status' => 'viewing',
            'other_viewers' => $activeViewers,
            'has_collision' => $activeViewers->isNotEmpty(),
        ]);
    }

    /**
     * Leave ping when an agent closes the tab or navigates away.
     */
    public function leave(Request $request, int $leadId): JsonResponse
    {
        $userId = auth()->guard('user')->id() ?: $request->input('user_id');

        if ($userId) {
            DB::table('lead_viewers')
                ->where('lead_id', $leadId)
                ->where('user_id', $userId)
                ->delete();
        }

        return response()->json([
            'success' => true,
            'lead_id' => $leadId,
            'status' => 'idle',
        ]);
    }

    /**
     * Get real-time dictionary of all currently viewed leads.
     * Returns: { "100": { "user_id": 5, "user_name": "madurai agent 1", "viewing_since": "2m ago" } }
     */
    public function activeViewers(): JsonResponse
    {
        $this->cleanStaleViewers();

        $currentUserId = auth()->guard('user')->id();

        $records = DB::table('lead_viewers')
            ->orderBy('last_heartbeat', 'desc')
            ->get();

        $viewersMap = [];
        foreach ($records as $r) {
            $lId = (int) $r->lead_id;
            if (! isset($viewersMap[$lId])) {
                $viewersMap[$lId] = [
                    'user_id' => (int) $r->user_id,
                    'user_name' => $r->user_name,
                    'is_you' => $currentUserId && ((int) $r->user_id === (int) $currentUserId),
                    'last_seen' => Carbon::parse($r->last_heartbeat)->diffForHumans(),
                    'count' => 1,
                    'users' => [$r->user_name],
                ];
            } else {
                $viewersMap[$lId]['count']++;
                if (! in_array($r->user_name, $viewersMap[$lId]['users'])) {
                    $viewersMap[$lId]['users'][] = $r->user_name;
                }
                if ($currentUserId && (int) $r->user_id === (int) $currentUserId) {
                    $viewersMap[$lId]['is_you'] = true;
                }
            }
        }

        return response()->json([
            'success' => true,
            'viewers' => (object) $viewersMap,
            'count' => count($viewersMap),
        ]);
    }

    /**
     * Real-time Server-Sent Events (SSE) stream for instant color flipping.
     */
    public function stream(Request $request): StreamedResponse
    {
        return response()->stream(function () {
            while (ob_get_level()) {
                ob_end_flush();
            }

            $currentUserId = auth()->guard('user')->id();
            $lastHash = '';
            $startTime = time();

            while (time() - $startTime < 25) {
                if (connection_aborted()) {
                    break;
                }

                $this->cleanStaleViewers();

                $records = DB::table('lead_viewers')->get();
                $viewersMap = [];
                foreach ($records as $r) {
                    if (! isset($viewersMap[$r->lead_id])) {
                        $viewersMap[$r->lead_id] = [
                            'user_id' => (int) $r->user_id,
                            'user_name' => $r->user_name,
                            'is_you' => $currentUserId && ((int) $r->user_id === (int) $currentUserId),
                        ];
                    }
                }

                $currentHash = md5(json_encode($viewersMap));
                if ($currentHash !== $lastHash) {
                    $lastHash = $currentHash;
                    echo "event: viewers_update\n";
                    echo 'data: '.json_encode(['viewers' => (object) $viewersMap])."\n\n";
                    flush();
                }

                echo ": heartbeat\n\n";
                flush();

                usleep(750000); // 750ms check
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    }
}
