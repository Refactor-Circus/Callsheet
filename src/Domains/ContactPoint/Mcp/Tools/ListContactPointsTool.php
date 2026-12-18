<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Requests\ListContactPointsMcpRequest;
use RefactorCircus\Callsheet\Domains\ContactPoint\Resources\ContactPointResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('list-contact-points')]
#[Description('List a contact\'s phones, emails, URLs and handles, primary first. Values are masked unless you may edit the contact; each id is the contact_point_id other tools take.')]
final class ListContactPointsTool extends Tool
{
    public function handle(ListContactPointsMcpRequest $request): Response|ResponseFactory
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
        return ContactPointResource::collectionSchema($schema);
    }
}
