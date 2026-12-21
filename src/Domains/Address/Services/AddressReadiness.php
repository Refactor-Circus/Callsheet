<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Contracts\CountryData;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\ReadinessIssueData;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolvedAddressData;

/**
 * Whether an address is ready for a purpose (D-010): the country's required
 * fields plus `readiness.purposes.{purpose}.require`, the country's rules,
 * a verified status where the purpose asks for one, and an allowed country.
 *
 * Issues come in a stable order: missing, invalid, unverified,
 * country_not_allowed.
 */
final class AddressReadiness
{
    public function __construct(
        private readonly AddressValidator $validator,
        private readonly CountryData $countries,
        private readonly Config $config,
    ) {}

    /**
     * @return list<ReadinessIssueData>
     */
    public function issues(AddressFieldsData|AddressModel|ResolvedAddressData $address, string $purpose): array
    {
        [$fields, $model] = match (true) {
            $address instanceof AddressModel => [$address->fields(), $address],
            $address instanceof ResolvedAddressData => [$address->snapshot->fields, $address->address],
            default => [$address, null],
        };

        $check = $this->validator->check($fields);
        $missing = [];
        $invalid = [];
        $countryNotAllowed = false;

        foreach ($check->issues as $issue) {
            match ($issue->code) {
                'missing' => $missing[] = (string) $issue->field,
                'invalid' => $invalid[] = (string) $issue->field,
                default => $countryNotAllowed = true,
            };
        }

        $require = $this->required($purpose);

        foreach ($require as $field) {
            if ($field !== 'verified' && $check->fields->value($field) === null) {
                $missing[] = $field;
            }
        }

        foreach ($model->validation_issues ?? [] as $stored) {
            if ($stored['code'] === 'invalid' && $stored['field'] !== null) {
                $invalid[] = $stored['field'];
            }
        }

        $issues = [
            ...array_map(static fn (string $field): ReadinessIssueData => new ReadinessIssueData('missing', $field), array_values(array_unique($missing))),
            ...array_map(static fn (string $field): ReadinessIssueData => new ReadinessIssueData('invalid', $field), array_values(array_unique($invalid))),
        ];

        if (in_array('verified', $require, true) && ! ($model?->verification_status?->isVerified() ?? false)) {
            $issues[] = new ReadinessIssueData('unverified');
        }

        if ($countryNotAllowed) {
            $issues[] = new ReadinessIssueData('country_not_allowed', 'country_code');
        }

        return $issues;
    }

    public function isReady(AddressFieldsData|AddressModel|ResolvedAddressData $address, string $purpose): bool
    {
        return $this->issues($address, $purpose) === [];
    }

    /**
     * @throws ValidationException keyed `{purpose}_address`
     */
    public function assertReady(AddressFieldsData|AddressModel|ResolvedAddressData $address, string $purpose): void
    {
        $issues = $this->issues($address, $purpose);

        if ($issues === []) {
            return;
        }

        throw ValidationException::withMessages([
            $purpose.'_address' => (string) __('callsheet::readiness.incomplete', [
                'purpose' => $purpose,
                'fields' => implode(', ', $this->describe($issues, $address)),
            ]),
        ]);
    }

    /**
     * Each issue in words, through the language lines.
     *
     * @param  list<ReadinessIssueData>  $issues
     * @return list<string>
     */
    public function describe(array $issues, AddressFieldsData|AddressModel|ResolvedAddressData|null $address = null): array
    {
        $country = match (true) {
            $address instanceof AddressModel => $address->country_code,
            $address instanceof ResolvedAddressData => $address->snapshot->fields->countryCode,
            $address instanceof AddressFieldsData => $address->countryCode,
            default => null,
        };
        $format = $country !== null && in_array(strtoupper($country), $this->countries->allowed(), true)
            ? $this->countries->format($country)
            : null;

        return array_map(fn (ReadinessIssueData $issue): string => (string) __('callsheet::readiness.'.$issue->code, [
            'field' => $issue->field === null ? '' : ($format === null ? str_replace('_', ' ', $issue->field) : $this->validator->label($issue->field, $format)),
        ]), $issues);
    }

    /**
     * @return list<string>
     */
    private function required(string $purpose): array
    {
        $require = $this->config->get('callsheet.readiness.purposes.'.$purpose.'.require', []);

        return array_values(array_filter(is_array($require) ? $require : [], is_string(...)));
    }
}
