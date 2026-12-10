<?php

namespace Webkul\Lead\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Webkul\Contact\Models\PersonProxy;
use Webkul\Product\Services\AuuraSchemeService;

class AuuraEnquiryScheme extends Model
{
    protected $table = 'auura_enquiry_schemes';

    protected $fillable = [
        'lead_id',
        'person_id',
        'scheme_id',
        'service_name',
        'plan',
        'status',
        'notes',
    ];

    /**
     * Cache for resolved live scheme details from GraphQL during request cycle.
     */
    protected ?array $liveSchemeDetails = null;

    /**
     * Get the lead that owns this scheme enquiry.
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(LeadProxy::modelClass(), 'lead_id');
    }

    /**
     * Get the person contact associated with this scheme enquiry.
     */
    public function person(): BelongsTo
    {
        return $this->belongsTo(PersonProxy::modelClass(), 'person_id');
    }

    /**
     * Static request-level cache for resolved schemes.
     */
    protected static array $resolvedCache = [];

    /**
     * Fetch live scheme details from local DB cache or Auura GraphQL if scheme_id is present.
     */
    public function getSchemeDetailsAttribute(): ?array
    {
        if (empty($this->scheme_id)) {
            return null;
        }

        if (array_key_exists($this->scheme_id, self::$resolvedCache)) {
            return self::$resolvedCache[$this->scheme_id];
        }

        // 1. Check local products table first (0ms query)
        $localProduct = DB::table('products')
            ->where('auura_scheme_id', $this->scheme_id)
            ->first();

        if ($localProduct) {
            return self::$resolvedCache[$this->scheme_id] = [
                'id' => $localProduct->auura_scheme_id,
                'name' => $localProduct->name,
                'total_chit_value' => $localProduct->chit_value ?? $localProduct->price,
                'chit_type' => $localProduct->chit_type,
                'auction_type' => $localProduct->auction_method,
                'start_date' => $localProduct->start_date,
                'partner' => [
                    'organization' => [
                        'name' => $localProduct->partner_name,
                    ],
                ],
            ];
        }

        // 2. Check application-level cache
        $cacheKey = 'auura_scheme_details_'.$this->scheme_id;
        if (Cache::has($cacheKey)) {
            return self::$resolvedCache[$this->scheme_id] = Cache::get($cacheKey) ?: [];
        }

        // 3. Fallback: only if completely absent, fetch with short 2s timeout and cache
        try {
            $service = app(AuuraSchemeService::class);
            $details = $service->getSchemeFullDetails($this->scheme_id) ?? [];
        } catch (\Throwable $e) {
            $details = [];
        }

        Cache::put($cacheKey, $details, now()->addHours(6));

        return self::$resolvedCache[$this->scheme_id] = $details;
    }

    /**
     * Get dynamic Scheme Name from live GraphQL (fallback to service_name).
     */
    public function getSchemeNameAttribute(): ?string
    {
        $details = $this->scheme_details;

        return ! empty($details['name']) ? $details['name'] : $this->service_name;
    }

    /**
     * Get dynamic Partner Name from live GraphQL.
     */
    public function getPartnerNameAttribute(): ?string
    {
        $details = $this->scheme_details;

        return $details['partner']['organization']['name'] ?? ($this->attributes['partner_name'] ?? null);
    }

    /**
     * Get dynamic Total Chit Value from live GraphQL.
     */
    public function getChitValueAttribute(): ?float
    {
        $details = $this->scheme_details;

        return isset($details['total_chit_value'])
            ? (float) $details['total_chit_value']
            : (isset($this->attributes['chit_value']) ? (float) $this->attributes['chit_value'] : null);
    }
}
