<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Services;

use RefactorCircus\Callsheet\Domains\ContactPoint\Contracts\PhoneNumbers;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\PhoneFormat;

/**
 * Hides most of a phone or email for readers who may not edit the contact
 *
 * (AC 38): `m***@example.com`, `+1 ••• ••• 0123`. URLs and handles are
 * public by nature and shown as stored.
 */
final class ContactPointMasking
{
    public function __construct(private readonly PhoneNumbers $phones) {}

    public function mask(ContactPointKind $kind, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($kind) {
            ContactPointKind::Email => $this->email($value),
            ContactPointKind::Phone => $this->phone($value),
            default => $value,
        };
    }

    private function email(string $value): string
    {
        $at = strrpos($value, '@');

        if ($at === false || $at === 0) {
            return '***';
        }

        return mb_substr($value, 0, 1).'***'.substr($value, $at);
    }

    private function phone(string $e164): string
    {
        $international = $this->phones->format($e164, PhoneFormat::International);
        $code = explode(' ', $international, 2)[0];
        $digits = preg_replace('/\D/', '', $e164) ?? '';

        return $code.' ••• ••• '.substr($digits, -4);
    }
}
