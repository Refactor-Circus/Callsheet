<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressOnFileProvider;

/**
 * The default: no system of record keeps addresses beside the book.
 */
final class NoAddressOnFile implements AddressOnFileProvider
{
    public function for(Authenticatable $user, string $purpose): array
    {
        return [];
    }
}
