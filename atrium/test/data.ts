import type { components } from '../../client/src/schema'
import type { AtriumIntegrationScreenData } from '@refactor-circus/atrium'
import type { PackageCall } from '@refactor-circus/atrium/testing'

/*
 * Callsheet payloads for the screen and widget suites, each typed with
 * `satisfies` against the `components` of Callsheet's generated schema.
 */

type Schemas = components['schemas']

export const CONTACT_ID = '01jcontact000000000000000001'
export const OTHER_ID = '01jcontact000000000000000002'
export const ADDRESS_ID = '01jaddress000000000000000001'
export const POINT_ID = '01jpoint00000000000000000001'

const at = '2026-12-01T10:00:00+00:00'

export const address = {
  id: ADDRESS_ID,
  contact_id: CONTACT_ID,
  country_code: 'US',
  administrative_area: 'NY',
  locality: 'NEW YORK',
  dependent_locality: null,
  postal_code: '10001',
  sorting_code: null,
  address_line1: '1 Main St',
  address_line2: null,
  address_line3: null,
  organization: null,
  recipient: null,
  locale: null,
  iso_3166_2: 'US-NY',
  is_residential: false,
  purposes: ['shipping'],
  label: 'Office',
  is_default_for: [],
  verification: { status: null, provider: null, verified_at: null, suggestion: null },
  geocode: { latitude: null, longitude: null, granularity: null },
  validation_issues: null,
  formatted: { single_line: '1 Main St, New York, NY 10001', lines: ['1 Main St', 'New York, NY 10001'], label: ['1 MAIN ST', 'NEW YORK NY 10001', 'UNITED STATES'] },
  created_at: at,
  updated_at: at
} satisfies Schemas['AddressResource']

export const onFile = {
  purpose: 'shipping',
  source: 'erp',
  address_id: null,
  v: 1,
  country_code: 'US',
  administrative_area: 'MA',
  locality: 'BOSTON',
  dependent_locality: null,
  postal_code: '02110',
  sorting_code: null,
  address_line1: '9 Erp Way',
  address_line2: null,
  address_line3: null,
  organization: null,
  recipient: null,
  locale: null,
  contact_name: 'Grace Hopper',
  phone: null,
  email: null,
  source_address_id: 'erp-17',
  formatted: { single_line: '9 Erp Way, Boston, MA 02110', lines: ['9 Erp Way', 'Boston, MA 02110'], label: ['9 ERP WAY', 'BOSTON MA 02110'] },
  issues: []
} satisfies Schemas['ResolvedAddressResource']

export const point = {
  id: POINT_ID,
  contact_id: CONTACT_ID,
  kind: 'email',
  value: 'm***@example.com',
  display: 'm***@example.com',
  masked: true,
  country_code: null,
  number_type: null,
  sms_capable: false,
  extension: null,
  service: null,
  purposes: ['work'],
  label: null,
  is_primary: true,
  is_valid: true,
  verification: { verified_at: '2026-12-02T10:00:00+00:00', source: 'link' },
  created_at: at,
  updated_at: at
} satisfies Schemas['ContactPointResource']

export const contact = {
  id: CONTACT_ID,
  kind: 'person',
  display_name: 'Grace Hopper',
  full_name: 'Grace Hopper',
  honorific_prefix: null,
  given_name: 'Grace',
  additional_name: null,
  family_name: 'Hopper',
  honorific_suffix: null,
  nickname: 'Amazing Grace',
  organization: 'Navy',
  organization_unit: null,
  job_title: 'Rear admiral',
  label: null,
  owner_type: 'user',
  owner_id: '7',
  scope_type: null,
  scope_id: null,
  is_self: false,
  is_shared: false,
  external_source: null,
  external_id: null,
  last_used_at: null,
  created_at: at,
  updated_at: at,
  addresses: [address],
  contact_points: [point]
} satisfies Schemas['ContactResource']

export const organization = {
  ...contact,
  id: OTHER_ID,
  kind: 'organization',
  display_name: 'Acme',
  full_name: 'Acme',
  given_name: null,
  family_name: null,
  nickname: null,
  organization: 'Acme',
  job_title: null,
  scope_type: 'team',
  scope_id: '3',
  is_shared: true,
  addresses: [],
  contact_points: []
} satisfies Schemas['ContactResource']

export const duplicate = {
  contact_id: CONTACT_ID,
  duplicate_id: OTHER_ID,
  display_name: 'G. Hopper',
  score: 0.82,
  reasons: ['name', 'email']
} satisfies Schemas['DuplicateCandidateResource']

export const countries = [
  { code: 'JP', name: 'Japan' },
  { code: 'US', name: 'United States' }
] satisfies Schemas['CountryResource'][]

export const usFormat = {
  country_code: 'US',
  country_name: 'United States',
  used_fields: ['address_line1', 'address_line2', 'address_line3', 'locality', 'administrative_area', 'postal_code'],
  required_fields: ['address_line1', 'locality', 'administrative_area', 'postal_code'],
  uppercase_fields: ['locality', 'administrative_area'],
  labels: { administrative_area: 'State', locality: 'City', postal_code: 'ZIP code', address_line1: 'address line 1', address_line2: 'address line 2', address_line3: 'address line 3' },
  postal_code_pattern: '(\\d{5})(?:[ \\-](\\d{4}))?',
  postal_code_example: '95014',
  postal_code_prefix: null,
  subdivision_fields: ['administrative_area'],
  subdivisions: [
    { code: 'NY', name: 'New York', iso_3166_2: 'US-NY', local_code: null, local_name: null, children: [] },
    { code: 'CA', name: 'California', iso_3166_2: 'US-CA', local_code: null, local_name: null, children: [] }
  ]
} satisfies Schemas['AddressFormatResource']

export const jpFormat = {
  ...usFormat,
  country_code: 'JP',
  country_name: 'Japan',
  required_fields: ['address_line1', 'administrative_area', 'postal_code'],
  labels: { administrative_area: 'Prefecture', locality: 'City', postal_code: 'Postal code', address_line1: 'address line 1', address_line2: 'address line 2', address_line3: 'address line 3' },
  postal_code_example: null,
  subdivisions: [
    { code: '13', name: 'Tokyo', iso_3166_2: 'JP-13', local_code: null, local_name: null, children: [] }
  ]
} satisfies Schemas['AddressFormatResource']

export const stats = {
  contacts: 12,
  addresses: 9,
  contact_points: 20,
  shared_contacts: 3,
  addresses_by_country: { US: 9 },
  addresses_by_verification: { none: 7, unverifiable: 2 },
  contact_points_by_kind: { email: 12, phone: 8 },
  contacts_by_scope: [
    { scope_type: null, scope_id: null, count: 9 },
    { scope_type: 'team', scope_id: '3', count: 3 }
  ],
  recent_contacts: [
    { id: CONTACT_ID, display_name: 'Grace Hopper', kind: 'person', updated_at: at }
  ],
  addresses_needing_attention: 2,
  attention_addresses: [
    { id: ADDRESS_ID, contact_id: CONTACT_ID, contact_name: 'Grace Hopper', country_code: 'US', reasons: ['validation_issues', 'unverifiable'] }
  ]
} satisfies Schemas['StatsResource']

/** A length-aware page, as `contacts.index` and `addresses.index` answer. */
export function page<T, M extends object = Record<never, never>>(data: T[], total = data.length, extra: M = {} as M) {
  return {
    data,
    links: { first: null, last: null, prev: null, next: null },
    meta: { current_page: 1, from: data.length > 0 ? 1 : null, last_page: Math.max(1, Math.ceil(total / 25)), path: '/', per_page: 25, to: data.length, total, links: [], ...extra }
  }
}

/** An `atrium.screens.show` payload with no extensions, carrying `options`. */
export function screenPayload(key: string, kind: 'list' | 'detail', path: string, record: string | null = null, options: Record<string, unknown> | null = null): AtriumIntegrationScreenData {
  return { key, kind, path, subject_type: null, record, open_tab: 'overview', tabs: [], sections: {}, rows: {}, ...(options ? { options } : {}) } as AtriumIntegrationScreenData
}

/** The calls `calls` holds for a method and a route template. */
export function requests(calls: readonly PackageCall[], method: string, route: string): PackageCall[] {
  return calls.filter(call => call.method === method && call.route === route)
}
