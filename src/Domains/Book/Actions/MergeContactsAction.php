<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Actions;

use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Data\MergeContactsData;
use RefactorCircus\Callsheet\Domains\Book\Data\MergedContactsData;
use RefactorCircus\Callsheet\Domains\Book\Events\ContactsMergedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\ContactsMergingActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\ContactsMergingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Services\DefaultsPointingAt;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\RecordContactPointVerificationAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\RecordContactPointVerificationData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class MergeContactsAction extends Action
{
    public function __construct(
        private readonly DefaultsPointingAt $defaults,
        private readonly RecordContactPointVerificationAction $verification,
    ) {}

    /**
     * Merge contacts of one book into a survivor (D-015). Addresses and
     * contact points move to it; identical ones collapse into the
     * survivor's (purposes unioned, a verified state winning); defaults are
     * repointed and the merged contacts deleted. The finished event's
     * `idMap` lets other packages repoint what they hold.
     */
    protected function handle(MergeContactsData $data): MergedContactsData
    {
        ContactsMergingActionEvent::dispatch($data);

        try {
            $survivor = ContactModel::query()->findOrFail($data->survivorId);
            $merged = ContactModel::query()->whereKey($data->mergedIds)->get();

            if ($merged->count() !== count($data->mergedIds)) {
                throw ValidationException::withMessages(['merged_ids' => __('callsheet::validation.contact_not_in_book')]);
            }

            if ($merged->contains(fn (ContactModel $contact): bool => $contact->bookKey() !== $survivor->bookKey())) {
                throw ValidationException::withMessages(['merged_ids' => __('callsheet::validation.not_same_book')]);
            }

            $idMap = Tables::db()->transaction(function () use ($survivor, $merged, $data): array {
                $idMap = [];
                $contacts = $merged->keyBy('id')->put($survivor->id, $survivor);

                foreach ($data->fields as $field => $from) {
                    $source = $contacts->get($from)
                        ?? throw ValidationException::withMessages(['fields.'.$field => __('callsheet::validation.contact_not_in_book')]);
                    $survivor->setAttribute($field, $source->getAttribute($field));
                }

                foreach ($merged as $contact) {
                    foreach ($contact->addresses as $address) {
                        $idMap[$address->id] = $this->moveAddress($address, $survivor);
                    }

                    foreach ($contact->contactPoints as $point) {
                        $idMap[$point->id] = $this->movePoint($point, $survivor);
                    }

                    $this->defaults->repoint(array_filter($idMap, static fn (string $to, string $from): bool => $to !== $from, ARRAY_FILTER_USE_BOTH));
                    $idMap[$contact->id] = $survivor->id;

                    $wasSelf = $contact->isSelf();
                    $contact->delete();

                    if ($wasSelf) {
                        $survivor->self_key = ContactModel::SELF;
                    }
                }

                $survivor->save();

                return $idMap;
            });

            $survivor->unsetRelations();
        } catch (Throwable $exception) {
            ContactsMergingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        ContactsMergedActionEvent::dispatch($survivor, $idMap);

        return new MergedContactsData($survivor, $idMap);
    }

    private function moveAddress(AddressModel $address, ContactModel $survivor): string
    {
        $twin = $survivor->addresses()->where('fingerprint', $address->fingerprint)->first();

        if ($twin === null) {
            $address->contact_id = $survivor->id;
            $address->save();

            return $address->id;
        }

        $twin->purposes = Purposes::union('addresses', $twin->purposeList(), $address->purposeList());

        if (($address->verification_status?->isVerified() ?? false) && ! ($twin->verification_status?->isVerified() ?? false)) {
            $twin->fill(array_intersect_key($address->getAttributes(), array_flip(AddressModel::VERIFICATION_COLUMNS)));
        }

        $twin->save();

        return $twin->id;
    }

    private function movePoint(ContactPointModel $point, ContactModel $survivor): string
    {
        $twin = $survivor->contactPoints()->where('kind', $point->kind)->where('comparison_key', $point->comparison_key)->first();

        if ($twin === null) {
            $point->contact_id = $survivor->id;
            $point->save();

            return $point->id;
        }

        $twin->purposes = Purposes::union('contact_points', $twin->purposeList(), $point->purposeList());
        $twin->save();

        if ($point->verified_at !== null && $twin->verified_at === null) {
            $this->verification->execute($twin, new RecordContactPointVerificationData($point->verified_at, $point->verification_source));
        }

        return $twin->id;
    }
}
