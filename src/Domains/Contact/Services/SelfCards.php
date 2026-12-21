<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use RefactorCircus\Callsheet\Domains\Contact\Enums\ContactKind;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Morphs;

/**
 * Every owner's one self card ("My Card"), made on first use. Two requests
 * racing to make it both get the same row: the loser's insert hits the
 * unique `(owner_type, owner_id, self_key)` index and reads the winner's.
 */
final class SelfCards
{
    public function for(Model $owner): ContactModel
    {
        $existing = $this->find($owner);

        if ($existing !== null) {
            return $existing;
        }

        // One atomic insert, not wrapped in a transaction of its own: on
        // PostgreSQL a failed statement aborts its transaction, and the
        // re-read below must still run.
        try {
            return ContactModel::query()->create([
                'owner_type' => $owner->getMorphClass(),
                'owner_id' => Morphs::key($owner),
                'kind' => ContactKind::Person,
                'self_key' => ContactModel::SELF,
                'full_name' => self::nameOf($owner),
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            return $this->find($owner) ?? throw $exception;
        }
    }

    public function find(Model $owner): ?ContactModel
    {
        return ContactModel::query()
            ->where('owner_type', $owner->getMorphClass())
            ->where('owner_id', Morphs::key($owner))
            ->where('self_key', ContactModel::SELF)
            ->first();
    }

    private static function nameOf(Model $owner): ?string
    {
        $name = $owner->getAttribute('name');

        return is_string($name) && trim($name) !== '' ? trim($name) : null;
    }
}
