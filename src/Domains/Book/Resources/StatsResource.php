<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Callsheet\Domains\Book\Data\StatsData;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * @property StatsData $resource
 */
final class StatsResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'contacts' => $schema->integer()->required(),
            'shared_contacts' => $schema->integer()->required(),
            'addresses' => $schema->integer()->required(),
            'contact_points' => $schema->integer()->required(),
            'addresses_by_country' => $schema->object()->description('Country code to count.')->required(),
            'addresses_by_verification' => $schema->object()->description('Verification status (or unverified) to count.')->required(),
            'contact_points_by_kind' => $schema->object()->description('Kind to count.')->required(),
            'contacts_by_scope' => $schema->array()->items($schema->object([
                'scope_type' => $schema->string()->nullable()->description('Null for contacts not shared with a scope.')->required(),
                'scope_id' => $schema->string()->nullable()->required(),
                'count' => $schema->integer()->required(),
            ]))->description('Up to 10 scopes, most contacts first.')->required(),
            'recent_contacts' => $schema->array()->items($schema->object([
                'id' => $schema->string()->required(),
                'display_name' => $schema->string()->required(),
                'kind' => $schema->string()->enum(['person', 'organization'])->required(),
                'updated_at' => $schema->string()->nullable()->required(),
            ]))->description('The 5 contacts changed most recently.')->required(),
            'addresses_needing_attention' => $schema->integer()->description('Addresses with validation issues or that could not be verified.')->required(),
            'attention_addresses' => $schema->array()->items($schema->object([
                'id' => $schema->string()->description('The address_id.')->required(),
                'contact_id' => $schema->string()->required(),
                'contact_name' => $schema->string()->required(),
                'country_code' => $schema->string()->required(),
                'reasons' => $schema->array()->items($schema->string()->enum(['validation_issues', 'unverifiable']))->required(),
            ]))->description('The 5 most recently changed addresses that need attention.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $stats = $this->resource;

        return [
            'contacts' => $stats->contacts,
            'shared_contacts' => $stats->sharedContacts,
            'addresses' => $stats->addresses,
            'contact_points' => $stats->contactPoints,
            'addresses_by_country' => (object) $stats->addressesByCountry,
            'addresses_by_verification' => (object) $stats->addressesByVerification,
            'contact_points_by_kind' => (object) $stats->contactPointsByKind,
            'contacts_by_scope' => $stats->contactsByScope,
            'recent_contacts' => $stats->recentContacts,
            'addresses_needing_attention' => $stats->addressesNeedingAttention,
            'attention_addresses' => $stats->attentionAddresses,
        ];
    }
}
