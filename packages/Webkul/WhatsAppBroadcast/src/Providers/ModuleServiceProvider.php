<?php

namespace Webkul\WhatsAppBroadcast\Providers;

use Webkul\Core\Providers\BaseModuleServiceProvider;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastCampaign;
use Webkul\WhatsAppBroadcast\Models\WhatsAppBroadcastLog;
use Webkul\WhatsAppBroadcast\Models\WhatsAppTemplate;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The models to be used by this module.
     *
     * @var array
     */
    protected $models = [
        WhatsAppTemplate::class,
        WhatsAppBroadcastCampaign::class,
        WhatsAppBroadcastLog::class,
    ];
}
