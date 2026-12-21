<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Services\SelfCards;

/**
 * For an owner model (a user): its address book, its self card and its
 * default addresses.
 *
 * @mixin Model
 */
trait HasAddressBook
{
    /**
     * Every contact the owner owns, shared ones included.
     *
     * @return MorphMany<ContactModel, $this>
     */
    public function contacts(): MorphMany
    {
        return $this->morphMany(ContactModel::class, 'owner', 'owner_type', 'owner_id');
    }

    /**
     * The owner's self card, made on first use.
     */
    public function selfContact(): ContactModel
    {
        return app(SelfCards::class)->for($this);
    }

    /**
     * @return MorphMany<DefaultAddressModel, $this>
     */
    public function addressBookDefaults(): MorphMany
    {
        return $this->morphMany(DefaultAddressModel::class, 'holder', 'holder_type', 'holder_id');
    }
}
