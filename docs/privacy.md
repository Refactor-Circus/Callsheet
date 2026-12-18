# Privacy

An address book is personal data about people who never signed up. Callsheet keeps that in mind.

## Data minimisation

- `fields.note` is off by default: there is nowhere to put free text unless you turn it on.
- The audit log never records names, addresses, coordinates or contact values while `audit.pii` is `redact` (the default); it records ids, kinds, purposes and which fields changed. `CallsheetServiceProvider::REDACTED_FIELDS` lists each model's fields, and Keen redacts them only in entries about that model (its snapshots, and the changes and context of entries whose subject it is), so other packages' fields of the same name stay readable. Callsheet puts no personal data in the context of entries about other subjects, so it needs no log-wide rule. `audit.pii: full` records values; the log is append-only and cannot be erased, so use it only with a lawful basis.
- Shared contacts' phone numbers and emails are masked for members who may not edit them.

## Access (subject access requests)

`GET /self/export` (`export-my-data`, `ExportSubjectDataAction`) answers the user's self card, every contact they own (shared ones included) with addresses and contact points, and their defaults, as JSON and as vCard.

## Erasure

- **An account:** `EraseOwnerDataAction` (or `php artisan callsheet:erase-owner {type} {id} --force`) deletes everything an owner has, plus defaults anyone holds on their addresses, in one transaction. It is PHP and Artisan only; call it from your account-deletion flow. Its events carry only the owner's key and counts.
- **A data subject in other people's books:** `POST /privacy/erase-matching` (`erase-contacts-matching`) takes an email or phone and the books to search, needs `callsheet.privacy.erase` in each, and answers the number erased per book. The identifier is never echoed or logged.

## Retention

`php artisan callsheet:prune` (schedule it daily):

- deletes contacts not updated or resolved for use in `retention.contacts_inactive_days` (never while null; self cards are kept);
- clears address verification results past their `verification_retain_until`.

`php artisan callsheet:audit-addresses` lists stored addresses that no longer pass their country's rules.
