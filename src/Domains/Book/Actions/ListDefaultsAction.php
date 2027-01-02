<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use RefactorCircus\Callsheet\Domains\Book\Data\ListDefaultsData;
use RefactorCircus\Callsheet\Domains\Book\Events\DefaultAddressesListedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\DefaultAddressesListingActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\DefaultAddressesListingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Book\Services\Holders;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListDefaultsAction extends Action
{
    public function __construct(private readonly Holders $holders) {}

    /**
     * The holder's default address per purpose, with the addresses.
     *
     * @return Collection<int, DefaultAddressModel>
     */
    protected function handle(?Authenticatable $user, ListDefaultsData $data): Collection
    {
        DefaultAddressesListingActionEvent::dispatch($user, $data);

        try {
            $holder = $this->holders->resolve($user, $data->holder);
            $defaults = DefaultAddressModel::query()
                ->where('holder_type', $holder->getMorphClass())
                ->where('holder_id', Morphs::key($holder))
                ->with('address')
                ->orderBy('purpose')
                ->get();
        } catch (Throwable $exception) {
            DefaultAddressesListingFailedActionEvent::dispatch($exception, $user, $data);

            throw $exception;
        }

        DefaultAddressesListedActionEvent::dispatch($user, $data);

        return $defaults;
    }
}
