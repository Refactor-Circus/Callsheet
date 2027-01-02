<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\RecordContactPointVerificationData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\UpdateContactPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointUpdatedActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointUpdatingActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointUpdatingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Services\ContactPointNormaliser;
use RefactorCircus\Callsheet\Domains\ContactPoint\Services\PrimaryPoints;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Keystone\Data\Missing;
use Throwable;

final class UpdateContactPointAction extends Action
{
    public function __construct(
        private readonly ContactPointNormaliser $normaliser,
        private readonly PrimaryPoints $primary,
        private readonly RecordContactPointVerificationAction $verification,
    ) {}

    /**
     * Edit a contact point. A new value is normalised again; when it
     * changes, the recorded verification is cleared (through
     * RecordContactPointVerificationAction, its only writer), and a value
     * the contact already has answers 422 on `value`.
     */
    protected function handle(ContactPointModel $point, UpdateContactPointData $data): ContactPointModel
    {
        ContactPointUpdatingActionEvent::dispatch($point, $data);

        try {
            $changes = [];

            if ($data->has('value') || $data->has('extension') || $data->has('service') || $data->has('country')) {
                $normalised = $this->normaliser->normalise(
                    $point->kind,
                    $data->value instanceof Missing ? (string) ($point->value ?? $point->raw_value) : $data->value,
                    $point->contact,
                    $data->country instanceof Missing ? $point->country_code : $data->country,
                    $data->extension instanceof Missing ? $point->extension : $data->extension,
                    $data->service instanceof Missing ? $point->service : $data->service,
                );
                $changes = $normalised->columns();
            }

            $valueChanged = isset($changes['comparison_key']) && $changes['comparison_key'] !== $point->comparison_key;

            try {
                Tables::db()->transaction(function () use ($point, $data, $changes, $valueChanged): void {
                    $point->fill($changes);

                    foreach (['purposes' => $data->purposes, 'label' => $data->label, 'is_primary' => $data->primary] as $column => $value) {
                        if (! $value instanceof Missing) {
                            $point->setAttribute($column, $value);
                        }
                    }

                    $point->save();

                    if ($point->is_primary) {
                        $this->primary->promote($point);
                    }

                    if ($valueChanged && $point->verified_at !== null) {
                        $this->verification->execute($point, RecordContactPointVerificationData::clear());
                    }
                });
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['value' => __('callsheet::validation.duplicate_point', ['kind' => $point->kind->value])]);
            }
        } catch (Throwable $exception) {
            ContactPointUpdatingFailedActionEvent::dispatch($exception, $point, $data);

            throw $exception;
        }

        ContactPointUpdatedActionEvent::dispatch($point, $point->contact_id, $valueChanged);

        return $point;
    }
}
