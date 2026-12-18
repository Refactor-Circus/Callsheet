<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Support;

use Illuminate\Validation\Rule;
use RefactorCircus\Callsheet\Domains\Contact\Enums\ContactKind;

/**
 * The rules for a contact's own fields, shared by create, update and
 * import. `note` is accepted only while `callsheet.fields.note` is on.
 */
final class ContactFieldsRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(string $prefix = ''): array
    {
        $name = ['sometimes', 'nullable', 'string', 'max:255'];
        $rules = [$prefix.'kind' => ['sometimes', Rule::enum(ContactKind::class)]];

        foreach (['full_name', 'honorific_prefix', 'given_name', 'additional_name', 'family_name', 'honorific_suffix', 'nickname', 'organization', 'organization_unit', 'job_title', 'label'] as $field) {
            $rules[$prefix.$field] = $name;
        }

        $rules[$prefix.'note'] = config('callsheet.fields.note') === true
            ? ['sometimes', 'nullable', 'string', 'max:10000']
            : ['prohibited'];
        $rules[$prefix.'meta'] = ['sometimes', 'nullable', 'array'];

        return $rules;
    }
}
