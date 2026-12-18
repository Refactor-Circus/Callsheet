<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Data;

/**
 * A contact point's value in its standard form, and the key that finds it
 * again (`(contact_id, kind, comparison_key)` is unique). An imported phone
 * that does not parse keeps its input in `rawValue`, with `value` null and
 * `isValid` false.
 */
final readonly class NormalisedPointData
{
    public function __construct(
        public ?string $value,
        public string $comparisonKey,
        public bool $isValid = true,
        public ?string $rawValue = null,
        public ?string $countryCode = null,
        public ?string $numberType = null,
        public ?string $extension = null,
        public ?string $service = null,
    ) {}

    /**
     * @return array<string, string|bool|null>
     */
    public function columns(): array
    {
        return [
            'value' => $this->value,
            'comparison_key' => $this->comparisonKey,
            'is_valid' => $this->isValid,
            'raw_value' => $this->rawValue,
            'country_code' => $this->countryCode,
            'number_type' => $this->numberType,
            'extension' => $this->extension,
            'service' => $this->service,
        ];
    }
}
