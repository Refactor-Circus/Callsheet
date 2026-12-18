<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\UpdateContactPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * A contact point is about to be edited.
 */
final class ContactPointUpdatingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ContactPointModel $point,
        public UpdateContactPointData $data,
    ) {}
}
