<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Whose data to erase: an owner by morph type and id. The owner row may
 * already be gone, so neither is looked up.
 */
final readonly class EraseOwnerData extends Data
{
    public function __construct(
        public string $ownerType,
        public string $ownerId,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'owner_type' => ['required', 'string', 'max:191'],
            'owner_id' => ['required', 'string', 'max:191'],
        ];
    }
}
