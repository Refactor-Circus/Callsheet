<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Services;

use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Support\Text;

/**
 * SHA-256 over an address's postal fields, so the same address written
 * twice on one contact is one row, and duplicates can be found.
 *
 * Fields, in order: country, administrative area, locality, dependent
 * locality, postal code, sorting code, address lines 1-3. Each is NFC
 * normalised, trimmed, whitespace collapsed and case-folded; empty and
 * missing hash alike. Recipient, organization, locale, purposes and
 * geocodes are left out.
 */
final class AddressFingerprint
{
    public static function of(AddressFieldsData $address): string
    {
        $columns = $address->columns();
        $parts = array_map(
            static fn (string $field): string => Text::fold($columns[$field] ?? null),
            AddressFieldsData::POSTAL_FIELDS,
        );

        return hash('sha256', implode("\x1F", $parts));
    }
}
