<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Requests\LookupAddressesMcpRequest;
use RefactorCircus\Callsheet\Domains\Book\Resources\LookupRowResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('lookup-addresses')]
#[Description('Fetch many addresses by id at once: one row per id in the order sent, with status ok, not_found or forbidden.')]
final class LookupAddressesTool extends Tool
{
    public function handle(LookupAddressesMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            ...Schemas::ids($schema),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return LookupRowResource::collectionSchema($schema);
    }
}
