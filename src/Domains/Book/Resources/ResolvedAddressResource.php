<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Callsheet\Domains\Address\Data\ReadinessIssueData;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolvedAddressData;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * The flat address a consumer copies onto an order or quote: the snapshot
 * (`v: 1`), where it came from, and its readiness issues for the purpose.
 *
 * @property ResolvedAddressData $resource
 */
final class ResolvedAddressResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        $fields = [];

        foreach (['administrative_area', 'locality', 'dependent_locality', 'postal_code', 'sorting_code', 'address_line1', 'address_line2', 'address_line3', 'organization', 'recipient', 'locale', 'contact_name', 'phone', 'email', 'source_address_id'] as $field) {
            $fields[$field] = $schema->string()->nullable()->required();
        }

        return [
            'purpose' => $schema->string()->required(),
            'source' => $schema->string()->description('explicit, owner or scope; any other value names the system an on-file address came from, which is read-only.')->required(),
            'address_id' => $schema->string()->nullable()->description('Null for an on-file row.')->required(),
            'v' => $schema->integer()->description('The snapshot shape version.')->required(),
            'country_code' => $schema->string()->required(),
            ...$fields,
            'formatted' => $schema->object([
                'single_line' => $schema->string()->required(),
                'lines' => $schema->array()->items($schema->string())->required(),
                'label' => $schema->array()->items($schema->string())->required(),
            ])->required(),
            'issues' => $schema->array()->items($schema->object(['code' => $schema->string()->required(), 'field' => $schema->string()->nullable()->required()]))->description('Readiness problems for the purpose; empty when ready.')->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $resolved = $this->resource;

        return [
            'purpose' => $resolved->purpose,
            'source' => $resolved->source,
            'address_id' => $resolved->address?->id,
            ...$resolved->snapshot->toArray(),
            'issues' => array_map(static fn (ReadinessIssueData $issue): array => $issue->toArray(), $resolved->issues),
        ];
    }
}
