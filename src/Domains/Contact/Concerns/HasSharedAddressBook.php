<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;

/**
 * For a scope model (a team, an organization): the contacts shared with it
 * and its default addresses.
 *
 * @mixin Model
 */
trait HasSharedAddressBook
{
    /**
     * @return MorphMany<ContactModel, $this>
     */
    public function sharedContacts(): MorphMany
    {
        return $this->morphMany(ContactModel::class, 'scope', 'scope_type', 'scope_id');
    }

    /**
     * @return MorphMany<DefaultAddressModel, $this>
     */
    public function addressBookDefaults(): MorphMany
    {
        return $this->morphMany(DefaultAddressModel::class, 'holder', 'holder_type', 'holder_id');
    }
}
