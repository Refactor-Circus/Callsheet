import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { describe, expect, it } from 'vitest'
import callsheet, { screens } from '../src/atrium'
import CallsheetAddressesNeedingAttention from '../src/components/CallsheetAddressesNeedingAttention.vue'
import CallsheetContactsByScope from '../src/components/CallsheetContactsByScope.vue'
import CallsheetRecentChanges from '../src/components/CallsheetRecentChanges.vue'
import { searchCallsheetContacts } from '../src/components/search'
import locale from '../src/locales/callsheet.en.json'
import { expectIntegrationManifest, hasI18nKey, missingI18nKeys, useRouter, withSetup } from '@refactor-circus/atrium/testing'

// Read through a variable: Vite rewrites `new URL('…', import.meta.url)`
// into a served asset URL, which `fileURLToPath()` refuses.
const here = import.meta.url

/*
 * Callsheet's integration manifest (`src/integration.json`) and the module
 * that renders it (AC 12–14, 24): the manifest passes the checks Atrium
 * makes when it registers it; every screen and nav path it declares has its
 * page; `src/atrium.ts` maps each screen key to that page's route and
 * registers a component for every widget and a resolver for every search
 * source; and every `t()` key the module uses exists.
 */

interface Declarations {
  key: string
  version: number
  features: string[]
  navigation: { path: string }[]
  widgets: { key: string, component?: string }[]
  settings?: unknown
  search_sources: { key: string, label: string }[]
  screens: { key: string, kind: string, path: string, options?: Record<string, { $config: string }> }[]
  hooks?: unknown
}

const manifest = expectIntegrationManifest('src/integration.json', 'callsheet') as unknown as Declarations

const indexSource = readFileSync(fileURLToPath(new URL('../src/atrium.ts', here)), 'utf8')

function declaredPath(path: string): string {
  return path.replace(/\(\)/g, '')
}

describe('the callsheet manifest', () => {
  it('declares seven screens, two nav links, three widgets and one search source', () => {
    expect(manifest.key).toBe('callsheet')
    expect(manifest.version).toBe(1)
    expect(manifest.features).toEqual(['callsheet.atrium'])
    expect(manifest.screens.map(screen => [screen.key, screen.kind, screen.path])).toEqual([
      ['callsheet.contacts', 'list', '/callsheet/contacts'],
      ['callsheet.contact-new', 'detail', '/callsheet/contacts/new'],
      ['callsheet.contact', 'detail', '/callsheet/contacts/:contact'],
      ['callsheet.address-new', 'detail', '/callsheet/contacts/:contact/addresses/new'],
      ['callsheet.address', 'detail', '/callsheet/addresses/:address'],
      ['callsheet.addresses', 'list', '/callsheet/addresses'],
      ['callsheet.interchange', 'detail', '/callsheet/interchange']
    ])
    expect(manifest.navigation.map(item => item.path)).toEqual(['/callsheet/contacts', '/callsheet/addresses'])
    expect(manifest.widgets.map(widget => widget.component ?? widget.key)).toEqual([
      'callsheet.contacts-by-scope',
      'callsheet.recent-changes',
      'callsheet.addresses-needing-attention'
    ])
    expect(manifest.settings).toBeUndefined()
    expect(manifest.hooks).toBeUndefined()
    expect(manifest.search_sources.map(source => [source.key, source.label])).toEqual([['callsheet', 'Contacts']])
  })

  it('reads the purposes from the host\'s config through screen options', () => {
    const options = Object.fromEntries(manifest.screens.map(screen => [screen.key, Object.fromEntries(Object.entries(screen.options ?? {}).map(([key, option]) => [key, option.$config]))]))

    expect(options['callsheet.contact']).toEqual({
      address_purposes: 'callsheet.purposes.addresses',
      contact_point_purposes: 'callsheet.purposes.contact_points'
    })
    expect(options['callsheet.address-new']).toEqual({ address_purposes: 'callsheet.purposes.addresses' })
    expect(options['callsheet.address']).toEqual({ address_purposes: 'callsheet.purposes.addresses' })
    expect(options['callsheet.addresses']).toEqual({ address_purposes: 'callsheet.purposes.addresses' })
  })

  it('has a screens entry in src/atrium.ts for every screen key, and nothing else', () => {
    expect(Object.keys(screens).sort()).toEqual(manifest.screens.map(screen => screen.key).sort())
  })

  it('has a page for every screen, at the path the manifest declares', async () => {
    const routes = (await withSetup(() => useRouter())).getRoutes()

    for (const screen of manifest.screens) {
      const route = routes.find(candidate => candidate.name === screens[screen.key])

      expect(route, screen.key).toBeDefined()
      expect(declaredPath(route!.path), screen.key).toBe(screen.path)
    }
  })

  it('resolves each path to its page, "new" before a contact\'s id', async () => {
    const router = await withSetup(() => useRouter())

    expect(manifest.navigation.map(item => router.resolve(item.path).name)).toEqual([screens['callsheet.contacts'], screens['callsheet.addresses']])
    expect(router.resolve('/callsheet/contacts/new').name).toBe(screens['callsheet.contact-new'])
    expect(router.resolve('/callsheet/contacts/01jc').name).toBe(screens['callsheet.contact'])
    expect(router.resolve('/callsheet/contacts/01jc/addresses/new').name).toBe(screens['callsheet.address-new'])
    expect(router.resolve('/callsheet/addresses/01ja').name).toBe(screens['callsheet.address'])
    expect(router.resolve('/callsheet/interchange').name).toBe(screens['callsheet.interchange'])
  })
})

describe('the callsheet registrations', () => {
  it('registers a component for each widget and a resolver for each search source, and nothing else', () => {
    expect(Object.keys(callsheet.widgets ?? {})).toEqual(manifest.widgets.map(widget => widget.component ?? widget.key))
    expect(callsheet.widgets?.['callsheet.contacts-by-scope']).toBe(CallsheetContactsByScope)
    expect(callsheet.widgets?.['callsheet.recent-changes']).toBe(CallsheetRecentChanges)
    expect(callsheet.widgets?.['callsheet.addresses-needing-attention']).toBe(CallsheetAddressesNeedingAttention)
    expect(Object.keys(callsheet.searchSources ?? {})).toEqual(['callsheet'])
    expect(callsheet.searchSources?.['callsheet']).toBe(searchCallsheetContacts)
    expect(Object.keys(callsheet.extensions ?? {})).toEqual([])
    expect(Object.keys(callsheet.settingsPanels ?? {})).toEqual([])
    expect(Object.keys(callsheet.liveResolvers ?? {})).toEqual([])
  })

  it('lists what it does not port at the top of src/atrium.ts (S-13)', () => {
    expect(indexSource.startsWith('// Not ported (S-13')).toBe(true)
    expect(indexSource).toContain('contacts.copy')
    expect(indexSource).toContain('points.update')
  })
})

describe('the callsheet strings', () => {
  it('uses only t() keys its locale file holds', () => {
    expect(missingI18nKeys('callsheet')).toEqual([])
  })

  it('words every verification status, attention reason, point kind and configured purpose', () => {
    for (const key of [
      'callsheet.verification.none', 'callsheet.verification.verified', 'callsheet.verification.corrected',
      'callsheet.verification.partial', 'callsheet.verification.unverifiable', 'callsheet.verification.error',
      'callsheet.attention.validation_issues', 'callsheet.attention.unverifiable',
      'callsheet.point_kind.phone', 'callsheet.point_kind.email', 'callsheet.point_kind.url', 'callsheet.point_kind.handle',
      'callsheet.purpose.shipping', 'callsheet.purpose.billing', 'callsheet.purpose.home', 'callsheet.purpose.work',
      'callsheet.purpose.mobile', 'callsheet.purpose.fax', 'callsheet.purpose.sms', 'callsheet.purpose.main',
      'callsheet.duplicates.reason.name', 'callsheet.duplicates.reason.email', 'callsheet.duplicates.reason.phone',
      'callsheet.duplicates.reason.address', 'callsheet.duplicates.reason.organization'
    ]) {
      expect(hasI18nKey(locale, key), key).toBe(true)
    }
  })
})
