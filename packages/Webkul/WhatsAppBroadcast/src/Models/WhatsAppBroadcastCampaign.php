<?php

namespace Webkul\WhatsAppBroadcast\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Webkul\WhatsAppBroadcast\Contracts\WhatsAppBroadcastCampaign as WhatsAppBroadcastCampaignContract;

class WhatsAppBroadcastCampaign extends Model implements WhatsAppBroadcastCampaignContract
{
    protected $table = 'whatsapp_broadcast_campaigns';

    protected $fillable = [
        'name',
        'template_name',
        'template_language',
        'template_components',
        'recipients_count',
        'sent_count',
        'delivered_count',
        'read_count',
        'replied_count',
        'failed_count',
        'status',
        'created_by',
    ];

    protected $casts = [
        'template_components' => 'array',
    ];

    public function logs(): HasMany
    {
        return $this->hasMany(WhatsAppBroadcastLog::class, 'campaign_id');
    }
}
