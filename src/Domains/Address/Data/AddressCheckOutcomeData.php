<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

/**
 * What `POST /addresses/check` answers: field errors, readiness issues per
 * purpose asked about, and the address formatted (null when the country is
 * not allowed).
 */
final readonly class AddressCheckOutcomeData
{
    /**
     * @param  array<string, string>  $errors
     * @param  array<string, list<ReadinessIssueData>>  $readiness
     */
    public function __construct(
        public AddressFieldsData $fields,
        public array $errors,
        public array $readiness,
        public ?FormattedAddressData $formatted,
    ) {}
}
