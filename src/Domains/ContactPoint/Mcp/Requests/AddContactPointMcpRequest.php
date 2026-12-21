<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\AddContactPointAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\AddContactPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Resources\ContactPointResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class AddContactPointMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->changeable('update', $this->contact());
    }

    protected function rules(): array
    {
        return ['contact_id' => ['required', 'string', 'size:26']] + AddContactPointData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(AddContactPointAction::class)->execute($this->contact(), AddContactPointData::fromValidated($validated));

        return (new ContactPointResource($result))->toStructuredResponse();
    }
}
