<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Requests\FindDuplicateContactsMcpRequest;
use RefactorCircus\Callsheet\Domains\Book\Resources\DuplicateCandidateResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('find-duplicate-contacts')]
#[Description('Find likely duplicate contacts in your book, or a shared scope\'s (scope_type + scope_id), or of one contact (contact_id), best match first, with the reasons. Review them, then merge-contacts.')]
final class FindDuplicateContactsTool extends Tool
{
    public function handle(FindDuplicateContactsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            ...Schemas::scope($schema),
            'contact_id' => $schema->string()->description('Only duplicates of this contact.'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return DuplicateCandidateResource::collectionSchema($schema);
    }
}
