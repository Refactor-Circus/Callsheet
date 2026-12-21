<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

/**
 * What checking an address against its country's rules found: the fields as
 * they would be stored (subdivisions as codes, unused fields dropped while
 * `validation.unused_fields` is `drop`), field-keyed messages, and the same
 * findings as readiness issues.
 */
final readonly class AddressCheckResultData
{
    /**
     * @param  array<string, string>  $errors
     * @param  list<ReadinessIssueData>  $issues
     */
    public function __construct(
        public AddressFieldsData $fields,
        public array $errors = [],
        public array $issues = [],
    ) {}

    public function passes(): bool
    {
        return $this->errors === [];
    }
}
