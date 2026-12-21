---
name: callsheet-development
description: >
  Keep contacts, international postal addresses, phones and emails with the refactor-circus/callsheet
  package: owner and shared address books, per-country address validation and formatting, default
  addresses per purpose, address resolution for orders, vCard, duplicates, and privacy tooling in
  Laravel applications.
license: MIT
metadata:
  author: Jay Fletcher
---

# Callsheet

Use this skill when a Laravel application needs an address book, or addresses and phone numbers on anything, through `refactor-circus/callsheet`.

## Primary Goal

- store addresses and contact points once, validated per country, and copy a resolved snapshot onto the records that need one (orders, quotes, shipments) instead of adding address columns to them

## Workflow

### 1. Install

```bash
composer require refactor-circus/callsheet
php artisan vendor:publish --tag="callsheet-migrations"
php artisan vendor:publish --tag="callsheet-config"
php artisan migrate
```

### 2. Give owners and scopes a book

- `use HasAddressBook` on the owner model (usually `User`); `use HasSharedAddressBook` on scope models (`Team`).
- Register aliases in `callsheet.owners` and `callsheet.scopes`.
- Bind `AddressBookScopes` (`scopesFor($user)`, `defaultScope($user)`) so members see what is shared with their scopes.

### 3. Write through actions

```php
app(CreateContactAction::class)->execute($user, CreateContactData::from([...]));
app(CreateAddressAction::class)->execute($contact, CreateAddressData::from(['country_code' => 'JP', ...]));
app(AddContactPointAction::class)->execute($contact, AddContactPointData::from(['kind' => 'phone', 'value' => '03-1234-5678', 'country' => 'JP']));
```

Every action validates (field-keyed `ValidationException`), writes in a transaction and fires events. Never write the models directly.

### 4. Addresses in any country

- Fetch the format first: `ShowCountryAction` / `GET /countries/{code}` / `show-country`. Required fields, labels and subdivisions come from there.
- Store ISO 3166-1 alpha-2 codes and subdivision codes; `iso_3166_2` is answered.
- Use `AddressReadiness::assertReady($address, 'shipping')` before relying on an address.

### 5. Defaults and resolution

- `SetDefaultAddressAction` keeps one default per purpose per holder.
- `ResolveAddressAction` answers the address to use (explicit, else the user's default, else the scope's, else an `AddressOnFileProvider` row) as a flat, versioned snapshot. Freeze `AddressSnapshotData::fromResolved($resolved)` onto orders.

### 6. Verification (optional)

Bind a driver in `verification.driver` (an `AddressVerifier`) and set `verification.mode`. Results are advisory and never change an address unless `ApplyAddressSuggestionAction` is called. Contact-point verification is recorded with `RecordContactPointVerificationAction`, the only writer of `verified_at`.

### 7. Interchange and imports

- `ImportContactAction` upserts by `(external_source, external_id)`, leniently; use it from Impex flows (`->using(ImportContactAction::class)`).
- `ImportVCardAction` / `ExportContactsAction` for vCard 3.0/4.0 in and vCard 4.0 / jCard out.

### 8. Privacy

- Call `EraseOwnerDataAction` from account deletion; schedule `callsheet:prune`.
- `ExportSubjectDataAction` answers a subject access request.
- Keep `audit.pii: redact` and `fields.note: false` unless there is a lawful basis.

### 9. API, MCP and Cortex (optional)

The JSON API (`/callsheet`) and MCP server (`callsheet`) expose every action with the same payloads; Cortex pulls the server as `callsheet__{tool}`.

## Rules, References, and Templates

- `README.md`, `docs/addresses-and-countries.md`, `docs/contact-points.md`, `docs/verification-drivers.md`, `docs/sharing-and-visibility.md`, `docs/privacy.md`, `docs/importing.md`, `docs/events.md`.

## Anti-patterns

- adding `address_line1`, `city`, `state` columns to orders or customers instead of a contact plus a frozen snapshot
- hard-coding US fields (`state`, `zip`) into forms for every country
- storing phone numbers as typed instead of E.164
- writing `verified_at` on a contact point outside `RecordContactPointVerificationAction`
- turning `audit.pii` to `full` without a lawful basis: the audit log cannot be erased
