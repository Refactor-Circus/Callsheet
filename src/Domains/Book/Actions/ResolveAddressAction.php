<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressReadiness;
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressOnFileProvider;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolveAddressData;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolvedAddressData;
use RefactorCircus\Callsheet\Domains\Book\Events\AddressResolvedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\AddressResolvingActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\AddressResolvingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Services\Holders;
use RefactorCircus\Callsheet\Domains\Book\Services\Snapshots;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Access;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ResolveAddressAction extends Action
{
    public function __construct(
        private readonly Holders $holders,
        private readonly Snapshots $snapshots,
        private readonly AddressReadiness $readiness,
        private readonly AddressOnFileProvider $onFile,
    ) {}

    /**
     * The address to use for a purpose, trying in order: the explicit
     * address (which the user must be able to view), the holder's default
     * (a stale or hidden one falls through), the host's first address on
     * file, then nothing. The chosen contact's `last_used_at` is stamped,
     * which keeps it from retention pruning.
     *
     * @throws ValidationException on `{purpose}_address_id` for an explicit address outside the user's books
     */
    protected function handle(?Authenticatable $user, ResolveAddressData $data): ?ResolvedAddressData
    {
        AddressResolvingActionEvent::dispatch($user, $data);

        try {
            $resolved = $this->resolve($user, $data);

            if ($resolved?->address !== null) {
                $contactId = $resolved->address->contact_id;

                // Not an edit: `updated_at` and the contact's events stay put.
                Tables::db()->transaction(fn (): int => ContactModel::query()->whereKey($contactId)->toBase()->update(['last_used_at' => now()]));
            }
        } catch (Throwable $exception) {
            AddressResolvingFailedActionEvent::dispatch($exception, $user, $data);

            throw $exception;
        }

        AddressResolvedActionEvent::dispatch($user, $data, $resolved?->source);

        return $resolved;
    }

    private function resolve(?Authenticatable $user, ResolveAddressData $data): ?ResolvedAddressData
    {
        if ($data->addressId !== null) {
            $address = AddressModel::query()->find($data->addressId);

            if ($address === null || ! Access::can($user, 'view', $address)) {
                throw ValidationException::withMessages([$data->purpose.'_address_id' => __('callsheet::validation.address_not_in_book')]);
            }

            return $this->resolved($address, $data->purpose, 'explicit');
        }

        $holder = $data->holder ?? ($user instanceof Model ? $user : null);
        $default = $holder === null ? null : $this->holders->current($holder, $data->purpose);
        $address = $default?->address;

        if ($address !== null && Access::can($user, 'view', $address)) {
            return $this->resolved($address, $data->purpose, $holder instanceof Authenticatable ? 'owner' : 'scope');
        }

        return $user === null ? null : ($this->onFile->for($user, $data->purpose)[0] ?? null);
    }

    private function resolved(AddressModel $address, string $purpose, string $source): ResolvedAddressData
    {
        return new ResolvedAddressData(
            purpose: $purpose,
            source: $source,
            snapshot: $this->snapshots->of($address, $purpose),
            address: $address,
            issues: $this->readiness->issues($address, $purpose),
        );
    }
}
