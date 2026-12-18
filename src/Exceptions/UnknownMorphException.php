<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Exceptions;

/**
 * An owner or scope type that `callsheet.owners` / `callsheet.scopes` does
 * not list.
 */
final class UnknownMorphException extends CallsheetException
{
    protected int $status = 422;

    public static function notAllowed(string $group, string $type): self
    {
        return new self(sprintf('[%s] is not listed in callsheet.%s.', $type, $group));
    }
}
