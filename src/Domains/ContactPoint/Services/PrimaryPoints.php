<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Services;

use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;

/**
 * Keeps at most one primary point per contact, kind and purpose: making a
 * point primary unsets it on the contact's other points of the same kind
 * that share a purpose (or, for a general point, that are general too).
 * Called inside the writing action's transaction.
 */
final class PrimaryPoints
{
    public function promote(ContactPointModel $point): void
    {
        $purposes = $point->purposeList();

        ContactPointModel::query()
            ->where('contact_id', $point->contact_id)
            ->where('kind', $point->kind)
            ->whereKeyNot($point->getKey())
            ->where('is_primary', true)
            ->get()
            ->filter(static fn (ContactPointModel $other): bool => $purposes === [] || $other->purposeList() === []
                ? $purposes === $other->purposeList()
                : array_intersect($purposes, $other->purposeList()) !== [])
            ->each(static fn (ContactPointModel $other): bool => $other->forceFill(['is_primary' => false])->save());
    }
}
