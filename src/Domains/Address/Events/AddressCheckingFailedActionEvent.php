<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Address\Data\CheckAddressData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `CheckAddressAction` threw after it announced
 * `AddressCheckingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class AddressCheckingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public CheckAddressData $data,
    ) {}
}
