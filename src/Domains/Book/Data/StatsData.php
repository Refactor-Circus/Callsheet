<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

/**
 * Counts over the contacts the actor may view.
 */
final readonly class StatsData
{
    /**
     * @param  array<string, int>  $addressesByCountry
     * @param  array<string, int>  $addressesByVerification
     * @param  array<string, int>  $contactPointsByKind
     */
    public function __construct(
        public int $contacts,
        public int $sharedContacts,
        public int $addresses,
        public int $contactPoints,
        public array $addressesByCountry,
        public array $addressesByVerification,
        public array $contactPointsByKind,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'contacts' => $this->contacts,
            'shared_contacts' => $this->sharedContacts,
            'addresses' => $this->addresses,
            'contact_points' => $this->contactPoints,
            'addresses_by_country' => $this->addressesByCountry,
            'addresses_by_verification' => $this->addressesByVerification,
            'contact_points_by_kind' => $this->contactPointsByKind,
        ];
    }
}
