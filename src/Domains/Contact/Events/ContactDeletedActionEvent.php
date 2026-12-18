<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * A contact was deleted with its addresses and contact points.
 */
final class ContactDeletedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ContactModel $contact,
    ) {}
}
