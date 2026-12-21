<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Contact\Actions\UpdateContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Data\UpdateContactData;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class UpdateContactMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->changeable('update', $this->contact());
    }

    protected function rules(): array
    {
        return ['contact_id' => ['required', 'string', 'size:26']] + UpdateContactData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(UpdateContactAction::class)->execute($this->contact(), UpdateContactData::fromValidated($validated));

        return (new ContactResource($result))->toStructuredResponse();
    }
}
