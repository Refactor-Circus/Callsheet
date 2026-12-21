<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Requests\VerifyAddressMcpRequest;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('verify-address')]
#[Description('Verify an address with the configured provider now. Advisory: the address is not changed; a suggested correction is stored for apply-address-suggestion.')]
final class VerifyAddressTool extends Tool
{
    public function handle(VerifyAddressMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'address_id' => $schema->string()->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return AddressResource::structuredSchema($schema);
    }

    public function shouldRegister(): bool
    {
        return config('callsheet.verification.driver') !== null;
    }
}
