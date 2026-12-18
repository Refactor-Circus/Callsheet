import { CALLSHEET_ADDRESS_FIELDS, callsheetBlankToNull, type CallsheetAddress, type CallsheetAddressField, type CallsheetAddressFormat, type CallsheetSubdivision } from './callsheet'

/** The address form's state: the country, every field (blank as ''), purposes, label and residential flag. */
export interface CallsheetAddressState {
  country_code: string
  fields: Record<CallsheetAddressField, string>
  purposes: string[]
  label: string
  is_residential: boolean
}

/** A blank form for `country`, or one filled from an address. */
export function addressState(address: CallsheetAddress | null = null, country = ''): CallsheetAddressState {
  const fields = {} as Record<CallsheetAddressField, string>

  for (const field of CALLSHEET_ADDRESS_FIELDS) {
    fields[field] = address?.[field] ?? ''
  }

  return {
    country_code: address?.country_code ?? country,
    fields,
    purposes: [...(address?.purposes ?? [])],
    label: address?.label ?? '',
    is_residential: address?.is_residential ?? false
  }
}

/** The fields the country's format uses, in its order (none until it loads). */
export function shownFields(format: CallsheetAddressFormat | null): CallsheetAddressField[] {
  const known = new Set<string>(CALLSHEET_ADDRESS_FIELDS)

  return (format?.used_fields ?? []).filter((field): field is CallsheetAddressField => known.has(field))
}

/** A field's label as the format words it ("ZIP code", "Prefecture"), first letter capitalised. */
export function fieldLabel(format: CallsheetAddressFormat | null, field: string, fallback: string): string {
  const labels = (format?.labels ?? {}) as Record<string, unknown>
  const label = typeof labels[field] === 'string' && labels[field] !== '' ? labels[field] as string : fallback

  return label.charAt(0).toUpperCase() + label.slice(1)
}

/**
 * The subdivisions offered for `field`: the country's top level for the
 * first subdivision field, then the children of the subdivision chosen in
 * the field before it. Empty when the field takes free text.
 */
export function subdivisionsFor(format: CallsheetAddressFormat | null, state: CallsheetAddressState, field: string): CallsheetSubdivision[] {
  const order = format?.subdivision_fields ?? []
  const depth = order.indexOf(field)

  if (format === null || depth === -1) {
    return []
  }

  let level: CallsheetSubdivision[] = format.subdivisions

  for (const parent of order.slice(0, depth)) {
    const chosen = level.find(subdivision => subdivision.code === state.fields[parent as CallsheetAddressField])

    level = (chosen?.children ?? []) as CallsheetSubdivision[]
  }

  return level
}

/** The form as `contacts.addresses.store` and `addresses.update` take it: the format's fields, blank as null. */
export function addressBody(format: CallsheetAddressFormat | null, state: CallsheetAddressState) {
  const body: Record<string, unknown> = {
    country_code: state.country_code,
    purposes: state.purposes,
    label: callsheetBlankToNull(state.label),
    is_residential: state.is_residential
  }

  for (const field of CALLSHEET_ADDRESS_FIELDS) {
    // A field the country does not use is sent empty, so a changed country
    // never keeps a field the new format would reject.
    body[field] = format !== null && !format.used_fields.includes(field) ? null : callsheetBlankToNull(state.fields[field])
  }

  return body
}
