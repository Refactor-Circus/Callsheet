<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests\DeleteContactMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('delete-contact')]
#[Description('Delete a contact with its addresses and contact points, clearing any defaults that pointed at them. Your self card cannot be deleted.')]
final class DeleteContactTool extends Tool
{
    public function handle(DeleteContactMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'contact_id' => $schema->string()->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ['deleted' => $schema->boolean()->required()];
    }
}
