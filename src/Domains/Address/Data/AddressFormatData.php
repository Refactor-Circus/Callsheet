<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

/**
 * A country's address format: the fields it uses and requires, in order,
 * their labels, the fields written in capitals on a label, and its postal
 * code pattern.
 */
final readonly class AddressFormatData
{
    /**
     * @param  list<string>  $usedFields  column names, in display order
     * @param  list<string>  $requiredFields  column names
     * @param  list<string>  $uppercaseFields  column names
     * @param  array<string, string>  $labels  column name => label
     * @param  list<string>  $subdivisionFields  the columns that hold subdivision codes, top first
     */
    public function __construct(
        public string $countryCode,
        public string $countryName,
        public array $usedFields,
        public array $requiredFields,
        public array $uppercaseFields,
        public array $labels,
        public ?string $postalCodePattern = null,
        public ?string $postalCodeExample = null,
        public ?string $postalCodePrefix = null,
        public array $subdivisionFields = [],
    ) {}

    public function uses(string $field): bool
    {
        return in_array($field, $this->usedFields, true);
    }

    public function requires(string $field): bool
    {
        return in_array($field, $this->requiredFields, true);
    }
}
