<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Requests\RemoveContactPointMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('remove-contact-point')]
#[Description('Remove a phone, email, URL or handle from its contact.')]
final class RemoveContactPointTool extends Tool
{
    public function handle(RemoveContactPointMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'contact_point_id' => $schema->string()->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ['deleted' => $schema->boolean()->required()];
    }
}
