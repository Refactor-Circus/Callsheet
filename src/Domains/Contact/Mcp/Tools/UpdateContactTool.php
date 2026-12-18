<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests\UpdateContactMcpRequest;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('update-contact')]
#[Description('Change a contact\'s names, organization, label or sharing (scope_type + scope_id, or null scope to unshare). Only the fields sent change. A contact shared with you must be copied (copy-contact) before you can change it.')]
final class UpdateContactTool extends Tool
{
    public function handle(UpdateContactMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'contact_id' => $schema->string()->required(),
            ...Schemas::contactFields($schema),
            ...Schemas::scope($schema),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ContactResource::structuredSchema($schema);
    }
}
