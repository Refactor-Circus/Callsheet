<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests\CopyContactMcpRequest;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('copy-contact')]
#[Description('Copy a contact you can see (such as one shared with your team) into your own book, or another scope you belong to, so you can change it. Verification results are not copied.')]
final class CopyContactTool extends Tool
{
    public function handle(CopyContactMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'contact_id' => $schema->string()->required(),
            'label' => $schema->string(),
            ...Schemas::scope($schema),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ContactResource::structuredSchema($schema);
    }
}
