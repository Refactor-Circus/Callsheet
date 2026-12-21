<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Address\Actions\ListCountriesAction;
use RefactorCircus\Callsheet\Domains\Address\Resources\CountryResource;
use RefactorCircus\Callsheet\Http\Request;

final class IndexCountriesRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize();
    }

    public function persist(): JsonResponse
    {
        $result = app(ListCountriesAction::class)->execute(app()->getLocale());

        return CountryResource::collection($result)->response();
    }
}
