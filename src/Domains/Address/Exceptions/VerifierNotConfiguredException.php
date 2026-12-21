<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Exceptions;

use RefactorCircus\Callsheet\Exceptions\CallsheetException;

/**
 * `callsheet.verification.driver` names something that is not an
 * AddressVerifier, or verification was asked for with no driver.
 */
final class VerifierNotConfiguredException extends CallsheetException
{
    public static function invalid(string $driver): self
    {
        return new self(sprintf('[%s] in callsheet.verification.driver is not an AddressVerifier.', $driver));
    }

    public static function missing(): self
    {
        return new self((string) __('callsheet::authorization.no_driver'));
    }
}
