<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Policies\Policy;

/**
 * Owners do anything with their own contacts; scope members view shared
 * ones (and edit them while `callsheet.sharing.members_can_edit`); the
 * callsheet.contacts.* abilities reach other people's.
 */
final class ContactPolicy extends Policy
{
    public function viewAny(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function view(?Authenticatable $user, ContactModel $contact): bool
    {
        return $this->visibility()->canView($user, $contact);
    }

    public function create(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function update(?Authenticatable $user, ContactModel $contact): bool
    {
        return $this->visibility()->canUpdate($user, $contact);
    }

    public function delete(?Authenticatable $user, ContactModel $contact): bool
    {
        return $this->visibility()->canDelete($user, $contact);
    }

    /**
     * Merging needs `update` on every contact; in a shared book the actor
     * doesn't own, also the callsheet.contacts.merge ability.
     */
    public function merge(?Authenticatable $user, ContactModel $contact): bool
    {
        if (! $this->update($user, $contact)) {
            return false;
        }

        $scope = $contact->scope_type !== null ? $contact->scope : null;

        return ($user instanceof Model && $contact->isOwnedBy($user))
            || $this->allowsAbility($user, 'callsheet.contacts.merge', $scope);
    }
}
