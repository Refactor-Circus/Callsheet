<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Address\Data\ListAddressesData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ListAddressesAction` threw after it announced
 * `AddressesListingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class AddressesListingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ?Authenticatable $user,
        public ListAddressesData $data,
    ) {}
}
