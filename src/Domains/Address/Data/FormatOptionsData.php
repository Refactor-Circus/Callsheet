<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

/**
 * How to format an address: the locale country names are shown in, the
 * country the label is posted from, and the recipient lines above it.
 */
final readonly class FormatOptionsData
{
    public function __construct(
        public ?string $locale = null,
        public ?string $originCountry = null,
        public ?string $recipient = null,
        public ?string $organization = null,
    ) {}
}
