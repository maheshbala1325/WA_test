<?php

namespace Webkul\Lead\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Webkul\Lead\Contracts\LeadImportBatch as LeadImportBatchContract;
use Webkul\User\Models\UserProxy;

class LeadImportBatch extends Model implements LeadImportBatchContract
{
    /**
     * Table name.
     *
     * @var string
     */
    protected $table = 'lead_import_batches';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'file_name',
        'lead_pipeline_id',
        'user_id',
        'total_records',
        'status',
        'created_count',
        'skipped_count',
        'error_message',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'total_records' => 'integer',
        'created_count' => 'integer',
        'skipped_count' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the leads created in this import batch.
     */
    public function leads(): HasMany
    {
        return $this->hasMany(LeadProxy::modelClass(), 'import_batch_id');
    }

    /**
     * Get the initial pipeline where the batch was imported.
     */
    public function initialPipeline(): BelongsTo
    {
        return $this->belongsTo(PipelineProxy::modelClass(), 'lead_pipeline_id');
    }

    /**
     * Get the user who uploaded the batch.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(UserProxy::modelClass(), 'user_id');
    }
}
