<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Exceptions;

use RefactorCircus\Keystone\Exceptions\PackageException;

/**
 * Everything Callsheet throws descends from this, so a host can catch the
 * package's failures in one place. Rejected input is a field-keyed
 * ValidationException instead.
 */
abstract class CallsheetException extends PackageException
{
    //
}
