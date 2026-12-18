# Callsheet surfaces: Atrium, OpenAPI, TypeScript client

## Goal

Finish Callsheet's suite surfaces deferred from v1 (v1 shape.md B-10): a committed OpenAPI 3.1 document with a generated TypeScript client, an Atrium module that lets people manage contacts, addresses and contact points in the admin shell, and CI jobs that keep both in step with the API.

## Acceptance criteria

### Stats for the widgets

1. `ShowStatsAction` also answers, over the contacts the actor may view: `contacts_by_scope` (at most 10 `{scope_type, scope_id, count}` rows, most first; `scope_type`/`scope_id` null for contacts not shared with a scope), `recent_contacts` (the 5 most recently updated `{id, display_name, kind, updated_at}`), `addresses_needing_attention` (the count of addresses with `validation_issues` or verification status `unverifiable`) and `attention_addresses` (the 5 most recently updated of those, `{id, contact_id, contact_name, country_code, reasons}`, `reasons` from `validation_issues`, `unverifiable`). A contact in a book the actor may not view never appears.
2. `StatsResource` serializes the new fields and declares them in `schema()`; `GET /stats` and the `callsheet-stats` MCP tool answer them (same resource), and the MCP output-schema check still passes.

### OpenAPI document

3. `openapi.json` at the package root is an OpenAPI 3.1 document titled "Callsheet API", version `1.0.0`, with the single server `/callsheet`; it is pretty-printed with sorted keys and ends with a newline, and holds no machine-specific value (no absolute path, `localhost`, `file://` or app key).
4. It has exactly one operation per Callsheet route named `callsheet.*` under `callsheet.routes.prefix` (34), each with the route name as `operationId` and a non-empty `summary`; Keen's `callsheet.history.index` and the MCP route are not in it.
5. Every resource with a `schema()` is a component whose properties are exactly that schema's keys; JSON success bodies reference those components (`{data: Resource}`, `{data: Resource[]}`, or a page with `links` and `meta`), and every 204 has no body.
6. `contacts.export` documents `text/vcard` and `application/vcard+json`; `contacts.show` documents `application/json` and `text/vcard`; `contacts.import` takes `multipart/form-data` with a required `file`. No path parameter is also documented as a query parameter or body field.
7. `workbench:openapi {path}` writes the document; two exports in a row are byte-identical, and `OpenApiTest` fails when the committed `openapi.json` differs from a fresh export.

### TypeScript client

8. `client/` is `@refactor-circus/callsheet-client` 1.0.0: ESM, `openapi-fetch` its only dependency, `openapi-typescript` and `typescript` pinned exactly as dev dependencies, `generate` and `typecheck` scripts; it commits `src/schema.d.ts`, `src/index.ts`, `dist/index.js`, `dist/index.d.ts`, `package-lock.json` and `openapi.sha256`.
9. `src/index.ts` exports `createCallsheetClient(options: CallsheetClientOptions)` (openapi-fetch's `createClient<paths>` with a required `baseUrl`), the `CallsheetClient` and `CallsheetClientOptions` types, and re-exports `paths`, `components`, `operations`.
10. `client/openapi.sha256` is the SHA-256 of `openapi.json` (LF-normalised), written by `bin/client-stamp.php` as the last step of `composer client:generate`; `src/schema.d.ts` names every documented path. `OpenApiTest` fails when either is stale.
11. `composer client:generate` runs `workbench:openapi openapi.json`, `npm --prefix client ci`, `npm --prefix client run generate` and the stamp; `client/node_modules` is git-ignored and `openapi.json`, `client/dist` and `bin/` ship.

### Atrium module

12. `composer.json` `extra.atrium` declares key `callsheet`, script `dist/atrium/atrium.js`, style `dist/atrium/atrium.css` and integration `dist/atrium/integration.json`; all are committed and non-empty, and `dist/atrium/integration.json` equals `atrium/src/integration.json`.
13. The manifest (`atrium/src/integration.json`) passes the SDK's checks and declares: key `callsheet`, version 1, feature `callsheet.atrium`; nav *Contacts* (`/callsheet/contacts`) and *Addresses* (`/callsheet/addresses`) in a *Contacts* group; the seven screens of shape.md S-7; widgets `callsheet.contacts-by-scope`, `callsheet.recent-changes`, `callsheet.addresses-needing-attention`; search source `callsheet` (*Contacts*).
14. `atrium/src/atrium.ts` maps each screen key to the route of the page at its declared path, registers a component for each widget and a resolver for the search source, and nothing else (no settings panel, extension or live resolver). It opens with the suite's "Not ported" list (shape.md S-13).
15. **Contacts list** (`callsheet.contacts`): the contacts from `GET /contacts` with name, kind, organization, shared and self badges, linking to each contact; a search box and kind filter sent as `q` and `kind`; paging by `page`; links to "New contact" and "Import / export"; an empty state; a 403 shows the no-access notice and other failures an error with retry.
16. **New contact** (`callsheet.contact-new`): a form for kind, the name fields, organization, job title and label that `POST /contacts`, shows 422 errors on their fields, and opens the created contact; possible duplicates the API returns are listed with links.
17. **Contact detail** (`callsheet.contact`): loads `GET /contacts/{contact}` and shows the name and details with edit (`PATCH`) and delete (`DELETE`, after confirmation, back to the list):
    - addresses with their formatted postal label (`formatted.label`), purposes, a verification badge (status text, never colour alone) and a "needs attention" badge for validation issues, each linking to its address screen, with "Add address";
    - default purposes: each address shows which purposes it is default for and can be made (`PUT /defaults/{purpose}`) or stop being (`DELETE /defaults/{purpose}`) the default for each configured purpose it carries;
    - contact points with kind, display value (as returned: masked values say "masked"), purposes, primary, validity and verification source; add (`POST /contacts/{contact}/contact-points`) and remove (`DELETE /contact-points/{point}`);
    - a duplicates panel from `GET /contacts/duplicates?contact_id=…` with score and reasons, and "Merge into this contact" calling `POST /contacts/merge` with this contact as survivor, after confirmation, then reloading.
18. **Address form** (`callsheet.address-new`, `callsheet.address`): a country select from `GET /countries`; on choosing a country it loads `GET /countries/{code}` and renders only the format's `used_fields`, in order, labelled with its `labels`, marking `required_fields`; `administrative_area` (and each other `subdivision_fields` entry with subdivisions) is a labelled select of the subdivisions; the postal code shows the format's example; purposes and label are editable. New posts `POST /contacts/{contact}/addresses`, edit `PATCH /addresses/{address}`; 422 errors show on their fields. The edit screen also offers Verify (`POST /addresses/{address}/verify`; a 409 says verification is not configured), Apply suggestion when one exists, and Delete.
19. **Addresses list** (`callsheet.addresses`): `GET /addresses` with the formatted single line, country, purposes and verification badge, filtered by purpose and `q`, paged, each linking to its address; the read-only `meta.on_file` rows are listed separately and labelled read-only.
20. **Import and export** (`callsheet.interchange`): export downloads `GET /contacts/export` as vCard (`format=vcard`) or jCard (`format=jcard`) with an optional search; import uploads one file to `POST /contacts/import` (multipart) and reports created, updated, skipped, dropped properties and each issue; errors show in an alert.
21. **Widgets** share one `GET /stats` per dashboard load: *Contacts by scope* lists `contacts_by_scope` (a null scope reads "Not shared"); *Recent changes* lists `recent_contacts` linking to each contact; *Addresses needing attention* shows the count and `attention_addresses` linking to each address, with the reason in text. Each shows the no-access card on 403 and the error card on other failures.
22. **Search source** `callsheet` asks `GET /contacts` with `q` and `per_page` = the shell's limit and answers each contact as a result titled with its display name, subtitled with organization or kind, linking to `/callsheet/contacts/{id}`; with no client it answers nothing.
23. **Accessibility (WCAG 2.2 AA):** every form control has a visible label; required fields are marked in text; every icon-only button has an accessible name; status badges carry text; result and error messages use `role="status"`/`role="alert"` (Nuxt UI alerts); no page or component renders a raw `<button>`, `<input>`, `<select>`, `<textarea>`, `<table>`, `<details>` or `<a href>` (Nuxt UI only).
24. Every `t()` key the module uses exists in `atrium/src/locales/callsheet.en.json`.
25. `pnpm typecheck`, `pnpm test` and `pnpm build` pass in `atrium/`. `dist/atrium/build.json` records key `callsheet`, shared API `2.0` and the hash of its inputs; `AtriumModuleTest` recomputes the hash and fails when `dist/atrium` is older than its sources, checks `extra.atrium`, the SDK pin, and that `/atrium` is export-ignored while `/dist` ships.

### CI and docs

26. `.github/workflows/tests.yml` has a `client` job (`composer client:generate`, `npm --prefix client run typecheck`, `git diff --exit-code -- openapi.json client`) and a `ui` job in `atrium/` (`pnpm install --frozen-lockfile`, `pnpm typecheck`, `pnpm test`, `pnpm build`, `git diff --exit-code -- ../dist/atrium`). Tests assert both.
27. README has "OpenAPI and TypeScript client" and "Atrium module" sections (regenerate commands, `createCallsheetClient` example, screens, widgets, the `callsheet.atrium` feature); CHANGELOG has an Unreleased entry naming the new stats fields, the document, the client and the module.
28. `composer test` (Pint, PHPStan max, type coverage 100%, Pest) passes.

## Design

### PHP

- `Book\Data\StatsData` gains `contactsByScope`, `recentContacts`, `addressesNeedingAttention`, `attentionAddresses`; `ShowStatsAction` fills them with three grouped/limited queries over the existing `visibleTo($actor)` scopes; `StatsResource` adds the fields and their `schema()`.
- `workbench/app/Providers/WorkbenchServiceProvider.php`: demo config (owners, scopes, routes on), host migrations, Scramble configuration (`RESOURCES`, `RESPONSES`, `raw()`), `workbench:openapi`, `dropPathEchoes()`, `sortKeys()`. `testbench.yaml` registers MCP, Keen, Callsheet and the workbench provider.
- `bin/client-stamp.php`; `composer.json` `client:generate` ends with it, `extra.atrium` added.
- Tests: `tests/Feature/OpenApiTest.php` (in-process export through the workbench provider), `tests/Feature/AtriumModuleTest.php`, stats cases in `BookActionsTest` and `Http/BookApiTest`.

### Client

`client/package.json`, `package-lock.json`, `tsconfig.json`, `src/index.ts`, generated `src/schema.d.ts`, built `dist/`, `openapi.sha256`.

### Atrium module (`atrium/`)

`package.json` (`@refactor-circus/callsheet-atrium`, private, dev dependencies only), `pnpm-lock.yaml`, `pnpm-workspace.yaml`, `tsconfig.json`, `vite.config.ts` (`atriumModule({ key: 'callsheet', outDir: '../dist/atrium', inputs: ['src', '../client/src', 'package.json', 'vite.config.ts', 'pnpm-lock.yaml'] })`), `src/integration.json`, `src/atrium.ts`, `src/routes.ts`, `src/env.d.ts` (augments `AtriumIntegrationPaths` with the client's `paths`), `src/atrium.css`, `src/locales/callsheet.en.json`, `src/components/` (shared helpers `callsheet.ts`, `useCallsheetStats.ts`, `search.ts`, the address form, the detail panels, the widgets) and `src/pages/` (one per screen). Tests under `atrium/test/`.

### Departures from the standards

None expected. The stats additions are a read action's output only.

## Out of scope

- Any change in the Atrium repository (the contract fixture follow-up is recorded in verification.md).
- Address autocomplete, an in-place contact-point editor, copy-to-my-book and per-field merge choices in the UI (API/MCP keep them).
- Publishing the client to a registry.

## Risks and open questions

- The Atrium SDK is pinned to a git commit; installs need GitHub (or the pnpm store) — same as Guardian and Polycart.
- Scramble's inferred request bodies depend on its version; the committed document is checked by a fresh export, so an upgrade shows as a diff to review.
