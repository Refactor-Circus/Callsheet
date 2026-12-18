<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Privacy\Mcp\Requests\EraseContactsMatchingMcpRequest;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('erase-contacts-matching')]
#[Description('Erase, for a data subject\'s erasure request, the contacts carrying an email or phone number from the books named (needs callsheet.privacy.erase in each). Answers the count per book; the identifier is never echoed.')]
final class EraseContactsMatchingTool extends Tool
{
    public function handle(EraseContactsMatchingMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'email' => $schema->string(),
            'phone' => $schema->string(),
            'books' => $schema->array()->items($schema->object(['book' => $schema->string()->enum(['owner', 'scope'])->required(), 'type' => $schema->string()->required(), 'id' => $schema->string()->required()]))->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return ['data' => $schema->object(['erased' => $schema->object()->description('Book key to contacts erased.')->required()])->required()];
    }
}
