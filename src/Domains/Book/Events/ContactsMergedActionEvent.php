<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * Contacts were merged; `idMap` maps every merged contact, address and contact point id to the id it lives on as.
 */
final class ContactsMergedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    /**
     * @param  array<string, string>  $idMap
     */
    public function __construct(
        public ContactModel $survivor,
        public array $idMap,
    ) {}
}
