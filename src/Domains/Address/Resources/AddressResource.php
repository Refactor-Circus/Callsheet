<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressFormatter;
use RefactorCircus\Callsheet\Domains\Address\Contracts\CountryData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormatOptionsData;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Keystone\Http\Resources\JsonResource;
use Throwable;

/**
 * @mixin AddressModel
 *
 * @property AddressModel $resource
 */
final class AddressResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        $fields = [];

        foreach (['administrative_area', 'locality', 'dependent_locality', 'postal_code', 'sorting_code', 'address_line1', 'address_line2', 'address_line3', 'organization', 'recipient', 'locale'] as $field) {
            $fields[$field] = $schema->string()->nullable()->required();
        }

        return [
            'id' => $schema->string()->description('The address_id other tools take.')->required(),
            'contact_id' => $schema->string()->required(),
            'country_code' => $schema->string()->description('ISO 3166-1 alpha-2.')->required(),
            ...$fields,
            'iso_3166_2' => $schema->string()->nullable()->description('The subdivision\'s ISO 3166-2 code, where the country has one.')->required(),
            'is_residential' => $schema->boolean()->nullable()->required(),
            'purposes' => $schema->array()->items($schema->string())->required(),
            'label' => $schema->string()->nullable()->required(),
            'is_default_for' => $schema->array()->items($schema->string())->description('The purposes this address is the actor\'s default for.')->required(),
            'verification' => $schema->object([
                'status' => $schema->string()->nullable()->required(),
                'provider' => $schema->string()->nullable()->required(),
                'verified_at' => $schema->string()->nullable()->required(),
                'suggestion' => $schema->object()->nullable()->required(),
            ])->required(),
            'geocode' => $schema->object([
                'latitude' => $schema->number()->nullable()->required(),
                'longitude' => $schema->number()->nullable()->required(),
                'granularity' => $schema->string()->nullable()->required(),
            ])->required(),
            'validation_issues' => $schema->array()->items($schema->object())->nullable()->description('Problems kept from a lenient import.')->required(),
            'formatted' => $schema->object([
                'single_line' => $schema->string()->required(),
                'lines' => $schema->array()->items($schema->string())->required(),
                'label' => $schema->array()->items($schema->string())->description('The postal label, as printed on an envelope.')->required(),
            ])->required(),
            'created_at' => $schema->string()->nullable()->required(),
            'updated_at' => $schema->string()->nullable()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $address = $this->resource;
        $formatted = app(AddressFormatter::class)->format($address->fields(), new FormatOptionsData(locale: $address->locale));

        return [
            'id' => $address->id,
            'contact_id' => $address->contact_id,
            'country_code' => $address->country_code,
            'administrative_area' => $address->administrative_area,
            'locality' => $address->locality,
            'dependent_locality' => $address->dependent_locality,
            'postal_code' => $address->postal_code,
            'sorting_code' => $address->sorting_code,
            'address_line1' => $address->address_line1,
            'address_line2' => $address->address_line2,
            'address_line3' => $address->address_line3,
            'organization' => $address->organization,
            'recipient' => $address->recipient,
            'locale' => $address->locale,
            'iso_3166_2' => self::iso($address),
            'is_residential' => $address->is_residential,
            'purposes' => $address->purposeList(),
            'label' => $address->label,
            'is_default_for' => $address->defaultFor ?? [],
            'verification' => [
                'status' => $address->verification_status?->value,
                'provider' => $address->verification_provider,
                'verified_at' => $address->verified_at?->toIso8601String(),
                'suggestion' => $address->verification_suggestion,
            ],
            'geocode' => [
                'latitude' => $address->latitude === null ? null : (float) $address->latitude,
                'longitude' => $address->longitude === null ? null : (float) $address->longitude,
                'granularity' => $address->geocode_granularity?->value,
            ],
            'validation_issues' => $address->validation_issues,
            'formatted' => ['single_line' => $formatted->singleLine, 'lines' => $formatted->lines, 'label' => $formatted->label],
            'created_at' => $address->created_at?->toIso8601String(),
            'updated_at' => $address->updated_at?->toIso8601String(),
        ];
    }

    private static function iso(AddressModel $address): ?string
    {
        if ($address->administrative_area === null) {
            return null;
        }

        try {
            foreach (app(CountryData::class)->subdivisions($address->country_code) as $subdivision) {
                if (in_array($address->administrative_area, [$subdivision->code, $subdivision->localCode, $subdivision->name, $subdivision->localName], true)) {
                    return $subdivision->iso31662;
                }
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }
}
