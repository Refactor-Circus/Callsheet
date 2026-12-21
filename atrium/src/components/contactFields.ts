import { callsheetBlankToNull, type CallsheetContact } from './callsheet'

/** The contact's own fields, as the forms edit them (blank as ''). */
export const CALLSHEET_CONTACT_FIELDS = [
  'full_name',
  'honorific_prefix',
  'given_name',
  'additional_name',
  'family_name',
  'honorific_suffix',
  'nickname',
  'organization',
  'organization_unit',
  'job_title',
  'label'
] as const

export type CallsheetContactField = typeof CALLSHEET_CONTACT_FIELDS[number]

export type CallsheetContactFieldsState = { kind: 'person' | 'organization' } & Record<CallsheetContactField, string>

/** A blank form, or one filled from a contact. */
export function contactFieldsState(contact: CallsheetContact | null = null): CallsheetContactFieldsState {
  const state = { kind: contact?.kind ?? 'person' } as CallsheetContactFieldsState

  for (const field of CALLSHEET_CONTACT_FIELDS) {
    state[field] = contact?.[field] ?? ''
  }

  return state
}

/** The form as the API takes it: every field, blank as null. */
export function contactFieldsBody(state: CallsheetContactFieldsState): { kind: 'person' | 'organization' } & Record<CallsheetContactField, string | null> {
  const body = { kind: state.kind } as { kind: 'person' | 'organization' } & Record<CallsheetContactField, string | null>

  for (const field of CALLSHEET_CONTACT_FIELDS) {
    body[field] = callsheetBlankToNull(state[field])
  }

  return body
}
