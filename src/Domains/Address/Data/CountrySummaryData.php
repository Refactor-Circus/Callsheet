<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

/**
 * An allowed country: its ISO 3166-1 alpha-2 code and CLDR name.
 */
final readonly class CountrySummaryData
{
    public function __construct(
        public string $code,
        public string $name,
    ) {}
}
