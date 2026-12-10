<?php

namespace Webkul\Admin\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\User\Models\Group;

class LeadResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request
     * @return array
     */
    public function toArray($request)
    {
        $key = 'lead_viewers_'.$this->id;
        $viewers = cache()->get($key, []);
        $activeViewers = array_filter($viewers, function ($v) {
            return $v['last_ping'] >= (time() - 15);
        });

        $effectiveLeadValue = (float) $this->lead_value;
        if ($effectiveLeadValue <= 0 && $this->products->isNotEmpty()) {
            $effectiveLeadValue = (float) $this->products->sum('amount');
        }

        $branchVal = $this->branch;
        $branchId = null;
        $branchName = null;
        if ($branchVal) {
            $branchId = is_numeric($branchVal) ? (int) $branchVal : null;
            $branchGroup = Group::find($branchVal);
            if (! $branchGroup && $branchId) {
                $branchOpt = AttributeOption::find($branchVal);
                if ($branchOpt) {
                    $branchGroup = Group::where('name', 'like', '%'.$branchOpt->name.'%')->first();
                }
            }
            if ($branchGroup) {
                $branchId = $branchGroup->id;
                $branchName = $branchGroup->name;
            }
        }
        if (! $branchId && $this->relationLoaded('attribute_values')) {
            $branchAttrVal = $this->attribute_values->first(fn ($v) => in_array($v->attribute?->code, ['branch', 'branches', 'lead_branch']));
            if ($branchAttrVal) {
                $rawVal = $branchAttrVal->integer_value ?? $branchAttrVal->text_value;
                if ($rawVal) {
                    $branchGroup = Group::find($rawVal);
                    if (! $branchGroup && is_numeric($rawVal)) {
                        $branchOpt = AttributeOption::find($rawVal);
                        if ($branchOpt) {
                            $branchGroup = Group::where('name', 'like', '%'.$branchOpt->name.'%')->first();
                        }
                    }
                    if ($branchGroup) {
                        $branchId = $branchGroup->id;
                        $branchName = $branchGroup->name;
                    }
                }
            }
        }
        if (! $branchId && $this->user && $this->user->groups->isNotEmpty()) {
            $firstGrp = $this->user->groups->first();
            $branchId = $firstGrp->id;
            $branchName = $firstGrp->name;
        }
        if (! $branchId && $this->relationLoaded('activities')) {
            $lastRouteAct = $this->activities->where('title', 'like', '%Branch Routed%')->sortByDesc('id')->first();
            if ($lastRouteAct && preg_match('/Branch Routed:\s*(.+)/i', $lastRouteAct->title, $m)) {
                $routedName = trim($m[1]);
                $matchedGroup = Group::where('name', 'like', "%{$routedName}%")->first();
                if ($matchedGroup) {
                    $branchId = $matchedGroup->id;
                    $branchName = $matchedGroup->name;
                }
            }
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'lead_value' => $effectiveLeadValue,
            'formatted_lead_value' => core()->formatBasePrice($effectiveLeadValue),
            'chit_value' => $effectiveLeadValue,
            'branch' => $branchId,
            'branch_id' => $branchId,
            'branch_name' => $branchName,
            'status' => $this->status,
            'expected_close_date' => $this->expected_close_date,
            'rotten_days' => (int) $this->rotten_days,
            'closed_at' => $this->closed_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'person' => $this->person ? new PersonResource($this->person) : null,
            'user' => $this->user ? new UserResource($this->user) : null,
            'type' => $this->type ? new TypeResource($this->type) : null,
            'source' => $this->source ? new SourceResource($this->source) : null,
            'pipeline' => $this->pipeline ? new PipelineResource($this->pipeline) : null,
            'stage' => $this->stage ? new StageResource($this->stage) : null,
            'tags' => TagResource::collection($this->tags),
            'city_pincode' => $this->city_pincode,
            'products' => $this->products->map(function ($leadProduct) {
                return [
                    'id' => $leadProduct->id,
                    'product_id' => $leadProduct->product_id,
                    'name' => $leadProduct->name ?? $leadProduct->product?->name,
                    'partner_name' => $leadProduct->product?->partner_name,
                    'chit_value' => $leadProduct->product?->chit_value ?? $leadProduct->price,
                    'chit_type' => $leadProduct->product?->chit_type,
                    'auction_method' => $leadProduct->product?->auction_method,
                    'start_date' => $leadProduct->product?->start_date ? Carbon::parse($leadProduct->product->start_date)->format('d M Y') : null,
                    'price' => $leadProduct->price,
                    'amount' => $leadProduct->amount,
                    'auura_scheme_id' => $leadProduct->product?->auura_scheme_id,
                    'auura_assignment_id' => $leadProduct->auura_assignment_id,
                ];
            })->values(),
            'active_viewers' => array_values($activeViewers),
            'enquiry_schemes' => $this->enquiry_schemes ? $this->enquiry_schemes->map(fn ($e) => [
                'id' => $e->id,
                'status' => $e->status,
                'scheme_name' => $e->scheme_name,
                'scheme_id' => $e->scheme_id,
                'plan' => $e->plan,
                'chit_value' => $e->chit_value,
            ])->values() : [],
        ];
    }
}
