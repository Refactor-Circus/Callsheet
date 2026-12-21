<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support\Addressing;

use CommerceGuys\Addressing\AddressFormat\AddressField;
use CommerceGuys\Addressing\AddressFormat\AddressFormatHelper;
use CommerceGuys\Addressing\AddressFormat\AddressFormatRepository;
use CommerceGuys\Addressing\Country\CountryRepository;
use CommerceGuys\Addressing\Exception\ExceptionInterface;
use CommerceGuys\Addressing\Subdivision\Subdivision;
use CommerceGuys\Addressing\Subdivision\SubdivisionRepository;
use Illuminate\Contracts\Config\Repository as Config;
use RefactorCircus\Callsheet\Domains\Address\Contracts\CountryData;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFormatData;
use RefactorCircus\Callsheet\Domains\Address\Data\SubdivisionData;

/**
 * CountryData from commerceguys/addressing: Google's address metadata
 * (formats, required fields, postal patterns, subdivisions) and CLDR
 * country names. With LibraryAddressFormatter, the only classes that name
 * the library.
 */
final class LibraryCountryData implements CountryData
{
    /**
     * Library field names to column names.
     *
     * @var array<string, string>
     */
    public const array COLUMNS = [
        AddressField::ADMINISTRATIVE_AREA => 'administrative_area',
        AddressField::LOCALITY => 'locality',
        AddressField::DEPENDENT_LOCALITY => 'dependent_locality',
        AddressField::POSTAL_CODE => 'postal_code',
        AddressField::SORTING_CODE => 'sorting_code',
        AddressField::ADDRESS_LINE1 => 'address_line1',
        AddressField::ADDRESS_LINE2 => 'address_line2',
        AddressField::ADDRESS_LINE3 => 'address_line3',
        AddressField::ORGANIZATION => 'organization',
        AddressField::GIVEN_NAME => 'recipient',
    ];

    private readonly CountryRepository $countries;

    private readonly AddressFormatRepository $formats;

    private readonly SubdivisionRepository $subdivisionRepository;

    /**
     * @var array<string, AddressFormatData>
     */
    private array $formatCache = [];

    public function __construct(private readonly Config $config)
    {
        $this->countries = new CountryRepository;
        $this->formats = new AddressFormatRepository;
        $this->subdivisionRepository = new SubdivisionRepository($this->formats);
    }

    public function allowed(): array
    {
        $known = array_map(strval(...), array_keys($this->countries->getList('en')));
        $allowed = $this->config->get('callsheet.countries.allowed');

        if (! is_array($allowed)) {
            return $known;
        }

        $codes = array_map(static fn (mixed $code): string => strtoupper(is_string($code) ? $code : ''), $allowed);

        return array_values(array_intersect($known, $codes));
    }

    public function format(string $country, ?string $locale = null): AddressFormatData
    {
        $country = strtoupper($country);
        $locale = $this->locale($locale);

        return $this->formatCache[$country.'|'.$locale] ??= $this->buildFormat($country, $locale);
    }

    public function subdivisions(string $country, array $parents = [], ?string $locale = null): array
    {
        $country = strtoupper($country);
        $path = [$country, ...$parents];
        $all = $this->subdivisionRepository->getAll($path);
        $names = $this->subdivisionRepository->getList($path, $this->locale($locale));
        $list = [];

        foreach ($all as $id => $subdivision) {
            $name = $names[$id] ?? null;
            $list[] = $this->subdivision($country, (string) $id, $subdivision, is_string($name) ? $name : null, $parents === []);
        }

        return $list;
    }

    public function name(string $country, ?string $locale = null): string
    {
        try {
            return $this->countries->get(strtoupper($country), $this->locale($locale))->getName();
        } catch (ExceptionInterface) {
            return strtoupper($country);
        }
    }

    private function buildFormat(string $country, string $locale): AddressFormatData
    {
        $format = $this->formats->get($country);
        $order = [];

        foreach (AddressFormatHelper::getGroupedFields($format->getFormat()) as $line) {
            foreach (is_array($line) ? $line : [] as $field) {
                $column = is_string($field) ? (self::COLUMNS[$field] ?? null) : null;

                if ($column !== null && $column !== 'organization' && $column !== 'recipient') {
                    $order[] = $column;
                }
            }
        }

        $columns = static fn (array $fields): array => array_values(array_filter(array_map(
            static fn (mixed $field): ?string => is_string($field) ? (self::COLUMNS[$field] ?? null) : null,
            $fields,
        ), static fn (?string $column): bool => $column !== null && $column !== 'organization' && $column !== 'recipient'));

        return new AddressFormatData(
            countryCode: $country,
            countryName: $this->name($country, $locale),
            usedFields: array_values(array_unique($order)),
            requiredFields: $columns($format->getRequiredFields()),
            uppercaseFields: $columns($format->getUppercaseFields()),
            labels: $this->labels($format->getAdministrativeAreaType(), $format->getLocalityType(), $format->getDependentLocalityType(), $format->getPostalCodeType()),
            postalCodePattern: $format->getPostalCodePattern(),
            postalCodeExample: null,
            postalCodePrefix: $format->getPostalCodePrefix(),
            subdivisionFields: $columns($format->getSubdivisionDataFields()),
        );
    }

    /**
     * @return array<string, string>
     */
    private function labels(?string $administrativeArea, ?string $locality, ?string $dependentLocality, ?string $postalCode): array
    {
        $labels = [];

        foreach (['country_code', 'administrative_area', 'locality', 'dependent_locality', 'postal_code', 'sorting_code', 'address_line1', 'address_line2', 'address_line3', 'organization', 'recipient'] as $column) {
            $labels[$column] = self::line('callsheet::fields.'.$column, $column);
        }

        $typed = [
            'administrative_area' => [$administrativeArea, 'administrative_area_types'],
            'locality' => [$locality, 'locality_types'],
            'dependent_locality' => [$dependentLocality, 'dependent_locality_types'],
            'postal_code' => [$postalCode, 'postal_code_types'],
        ];

        foreach ($typed as $column => [$type, $group]) {
            if ($type !== null && $type !== '') {
                $labels[$column] = self::line('callsheet::fields.'.$group.'.'.$type, $labels[$column]);
            }
        }

        return $labels;
    }

    private static function line(string $key, string $fallback): string
    {
        $line = __($key);

        return is_string($line) && $line !== $key ? $line : $fallback;
    }

    private function subdivision(string $country, string $id, Subdivision $subdivision, ?string $name, bool $topLevel): SubdivisionData
    {
        $children = [];

        // One level of children: deeper levels are asked for with $parents.
        foreach ($topLevel ? $subdivision->getChildren() : [] as $childId => $child) {
            if ($child instanceof Subdivision) {
                $children[] = $this->subdivision($country, (string) $childId, $child, null, false);
            }
        }

        return new SubdivisionData(
            code: $id,
            name: $name ?? $subdivision->getName(),
            iso31662: $topLevel && preg_match('/^[A-Z0-9]{1,3}$/', $id) === 1 ? $country.'-'.$id : null,
            localCode: $subdivision->getLocalCode(),
            localName: $subdivision->getLocalName(),
            postalCodePattern: $subdivision->getPostalCodePattern(),
            children: $children,
        );
    }

    private function locale(?string $locale): string
    {
        $configured = $this->config->get('callsheet.formatting.locale');
        $app = $this->config->get('app.locale');

        return $locale ?? (is_string($configured) ? $configured : (is_string($app) ? $app : 'en'));
    }
}
