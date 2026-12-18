<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Keystone\Data\Data;

/**
 * Fields to check against the country's rules without writing, and the
 * purposes to report readiness for.
 */
final readonly class CheckAddressData extends Data
{
    /**
     * @param  list<string>  $purposes
     */
    public function __construct(
        public AddressFieldsData $fields,
        public array $purposes = [],
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [...AddressFieldsData::rules(), ...Purposes::rules('addresses')];
    }

    /**
     * @param  array<array-key, mixed>  $validated
     * @return array<array-key, mixed>
     */
    protected static function prepare(array $validated): array
    {
        return [...$validated, 'fields' => AddressFieldsData::fromColumns($validated)];
    }
}
