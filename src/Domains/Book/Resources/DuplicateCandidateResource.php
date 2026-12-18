<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Callsheet\Domains\Book\Data\DuplicateCandidateData;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * @property DuplicateCandidateData $resource
 */
final class DuplicateCandidateResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'contact_id' => $schema->string()->required(),
            'duplicate_id' => $schema->string()->required(),
            'display_name' => $schema->string()->description('The duplicate\'s name.')->required(),
            'score' => $schema->number()->description('0 to 1; higher is likelier the same.')->required(),
            'reasons' => $schema->array()->items($schema->string())->description('name, email, phone, address or organization.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'contact_id' => $this->resource->contact->id,
            'duplicate_id' => $this->resource->duplicate->id,
            'display_name' => $this->resource->duplicate->displayName(),
            'score' => $this->resource->score,
            'reasons' => $this->resource->reasons,
        ];
    }
}
