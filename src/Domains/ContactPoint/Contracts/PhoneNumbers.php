<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Contracts;

use RefactorCircus\Callsheet\Domains\ContactPoint\Data\ParsedPhoneData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\PhoneFormat;

/**
 * Parses and formats phone numbers (ITU-T E.164).
 */
interface PhoneNumbers
{
    /**
     * Read a number, in the region's national format when it has no
     * country calling code. Null when it cannot be read as a number at all.
     */
    public function parse(string $input, ?string $region = null): ?ParsedPhoneData;

    public function format(string $e164, PhoneFormat $format): string;
}
