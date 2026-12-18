<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * A postal address's fields, as libaddressinput and UPU S42 name them. The
 * country is an ISO 3166-1 alpha-2 code; the administrative area is the
 * country's subdivision code (`CA` for California). Which fields a country
 * uses and requires comes from its address format (see CountryData).
 */
final readonly class AddressFieldsData extends Data
{
    /**
     * The postal fields, in fingerprint order.
     *
     * @var list<string>
     */
    public const array POSTAL_FIELDS = [
        'country_code', 'administrative_area', 'locality', 'dependent_locality',
        'postal_code', 'sorting_code', 'address_line1', 'address_line2', 'address_line3',
    ];

    public function __construct(
        public string $countryCode,
        public ?string $administrativeArea = null,
        public ?string $locality = null,
        public ?string $dependentLocality = null,
        public ?string $postalCode = null,
        public ?string $sortingCode = null,
        public ?string $addressLine1 = null,
        public ?string $addressLine2 = null,
        public ?string $addressLine3 = null,
        public ?string $organization = null,
        public ?string $recipient = null,
        public ?string $locale = null,
    ) {}

    /**
     * The shape of the fields; the country's own rules are checked by the
     * ValidAddress rule the actions' Data add.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(string $prefix = '', bool $partial = false): array
    {
        $country = $partial ? ['sometimes', 'required', 'string', 'size:2', 'alpha'] : ['required', 'string', 'size:2', 'alpha'];

        return [
            $prefix.'country_code' => $country,
            $prefix.'administrative_area' => ['sometimes', 'nullable', 'string', 'max:64'],
            $prefix.'locality' => ['sometimes', 'nullable', 'string', 'max:255'],
            $prefix.'dependent_locality' => ['sometimes', 'nullable', 'string', 'max:255'],
            $prefix.'postal_code' => ['sometimes', 'nullable', 'string', 'max:32'],
            $prefix.'sorting_code' => ['sometimes', 'nullable', 'string', 'max:32'],
            $prefix.'address_line1' => ['sometimes', 'nullable', 'string', 'max:255'],
            $prefix.'address_line2' => ['sometimes', 'nullable', 'string', 'max:255'],
            $prefix.'address_line3' => ['sometimes', 'nullable', 'string', 'max:255'],
            $prefix.'organization' => ['sometimes', 'nullable', 'string', 'max:255'],
            $prefix.'recipient' => ['sometimes', 'nullable', 'string', 'max:255'],
            $prefix.'locale' => ['sometimes', 'nullable', 'string', 'max:16'],
        ];
    }

    /**
     * The fields keyed by column, country code upper-cased.
     *
     * @return array<string, string|null>
     */
    public function columns(): array
    {
        return [
            'country_code' => strtoupper($this->countryCode),
            'administrative_area' => $this->administrativeArea,
            'locality' => $this->locality,
            'dependent_locality' => $this->dependentLocality,
            'postal_code' => $this->postalCode,
            'sorting_code' => $this->sortingCode,
            'address_line1' => $this->addressLine1,
            'address_line2' => $this->addressLine2,
            'address_line3' => $this->addressLine3,
            'organization' => $this->organization,
            'recipient' => $this->recipient,
            'locale' => $this->locale,
        ];
    }

    /**
     * Build from columns (a row, a model's attributes, an array).
     *
     * @param  array<array-key, mixed>  $columns
     */
    public static function fromColumns(array $columns): self
    {
        $value = static fn (string $key): ?string => is_scalar($columns[$key] ?? null) && (string) $columns[$key] !== '' ? (string) $columns[$key] : null;

        return new self(
            countryCode: strtoupper($value('country_code') ?? ''),
            administrativeArea: $value('administrative_area'),
            locality: $value('locality'),
            dependentLocality: $value('dependent_locality'),
            postalCode: $value('postal_code'),
            sortingCode: $value('sorting_code'),
            addressLine1: $value('address_line1'),
            addressLine2: $value('address_line2'),
            addressLine3: $value('address_line3'),
            organization: $value('organization'),
            recipient: $value('recipient'),
            locale: $value('locale'),
        );
    }

    /**
     * A copy with some columns replaced.
     *
     * @param  array<string, string|null>  $changes
     */
    public function with(array $changes): self
    {
        return self::fromColumns([...$this->columns(), ...$changes]);
    }

    public function value(string $field): ?string
    {
        $value = $this->columns()[$field] ?? null;

        return $value === '' ? null : $value;
    }
}
