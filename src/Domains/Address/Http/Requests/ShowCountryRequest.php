<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Address\Actions\ShowCountryAction;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressFormatResource;
use RefactorCircus\Callsheet\Http\Request;

final class ShowCountryRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize();
    }

    public function persist(): JsonResponse
    {
        $result = app(ShowCountryAction::class)->execute($this->countryCode(), app()->getLocale());

        return (new AddressFormatResource($result))->response();
    }
}
