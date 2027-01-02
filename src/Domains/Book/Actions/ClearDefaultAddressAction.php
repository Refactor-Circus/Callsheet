<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Callsheet\Domains\Book\Data\ClearDefaultAddressData;
use RefactorCircus\Callsheet\Domains\Book\Events\DefaultAddressClearedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\DefaultAddressClearingActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\DefaultAddressClearingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Services\Holders;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ClearDefaultAddressAction extends Action
{
    public function __construct(private readonly Holders $holders) {}

    /**
     * Clear the holder's default for a purpose. Clearing one that is not
     * set does nothing and still succeeds.
     */
    protected function handle(?Authenticatable $user, ClearDefaultAddressData $data): void
    {
        $holder = $this->holders->resolve($user, $data->holder);
        $default = $this->holders->current($holder, $data->purpose);

        DefaultAddressClearingActionEvent::dispatch($default, $data);

        try {
            if ($default !== null) {
                Tables::db()->transaction(fn (): ?bool => $default->delete());
            }
        } catch (Throwable $exception) {
            DefaultAddressClearingFailedActionEvent::dispatch($exception, $default, $data);

            throw $exception;
        }

        DefaultAddressClearedActionEvent::dispatch($default, $data->purpose);
    }
}
