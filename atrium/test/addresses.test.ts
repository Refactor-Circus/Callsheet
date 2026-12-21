import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import AddressesPage from '../src/pages/addresses/index.vue'
import { chooseOption, clearAtriumData, expectAccessible, findInput, mockAtriumApi, mockPackageApi, mountIntegration, resetPackageApis, selectItems, settle, tableRows, type PackageCall, type PackageRoutes, useRouter } from '@refactor-circus/atrium/testing'
import { ADDRESS_ID, address, onFile, page, requests, screenPayload } from './data'

/*
 * `callsheet.addresses` (AC 18): every address the user may view, from
 * `addresses.index`, filtered by the configured purposes and searched, with
 * the count on file.
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>()
}))

mockAtriumApi(api)

function callsheet(routes: PackageRoutes<'callsheet'> = {}): PackageCall[] {
  return mockPackageApi('callsheet', {
    'GET /addresses': page([{ ...address, validation_issues: [{ field: 'postal_code', code: 'invalid' }] }], 1, { on_file: [] }),
    ...routes
  })
}

async function mountPage(): Promise<VueWrapper> {
  const wrapper = await mountIntegration(AddressesPage, 'callsheet', { route: { path: '/callsheet/addresses' } })
  await settle()

  return wrapper as unknown as VueWrapper
}

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockResolvedValue({ data: screenPayload('callsheet.addresses', 'list', '/callsheet/addresses', null, { address_purposes: ['shipping', 'billing', 'returns'] }) })
})

afterEach(async () => {
  resetPackageApis()
  await useRouter().replace({ query: {} })
})

describe('the addresses list', () => {
  it('lists each address with its country, contact, verification and attention badge', async () => {
    callsheet()
    const wrapper = await mountPage()

    const rows = tableRows(wrapper, 'callsheet-addresses-table')
    expect(rows).toHaveLength(1)
    expect(rows[0]!.find('[data-testid="callsheet-address-link"]').attributes('href')).toBe(`/callsheet/addresses/${ADDRESS_ID}`)
    expect(rows[0]!.text()).toContain('1 Main St, New York, NY 10001')
    expect(rows[0]!.text()).toContain('Not verified')
    expect(rows[0]!.find('[data-testid="callsheet-attention-badge"]').exists()).toBe(true)
    expect(rows[0]!.findAll('td').map(cell => cell.text())[1]).toBe('US')
    expect(wrapper.find('[data-testid="callsheet-on-file"]').exists()).toBe(false)

    await expectAccessible(wrapper)
  })

  it('lists the addresses on file elsewhere apart, labelled read-only', async () => {
    callsheet({ 'GET /addresses': page([address], 1, { on_file: [onFile] }) })
    const wrapper = await mountPage()

    const card = wrapper.find('[data-testid="callsheet-on-file"]')
    expect(card.text()).toContain('On file elsewhere')
    expect(card.text()).toContain('Read-only')
    expect(card.find('[data-testid="callsheet-on-file-address"]').text()).toContain('9 Erp Way, Boston, MA 02110')
    expect(card.find('[data-testid="callsheet-on-file-address"]').text()).toContain('Shipping')
    expect(card.find('a').exists()).toBe(false)

    await expectAccessible(wrapper)
  })

  it('filters by the configured purposes and the search', async () => {
    const calls = callsheet()
    const wrapper = await mountPage()

    expect(selectItems(wrapper, 'callsheet-filter-purpose').map(item => item.value)).toEqual(['', 'shipping', 'billing', 'returns'])

    await chooseOption(wrapper, 'callsheet-filter-purpose', 'returns')
    await findInput(wrapper, 'callsheet-filter-q').setValue('main')
    await wrapper.find('[data-testid="callsheet-filters"]').trigger('submit')
    await settle()

    expect(requests(calls, 'GET', '/addresses').at(-1)!.query).toEqual({ per_page: '25', q: 'main', purpose: 'returns' })

    await expectAccessible(wrapper)
  })
})
