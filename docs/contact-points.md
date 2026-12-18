# Contact points

A contact point is a phone, an email, a URL or a handle on a contact, with purposes (`callsheet.purposes.contact_points`: home, work, mobile, fax, sms, main), a label and a primary flag.

## Normalisation

| Kind | Stored as | Compared by |
|---|---|---|
| phone | E.164 (`+16502530000`), with `country_code`, `number_type` and an extension | E.164 and extension |
| email | lower-cased, domain IDNA-encoded | the whole address |
| url | http(s) only, scheme and host lower-cased | the URL |
| handle | the handle and its `service` (`contact_points.handle.services`) | service and handle |

A phone written without its `+code` is read in the region given as `country`, else the region of the contact's first address, else `contact_points.phone.default_region`. `contact_points.phone.allowed_regions` limits the regions accepted. A phone that does not parse is a validation error on `value`; a lenient import keeps it raw with `is_valid: false`.

Adding a point the contact already has (same comparison key) returns the stored one. Changing a value to one the contact already has answers 422 `duplicate_point`.

## Primary

One point per contact, kind and purpose is primary: marking another primary demotes the old one.

## Masking

Resources answer `value` masked (`m***@example.com`, `+1 ••• ••• 0123`) with `masked: true` when the viewer may see the contact but not update it, such as a member reading a shared contact. URLs and handles are public by nature and not masked.

## Verification

Callsheet does not send codes. `RecordContactPointVerificationAction` is the only writer of `verified_at` and `verification_source`; a host calls it once its own flow (Guardian, a login confirmation) has proven the point. Changing a point's value clears its verification.
