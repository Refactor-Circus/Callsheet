<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Contact\Actions\ListContactsAction;
use RefactorCircus\Callsheet\Domains\Contact\Data\ListContactsData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class ListContactsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', ContactModel::class);
    }

    protected function rules(): array
    {
        return ListContactsData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(ListContactsAction::class)->execute($this->viewer(), ListContactsData::fromValidated($validated));

        return ContactResource::collection($result)->toStructuredResponse();
    }
}
