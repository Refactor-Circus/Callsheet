<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Data;

/**
 * Everything the address book holds for one owner: the self card, the
 * contacts they own and their defaults as JSON, and the book as vCard.
 */
final readonly class SubjectExportData
{
    /**
     * @param  array{self: array<string, mixed>|null, contacts: list<array<string, mixed>>, defaults: list<array<string, mixed>>}  $json
     */
    public function __construct(
        public array $json,
        public string $vcard,
    ) {}
}
