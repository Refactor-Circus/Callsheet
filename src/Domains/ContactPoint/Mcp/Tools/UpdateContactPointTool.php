<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Requests\UpdateContactPointMcpRequest;
use RefactorCircus\Callsheet\Domains\ContactPoint\Resources\ContactPointResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('update-contact-point')]
#[Description('Change a contact point\'s value, purposes, label or primary flag. A changed value loses its verification.')]
final class UpdateContactPointTool extends Tool
{
    public function handle(UpdateContactPointMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'contact_point_id' => $schema->string()->required(),
            ...Schemas::contactPointFields($schema, false),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ContactPointResource::structuredSchema($schema);
    }
}
