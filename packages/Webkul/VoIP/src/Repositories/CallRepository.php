<?php

namespace Webkul\VoIP\Repositories;

use Carbon\Carbon;
use Webkul\Activity\Repositories\ActivityRepository;
use Webkul\Core\Eloquent\Repository;
use Webkul\VoIP\Contracts\Call;

class CallRepository extends Repository
{
    /**
     * Specify Model class name
     *
     * @return mixed
     */
    public function model()
    {
        return 'Webkul\VoIP\Contracts\Call';
    }

    /**
     * Create call and synchronize with native Activity timeline if lead is attached.
     *
     * @return Call
     */
    public function logCall(array $data)
    {
        $call = parent::create($data);

        // Sync with Lead Activity Timeline if lead_id exists
        if (! empty($call->lead_id) && in_array($call->status, ['completed', 'answered', 'missed', 'busy'])) {
            $this->syncLeadActivity($call);
        }

        return $call;
    }

    /**
     * Update call log and sync activity timeline.
     *
     * @param  int  $id
     * @return Call
     */
    public function updateCall(array $data, $id)
    {
        $call = parent::update($data, $id);

        if (! empty($call->lead_id)) {
            $this->syncLeadActivity($call);
        }

        return $call;
    }

    /**
     * Synchronize a Call record to Krayin's native Activity timeline
     */
    public function syncLeadActivity(Call $call): void
    {
        try {
            $activityRepository = app(ActivityRepository::class);

            $directionLabel = ucfirst($call->direction ?? 'outbound');
            $durationFormatted = $call->formatted_duration ?? '00:00';
            $statusLabel = ucfirst($call->status ?? 'completed');

            $title = "📞 {$directionLabel} Call ({$durationFormatted}) - {$statusLabel}";
            $comment = 'Phone: '.($call->to_number ?: $call->from_number);
            if (! empty($call->notes)) {
                $comment .= "\nNotes: ".$call->notes;
            }
            if (! empty($call->recording_url)) {
                $comment .= "\nRecording: ".$call->recording_url;
            }

            $activityData = [
                'title' => $title,
                'type' => 'call',
                'comment' => $comment,
                'is_done' => 1,
                'user_id' => $call->user_id ?: auth()->guard('user')->id(),
                'schedule_from' => $call->created_at ?: Carbon::now(),
                'schedule_to' => ($call->created_at ?: Carbon::now())->addSeconds($call->duration ?: 0),
                'additional' => [
                    'call_id' => $call->id,
                    'direction' => $call->direction,
                    'duration' => $call->duration,
                    'status' => $call->status,
                    'recording_url' => $call->recording_url,
                ],
            ];

            // Create new activity entry for this call
            $activity = $activityRepository->create($activityData);

            // Link activity to Lead Timeline via lead_activities
            if ($call->lead_id) {
                $activity->leads()->syncWithoutDetaching([$call->lead_id]);

                // Also attach to Person if lead has associated person
                $lead = $call->lead;
                if ($lead?->person_id) {
                    $activity->persons()->syncWithoutDetaching([$lead->person_id]);
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('VoIP Activity sync warning: '.$e->getMessage());
        }
    }
}
