<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Contact\Data\CopyContactData;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactCopiedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactCopyingActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactCopyingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class CopyContactAction extends Action
{
    /**
     * Copy a contact, with its addresses and contact points, into the
     * actor's own book or one of the actor's scopes. The copy is a new
     * record in a new book (D-004): verification, geocodes and recorded
     * contact-point verification stay behind.
     */
    protected function handle(?Authenticatable $user, ContactModel $source, CopyContactData $data): ContactModel
    {
        ContactCopyingActionEvent::dispatch($source, $data);

        try {
            $owner = $user instanceof Model ? $user
                : throw ValidationException::withMessages(['owner_type' => __('callsheet::validation.owner_required')]);

            $copy = Tables::db()->transaction(function () use ($owner, $source, $data): ContactModel {
                $copy = ContactModel::query()->create([
                    ...array_intersect_key($source->getAttributes(), array_flip([...ContactModel::NAME_FIELDS, 'kind', 'label', 'note'])),
                    'label' => $data->label ?? $source->label,
                    'owner_type' => $owner->getMorphClass(),
                    'owner_id' => Morphs::key($owner),
                    'scope_type' => $data->scope?->getMorphClass(),
                    'scope_id' => $data->scope === null ? null : Morphs::key($data->scope),
                ]);

                foreach ($source->addresses as $address) {
                    $copy->addresses()->create([
                        ...array_intersect_key($address->getAttributes(), array_flip([...AddressFieldsData::POSTAL_FIELDS, 'organization', 'recipient', 'locale', 'is_residential', 'label'])),
                        'purposes' => $address->purposeList(),
                    ]);
                }

                foreach ($source->contactPoints as $point) {
                    $copy->contactPoints()->create([
                        ...array_intersect_key($point->getAttributes(), array_flip(['kind', 'value', 'raw_value', 'comparison_key', 'is_valid', 'country_code', 'number_type', 'extension', 'service', 'label', 'is_primary'])),
                        'purposes' => $point->purposeList(),
                    ]);
                }

                return $copy;
            });
        } catch (Throwable $exception) {
            ContactCopyingFailedActionEvent::dispatch($exception, $source, $data);

            throw $exception;
        }

        ContactCopiedActionEvent::dispatch($copy, $source->id);

        return $copy;
    }
}
