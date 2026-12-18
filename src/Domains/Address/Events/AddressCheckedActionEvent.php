<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Address\Data\CheckAddressData;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;

/**
 * Address fields were checked against their country's rules.
 */
final class AddressCheckedActionEvent implements ActionFinishedEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public CheckAddressData $data,
        public bool $passes,
    ) {}
}
