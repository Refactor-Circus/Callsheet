import { ref } from 'vue'
import type { components, operations } from '../../../client/src/schema'
import { AtriumIntegrationError, atriumStatus, useAtriumIntegration, type AtriumIntegrationClient } from '@refactor-circus/atrium'

/*
 * Shared pieces of Callsheet's screens and widgets: the payload types from
 * the package's generated `client/src/schema.d.ts`, the client, a runner for
 * changes, and the display rules (titles, paths, verification badges).
 */

type Schemas = components['schemas']

export type CallsheetClient = AtriumIntegrationClient<'callsheet'>
export type CallsheetContact = Schemas['ContactResource']
export type CallsheetAddress = Schemas['AddressResource']
export type CallsheetContactPoint = Schemas['ContactPointResource']
export type CallsheetCountry = Schemas['CountryResource']
export type CallsheetAddressFormat = Schemas['AddressFormatResource']
export type CallsheetSubdivision = Schemas['SubdivisionResource']
export type CallsheetDuplicate = Schemas['DuplicateCandidateResource']
export type CallsheetResolvedAddress = Schemas['ResolvedAddressResource']
export type CallsheetStats = Schemas['StatsResource']

/** `contacts.index`'s query parameters. */
export type CallsheetContactsQuery = NonNullable<operations['callsheet.contacts.index']['parameters']['query']>

/** `addresses.index`'s query parameters. */
export type CallsheetAddressesQuery = NonNullable<operations['callsheet.addresses.index']['parameters']['query']>

/** `contacts.store`'s body. */
export type CallsheetNewContact = Schemas['StoreContactRequest']

/** `contacts.addresses.store`'s body. */
export type CallsheetNewAddress = Schemas['StoreAddressRequest']

/** `contacts.points.store`'s body. */
export type CallsheetNewContactPoint = Schemas['StoreContactPointRequest']

/** `contacts.import`'s multipart body. */
export type CallsheetImportBody = Schemas['ImportVCardRequest']

/** What `contacts.import` answers. */
export type CallsheetImported = operations['callsheet.contacts.import']['responses'][200]['content']['application/json']['data']

/** The address fields a country's format may use, in Callsheet's names. */
export const CALLSHEET_ADDRESS_FIELDS = [
  'address_line1',
  'address_line2',
  'address_line3',
  'organization',
  'recipient',
  'dependent_locality',
  'locality',
  'administrative_area',
  'postal_code',
  'sorting_code'
] as const

export type CallsheetAddressField = typeof CALLSHEET_ADDRESS_FIELDS[number]

/** The contact-point kinds Callsheet stores. */
export const CALLSHEET_POINT_KINDS = ['phone', 'email', 'url', 'handle'] as const

/** A page of a resource, as `contacts.index` and `addresses.index` answer. */
export interface CallsheetPage<T> {
  data: T[]
  meta: { current_page: number, last_page: number, per_page: number, total: number }
}

/** How many rows a list screen asks for. */
export const CALLSHEET_PAGE_SIZE = 25

/**
 * The Callsheet client, signed by the app's auth adapter; null while the
 * integration is not active (the page then shows as unavailable).
 */
export function useCallsheet(): CallsheetClient | null {
  return useAtriumIntegration('callsheet').client
}

/** The layer path of a contact's page. */
export function callsheetContactPath(id: string): string {
  return `/callsheet/contacts/${encodeURIComponent(id)}`
}

/** The layer path of an address's page. */
export function callsheetAddressPath(id: string): string {
  return `/callsheet/addresses/${encodeURIComponent(id)}`
}

/** The layer path of the form adding an address to a contact. */
export function callsheetNewAddressPath(contactId: string): string {
  return `${callsheetContactPath(contactId)}/addresses/new`
}

/** A contact's name: its display name, or its id. */
export function callsheetContactTitle(contact: Pick<CallsheetContact, 'id' | 'display_name'>): string {
  return contact.display_name.trim() || contact.id
}

/** The line under a contact's name: organization and job title, else nothing. */
export function callsheetContactSubtitle(contact: Pick<CallsheetContact, 'organization' | 'job_title'>): string {
  return [contact.job_title, contact.organization].filter(part => typeof part === 'string' && part.trim() !== '').join(', ')
}

export type CallsheetBadgeColor = 'success' | 'info' | 'warning' | 'error' | 'neutral'

/**
 * The colour of an address's verification status. The badge always carries
 * the status as text too (WCAG 1.4.1), so colour is never the only signal.
 */
export function callsheetVerificationColor(status: string | null): CallsheetBadgeColor {
  switch (status) {
    case 'verified':
      return 'success'
    case 'corrected':
    case 'partial':
      return 'info'
    case 'unverifiable':
      return 'warning'
    case 'error':
      return 'error'
    default:
      return 'neutral'
  }
}

/** The locale key naming a verification status (`none` while unverified). */
export function callsheetVerificationKey(status: string | null): string {
  return `callsheet.verification.${status ?? 'none'}`
}

/** Whether an address was kept with problems a person should look at. */
export function callsheetNeedsAttention(address: Pick<CallsheetAddress, 'validation_issues' | 'verification'>): boolean {
  return (address.validation_issues?.length ?? 0) > 0 || address.verification.status === 'unverifiable'
}

/** The data of an `openapi-fetch` answer, or an `AtriumIntegrationError` carrying its status and body. */
export function callsheetData<T>(result: { data?: unknown, error?: unknown, response: Response }): T {
  if (!result.response.ok) {
    throw new AtriumIntegrationError(result.response.status, result.error)
  }

  return result.data as T
}

/**
 * A value the generated schema types too narrowly, sent as Callsheet
 * validates it (a `File` for an upload the schema types as a binary string).
 */
export function callsheetLoosely<T>(value: unknown): T {
  return value as T
}

/** A form's text, as the API takes it: trimmed, and null when blank. */
export function callsheetBlankToNull(value: string | null | undefined): string | null {
  const trimmed = (value ?? '').trim()

  return trimmed === '' ? null : trimmed
}

/**
 * Runs a change against Callsheet. A 422 fills `errors` (by field); a 403
 * sets `forbidden`; any other failure sets `message`, or `status` for the
 * caller to word (a 409 from verify). `run()` resolves whether the change
 * succeeded, so the screen reloads only then.
 */
export function useCallsheetAction() {
  const errors = ref<Record<string, string[]>>({})
  const message = ref<string | null>(null)
  const forbidden = ref(false)
  const busy = ref(false)
  const status = ref<number | null>(null)

  function reset(): void {
    errors.value = {}
    message.value = null
    forbidden.value = false
    status.value = null
  }

  async function run(action: () => Promise<unknown>): Promise<boolean> {
    busy.value = true
    reset()

    try {
      await action()
      return true
    } catch (error) {
      const code = atriumStatus(error)
      const body = (error instanceof AtriumIntegrationError ? error.body : null) as { message?: unknown, errors?: Record<string, string[]> } | null

      status.value = code

      if (code === 403) {
        forbidden.value = true
      } else if (code === 422 && body?.errors && Object.keys(body.errors).length > 0) {
        errors.value = body.errors
      } else {
        message.value = typeof body?.message === 'string' ? body.message : error instanceof Error ? error.message : String(error)
      }

      return false
    } finally {
      busy.value = false
    }
  }

  /** The first error of `field`, or of any of its entries (`purposes.0` for `purposes`). */
  function error(field: string): string | undefined {
    const exact = errors.value[field]?.[0]

    if (exact) {
      return exact
    }

    const nested = Object.entries(errors.value).find(([key]) => key.startsWith(`${field}.`))

    return nested?.[1]?.[0]
  }

  return { errors, message, forbidden, busy, status, run, error, reset }
}

/** A screen option that is a list of strings, else the fallback. */
export function callsheetStringsOption(options: Record<string, unknown> | null | undefined, key: string, fallback: readonly string[]): string[] {
  const value = options?.[key]

  return Array.isArray(value) && value.every(item => typeof item === 'string') ? [...value] : [...fallback]
}

/** The address purposes Callsheet ships with, used until the screen's options arrive. */
export const CALLSHEET_ADDRESS_PURPOSES = ['shipping', 'billing'] as const

/** The contact-point purposes Callsheet ships with. */
export const CALLSHEET_POINT_PURPOSES = ['home', 'work', 'mobile', 'fax', 'sms', 'main'] as const
