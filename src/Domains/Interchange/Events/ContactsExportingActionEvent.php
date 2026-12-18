<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportContactsData;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;

/**
 * Contacts are about to be exported as vCard or jCard.
 */
final class ContactsExportingActionEvent implements ActionStartingEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ?Authenticatable $user,
        public ExportContactsData $data,
    ) {}
}
