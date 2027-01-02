<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolveAddressData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ResolveAddressAction` threw after it announced
 * `AddressResolvingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class AddressResolvingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ?Authenticatable $user,
        public ResolveAddressData $data,
    ) {}
}
