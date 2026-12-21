<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Requests\ListCountriesMcpRequest;
use RefactorCircus\Callsheet\Domains\Address\Resources\CountryResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('list-countries')]
#[Description('List the countries addresses may be in, as ISO 3166-1 alpha-2 codes with names.')]
final class ListCountriesTool extends Tool
{
    public function handle(ListCountriesMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return CountryResource::collectionSchema($schema);
    }
}
