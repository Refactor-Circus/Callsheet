<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * Contacts carrying a data subject's identifier are about to be erased from these books (the identifier is never carried).
 */
final class ContactsMatchingErasingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array<int, string>  $books
     */
    public function __construct(
        public array $books,
    ) {}
}
