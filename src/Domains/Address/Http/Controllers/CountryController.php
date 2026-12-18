<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Address\Http\Requests\IndexCountriesRequest;
use RefactorCircus\Callsheet\Domains\Address\Http\Requests\ShowCountryRequest;

final class CountryController
{
    public function index(IndexCountriesRequest $request): JsonResponse
    {
        return $request->persist();
    }

    public function show(ShowCountryRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
