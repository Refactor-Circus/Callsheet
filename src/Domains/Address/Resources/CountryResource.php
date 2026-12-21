<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Callsheet\Domains\Address\Data\CountrySummaryData;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * @property CountrySummaryData $resource
 */
final class CountryResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'code' => $schema->string()->description('ISO 3166-1 alpha-2.')->required(),
            'name' => $schema->string()->description('In the request locale.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['code' => $this->resource->code, 'name' => $this->resource->name];
    }
}
