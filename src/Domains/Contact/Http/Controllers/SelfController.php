<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Contact\Http\Requests\ShowSelfRequest;

final class SelfController
{
    /**
     * Show the user's own card.
     *
     * Created on first use.
     */
    public function show(ShowSelfRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
