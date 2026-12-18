<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Book\Actions\SetDefaultAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Data\SetDefaultAddressData;
use RefactorCircus\Callsheet\Domains\Book\Resources\DefaultAddressResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class SetDefaultAddressMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->holderAllowed();
    }

    protected function rules(): array
    {
        return SetDefaultAddressData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(SetDefaultAddressAction::class)->execute($this->viewer(), SetDefaultAddressData::fromValidated($validated));

        return (new DefaultAddressResource($result))->toStructuredResponse();
    }
}
