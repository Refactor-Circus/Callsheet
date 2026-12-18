<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Address\Actions\CreateAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Data\CreateAddressData;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class CreateAddressMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->changeable('update', $this->contact());
    }

    protected function rules(): array
    {
        return ['contact_id' => ['required', 'string', 'size:26']] + CreateAddressData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(CreateAddressAction::class)->execute($this->contact(), CreateAddressData::fromValidated($validated));

        return (new AddressResource($result))->toStructuredResponse();
    }
}
