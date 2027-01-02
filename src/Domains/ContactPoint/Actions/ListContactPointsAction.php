<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Actions;

use Illuminate\Database\Eloquent\Collection;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointsListedActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointsListingActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointsListingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListContactPointsAction extends Action
{
    /**
     * A contact's points: by kind, primaries first, then oldest first.
     *
     * @return Collection<int, ContactPointModel>
     */
    protected function handle(ContactModel $contact): Collection
    {
        ContactPointsListingActionEvent::dispatch($contact);

        try {
            $points = $contact->contactPoints()
                ->orderBy('kind')
                ->orderByDesc('is_primary')
                ->orderBy('created_at')
                ->orderBy('id')
                ->get();
        } catch (Throwable $exception) {
            ContactPointsListingFailedActionEvent::dispatch($exception, $contact);

            throw $exception;
        }

        ContactPointsListedActionEvent::dispatch($contact);

        return $points;
    }
}
