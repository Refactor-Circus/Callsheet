<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressBookScopes;

/**
 * The default: nobody belongs to a scope, so nothing is shared.
 */
final class NoAddressBookScopes implements AddressBookScopes
{
    public function scopesFor(Authenticatable $user): iterable
    {
        return [];
    }

    public function defaultScope(Authenticatable $user): ?Model
    {
        return null;
    }
}
