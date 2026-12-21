<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Resources;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Request;
use Illuminate\JsonSchema\Types\Type;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressCheckOutcomeData;
use RefactorCircus\Callsheet\Domains\Address\Data\ReadinessIssueData;
use RefactorCircus\Keystone\Http\Resources\JsonResource;

/**
 * @property AddressCheckOutcomeData $resource
 */
final class AddressCheckResource extends JsonResource
{
    /**
     * @return array<string, Type>
     */
    public static function schema(JsonSchema $schema): array
    {
        return [
            'valid' => $schema->boolean()->required(),
            'errors' => $schema->object()->description('Field to messages; empty when the address passes its country\'s rules.')->required(),
            'readiness' => $schema->object()->description('Purpose to readiness issues, for the purposes asked about.')->required(),
            'fields' => $schema->object()->description('The fields as they would be stored (subdivision codes, uppercase where the country wants it).')->required(),
            'formatted' => $schema->object()->nullable()->required(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $outcome = $this->resource;
        $formatted = $outcome->formatted;

        return [
            'valid' => $outcome->errors === [],
            'errors' => (object) $outcome->errors,
            'readiness' => (object) array_map(static fn (array $issues): array => array_map(static fn (ReadinessIssueData $issue): array => $issue->toArray(), $issues), $outcome->readiness),
            'fields' => (object) $outcome->fields->columns(),
            'formatted' => $formatted === null ? null : ['single_line' => $formatted->singleLine, 'lines' => $formatted->lines, 'label' => $formatted->label],
        ];
    }
}
