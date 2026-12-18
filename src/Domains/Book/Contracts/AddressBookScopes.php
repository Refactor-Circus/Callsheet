<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Which scopes' shared address books a user reads: the teams and
 * organizations they belong to. The host binds it (on Roster, say); the
 * default answers none, so every user sees only their own book.
 */
interface AddressBookScopes
{
    /**
     * The scopes whose shared contacts the user sees.
     *
     * @return iterable<int, Model>
     */
    public function scopesFor(Authenticatable $user): iterable;

    /**
     * The scope a shared contact goes to when a caller shares without
     * naming one, or null.
     */
    public function defaultScope(Authenticatable $user): ?Model;
}
