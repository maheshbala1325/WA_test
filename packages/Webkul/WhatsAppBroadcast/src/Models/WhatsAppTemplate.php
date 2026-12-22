<?php

namespace Webkul\WhatsAppBroadcast\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\WhatsAppBroadcast\Contracts\WhatsAppTemplate as WhatsAppTemplateContract;

class WhatsAppTemplate extends Model implements WhatsAppTemplateContract
{
    protected $table = 'whatsapp_templates';

    protected $fillable = [
        'meta_template_id',
        'name',
        'language',
        'category',
        'status',
        'rejected_reason',
        'body',
        'components',
        'synced_at',
    ];

    protected $casts = [
        'components' => 'array',
        'synced_at' => 'datetime',
    ];
}
