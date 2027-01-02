<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\AddContactPointData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `AddContactPointAction` threw after it announced
 * `ContactPointAddingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ContactPointAddingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ContactModel $contact,
        public AddContactPointData $data,
    ) {}
}
