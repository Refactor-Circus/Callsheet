<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Actions\MergeContactsAction;
use RefactorCircus\Callsheet\Domains\Book\Data\MergeContactsData;
use RefactorCircus\Callsheet\Domains\Book\Data\MergedContactsData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Http\Request;
use RefactorCircus\Callsheet\Support\Results;

final class MergeContactsRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allowsMerge();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return MergeContactsData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(MergeContactsAction::class)->execute(MergeContactsData::fromValidated($validated));

        $merged = Results::of($result, MergedContactsData::class);

        return (new ContactResource($merged->survivor->load(['addresses', 'contactPoints'])))->additional(['meta' => ['id_map' => (object) $merged->idMap]])->response();
    }

    /**
     * Merging needs `merge` on every contact named; one the actor may not
     * see is not found.
     */
    private function allowsMerge(): bool
    {
        $ids = array_values(array_filter([$this->input('survivor_id'), ...(array) $this->input('merged_ids', [])], is_string(...)));
        $contacts = ContactModel::query()->whereKey($ids)->get();

        foreach ($contacts as $contact) {
            if (! $this->viewable($contact)) {
                return false;
            }
        }

        return $this->allowsEach('merge', $contacts);
    }
}
