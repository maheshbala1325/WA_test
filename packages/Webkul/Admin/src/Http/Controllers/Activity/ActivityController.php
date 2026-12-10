<?php

namespace Webkul\Admin\Http\Controllers\Activity;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Activity\Repositories\FileRepository;
use Webkul\Admin\DataGrids\Activity\ActivityDataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Http\Requests\MassDestroyRequest;
use Webkul\Admin\Http\Requests\MassUpdateRequest;
use Webkul\Admin\Http\Resources\ActivityResource;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Lead\Repositories\LeadRepository;
use Webkul\WhatsApp\Services\WhatsAppMediaService;

class ActivityController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected ActivityRepository $activityRepository,
        protected FileRepository $fileRepository,
        protected AttributeRepository $attributeRepository,
    ) {}

    /**
     * Resolve the user ids that own or participate in the given activity (owner or participant).
     */
    private function activityOwnerIds($activity): array
    {
        if (! $activity) {
            return [];
        }

        $ownerIds = array_merge(
            [$activity->user_id],
            $activity->participants ? $activity->participants->pluck('user_id')->filter()->all() : []
        );

        if ($activity->leads && $lead = $activity->leads->first()) {
            $ownerIds[] = $lead->user_id;
        }

        return $ownerIds;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        return view('admin::activities.index');
    }

    /**
     * Returns a listing of the resource.
     */
    public function get(): JsonResponse
    {
        if (! request()->has('view_type')) {
            return datagrid(ActivityDataGrid::class)->process();
        }

        $startDate = request()->get('startDate')
            ? Carbon::createFromTimeString(request()->get('startDate').' 00:00:01')
            : Carbon::now()->startOfWeek()->format('Y-m-d H:i:s');

        $endDate = request()->get('endDate')
            ? Carbon::createFromTimeString(request()->get('endDate').' 23:59:59')
            : Carbon::now()->endOfWeek()->format('Y-m-d H:i:s');

        $activities = $this->activityRepository->getActivities([$startDate, $endDate])->toArray();

        return response()->json([
            'activities' => $activities,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(): RedirectResponse|JsonResponse
    {
        $this->validate(request(), [
            'type' => 'required',
            'comment' => 'required_if:type,note',
            'schedule_from' => 'required_unless:type,note,file',
            'schedule_to' => 'required_unless:type,note,file',
            'file' => 'required_if:type,file',
        ]);

        if (request('type') === 'meeting') {
            /**
             * Check if meeting is overlapping with other meetings.
             */
            $isOverlapping = $this->activityRepository->isDurationOverlapping(
                request()->input('schedule_from'),
                request()->input('schedule_to'),
                request()->input('participants'),
                request()->input('id')
            );

            if ($isOverlapping) {
                if (request()->ajax() || request()->wantsJson()) {
                    return response()->json([
                        'message' => trans('admin::app.activities.overlapping-error'),
                    ], 400);
                }

                session()->flash('success', trans('admin::app.activities.overlapping-error'));

                return redirect()->back();
            }
        }

        if (request('is_follow_up')) {
            $leadId = request('lead_id') ?? (is_array(request('leads')) ? request('leads')[0] : null);
            if ($leadId) {
                $lead = app(LeadRepository::class)->find($leadId);
                if ($lead && in_array($lead->stage?->code, ['won', 'lost'])) {
                    if (request()->ajax() || request()->wantsJson()) {
                        return response()->json([
                            'message' => 'Follow-up cannot be scheduled on Won or Lost leads.',
                        ], 422);
                    }

                    session()->flash('error', 'Follow-up cannot be scheduled on Won or Lost leads.');

                    return redirect()->back();
                }
            }

            if (request('schedule_from')) {
                $appTz = config('app.timezone', 'Asia/Kolkata');
                $scheduleFrom = Carbon::parse(request('schedule_from'), $appTz);
                $serverNow = Carbon::now($appTz);

                // Allow 2 minutes grace period for network latency
                if ($scheduleFrom->lt($serverNow->copy()->subMinutes(2))) {
                    $err = 'Follow-up cannot be scheduled in the past. Current application date is '.$serverNow->format('d M Y').'. Please select the current or a future date and time.';

                    if (request()->ajax() || request()->wantsJson()) {
                        return response()->json([
                            'message' => $err,
                        ], 422);
                    }

                    session()->flash('error', $err);

                    return redirect()->back();
                }
            }
        }

        Event::dispatch('activity.create.before');

        $activity = $this->activityRepository->create(array_merge(request()->all(), [
            'is_done' => request('type') == 'note' ? 1 : 0,
            'user_id' => auth()->guard('user')->user()->id,
        ]));

        foreach ($activity->leads as $lead) {
            $lead->touch();
            $lead->person?->touch();
        }

        foreach ($activity->persons as $person) {
            $person->touch();
        }

        Event::dispatch('activity.create.after', $activity);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'data' => new ActivityResource($activity),
                'message' => trans('admin::app.activities.create-success'),
            ]);
        }

        session()->flash('success', trans('admin::app.activities.create-success'));

        return redirect()->back();
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(int $id): View
    {
        $activity = $this->activityRepository->findOrFail($id);

        $this->preventUnauthorizedAccess($this->activityOwnerIds($activity));

        $leadId = old('lead_id') ?? optional($activity->leads()->first())->id;

        $lookUpEntityData = $this->attributeRepository->getLookUpEntity('leads', $leadId);

        return view('admin::activities.edit', compact('activity', 'lookUpEntityData'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update($id): RedirectResponse|JsonResponse
    {
        $this->preventUnauthorizedAccess($this->activityOwnerIds($this->activityRepository->findOrFail($id)));

        Event::dispatch('activity.update.before', $id);

        $data = request()->all();

        $activity = $this->activityRepository->update($data, $id);

        /**
         * We will not use `empty` directly here because `lead_id` can be a blank string
         * from the activity form. However, on the activity view page, we are only updating the
         * `is_done` field, so `lead_id` will not be present in that case.
         */
        if (isset($data['lead_id'])) {
            $activity->leads()->sync(
                ! empty($data['lead_id'])
                    ? [$data['lead_id']]
                    : []
            );
        }

        Event::dispatch('activity.update.after', $activity);

        if (request()->ajax()) {
            return response()->json([
                'data' => new ActivityResource($activity),
                'message' => trans('admin::app.activities.update-success'),
            ]);
        }

        session()->flash('success', trans('admin::app.activities.update-success'));

        return redirect()->route('admin.activities.index');
    }

    /**
     * Mass Update the specified resources.
     */
    public function massUpdate(MassUpdateRequest $massUpdateRequest): JsonResponse
    {
        $activities = $this->filterAuthorizedRecords(
            $this->activityRepository->findWhereIn('id', $massUpdateRequest->input('indices')),
            fn ($activity) => $this->activityOwnerIds($activity)
        );

        foreach ($activities as $activity) {
            Event::dispatch('activity.update.before', $activity->id);

            $activity = $this->activityRepository->update([
                'is_done' => $massUpdateRequest->input('value'),
            ], $activity->id);

            Event::dispatch('activity.update.after', $activity);
        }

        return response()->json([
            'message' => trans('admin::app.activities.mass-update-success'),
        ]);
    }

    /**
     * Download file from storage.
     */
    public function download(int $id): StreamedResponse|RedirectResponse
    {
        $file = $this->fileRepository->find($id);

        if (! $file) {
            $file = $this->fileRepository->findOneWhere(['activity_id' => $id]);
        }

        if (! $file) {
            $activity = $this->activityRepository->find($id);
            if ($activity) {
                $decoded = is_string($activity->additional) ? json_decode($activity->additional, true) : (array) $activity->additional;
                $waId = $decoded['wa_message_id'] ?? null;
                $mediaUrl = null;
                if ($waId) {
                    $mediaUrl = DB::table('whatsapp_messages')->where('wa_message_id', $waId)->value('media_url');
                }
                if (! $mediaUrl) {
                    $leadId = $activity->leads->first()?->id;
                    if ($leadId) {
                        $mediaUrl = DB::table('whatsapp_messages')->where('lead_id', $leadId)->whereNotNull('media_url')->latest()->value('media_url');
                    }
                }
                if ($mediaUrl) {
                    $fileName = basename(parse_url($mediaUrl, PHP_URL_PATH) ?: 'attachment');
                    $isExternal = filter_var($mediaUrl, FILTER_VALIDATE_URL)
                        && ! str_contains($mediaUrl, 's3')
                        && ! (config('filesystems.disks.s3.endpoint') && str_contains($mediaUrl, (string) parse_url(config('filesystems.disks.s3.endpoint'), PHP_URL_HOST)));
                    $filePath = $isExternal ? $mediaUrl : (app(WhatsAppMediaService::class)->getRelativePath($mediaUrl) ?: $mediaUrl);
                    $file = $this->fileRepository->create([
                        'name' => $fileName,
                        'path' => $filePath,
                        'activity_id' => $activity->id,
                    ]);
                }
            }
        }

        if (! $file) {
            $waMsg = DB::table('whatsapp_messages')->where('id', $id)->first();
            if ($waMsg && ! empty($waMsg->media_url)) {
                $fileName = basename(parse_url($waMsg->media_url, PHP_URL_PATH) ?: 'attachment');
                $file = (object) [
                    'id' => $id,
                    'name' => $fileName,
                    'path' => $waMsg->media_url,
                    'activity' => null,
                ];
            }
        }

        if (! $file) {
            abort(404);
        }

        $this->preventUnauthorizedAccess($this->activityOwnerIds($file->activity ?? null));

        $s3Configured = ! empty(config('filesystems.disks.s3.key')) && ! empty(config('filesystems.disks.s3.bucket'));

        try {
            if (class_exists(WhatsAppMediaService::class)) {
                $mediaService = app(WhatsAppMediaService::class);
                $resolvedUrl = $mediaService->resolveMediaUrl($file->path, 60);

                if ($resolvedUrl && filter_var($resolvedUrl, FILTER_VALIDATE_URL)) {
                    return redirect()->away($resolvedUrl);
                }
            }

            if ($s3Configured) {
                try {
                    return redirect()->away(Storage::disk('s3')->temporaryUrl($file->path, now()->addMinutes(60)));
                } catch (\Throwable) {
                    // Fall back to local storage
                }
            }

            if (filter_var($file->path, FILTER_VALIDATE_URL)) {
                return redirect()->away($file->path);
            }

            if (Storage::disk('public')->exists($file->path)) {
                return Storage::disk('public')->download($file->path, $file->name);
            }

            if (Storage::disk()->exists($file->path)) {
                return Storage::download($file->path, $file->name);
            }

            abort(404);
        } catch (\Exception $exception) {
            abort(404);
        }
    }

    /*
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $activity = $this->activityRepository->findOrFail($id);

        $this->preventUnauthorizedAccess($this->activityOwnerIds($activity));

        try {
            Event::dispatch('activity.delete.before', $id);

            $activity?->delete($id);

            Event::dispatch('activity.delete.after', $id);

            return response()->json([
                'message' => trans('admin::app.activities.destroy-success'),
            ], 200);
        } catch (\Exception $exception) {
            return response()->json([
                'message' => trans('admin::app.activities.destroy-failed'),
            ], 400);
        }
    }

    /**
     * Mass Delete the specified resources.
     */
    public function massDestroy(MassDestroyRequest $massDestroyRequest): JsonResponse
    {
        $activities = $this->filterAuthorizedRecords(
            $this->activityRepository->findWhereIn('id', $massDestroyRequest->input('indices')),
            fn ($activity) => $this->activityOwnerIds($activity)
        );

        try {
            foreach ($activities as $activity) {
                Event::dispatch('activity.delete.before', $activity->id);

                $this->activityRepository->delete($activity->id);

                Event::dispatch('activity.delete.after', $activity->id);
            }

            return response()->json([
                'message' => trans('admin::app.activities.mass-destroy-success'),
            ]);
        } catch (\Exception $exception) {
            return response()->json([
                'message' => trans('admin::app.activities.mass-delete-failed'),
            ], 400);
        }
    }
}
