<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Requests\CreateAddressMcpRequest;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('create-address')]
#[Description('Add a postal address to a contact. Which fields are required and what administrative_area holds depend on the country: call show-country first for any country but US, and pass ISO 3166-1 alpha-2 codes. Adding the same address again returns it with the purposes merged. Use the returned id as address_id.')]
final class CreateAddressTool extends Tool
{
    public function handle(CreateAddressMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'contact_id' => $schema->string()->required(),
            ...Schemas::addressFields($schema, true),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return AddressResource::structuredSchema($schema);
    }
}
