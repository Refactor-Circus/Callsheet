<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Services;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Validation\Factory as Validation;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Contracts\PhoneNumbers;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\NormalisedPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Support\Text;

/**
 * Turns typed input into a stored contact point (D-011, D-012):
 *
 * - phone: parsed in the given region, else the contact's first address
 *   country, else `contact_points.phone.default_region`; stored as E.164
 *   with its region, number type and extension.
 * - email: validated with `contact_points.email.validation`; the local part
 *   kept as typed, the domain lower-cased in IDNA ASCII form.
 * - url: http or https only, scheme and host lower-cased.
 * - handle: a service from `contact_points.handle.services` and the handle
 *   without a leading `@`.
 *
 * Strictly, a bad value is a ValidationException on `value`; leniently
 * (imports), a phone that does not parse is kept as raw input.
 */
final class ContactPointNormaliser
{
    public function __construct(
        private readonly PhoneNumbers $phones,
        private readonly Validation $validation,
        private readonly Config $config,
    ) {}

    /**
     * @throws ValidationException on `value` (or `service`)
     */
    public function normalise(
        ContactPointKind $kind,
        string $value,
        ?ContactModel $contact = null,
        ?string $country = null,
        ?string $extension = null,
        ?string $service = null,
        bool $lenient = false,
    ): NormalisedPointData {
        $value = trim($value);

        return match ($kind) {
            ContactPointKind::Phone => $this->phone($value, $this->region($contact, $country), $extension, $lenient),
            ContactPointKind::Email => $this->email($value),
            ContactPointKind::Url => $this->url($value),
            ContactPointKind::Handle => $this->handle($value, $service),
        };
    }

    private function phone(string $value, string $region, ?string $extension, bool $lenient): NormalisedPointData
    {
        $parsed = $this->phones->parse($value, $region);

        if ($parsed === null || ! $parsed->isValid) {
            if ($lenient) {
                return new NormalisedPointData(null, 'raw:'.Text::fold($value), false, $value);
            }

            throw self::invalid('phone_invalid');
        }

        $allowed = $this->config->get('callsheet.contact_points.phone.allowed_regions');

        if (is_array($allowed) && ! in_array($parsed->region, $allowed, true)) {
            throw self::invalid('phone_region');
        }

        $extension = $extension !== null && trim($extension) !== '' ? trim($extension) : $parsed->extension;

        return new NormalisedPointData(
            value: $parsed->e164,
            comparisonKey: $parsed->e164.($extension === null ? '' : 'x'.$extension),
            countryCode: $parsed->region,
            numberType: $parsed->numberType,
            extension: $extension,
        );
    }

    private function email(string $value): NormalisedPointData
    {
        $styles = $this->config->get('callsheet.contact_points.email.validation', ['rfc']);
        $rule = 'email:'.implode(',', array_filter(is_array($styles) ? $styles : ['rfc'], is_string(...)));
        $at = strrpos($value, '@');

        if ($at === false || $this->validation->make(['value' => $value], ['value' => ['required', $rule]])->fails()) {
            throw self::invalid('email_invalid');
        }

        $domain = mb_strtolower(substr($value, $at + 1));
        $ascii = idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);

        if ($ascii === false) {
            throw self::invalid('email_invalid');
        }

        $email = substr($value, 0, $at).'@'.$ascii;

        return new NormalisedPointData($email, Text::fold($email));
    }

    private function url(string $value): NormalisedPointData
    {
        $parts = parse_url($value);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? null;

        if (! in_array($scheme, ['http', 'https'], true) || $host === null || $host === '' || filter_var($value, FILTER_VALIDATE_URL) === false) {
            throw self::invalid('url_invalid');
        }

        $url = $scheme.'://'
            .(isset($parts['user']) ? $parts['user'].(isset($parts['pass']) ? ':'.$parts['pass'] : '').'@' : '')
            .strtolower($host)
            .(isset($parts['port']) ? ':'.$parts['port'] : '')
            .($parts['path'] ?? '')
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');

        return new NormalisedPointData($url, rtrim(Text::fold($url), '/'));
    }

    private function handle(string $value, ?string $service): NormalisedPointData
    {
        $services = $this->config->get('callsheet.contact_points.handle.services', []);
        $service = $service === null ? null : strtolower(trim($service));

        if ($service === null || ! in_array($service, is_array($services) ? $services : [], true)) {
            throw ValidationException::withMessages(['service' => __('callsheet::validation.handle_service')]);
        }

        $handle = ltrim($value, '@');

        if ($handle === '') {
            throw self::invalid('handle_invalid');
        }

        return new NormalisedPointData($handle, $service.':'.Text::fold($handle), service: $service);
    }

    private function region(?ContactModel $contact, ?string $country): string
    {
        if ($country !== null && $country !== '') {
            return strtoupper($country);
        }

        $first = $contact?->addresses()->oldest()->value('country_code');

        if (is_string($first)) {
            return $first;
        }

        $default = $this->config->get('callsheet.contact_points.phone.default_region');

        return is_string($default) ? strtoupper($default) : 'US';
    }

    /**
     * @param  array<string, string>  $replace
     */
    private static function invalid(string $key, array $replace = []): ValidationException
    {
        return ValidationException::withMessages(['value' => __('callsheet::validation.'.$key, $replace)]);
    }
}
