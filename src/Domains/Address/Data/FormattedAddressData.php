<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

/**
 * An address formatted for its country: one line, display lines, and the
 * postal label (uppercase fields, destination country when posted abroad).
 */
final readonly class FormattedAddressData
{
    /**
     * @param  list<string>  $lines
     * @param  list<string>  $label
     */
    public function __construct(
        public string $singleLine,
        public array $lines,
        public array $label,
    ) {}

    /**
     * @return array{single_line: string, lines: list<string>, label: list<string>}
     */
    public function toArray(): array
    {
        return ['single_line' => $this->singleLine, 'lines' => $this->lines, 'label' => $this->label];
    }
}
