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
        ];
    }
}
