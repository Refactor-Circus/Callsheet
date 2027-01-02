<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Actions;

use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Book\Services\DefaultsPointingAt;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactDeletedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactDeletingActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactDeletingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class DeleteContactAction extends Action
{
    public function __construct(private readonly DefaultsPointingAt $defaults) {}

    /**
     * Delete a contact with its addresses and contact points, clearing the
     * defaults pointing at its addresses first. The self card stays: it
     * goes only with the owner's data (EraseOwnerDataAction).
     */
    protected function handle(ContactModel $contact): void
    {
        ContactDeletingActionEvent::dispatch($contact);

        try {
            if ($contact->isSelf()) {
                throw ValidationException::withMessages(['contact' => __('callsheet::validation.self_delete')]);
            }

            Tables::db()->transaction(function () use ($contact): void {
                /** @var list<string> $addresses */
                $addresses = $contact->addresses()->pluck('id')->all();

                $this->defaults->clear($addresses);

                $contact->delete();
            });
        } catch (Throwable $exception) {
            ContactDeletingFailedActionEvent::dispatch($exception, $contact);

            throw $exception;
        }

        ContactDeletedActionEvent::dispatch($contact);
    }
}
