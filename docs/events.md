# Events

## Action events

Every action fires a pair, in the action's domain namespace (`RefactorCircus\Callsheet\Domains\{Domain}\Events`):

- `...ingActionEvent` (Keystone `ActionStartingEvent`) before it runs, with its input;
- `...edActionEvent` (Keystone `ActionFinishedEvent`) after its transaction commits, with the result.

| Domain | Pairs |
|---|---|
| Contact | `ContactCreating/Created`, `ContactUpdating/Updated`, `ContactDeleting/Deleted`, `ContactCopying/Copied`, `ContactsListing/Listed`, `ContactShowing/Shown`, `SelfContactShowing/Shown` |
| Address | `AddressCreating/Created`, `AddressUpdating/Updated`, `AddressDeleting/Deleted`, `AddressVerifying/Verified`, `AddressSuggestionApplying/Applied`, `AddressChecking/Checked`, `AddressFormatting/Formatted`, `AddressesListing/Listed`, `AddressShowing/Shown`, `CountriesListing/Listed`, `CountryShowing/Shown` |
| ContactPoint | `ContactPointAdding/Added`, `ContactPointUpdating/Updated`, `ContactPointRemoving/Removed`, `ContactPointVerificationRecording/Recorded`, `ContactPointsListing/Listed` |
| Book | `DefaultAddressSetting/Set`, `DefaultAddressClearing/Cleared`, `DefaultAddressesListing/Listed`, `AddressResolving/Resolved`, `ContactsLookingUp/LookedUp`, `AddressesLookingUp/LookedUp`, `DuplicateContactsFinding/Found`, `ContactsMerging/Merged`, `StatsShowing/Shown` |
| Interchange | `ContactImporting/Imported`, `VCardImporting/Imported`, `ContactsExporting/Exported` |
| Privacy | `SubjectDataExporting/Exported`, `OwnerDataErasing/Erased`, `ContactsMatchingErasing/Erased`, `ContactsPruning/Pruned` |

Reads (listing, showing, lookups, exports) implement Keystone's `ReadActionEvent`, and the per-row import events `UnauditedActionEvent`, so Keen does not record them. Privacy events carry ids and counts only.

Listen for `ContactsMergedActionEvent` (its `idMap` maps old contact, address and point ids to new) to repoint anything that stored a merged id, and for `AddressCreatedActionEvent` / `AddressUpdatedActionEvent` to react to address changes (Callsheet's own verification listener does).

## Model lifecycle events

Each model (`Contact`, `Address`, `ContactPoint`, `DefaultAddress`) fires one class per Eloquent hook, such as `ContactCreatingEvent`, `AddressSavedEvent` or `ContactPointDeletedEvent`.
