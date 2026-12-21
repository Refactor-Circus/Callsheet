<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Book\Actions\ShowStatsAction;
use RefactorCircus\Callsheet\Domains\Book\Resources\StatsResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class CallsheetStatsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allowsAbility('callsheet.stats.view');
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(ShowStatsAction::class)->execute($this->viewer());

        return (new StatsResource($result))->toStructuredResponse();
    }
}
