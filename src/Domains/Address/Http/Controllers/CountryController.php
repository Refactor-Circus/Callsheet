<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Address\Http\Requests\IndexCountriesRequest;
use RefactorCircus\Callsheet\Domains\Address\Http\Requests\ShowCountryRequest;

final class CountryController
{
    /**
     * List countries.
     *
     * The countries addresses may use, named in the request locale.
     */
    public function index(IndexCountriesRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show a country's address format.
     *
     * The fields the country uses, in order, which are required, their labels
     * (State, Prefecture, County...), the postal code pattern and the
     * subdivisions. Clients build address forms from this.
     */
    public function show(ShowCountryRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
