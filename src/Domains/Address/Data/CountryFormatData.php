<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

/**
 * A country's address format and its top-level subdivisions (with one
 * level of children), for clients that build address forms.
 */
final readonly class CountryFormatData
{
    /**
     * @param  list<SubdivisionData>  $subdivisions
     */
    public function __construct(
        public AddressFormatData $format,
        public array $subdivisions,
    ) {}
}
