<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Pagination\Pagination;

/**
 * Filters for the addresses the actor may view: a purpose (its default
 * first), a contact, and a search over names, label, first line, locality
 * and postal code.
 */
final readonly class ListAddressesData extends Data
{
    public function __construct(
        public ?string $purpose = null,
        public ?string $contactId = null,
        public ?string $q = null,
        public int $perPage = 25,
        public int $page = 1,
    ) {}

    public static function pagination(): Pagination
    {
        return Pagination::pages(default: 25, max: 100);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'purpose' => ['sometimes', 'nullable', 'string', Rule::in(Purposes::of('addresses'))],
            'contact_id' => ['sometimes', 'nullable', 'string', 'size:26'],
            'q' => ['sometimes', 'nullable', 'string', 'max:191'],
        ] + self::pagination()->rules();
    }
}
