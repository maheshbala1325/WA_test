<?php

namespace Webkul\CustomerDatabase\Models;

use Illuminate\Database\Eloquent\Model;
use Webkul\CustomerDatabase\Contracts\Customer as CustomerContract;

class Customer extends Model implements CustomerContract
{
    protected $table = 'customers';

    protected $fillable = [
        'name',
        'mobile_number',
        'location',
        'address',
        'last_visit',
    ];

    protected $casts = [
        'last_visit' => 'datetime',
    ];
}
