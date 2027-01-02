<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\CreateAddressData;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressCreatedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressCreatingActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressCreatingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressFingerprint;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressValidator;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Keystone\Data\Missing;
use Throwable;

final class CreateAddressAction extends Action
{
    public function __construct(private readonly AddressValidator $validator) {}

    /**
     * Add an address to a contact (D-008). The fields are checked against
     * the country's rules first. An address with the same fingerprint on
     * the same contact is returned instead, its purposes unioned and its
     * label, recipient and organization changed only when sent; a racing
     * insert of the same address is caught and read back the same way.
     */
    protected function handle(ContactModel $contact, CreateAddressData $data): AddressModel
    {
        AddressCreatingActionEvent::dispatch($contact, $data);

        try {
            $fields = $this->validator->validate($this->fields($data));

            [$address, $existing] = $this->perform($contact, $fields, $data);
        } catch (Throwable $exception) {
            AddressCreatingFailedActionEvent::dispatch($exception, $contact, $data);

            throw $exception;
        }

        AddressCreatedActionEvent::dispatch($address, $contact->id, $existing);

        return $address;
    }

    /**
     * @return array{0: AddressModel, 1: bool}
     */
    private function perform(ContactModel $contact, AddressFieldsData $fields, CreateAddressData $data): array
    {
        $fingerprint = AddressFingerprint::of($fields);

        try {
            return Tables::db()->transaction(function () use ($contact, $fields, $data, $fingerprint): array {
                $existing = $this->find($contact, $fingerprint);

                if ($existing !== null) {
                    return [$this->merge($existing, $data), true];
                }

                return [$contact->addresses()->create([
                    ...$fields->columns(),
                    'purposes' => $data->purposes,
                    'label' => $data->label instanceof Missing ? null : $data->label,
                    'is_residential' => $data->isResidential instanceof Missing ? null : $data->isResidential,
                ]), false];
            });
        } catch (UniqueConstraintViolationException $exception) {
            $existing = $this->find($contact, $fingerprint) ?? throw $exception;

            return [Tables::db()->transaction(fn (): AddressModel => $this->merge($existing, $data)), true];
        }
    }

    private function find(ContactModel $contact, string $fingerprint): ?AddressModel
    {
        return $contact->addresses()->where('fingerprint', $fingerprint)->first();
    }

    private function merge(AddressModel $address, CreateAddressData $data): AddressModel
    {
        $address->purposes = Purposes::union('addresses', $address->purposeList(), $data->purposes);

        foreach (['label' => $data->label, 'recipient' => $data->recipient, 'organization' => $data->organization, 'is_residential' => $data->isResidential] as $column => $value) {
            if (! $value instanceof Missing) {
                $address->setAttribute($column, $value);
            }
        }

        $address->save();

        return $address;
    }

    private function fields(CreateAddressData $data): AddressFieldsData
    {
        $changes = [];

        foreach (['recipient' => $data->recipient, 'organization' => $data->organization] as $column => $value) {
            if (! $value instanceof Missing) {
                $changes[$column] = $value;
            }
        }

        return $data->fields->with($changes);
    }
}
