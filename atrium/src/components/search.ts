import { integrationData, useAtriumIntegration } from '@refactor-circus/atrium'
import type { AtriumSearchResult } from '@refactor-circus/atrium'
import { callsheetContactPath, callsheetContactTitle } from './callsheet'

/**
 * The `callsheet` search source, run by ⌘K beside Atrium's own search:
 * `contacts.index` for `q`, capped at the shell's `search.per_source`, each
 * contact linking to its page, subtitled with its organization, else its
 * kind. Its results fall under the source's label
 * (`Contacts`).
 *
 * A failure rejects, so ⌘K drops this source and keeps the others.
 */
export async function searchCallsheetContacts(q: string, { limit }: { limit: number }): Promise<AtriumSearchResult[]> {
  const { client } = useAtriumIntegration('callsheet')

  if (!client) {
    return []
  }

  const page = integrationData(await client.GET('/contacts', { params: { query: { q, per_page: limit } } }))

  return page.data.slice(0, limit).map(contact => ({
    title: callsheetContactTitle(contact),
    subtitle: contact.organization?.trim() || contact.kind,
    icon: contact.kind === 'organization' ? 'i-lucide-building-2' : 'i-lucide-user',
    group: null,
    link: { path: callsheetContactPath(contact.id), external: false }
  }))
}
