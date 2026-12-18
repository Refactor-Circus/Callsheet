<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

/**
 * Why an address is not ready for a purpose: `missing:{field}`,
 * `invalid:{field}`, `unverified` or `country_not_allowed`.
 */
final readonly class ReadinessIssueData
{
    public function __construct(
        public string $code,
        public ?string $field = null,
    ) {}

    /**
     * @return array{code: string, field: string|null}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'field' => $this->field];
    }
}
