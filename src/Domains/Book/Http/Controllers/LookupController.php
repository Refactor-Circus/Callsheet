<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\LookupAddressesRequest;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\LookupContactsRequest;

final class LookupController
{
    public function contacts(LookupContactsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    public function addresses(LookupAddressesRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
