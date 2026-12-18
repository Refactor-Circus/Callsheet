<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Contact\Actions\CreateContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Data\CreateContactData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Mcp\Request;
use RefactorCircus\Callsheet\Support\Results;

final class CreateContactMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', ContactModel::class);
    }

    protected function rules(): array
    {
        return CreateContactData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = Results::of(app(CreateContactAction::class)->execute($this->viewer(), CreateContactData::fromValidated($validated)), ContactModel::class)->load(['addresses', 'contactPoints']);

        return (new ContactResource($result))->toStructuredResponse();
    }
}
