<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormattedAddressData;

/**
 * An address frozen at the moment a consumer used it: an order, a quote, a
 * shipment copies this, never a reference to the live, editable row.
 */
final readonly class AddressSnapshotData
{
    public function __construct(
        public AddressFieldsData $fields,
        public FormattedAddressData $formatted,
        public ?string $contactName = null,
        public ?string $phone = null,
        public ?string $email = null,
        public ?string $sourceAddressId = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->fields->columns(),
            'contact_name' => $this->contactName,
            'phone' => $this->phone,
            'email' => $this->email,
            'formatted' => $this->formatted->toArray(),
            'source_address_id' => $this->sourceAddressId,
        ];
    }
}
