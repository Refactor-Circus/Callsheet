<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Contact\Data\UpdateContactData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `UpdateContactAction` threw after it announced
 * `ContactUpdatingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ContactUpdatingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ContactModel $contact,
        public UpdateContactData $data,
    ) {}
}
