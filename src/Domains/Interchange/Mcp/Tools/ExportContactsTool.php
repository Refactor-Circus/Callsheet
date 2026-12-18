<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Interchange\Mcp\Requests\ExportContactsMcpRequest;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('export-contacts')]
#[Description('Export the contacts you may see as vCard 4.0 text (or jCard JSON), filtered like list-contacts or by ids.')]
final class ExportContactsTool extends Tool
{
    public function handle(ExportContactsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'format' => $schema->string()->enum(['vcard', 'jcard']),
            'q' => $schema->string(),
            'owner' => $schema->string()->enum(['me']),
            'ids' => $schema->array()->items($schema->string()),
            ...Schemas::scope($schema),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ['data' => $schema->object(['format' => $schema->string()->required(), 'count' => $schema->integer()->required(), 'body' => $schema->string()->required()])->required()];
    }
}
