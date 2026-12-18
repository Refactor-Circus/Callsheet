<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Privacy\Actions\EraseContactsMatchingAction;
use RefactorCircus\Callsheet\Domains\Privacy\Data\EraseContactsMatchingData;
use RefactorCircus\Callsheet\Http\Request;
use RefactorCircus\Callsheet\Support\Morphs;

final class EraseContactsMatchingRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allowsErasure();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return EraseContactsMatchingData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(EraseContactsMatchingAction::class)->execute(EraseContactsMatchingData::fromValidated($validated));

        return response()->json(['data' => ['erased' => (object) (is_array($result) ? $result : [])]]);
    }

    /**
     * Erasing needs callsheet.privacy.erase in every book named.
     */
    private function allowsErasure(): bool
    {
        $morphs = app(Morphs::class);

        foreach ((array) $this->input('books', []) as $book) {
            if (! is_array($book) || ! is_string($book['type'] ?? null) || ! is_string($book['id'] ?? null)) {
                continue;
            }

            $model = $morphs->find(($book['book'] ?? null) === 'scope' ? ['scopes'] : ['owners'], $book['type'], $book['id']);

            if (! $this->allowsAbility('callsheet.privacy.erase', $model)) {
                return false;
            }
        }

        return true;
    }
}
