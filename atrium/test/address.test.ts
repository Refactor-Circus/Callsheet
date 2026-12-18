import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import AddressPage from '../src/pages/addresses/[address].vue'
import NewAddressPage from '../src/pages/contacts/[contact]/addresses/new.vue'
import { chooseOption, clearAtriumData, expectAccessible, findInput, mockAtriumApi, mockPackageApi, mountIntegration, reply, resetPackageApis, selectItems, settle, type PackageCall, type PackageRoutes, useRouter } from '@refactor-circus/atrium/testing'
import { ADDRESS_ID, CONTACT_ID, address, countries, jpFormat, requests, screenPayload, usFormat } from './data'

/*
 * `callsheet.address-new` and `callsheet.address` (AC 18, 19, 23): the
 * country-driven form renders the fields the chosen country uses, labelled
 * and required as its format says, with its subdivisions as a select; the
 * address screen saves it, verifies it (409: no verifier) and applies a
 * suggestion.
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>()
}))

mockAtriumApi(api)

function callsheet(routes: PackageRoutes<'callsheet'> = {}): PackageCall[] {
  return mockPackageApi('callsheet', {
    'GET /countries': { data: countries },
    'GET /countries/{code}': call => ({ data: call.path.endsWith('/JP') ? jpFormat : usFormat }),
    'GET /addresses/{address}': { data: address },
    ...routes
  })
}

function fieldLabels(wrapper: VueWrapper): string[] {
  return wrapper.findAll('[data-testid="callsheet-address-field"]').map(field => field.find('label').text())
}

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  vi.spyOn(window, 'confirm').mockReturnValue(true)
})

afterEach(() => {
  resetPackageApis()
  vi.restoreAllMocks()
})

describe('the new address form', () => {
  async function mountForm(): Promise<VueWrapper> {
    api.mockResolvedValue({ data: screenPayload('callsheet.address-new', 'detail', '/callsheet/contacts/:contact/addresses/new', CONTACT_ID, { address_purposes: ['shipping', 'billing'] }) })
    const wrapper = await mountIntegration(NewAddressPage, 'callsheet', { route: { path: `/callsheet/contacts/${CONTACT_ID}/addresses/new` } })
    await settle()

    return wrapper as unknown as VueWrapper
  }

  it('offers the allowed countries and renders no fields until one is chosen', async () => {
    callsheet()
    const wrapper = await mountForm()

    expect(selectItems(wrapper, 'callsheet-address-country').map(item => item.label)).toEqual(['Japan', 'United States'])
    expect(wrapper.find('[data-testid="callsheet-address-fields"]').exists()).toBe(false)
    expect(wrapper.find('[data-testid="callsheet-required-note"]').text()).toBe('Fields marked * are required.')

    await expectAccessible(wrapper)
  })

  it('renders the chosen country\'s fields, labelled and required as its format says', async () => {
    callsheet()
    const wrapper = await mountForm()

    await chooseOption(wrapper, 'callsheet-address-country', 'US')
    await settle()

    expect(fieldLabels(wrapper)).toEqual(['Address line 1', 'Address line 2', 'Address line 3', 'City', 'State', 'ZIP code'])
    expect(findInput(wrapper, 'callsheet-address-address_line1').attributes('required')).toBeDefined()
    expect(findInput(wrapper, 'callsheet-address-address_line2').attributes('required')).toBeUndefined()
    expect(selectItems(wrapper, 'callsheet-address-administrative_area').map(item => item.label)).toEqual(['New York', 'California'])
    expect(wrapper.text()).toContain('e.g. 95014')

    await chooseOption(wrapper, 'callsheet-address-country', 'JP')
    await settle()

    expect(fieldLabels(wrapper)).toContain('Prefecture')
    expect(findInput(wrapper, 'callsheet-address-locality').attributes('required')).toBeUndefined()

    await expectAccessible(wrapper)
  })

  it('adds the address through contacts.addresses.store and returns to the contact', async () => {
    const calls = callsheet({ 'POST /contacts/{contact}/addresses': reply(201, { data: address }) })
    const wrapper = await mountForm()

    await chooseOption(wrapper, 'callsheet-address-country', 'US')
    await settle()
    await findInput(wrapper, 'callsheet-address-address_line1').setValue('1 Main St')
    await findInput(wrapper, 'callsheet-address-locality').setValue('New York')
    await chooseOption(wrapper, 'callsheet-address-administrative_area', 'NY')
    await findInput(wrapper, 'callsheet-address-postal_code').setValue('10001')
    await wrapper.find('[data-testid="callsheet-address-form"]').trigger('submit')
    await settle()

    const sent = requests(calls, 'POST', '/contacts/{contact}/addresses')[0]!
    expect(sent.path).toBe(`/contacts/${CONTACT_ID}/addresses`)
    expect(sent.body).toMatchObject({
      country_code: 'US',
      address_line1: '1 Main St',
      address_line2: null,
      locality: 'New York',
      administrative_area: 'NY',
      postal_code: '10001',
      sorting_code: null,
      purposes: [],
      is_residential: false
    })
    expect(useRouter().currentRoute.value.path).toBe(`/callsheet/contacts/${CONTACT_ID}`)

    await expectAccessible(wrapper)
  })

  it('shows a 422 under its field', async () => {
    callsheet({ 'POST /contacts/{contact}/addresses': reply(422, { message: 'Invalid.', errors: { postal_code: ['The ZIP code is not valid for United States.'] } }) })
    const wrapper = await mountForm()

    await chooseOption(wrapper, 'callsheet-address-country', 'US')
    await settle()
    await wrapper.find('[data-testid="callsheet-address-form"]').trigger('submit')
    await settle()

    expect(wrapper.find('[data-field="postal_code"]').text()).toContain('The ZIP code is not valid for United States.')

    await expectAccessible(wrapper)
  })
})

describe('the address screen', () => {
  async function mountPage(): Promise<VueWrapper> {
    api.mockResolvedValue({ data: screenPayload('callsheet.address', 'detail', '/callsheet/addresses/:address', ADDRESS_ID) })
    const wrapper = await mountIntegration(AddressPage, 'callsheet', { route: { path: `/callsheet/addresses/${ADDRESS_ID}` } })
    await settle()

    return wrapper as unknown as VueWrapper
  }

  it('fills the form from the address and saves it through addresses.update', async () => {
    const calls = callsheet({ 'PATCH /addresses/{address}': { data: address } })
    const wrapper = await mountPage()

    expect(findInput(wrapper, 'callsheet-address-address_line1').element.value).toBe('1 Main St')

    await findInput(wrapper, 'callsheet-address-address_line2').setValue('Floor 2')
    await wrapper.find('[data-testid="callsheet-address-form"]').trigger('submit')
    await settle()

    expect(requests(calls, 'PATCH', '/addresses/{address}')[0]!.body).toMatchObject({ address_line1: '1 Main St', address_line2: 'Floor 2', purposes: ['shipping'], label: 'Office' })
    expect(wrapper.find('[data-testid="callsheet-notice"]').text()).toBe('Address saved.')

    await expectAccessible(wrapper)
  })

  it('verifies through addresses.verify, and says so when no verifier is configured', async () => {
    const calls = callsheet({ 'POST /addresses/{address}/verify': reply(409, { message: 'No address verifier is configured.' }) })
    const wrapper = await mountPage()

    await wrapper.find('[data-testid="callsheet-verify"]').trigger('click')
    await settle()

    expect(requests(calls, 'POST', '/addresses/{address}/verify')).toHaveLength(1)
    expect(wrapper.find('[role="alert"]').text()).toContain('No address verifier is configured.')

    await expectAccessible(wrapper)
  })

  it('shows a suggestion and applies it', async () => {
    const suggested = { ...address, verification: { status: 'corrected', provider: 'fake', verified_at: '2026-12-02T10:00:00+00:00', suggestion: { postal_code: '10002' } } }
    const calls = callsheet({ 'GET /addresses/{address}': { data: suggested }, 'POST /addresses/{address}/apply-suggestion': { data: address } })
    const wrapper = await mountPage()

    expect(wrapper.find('[data-testid="callsheet-suggestion"]').text()).toContain('postal_code: 10002')
    expect(wrapper.find('[data-testid="callsheet-verification"]').text()).toBe('Corrected')

    await wrapper.find('[data-testid="callsheet-apply-suggestion"]').trigger('click')
    await settle()

    expect(requests(calls, 'POST', '/addresses/{address}/apply-suggestion')).toHaveLength(1)

    await expectAccessible(wrapper)
  })

  it('lists validation issues kept from an import', async () => {
    callsheet({ 'GET /addresses/{address}': { data: { ...address, validation_issues: [{ field: 'postal_code', code: 'invalid' }] } } })
    const wrapper = await mountPage()

    expect(wrapper.find('[data-testid="callsheet-validation-issues"]').text()).toContain('postal_code: invalid')

    await expectAccessible(wrapper)
  })

  it('deletes after a confirmation and returns to the contact', async () => {
    const calls = callsheet({ 'DELETE /addresses/{address}': reply(204) })
    const wrapper = await mountPage()

    await wrapper.find('[data-testid="callsheet-delete-address"]').trigger('click')
    await settle()

    expect(requests(calls, 'DELETE', '/addresses/{address}')).toHaveLength(1)
    expect(useRouter().currentRoute.value.path).toBe(`/callsheet/contacts/${CONTACT_ID}`)

    await expectAccessible(wrapper)
  })
})
