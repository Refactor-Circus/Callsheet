<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Privacy\Mcp\Requests\ExportMyDataMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('export-my-data')]
#[Description('Export everything the address book holds about you: your self card, your contacts with their addresses and contact points, and your defaults, plus the same as vCard.')]
final class ExportMyDataTool extends Tool
{
    public function handle(ExportMyDataMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ['data' => $schema->object()->required(), 'vcard' => $schema->string()->required()];
    }
}
