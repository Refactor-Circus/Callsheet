<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Support\Policies\Policy;

/**
 * A default belongs to its holder: the holder itself, whoever may `update`
 * the holder through the Gate, or the callsheet.defaults.manage ability
 * manages it. Viewing it also needs `view` on the address.
 */
final class DefaultAddressPolicy extends Policy
{
    public function viewAny(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function view(?Authenticatable $user, DefaultAddressModel $default): bool
    {
        $holder = $default->holder;

        return $holder instanceof Model && $this->manage($user, $holder);
    }

    public function delete(?Authenticatable $user, DefaultAddressModel $default): bool
    {
        return $this->view($user, $default);
    }

    /**
     * Whether the user may set or clear the holder's defaults.
     */
    public function manage(?Authenticatable $user, Model $holder): bool
    {
        if (! $user instanceof Model) {
            return false;
        }

        return $user->is($holder)
            || $this->allowsAbility($user, 'callsheet.defaults.manage', $holder)
            || Gate::forUser($user)->allows('update', $holder);
    }
}
