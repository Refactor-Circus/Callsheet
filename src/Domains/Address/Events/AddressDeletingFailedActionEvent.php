<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `DeleteAddressAction` threw after it announced
 * `AddressDeletingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class AddressDeletingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public AddressModel $address,
    ) {}
}
