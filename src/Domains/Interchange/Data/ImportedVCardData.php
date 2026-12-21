<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Data;

/**
 * What a vCard import did: cards created, updated and skipped (unchanged),
 * properties dropped (those Callsheet does not keep), and per-card issues.
 */
final readonly class ImportedVCardData
{
    /**
     * @param  list<string>  $ids
     * @param  list<array{card: int, path: string, code: string, field: string|null}>  $issues
     */
    public function __construct(
        public int $created,
        public int $updated,
        public int $skipped,
        public int $dropped,
        public array $ids = [],
        public array $issues = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'created' => $this->created,
            'updated' => $this->updated,
            'skipped' => $this->skipped,
            'dropped_properties' => $this->dropped,
            'ids' => $this->ids,
            'issues' => $this->issues,
        ];
    }
}
