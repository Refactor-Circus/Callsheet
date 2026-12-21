<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Requests\SetDefaultAddressMcpRequest;
use RefactorCircus\Callsheet\Domains\Book\Resources\DefaultAddressResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('set-default-address')]
#[Description('Make an address (address_id) your default for a purpose such as shipping or billing, replacing the previous one; or a team\'s default with holder_type + holder_id.')]
final class SetDefaultAddressTool extends Tool
{
    public function handle(SetDefaultAddressMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'purpose' => $schema->string()->required(),
            'address_id' => $schema->string()->required(),
            ...Schemas::holder($schema),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DefaultAddressResource::structuredSchema($schema);
    }
}
