<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;

/**
 * A contact that may be the same person or organization as another in the
 * same book, with a score from 0 to 1 and the reasons for it
 * (`phone`, `email`, `address`, `name`).
 */
final readonly class DuplicateCandidateData
{
    /**
     * @param  list<string>  $reasons
     */
    public function __construct(
        public ContactModel $contact,
        public ContactModel $duplicate,
        public float $score,
        public array $reasons,
    ) {}

    /**
     * @return array{id: string, contact_id: string, score: float, reasons: list<string>}
     */
    public function toArray(): array
    {
        return ['id' => $this->duplicate->id, 'contact_id' => $this->contact->id, 'score' => $this->score, 'reasons' => $this->reasons];
    }
}
