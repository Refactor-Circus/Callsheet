<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Requests\DeleteAddressMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('delete-address')]
#[Description('Delete an address, clearing any defaults that pointed at it.')]
final class DeleteAddressTool extends Tool
{
    public function handle(DeleteAddressMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'address_id' => $schema->string()->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ['deleted' => $schema->boolean()->required()];
    }
}
