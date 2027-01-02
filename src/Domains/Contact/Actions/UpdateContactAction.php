<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Actions;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Contact\Data\UpdateContactData;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactUpdatedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactUpdatingActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactUpdatingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Keystone\Data\Missing;
use Throwable;

final class UpdateContactAction extends Action
{
    /**
     * Edit a contact's fields, and share it with a scope or take it back.
     * A full name that was derived from the name parts follows them when
     * they change; one typed by hand stays.
     */
    protected function handle(ContactModel $contact, UpdateContactData $data): ContactModel
    {
        ContactUpdatingActionEvent::dispatch($contact, $data);

        try {
            Tables::db()->transaction(function () use ($contact, $data): void {
                $derived = $contact->full_name === $contact->derivedFullName();

                $contact->fill($data->columns());

                if ($derived && ! $data->has('full_name')) {
                    $contact->full_name = null;
                }

                if (! $data->scope instanceof Missing) {
                    $contact->scope_type = $data->scope?->getMorphClass();
                    $contact->scope_id = $data->scope instanceof Model ? Morphs::key($data->scope) : null;
                }

                $contact->save();
            });
        } catch (Throwable $exception) {
            ContactUpdatingFailedActionEvent::dispatch($exception, $contact, $data);

            throw $exception;
        }

        ContactUpdatedActionEvent::dispatch($contact);

        return $contact;
    }
}
