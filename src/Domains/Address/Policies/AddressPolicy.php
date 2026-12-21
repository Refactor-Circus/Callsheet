<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Policies\Policy;

/**
 * An address follows its contact: viewing it is viewing the contact,
 * changing it is updating the contact.
 */
final class AddressPolicy extends Policy
{
    public function viewAny(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function view(?Authenticatable $user, AddressModel $address): bool
    {
        return $this->allowsOn($user, 'view', $address->contact);
    }

    public function create(?Authenticatable $user, ContactModel $contact): bool
    {
        return $this->allowsOn($user, 'update', $contact);
    }

    public function update(?Authenticatable $user, AddressModel $address): bool
    {
        return $this->allowsOn($user, 'update', $address->contact);
    }

    public function delete(?Authenticatable $user, AddressModel $address): bool
    {
        return $this->allowsOn($user, 'update', $address->contact);
    }
}
