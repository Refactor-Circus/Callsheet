<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\ShowStatsRequest;

final class StatsController
{
    /**
     * Show address book statistics.
     *
     * Counts over the contacts the user may view, the contacts changed last and
     * the addresses that need attention.
     */
    public function show(ShowStatsRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
