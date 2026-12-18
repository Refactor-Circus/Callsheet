import { defineComponent, h } from 'vue'
import { afterEach, describe, expect, it } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import CallsheetAddressesNeedingAttention from '../src/components/CallsheetAddressesNeedingAttention.vue'
import CallsheetContactsByScope from '../src/components/CallsheetContactsByScope.vue'
import CallsheetRecentChanges from '../src/components/CallsheetRecentChanges.vue'
import { useAtrium } from '@refactor-circus/atrium'
import { expectAccessible, mockPackageApi, mountIntegration, reply, resetPackageApis, settle, type PackageCall, type PackageRoutes, withSetup } from '@refactor-circus/atrium/testing'
import { ADDRESS_ID, CONTACT_ID, requests, stats } from './data'

/*
 * Callsheet's widgets (AC 21): `callsheet.contacts-by-scope`,
 * `callsheet.recent-changes` and `callsheet.addresses-needing-attention`
 * get `data: {}` from PHP and read `callsheet.stats.show`, sharing one
 * request per dashboard load. A 403 renders the no-access card; any other
 * failure the error card.
 */

function callsheet(routes: PackageRoutes<'callsheet'> = {}): PackageCall[] {
  return mockPackageApi('callsheet', { 'GET /stats': { data: stats }, ...routes })
}

const Dashboard = defineComponent({
  setup() {
    return () => h('div', [
      h(CallsheetContactsByScope, { data: {}, settings: {} }),
      h(CallsheetRecentChanges, { data: {}, settings: {} }),
      h(CallsheetAddressesNeedingAttention, { data: {}, settings: {} })
    ])
  }
})

let mounted: VueWrapper | null = null

async function mountDashboard(): Promise<VueWrapper> {
  const wrapper = await mountIntegration(Dashboard, 'callsheet')
  await settle()

  mounted = wrapper as unknown as VueWrapper

  return mounted
}

afterEach(() => {
  mounted?.unmount()
  mounted = null
  resetPackageApis()
})

describe('registration', () => {
  it('registers the three widgets under their keys', async () => {
    const atrium = await withSetup(() => useAtrium())

    expect(atrium.widgets.get('callsheet.contacts-by-scope')).toBe(CallsheetContactsByScope)
    expect(atrium.widgets.get('callsheet.recent-changes')).toBe(CallsheetRecentChanges)
    expect(atrium.widgets.get('callsheet.addresses-needing-attention')).toBe(CallsheetAddressesNeedingAttention)
  })
})

describe('the shared stats request', () => {
  it('loads callsheet.stats.show once for all three widgets', async () => {
    const calls = callsheet()
    await mountDashboard()

    expect(requests(calls, 'GET', '/stats')).toHaveLength(1)
    expect(calls).toHaveLength(1)
  })
})

describe('callsheet.contacts-by-scope', () => {
  it('shows each book\'s count, the unshared contacts as "Not shared"', async () => {
    callsheet()
    const wrapper = await mountDashboard()

    const rows = wrapper.findAll('[data-testid="callsheet-scope-count"]').map(row => row.text())
    expect(rows).toEqual(['Not shared9 contacts', 'team #33 contacts'])

    await expectAccessible(wrapper)
  })

  it('says so when the book is empty', async () => {
    callsheet({ 'GET /stats': { data: { ...stats, contacts_by_scope: [] } } })
    const wrapper = await mountDashboard()

    expect(wrapper.find('[data-testid="callsheet-no-scopes"]').exists()).toBe(true)

    await expectAccessible(wrapper)
  })
})

describe('callsheet.recent-changes', () => {
  it('links each recently changed contact to its page', async () => {
    callsheet()
    const wrapper = await mountDashboard()

    const recent = wrapper.findAll('[data-testid="callsheet-recent-contact"]')
    expect(recent).toHaveLength(1)
    expect(recent[0]!.text()).toContain('Grace Hopper')
    expect(recent[0]!.find('a').attributes('href')).toBe(`/callsheet/contacts/${CONTACT_ID}`)

    await expectAccessible(wrapper)
  })
})

describe('callsheet.addresses-needing-attention', () => {
  it('shows the count and each address with its reasons in words, linking to it', async () => {
    callsheet()
    const wrapper = await mountDashboard()

    expect(wrapper.find('[data-testid="callsheet-attention-count"]').text()).toContain('2')

    const rows = wrapper.findAll('[data-testid="callsheet-attention-address"]')
    expect(rows).toHaveLength(1)
    expect(rows[0]!.text()).toContain('Grace Hopper (US)')
    expect(rows[0]!.text()).toContain('Validation issues')
    expect(rows[0]!.text()).toContain('Could not verify')
    expect(rows[0]!.find('a').attributes('href')).toBe(`/callsheet/addresses/${ADDRESS_ID}`)

    await expectAccessible(wrapper)
  })
})

describe('failures', () => {
  it('shows the no-access card on each widget when stats.show answers 403', async () => {
    callsheet({ 'GET /stats': reply(403) })
    const wrapper = await mountDashboard()

    expect(wrapper.findAll('[data-testid="callsheet-scope-count"]')).toHaveLength(0)
    expect(wrapper.text()).not.toContain('failed to load')
    expect(wrapper.text().match(/access/gi)?.length).toBeGreaterThanOrEqual(3)

    await expectAccessible(wrapper)
  })

  it('shows the error card when stats.show fails', async () => {
    callsheet({ 'GET /stats': reply(500) })
    const wrapper = await mountDashboard()

    expect(wrapper.findAll('[data-testid="callsheet-recent-contact"]')).toHaveLength(0)
    expect(wrapper.text().match(/failed to load/g)).toHaveLength(3)

    await expectAccessible(wrapper)
  })
})
