<?php

namespace Webkul\Lead\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\Lead\Contracts\LeadStageLedger as LeadStageLedgerContract;
use Webkul\User\Models\UserProxy;

class LeadStageLedger extends Model implements LeadStageLedgerContract
{
    protected $table = 'lead_stage_ledgers';

    protected $fillable = [
        'lead_id',
        'lead_title',
        'lead_pipeline_id',
        'user_id',
        'agent_name',
        'previous_stage_id',
        'previous_stage_name',
        'current_stage_id',
        'current_stage_name',
        'created_at',
        'updated_at',
    ];

    public function lead()
    {
        return $this->belongsTo(LeadProxy::modelClass(), 'lead_id');
    }

    public function user()
    {
        return $this->belongsTo(UserProxy::modelClass(), 'user_id');
    }

    public function pipeline()
    {
        return $this->belongsTo(PipelineProxy::modelClass(), 'lead_pipeline_id');
    }

    public function previousStage()
    {
        return $this->belongsTo(StageProxy::modelClass(), 'previous_stage_id');
    }

    public function currentStage()
    {
        return $this->belongsTo(StageProxy::modelClass(), 'current_stage_id');
    }
}
