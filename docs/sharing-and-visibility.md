# Sharing and visibility

## Books

- An **owner book** holds the contacts an owner (usually a user) created. Only the owner sees it.
- A contact with a `scope_type` and `scope_id` is **shared** with that scope (a team, an organization). Members of the scope, as `AddressBookScopes::scopesFor($user)` answers them, see it.
- With `sharing.include_parent_scopes` on, a scope's parent scopes' shared contacts are visible too.

Abilities reach further: `callsheet.contacts.view` sees others' contacts in a scope, or everywhere when granted globally.

## Changing shared contacts

The owner may change and delete their contacts, shared or not. A member may read a shared contact; changing or deleting it answers 403 with `callsheet::authorization.copy_to_edit` ("copy it to your own address book") unless `sharing.members_can_edit` is on or they hold `callsheet.contacts.update` / `.delete`. `POST /contacts/{contact}/copy` copies it, with its addresses and contact points but without verification results, into the member's book or another scope they belong to.

## Not found, not forbidden

A contact, address or contact point in a book the user cannot see answers 404 on every route and tool, so ids do not leak. Bulk lookups answer `not_found` for them, and `forbidden` only for records the user can see but not use.

## Defaults

Defaults belong to a holder: the user, or a scope. Setting or clearing another holder's defaults needs `callsheet.defaults.manage`, or the `update` ability on the holder model in your own Gate. The address must be one the actor can see.

## Policies

`callsheet.policies` maps each model to its policy; extend or replace them. With `callsheet.authorization.enabled` off every call is allowed and lists are not filtered: use that only for trusted, single-tenant back offices.
