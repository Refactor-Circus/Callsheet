<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Actions\CreateAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Actions\FindDuplicateContactsAction;
use RefactorCircus\Callsheet\Domains\Book\Data\DuplicateCandidateData;
use RefactorCircus\Callsheet\Domains\Book\Data\FindDuplicateContactsData;
use RefactorCircus\Callsheet\Domains\Contact\Data\CreateContactData;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactCreatedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactCreatingActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactCreatingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\AddContactPointAction;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\NestedErrors;
use RefactorCircus\Callsheet\Support\Results;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class CreateContactAction extends Action
{
    public function __construct(
        private readonly CreateAddressAction $addresses,
        private readonly AddContactPointAction $points,
        private readonly FindDuplicateContactsAction $duplicates,
        private readonly Config $config,
    ) {}

    /**
     * Create a contact in the owner's book (the acting user unless the data
     * names one), optionally shared with a scope, with its first addresses
     * and contact points in one transaction. It always inserts (D-015):
     * with `duplicates.on_create: suggest`, up to five possible duplicates
     * in the same book come back on `possibleDuplicates`.
     */
    protected function handle(?Authenticatable $user, CreateContactData $data): ContactModel
    {
        ContactCreatingActionEvent::dispatch($data);

        try {
            $owner = $data->owner ?? ($user instanceof Model ? $user : null)
                ?? throw ValidationException::withMessages(['owner_type' => __('callsheet::validation.owner_required')]);

            $contact = Tables::db()->transaction(function () use ($owner, $data): ContactModel {
                $contact = ContactModel::query()->create([
                    ...$data->columns(),
                    'owner_type' => $owner->getMorphClass(),
                    'owner_id' => Morphs::key($owner),
                    'scope_type' => $data->scope?->getMorphClass(),
                    'scope_id' => $data->scope === null ? null : Morphs::key($data->scope),
                ]);

                foreach ($data->addresses as $index => $address) {
                    NestedErrors::under("addresses.{$index}.", fn () => $this->addresses->execute($contact, $address));
                }

                foreach ($data->contactPoints as $index => $point) {
                    NestedErrors::under("contact_points.{$index}.", fn () => $this->points->execute($contact, $point));
                }

                return $contact;
            });

            if ($this->config->get('callsheet.duplicates.on_create', 'suggest') === 'suggest') {
                $found = $this->duplicates->execute($user, new FindDuplicateContactsData(contact: $contact));
                $contact->possibleDuplicates = array_slice(Results::listOf($found, DuplicateCandidateData::class), 0, 5);
            }
        } catch (Throwable $exception) {
            ContactCreatingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        ContactCreatedActionEvent::dispatch($contact);

        return $contact;
    }
}
