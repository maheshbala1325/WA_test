<?php

namespace Webkul\CustomerDatabase\Repositories;

use Webkul\Core\Eloquent\Repository;

class CustomerRepository extends Repository
{
    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return 'Webkul\CustomerDatabase\Contracts\Customer';
    }
}
