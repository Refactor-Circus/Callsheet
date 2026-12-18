<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Domains\Interchange\Actions\ExportContactsAction;
use RefactorCircus\Callsheet\Domains\Interchange\Actions\ImportContactAction;
use RefactorCircus\Callsheet\Domains\Interchange\Actions\ImportVCardAction;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportContactsData;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ImportVCardData;
use RefactorCircus\Callsheet\Domains\Interchange\Exceptions\VCardDisabledException;
use Workbench\App\Models\User;

function erpRow(User $owner, array $overrides = []): array
{
    return [
        'external_source' => 'erp',
        'external_id' => 'C-100',
        'owner_type' => User::class,
        'owner_id' => (string) $owner->id,
        'kind' => 'organization',
        'organization' => 'Acme Inc.',
        'addresses' => [
            usAddress(['purposes' => ['shipping'], 'default_for' => ['shipping']]),
            ['country_code' => 'US', 'locality' => 'Nowhere', 'address_line1' => '1 Lost Rd'],
        ],
        'contact_points' => [
            ['kind' => 'phone', 'value' => '+1 650 253 0000', 'purposes' => ['work']],
            ['kind' => 'phone', 'value' => 'ask reception'],
            ['kind' => 'email', 'value' => 'orders@acme.test', 'verified_at' => '2026-11-01 00:00:00', 'verification_source' => 'erp'],
        ],
        ...$overrides,
    ];
}

it('imports a row leniently, listing what it kept despite problems', function (): void {
    $owner = user();

    $result = app(ImportContactAction::class)->execute(erpRow($owner));

    expect($result->created)->toBeTrue()
        ->and($result->contact->organization)->toBe('Acme Inc.')
        ->and(AddressModel::query()->count())->toBe(2)
        ->and(AddressModel::query()->where('locality', 'Nowhere')->sole()->validation_issues)->toContain(['code' => 'missing', 'field' => 'administrative_area'])
        ->and(ContactPointModel::query()->where('is_valid', false)->sole()->raw_value)->toBe('ask reception')
        ->and(ContactPointModel::query()->where('kind', 'email')->sole()->verification_source)->toBe('erp')
        ->and(DefaultAddressModel::query()->sole()->purpose)->toBe('shipping')
        ->and(collect($result->issues)->pluck('path')->unique()->values()->all())->toBe(['addresses.1', 'contact_points.1']);
});

it('writes nothing when the same row is imported again', function (): void {
    $owner = user();
    $import = app(ImportContactAction::class);
    $import->execute(erpRow($owner));

    DB::enableQueryLog();
    DB::flushQueryLog();
    $again = $import->execute(erpRow($owner));
    $writes = collect(DB::getQueryLog())->pluck('query')->filter(fn (string $sql): bool => preg_match('/^\s*(insert|update|delete)/i', $sql) === 1);

    expect($again->created)->toBeFalse()
        ->and($again->changed)->toBeFalse()
        ->and($writes->all())->toBe([])
        ->and(ContactModel::query()->count())->toBe(1);
});

it('updates the same contact when the source changes', function (): void {
    $owner = user();
    $import = app(ImportContactAction::class);
    $first = $import->execute(erpRow($owner));

    $second = $import->execute(erpRow($owner, ['organization' => 'Acme Corporation']));

    expect($second->contact->id)->toBe($first->contact->id)
        ->and($second->changed)->toBeTrue()
        ->and($second->contact->refresh()->organization)->toBe('Acme Corporation');
});

it('validates a raw row like an Impex batch item', function (): void {
    app(ImportContactAction::class)->execute(['external_source' => 'erp']);
})->throws(ValidationException::class);

it('exports vCard 4.0 and jCard', function (): void {
    $owner = user();
    app(ImportContactAction::class)->execute(erpRow($owner));
    $export = app(ExportContactsAction::class);

    $vcard = $export->execute($owner, ExportContactsData::from([]));
    $jcard = $export->execute($owner, ExportContactsData::from(['format' => 'jcard']));

    expect($vcard->mediaType)->toBe('text/vcard;charset=utf-8')
        ->and($vcard->body)->toContain('VERSION:4.0', 'FN:Acme Inc.', 'UID:urn:uuid:', 'TEL;TYPE=work;VALUE=uri:tel:+1-650-253-0000', 'EMAIL:orders@acme.test', 'LABEL="1600 Amphitheatre Pkwy^nMOUNTAIN VIEW, CA 94043')
        ->and($jcard->mediaType)->toBe('application/vcard+json')
        ->and(json_decode($jcard->body, true)[0][0])->toBe('vcard');
});

it('round-trips vCards apart from REV', function (): void {
    $owner = user();
    app(ImportContactAction::class)->execute(erpRow($owner));
    $contact = contact($owner, ['honorific_prefix' => 'Dr.', 'given_name' => 'Grace', 'family_name' => 'Hopper', 'nickname' => 'Amazing', 'job_title' => 'Admiral']);
    address($contact, usAddress(['purposes' => ['billing']]));
    $first = app(ExportContactsAction::class)->execute($owner, ExportContactsData::from(['owner' => 'me']))->body;

    $other = user('Importer');
    $imported = app(ImportVCardAction::class)->execute($other, new ImportVCardData($first));
    $second = app(ExportContactsAction::class)->execute($other, ExportContactsData::from(['owner' => 'me']))->body;

    $withoutRev = fn (string $cards): string => preg_replace('/^REV:.*\R/m', '', $cards) ?? '';

    expect($imported->created)->toBe(2)
        ->and($withoutRev($second))->toBe($withoutRev($first));

    $again = app(ImportVCardAction::class)->execute($other, new ImportVCardData($first));
    expect($again->skipped)->toBe(2)->and($again->created)->toBe(0);
});

it('reads vCard 3.0 and counts the properties it drops', function (): void {
    $card = "BEGIN:VCARD\r\nVERSION:3.0\r\nFN:Ada Lovelace\r\nN:Lovelace;Ada;;;\r\nTEL;TYPE=CELL:+44 7911 123456\r\nEMAIL;TYPE=INTERNET:ada@example.com\r\nBDAY:1815-12-10\r\nX-CUSTOM:something\r\nEND:VCARD\r\n";

    $result = app(ImportVCardAction::class)->execute(user(), new ImportVCardData($card));

    $contact = ContactModel::query()->sole();

    expect($result->created)->toBe(1)
        ->and($result->dropped)->toBe(2)
        ->and($contact->given_name)->toBe('Ada')
        ->and($contact->external_id)->toStartWith('sha256:')
        ->and($contact->contactPoints()->where('kind', 'phone')->first()?->purposes)->toBe(['mobile']);
});

it('limits cards and refuses unreadable files', function (): void {
    config()->set('callsheet.vcard.max_cards', 1);
    $two = str_repeat("BEGIN:VCARD\r\nVERSION:4.0\r\nFN:X\r\nEND:VCARD\r\n", 2);

    expect(fn () => app(ImportVCardAction::class)->execute(user(), new ImportVCardData($two)))->toThrow(ValidationException::class)
        ->and(fn () => app(ImportVCardAction::class)->execute(user(), new ImportVCardData('not a vcard')))->toThrow(ValidationException::class);
});

it('refuses vCard work while it is off', function (): void {
    config()->set('callsheet.vcard.enabled', false);

    app(ExportContactsAction::class)->execute(user(), ExportContactsData::from([]));
})->throws(VCardDisabledException::class);
