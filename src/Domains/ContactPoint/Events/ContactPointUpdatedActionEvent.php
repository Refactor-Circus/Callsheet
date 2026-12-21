<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * A contact point was edited; `valueChanged` says whether its value changed (and its verification was cleared).
 */
final class ContactPointUpdatedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ContactPointModel $point,
        public string $contactId,
        public bool $valueChanged,
    ) {}
}
