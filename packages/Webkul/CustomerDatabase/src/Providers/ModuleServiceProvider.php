<?php

namespace Webkul\CustomerDatabase\Providers;

use Webkul\Core\Providers\BaseModuleServiceProvider;
use Webkul\CustomerDatabase\Models\Customer;

class ModuleServiceProvider extends BaseModuleServiceProvider
{
    /**
     * The models to be used by this module.
     *
     * @var array
     */
    protected $models = [
        Customer::class,
    ];
}
