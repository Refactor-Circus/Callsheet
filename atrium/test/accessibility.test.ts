import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import AddressPage from '../src/pages/addresses/[address].vue'
import AddressesPage from '../src/pages/addresses/index.vue'
import ContactPage from '../src/pages/contacts/[contact].vue'
import NewAddressPage from '../src/pages/contacts/[contact]/addresses/new.vue'
import ContactsPage from '../src/pages/contacts/index.vue'
import NewContactPage from '../src/pages/contacts/new.vue'
import InterchangePage from '../src/pages/interchange.vue'
import { chooseOption, clearAtriumData, expectAccessible, mockAtriumApi, mockPackageApi, mountIntegration, resetPackageApis, settle } from '@refactor-circus/atrium/testing'
import { ADDRESS_ID, CONTACT_ID, address, contact, countries, duplicate, onFile, organization, page, screenPayload, usFormat } from './data'

/*
 * WCAG 2.2 AA on every Callsheet page (AC 23): axe-core passes
 * (expectAccessible: labels, names, ARIA and the rest of its WCAG rules);
 * and what axe cannot judge: required fields are marked and said to be
 * (3.3.2); status badges carry text, not colour alone (1.4.1); and results
 * and errors are announced through `role="status"` / `role="alert"` regions
 * (4.1.3).
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>()
}))

mockAtriumApi(api)

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockResolvedValue({ data: screenPayload('callsheet.contacts', 'list', '/callsheet/contacts', null, { address_purposes: ['shipping', 'billing'], contact_point_purposes: ['work', 'home'] }) })
  mockPackageApi('callsheet', {
    'GET /contacts': page([contact, organization]),
    'GET /contacts/duplicates': { data: [duplicate] },
    'GET /contacts/{contact}': { data: { ...contact, addresses: [{ ...address, is_default_for: ['shipping'], verification: { ...address.verification, status: 'unverifiable' } }] } },
    'GET /addresses': page([address], 1, { on_file: [onFile] }),
    'GET /addresses/{address}': { data: address },
    'GET /countries': { data: countries },
    'GET /countries/{code}': { data: usFormat }
  })
})

afterEach(() => {
  resetPackageApis()
})

const pages: [string, unknown, string, (wrapper: VueWrapper) => Promise<void>][] = [
  ['contacts', ContactsPage, '/callsheet/contacts', async () => undefined],
  ['new contact', NewContactPage, '/callsheet/contacts/new', async () => undefined],
  ['contact', ContactPage, `/callsheet/contacts/${CONTACT_ID}`, async () => undefined],
  ['new address', NewAddressPage, `/callsheet/contacts/${CONTACT_ID}/addresses/new`, async wrapper => {
    await chooseOption(wrapper, 'callsheet-address-country', 'US')
    await settle()
  }],
  ['address', AddressPage, `/callsheet/addresses/${ADDRESS_ID}`, async () => undefined],
  ['addresses', AddressesPage, '/callsheet/addresses', async () => undefined],
  ['interchange', InterchangePage, '/callsheet/interchange', async () => undefined]
]

async function mountPage(component: unknown, path: string, prepare: (wrapper: VueWrapper) => Promise<void>): Promise<VueWrapper> {
  const wrapper = await mountIntegration(component, 'callsheet', { route: { path } }) as unknown as VueWrapper
  await settle()
  await prepare(wrapper)

  return wrapper
}

describe.each(pages)('the %s page', (_, component, path, prepare) => {
  it('passes axe at WCAG 2.2 AA: labelled controls, named buttons and links, valid ARIA', async () => {
    const wrapper = await mountPage(component, path, prepare)

    await expectAccessible(wrapper)
  })

  it('gives every verification and attention badge its meaning in text', async () => {
    const wrapper = await mountPage(component, path, prepare)

    for (const badge of wrapper.findAll('[data-testid="callsheet-verification"], [data-testid="callsheet-attention-badge"]')) {
      expect(badge.text()).not.toBe('')
    }
  })
})

describe('required fields', () => {
  it('marks the address format\'s required fields and says what the mark means', async () => {
    const wrapper = await mountPage(NewAddressPage, `/callsheet/contacts/${CONTACT_ID}/addresses/new`, pages[3]![3])

    expect(wrapper.find('[data-testid="callsheet-required-note"]').text()).toBe('Fields marked * are required.')

    for (const field of wrapper.findAll('[data-testid="callsheet-address-field"]')) {
      const required = usFormat.required_fields.includes(field.attributes('data-field')!)

      expect(field.find('label').classes().some(name => name.startsWith("after:content-['*']")), field.attributes('data-field')).toBe(required)
      expect(field.find('input, [role="combobox"]').attributes('required') !== undefined || field.find('[aria-required="true"]').exists(), field.attributes('data-field')).toBe(required)
    }
  })
})

describe('announcements', () => {
  it('puts each change\'s outcome in a status region and its failure in an alert region', async () => {
    const wrapper = await mountPage(ContactPage, `/callsheet/contacts/${CONTACT_ID}`, async () => undefined)

    expect(wrapper.findAll('[role="status"][data-testid="callsheet-status-region"]').length).toBeGreaterThanOrEqual(3)
    expect(wrapper.findAll('[role="alert"][data-testid="callsheet-alert-region"]').length).toBeGreaterThanOrEqual(3)
  })
})
