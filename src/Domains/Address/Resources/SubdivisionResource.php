<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Callsheet\Domains\Address\Data\SubdivisionData;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * @property SubdivisionData $resource
 */
final class SubdivisionResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'code' => $schema->string()->description('The value to store in the field.')->required(),
            'name' => $schema->string()->required(),
            'iso_3166_2' => $schema->string()->nullable()->required(),
            'local_code' => $schema->string()->nullable()->required(),
            'local_name' => $schema->string()->nullable()->required(),
            'children' => $schema->array()->items($schema->object())->description('Nested subdivisions, where defined.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $subdivision = $this->resource;

        return [
            'code' => $subdivision->code,
            'name' => $subdivision->name,
            'iso_3166_2' => $subdivision->iso31662,
            'local_code' => $subdivision->localCode,
            'local_name' => $subdivision->localName,
            'children' => self::collection($subdivision->children)->resolve($request),
        ];
    }
}
