<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\FindDuplicateContactsRequest;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\MergeContactsRequest;

final class DuplicateController
{
    /**
     * Find duplicate contacts.
     *
     * Candidate pairs scored from 0 to 1, with the reasons (name, email, phone,
     * address, organization).
     */
    public function index(FindDuplicateContactsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Merge contacts.
     *
     * Moves the merged contacts' addresses, contact points and defaults onto the
     * survivor and deletes them. `meta.id_map` maps each old id to the
     * survivor's.
     */
    public function merge(MergeContactsRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
