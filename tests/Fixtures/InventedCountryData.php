<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Tests\Fixtures;

use RefactorCircus\Callsheet\Domains\Address\Contracts\CountryData;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFormatData;
use RefactorCircus\Callsheet\Domains\Address\Data\SubdivisionData;

/**
 * A host's own country data: one invented country, Quuxland (QZ), whose
 * addresses need a canton and a four-digit postal code starting 9.
 */
final class InventedCountryData implements CountryData
{
    public function allowed(): array
    {
        return ['QZ'];
    }

    public function format(string $country, ?string $locale = null): AddressFormatData
    {
        return new AddressFormatData(
            countryCode: 'QZ',
            countryName: 'Quuxland',
            usedFields: ['address_line1', 'address_line2', 'locality', 'administrative_area', 'postal_code'],
            requiredFields: ['address_line1', 'locality', 'administrative_area', 'postal_code'],
            uppercaseFields: ['locality'],
            labels: ['administrative_area' => 'Canton', 'postal_code' => 'Quux code', 'locality' => 'Town', 'address_line1' => 'Street'],
            postalCodePattern: '9\d{3}',
            postalCodeExample: '9123',
            subdivisionFields: ['administrative_area'],
        );
    }

    public function subdivisions(string $country, array $parents = [], ?string $locale = null): array
    {
        return [new SubdivisionData('NO', 'North', 'QZ-NO'), new SubdivisionData('SO', 'South', 'QZ-SO')];
    }

    public function name(string $country, ?string $locale = null): string
    {
        return 'Quuxland';
    }
}
