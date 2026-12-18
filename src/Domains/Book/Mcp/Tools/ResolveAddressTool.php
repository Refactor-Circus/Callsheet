<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Requests\ResolveAddressMcpRequest;
use RefactorCircus\Callsheet\Domains\Book\Resources\ResolvedAddressResource;
use RefactorCircus\Callsheet\Mcp\Schemas;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('resolve-address')]
#[Description('Resolve the address to use for a purpose, as a flat snapshot to copy onto an order or quote: the address_id given, else your default, else your team\'s, else one on file elsewhere. Answers data: null when there is none, and readiness issues when it is not ready for the purpose.')]
final class ResolveAddressTool extends Tool
{
    public function handle(ResolveAddressMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'purpose' => $schema->string()->required(),
            'address_id' => $schema->string()->description('Use this address, if you may.'),
            ...Schemas::holder($schema),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ['data' => $schema->object(ResolvedAddressResource::schema($schema))->nullable()->required()];
    }
}
