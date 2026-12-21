# Importing

## Rows from another system

`ImportContactAction` upserts one contact by `(external_source, external_id)` within its owner's book, with its addresses (by fingerprint), contact points (by comparison key), defaults (`default_for` on an address) and recorded verifications. Importing the same row again writes nothing.

```php
app(ImportContactAction::class)->execute([
    'external_source' => 'erp',
    'external_id' => 'C-100',
    'owner_type' => 'user',
    'owner_id' => '42',
    'kind' => 'organization',
    'organization' => 'Acme Inc.',
    'addresses' => [['country_code' => 'US', /* ... */, 'purposes' => ['billing'], 'default_for' => ['billing']]],
    'contact_points' => [['kind' => 'email', 'value' => 'orders@acme.test', 'verified_at' => '2026-11-01', 'verification_source' => 'erp']],
]);
```

It takes an `ImportContactData` or a raw array, which it validates first, so an Impex flow can call it per row:

```php
Flow::batch($rows)->using(ImportContactAction::class);
```

Imports are lenient where legacy data is messy: an address failing its country's rules is kept with its `validation_issues`, a phone that will not parse is kept raw with `is_valid: false`, and each is listed in the result's `issues`. Writes run under the `import` surface, so Keen records where they came from, and the per-row events are not audited one by one.

## vCard

`POST /contacts/import` (multipart `file`, optional `scope_type` + `scope_id`) reads vCard 3.0 and 4.0:

| vCard | Callsheet |
|---|---|
| `FN`, `N`, `NICKNAME`, `ORG`, `TITLE`, `KIND:org` | contact fields |
| `NOTE` | `note`, only while `fields.note` is on |
| `ADR` (country as code or English name) | an address; `TYPE` values that are configured purposes become purposes |
| `TEL` (`CELL` reads as `mobile`), `EMAIL`, `URL`, `IMPP` | contact points; `PREF=1` marks primary |

Each card is keyed by its `UID` (or a hash of the card), so re-importing a file changes nothing. Other properties are counted in `dropped_properties`. Limits: `vcard.max_cards` and `vcard.max_bytes`. The answer counts created, updated and skipped cards.

## Export

`GET /contacts/export` writes vCard 4.0 (RFC 6350) with `UID` (`urn:uuid:` from the contact's ULID, or the imported UID), `REV`, `FN`, `N`, `ORG`, `TITLE`, `ADR` with `TYPE` and `LABEL`, `TEL` as `tel:` URIs, `EMAIL`, `URL` and `IMPP`; `format=jcard` writes RFC 7095 jCard. Export then import round-trips apart from `REV`.
