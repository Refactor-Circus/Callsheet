import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import type { VueWrapper } from '@vue/test-utils'
import InterchangePage from '../src/pages/interchange.vue'
import { clearAtriumData, expectAccessible, findInput, mockAtriumApi, mockPackageApi, mountIntegration, reply, resetPackageApis, settle, type PackageCall, type PackageRoutes } from '@refactor-circus/atrium/testing'
import { requests, screenPayload } from './data'
import { UFileUpload, URadioGroup } from '@refactor-circus/atrium/ui'

/*
 * `callsheet.interchange` (AC 20): export downloads `contacts.export` as a
 * file; import uploads a `.vcf` as multipart to `contacts.import` and
 * reports the counts and issues in a live region.
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: { query?: Record<string, unknown> }) => Promise<unknown>>()
}))

mockAtriumApi(api)

const imported = { created: 2, updated: 1, skipped: 0, dropped_properties: 3, ids: ['a', 'b', 'c'], issues: [{ card: 2, path: 'ADR', code: 'invalid', field: 'postal_code' }] }

function callsheet(routes: PackageRoutes<'callsheet'> = {}): PackageCall[] {
  return mockPackageApi('callsheet', {
    'GET /contacts/export': 'BEGIN:VCARD\r\nEND:VCARD\r\n',
    'POST /contacts/import': { data: imported },
    ...routes
  })
}

async function mountPage(): Promise<VueWrapper> {
  const wrapper = await mountIntegration(InterchangePage, 'callsheet', { route: { path: '/callsheet/interchange' } })
  await settle()

  return wrapper as unknown as VueWrapper
}

beforeEach(() => {
  clearAtriumData()
  api.mockReset()
  api.mockResolvedValue({ data: screenPayload('callsheet.interchange', 'detail', '/callsheet/interchange') })
  URL.createObjectURL = vi.fn(() => 'blob:contacts')
  URL.revokeObjectURL = vi.fn()
})

afterEach(() => {
  resetPackageApis()
  vi.restoreAllMocks()
})

describe('export', () => {
  it('downloads contacts.export as vCard by default, then as jCard matching a search, only the user\'s own', async () => {
    const click = vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(() => undefined)
    const calls = callsheet()
    const wrapper = await mountPage()

    await wrapper.find('[data-testid="callsheet-export"] form').trigger('submit')
    await settle()

    expect(requests(calls, 'GET', '/contacts/export')[0]!.query).toEqual({ format: 'vcard' })
    expect(URL.createObjectURL).toHaveBeenCalledTimes(1)
    expect(click).toHaveBeenCalledTimes(1)
    expect(wrapper.find('[data-testid="callsheet-notice"]').text()).toBe('Contacts exported.')

    wrapper.findComponent(URadioGroup).vm.$emit('update:modelValue', 'jcard')
    await findInput(wrapper, 'callsheet-export-q').setValue('acme')
    await wrapper.find('[data-testid="callsheet-export-own"]').trigger('click')
    await wrapper.find('[data-testid="callsheet-export"] form').trigger('submit')
    await settle()

    expect(requests(calls, 'GET', '/contacts/export').at(-1)!.query).toEqual({ format: 'jcard', q: 'acme', owner: 'me' })

    await expectAccessible(wrapper)
  })
})

describe('import', () => {
  it('uploads the chosen file as multipart and reports the counts and issues in a live region', async () => {
    const calls = callsheet()
    const wrapper = await mountPage()

    wrapper.findComponent(UFileUpload).vm.$emit('update:modelValue', new File(['BEGIN:VCARD\r\nEND:VCARD\r\n'], 'contacts.vcf', { type: 'text/vcard' }))
    await settle()
    await wrapper.find('[data-testid="callsheet-import"] form').trigger('submit')
    await settle()

    const sent = requests(calls, 'POST', '/contacts/import')[0]!
    expect(sent.headers.get('content-type')).toMatch(/^multipart\/form-data/)
    expect(String(sent.body)).toContain('filename="contacts.vcf"')

    const region = wrapper.find('[data-testid="callsheet-import-region"]')
    expect(region.attributes('role')).toBe('status')
    expect(region.find('[data-testid="callsheet-import-created"]').text()).toContain('2')
    expect(region.find('[data-testid="callsheet-import-dropped"]').text()).toContain('3')
    expect(region.find('[data-testid="callsheet-import-issues"]').text()).toBe('Card 2, ADR: invalid')

    await expectAccessible(wrapper)
  })

  it('shows a 422 on the file field', async () => {
    callsheet({ 'POST /contacts/import': reply(422, { message: 'Invalid.', errors: { file: ['The file must be a vCard.'] } }) })
    const wrapper = await mountPage()

    wrapper.findComponent(UFileUpload).vm.$emit('update:modelValue', new File(['x'], 'x.vcf'))
    await settle()
    await wrapper.find('[data-testid="callsheet-import"] form').trigger('submit')
    await settle()

    expect(wrapper.find('[data-testid="callsheet-import"]').text()).toContain('The file must be a vCard.')

    await expectAccessible(wrapper)
  })
})
