<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ShowAddressAction` threw after it announced `AddressShowingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class AddressShowingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public AddressModel $address,
    ) {}
}
