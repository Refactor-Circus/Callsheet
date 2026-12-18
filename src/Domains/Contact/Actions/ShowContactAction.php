<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RefactorCircus\Callsheet\Domains\Book\Services\DefaultsFor;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactShowingActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactShownActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Keystone\Actions\Action;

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

        $contact->load(['addresses' => fn (HasMany $query): HasMany => $query->orderBy('created_at')->orderBy('id'), 'contactPoints' => fn (HasMany $query): HasMany => $query->orderBy('kind')->orderByDesc('is_primary')->orderBy('created_at')]);
        $this->defaults->mark($user, $contact->addresses);

        ContactShownActionEvent::dispatch($contact);

        return $contact;
    }
}
