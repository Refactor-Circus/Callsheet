<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Address\Actions\ShowCountryAction;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressFormatResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class ShowCountryMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize();
    }

    protected function rules(): array
    {
        return ['country_code' => ['required', 'string', 'size:2']];
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(ShowCountryAction::class)->execute($this->countryCode(), app()->getLocale());

        return (new AddressFormatResource($result))->toStructuredResponse();
    }
}
