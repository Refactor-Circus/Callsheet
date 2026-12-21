<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Exceptions;

/**
 * An action answered something other than its declared result: a bug, not
 * a user error.
 */
final class UnexpectedResultException extends CallsheetException
{
    protected int $status = 500;

    public static function expected(string $type, mixed $result): self
    {
        return new self(sprintf('Expected %s, got %s.', $type, get_debug_type($result)));
    }
}
