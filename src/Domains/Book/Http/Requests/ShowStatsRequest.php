<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Actions\ShowStatsAction;
use RefactorCircus\Callsheet\Domains\Book\Resources\StatsResource;
use RefactorCircus\Callsheet\Http\Request;

final class ShowStatsRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allowsAbility('callsheet.stats.view');
    }

    public function persist(): JsonResponse
    {
        $result = app(ShowStatsAction::class)->execute($this->viewer());

        return (new StatsResource($result))->response();
    }
}
