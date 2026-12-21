<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Exceptions;

use RefactorCircus\Callsheet\Exceptions\CallsheetException;

/**
 * A country code the address book does not allow or the data source does
 * not know.
 */
final class CountryNotFoundException extends CallsheetException
{
    protected int $status = 404;

    public static function for(string $code): self
    {
        return new self((string) __('callsheet::validation.country'));
    }
}
