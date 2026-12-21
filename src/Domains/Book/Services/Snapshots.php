<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Services;

use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressFormatter;
use RefactorCircus\Callsheet\Domains\Address\Data\FormatOptionsData;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Data\AddressSnapshotData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;

/**
 * Freezes an address, with its contact's name and preferred phone and
 * email for the purpose, into a snapshot.
 */
final class Snapshots
{
    public function __construct(private readonly AddressFormatter $formatter) {}

    public function of(AddressModel $address, ?string $purpose = null): AddressSnapshotData
    {
        $contact = $address->contact;
        $fields = $address->fields();

        return new AddressSnapshotData(
            fields: $fields,
            formatted: $this->formatter->format($fields, new FormatOptionsData(locale: $address->locale)),
            contactName: $address->recipient ?? ($contact->displayName() === '' ? null : $contact->displayName()),
            phone: $this->preferred($contact->contactPoints->all(), ContactPointKind::Phone, $purpose),
            email: $this->preferred($contact->contactPoints->all(), ContactPointKind::Email, $purpose),
            sourceAddressId: $address->id,
        );
    }

    /**
     * The primary valid point of a kind, preferring one marked for the
     * purpose; else the first valid one.
     *
     * @param  array<int, ContactPointModel>  $points
     */
    private function preferred(array $points, ContactPointKind $kind, ?string $purpose): ?string
    {
        $candidates = array_values(array_filter($points, static fn (ContactPointModel $point): bool => $point->kind === $kind && $point->is_valid && $point->value !== null));

        usort($candidates, static fn (ContactPointModel $a, ContactPointModel $b): int => [
            $purpose !== null && in_array($purpose, $b->purposeList(), true), $b->is_primary,
        ] <=> [
            $purpose !== null && in_array($purpose, $a->purposeList(), true), $a->is_primary,
        ]);

        return $candidates[0]->value ?? null;
    }
}
