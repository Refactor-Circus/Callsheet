<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Data;

use Illuminate\Validation\Rule;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Data\Missing;

/**
 * A phone, email, URL or handle to add to a contact. `country` is the
 * region a national phone number is read in; `service` names a handle's
 * network.
 */
final readonly class AddContactPointData extends Data
{
    /**
     * @param  list<string>  $purposes
     */
    public function __construct(
        public ContactPointKind $kind,
        public string $value,
        public ?string $country = null,
        public ?string $extension = null,
        public ?string $service = null,
        public array $purposes = [],
        public string|Missing|null $label = new Missing,
        public bool $primary = false,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'kind' => ['required', Rule::enum(ContactPointKind::class)],
            $prefix.'value' => ['required', 'string', 'max:320'],
            $prefix.'country' => ['sometimes', 'nullable', 'string', 'size:2', 'alpha'],
            $prefix.'extension' => ['sometimes', 'nullable', 'string', 'max:16', 'regex:/^[0-9]+$/'],
            $prefix.'service' => ['sometimes', 'nullable', 'string', 'max:32', 'required_if:'.$prefix.'kind,handle'],
            ...Purposes::rules('contact_points', $prefix.'purposes'),
            $prefix.'label' => ['sometimes', 'nullable', 'string', 'max:255'],
            $prefix.'primary' => ['sometimes', 'boolean'],
        ];
    }
}
