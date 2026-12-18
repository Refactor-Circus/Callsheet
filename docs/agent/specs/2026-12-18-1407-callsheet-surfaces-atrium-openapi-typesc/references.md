# References

| Reference | Location | Relevance | Pattern to borrow |
|---|---|---|---|
| v1 spec | `docs/agent/specs/2026-12-18-1308-callsheet-v1-address-book/` (shape.md B-10, spec.md AC 35, 50, 54, verification.md) | What was deferred and why | Scope of this follow-up |
| Draft spec | `<host-app>/docs/agent/product/parity/new-packages/addressbook/spec.md` AC 35, 50, 54 | Requirements baseline | Screen, widget and search-source list |
| Guardian workbench | `../Guardian/workbench/app/Providers/WorkbenchServiceProvider.php` | `workbench:openapi` | In-memory migrate, `scramble:export`, sorted keys, relative server, route filter by controller namespace |
| Guardian OpenApiTest | `../Guardian/tests/Feature/OpenApiTest.php` | Staleness checks without Node | In-process export (no child `testbench` process, which races on the shared skeleton `.env` under `--parallel`), stamp, manifest and CI assertions |
| Guardian client | `../Guardian/client/`, `../Guardian/bin/client-stamp.php` | Client package | `openapi-typescript` + `openapi-fetch`, `tsc` into `dist`, stamp |
| Guardian CI | `../Guardian/.github/workflows/tests.yml` jobs `client`, `ui` | CI | Regenerate and `git diff --exit-code` |
| Polycart workbench | `../Polycart/workbench/app/Providers/WorkbenchServiceProvider.php` | Component schemas | Resource `schema()` as component; per-route success bodies (`item`/`list`/`page`); `raw()` 3.1 schema type |
| Polycart Atrium module | `../Polycart/atrium/` | The draft says Callsheet's module follows Polycart's | `atrium.ts` screens map + widgets + search source, `routes.ts`, `env.d.ts` paths augmentation, `components/polycart.ts` helpers (`usePolycartAction`, data unwrapping), widgets on one `useIntegrationQuery`, tests (`integration.test.ts`, `nuxt-ui-guard.test.ts`, `widgets.test.ts`, `data.ts` typed with `satisfies`) |
| Polycart AtriumModuleTest | `../Polycart/tests/Feature/AtriumModuleTest.php` | Build guard without Node | Recompute the preset's `hashInputs()` and compare with `dist/atrium/build.json` |
| Atrium SDK | `../Atrium/ui/sdk/vite/index.mjs`, `vite/manifest.mjs`, `src/testing/` | Build and test preset | `atriumModule()`, manifest validation, `mountIntegration`, `mockPackageApi`, `expectIntegrationManifest`, `missingI18nKeys`, `rawHtmlIn` |
| Atrium discovery | `../Atrium/src/Domains/Integrations/Services/ComposerInstalledPackages.php`, `tests/Fixtures/Integrations/IntegrationFixture.php` | Fixture question | Discovery is generic; fixtures are Atrium-suite contract files only |
