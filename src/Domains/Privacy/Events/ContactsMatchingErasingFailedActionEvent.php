<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `EraseContactsMatchingAction` threw after it announced
 * `ContactsMatchingErasingActionEvent`. Carries what that event does, plus
 * the exception, which still reaches the caller.
 */
final class ContactsMatchingErasingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    /**
     * @param  array<int, string>  $books
     */
    public function __construct(
        public Throwable $exception,
        public array $books,
    ) {}
}
