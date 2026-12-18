<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Book\Data\MergeContactsData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * Contacts are about to be merged into a survivor.
 */
final class ContactsMergingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public MergeContactsData $data,
    ) {}
}
