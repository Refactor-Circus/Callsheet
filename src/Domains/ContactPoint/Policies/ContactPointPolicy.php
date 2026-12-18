<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Support\Policies\Policy;

/**
 * A contact point follows its contact.
 */
final class ContactPointPolicy extends Policy
{
    public function viewAny(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function view(?Authenticatable $user, ContactPointModel $point): bool
    {
        return $this->allowsOn($user, 'view', $point->contact);
    }

    public function create(?Authenticatable $user, ContactModel $contact): bool
    {
        return $this->allowsOn($user, 'update', $contact);
    }

    public function update(?Authenticatable $user, ContactPointModel $point): bool
    {
        return $this->allowsOn($user, 'update', $point->contact);
    }

    public function delete(?Authenticatable $user, ContactPointModel $point): bool
    {
        return $this->allowsOn($user, 'update', $point->contact);
    }
}
