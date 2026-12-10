<?php

namespace Webkul\VoIP\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Contact\Models\PersonProxy;
use Webkul\Lead\Models\LeadProxy;
use Webkul\User\Models\UserProxy;
use Webkul\VoIP\Contracts\Call as CallContract;

class Call extends Model implements CallContract
{
    /**
     * Define table name of property
     *
     * @var string
     */
    protected $table = 'voip_calls';

    /**
     * Define relationships that should be touched on save
     *
     * @var array
     */
    protected $with = ['user'];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'lead_id',
        'person_id',
        'user_id',
        'from_number',
        'to_number',
        'direction',       // inbound | outbound
        'status',          // initiated | ringing | answered | completed | missed | busy | failed
        'duration',        // in seconds
        'recording_url',
        'notes',
        'asterisk_call_id',
        'additional',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'additional' => 'array',
        'duration' => 'integer',
    ];

    /**
     * Get the lead that owns the call.
     */
    public function lead()
    {
        return $this->belongsTo(LeadProxy::modelClass(), 'lead_id');
    }

    /**
     * Get the person contact that owns the call.
     */
    public function person()
    {
        return $this->belongsTo(PersonProxy::modelClass(), 'person_id');
    }

    /**
     * Get the user agent who handled the call.
     */
    public function user()
    {
        return $this->belongsTo(UserProxy::modelClass(), 'user_id');
    }

    /**
     * Get formatted duration as MM:SS or HH:MM:SS
     */
    public function getFormattedDurationAttribute(): string
    {
        $duration = (int) $this->duration;
        $minutes = floor($duration / 60);
        $seconds = $duration % 60;

        if ($minutes >= 60) {
            $hours = floor($minutes / 60);
            $minutes = $minutes % 60;

            return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        }

        return sprintf('%02d:%02d', $minutes, $seconds);
    }
}
