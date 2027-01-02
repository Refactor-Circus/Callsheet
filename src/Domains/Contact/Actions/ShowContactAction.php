<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RefactorCircus\Callsheet\Domains\Book\Services\DefaultsFor;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactShowingActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactShowingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactShownActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ShowContactAction extends Action
{
    public function __construct(private readonly DefaultsFor $defaults) {}

    /**
     * A contact with its addresses (marked with the user's defaults) and
     * contact points.
     */
    protected function handle(ContactModel $contact, ?Authenticatable $user = null): ContactModel
    {
        ContactShowingActionEvent::dispatch($contact);

        try {
            $contact->load(['addresses' => fn (HasMany $query): HasMany => $query->orderBy('created_at')->orderBy('id'), 'contactPoints' => fn (HasMany $query): HasMany => $query->orderBy('kind')->orderByDesc('is_primary')->orderBy('created_at')]);
            $this->defaults->mark($user, $contact->addresses);
        } catch (Throwable $exception) {
            ContactShowingFailedActionEvent::dispatch($exception, $contact);

            throw $exception;
        }

        ContactShownActionEvent::dispatch($contact);

        return $contact;
    }
}
