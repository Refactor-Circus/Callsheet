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
    /**
     * List default addresses.
     *
     * The holder's default address for each purpose.
     */
    public function index(IndexDefaultsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Set the default address for a purpose.
     */
    public function update(UpdateDefaultRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Clear the default address for a purpose.
     */
    public function destroy(DestroyDefaultRequest $request): Response
    {
        return $request->persist();
    }

    /**
     * Resolve the address for a purpose.
     *
     * The explicit address, else the holder's default, else a scope's or one on
     * file, as a snapshot with readiness issues; null when nothing resolves.
     */
    public function resolve(ShowResolvedAddressRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
