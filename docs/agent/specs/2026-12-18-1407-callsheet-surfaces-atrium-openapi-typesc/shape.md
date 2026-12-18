# Callsheet surfaces: Atrium, OpenAPI, TypeScript client — Shaping Notes

Shaped on 2026-12-18 as the follow-up the v1 spec (`2026-12-18-1308-callsheet-v1-address-book`, shape.md B-10) split out: the draft's AC 35 (the committed `openapi.json` and TypeScript client), AC 50 (the Atrium module) and the CI `client` and `ui` jobs of AC 54. The requirements baseline is the approved draft (`<host-app>/docs/agent/product/parity/new-packages/addressbook/spec.md`, revision 2, AC 35, 50 and 54), with the v1 rename (`addressbook` → `callsheet`). This job builds on the v1 job branch (merged in; v1 itself is not changed beyond what is listed below).

## Scope

1. **OpenAPI document.** `openapi.json` at the package root, OpenAPI 3.1, one operation per Callsheet `callsheet.*` route under `callsheet.routes.prefix` (34 operations; Keen's `callsheet.history.index` is Keen's and stays out), each under its route name as `operationId`, the `text/vcard` and `application/vcard+json` media types on `contacts.export` and `contacts.show`, and the multipart upload on `contacts.import`. Exported by `workbench:openapi` (dev-only Scramble in the workbench), byte-stable.
2. **TypeScript client.** `client/` holds `@refactor-circus/callsheet-client` 1.0.0: `openapi-typescript` types generated from `openapi.json`, `createCallsheetClient()` on `openapi-fetch`, built with `tsc` into `client/dist`, stamped with the SHA-256 of `openapi.json`.
3. **OpenApiTest** (PHP, no Node): fails when `openapi.json` differs from a fresh export or the client's stamp, schema or package manifest is stale.
4. **Atrium module** (key `callsheet`, `atrium/src/integration.json`, committed `dist/atrium/`): nav *Contacts*, *Addresses*; screens: contacts list, contact detail (addresses with formatted labels and verification badges, contact points as the API masks them with their verification source, defaults, duplicates panel with merge), a country-driven address form (fields, labels and subdivision pickers from `/countries/{code}`), vCard import and export; widgets *Contacts by scope*, *Recent changes*, *Addresses needing attention*; a contacts search source. Uses only the TS client types and Nuxt UI through the Atrium SDK. Vitest suite; `AtriumModuleTest` (PHP) guards the build.
5. **Stats for the widgets.** v1's `GET /stats` has no per-scope counts, recent changes or attention list. It gains `contacts_by_scope`, `recent_contacts`, `addresses_needing_attention` and `attention_addresses` (additive), so the three widgets share one request, as Polycart's do.
6. **CI.** `client` and `ui` jobs in `.github/workflows/tests.yml` regenerate the document, client and build and fail on any diff.
7. **Docs.** README sections for the OpenAPI client and the Atrium module; CHANGELOG entry.

## Decisions taken during the build (pending owner review)

The owner was not available; each choice below follows the suite's existing packages or the relevant industry standard and is recorded for review.

| # | Question | Decision |
|---|---|---|
| S-1 | Document format | **OpenAPI 3.1** (JSON Schema 2020-12 dialect), as Guardian and Polycart ship. Version `1.0.0`, title "Callsheet API", one relative server `/callsheet` (the default prefix; clients pass their own base URL). |
| S-2 | How the document is made | Scramble in the workbench only (dev dependency already present). Component schemas for the resources come from each resource's own `schema()` (Polycart's pattern), so the document and the MCP output schemas cannot drift; every JSON route's success body is stated in the workbench (`item`, `list`, `page` or hand-written), because `$request->persist()` hides the resource from inference. Keys sorted, pretty-printed, exported against an in-memory SQLite database (Guardian's command). |
| S-3 | Path parameters echoed as inputs | `defaults.update`, `defaults.destroy` and `resolve.show` read `{purpose}` from the path into their validated input, so Scramble documents it twice. The export drops the query/body echo; the path parameter stays. |
| S-4 | vCard media types | `contacts.export` answers `text/vcard` (vCard 4.0, RFC 6350; default) and `application/vcard+json` (jCard, RFC 7095; `format=jcard`). `contacts.show` answers `application/json` and, when preferred, `text/vcard`. `contacts.import` takes `multipart/form-data` with a `file`. |
| S-5 | Client layout | Guardian's (newer than Polycart's): `openapi-typescript` 7.13.0 and `typescript` 5.9.3 pinned exactly, `openapi-fetch` ^0.17.0 the only runtime dependency, ESM, `tsc` into committed `dist/`, stamp written by `bin/client-stamp.php` as the last step of `composer client:generate`. |
| S-6 | Atrium SDK | `@refactor-circus/atrium` pinned to the same commit Guardian and Polycart use (`github:refactor-circus/atrium#71c347dd…&path:ui/sdk`, shared API 2.0), pnpm 10.18.0, Nuxt UI 4.1.0, Vue 3.5, Vitest 5 on happy-dom. Feature flag `callsheet.atrium`, as `polycart.atrium` / `guardian.atrium`. |
| S-7 | Screens and paths | `callsheet.contacts` `/callsheet/contacts` (list), `callsheet.contact-new` `/callsheet/contacts/new` (detail), `callsheet.contact` `/callsheet/contacts/:contact` (detail), `callsheet.address-new` `/callsheet/contacts/:contact/addresses/new` (detail), `callsheet.address` `/callsheet/addresses/:address` (detail: edit, verify, apply suggestion, delete), `callsheet.addresses` `/callsheet/addresses` (list), `callsheet.interchange` `/callsheet/interchange` (detail: vCard/jCard import and export). Route names follow the Nuxt file-name rule the suite uses (`/callsheet/contacts/:contact` → `callsheet-contacts-contact`). The draft names one "address form" screen; it is two screens (new under a contact, edit by id) sharing one form component, because the two have different records. |
| S-8 | Widgets' data | One `GET /stats` per dashboard load shared by all three widgets (`useIntegrationQuery`). New fields, all over the contacts the actor may view: `contacts_by_scope` (top 10 `{scope_type, scope_id, count}`, `null` scope = not shared), `recent_contacts` (5 most recently updated `{id, display_name, kind, updated_at}`), `addresses_needing_attention` (count of addresses with `validation_issues` or verification status `unverifiable`), `attention_addresses` (the 5 most recently updated of those, `{id, contact_id, contact_name, country_code, reasons}`). |
| S-9 | Masking | The UI shows contact-point `value` exactly as the API returns it (masked unless the actor may update the contact, AC 38) and says "masked" next to it; it never tries to unmask. |
| S-10 | Accessibility | **WCAG 2.2 AA**: every form control has a visible label (Nuxt UI `UFormField`), required fields are marked in text as well as `required`, field errors are tied to their field; status (verification, validity, primary) is shown as badge text, never colour alone; icon-only buttons carry `aria-label`; results and failures announce through `role="status"` / `role="alert"`; the subdivision picker is a labelled select; no raw HTML controls (Nuxt UI only, as the suite's `rawHtmlIn` guard checks). Tests assert labels on the address form and accessible names on icon-only buttons. |
| S-11 | Atrium fixture | Atrium's own suite keeps a shell-payload fixture per suite package (`ui/sdk/test/fixtures/integrations/{pkg}.json`, written by its PHP `*IntegrationTest`). Callsheet has none, and none is needed: Atrium discovers any package's manifest from `extra.atrium` (`ComposerInstalledPackages`), the build checks the manifest against the SDK's schema, and the module's tests use `expectIntegrationManifest()` on the local manifest and build screen payloads themselves (Polycart's pattern; only Guardian imports its fixture). The Atrium change that would add contract coverage is recorded as a follow-up, not made here. |
| S-12 | CI | Guardian's layout: `client` and `ui` jobs in `tests.yml` (one workflow), Node 22, `pnpm install --frozen-lockfile`, `git diff --exit-code` on `openapi.json client` and `../dist/atrium`. |
| S-13 | Unshipped from the draft | The contact detail shows contact points and addresses with add/edit/delete for addresses and add/delete for contact points; editing a contact point in place, copy-to-my-book and per-field merge choices (`fields`) are left to the API/MCP in this version (listed at the top of `atrium/src/atrium.ts`, the suite's "Not ported" convention). |

## Context

- **v1 spec:** `docs/agent/specs/2026-12-18-1308-callsheet-v1-address-book/` (B-10 split, criteria 35, 50 and 54 deferred).
- **Templates:** Guardian (`openapi.json`, `client/`, `bin/client-stamp.php`, `tests/Feature/OpenApiTest.php`, `atrium/`, CI `client`/`ui` jobs) and Polycart (the Atrium module the draft says Callsheet follows; resource-schema components; widgets sharing one stats request; search source; `AtriumModuleTest`). Both read-only.
- **Atrium:** `ui/sdk` (the SDK, `vite/index.mjs` `atriumModule()`, `vite/manifest.mjs` checks, `src/testing/*`); `src/Domains/Integrations/Services/ComposerInstalledPackages.php` (manifest discovery); `tests/Fixtures/Integrations/IntegrationFixture.php` (contract fixtures). Read-only.
- **Visuals:** none provided. Screens follow Polycart's and Guardian's layouts (UDashboardPanel, UDashboardNavbar, AtriumIntegrationScreen, UTable, UForm).
- **Product alignment:** no `docs/agent/product/` files in this package. The draft's "Surfaces" requirement (shape.md item 16) is what this completes.

## Standards

| Standard | Why it applies |
|---|---|
| http/resources | One resource per payload on every surface: the OpenAPI components are the resources' own `schema()`; the stats additions go through `StatsResource`. |
| actions/actions-events | `ShowStatsAction` gains fields; it stays a read action with its marked event pair. |
| testing/test-layers | Stats behaviour tested once at the action; HTTP/MCP only their wiring; OpenApiTest and AtriumModuleTest are packaging checks. |
| testing/arch-tests | `src/` still names no Atrium class; the module is JavaScript only. |
| architecture/dependencies | Core never imports integrations: Atrium is reached through `extra.atrium` and a JS module, no PHP reference. |

Standards retrospective: see the end of the build (verification).
