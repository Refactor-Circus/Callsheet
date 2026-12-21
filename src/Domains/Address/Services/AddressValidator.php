<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Contracts\CountryData;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressCheckResultData;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFormatData;
use RefactorCircus\Callsheet\Domains\Address\Data\ReadinessIssueData;
use RefactorCircus\Callsheet\Domains\Address\Data\SubdivisionData;
use RefactorCircus\Callsheet\Support\Text;

/**
 * Checks an address against its country's rules, as CountryData answers
 * them: the country is allowed, required fields are filled, unused fields
 * are empty (or dropped), the postal code matches the country's pattern and
 * the subdivision's prefix, and the administrative area names a known
 * subdivision, stored as its code.
 */
final class AddressValidator
{
    /**
     * Fields a country may leave unused, checked against its format.
     *
     * @var list<string>
     */
    private const array OPTIONAL_FIELDS = [
        'administrative_area', 'locality', 'dependent_locality', 'postal_code', 'sorting_code',
    ];

    public function __construct(
        private readonly CountryData $countries,
        private readonly Config $config,
    ) {}

    public function check(AddressFieldsData $fields): AddressCheckResultData
    {
        $country = strtoupper($fields->countryCode);
        $fields = $fields->with(['country_code' => $country]);

        if (! in_array($country, $this->countries->allowed(), true)) {
            return new AddressCheckResultData(
                $fields,
                ['country_code' => (string) __('callsheet::validation.country')],
                [new ReadinessIssueData('country_not_allowed', 'country_code')],
            );
        }

        $format = $this->countries->format($country, $fields->locale);
        $errors = [];
        $missing = [];
        $invalid = [];

        foreach (self::OPTIONAL_FIELDS as $field) {
            if ($fields->value($field) !== null && ! $format->uses($field)) {
                if ($this->dropsUnused()) {
                    $fields = $fields->with([$field => null]);

                    continue;
                }

                $errors[$field] = $this->message('unused', $field, $format);
                $invalid[] = $field;
            }
        }

        foreach ($format->requiredFields as $field) {
            if ($fields->value($field) === null) {
                $errors[$field] = $this->message('required', $field, $format);
                $missing[] = $field;
            }
        }

        $subdivision = null;
        $area = $fields->value('administrative_area');

        if ($area !== null && ! isset($errors['administrative_area']) && in_array('administrative_area', $format->subdivisionFields, true)) {
            $subdivisions = $this->countries->subdivisions($country, [], $fields->locale);
            $subdivision = $this->match($subdivisions, $area);

            if ($subdivision !== null) {
                $fields = $fields->with(['administrative_area' => $subdivision->code]);
            } elseif ($subdivisions !== []) {
                $errors['administrative_area'] = $this->message('invalid', 'administrative_area', $format);
                $invalid[] = 'administrative_area';
            }
        }

        $locality = $fields->value('locality');

        if ($subdivision !== null && $locality !== null && $subdivision->children !== []) {
            $child = $this->match($subdivision->children, $locality);

            if ($child !== null) {
                $fields = $fields->with(['locality' => $child->code]);
            }
        }

        $postal = $fields->value('postal_code');

        if ($postal !== null && ! isset($errors['postal_code']) && ! $this->postalMatches($postal, $format, $subdivision)) {
            $errors['postal_code'] = $this->message('postal_code', 'postal_code', $format);
            $invalid[] = 'postal_code';
        }

        $issues = [
            ...array_map(static fn (string $field): ReadinessIssueData => new ReadinessIssueData('missing', $field), $missing),
            ...array_map(static fn (string $field): ReadinessIssueData => new ReadinessIssueData('invalid', $field), $invalid),
        ];

        return new AddressCheckResultData($fields, $errors, $issues);
    }

    /**
     * Check strictly: the fields as stored, or a ValidationException keyed
     * by field (with the given prefix, for nested input).
     *
     * @throws ValidationException
     */
    public function validate(AddressFieldsData $fields, string $prefix = ''): AddressFieldsData
    {
        $result = $this->check($fields);

        if (! $result->passes()) {
            $messages = [];

            foreach ($result->errors as $field => $message) {
                $messages[$prefix.$field] = $message;
            }

            throw ValidationException::withMessages($messages);
        }

        return $result->fields;
    }

    /**
     * A field's label in the country's own words ("State", "Prefecture",
     * "Eircode").
     */
    public function label(string $field, AddressFormatData $format): string
    {
        return $format->labels[$field] ?? str_replace('_', ' ', $field);
    }

    private function message(string $key, string $field, AddressFormatData $format): string
    {
        return (string) __('callsheet::validation.'.$key, [
            'field' => $this->label($field, $format),
            'country' => $format->countryName,
            'example' => $format->postalCodeExample ?? '',
        ]);
    }

    private function postalMatches(string $postal, AddressFormatData $format, ?SubdivisionData $subdivision): bool
    {
        if ($format->postalCodePattern !== null && preg_match('/^(?:'.$format->postalCodePattern.')$/iu', $postal) !== 1) {
            return false;
        }

        // A subdivision's pattern is a prefix: California codes start 9.
        return $subdivision?->postalCodePattern === null
            || preg_match('/^(?:'.$subdivision->postalCodePattern.')/iu', $postal) === 1;
    }

    /**
     * The subdivision a value names by code, name, local code or local
     * name, compared case-folded and accent-blind.
     *
     * @param  list<SubdivisionData>  $subdivisions
     */
    private function match(array $subdivisions, string $value): ?SubdivisionData
    {
        $wanted = Text::plain(Text::fold($value));

        foreach ($subdivisions as $subdivision) {
            foreach ([$subdivision->code, $subdivision->name, $subdivision->localCode, $subdivision->localName, $subdivision->iso31662] as $candidate) {
                if ($candidate !== null && Text::plain(Text::fold($candidate)) === $wanted) {
                    return $subdivision;
                }
            }
        }

        return null;
    }

    private function dropsUnused(): bool
    {
        return $this->config->get('callsheet.validation.unused_fields') === 'drop';
    }
}
