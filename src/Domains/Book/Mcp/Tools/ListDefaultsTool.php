<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Requests\ListDefaultsMcpRequest;
use RefactorCircus\Callsheet\Domains\Book\Resources\DefaultAddressResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('list-defaults')]
#[Description('List your default address per purpose (or a team\'s, with holder_type + holder_id).')]
final class ListDefaultsTool extends Tool
{
    public function handle(ListDefaultsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            ...Schemas::holder($schema),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DefaultAddressResource::collectionSchema($schema);
    }
}
