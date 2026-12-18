<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Address\Actions\ApplyAddressSuggestionAction;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class ApplyAddressSuggestionMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->changeable('update', $this->address());
    }

    protected function rules(): array
    {
        return ['address_id' => ['required', 'string', 'size:26']];
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(ApplyAddressSuggestionAction::class)->execute($this->address());

        return (new AddressResource($result))->toStructuredResponse();
    }
}
