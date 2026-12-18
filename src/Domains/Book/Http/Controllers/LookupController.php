<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\LookupAddressesRequest;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\LookupContactsRequest;

final class LookupController
{
    /**
     * Look up contacts by id.
     *
     * One row per id asked for: ok with the contact, not_found or forbidden.
     */
    public function contacts(LookupContactsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Look up addresses by id.
     *
     * One row per id asked for: ok with the address, not_found or forbidden.
     */
    public function addresses(LookupAddressesRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
