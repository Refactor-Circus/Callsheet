<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * A holder's default address for a purpose was cleared (null when none was set).
 */
final class DefaultAddressClearedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ?DefaultAddressModel $default,
        public string $purpose,
    ) {}
}
