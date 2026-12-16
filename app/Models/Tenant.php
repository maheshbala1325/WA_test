<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $connection = 'central';

    protected $table = 'tenants';

    protected $fillable = [
        'name',
        'slug',
        'database',
        'status',
        'timezone',
        'currency',
        'enabled_modules',
        'max_users',
        'whatsapp_phone_number_id',
        'whatsapp_business_account_id',
        'whatsapp_access_token',
        'whatsapp_verify_token',
        'whatsapp_app_secret',
        'whatsapp_api_version',
        'whatsapp_auto_create_lead',
        'provisioned_at',
        'last_error',
    ];

    protected $hidden = [
        'whatsapp_access_token',
        'whatsapp_app_secret',
    ];

    protected $casts = [
        'enabled_modules' => 'array',
        'max_users' => 'integer',
        'whatsapp_access_token' => 'encrypted',
        'whatsapp_app_secret' => 'encrypted',
        'whatsapp_auto_create_lead' => 'boolean',
        'provisioned_at' => 'datetime',
    ];

    public function domains(): HasMany
    {
        return $this->hasMany(TenantDomain::class, 'tenant_id');
    }

    public function primaryDomain(): ?TenantDomain
    {
        return $this->domains->firstWhere('is_primary', true) ?? $this->domains->first();
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'trial'], true);
    }

    public function hasWhatsAppCredentials(): bool
    {
        return ! empty($this->whatsapp_phone_number_id) && ! empty($this->whatsapp_access_token);
    }
}
