<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Actions;

use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointRemovedActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointRemovingActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;

final class RemoveContactPointAction extends Action
{
    /**
     * Remove a contact point from its contact.
     */
    protected function handle(ContactPointModel $point): void
    {
        ContactPointRemovingActionEvent::dispatch($point);

        Tables::db()->transaction(fn (): ?bool => $point->delete());

        ContactPointRemovedActionEvent::dispatch($point, $point->contact_id);
    }
}
