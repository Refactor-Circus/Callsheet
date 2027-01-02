<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Book\Data\MergeContactsData;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `MergeContactsAction` threw after it announced
 * `ContactsMergingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ContactsMergingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public MergeContactsData $data,
    ) {}
}
