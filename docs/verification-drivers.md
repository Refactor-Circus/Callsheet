# Address verification drivers

Validation (country rules) is built in. Verification (does this address exist, where is it) belongs to a provider: Callsheet ships only the null driver and leaves the choice, and the contract with the provider, to you.

## The contract

```php
use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressVerifier;

final class MyVerifier implements AddressVerifier
{
    public function verify(AddressFieldsData $address, ?string $locale = null): AddressVerificationData
    {
        // call the provider, enforcing callsheet.verification.timeout_seconds
    }

    public function name(): string
    {
        return 'my-provider';
    }
}
```

`AddressVerificationData` carries the `status` (`verified`, `corrected`, `partial`, `unverifiable`, `error`), the provider, a reference, a suggested correction (an `AddressFieldsData`), a geocode and its granularity, whether it is residential, messages, and an optional `retainUntil`.

Set it in config:

```php
'verification' => [
    'driver' => MyVerifier::class,
    'mode' => 'after_commit', // or 'inline', or 'off'
    'queue' => null,
    'timeout_seconds' => 3,
],
```

## Behaviour

- **Advisory:** a result never blocks or changes a write. A suggestion is stored; only `ApplyAddressSuggestionAction` adopts it.
- **Provenance:** results are stored with the driver's `name()`, the reference and `verified_at`; changing a postal field clears them.
- **Failure:** an exception from the driver is logged and stored as `error`; the write stands.
- **Timeouts:** the driver enforces the budget (an HTTP client timeout); Callsheet does not interrupt it.
- **On demand:** `POST /addresses/{address}/verify` verifies now in any mode, and answers 409 with no driver set.

## Provider terms

Many providers restrict storing their results (geocodes especially) or require deleting them after a period. Return `retainUntil` for those: `php artisan callsheet:prune` clears results past it. Check the terms before caching anything else.

## Testing

`Testing\FakeAddressVerifier::install()->returns(...)` binds a fake that answers the results given and records its calls.
