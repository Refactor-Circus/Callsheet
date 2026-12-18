<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests\ShowSelfMcpRequest;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('show-self')]
#[Description('Show your own contact card (created on first use), with your addresses and contact points.')]
final class ShowSelfTool extends Tool
{
    public function handle(ShowSelfMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ContactResource::structuredSchema($schema);
    }
}
