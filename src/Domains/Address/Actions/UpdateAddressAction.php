<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\UpdateAddressData;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressUpdatedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressUpdatingActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressUpdatingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressFingerprint;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressValidator;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressVerification;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class UpdateAddressAction extends Action
{
    public function __construct(private readonly AddressValidator $validator) {}

    /**
     * Edit an address in place. A change to a fingerprinted field re-checks
     * the country's rules, recomputes the fingerprint and clears the
     * verification and geocode columns; colliding with a sibling address
     * answers 422 on `address` rather than merging.
     */
    protected function handle(AddressModel $address, UpdateAddressData $data): AddressModel
    {
        AddressUpdatingActionEvent::dispatch($address, $data);

        try {
            $before = AddressFingerprint::of($address->fields());
            $fields = $address->fields()->with($data->fieldChanges());
            $postalChanged = AddressFingerprint::of($fields) !== $before;

            if ($data->fieldChanges() !== []) {
                $fields = $this->validator->validate($fields);
                $postalChanged = AddressFingerprint::of($fields) !== $before;
            }

            if ($postalChanged && $this->collides($address, $fields)) {
                throw self::duplicate();
            }

            try {
                Tables::db()->transaction(function () use ($address, $data, $fields, $postalChanged): void {
                    $address->fill($fields->columns());

                    foreach (['purposes', 'label', 'is_residential'] as $column) {
                        if ($data->has($column)) {
                            $address->setAttribute($column, $data->toArray()[$column] ?? null);
                        }
                    }

                    if ($postalChanged) {
                        $address->fill(AddressVerification::cleared());
                    }

                    $address->save();
                });
            } catch (UniqueConstraintViolationException) {
                throw self::duplicate();
            }
        } catch (Throwable $exception) {
            AddressUpdatingFailedActionEvent::dispatch($exception, $address, $data);

            throw $exception;
        }

        AddressUpdatedActionEvent::dispatch($address, $address->contact_id, $postalChanged);

        return $address;
    }

    private function collides(AddressModel $address, AddressFieldsData $fields): bool
    {
        return AddressModel::query()
            ->where('contact_id', $address->contact_id)
            ->whereKeyNot($address->getKey())
            ->where('fingerprint', AddressFingerprint::of($fields))
            ->exists();
    }

    private static function duplicate(): ValidationException
    {
        return ValidationException::withMessages(['address' => __('callsheet::validation.duplicate_address')]);
    }
}
