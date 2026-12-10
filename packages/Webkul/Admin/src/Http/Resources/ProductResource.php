<?php

namespace Webkul\Admin\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'partner_name' => $this->partner_name,
            'chit_value' => $this->chit_value,
            'chit_type' => $this->chit_type,
            'auction_method' => $this->auction_method,
            'start_date' => $this->start_date ? Carbon::parse($this->start_date)->format('d M Y') : null,
            'max_ceiling_value' => $this->max_ceiling_value,
            'min_ceiling_value' => $this->min_ceiling_value,
            'auura_scheme_id' => $this->auura_scheme_id,
            'status' => $this->status ?? 'ACTIVE',
            'description' => $this->description,
            'sku' => $this->sku,
            'price' => $this->price ?? $this->chit_value,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
