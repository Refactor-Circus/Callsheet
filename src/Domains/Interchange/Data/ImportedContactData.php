<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Data;

use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;

/**
 * What one import did: whether it created the contact, whether anything
 * was written at all, and what it kept despite problems (an address
 * failing its country's rules, a phone that would not parse).
 */
final readonly class ImportedContactData
{
    /**
     * @param  list<array{path: string, code: string, field: string|null}>  $issues
     */
    public function __construct(
        public ContactModel $contact,
        public bool $created,
        public bool $changed,
        public array $issues = [],
    ) {}

    /**
     * @return array{id: string, created: bool, changed: bool, issues: list<array{path: string, code: string, field: string|null}>}
     */
    public function toArray(): array
    {
        return ['id' => $this->contact->id, 'created' => $this->created, 'changed' => $this->changed, 'issues' => $this->issues];
    }
}
