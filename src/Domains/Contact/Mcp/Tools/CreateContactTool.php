<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests\CreateContactMcpRequest;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('create-contact')]
#[Description('Create a contact in your address book, or shared with one of your teams (scope_type + scope_id), optionally with addresses and contact points in one call. Answers possible_duplicates to review. Use the returned id as contact_id.')]
final class CreateContactTool extends Tool
{
    public function handle(CreateContactMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            ...Schemas::contactFields($schema),
            ...Schemas::scope($schema),
            'addresses' => $schema->array()->items($schema->object(Schemas::addressFields($schema, true)))->description('Each validated against its country, as create-address does.'),
            'contact_points' => $schema->array()->items($schema->object(Schemas::contactPointFields($schema, true))),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ContactResource::structuredSchema($schema);
    }
}
