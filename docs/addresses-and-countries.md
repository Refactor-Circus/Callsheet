# Addresses and countries

Callsheet stores addresses in the generic field set of [commerceguys/addressing](https://github.com/commerceguys/addressing), which follows Google's address metadata and CLDR. The same columns hold an address in any country; what each column means, and which are required, depends on the country.

## Fields

| Field | Holds |
|---|---|
| `country_code` | ISO 3166-1 alpha-2, always required |
| `administrative_area` | State, province, prefecture, county: the subdivision's code |
| `locality` | City, town, post town |
| `dependent_locality` | District, neighbourhood, suburb |
| `postal_code` | ZIP, postcode, Eircode, PIN |
| `sorting_code` | CEDEX and the like |
| `address_line1..3` | Street lines |
| `organization`, `recipient` | Who it is addressed to |
| `locale` | The script it is written in: `ja` for Japanese, `ja-Latn` for its Latin form |

## Per-country rules

`AddressValidator` checks an address against its country before every write:

- required fields are present;
- `administrative_area` names a subdivision (by code, name, local name or ISO code) and is stored as its code;
- the postal code matches the country's pattern, and the subdivision's where it has one;
- fields the country does not use are rejected, or dropped with `validation.unused_fields: drop`.

Errors are keyed by field (`administrative_area`, or `addresses.0.postal_code` when nested). `POST /addresses/check` (`check-address`) runs the same checks without saving, and answers readiness and the formatted address.

## The format endpoint

`GET /countries/{code}` (`show-country`) answers what a form needs: used and required fields in order, their labels ("State", "Prefecture", "Eircode"), uppercase fields, the postal pattern, and the subdivisions with `code`, `name`, `iso_3166_2`, local names and children. Build forms from it; do not hard-code country rules.

## Formatting

Every address resource carries `formatted`: a single line, display lines, and the postal label (uppercased where the post wants it, with the country line added for mail sent abroad from `formatting.origin_country`). `Callsheet::format($fields, $options)` formats fields that are not stored.

## Readiness

`AddressReadiness` decides whether an address is complete enough for a purpose: `readiness.purposes.shipping.require` lists extra fields, such as `postal_code` or `recipient`. `issues()` answers `{purpose}_address`-keyed problems, `assertReady()` throws them as a validation error, which a checkout calls before freezing a snapshot.

## Fingerprints and idempotency

Each address has a fingerprint of its normalised postal fields. Adding an address a contact already has returns the stored one with the purposes merged; updating one into a copy of another answers 422 `duplicate_address`.

## Swapping the country data

`CountryData` and `AddressFormatter` are contracts. Bind your own to add a country the library lacks or to change a format:

```php
$this->app->singleton(CountryData::class, MyCountryData::class);
```

After upgrading the country data, `php artisan callsheet:audit-addresses` lists stored addresses that no longer pass their country's rules.
