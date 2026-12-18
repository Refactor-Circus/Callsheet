<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

/**
 * One subdivision of a country (a state, a prefecture), with its children
 * where the data defines them.
 */
final readonly class SubdivisionData
{
    /**
     * @param  list<SubdivisionData>  $children
     */
    public function __construct(
        public string $code,
        public string $name,
        public ?string $iso31662 = null,
        public ?string $localCode = null,
        public ?string $localName = null,
        public ?string $postalCodePattern = null,
        public array $children = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'iso_3166_2' => $this->iso31662,
            'local_code' => $this->localCode,
            'local_name' => $this->localName,
            'children' => array_map(static fn (SubdivisionData $child): array => $child->toArray(), $this->children),
        ];
    }
}
