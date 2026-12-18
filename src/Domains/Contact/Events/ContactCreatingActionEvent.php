<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Contact\Data\CreateContactData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * A contact is about to be created.
 */
final class ContactCreatingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public CreateContactData $data,
    ) {}
}
