<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportContactsData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ExportContactsAction` threw after it announced
 * `ContactsExportingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ContactsExportingFailedActionEvent implements ActionFailedEvent, ReadActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ?Authenticatable $user,
        public ExportContactsData $data,
    ) {}
}
