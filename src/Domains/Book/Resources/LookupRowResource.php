<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Domains\Book\Data\LookupRowData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * @property LookupRowData $resource
 */
final class LookupRowResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->required(),
            'status' => $schema->string()->enum(['ok', 'not_found', 'forbidden'])->required(),
            'data' => $schema->object()->description('The contact or address, when ok.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $model = $this->resource->model;

        return [
            'id' => $this->resource->id,
            'status' => $this->resource->status,
            'data' => $this->when($model !== null, fn (): array => match (true) {
                $model instanceof ContactModel => (new ContactResource($model))->resolve($request),
                $model instanceof AddressModel => (new AddressResource($model))->resolve($request),
                default => [],
            }),
        ];
    }
}
