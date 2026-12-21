<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Requests\MergeContactsMcpRequest;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Keystone\Mcp\Tool;

#[Name('merge-contacts')]
#[Description('Merge contacts into one survivor: their addresses and contact points move to it (identical ones collapse), defaults are repointed, and the others are deleted. fields picks, per field, which contact\'s value the survivor keeps. Answers the survivor and meta.id_map from old ids to new.')]
final class MergeContactsTool extends Tool
{
    public function handle(MergeContactsMcpRequest $request): Response|ResponseFactory
    {
        return $request->persist();
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'survivor_id' => $schema->string()->description('The contact that stays.')->required(),
            'merged_ids' => $schema->array()->items($schema->string())->description('The contacts merged into it and deleted.')->required(),
            'fields' => $schema->object()->description('Field name to the contact id whose value to keep.'),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [...ContactResource::structuredSchema($schema), 'meta' => $schema->object(['id_map' => $schema->object()->required()])->required()];
    }
}
