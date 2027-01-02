<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ImportContactData;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ImportContactAction` threw after it announced
 * `ContactImportingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ContactImportingFailedActionEvent implements ActionFailedEvent, UnauditedActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ImportContactData $data,
    ) {}
}
