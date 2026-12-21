<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Address\Actions\UpdateAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Data\UpdateAddressData;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class UpdateAddressMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->changeable('update', $this->address());
    }

    protected function rules(): array
    {
        return ['address_id' => ['required', 'string', 'size:26']] + UpdateAddressData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(UpdateAddressAction::class)->execute($this->address(), UpdateAddressData::fromValidated($validated));

        return (new AddressResource($result))->toStructuredResponse();
    }
}
