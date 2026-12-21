<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support\VCard;

use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Contracts\CountryData;
use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Callsheet\Support\Text;
use Sabre\VObject\Component\VCard;
use Sabre\VObject\Document;
use Sabre\VObject\ParseException;
use Sabre\VObject\Splitter\VCard as Splitter;
use Throwable;

/**
 * Reads vCard 3.0 and 4.0 into import rows (the ImportContactData shape),
 * counting the properties it does not keep.
 */
final class VCardReader
{
    /**
     * Properties that carry no contact data of their own.
     *
     * @var list<string>
     */
    private const array STRUCTURAL = ['VERSION', 'PRODID', 'UID', 'REV', 'KIND', 'LABEL'];

    public function __construct(private readonly CountryData $countries) {}

    /**
     * @return list<array{row: array<string, mixed>, dropped: int}>
     *
     * @throws ValidationException on `file` for an unreadable file or too many cards
     */
    public function read(string $content, int $maxCards): array
    {
        $stream = fopen('php://memory', 'r+');

        if ($stream === false) {
            throw self::unreadable();
        }

        fwrite($stream, $content);
        rewind($stream);
        $cards = [];

        try {
            $splitter = new Splitter($stream);

            while (($card = $splitter->getNext()) !== null) {
                if (! $card instanceof VCard) {
                    continue;
                }

                if (count($cards) >= $maxCards) {
                    throw ValidationException::withMessages(['file' => __('callsheet::validation.too_many_cards', ['max' => $maxCards])]);
                }

                $cards[] = $this->row($card->getDocumentType() === Document::VCARD40 ? $card : $card->convert(Document::VCARD40));
            }
        } catch (ParseException) {
            throw self::unreadable();
        } finally {
            fclose($stream);
        }

        if ($cards === []) {
            throw self::unreadable();
        }

        return $cards;
    }

    /**
     * Read one card through its jCard form (RFC 7095), so every property is
     * plain data: `[name, parameters, type, ...values]`.
     *
     * @param  VCard<mixed>  $card
     * @return array{row: array<string, mixed>, dropped: int}
     */
    private function row(VCard $card): array
    {
        $json = $card->jsonSerialize();
        $properties = is_array($json[1] ?? null) ? $json[1] : [];
        $dropped = 0;
        $row = ['external_source' => 'vcard'];
        $addresses = [];
        $points = [];
        $uid = '';
        $kind = '';

        foreach ($properties as $property) {
            if (! is_array($property) || ! is_string($property[0] ?? null)) {
                continue;
            }

            $name = strtoupper($property[0]);
            $parameters = is_object($property[1] ?? null) || is_array($property[1] ?? null) ? (array) $property[1] : [];
            $values = array_slice(array_values($property), 3);
            $value = self::scalar($values[0] ?? null);

            $kept = match ($name) {
                'UID' => $uid = $value,
                'KIND' => $kind = $value,
                'FN' => $row['full_name'] = $value,
                'N' => $this->name(self::parts($values), $row),
                'NICKNAME' => $row['nickname'] = $value,
                'ORG' => $this->organization(self::parts($values), $row),
                'TITLE' => $row['job_title'] = $value,
                'NOTE' => config('callsheet.fields.note') === true ? $row['note'] = $value : null,
                'ADR' => $this->address(self::parts($values), $parameters, $addresses),
                'TEL' => $this->point('phone', str_starts_with(strtolower($value), 'tel:') ? substr($value, 4) : $value, $parameters, $points),
                'EMAIL' => $this->point('email', $value, $parameters, $points),
                'URL' => $this->point('url', $value, $parameters, $points),
                'IMPP' => $this->handle($value, $parameters, $points),
                default => in_array($name, self::STRUCTURAL, true) ? true : null,
            };

            if ($kept === null || $kept === false || $kept === '') {
                $dropped += in_array($name, ['UID', 'KIND'], true) ? 0 : 1;
            }
        }

        $row['addresses'] = $addresses;
        $row['contact_points'] = $points;
        $row['external_id'] = $uid !== '' ? $uid : 'sha256:'.hash('sha256', $card->serialize());

        if ($kind === 'org') {
            $row['kind'] = 'organization';
        }

        return ['row' => $row, 'dropped' => $dropped];
    }

    /**
     * @param  list<string>  $parts
     * @param  array<string, mixed>  $row
     */
    private function name(array $parts, array &$row): bool
    {
        foreach (['family_name', 'given_name', 'additional_name', 'honorific_prefix', 'honorific_suffix'] as $index => $field) {
            if (($parts[$index] ?? '') !== '') {
                $row[$field] = $parts[$index];
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $parts
     * @param  array<string, mixed>  $row
     */
    private function organization(array $parts, array &$row): bool
    {
        $row['organization'] = ($parts[0] ?? '') ?: null;
        $row['organization_unit'] = ($parts[1] ?? '') ?: null;

        return true;
    }

    /**
     * @param  list<string>  $parts
     * @param  array<array-key, mixed>  $parameters
     * @param  list<array<string, mixed>>  $addresses
     */
    private function address(array $parts, array $parameters, array &$addresses): bool
    {
        $country = $this->country($parts[6] ?? '');

        if ($country === null) {
            return false;
        }

        $addresses[] = array_filter([
            'country_code' => $country,
            'address_line1' => $parts[2] ?? '',
            'address_line2' => $parts[1] ?? '',
            'locality' => $parts[3] ?? '',
            'administrative_area' => $parts[4] ?? '',
            'postal_code' => $parts[5] ?? '',
            'purposes' => self::types($parameters, 'addresses'),
        ], static fn (mixed $value): bool => $value !== '');

        return true;
    }

    /**
     * @param  array<array-key, mixed>  $parameters
     * @param  list<array<string, mixed>>  $points
     */
    private function point(string $kind, string $value, array $parameters, array &$points): bool
    {
        if ($value === '') {
            return false;
        }

        $extension = null;

        if ($kind === 'phone' && preg_match('/;ext=(\d+)$/', $value, $match) === 1) {
            $extension = $match[1];
            $value = substr($value, 0, -strlen($match[0]));
        }

        $points[] = array_filter([
            'kind' => $kind,
            'value' => $value,
            'extension' => $extension,
            'purposes' => self::types($parameters, 'contact_points'),
            'primary' => self::scalar($parameters['pref'] ?? null) === '1',
        ], static fn (mixed $item): bool => $item !== null);

        return true;
    }

    /**
     * @param  array<array-key, mixed>  $parameters
     * @param  list<array<string, mixed>>  $points
     */
    private function handle(string $value, array $parameters, array &$points): bool
    {
        [$service, $handle] = array_pad(explode(':', $value, 2), 2, '');

        if ($handle === '') {
            return false;
        }

        $points[] = ['kind' => 'handle', 'service' => strtolower($service), 'value' => $handle, 'purposes' => self::types($parameters, 'contact_points')];

        return true;
    }

    private function country(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        if (preg_match('/^[A-Za-z]{2}$/', $value) === 1) {
            return strtoupper($value);
        }

        $wanted = Text::plain($value);

        foreach ($this->countries->allowed() as $code) {
            try {
                if (Text::plain($this->countries->name($code, 'en')) === $wanted) {
                    return $code;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    /**
     * The configured purposes among a property's TYPE values (`cell` reads
     * as `mobile`).
     *
     * @param  array<array-key, mixed>  $parameters
     * @return list<string>
     */
    private static function types(array $parameters, string $group): array
    {
        $types = [];

        foreach ((array) ($parameters['type'] ?? []) as $type) {
            $type = strtolower(self::scalar($type));
            $types[] = $type === 'cell' ? 'mobile' : $type;
        }

        return array_values(array_unique(array_intersect($types, Purposes::of($group))));
    }

    /**
     * A structured value's parts (a jCard structured value is one array),
     * trimmed.
     *
     * @param  array<array-key, mixed>  $values
     * @return list<string>
     */
    private static function parts(array $values): array
    {
        $parts = is_array($values[0] ?? null) ? $values[0] : $values;

        return array_values(array_map(static fn (mixed $part): string => is_array($part) ? implode(',', array_map(self::scalar(...), $part)) : self::scalar($part), $parts));
    }

    private static function scalar(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function unreadable(): ValidationException
    {
        return ValidationException::withMessages(['file' => __('callsheet::validation.unreadable_vcard')]);
    }
}
