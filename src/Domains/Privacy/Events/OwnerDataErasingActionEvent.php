<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * An owner's address book data is about to be erased.
 */
final class OwnerDataErasingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $ownerType,
        public string $ownerId,
    ) {}
}
