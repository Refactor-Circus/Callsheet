<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Http\Requests\ShowStatsRequest;

final class StatsController
{
    public function show(ShowStatsRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
