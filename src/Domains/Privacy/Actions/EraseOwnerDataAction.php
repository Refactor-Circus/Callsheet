<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Actions;

use Illuminate\Database\Eloquent\Builder;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Privacy\Data\EraseOwnerData;
use RefactorCircus\Callsheet\Domains\Privacy\Events\OwnerDataErasedActionEvent;
use RefactorCircus\Callsheet\Domains\Privacy\Events\OwnerDataErasingActionEvent;
use RefactorCircus\Callsheet\Domains\Privacy\Events\OwnerDataErasingFailedActionEvent;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class EraseOwnerDataAction extends Action
{
    /**
     * Erase everything an owner has in the address book (D-018), in one
     * transaction: their contacts (self card and shared ones included) with
     * addresses and contact points, the defaults they hold, and defaults
     * anyone holds on their addresses. PHP and Artisan only
     * (`callsheet:erase-owner`); a host calls it from account deletion.
     * The events carry only the owner's key and counts.
     *
     * @return array{contacts: int, defaults: int}
     */
    protected function handle(EraseOwnerData $data): array
    {
        OwnerDataErasingActionEvent::dispatch($data->ownerType, $data->ownerId);

        try {
            /** @var array{contacts: int, defaults: int} $counts */
            $counts = Tables::db()->transaction(function () use ($data): array {
                $contacts = ContactModel::query()->where('owner_type', $data->ownerType)->where('owner_id', $data->ownerId);
                $addresses = AddressModel::query()->whereIn('contact_id', (clone $contacts)->select('id'));

                $defaults = DefaultAddressModel::query()
                    ->where(fn (Builder $query): Builder => $query->where('holder_type', $data->ownerType)->where('holder_id', $data->ownerId))
                    ->orWhereIn('address_id', $addresses->select('id'))
                    ->delete();

                return ['contacts' => self::count((clone $contacts)->delete()), 'defaults' => self::count($defaults)];
            });
        } catch (Throwable $exception) {
            OwnerDataErasingFailedActionEvent::dispatch($exception, $data->ownerType, $data->ownerId);

            throw $exception;
        }

        OwnerDataErasedActionEvent::dispatch($data->ownerType, $data->ownerId, $counts['contacts'], $counts['defaults']);

        return $counts;
    }

    private static function count(mixed $deleted): int
    {
        return is_int($deleted) ? $deleted : 0;
    }
}
