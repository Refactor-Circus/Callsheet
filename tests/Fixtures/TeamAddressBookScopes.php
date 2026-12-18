<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Tests\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressBookScopes;
use Workbench\App\Models\Team;

/**
 * A host binding: a user's scopes are the teams they belong to.
 */
final class TeamAddressBookScopes implements AddressBookScopes
{
    public function scopesFor(Authenticatable $user): iterable
    {
        return Team::query()
            ->whereIn('id', fn ($query) => $query->select('team_id')->from('team_user')->where('user_id', $user->getAuthIdentifier()))
            ->get()
            ->all();
    }

    public function defaultScope(Authenticatable $user): ?Model
    {
        $scopes = $this->scopesFor($user);

        return is_array($scopes) && $scopes !== [] ? $scopes[0] : null;
    }
}
