import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import ContactsPage from '../src/pages/contacts/index.vue'
import NewContactPage from '../src/pages/contacts/new.vue'
import { chooseOption, clearAtriumData, expectAccessible, findInput, mockAtriumApi, mockPackageApi, mountIntegration, reply, resetPackageApis, selectItems, settle, tableRows, type PackageCall, type PackageRoutes, useRouter } from '@refactor-circus/atrium/testing'
import { UPagination } from '@refactor-circus/atrium/ui'
import { CONTACT_ID, contact, duplicate, organization, page, requests, screenPayload } from './data'

/*
 * `callsheet.contacts` and `callsheet.contact-new` (AC 15, 16): the list
 * from `contacts.index`, searched, filtered by kind and paged; and the form
 * creating a contact through `contacts.store`, with 422s on their fields and
 * possible duplicates listed before moving on.
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>()
}))

mockAtriumApi(api)

function callsheet(routes: PackageRoutes<'callsheet'> = {}): PackageCall[] {
  return mockPackageApi('callsheet', {
    'GET /contacts': page([contact, organization]),
    ...routes
  })
}

async function mountList(query: Record<string, string> = {}): Promise<VueWrapper> {
  const wrapper = await mountIntegration(ContactsPage, 'callsheet', { route: { path: '/callsheet/contacts', query } })
  await settle()

  return wrapper as unknown as VueWrapper
}

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockResolvedValue({ data: screenPayload('callsheet.contacts', 'list', '/callsheet/contacts') })
})

afterEach(async () => {
  resetPackageApis()
  vi.restoreAllMocks()
  await useRouter().replace({ query: {} })
})

describe('the contacts list', () => {
  it('loads contacts.index through the callsheet client and links each contact', async () => {
    const calls = callsheet()
    const wrapper = await mountList()

    expect(requests(calls, 'GET', '/contacts')[0]!.query).toEqual({ per_page: '25' })
    expect(api).toHaveBeenCalledWith('/screens/callsheet.contacts', { query: { record: undefined, tab: undefined } })

    const rows = tableRows(wrapper, 'callsheet-contacts-table')
    expect(rows).toHaveLength(2)
    expect(rows[0]!.text()).toContain('Grace Hopper')
    expect(rows[0]!.text()).toContain('Person')
    expect(rows[0]!.find('[data-testid="callsheet-contact-link"]').attributes('href')).toBe(`/callsheet/contacts/${CONTACT_ID}`)
    expect(rows[1]!.text()).toContain('Organization')
    expect(rows[1]!.find('[data-testid="callsheet-shared-badge"]').exists()).toBe(true)

    await expectAccessible(wrapper)
  })

  it('links to the new contact form and to import and export', async () => {
    callsheet()
    const wrapper = await mountList()

    expect(wrapper.find('[data-testid="callsheet-new-contact"]').attributes('href')).toBe('/callsheet/contacts/new')
    expect(wrapper.find('[data-testid="callsheet-interchange-link"]').attributes('href')).toBe('/callsheet/interchange')

    await expectAccessible(wrapper)
  })

  it('sends the search and kind as query parameters and keeps them in the page\'s query', async () => {
    const calls = callsheet()
    const wrapper = await mountList()

    expect(selectItems(wrapper, 'callsheet-filter-kind').map(item => item.label)).toEqual(['All kinds', 'Person', 'Organization'])

    await findInput(wrapper, 'callsheet-filter-q').setValue('grace')
    await chooseOption(wrapper, 'callsheet-filter-kind', 'person')
    await wrapper.find('[data-testid="callsheet-filters"]').trigger('submit')
    await settle()

    expect(requests(calls, 'GET', '/contacts').at(-1)!.query).toEqual({ per_page: '25', q: 'grace', kind: 'person' })
    expect(useRouter().currentRoute.value.query).toEqual({ q: 'grace', kind: 'person' })

    await expectAccessible(wrapper)
  })

  it('opens filtered from the page\'s query', async () => {
    const calls = callsheet()
    await mountList({ q: 'acme', kind: 'organization' })

    expect(requests(calls, 'GET', '/contacts')[0]!.query).toEqual({ per_page: '25', q: 'acme', kind: 'organization' })
  })

  it('pages when there are more contacts than fit', async () => {
    const calls = callsheet({ 'GET /contacts': page([contact], 60) })
    const wrapper = await mountList()

    const pagination = wrapper.findComponent(UPagination)
    expect(pagination.exists()).toBe(true)

    pagination.vm.$emit('update:page', 2)
    await settle()

    expect(requests(calls, 'GET', '/contacts').at(-1)!.query).toEqual({ per_page: '25', page: '2' })

    await expectAccessible(wrapper)
  })

  it('says so when nothing matches, and offers a retry when the load fails', async () => {
    callsheet({ 'GET /contacts': page([]) })
    expect((await mountList()).find('[data-testid="callsheet-no-contacts"]').exists()).toBe(true)

    resetPackageApis()
    callsheet({ 'GET /contacts': reply(500) })
    expect((await mountList()).find('[data-testid="callsheet-retry"]').exists()).toBe(true)
  })

  it('shows the no-access notice on a 403', async () => {
    callsheet({ 'GET /contacts': reply(403) })
    const wrapper = await mountList()

    expect(wrapper.find('[data-testid="callsheet-contacts-table"]').exists()).toBe(false)
    expect(wrapper.text()).toMatch(/access/i)

    await expectAccessible(wrapper)
  })
})

describe('the new contact form', () => {
  async function mountForm(): Promise<VueWrapper> {
    api.mockResolvedValue({ data: screenPayload('callsheet.contact-new', 'detail', '/callsheet/contacts/new') })
    const wrapper = await mountIntegration(NewContactPage, 'callsheet', { route: { path: '/callsheet/contacts/new' } })
    await settle()

    return wrapper as unknown as VueWrapper
  }

  it('creates the contact with every field, blank as null, and opens it', async () => {
    const calls = callsheet({ 'POST /contacts': reply(201, { data: { ...contact, addresses: undefined, contact_points: undefined } }) })
    const wrapper = await mountForm()

    await findInput(wrapper, 'callsheet-field-given_name').setValue('Grace')
    await findInput(wrapper, 'callsheet-field-family_name').setValue('Hopper ')
    await wrapper.find('[data-testid="callsheet-contact-form"]').trigger('submit')
    await settle()

    const body = requests(calls, 'POST', '/contacts')[0]!.body as Record<string, unknown>
    expect(body).toMatchObject({ kind: 'person', given_name: 'Grace', family_name: 'Hopper', full_name: null, organization: null })
    expect(useRouter().currentRoute.value.path).toBe(`/callsheet/contacts/${CONTACT_ID}`)

    await expectAccessible(wrapper)
  })

  it('lists possible duplicates before moving on', async () => {
    callsheet({ 'POST /contacts': reply(201, { data: { ...contact, possible_duplicates: [duplicate] } }) })
    const wrapper = await mountForm()

    await wrapper.find('[data-testid="callsheet-contact-form"]').trigger('submit')
    await settle()

    const listed = wrapper.findAll('[data-testid="callsheet-possible-duplicate"]')
    expect(listed).toHaveLength(1)
    expect(listed[0]!.text()).toContain('G. Hopper')
    expect(listed[0]!.text()).toContain('82% alike')
    expect(wrapper.find('[data-testid="callsheet-open-created"]').attributes('href')).toBe(`/callsheet/contacts/${CONTACT_ID}`)

    await expectAccessible(wrapper)
  })

  it('shows a 422 under its field', async () => {
    callsheet({ 'POST /contacts': reply(422, { message: 'Invalid.', errors: { full_name: ['A contact needs a name.'] } }) })
    const wrapper = await mountForm()

    await wrapper.find('[data-testid="callsheet-contact-form"]').trigger('submit')
    await settle()

    expect(wrapper.text()).toContain('A contact needs a name.')
    expect(wrapper.find('[data-testid="callsheet-created"]').exists()).toBe(false)

    await expectAccessible(wrapper)
  })

  it('labels every field', async () => {
    callsheet()
    const wrapper = await mountForm()

    for (const label of ['Kind', 'Full name', 'Given name', 'Family name', 'Organization', 'Job title']) {
      expect(wrapper.findAll('label').map(node => node.text())).toContain(label)
    }

    await expectAccessible(wrapper)
  })
})
