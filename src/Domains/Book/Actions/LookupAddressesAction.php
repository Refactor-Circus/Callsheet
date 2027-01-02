<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Callsheet\Domains\Book\Data\LookupData;
use RefactorCircus\Callsheet\Domains\Book\Data\LookupRowData;
use RefactorCircus\Callsheet\Domains\Book\Events\AddressesLookedUpActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\AddressesLookingUpActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\AddressesLookingUpFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Services\Lookups;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class LookupAddressesAction extends Action
{
    public function __construct(private readonly Lookups $lookups) {}

    /**
     * One row per id, in the order sent, each id once.
     *
     * @return list<LookupRowData>
     */
    protected function handle(?Authenticatable $user, LookupData $data): array
    {
        AddressesLookingUpActionEvent::dispatch($user, $data);

        try {
            $rows = $this->lookups->addresses($user, $data->unique());
        } catch (Throwable $exception) {
            AddressesLookingUpFailedActionEvent::dispatch($exception, $user, $data);

            throw $exception;
        }

        AddressesLookedUpActionEvent::dispatch($user, $data);

        return $rows;
    }
}
