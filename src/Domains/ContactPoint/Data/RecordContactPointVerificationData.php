<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Data;

use DateTimeInterface;
use RefactorCircus\Keystone\Data\Data;

/**
 * When and by whom a contact point was confirmed to reach its owner (a
 * verified destination in an identity system, a confirmed import). A null
 * `verified_at` clears the record.
 */
final readonly class RecordContactPointVerificationData extends Data
{
    public function __construct(
        public ?DateTimeInterface $verifiedAt = null,
        public ?string $source = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'verified_at' => ['nullable', 'date'],
            'source' => ['nullable', 'string', 'max:32', 'required_with:verified_at'],
        ];
    }

    public static function clear(): self
    {
        return new self;
    }
}
