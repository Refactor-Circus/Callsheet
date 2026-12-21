<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

use DateTimeInterface;
use RefactorCircus\Callsheet\Domains\Address\Enums\GeocodeGranularity;
use RefactorCircus\Callsheet\Domains\Address\Enums\VerificationStatus;

/**
 * What an address verification driver found: a status, an optional
 * corrected address, the geocode and its precision, and where it came from.
 * Stored as advice; it never changes the user's fields by itself.
 */
final readonly class AddressVerificationData
{
    /**
     * @param  list<string>  $messages
     */
    public function __construct(
        public VerificationStatus $status,
        public string $provider,
        public ?AddressFieldsData $suggestion = null,
        public GeocodeGranularity $granularity = GeocodeGranularity::None,
        public ?bool $isResidential = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?string $reference = null,
        public array $messages = [],
        public ?DateTimeInterface $retainUntil = null,
    ) {}
}
