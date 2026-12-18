<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Exceptions;

/**
 * The actor may see a shared contact but not change it: they should copy
 * it into their own book.
 */
final class CopyToEditException extends CallsheetException
{
    protected int $status = 403;

    public static function make(): self
    {
        return new self((string) __('callsheet::authorization.copy_to_edit'));
    }
}
