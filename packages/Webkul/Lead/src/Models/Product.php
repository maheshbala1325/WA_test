<?php

namespace Webkul\Lead\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Webkul\Lead\Contracts\Product as ProductContract;
use Webkul\Product\Models\ProductProxy;

class Product extends Model implements ProductContract
{
    protected $table = 'lead_products';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'quantity',
        'price',
        'amount',
        'product_id',
        'auura_assignment_id',
        'lead_id',
    ];

    /**
     * Get the product owns the lead product.
     */
    public function product()
    {
        return $this->belongsTo(ProductProxy::modelClass());
    }

    /**
     * Get the lead that owns the lead product.
     */
    public function lead()
    {
        return $this->belongsTo(LeadProxy::modelClass());
    }

    /**
     * Get the customer full name.
     */
    public function getNameAttribute()
    {
        return $this->product?->name ?? '';
    }

    /**
     * @return array
     */
    public function toArray()
    {
        $array = parent::toArray();

        $array['name'] = $this->name;
        $array['auura_scheme_id'] = $this->product?->auura_scheme_id;
        $array['partner_name'] = $this->product?->partner_name;
        $array['chit_value'] = $this->product?->chit_value;
        $array['chit_type'] = $this->product?->chit_type;
        $array['auction_method'] = $this->product?->auction_method;
        $array['start_date'] = $this->product?->start_date ? Carbon::parse($this->product->start_date)->format('d M Y') : null;
        $array['max_ceiling_value'] = $this->product?->max_ceiling_value;
        $array['min_ceiling_value'] = $this->product?->min_ceiling_value;
        $array['auura_assignment_id'] = $this->auura_assignment_id;

        return $array;
    }
}
