<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * @mixin DefaultAddressModel
 *
 * @property DefaultAddressModel $resource
 */
final class DefaultAddressResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'purpose' => $schema->string()->required(),
            'holder_type' => $schema->string()->required(),
            'holder_id' => $schema->string()->required(),
            'address_id' => $schema->string()->required(),
            'address' => $schema->object(AddressResource::schema($schema))->description('When loaded.'),
            'updated_at' => $schema->string()->nullable()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $default = $this->resource;

        return [
            'purpose' => $default->purpose,
            'holder_type' => $default->holder_type,
            'holder_id' => $default->holder_id,
            'address_id' => $default->address_id,
            'address' => $this->whenLoaded('address', fn (): array => (new AddressResource($default->address))->resolve($request)),
            'updated_at' => $default->updated_at?->toIso8601String(),
        ];
    }
}
