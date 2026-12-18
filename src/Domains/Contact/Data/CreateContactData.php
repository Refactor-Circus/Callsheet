<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Data;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Address\Data\CreateAddressData;
use RefactorCircus\Callsheet\Domains\Contact\Enums\ContactKind;
use RefactorCircus\Callsheet\Domains\Contact\Support\ContactFieldsRules;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\AddContactPointData;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Keystone\Data\Attributes\ListOf;
use RefactorCircus\Keystone\Data\Data;

/**
 * A new contact: its names, kind and label, the book it goes in (the
 * owner, by default the acting user, and optionally a scope it is shared
 * with), and its first addresses and contact points.
 */
final readonly class CreateContactData extends Data
{
    /**
     * @param  array<string, mixed>|null  $meta
     * @param  list<CreateAddressData>  $addresses
     * @param  list<AddContactPointData>  $contactPoints
     */
    public function __construct(
        public ContactKind $kind = ContactKind::Person,
        public ?string $fullName = null,
        public ?string $honorificPrefix = null,
        public ?string $givenName = null,
        public ?string $additionalName = null,
        public ?string $familyName = null,
        public ?string $honorificSuffix = null,
        public ?string $nickname = null,
        public ?string $organization = null,
        public ?string $organizationUnit = null,
        public ?string $jobTitle = null,
        public ?string $label = null,
        public ?string $note = null,
        public ?array $meta = null,
        public ?Model $owner = null,
        public ?Model $scope = null,
        #[ListOf(CreateAddressData::class)]
        public array $addresses = [],
        #[ListOf(AddContactPointData::class)]
        public array $contactPoints = [],
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            ...ContactFieldsRules::rules(),
            ...Morphs::ownerRules(),
            ...Morphs::scopeRules(),
            'addresses' => ['sometimes', 'array', 'max:50'],
            ...CreateAddressData::rules('addresses.*.'),
            'contact_points' => ['sometimes', 'array', 'max:50'],
            ...AddContactPointData::rules('contact_points.*.'),
        ];
    }

    /**
     * The contact's own columns.
     *
     * @return array<string, mixed>
     */
    public function columns(): array
    {
        return array_diff_key($this->toArray(), array_flip(['owner', 'scope', 'addresses', 'contact_points']));
    }

    /**
     * @param  array<array-key, mixed>  $validated
     * @return array<array-key, mixed>
     */
    protected static function prepare(array $validated): array
    {
        $morphs = app(Morphs::class);

        return [...$validated, 'owner' => $morphs->ownerFrom($validated), 'scope' => $morphs->scopeFrom($validated)];
    }
}
