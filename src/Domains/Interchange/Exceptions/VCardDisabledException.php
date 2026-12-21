<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Exceptions;

use RefactorCircus\Callsheet\Exceptions\CallsheetException;

/**
 * vCard import and export are off (`callsheet.vcard.enabled`).
 */
final class VCardDisabledException extends CallsheetException
{
    protected int $status = 404;

    public static function make(): self
    {
        return new self((string) __('callsheet::authorization.vcard_disabled'));
    }
}
