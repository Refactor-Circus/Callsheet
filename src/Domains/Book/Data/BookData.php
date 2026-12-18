<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Morphs;

/**
 * One address book: an owner's own contacts (unshared, the self card
 * included) or the contacts shared with one scope. Duplicates, merges and
 * erasure never cross books.
 */
final readonly class BookData
{
    private function __construct(
        public string $type,
        public string $id,
        public bool $shared,
    ) {}

    public static function owner(Model $owner): self
    {
        return new self($owner->getMorphClass(), Morphs::key($owner), false);
    }

    public static function scope(Model $scope): self
    {
        return new self($scope->getMorphClass(), Morphs::key($scope), true);
    }

    public static function of(ContactModel $contact): self
    {
        return $contact->scope_type !== null && $contact->scope_id !== null
            ? new self($contact->scope_type, $contact->scope_id, true)
            : new self($contact->owner_type, $contact->owner_id, false);
    }

    /**
     * @return Builder<ContactModel>
     */
    public function contacts(): Builder
    {
        $query = ContactModel::query();

        return $this->shared
            ? $query->where('scope_type', $this->type)->where('scope_id', $this->id)
            : $query->where('owner_type', $this->type)->where('owner_id', $this->id)->whereNull('scope_type');
    }

    public function contains(ContactModel $contact): bool
    {
        return $contact->bookKey() === $this->key();
    }

    public function key(): string
    {
        return ($this->shared ? 'scope:' : 'owner:').$this->type.':'.$this->id;
    }
}
