<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Data\Missing;

/**
 * A partial edit of an address in place: omitted fields keep their values,
 * an explicit null clears a nullable one.
 */
final readonly class UpdateAddressData extends Data
{
    /**
     * @param  list<string>|Missing  $purposes
     */
    public function __construct(
        public string|Missing $countryCode = new Missing,
        public string|Missing|null $administrativeArea = new Missing,
        public string|Missing|null $locality = new Missing,
        public string|Missing|null $dependentLocality = new Missing,
        public string|Missing|null $postalCode = new Missing,
        public string|Missing|null $sortingCode = new Missing,
        public string|Missing|null $addressLine1 = new Missing,
        public string|Missing|null $addressLine2 = new Missing,
        public string|Missing|null $addressLine3 = new Missing,
        public string|Missing|null $organization = new Missing,
        public string|Missing|null $recipient = new Missing,
        public string|Missing|null $locale = new Missing,
        public array|Missing $purposes = new Missing,
        public string|Missing|null $label = new Missing,
        public bool|Missing|null $isResidential = new Missing,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            ...AddressFieldsData::rules(partial: true),
            ...Purposes::rules('addresses'),
            'label' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_residential' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    /**
     * The sent address fields (postal fields, recipient, organization,
     * locale) by column.
     *
     * @return array<string, string|null>
     */
    public function fieldChanges(): array
    {
        $changes = [];

        foreach (['country_code', 'administrative_area', 'locality', 'dependent_locality', 'postal_code', 'sorting_code', 'address_line1', 'address_line2', 'address_line3', 'organization', 'recipient', 'locale'] as $column) {
            $value = $this->toArray()[$column] ?? null;

            if ($this->has($column)) {
                $changes[$column] = is_string($value) ? $value : null;
            }
        }

        return $changes;
    }
}
