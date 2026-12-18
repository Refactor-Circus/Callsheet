<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Requests\UpdateAddressMcpRequest;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('update-address')]
#[Description('Change an address. The result is validated against its country again; changing a postal field clears its verification.')]
final class UpdateAddressTool extends Tool
{
    public function handle(UpdateAddressMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'address_id' => $schema->string()->required(),
            ...Schemas::addressFields($schema, false),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return AddressResource::structuredSchema($schema);
    }
}
