<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Address\Actions\ListCountriesAction;
use RefactorCircus\Callsheet\Domains\Address\Resources\CountryResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class ListCountriesMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(ListCountriesAction::class)->execute(app()->getLocale());

        return CountryResource::collection($result)->toStructuredResponse();
    }
}
