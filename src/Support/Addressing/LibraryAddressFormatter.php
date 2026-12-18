<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support\Addressing;

use CommerceGuys\Addressing\Address;
use CommerceGuys\Addressing\AddressFormat\AddressFormatRepository;
use CommerceGuys\Addressing\Country\CountryRepository;
use CommerceGuys\Addressing\Formatter\DefaultFormatter;
use CommerceGuys\Addressing\Formatter\PostalLabelFormatter;
use CommerceGuys\Addressing\Subdivision\SubdivisionRepository;
use Illuminate\Contracts\Config\Repository as Config;
use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressFormatter;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormatOptionsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormattedAddressData;

/**
 * AddressFormatter on commerceguys/addressing's DefaultFormatter (display)
 * and PostalLabelFormatter (labels: uppercase fields, the destination
 * country and postal prefix when posted abroad).
 */
final class LibraryAddressFormatter implements AddressFormatter
{
    private readonly DefaultFormatter $display;

    private readonly PostalLabelFormatter $postal;

    public function __construct(private readonly Config $config)
    {
        $formats = new AddressFormatRepository;
        $countries = new CountryRepository;
        $subdivisions = new SubdivisionRepository($formats);

        $this->display = new DefaultFormatter($formats, $countries, $subdivisions, ['html' => false]);
        $this->postal = new PostalLabelFormatter($formats, $countries, $subdivisions, ['html' => false]);
    }

    public function format(AddressFieldsData $address, FormatOptionsData $options): FormattedAddressData
    {
        $library = new Address(
            countryCode: strtoupper($address->countryCode),
            administrativeArea: $address->administrativeArea ?? '',
            locality: $address->locality ?? '',
            dependentLocality: $address->dependentLocality ?? '',
            postalCode: $address->postalCode ?? '',
            sortingCode: $address->sortingCode ?? '',
            addressLine1: $address->addressLine1 ?? '',
            addressLine2: $address->addressLine2 ?? '',
            addressLine3: $address->addressLine3 ?? '',
            organization: $options->organization ?? $address->organization ?? '',
            givenName: $options->recipient ?? $address->recipient ?? '',
            locale: self::addressLocale($address->locale),
        );

        $locale = $options->locale ?? $this->locale();
        $origin = $options->originCountry ?? $this->origin();

        $lines = self::lines($this->display->format($library, ['locale' => $locale]));
        // No origin: every label is treated as international mail.
        $label = self::lines($this->postal->format($library, ['locale' => $locale, 'origin_country' => $origin ?? 'ZZ']));

        return new FormattedAddressData(implode(', ', $lines), $lines, $label);
    }

    /**
     * @return list<string>
     */
    private static function lines(string $formatted): array
    {
        return array_values(array_filter(array_map(trim(...), explode("\n", $formatted)), static fn (string $line): bool => $line !== ''));
    }

    /**
     * The library reads `ja-Latn` as `ja` and picks the local (Japanese)
     * format; any locale written in Latin script asks for the Latin format,
     * which the library selects with `und-Latn`.
     */
    private static function addressLocale(?string $locale): string
    {
        if ($locale === null || $locale === '') {
            return 'und';
        }

        return preg_match('/[-_]Latn(?:[-_]|$)/i', $locale) === 1 ? 'und-Latn' : $locale;
    }

    private function locale(): string
    {
        $configured = $this->config->get('callsheet.formatting.locale');
        $app = $this->config->get('app.locale');

        return is_string($configured) ? $configured : (is_string($app) ? $app : 'en');
    }

    private function origin(): ?string
    {
        $origin = $this->config->get('callsheet.formatting.origin_country');

        return is_string($origin) && $origin !== '' ? strtoupper($origin) : null;
    }
}
