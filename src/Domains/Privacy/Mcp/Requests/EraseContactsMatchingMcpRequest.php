<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Privacy\Actions\EraseContactsMatchingAction;
use RefactorCircus\Callsheet\Domains\Privacy\Data\EraseContactsMatchingData;
use RefactorCircus\Callsheet\Mcp\Request;
use RefactorCircus\Callsheet\Support\Morphs;

final class EraseContactsMatchingMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allowsErasure();
    }

    protected function rules(): array
    {
        return EraseContactsMatchingData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(EraseContactsMatchingAction::class)->execute(EraseContactsMatchingData::fromValidated($validated));

        return Response::structured(['data' => ['erased' => (object) (is_array($result) ? $result : [])]]);
    }

    /**
     * Erasing needs callsheet.privacy.erase in every book named.
     */
    private function allowsErasure(): bool
    {
        $morphs = app(Morphs::class);

        foreach ((array) $this->get('books', []) as $book) {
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
