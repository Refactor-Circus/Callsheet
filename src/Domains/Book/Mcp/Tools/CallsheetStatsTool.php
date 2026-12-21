<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Requests\CallsheetStatsMcpRequest;
use RefactorCircus\Callsheet\Domains\Book\Resources\StatsResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('callsheet-stats')]
#[Description('Count the contacts, addresses and contact points you may see, by country, verification status and kind.')]
final class CallsheetStatsTool extends Tool
{
    public function handle(CallsheetStatsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return StatsResource::structuredSchema($schema);
    }
}
