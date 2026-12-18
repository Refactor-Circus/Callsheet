<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Requests\AddContactPointMcpRequest;
use RefactorCircus\Callsheet\Domains\ContactPoint\Resources\ContactPointResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('add-contact-point')]
#[Description('Add a phone, email, URL or handle to a contact. Phones are stored as E.164: pass country for a number without its +code. Adding one the contact already has returns the existing point.')]
final class AddContactPointTool extends Tool
{
    public function handle(AddContactPointMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'contact_id' => $schema->string()->required(),
            ...Schemas::contactPointFields($schema, true),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ContactPointResource::structuredSchema($schema);
    }
}
