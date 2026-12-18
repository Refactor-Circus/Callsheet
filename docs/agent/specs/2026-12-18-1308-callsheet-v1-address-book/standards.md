# Standards for Callsheet v1 address book

| Standard | File | Source | Why it applies |
| --- | --- | --- | --- |
| architecture/dependencies | vendor/refactor-circus/standards/standards/architecture/dependencies.md | refactor-circus/standards@dev-main | Keystone and Keen are the only suite requirements (D-002, AC 2–3). Any future sibling integration follows the standard's `require` plus `{package}.{integration}.enabled` rule. No `class_exists()` guards, and no Pennant (D-022). Third-party libraries are confined to `Support\` adapters (AC 3). |
| architecture/domain-modules | vendor/refactor-circus/standards/standards/architecture/domain-modules.md | refactor-circus/standards@dev-main | Six domains: Contact, Address, ContactPoint, Book, Interchange, Privacy (AC 1) |
| architecture/naming | vendor/refactor-circus/standards/standards/architecture/naming.md | refactor-circus/standards@dev-main | `{Entity}Model`, `{Verb}{Entity}Action`, `{Action}Data`, `{Entity}Resource`, event names |
| architecture/configuration | vendor/refactor-circus/standards/standards/architecture/configuration.md | refactor-circus/standards@dev-main | One documented `config/callsheet.php`. Safe defaults: verification `off`, `audit.pii` `redact`, `fields.note` false (AC 39) |
| architecture/container-bindings | vendor/refactor-circus/standards/standards/architecture/container-bindings.md | refactor-circus/standards@dev-main | Six contracts with defaults and lifetimes. Scoped bindings for the per-request resolvers under Octane (AC 41–42) |
| architecture/service-providers | vendor/refactor-circus/standards/standards/architecture/service-providers.md | refactor-circus/standards@dev-main | Bindings in `register()`. Routes, MCP, abilities and Keen hooks in `boot()` behind strict config flags |
| architecture/public-api | vendor/refactor-circus/standards/standards/architecture/public-api.md | refactor-circus/standards@dev-main | A thin `Callsheet` facade (`selfContact`, `resolve`, `format`, `readiness`, `usingSource`) |
| actions/actions-events | vendor/refactor-circus/standards/standards/actions/actions-events.md | refactor-circus/standards@dev-main | Every write is an action with a Data input and an after-commit event pair (AC 11) |
| actions/domain-guards | vendor/refactor-circus/standards/standards/actions/domain-guards.md | refactor-circus/standards@dev-main | Field-keyed `ValidationException`s whose text comes from language lines (AC 13–27, 40) |
| data/data-objects | vendor/refactor-circus/standards/standards/data/data-objects.md | refactor-circus/standards@dev-main | `final readonly` Data, `T\|Missing` for partial updates, nested import Data |
| data/value-objects | vendor/refactor-circus/standards/standards/data/value-objects.md | refactor-circus/standards@dev-main | `AddressFieldsData`, `FormattedAddressData`, `AddressFormatData`, `SubdivisionData`, `ParsedPhoneData`, `AddressVerificationData`, `ReadinessIssueData`, `AddressSnapshotData` |
| errors/exceptions | vendor/refactor-circus/standards/standards/errors/exceptions.md | refactor-circus/standards@dev-main | An `CallsheetException` base. Library and driver exceptions are wrapped (AC 4, 25) |
| models/models | vendor/refactor-circus/standards/standards/models/models.md | refactor-circus/standards@dev-main | Tables through `Tables`, and a policy per model (AC 5) |
| models/migrations | vendor/refactor-circus/standards/standards/models/migrations.md | refactor-circus/standards@dev-main | Fixed-date sequenced migrations, configured names and connection, explicit cascades (AC 6) |
| models/lifecycle-events | vendor/refactor-circus/standards/standards/models/lifecycle-events.md | refactor-circus/standards@dev-main | One class per hook per model, and no soft deletes (D-019) |
| models/stored-identifiers | vendor/refactor-circus/standards/standards/models/stored-identifiers.md | refactor-circus/standards@dev-main | **Applied with a stated exception (D-019).** User data with no slug uses ULID route keys, as Polycart's carts do. Host records are referenced by morph alias plus key. Purposes and countries are string or ISO codes. |
| http/authorization | vendor/refactor-circus/standards/standards/http/authorization.md | refactor-circus/standards@dev-main | Policies from config. Children defer to the contact. 404 for other books (AC 34) |
| http/request-persist | vendor/refactor-circus/standards/standards/http/request-persist.md | refactor-circus/standards@dev-main | A FormRequest with `persist()`, and one-line controllers (AC 29) |
| http/resources | vendor/refactor-circus/standards/standards/http/resources.md | refactor-circus/standards@dev-main | One resource per payload, shared by HTTP and MCP. vCard and jCard are alternative representations of `ContactResource` |
| http/routes | vendor/refactor-circus/standards/standards/http/routes.md | refactor-circus/standards@dev-main | Per-domain `routes.php` in the one configured group (AC 28) |
| testing/test-layers | vendor/refactor-circus/standards/standards/testing/test-layers.md | refactor-circus/standards@dev-main | Behaviour at the action. HTTP and MCP test wiring (AC 52) |
| testing/arch-tests | vendor/refactor-circus/standards/standards/testing/arch-tests.md | refactor-circus/standards@dev-main | Dependency, adapter-confinement, naming, parity and verification-writer rules (AC 53) |

## Candidate standards to propose in the retrospective

- **Third-party library adapters** (AC 3, 42): a package may require a maintained data library, but only its `Support\` adapters behind package contracts name it. Hosts swap the contract, not the library. If a second package needs a library (for example Payments with a money library), record this as `architecture/third-party-libraries`.
- **PII in audit** (D-018, AC 43): packages holding personal data register Keen `redact()` for PII columns by default, behind `{package}.audit.pii`. Roster and Guardian likely need the same rule, so it is a strong candidate for `models/personal-data` or a Keen-side convention.
- **Translatable domain-guard messages** (AC 40): messages live in language lines so hosts can override the wording without forking. This could become a rule in `actions/domain-guards`.
- **Host-bound membership resolver** (D-003): unchanged from revision 1. Unify it into a Keystone contract if a third package needs it.
- **Dropped from revision 1:** "shared immutable value rows". D-004 rejects that pattern for tenant data.
