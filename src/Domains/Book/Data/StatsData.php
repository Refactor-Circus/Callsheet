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
     * @param  list<array{scope_type: string|null, scope_id: string|null, count: int}>  $contactsByScope
     * @param  list<array{id: string, display_name: string, kind: string, updated_at: string|null}>  $recentContacts
     * @param  list<array{id: string, contact_id: string, contact_name: string, country_code: string, reasons: list<string>}>  $attentionAddresses
     */
    public function __construct(
        public int $contacts,
        public int $sharedContacts,
        public int $addresses,
        public int $contactPoints,
        public array $addressesByCountry,
        public array $addressesByVerification,
        public array $contactPointsByKind,
        public array $contactsByScope = [],
        public array $recentContacts = [],
        public int $addressesNeedingAttention = 0,
        public array $attentionAddresses = [],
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
            'contacts_by_scope' => $this->contactsByScope,
            'recent_contacts' => $this->recentContacts,
            'addresses_needing_attention' => $this->addressesNeedingAttention,
            'attention_addresses' => $this->attentionAddresses,
        ];
    }
}
