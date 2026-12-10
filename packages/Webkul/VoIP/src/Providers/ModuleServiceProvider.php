<?php

namespace Webkul\VoIP\Providers;

use Webkul\Core\Providers\BaseModuleServiceProvider;
use Webkul\VoIP\Models\Call;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The models to be used by this module.
     *
     * @var array
     */
    protected $models = [
        Call::class,
    ];
}
