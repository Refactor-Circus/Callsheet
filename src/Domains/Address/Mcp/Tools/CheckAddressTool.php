<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Requests\CheckAddressMcpRequest;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressCheckResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('check-address')]
#[Description('Check address fields against their country\'s rules, and readiness for purposes, without saving anything. Answers errors per field, readiness issues and the formatted address.')]
final class CheckAddressTool extends Tool
{
    public function handle(CheckAddressMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            ...Schemas::addressFields($schema, true),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return AddressCheckResource::structuredSchema($schema);
    }
}
