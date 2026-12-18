// Not ported (S-13, decided during build, pending owner review):
// - Editing a contact point in place: the contact screen adds and removes
//   points; `points.update` is in the API and the generated client, but a
//   change is made by removing and adding.
// - Copying a shared contact into the user's own book (`contacts.copy`): the
//   API and client carry it; no screen offers it yet.
// - Choosing per field which contact's value survives a merge (`fields` on
//   `contacts.merge`): the duplicates panel merges with the survivor's
//   values, as the API does when `fields` is left out.
// - Unmasking a contact point: values show as the API answers them, masked
//   unless the user may update the contact.

import CallsheetAddressesNeedingAttention from './components/CallsheetAddressesNeedingAttention.vue'
import CallsheetContactsByScope from './components/CallsheetContactsByScope.vue'
import CallsheetRecentChanges from './components/CallsheetRecentChanges.vue'
import { searchCallsheetContacts } from './components/search'
import './atrium.css'
import { defineAtriumModule, mergeAtriumMessages } from '@refactor-circus/atrium'
import callsheet_en from './locales/callsheet.en.json'
import { routes } from './routes'

/**
 * Callsheet (refactor-circus/callsheet): the address book. Its pages call
 * Callsheet's API through `useAtriumIntegration('callsheet')`; its three
 * widgets share one `stats.show` request per dashboard load; its search
 * source finds contacts in ⌘K. It declares no settings panel, extension or
 * live nav resolver.
 */
export const screens: Record<string, string> = {
  'callsheet.contacts': 'callsheet-contacts',
  'callsheet.contact-new': 'callsheet-contacts-new',
  'callsheet.contact': 'callsheet-contacts-contact',
  'callsheet.address-new': 'callsheet-contacts-contact-addresses-new',
  'callsheet.address': 'callsheet-addresses-address',
  'callsheet.addresses': 'callsheet-addresses',
  'callsheet.interchange': 'callsheet-interchange'
}

/**
 * Callsheet's Atrium module: everything above, registered while the
 * callsheet integration is active.
 */
export default defineAtriumModule({
  key: 'callsheet',
  routes,
  screens,
  widgets: {
    'callsheet.contacts-by-scope': CallsheetContactsByScope,
    'callsheet.recent-changes': CallsheetRecentChanges,
    'callsheet.addresses-needing-attention': CallsheetAddressesNeedingAttention
  },
  searchSources: {
    'callsheet': searchCallsheetContacts
  },
  messages: { en: mergeAtriumMessages(callsheet_en) }
})
