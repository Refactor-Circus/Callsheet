<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Book\Data\SetDefaultAddressData;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * A holder's default address for a purpose is about to be set; `current` is the default it replaces.
 */
final class DefaultAddressSettingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ?DefaultAddressModel $current,
        public SetDefaultAddressData $data,
    ) {}
}
