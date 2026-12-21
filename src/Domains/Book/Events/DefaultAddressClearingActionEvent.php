<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Book\Data\ClearDefaultAddressData;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * A holder's default address for a purpose is about to be cleared.
 */
final class DefaultAddressClearingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ?DefaultAddressModel $default,
        public ClearDefaultAddressData $data,
    ) {}
}
