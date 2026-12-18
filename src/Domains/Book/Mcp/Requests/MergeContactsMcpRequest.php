<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Book\Actions\MergeContactsAction;
use RefactorCircus\Callsheet\Domains\Book\Data\MergeContactsData;
use RefactorCircus\Callsheet\Domains\Book\Data\MergedContactsData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Mcp\Request;
use RefactorCircus\Callsheet\Support\Results;

final class MergeContactsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allowsMerge();
    }

    protected function rules(): array
    {
        return MergeContactsData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(MergeContactsAction::class)->execute(MergeContactsData::fromValidated($validated));

        $merged = Results::of($result, MergedContactsData::class);

        return (new ContactResource($merged->survivor->load(['addresses', 'contactPoints'])))->additional(['meta' => ['id_map' => (object) $merged->idMap]])->toStructuredResponse();
    }

    /**
     * Merging needs `merge` on every contact named; one the actor may not
     * see is not found.
     */
    private function allowsMerge(): bool
    {
        $ids = array_values(array_filter([$this->get('survivor_id'), ...(array) $this->get('merged_ids', [])], is_string(...)));
        $contacts = ContactModel::query()->whereKey($ids)->get();

        foreach ($contacts as $contact) {
            if (! $this->viewable($contact)) {
                return false;
            }
        }

        return $this->allowsEach('merge', $contacts);
    }
}
