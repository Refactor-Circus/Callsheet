<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Services;

use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Support\Text;

/**
 * Scores how likely two contacts are the same (D-015): +0.6 for a shared
 * E.164 number, +0.6 for a shared email, +0.4 for a shared address
 * fingerprint, +0.3 × the Jaro-Winkler similarity of their case-folded,
 * accent-stripped names; capped at 1.
 *
 * Contacts are compared with their addresses and contact points loaded.
 */
final class DuplicateScoring
{
    /**
     * @return array{score: float, reasons: list<string>}
     */
    public function score(ContactModel $a, ContactModel $b): array
    {
        $score = 0.0;
        $reasons = [];

        if (array_intersect($this->keys($a, ContactPointKind::Phone), $this->keys($b, ContactPointKind::Phone)) !== []) {
            $score += 0.6;
            $reasons[] = 'phone';
        }

        if (array_intersect($this->keys($a, ContactPointKind::Email), $this->keys($b, ContactPointKind::Email)) !== []) {
            $score += 0.6;
            $reasons[] = 'email';
        }

        if (array_intersect($this->fingerprints($a), $this->fingerprints($b)) !== []) {
            $score += 0.4;
            $reasons[] = 'address';
        }

        $similarity = $this->nameSimilarity($a, $b);

        if ($similarity > 0.0) {
            $score += 0.3 * $similarity;

            if ($similarity >= 0.85) {
                $reasons[] = 'name';
            }
        }

        return ['score' => round(min(1.0, $score), 3), 'reasons' => $reasons];
    }

    public function nameSimilarity(ContactModel $a, ContactModel $b): float
    {
        $first = Text::plain($a->full_name ?? $a->organization);
        $second = Text::plain($b->full_name ?? $b->organization);

        return $first === '' || $second === '' ? 0.0 : Text::jaroWinkler($first, $second);
    }

    /**
     * @return list<string>
     */
    private function keys(ContactModel $contact, ContactPointKind $kind): array
    {
        return array_values($contact->contactPoints
            ->filter(static fn (ContactPointModel $point): bool => $point->kind === $kind && $point->is_valid)
            ->map(static fn (ContactPointModel $point): string => $kind === ContactPointKind::Phone ? (string) $point->value : $point->comparison_key)
            ->all());
    }

    /**
     * @return list<string>
     */
    private function fingerprints(ContactModel $contact): array
    {
        return array_values($contact->addresses->map(static fn (AddressModel $address): string => $address->fingerprint)->all());
    }
}
