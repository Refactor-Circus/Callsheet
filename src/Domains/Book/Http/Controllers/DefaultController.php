<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\DestroyDefaultRequest;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\IndexDefaultsRequest;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\ShowResolvedAddressRequest;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\UpdateDefaultRequest;

final class DefaultController
{
    public function index(IndexDefaultsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    public function update(UpdateDefaultRequest $request): JsonResponse
    {
        return $request->persist();
    }

    public function destroy(DestroyDefaultRequest $request): Response
    {
        return $request->persist();
    }

    public function resolve(ShowResolvedAddressRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
