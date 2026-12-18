<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Contact\Data\ListContactsData;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests\ListContactsMcpRequest;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('list-contacts')]
#[Description('List the contacts you may see: your own, then those shared with your teams, your self card first. Filter with q (names, organization, label), kind, owner=me or a scope. Each row\'s id is the contact_id other tools take. Paginated.')]
final class ListContactsTool extends Tool
{
    public function handle(ListContactsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'q' => $schema->string()->description('Matches names, organization and label.'),
            'kind' => $schema->string()->enum(['person', 'organization']),
            'owner' => $schema->string()->enum(['me'])->description('Only contacts you own.'),
            ...Schemas::scope($schema),
            ...ListContactsData::pagination()->schema($schema),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ContactResource::collectionSchema($schema, ListContactsData::pagination());
    }
}
