<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Data;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Contact\Support\ContactFieldsRules;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Keystone\Data\Data;

/**
 * One contact from another system, keyed by `(external_source,
 * external_id)` within its owner's book, with its addresses (each may be
 * the owner's default for purposes in `default_for`) and contact points
 * (which may carry a recorded verification).
 */
final readonly class ImportContactData extends Data
{
    /**
     * @param  array<string, mixed>  $contact
     * @param  list<array<string, mixed>>  $addresses
     * @param  list<array<string, mixed>>  $contactPoints
     */
    public function __construct(
        public string $externalSource,
        public string $externalId,
        public array $contact = [],
        public ?Model $owner = null,
        public ?Model $scope = null,
        public array $addresses = [],
        public array $contactPoints = [],
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'external_source' => ['required', 'string', 'max:64'],
            'external_id' => ['required', 'string', 'max:191'],
            ...ContactFieldsRules::rules(),
            ...Morphs::ownerRules(),
            ...Morphs::scopeRules(),
            'addresses' => ['sometimes', 'array', 'max:50'],
            ...AddressFieldsData::rules('addresses.*.'),
            ...Purposes::rules('addresses', 'addresses.*.purposes'),
            ...Purposes::rules('addresses', 'addresses.*.default_for'),
            'addresses.*.label' => ['sometimes', 'nullable', 'string', 'max:255'],
            'contact_points' => ['sometimes', 'array', 'max:50'],
            'contact_points.*.kind' => ['required', Rule::enum(ContactPointKind::class)],
            'contact_points.*.value' => ['required', 'string', 'max:320'],
            'contact_points.*.country' => ['sometimes', 'nullable', 'string', 'size:2'],
            'contact_points.*.extension' => ['sometimes', 'nullable', 'string', 'max:16'],
            'contact_points.*.service' => ['sometimes', 'nullable', 'string', 'max:32'],
            ...Purposes::rules('contact_points', 'contact_points.*.purposes'),
            'contact_points.*.label' => ['sometimes', 'nullable', 'string', 'max:255'],
            'contact_points.*.primary' => ['sometimes', 'boolean'],
            'contact_points.*.verified_at' => ['sometimes', 'nullable', 'date'],
            'contact_points.*.verification_source' => ['sometimes', 'nullable', 'string', 'max:32'],
        ];
    }

    /**
     * @param  array<array-key, mixed>  $validated
     * @return array<array-key, mixed>
     */
    protected static function prepare(array $validated): array
    {
        $morphs = app(Morphs::class);
        $fields = array_keys(ContactFieldsRules::rules());

        return [
            ...$validated,
            'contact' => array_intersect_key($validated, array_flip($fields)),
            'owner' => $morphs->ownerFrom($validated),
            'scope' => $morphs->scopeFrom($validated),
            'addresses' => array_values(is_array($validated['addresses'] ?? null) ? $validated['addresses'] : []),
            'contact_points' => array_values(is_array($validated['contact_points'] ?? null) ? $validated['contact_points'] : []),
        ];
    }
}
