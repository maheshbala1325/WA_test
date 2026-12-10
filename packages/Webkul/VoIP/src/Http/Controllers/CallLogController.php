<?php

namespace Webkul\VoIP\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Webkul\VoIP\Repositories\CallRepository;

class CallLogController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected CallRepository $callRepository
    ) {}

    /**
     * Display a listing of VoIP call logs.
     */
    public function index()
    {
        $calls = $this->callRepository->getModel()
            ->with(['lead', 'person', 'user'])
            ->latest('id')
            ->paginate(20);

        return view('voip::calls.index', compact('calls'));
    }

    /**
     * Store a newly initiated or completed call log.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lead_id' => 'nullable|integer',
            'person_id' => 'nullable|integer',
            'from_number' => 'nullable|string',
            'to_number' => 'nullable|string',
            'direction' => 'required|in:inbound,outbound',
            'status' => 'nullable|in:initiated,ringing,answered,completed,missed,busy,failed',
            'duration' => 'nullable|integer',
            'recording_url' => 'nullable|string',
            'notes' => 'nullable|string',
            'asterisk_call_id' => 'nullable|string',
            'additional' => 'nullable|array',
        ]);

        $validated['user_id'] = auth()->guard('user')->id();
        $validated['status'] = $validated['status'] ?? 'initiated';

        $call = $this->callRepository->logCall($validated);

        return response()->json([
            'status' => true,
            'message' => trans('voip::app.calls.logged_successfully'),
            'call' => $call,
        ]);
    }

    /**
     * Update call metrics upon call completion.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'nullable|in:initiated,ringing,answered,completed,missed,busy,failed',
            'duration' => 'nullable|integer',
            'recording_url' => 'nullable|string',
            'notes' => 'nullable|string',
            'lead_id' => 'nullable|integer',
        ]);

        $call = $this->callRepository->updateCall($validated, $id);

        return response()->json([
            'status' => true,
            'message' => trans('voip::app.calls.updated_successfully'),
            'call' => $call,
        ]);
    }

    /**
     * Webhook endpoint to receive Asterisk/FreePBX MixMonitor recordings.
     */
    public function webhookRecording(Request $request): JsonResponse
    {
        $asteriskCallId = $request->input('call_id') ?: $request->input('uniqueid');
        $recordingUrl = $request->input('recording_url');

        // Support direct audio file upload from FreePBX MixMonitor post-script
        if ($request->hasFile('audio_file') || $request->hasFile('recording') || $request->hasFile('file')) {
            $uploadedFile = $request->file('audio_file') ?: ($request->file('recording') ?: $request->file('file'));
            $path = $uploadedFile->store('voip/recordings', 'public');
            $recordingUrl = url('storage/'.$path);
        }

        if ($recordingUrl) {
            $call = null;

            if ($asteriskCallId) {
                $call = $this->callRepository->getModel()->where('asterisk_call_id', $asteriskCallId)->first();
            }

            // Fallback: match most recent active call matching from/to numbers
            if (! $call && ($request->input('from_number') || $request->input('src'))) {
                $src = $request->input('from_number') ?: $request->input('src');
                $dst = $request->input('to_number') ?: $request->input('dst');

                $call = $this->callRepository->getModel()
                    ->where(function ($q) use ($src, $dst) {
                        $q->where('from_number', $src);
                        if ($dst && is_numeric($dst)) {
                            $q->where('to_number', $dst);
                        }
                    })
                    ->orWhere(function ($q) use ($src, $dst) {
                        $q->where('to_number', $src);
                        if ($dst && is_numeric($dst)) {
                            $q->where('from_number', $dst);
                        }
                    })
                    ->latest()
                    ->first();
            }

            // Fallback 2: match the most recent call without a recording
            if (! $call) {
                $call = $this->callRepository->getModel()
                    ->whereNull('recording_url')
                    ->latest()
                    ->first();
            }

            if ($call) {
                $call->update(['recording_url' => $recordingUrl]);

                if (! empty($call->lead_id)) {
                    $this->callRepository->syncLeadActivity($call);
                }

                return response()->json([
                    'status' => 'success',
                    'message' => 'Recording attached successfully',
                    'recording_url' => $recordingUrl,
                ]);
            }
        }

        return response()->json(['status' => 'ignored'], 200);
    }
}
