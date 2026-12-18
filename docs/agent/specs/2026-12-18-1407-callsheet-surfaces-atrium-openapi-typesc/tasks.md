# Tasks: Callsheet surfaces: Atrium, OpenAPI, TypeScript client

## Group 1: Stats for the widgets
depends on: none
files: src/Domains/Book/Data/StatsData.php, src/Domains/Book/Actions/ShowStatsAction.php, src/Domains/Book/Resources/StatsResource.php, tests/Feature/BookActionsTest.php, tests/Feature/Http/BookApiTest.php
criteria: 1, 2

- [x] 1.1 Write tests: action answers the four new fields over visible contacts only; HTTP answers them
- [x] 1.2 Extend StatsData, ShowStatsAction, StatsResource (toArray and schema)
- [x] 1.3 Run composer test:unit; all green

## Group 2: OpenAPI document and TypeScript client
depends on: 1
files: workbench/app/Providers/WorkbenchServiceProvider.php, testbench.yaml, src/Domains/*/Http/Controllers/*.php (operation summaries), .github/workflows/tests.yml (client job), bin/client-stamp.php, composer.json, .gitattributes, openapi.json, client/package.json, client/package-lock.json, client/tsconfig.json, client/src/index.ts, client/src/schema.d.ts, client/dist/index.js, client/dist/index.d.ts, client/openapi.sha256, tests/Feature/OpenApiTest.php
criteria: 3, 4, 5, 6, 7, 8, 9, 10, 11

- [x] 2.1 Write tests/Feature/OpenApiTest.php (document, export, client, stamp, scripts)
- [x] 2.2 Workbench Scramble configuration and workbench:openapi; testbench providers
- [x] 2.3 client/ package, bin/client-stamp.php, composer client:generate; generate and commit
- [x] 2.4 Run composer test:unit; all green

Note: the controllers gained PHPDoc summaries (Scramble's operation summary), and the CI `client` job moved here from group 4 so OpenApiTest's CI assertion is green when the group closes.

## Group 3: Atrium module
depends on: 2
files: atrium/**, dist/atrium/**, composer.json (extra.atrium), tests/Feature/AtriumModuleTest.php, .github/workflows/tests.yml (ui job)
criteria: 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23, 24, 25

Note: the CI `ui` job moved here from group 4, because AtriumModuleTest (criterion 25) asserts it; as the `client` job moved to group 2.

- [x] 3.1 Write Vitest suites (manifest/registrations, Nuxt UI guard, each screen, widgets, search, accessibility) and AtriumModuleTest
- [x] 3.2 Module scaffolding (package.json, lock, vite, tsconfig, env.d.ts, integration.json, atrium.ts, routes.ts, locales)
- [x] 3.3 Pages, components, widgets and search source
- [x] 3.4 pnpm typecheck, pnpm test, pnpm build; commit dist/atrium
- [x] 3.5 Run composer test:unit; all green

## Group 4: CI and docs
depends on: 2, 3
files: .github/workflows/tests.yml, README.md, CHANGELOG.md, tests/Feature/OpenApiTest.php, tests/Feature/AtriumModuleTest.php
criteria: 26, 27, 28

Note: both CI jobs and their assertions landed earlier (client in group 2, ui in group 3); this group verified them and wrote the docs.

- [x] 4.1 Write CI assertions (client and ui jobs)
- [x] 4.2 client and ui jobs; README sections; CHANGELOG entry
- [x] 4.3 Run composer test; all green
