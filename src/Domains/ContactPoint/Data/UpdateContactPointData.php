<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Data;

use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Data\Missing;

/**
 * A partial edit of a contact point; its kind never changes. A new value
 * is normalised again and clears the recorded verification.
 */
final readonly class UpdateContactPointData extends Data
{
    /**
     * @param  list<string>|Missing  $purposes
     */
    public function __construct(
        public string|Missing $value = new Missing,
        public string|Missing|null $country = new Missing,
        public string|Missing|null $extension = new Missing,
        public string|Missing|null $service = new Missing,
        public array|Missing $purposes = new Missing,
        public string|Missing|null $label = new Missing,
        public bool|Missing $primary = new Missing,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'value' => ['sometimes', 'required', 'string', 'max:320'],
            'country' => ['sometimes', 'nullable', 'string', 'size:2', 'alpha'],
            'extension' => ['sometimes', 'nullable', 'string', 'max:16', 'regex:/^[0-9]+$/'],
            'service' => ['sometimes', 'nullable', 'string', 'max:32'],
            ...Purposes::rules('contact_points'),
            'label' => ['sometimes', 'nullable', 'string', 'max:255'],
            'primary' => ['sometimes', 'boolean'],
        ];
    }
}
