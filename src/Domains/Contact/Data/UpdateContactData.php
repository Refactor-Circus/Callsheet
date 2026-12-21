<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Data;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Contact\Enums\ContactKind;
use RefactorCircus\Callsheet\Domains\Contact\Support\ContactFieldsRules;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Data\Missing;

/**
 * A partial edit of a contact. Sending `scope_type` and `scope_id` shares
 * it with that scope; sending both as null takes it back into the owner's
 * own book.
 */
final readonly class UpdateContactData extends Data
{
    /**
     * @param  array<string, mixed>|Missing|null  $meta
     */
    public function __construct(
        public ContactKind|Missing $kind = new Missing,
        public string|Missing|null $fullName = new Missing,
        public string|Missing|null $honorificPrefix = new Missing,
        public string|Missing|null $givenName = new Missing,
        public string|Missing|null $additionalName = new Missing,
        public string|Missing|null $familyName = new Missing,
        public string|Missing|null $honorificSuffix = new Missing,
        public string|Missing|null $nickname = new Missing,
        public string|Missing|null $organization = new Missing,
        public string|Missing|null $organizationUnit = new Missing,
        public string|Missing|null $jobTitle = new Missing,
        public string|Missing|null $label = new Missing,
        public string|Missing|null $note = new Missing,
        public array|Missing|null $meta = new Missing,
        public Model|Missing|null $scope = new Missing,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [...ContactFieldsRules::rules(), ...Morphs::scopeRules()];
    }

    /**
     * The contact's own columns that were sent.
     *
     * @return array<string, mixed>
     */
    public function columns(): array
    {
        return array_diff_key($this->toArray(), ['scope' => true]);
    }

    /**
     * @param  array<array-key, mixed>  $validated
     * @return array<array-key, mixed>
     */
    protected static function prepare(array $validated): array
    {
        if (array_key_exists('scope_type', $validated)) {
            $validated['scope'] = app(Morphs::class)->scopeFrom($validated);
        }

        return $validated;
    }
}
