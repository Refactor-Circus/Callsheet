<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Book\Actions\ListDefaultsAction;
use RefactorCircus\Callsheet\Domains\Book\Data\ListDefaultsData;
use RefactorCircus\Callsheet\Domains\Book\Resources\DefaultAddressResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class ListDefaultsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->holderAllowed();
    }

    protected function rules(): array
    {
        return ListDefaultsData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(ListDefaultsAction::class)->execute($this->viewer(), ListDefaultsData::fromValidated($validated));

        return DefaultAddressResource::collection($result)->toStructuredResponse();
    }
}
