<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Data\Missing;

/**
 * A new address on a contact: the postal fields flat at the top level,
 * the purposes it serves (`[]` = general), and an optional label.
 * `recipient` and `organization` are label overrides; on an existing
 * address (same fingerprint) they, and the label, change only when sent.
 */
final readonly class CreateAddressData extends Data
{
    /**
     * @param  list<string>  $purposes
     */
    public function __construct(
        public AddressFieldsData $fields,
        public array $purposes = [],
        public string|Missing|null $label = new Missing,
        public string|Missing|null $recipient = new Missing,
        public string|Missing|null $organization = new Missing,
        public bool|Missing|null $isResidential = new Missing,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            ...AddressFieldsData::rules(),
            ...Purposes::rules('addresses'),
            'label' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_residential' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    /**
     * @param  array<array-key, mixed>  $validated
     * @return array<array-key, mixed>
     */
    protected static function prepare(array $validated): array
    {
        return [...$validated, 'fields' => AddressFieldsData::fromColumns($validated)];
    }
}
