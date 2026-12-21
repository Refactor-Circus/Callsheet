<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Address\Actions\CheckAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Data\CheckAddressData;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressCheckResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class CheckAddressMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize();
    }

    protected function rules(): array
    {
        return CheckAddressData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(CheckAddressAction::class)->execute(CheckAddressData::fromValidated($validated));

        return (new AddressCheckResource($result))->toStructuredResponse();
    }
}
