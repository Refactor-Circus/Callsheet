import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import ContactPage from '../src/pages/contacts/[contact].vue'
import { chooseOption, clearAtriumData, expectAccessible, findInput, mockAtriumApi, mockPackageApi, mountIntegration, reply, resetPackageApis, settle, type PackageCall, type PackageRoutes, useRouter } from '@refactor-circus/atrium/testing'
import { ADDRESS_ID, CONTACT_ID, OTHER_ID, POINT_ID, address, contact, duplicate, point, requests, screenPayload } from './data'

/*
 * `callsheet.contact` (AC 17, 18, 19, 20): one contact from `contacts.show`,
 * its edit form and delete; its addresses as postal labels with
 * verification and attention badges and the default per purpose; its
 * contact points as the API answers them (masked included) with add and
 * remove; and its possible duplicates with merge.
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>()
}))

mockAtriumApi(api)

const options = { address_purposes: ['shipping', 'billing', 'returns'], contact_point_purposes: ['work', 'home'] }

function callsheet(routes: PackageRoutes<'callsheet'> = {}): PackageCall[] {
  return mockPackageApi('callsheet', {
    'GET /contacts/duplicates': { data: [duplicate] },
    'GET /contacts/{contact}': { data: contact },
    ...routes
  })
}

async function mountPage(): Promise<VueWrapper> {
  const wrapper = await mountIntegration(ContactPage, 'callsheet', { route: { path: `/callsheet/contacts/${CONTACT_ID}` } })
  await settle()

  return wrapper as unknown as VueWrapper
}

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockResolvedValue({ data: screenPayload('callsheet.contact', 'detail', '/callsheet/contacts/:contact', CONTACT_ID, options) })
  vi.spyOn(window, 'confirm').mockReturnValue(true)
})

afterEach(() => {
  resetPackageApis()
  vi.restoreAllMocks()
})

describe('loading', () => {
  it('loads the contact and its duplicates, and asks for the screen with the contact as its record', async () => {
    const calls = callsheet()
    const wrapper = await mountPage()

    expect(requests(calls, 'GET', '/contacts/{contact}')[0]!.path).toBe(`/contacts/${CONTACT_ID}`)
    expect(requests(calls, 'GET', '/contacts/duplicates')[0]!.query).toEqual({ contact_id: CONTACT_ID })
    expect(api).toHaveBeenCalledWith('/screens/callsheet.contact', { query: { record: CONTACT_ID, tab: undefined } })

    expect(wrapper.find('[data-testid="callsheet-contact-title"]').text()).toBe('Grace Hopper')
    expect(wrapper.find('[data-testid="callsheet-details"]').text()).toContain('Amazing Grace')

    await expectAccessible(wrapper)
  })

  it('says so when the contact does not exist', async () => {
    callsheet({ 'GET /contacts/{contact}': reply(404) })
    const wrapper = await mountPage()

    expect(wrapper.find('[data-testid="callsheet-not-found"]').exists()).toBe(true)

    await expectAccessible(wrapper)
  })
})

describe('editing and deleting', () => {
  it('saves the edited fields through contacts.update and reloads', async () => {
    const calls = callsheet({ 'PATCH /contacts/{contact}': { data: contact } })
    const wrapper = await mountPage()

    await wrapper.find('[data-testid="callsheet-edit-contact"]').trigger('click')
    await settle()
    expect(findInput(wrapper, 'callsheet-field-given_name').element.value).toBe('Grace')

    await findInput(wrapper, 'callsheet-field-job_title').setValue('Commodore')
    await wrapper.find('[data-testid="callsheet-contact-form"]').trigger('submit')
    await settle()

    expect(requests(calls, 'PATCH', '/contacts/{contact}')[0]!.body).toMatchObject({ job_title: 'Commodore', given_name: 'Grace', label: null })
    expect(requests(calls, 'GET', '/contacts/{contact}')).toHaveLength(2)
    expect(wrapper.find('[data-testid="callsheet-notice"]').text()).toContain('Contact saved.')

    await expectAccessible(wrapper)
  })

  it('deletes after a confirmation and returns to the list', async () => {
    const calls = callsheet({ 'DELETE /contacts/{contact}': reply(204) })
    const wrapper = await mountPage()

    await wrapper.find('[data-testid="callsheet-delete-contact"]').trigger('click')
    await settle()

    expect(window.confirm).toHaveBeenCalled()
    expect(requests(calls, 'DELETE', '/contacts/{contact}')).toHaveLength(1)
    expect(useRouter().currentRoute.value.path).toBe('/callsheet/contacts')

    await expectAccessible(wrapper)
  })

  it('deletes nothing when the confirmation is refused', async () => {
    vi.mocked(window.confirm).mockReturnValue(false)
    const calls = callsheet()
    const wrapper = await mountPage()

    await wrapper.find('[data-testid="callsheet-delete-contact"]').trigger('click')
    await settle()

    expect(requests(calls, 'DELETE', '/contacts/{contact}')).toHaveLength(0)

    await expectAccessible(wrapper)
  })

  it('shows the no-access notice when the change is refused', async () => {
    callsheet({ 'DELETE /contacts/{contact}': reply(403) })
    const wrapper = await mountPage()

    await wrapper.find('[data-testid="callsheet-delete-contact"]').trigger('click')
    await settle()

    expect(wrapper.find('[role="alert"]').text()).toContain('You may not make this change.')

    await expectAccessible(wrapper)
  })
})

describe('addresses and defaults', () => {
  it('shows each address as its postal label, with its verification in words', async () => {
    callsheet()
    const wrapper = await mountPage()

    const shown = wrapper.find('[data-testid="callsheet-address"]')
    expect(shown.find('[data-testid="callsheet-address-label"]').text()).toBe('1 MAIN STNEW YORK NY 10001UNITED STATES')
    expect(shown.find('[data-testid="callsheet-verification"]').text()).toBe('Not verified')
    expect(shown.find('[data-testid="callsheet-attention-badge"]').exists()).toBe(false)
    expect(wrapper.find('[data-testid="callsheet-add-address"]').attributes('href')).toBe(`/callsheet/contacts/${CONTACT_ID}/addresses/new`)

    await expectAccessible(wrapper)
  })

  it('marks an address that needs attention', async () => {
    callsheet({ 'GET /contacts/{contact}': { data: { ...contact, addresses: [{ ...address, verification: { ...address.verification, status: 'unverifiable' } }] } } })
    const wrapper = await mountPage()

    expect(wrapper.find('[data-testid="callsheet-attention-badge"]').text()).toBe('Needs attention')
    expect(wrapper.find('[data-testid="callsheet-verification"]').text()).toBe('Could not verify')

    await expectAccessible(wrapper)
  })

  it('makes an address the default for a purpose it carries, through defaults.update', async () => {
    const calls = callsheet({ 'PUT /defaults/{purpose}': { data: { purpose: 'shipping', holder_type: 'user', holder_id: '7', address_id: ADDRESS_ID, updated_at: '2026-12-02T10:00:00+00:00' } } })
    const wrapper = await mountPage()

    const make = wrapper.findAll('[data-testid="callsheet-make-default"]')
    expect(make.map(button => button.attributes('data-purpose'))).toEqual(['shipping'])

    await make[0]!.trigger('click')
    await settle()

    const sent = requests(calls, 'PUT', '/defaults/{purpose}')[0]!
    expect(sent.path).toBe('/defaults/shipping')
    expect(sent.body).toEqual({ address_id: ADDRESS_ID })
    expect(wrapper.find('[data-testid="callsheet-notice"]').text()).toContain('Default Shipping address set.')

    await expectAccessible(wrapper)
  })

  it('offers only the configured purposes an address carries, and clears a default', async () => {
    const calls = callsheet({
      'GET /contacts/{contact}': { data: { ...contact, addresses: [{ ...address, purposes: ['returns', 'billing', 'gifts'], is_default_for: ['billing'] }] } },
      'DELETE /defaults/{purpose}': reply(204)
    })
    const wrapper = await mountPage()

    expect(wrapper.findAll('[data-testid="callsheet-make-default"]').map(button => button.attributes('data-purpose'))).toEqual(['returns'])
    expect(wrapper.findAll('[data-testid="callsheet-clear-default"]').map(button => button.attributes('data-purpose'))).toEqual(['billing'])
    expect(wrapper.find('[data-testid="callsheet-default-badge"]').text()).toBe('Default for Billing')

    await wrapper.find('[data-testid="callsheet-clear-default"]').trigger('click')
    await settle()

    expect(requests(calls, 'DELETE', '/defaults/{purpose}')[0]!.path).toBe('/defaults/billing')

    await expectAccessible(wrapper)
  })
})

describe('contact points', () => {
  it('shows a masked value as the API answers it, marked masked, with who verified it', async () => {
    callsheet()
    const wrapper = await mountPage()

    const shown = wrapper.find('[data-testid="callsheet-point"]')
    expect(shown.find('[data-testid="callsheet-point-value"]').text()).toBe('m***@example.com')
    expect(shown.find('[data-testid="callsheet-point-masked"]').exists()).toBe(true)
    expect(shown.find('[data-testid="callsheet-point-verified"]').text()).toContain('Verified by link')

    await expectAccessible(wrapper)
  })

  it('adds a point through contacts.points.store, with the configured purposes offered', async () => {
    const calls = callsheet({ 'POST /contacts/{contact}/contact-points': reply(201, { data: point }) })
    const wrapper = await mountPage()

    await chooseOption(wrapper, 'callsheet-point-kind', 'handle')
    await findInput(wrapper, 'callsheet-point-value-input').setValue('@grace')
    await findInput(wrapper, 'callsheet-point-service').setValue('mastodon')
    await wrapper.find('[data-testid="callsheet-point-form"]').trigger('submit')
    await settle()

    expect(requests(calls, 'POST', '/contacts/{contact}/contact-points')[0]!.body).toEqual({
      kind: 'handle', value: '@grace', service: 'mastodon', label: null, purposes: [], primary: false
    })
    expect(wrapper.find('[data-testid="callsheet-point-purposes"]').text()).toContain('Work')
    expect(wrapper.find('[data-testid="callsheet-point-purposes"]').text()).toContain('Home')

    await expectAccessible(wrapper)
  })

  it('removes a point after a confirmation, its button named for the value', async () => {
    const calls = callsheet({ 'DELETE /contact-points/{point}': reply(204) })
    const wrapper = await mountPage()

    const remove = wrapper.find('[data-testid="callsheet-point-remove"]')
    expect(remove.attributes('aria-label')).toBe('Remove m***@example.com')

    await remove.trigger('click')
    await settle()

    expect(requests(calls, 'DELETE', '/contact-points/{point}')[0]!.path).toBe(`/contact-points/${POINT_ID}`)

    await expectAccessible(wrapper)
  })

  it('shows a 422 under its field', async () => {
    callsheet({ 'POST /contacts/{contact}/contact-points': reply(422, { message: 'Invalid.', errors: { value: ['Not a valid email address.'] } }) })
    const wrapper = await mountPage()

    await wrapper.find('[data-testid="callsheet-point-form"]').trigger('submit')
    await settle()

    expect(wrapper.find('[data-testid="callsheet-point-form"]').text()).toContain('Not a valid email address.')

    await expectAccessible(wrapper)
  })
})

describe('duplicates', () => {
  it('lists each candidate with its score and reasons, and merges it into this contact', async () => {
    const calls = callsheet({ 'POST /contacts/merge': { data: contact, meta: { id_map: { [OTHER_ID]: CONTACT_ID } } } })
    const wrapper = await mountPage()

    const listed = wrapper.find('[data-testid="callsheet-duplicate"]')
    expect(listed.text()).toContain('G. Hopper')
    expect(listed.text()).toContain('82% alike')
    expect(listed.text()).toContain('Same name')
    expect(listed.text()).toContain('Same email')
    expect(listed.find('a').attributes('href')).toBe(`/callsheet/contacts/${OTHER_ID}`)

    await listed.find('[data-testid="callsheet-merge"]').trigger('click')
    await settle()

    expect(requests(calls, 'POST', '/contacts/merge')[0]!.body).toEqual({ survivor_id: CONTACT_ID, merged_ids: [OTHER_ID] })
    expect(requests(calls, 'GET', '/contacts/{contact}')).toHaveLength(2)

    await expectAccessible(wrapper)
  })

  it('says so when none look alike', async () => {
    callsheet({ 'GET /contacts/duplicates': { data: [] } })
    const wrapper = await mountPage()

    expect(wrapper.find('[data-testid="callsheet-no-duplicates"]').exists()).toBe(true)

    await expectAccessible(wrapper)
  })
})
