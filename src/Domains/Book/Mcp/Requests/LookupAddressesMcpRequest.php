<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Book\Actions\LookupAddressesAction;
use RefactorCircus\Callsheet\Domains\Book\Data\LookupData;
use RefactorCircus\Callsheet\Domains\Book\Resources\LookupRowResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class LookupAddressesMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize();
    }

    protected function rules(): array
    {
        return LookupData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(LookupAddressesAction::class)->execute($this->viewer(), LookupData::fromValidated($validated));

        return LookupRowResource::collection($result)->toStructuredResponse();
    }
}
