<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\AddContactPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\NormalisedPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointAddedActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointAddingActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointAddingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Services\ContactPointNormaliser;
use RefactorCircus\Callsheet\Domains\ContactPoint\Services\PrimaryPoints;
use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Keystone\Data\Missing;
use Throwable;

final class AddContactPointAction extends Action
{
    public function __construct(
        private readonly ContactPointNormaliser $normaliser,
        private readonly PrimaryPoints $primary,
    ) {}

    /**
     * Add a phone, email, URL or handle, normalised by kind. The same value
     * already on the contact is returned instead, its purposes unioned. A
     * value that does not normalise is a 422 on `value`; `lenient` (imports)
     * keeps an unparseable phone as raw input instead.
     */
    protected function handle(ContactModel $contact, AddContactPointData $data, bool $lenient = false): ContactPointModel
    {
        ContactPointAddingActionEvent::dispatch($contact, $data);

        try {
            $normalised = $this->normaliser->normalise($data->kind, $data->value, $contact, $data->country, $data->extension, $data->service, $lenient);

            [$point, $existing] = $this->perform($contact, $data, $normalised);
        } catch (Throwable $exception) {
            ContactPointAddingFailedActionEvent::dispatch($exception, $contact, $data);

            throw $exception;
        }

        ContactPointAddedActionEvent::dispatch($point, $contact->id, $existing);

        return $point;
    }

    /**
     * @return array{0: ContactPointModel, 1: bool}
     */
    private function perform(ContactModel $contact, AddContactPointData $data, NormalisedPointData $normalised): array
    {
        try {
            return Tables::db()->transaction(function () use ($contact, $data, $normalised): array {
                $existing = $this->find($contact, $data, $normalised);

                if ($existing !== null) {
                    return [$this->merge($existing, $data), true];
                }

                $point = $contact->contactPoints()->create([
                    'kind' => $data->kind,
                    ...$normalised->columns(),
                    'purposes' => $data->purposes,
                    'label' => $data->label instanceof Missing ? null : $data->label,
                    'is_primary' => $data->primary,
                ]);

                if ($data->primary) {
                    $this->primary->promote($point);
                }

                return [$point, false];
            });
        } catch (UniqueConstraintViolationException $exception) {
            $existing = $this->find($contact, $data, $normalised) ?? throw $exception;

            return [Tables::db()->transaction(fn (): ContactPointModel => $this->merge($existing, $data)), true];
        }
    }

    private function find(ContactModel $contact, AddContactPointData $data, NormalisedPointData $normalised): ?ContactPointModel
    {
        return $contact->contactPoints()
            ->where('kind', $data->kind)
            ->where('comparison_key', $normalised->comparisonKey)
            ->first();
    }

    private function merge(ContactPointModel $point, AddContactPointData $data): ContactPointModel
    {
        $point->purposes = Purposes::union('contact_points', $point->purposeList(), $data->purposes);

        if (! $data->label instanceof Missing) {
            $point->label = $data->label;
        }

        if ($data->primary) {
            $point->is_primary = true;
        }

        $point->save();

        if ($data->primary) {
            $this->primary->promote($point);
        }

        return $point;
    }
}
