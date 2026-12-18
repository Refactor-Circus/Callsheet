<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support\VCard;

use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressFormatter;
use RefactorCircus\Callsheet\Domains\Address\Data\FormatOptionsData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Contracts\PhoneNumbers;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\PhoneFormat;
use Sabre\VObject\Component\VCard;
use Symfony\Component\Uid\Ulid;

/**
 * Writes contacts as vCard 4.0 (RFC 6350) or jCard (RFC 7095), through
 * sabre/vobject. Contacts are read with their addresses and contact points.
 */
final class VCardWriter
{
    public function __construct(
        private readonly AddressFormatter $formatter,
        private readonly PhoneNumbers $phones,
    ) {}

    /**
     * @param  iterable<ContactModel>  $contacts
     */
    public function vcard(iterable $contacts): string
    {
        $out = '';

        foreach ($contacts as $contact) {
            $out .= $this->card($contact)->serialize();
        }

        return $out;
    }

    /**
     * @param  iterable<ContactModel>  $contacts
     * @return list<mixed>
     */
    public function jcard(iterable $contacts): array
    {
        $cards = [];

        foreach ($contacts as $contact) {
            $cards[] = $this->card($contact)->jsonSerialize();
        }

        return $cards;
    }

    /**
     * @return VCard<mixed>
     */
    private function card(ContactModel $contact): VCard
    {
        $card = new VCard([
            'VERSION' => '4.0',
            'UID' => self::uid($contact),
            'FN' => $contact->displayName(),
        ]);

        if ($contact->updated_at !== null) {
            $card->add('REV', $contact->updated_at->utc()->format('Ymd\THis\Z'));
        }

        $card->add('KIND', $contact->kind->value === 'organization' ? 'org' : 'individual');
        $card->add('N', [
            (string) $contact->family_name, (string) $contact->given_name, (string) $contact->additional_name,
            (string) $contact->honorific_prefix, (string) $contact->honorific_suffix,
        ]);

        if ($contact->nickname !== null) {
            $card->add('NICKNAME', $contact->nickname);
        }

        if ($contact->organization !== null || $contact->organization_unit !== null) {
            $card->add('ORG', array_values(array_filter([(string) $contact->organization, (string) $contact->organization_unit], static fn (string $part): bool => $part !== '')));
        }

        if ($contact->job_title !== null) {
            $card->add('TITLE', $contact->job_title);
        }

        if ($contact->note !== null && config('callsheet.fields.note') === true) {
            $card->add('NOTE', $contact->note);
        }

        foreach ($contact->addresses as $address) {
            $fields = $address->fields();
            $label = $this->formatter->format($fields, new FormatOptionsData(locale: $address->locale))->label;
            $parameters = ['LABEL' => implode("\n", $label)];

            if ($address->purposeList() !== []) {
                $parameters['TYPE'] = $address->purposeList();
            }

            $card->add('ADR', [
                '', (string) $address->address_line2, (string) $address->address_line1, (string) $address->locality,
                (string) $address->administrative_area, (string) $address->postal_code, $address->country_code,
            ], $parameters);
        }

        foreach ($contact->contactPoints as $point) {
            if ($point->value === null) {
                continue;
            }

            $parameters = $point->purposeList() === [] ? [] : ['TYPE' => $point->purposeList()];

            if ($point->is_primary) {
                $parameters['PREF'] = '1';
            }

            match ($point->kind) {
                ContactPointKind::Phone => $card->add('TEL', $this->phones->format($point->value, PhoneFormat::Rfc3966).($point->extension === null ? '' : ';ext='.$point->extension), [...$parameters, 'VALUE' => 'uri']),
                ContactPointKind::Email => $card->add('EMAIL', $point->value, $parameters),
                ContactPointKind::Url => $card->add('URL', $point->value, $parameters),
                ContactPointKind::Handle => $card->add('IMPP', $point->service.':'.$point->value, $parameters),
            };
        }

        return $card;
    }

    /**
     * A card imported from vCard keeps its UID; others get a URN from the
     * contact's ULID.
     */
    public static function uid(ContactModel $contact): string
    {
        if ($contact->external_source === 'vcard' && $contact->external_id !== null) {
            return $contact->external_id;
        }

        return 'urn:uuid:'.Ulid::fromString($contact->id)->toRfc4122();
    }
}
