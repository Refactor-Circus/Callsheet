<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\FindDuplicateContactsRequest;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\MergeContactsRequest;

final class DuplicateController
{
    public function index(FindDuplicateContactsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    public function merge(MergeContactsRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
