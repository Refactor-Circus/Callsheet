<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Contracts;

use RefactorCircus\Callsheet\Domains\Address\Data\AddressFormatData;
use RefactorCircus\Callsheet\Domains\Address\Data\SubdivisionData;

/**
 * Per-country address rules: which countries are allowed, each country's
 * format, its subdivisions and its name. Validation, readiness and the
 * countries endpoints all ask here, so a host can restrict or extend the
 * rules by binding its own implementation.
 */
interface CountryData
{
    /**
     * The ISO 3166-1 alpha-2 codes addresses may use.
     *
     * @return list<string>
     */
    public function allowed(): array;

    public function format(string $country, ?string $locale = null): AddressFormatData;

    /**
     * The subdivisions under a country, or under the subdivisions named in
     * `$parents` (top first), such as a Chinese province's cities.
     *
     * @param  list<string>  $parents
     * @return list<SubdivisionData>
     */
    public function subdivisions(string $country, array $parents = [], ?string $locale = null): array;

    /**
     * The country's name in the locale (CLDR).
     */
    public function name(string $country, ?string $locale = null): string;
}
