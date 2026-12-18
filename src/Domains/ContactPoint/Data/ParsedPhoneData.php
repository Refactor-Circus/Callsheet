<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Data;

/**
 * A phone number as libphonenumber read it: E.164, its region, its type
 * (`mobile`, `fixed_line`, `fixed_line_or_mobile`, ...), any extension, and
 * whether it is a valid number.
 */
final readonly class ParsedPhoneData
{
    public function __construct(
        public string $e164,
        public ?string $region,
        public string $numberType,
        public bool $isValid,
        public ?string $extension = null,
    ) {}

    /**
     * Whether texts can reach it: `yes` for mobiles, `maybe` where the
     * numbering plan cannot tell (all US/CA numbers), else `no`. Only a
     * carrier lookup knows for sure.
     */
    public function smsCapable(): string
    {
        return self::smsCapableFor($this->numberType);
    }

    public static function smsCapableFor(?string $numberType): string
    {
        return match ($numberType) {
            'mobile' => 'yes',
            'fixed_line_or_mobile', 'unknown', null => 'maybe',
            default => 'no',
        };
    }
}
