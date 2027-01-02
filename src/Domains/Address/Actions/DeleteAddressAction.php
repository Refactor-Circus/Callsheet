<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Actions;

use RefactorCircus\Callsheet\Domains\Address\Events\AddressDeletedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressDeletingActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressDeletingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Services\DefaultsPointingAt;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class DeleteAddressAction extends Action
{
    public function __construct(private readonly DefaultsPointingAt $defaults) {}

    /**
     * Delete an address. Every default pointing at it is cleared first,
     * holder by holder, each with its own DefaultAddressCleared event; the
     * foreign key's cascade is only a backstop.
     */
    protected function handle(AddressModel $address): void
    {
        AddressDeletingActionEvent::dispatch($address);

        try {
            Tables::db()->transaction(function () use ($address): void {
                $this->defaults->clear([$address->id]);

                $address->delete();
            });
        } catch (Throwable $exception) {
            AddressDeletingFailedActionEvent::dispatch($exception, $address);

            throw $exception;
        }

        AddressDeletedActionEvent::dispatch($address, $address->contact_id);
    }
}
