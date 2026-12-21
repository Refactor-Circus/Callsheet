<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Address\Data\ListAddressesData;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Requests\ListAddressesMcpRequest;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Domains\Book\Resources\ResolvedAddressResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('list-addresses')]
#[Description('List the addresses you may use, optionally for one purpose (shipping, billing...): your default for it first, then most recently changed. meta.on_file holds read-only addresses on file elsewhere (id null; pass them by value, not by address_id). Filter with q. Paginated.')]
final class ListAddressesTool extends Tool
{
    public function handle(ListAddressesMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'purpose' => $schema->string()->description('Only addresses for this purpose (or for any purpose).'),
            'q' => $schema->string()->description('Matches names, organization, label, first line, locality and postal code.'),
            'contact_id' => $schema->string()->description('Only this contact\'s addresses.'),
            ...ListAddressesData::pagination()->schema($schema),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [...AddressResource::collectionSchema($schema, ListAddressesData::pagination()), 'meta' => $schema->object(['current_page' => $schema->integer()->required(), 'last_page' => $schema->integer()->required(), 'per_page' => $schema->integer()->required(), 'total' => $schema->integer()->required(), 'on_file' => $schema->array()->items($schema->object(ResolvedAddressResource::schema($schema)))->description('Read-only; id is null.')->required()])->required()];
    }
}
