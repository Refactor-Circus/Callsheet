<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use RefactorCircus\Callsheet\Domains\Address\Data\ReadinessIssueData;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;

/**
 * The address a purpose resolved to, where it came from, and whether it is
 * ready for that purpose. `source` is `owner`, `scope`, `self`, `explicit`,
 * or a host provider's own name; `address` is null for an address on file
 * that a host provider supplies without a book row.
 */
final readonly class ResolvedAddressData
{
    /**
     * @param  list<ReadinessIssueData>  $issues
     */
    public function __construct(
        public string $purpose,
        public string $source,
        public AddressSnapshotData $snapshot,
        public ?AddressModel $address = null,
        public array $issues = [],
    ) {}

    public function isReady(): bool
    {
        return $this->issues === [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'purpose' => $this->purpose,
            'source' => $this->source,
            'address_id' => $this->address?->id,
            'ready' => $this->isReady(),
            'issues' => array_map(static fn (ReadinessIssueData $issue): array => $issue->toArray(), $this->issues),
            'snapshot' => $this->snapshot->toArray(),
        ];
    }
}
