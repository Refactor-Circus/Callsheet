import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { searchCallsheetContacts } from '../src/components/search'
import type { AtriumSearchSource } from '@refactor-circus/atrium'
import { useAtrium, useAtriumSearch } from '@refactor-circus/atrium'
import { integrationEntry, integrationShell, mockAtriumApi, mockPackageApi, reply, resetPackageApis, useShell, withSetup } from '@refactor-circus/atrium/testing'
import { contact, organization, page, requests } from './data'

/*
 * The `callsheet` search source (AC 22): ⌘K asks `contacts.index` for `q`,
 * capped at the shell's `search.per_source`, and links each contact to
 * `/callsheet/contacts/:id`, under the source's label.
 */

const { api } = vi.hoisted(() => ({
  api: vi.fn<(path: string, options?: unknown) => Promise<unknown>>()
}))

mockAtriumApi(api)

const source: AtriumSearchSource = { key: 'callsheet', integration: 'callsheet', label: 'Contacts', icon: 'i-lucide-contact' }

beforeEach(async () => {
  api.mockReset()
  api.mockResolvedValue({ data: [] })

  await useShell(integrationShell([integrationEntry('callsheet')], { search: { min_length: 2, sources: [source], per_source: 2 } }))
})

afterEach(() => {
  resetPackageApis()
})

describe('the callsheet search source', () => {
  it('is registered under its key', async () => {
    const atrium = await withSetup(() => useAtrium())

    expect(atrium.searchSources.get('callsheet')).toBe(searchCallsheetContacts)
  })

  it('asks contacts.index for q, capped at search.per_source, and links each contact to its page', async () => {
    const calls = mockPackageApi('callsheet', { 'GET /contacts': page([contact, organization, contact]) })

    const search = await withSetup(() => useAtriumSearch())
    await search.search('grace')

    expect(requests(calls, 'GET', '/contacts').map(call => call.query)).toEqual([{ q: 'grace', per_page: '2' }])

    const results = search.results.value
    expect(results).toHaveLength(2)
    expect(results[0]).toEqual({
      title: 'Grace Hopper',
      subtitle: 'Navy',
      icon: 'i-lucide-user',
      group: 'Contacts',
      link: { path: `/callsheet/contacts/${contact.id}`, external: false }
    })
    expect(results[1]).toMatchObject({ title: 'Acme', subtitle: 'Acme', icon: 'i-lucide-building-2' })
  })

  it('subtitles a contact with no organization with its kind', async () => {
    mockPackageApi('callsheet', { 'GET /contacts': page([{ ...contact, organization: null }]) })

    const search = await withSetup(() => useAtriumSearch())
    await search.search('grace')

    expect(search.results.value[0]).toMatchObject({ subtitle: 'person' })
  })

  it('is dropped without failing the search when Callsheet answers 403', async () => {
    mockPackageApi('callsheet', { 'GET /contacts': reply(403) })

    const search = await withSetup(() => useAtriumSearch())
    await search.search('grace')

    expect(search.results.value).toEqual([])
  })

  it('asks nothing while Callsheet is not active', async () => {
    await useShell(integrationShell([integrationEntry('callsheet', { active: false })], { search: { min_length: 2, sources: [source], per_source: 2 } }))
    const calls = mockPackageApi('callsheet', { 'GET /contacts': page([contact]) })

    const search = await withSetup(() => useAtriumSearch())
    await search.search('grace')

    expect(calls).toEqual([])
  })
})
