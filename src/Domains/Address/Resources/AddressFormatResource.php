<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Callsheet\Domains\Address\Data\CountryFormatData;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * A country's address format, for building a form: the fields it uses and
 * requires in order, their labels, uppercase fields, the postal pattern
 * and the subdivisions.
 *
 * @property CountryFormatData $resource
 */
final class AddressFormatResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'country_code' => $schema->string()->required(),
            'country_name' => $schema->string()->required(),
            'used_fields' => $schema->array()->items($schema->string())->description('In display order.')->required(),
            'required_fields' => $schema->array()->items($schema->string())->required(),
            'uppercase_fields' => $schema->array()->items($schema->string())->required(),
            'labels' => $schema->object()->description('Field to label, such as administrative_area: State, Prefecture or County.')->required(),
            'postal_code_pattern' => $schema->string()->nullable()->description('A regular expression the whole postal code matches.')->required(),
            'postal_code_example' => $schema->string()->nullable()->required(),
            'postal_code_prefix' => $schema->string()->nullable()->required(),
            'subdivision_fields' => $schema->array()->items($schema->string())->required(),
            'subdivisions' => $schema->array()->items($schema->object(SubdivisionResource::schema($schema)))->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $format = $this->resource->format;

        return [
            'country_code' => $format->countryCode,
            'country_name' => $format->countryName,
            'used_fields' => $format->usedFields,
            'required_fields' => $format->requiredFields,
            'uppercase_fields' => $format->uppercaseFields,
            'labels' => (object) $format->labels,
            'postal_code_pattern' => $format->postalCodePattern,
            'postal_code_example' => $format->postalCodeExample,
            'postal_code_prefix' => $format->postalCodePrefix,
            'subdivision_fields' => $format->subdivisionFields,
            'subdivisions' => SubdivisionResource::collection($this->resource->subdivisions)->resolve($request),
        ];
    }
}
