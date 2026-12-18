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
    public static function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(ContactPointKind::class)],
            'value' => ['required', 'string', 'max:320'],
            'country' => ['sometimes', 'nullable', 'string', 'size:2', 'alpha'],
            'extension' => ['sometimes', 'nullable', 'string', 'max:16', 'regex:/^[0-9]+$/'],
            'service' => ['sometimes', 'nullable', 'string', 'max:32', 'required_if:kind,handle'],
            ...Purposes::rules('contact_points'),
            'label' => ['sometimes', 'nullable', 'string', 'max:255'],
            'primary' => ['sometimes', 'boolean'],
        ];
    }
}
