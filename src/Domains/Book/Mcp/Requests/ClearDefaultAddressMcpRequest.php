<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Book\Actions\ClearDefaultAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Data\ClearDefaultAddressData;
use RefactorCircus\Callsheet\Mcp\Request;

final class ClearDefaultAddressMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->holderAllowed();
    }

    protected function rules(): array
    {
        return ClearDefaultAddressData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        app(ClearDefaultAddressAction::class)->execute($this->viewer(), ClearDefaultAddressData::fromValidated($validated));

        return Response::structured(['data' => ['deleted' => true]]);
    }
}
