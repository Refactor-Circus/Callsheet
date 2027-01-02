<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Contact\Data\CopyContactData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `CopyContactAction` threw after it announced `ContactCopyingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class ContactCopyingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ContactModel $source,
        public CopyContactData $data,
    ) {}
}
