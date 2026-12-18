import type { RouteRecordRaw } from 'vue-router'

/**
 * Callsheet's pages, added to Atrium's router before its first navigation.
 * Names follow Nuxt's file-based ones (`pages/{pkg}/contacts/[contact].vue`
 * -> `{pkg}-contacts-contact`), which the screen declarations name.
 */
export const routes: RouteRecordRaw[] = [
  { path: '/callsheet/addresses/:address', name: 'callsheet-addresses-address', component: () => import('./pages/addresses/[address].vue') },
  { path: '/callsheet/addresses', name: 'callsheet-addresses', component: () => import('./pages/addresses/index.vue') },
  { path: '/callsheet/contacts/new', name: 'callsheet-contacts-new', component: () => import('./pages/contacts/new.vue') },
  { path: '/callsheet/contacts/:contact/addresses/new', name: 'callsheet-contacts-contact-addresses-new', component: () => import('./pages/contacts/[contact]/addresses/new.vue') },
  { path: '/callsheet/contacts/:contact', name: 'callsheet-contacts-contact', component: () => import('./pages/contacts/[contact].vue') },
  { path: '/callsheet/contacts', name: 'callsheet-contacts', component: () => import('./pages/contacts/index.vue') },
  { path: '/callsheet/interchange', name: 'callsheet-interchange', component: () => import('./pages/interchange.vue') }
]
