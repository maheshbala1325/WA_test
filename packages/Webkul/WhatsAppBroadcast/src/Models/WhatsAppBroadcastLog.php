<?php

namespace Webkul\WhatsAppBroadcast\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Webkul\WhatsAppBroadcast\Contracts\WhatsAppBroadcastLog as WhatsAppBroadcastLogContract;

class WhatsAppBroadcastLog extends Model implements WhatsAppBroadcastLogContract
{
    protected $table = 'whatsapp_broadcast_logs';

    protected $fillable = [
        'campaign_id',
        'customer_id',
        'customer_name',
        'mobile_number',
        'wa_message_id',
        'status',
        'error_message',
        'sent_at',
        'delivered_at',
        'read_at',
        'replied_at',
        'reply_message_id',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
        'replied_at' => 'datetime',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(WhatsAppBroadcastCampaign::class, 'campaign_id');
    }
}
