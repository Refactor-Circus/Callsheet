<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * A contact point was added, or an identical one already there took the new purposes (`existing`).
 */
final class ContactPointAddedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ContactPointModel $point,
        public string $contactId,
        public bool $existing,
    ) {}
}
