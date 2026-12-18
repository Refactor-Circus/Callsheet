<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Book\Actions\FindDuplicateContactsAction;
use RefactorCircus\Callsheet\Domains\Book\Data\FindDuplicateContactsData;
use RefactorCircus\Callsheet\Domains\Book\Resources\DuplicateCandidateResource;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Mcp\Request;

final class FindDuplicateContactsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', ContactModel::class);
    }

    protected function rules(): array
    {
        return FindDuplicateContactsData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(FindDuplicateContactsAction::class)->execute($this->viewer(), FindDuplicateContactsData::fromValidated($validated));

        return DuplicateCandidateResource::collection($result)->toStructuredResponse();
    }
}
