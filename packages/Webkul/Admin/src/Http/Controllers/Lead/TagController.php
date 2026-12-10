<?php

namespace Webkul\Admin\Http\Controllers\Lead;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Event;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Lead\Repositories\LeadRepository;

class TagController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(protected LeadRepository $leadRepository) {}

    /**
     * Store a newly created resource in storage.
     *
     * @param  int  $id
     */
    public function attach($id): JsonResponse
    {
        Event::dispatch('leads.tag.create.before', $id);

        $lead = $this->leadRepository->find($id);
        $tagId = request()->input('tag_id');

        if (! $lead->tags->contains($tagId)) {
            $lead->tags()->attach($tagId);
        }

        // Sync tag to the connected contact person
        if ($lead->person && ! $lead->person->tags->contains($tagId)) {
            $lead->person->tags()->attach($tagId);
        }

        Event::dispatch('leads.tag.create.after', $lead);

        return response()->json([
            'message' => trans('admin::app.leads.view.tags.create-success'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $leadId
     */
    public function detach($leadId): JsonResponse
    {
        Event::dispatch('leads.tag.delete.before', $leadId);

        $lead = $this->leadRepository->find($leadId);
        $tagId = request()->input('tag_id');

        $lead->tags()->detach($tagId);

        // If no other connected lead for this person still has this tag, detach from contact person
        if ($lead->person) {
            $hasOtherLeadWithTag = $lead->person->leads()
                ->where('leads.id', '!=', $lead->id)
                ->whereHas('tags', fn ($q) => $q->where('tags.id', $tagId))
                ->exists();

            if (! $hasOtherLeadWithTag) {
                $lead->person->tags()->detach($tagId);
            }
        }

        Event::dispatch('leads.tag.delete.after', $lead);

        return response()->json([
            'message' => trans('admin::app.leads.view.tags.destroy-success'),
        ]);
    }
}
