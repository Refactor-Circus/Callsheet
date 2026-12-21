<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Requests\ShowCountryMcpRequest;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressFormatResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('show-country')]
#[Description('Show a country\'s address format: the fields it uses and requires in order, their labels (State, Prefecture, Eircode...), the postal code pattern, and its subdivisions with the codes to store in administrative_area. Call it before create-address for any country but US.')]
final class ShowCountryTool extends Tool
{
    public function handle(ShowCountryMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'country_code' => $schema->string()->description('ISO 3166-1 alpha-2.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return AddressFormatResource::structuredSchema($schema);
    }
}
