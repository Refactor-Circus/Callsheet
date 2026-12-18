<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support\PhoneNumbers;

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use RefactorCircus\Callsheet\Domains\ContactPoint\Contracts\PhoneNumbers;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\ParsedPhoneData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\PhoneFormat;

/**
 * PhoneNumbers on Google's libphonenumber (the PHP port's lite build). The
 * only class that names the library.
 */
final class LibPhoneNumbers implements PhoneNumbers
{
    public function parse(string $input, ?string $region = null): ?ParsedPhoneData
    {
        $number = $this->read($input, $region);

        if ($number === null) {
            return null;
        }

        $util = PhoneNumberUtil::getInstance();
        $extension = $number->getExtension();

        // E.164 has no extension: it is kept beside the number.
        $withoutExtension = (clone $number)->clearExtension();

        return new ParsedPhoneData(
            e164: $util->format($withoutExtension, PhoneNumberFormat::E164),
            region: $util->getRegionCodeForNumber($number),
            numberType: strtolower($util->getNumberType($number)->name),
            isValid: $util->isValidNumber($number),
            extension: $extension === null || $extension === '' ? null : $extension,
        );
    }

    public function format(string $e164, PhoneFormat $format): string
    {
        $number = $this->read($e164, null);

        if ($number === null) {
            return $e164;
        }

        return PhoneNumberUtil::getInstance()->format($number, match ($format) {
            PhoneFormat::E164 => PhoneNumberFormat::E164,
            PhoneFormat::International => PhoneNumberFormat::INTERNATIONAL,
            PhoneFormat::National => PhoneNumberFormat::NATIONAL,
            PhoneFormat::Rfc3966 => PhoneNumberFormat::RFC3966,
        });
    }

    private function read(string $input, ?string $region): ?PhoneNumber
    {
        try {
            return PhoneNumberUtil::getInstance()->parse($input, $region === null ? null : strtoupper($region));
        } catch (NumberParseException) {
            return null;
        }
    }
}
