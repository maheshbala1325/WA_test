<?php

namespace Webkul\Admin\Http\Controllers\Contact\Persons;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Event;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Contact\Repositories\PersonRepository;

class TagController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(protected PersonRepository $personRepository) {}

    /**
     * Store a newly created resource in storage.
     */
    public function attach(int $id): JsonResponse
    {
        Event::dispatch('persons.tag.create.before', $id);

        $person = $this->personRepository->find($id);
        $tagId = request()->input('tag_id');

        if (! $person->tags->contains($tagId)) {
            $person->tags()->attach($tagId);
        }

        // Sync tag to all connected leads for this person
        if ($person->leads && $person->leads->isNotEmpty()) {
            foreach ($person->leads as $lead) {
                if (! $lead->tags->contains($tagId)) {
                    $lead->tags()->attach($tagId);
                }
            }
        }

        Event::dispatch('persons.tag.create.after', $person);

        return response()->json([
            'message' => trans('admin::app.contacts.persons.view.tags.create-success'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function detach(int $personId): JsonResponse
    {
        Event::dispatch('persons.tag.delete.before', $personId);

        $person = $this->personRepository->find($personId);
        $tagId = request()->input('tag_id');

        $person->tags()->detach($tagId);

        // Sync tag detachment from all connected leads for this person
        if ($person->leads && $person->leads->isNotEmpty()) {
            foreach ($person->leads as $lead) {
                $lead->tags()->detach($tagId);
            }
        }

        Event::dispatch('persons.tag.delete.after', $person);

        return response()->json([
            'message' => trans('admin::app.contacts.persons.view.tags.destroy-success'),
        ]);
    }
}
