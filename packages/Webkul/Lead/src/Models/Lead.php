<?php

namespace Webkul\Lead\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Webkul\Activity\Models\ActivityProxy;
use Webkul\Activity\Traits\LogsActivity;
use Webkul\Attribute\Traits\CustomAttribute;
use Webkul\Contact\Models\PersonProxy;
use Webkul\Email\Models\EmailProxy;
use Webkul\Lead\Contracts\Lead as LeadContract;
use Webkul\Quote\Models\QuoteProxy;
use Webkul\Tag\Models\TagProxy;
use Webkul\User\Models\UserProxy;

class Lead extends Model implements LeadContract
{
    use CustomAttribute, LogsActivity;

    /**
     * All of the relationships to be touched.
     *
     * @var array
     */
    protected $touches = ['person'];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'title',
        'description',
        'lead_value',
        'status',
        'lost_reason',
        'expected_close_date',
        'closed_at',
        'user_id',
        'assigned_at',
        'person_id',
        'lead_source_id',
        'lead_type_id',
        'lead_pipeline_id',
        'original_pipeline_id',
        'lead_pipeline_stage_id',
        'import_batch_id',
    ];

    /**
     * Cast the attributes to their respective types.
     *
     * @var array
     */
    protected $casts = [
        'closed_at' => 'datetime:D M d, Y g:i A',
        'assigned_at' => 'datetime:D M d, Y g:i A',
        'expected_close_date' => 'date:D M d, Y',
    ];

    /**
     * The attributes that are appended.
     *
     * @var array
     */
    protected $appends = [
        'rotten_days',
    ];

    /**
     * Get the user that owns the lead.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(UserProxy::modelClass());
    }

    /**
     * Get the person that owns the lead.
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(PersonProxy::modelClass());
    }

    /**
     * Get the type that owns the lead.
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(TypeProxy::modelClass(), 'lead_type_id');
    }

    /**
     * Get the source that owns the lead.
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(SourceProxy::modelClass(), 'lead_source_id');
    }

    /**
     * Get the pipeline that owns the lead.
     */
    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(PipelineProxy::modelClass(), 'lead_pipeline_id');
    }

    /**
     * Get the pipeline in which the lead was originally assigned/created.
     */
    public function originalPipeline(): BelongsTo
    {
        return $this->belongsTo(PipelineProxy::modelClass(), 'original_pipeline_id');
    }

    /**
     * Get the pipeline stage that owns the lead.
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(StageProxy::modelClass(), 'lead_pipeline_stage_id');
    }

    /**
     * Get the import batch that created this lead, if any.
     */
    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(LeadImportBatch::class, 'import_batch_id');
    }

    /**
     * Get the activities.
     */
    public function activities(): BelongsToMany
    {
        return $this->belongsToMany(ActivityProxy::modelClass(), 'lead_activities');
    }

    /**
     * Get the products.
     */
    public function products(): HasMany
    {
        return $this->hasMany(ProductProxy::modelClass());
    }

    /**
     * Get the Auura scheme enquiries for this lead.
     */
    public function enquiry_schemes(): HasMany
    {
        return $this->hasMany(AuuraEnquiryScheme::class, 'lead_id');
    }

    /**
     * Alias for camelCase access.
     */
    public function enquirySchemes(): HasMany
    {
        return $this->enquiry_schemes();
    }

    /**
     * Get the emails.
     */
    public function emails(): HasMany
    {
        return $this->hasMany(EmailProxy::modelClass());
    }

    /**
     * The quotes that belong to the lead.
     */
    public function quotes(): BelongsToMany
    {
        return $this->belongsToMany(QuoteProxy::modelClass(), 'lead_quotes');
    }

    /**
     * The tags that belong to the lead.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(TagProxy::modelClass(), 'lead_tags');
    }

    /**
     * Returns the rotten days
     */
    public function getRottenDaysAttribute()
    {
        if (! $this->stage || ! $this->pipeline) {
            return 0;
        }

        if (in_array($this->stage->code, ['won', 'lost'])) {
            return 0;
        }

        if (! $this->created_at) {
            return 0;
        }

        $rottenDate = $this->created_at->copy()->addDays($this->pipeline->rotten_days ?? 0);

        $diff = $rottenDate->diffInDays(Carbon::now(), false);

        return $diff > 0 ? (int) floor($diff) : (int) ceil($diff);
    }

    /**
     * Auto-fallback for existing_partner_id from person contact_code.
     */
    public function getExistingPartnerIdAttribute($value)
    {
        if (! empty($value)) {
            return $value;
        }

        $code = $this->person?->contact_code;

        return ($code && (str_starts_with($code, 'P_') || str_starts_with($code, 'PARTNER_') || str_starts_with($code, 'PTR-'))) ? $code : null;
    }

    /**
     * Auto-fallback for existing_customer_id from person contact_code.
     */
    public function getExistingCustomerIdAttribute($value)
    {
        if (! empty($value)) {
            return $value;
        }

        $code = $this->person?->contact_code;

        return ($code && (str_starts_with($code, 'C_') || str_starts_with($code, 'CUSTOMER_'))) ? $code : null;
    }

    /**
     * Auto-fallback for partner_agency_name from person organization or lead title.
     */
    public function getPartnerAgencyNameAttribute($value)
    {
        if (! empty($value)) {
            return $value;
        }

        if ($orgName = $this->person?->organization?->name) {
            return $orgName;
        }

        $isPartnerLead = ($this->pipeline && (str_contains(strtolower($this->pipeline->name), 'partner') || $this->pipeline->id == 161))
            || $this->lead_type_id == 1
            || str_contains(strtolower($this->type?->name ?? ''), 'partner');

        if ($isPartnerLead && ! empty($this->title) && ! in_array(strtolower($this->title), ['new lead', 'prospect', 'customer enquiry', 'partner enquiry', 'partners onboarding enquiry'])) {
            return $this->title;
        }

        return null;
    }

    /**
     * Auto-fallback for partner_contact_designation from person job_title.
     */
    public function getPartnerContactDesignationAttribute($value)
    {
        if (! empty($value)) {
            return $value;
        }

        return $this->person?->job_title ?: null;
    }

    /**
     * Auto-fallback for city_pincode (location) from person city_pincode.
     */
    public function getCityPincodeAttribute($value)
    {
        if (! empty($value)) {
            return $value;
        }

        return $this->person?->city_pincode ?: null;
    }
}
