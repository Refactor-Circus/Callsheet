# Brief: Callsheet

## The ask

The legacy app keeps an address book in its Contact and Address domains: contacts, names, postal addresses, phone and email "channels", a per-user default shipping address, and a user's text number for one-time codes. The host app has none of it (03-identity.md, "Contact and Address": every row MISSING, no tables, no import). Checkout and quote submission need it.

The user asked for this to be a **standalone package** in the suite, not a Roster domain.

**Revision 2 direction** (product owner, 2026-12-18): "Don't worry about full parity with the legacy app, improve where you can. Treat these as agnostic packages. Follow industry best standards and practices." So the package is a generic, reusable Laravel address book. The legacy app is a source of requirements, not a contract. Where the legacy app falls short of best practice, the package does the better thing. The host's compatibility needs (the legacy app's messages, US/CA-only countries, legacy purpose codes, the data migration, the D365 address on file, ERP string sanitising) are host configuration and glue (host-glue.md).

## What the package does

- **Contacts.** A contact is a person or an organization. Its name fields follow vCard's `N`/`FN`/`ORG`/`TITLE` (RFC 6350). It has an owner and an optional sharing scope. Every owner has one **self card** (its "My Card").
- **International postal addresses.** Each address belongs to one contact. The country is always required (ISO 3166-1 alpha-2). Fields follow the Google libaddressinput / UPU S42 model: address lines, dependent locality, locality, administrative area (an ISO 3166-2 subdivision where the country has them), postal code and sorting code. Required fields, subdivisions and postal-code patterns come per country from `commerceguys/addressing`. Display and postal-label formatting are per country.
- **Contact points.** Phones, emails, URLs and social handles. Phones are parsed with libphonenumber and stored in E.164, with their detected type. Emails keep their local part as written, with the domain normalised.
- **Ownership and sharing.** Polymorphic owners and scopes, named by configured morph aliases (as in Polycart). Every contact sits in exactly one tenant's book. Nothing is shared or deduplicated across books.
- **Defaults per purpose per holder.** For example one default `shipping` and one default `billing` address per user or organization.
- **Lookup and search.** Bulk lookup by id and text search.
- **Address verification and geocoding seam.** A driver contract with a null default. Drivers could be USPS Addresses, Google Address Validation, Loqate or Smarty. Results are stored with their provenance. Verification never blocks a write.
- **Duplicates and merge.** An explicit "find duplicates" action and a "merge" action within one book. There is no silent global dedupe.
- **vCard and jCard.** Import and export (RFC 6350, RFC 7095).
- **Privacy.** Export and erasure actions for a data subject (GDPR Art. 15, 17 and 20), retention pruning, and audit entries that redact PII.
- **Read-only "on file" addresses.** A provider contract, so a host can list an address from another system of record beside the book.

**Not in the package: proving possession of a phone or email.** A verified destination for one-time codes is an authenticator, so it belongs to Guardian (Guardian action-approvals D-004). The address book records a contact point's verification state and its source when something else verifies it. It never sends codes. See shape.md D-013.

## Surfaces

The package follows suite conventions: a JSON API, an MCP server, `openapi.json` and a TypeScript client, an Atrium module, a Keen audit trail and history, Keystone abilities (synced by Guardian), Cortex registration, and an import action that Impex flows can drive.

## Out of the package (stays in the host app, or belongs to Guardian)

- The D365 "address on file" (an `AddressOnFileProvider` in the host app).
- The ERP push sanitiser and the hub payload mapping.
- SMS transport, and the verified SMS number of record: Guardian.
- The host's settings: US/CA only, the legacy app's message wording through language overrides, and its purpose list.
- Mapping the legacy app's roles to the new abilities.
- The one-off migration of the legacy app's core tables. See host-glue.md.
