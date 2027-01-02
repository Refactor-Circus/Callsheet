<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Actions;

use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Enums\VerificationStatus;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressSuggestionAppliedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressSuggestionApplyingActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressSuggestionApplyingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressFingerprint;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ApplyAddressSuggestionAction extends Action
{
    /**
     * Replace an address's postal fields with the verifier's stored
     * suggestion, the only path that changes the user's fields from a
     * verification. The address is then `verified` and the suggestion
     * cleared.
     */
    protected function handle(AddressModel $address): AddressModel
    {
        AddressSuggestionApplyingActionEvent::dispatch($address);

        try {
            $suggestion = $address->verification_suggestion;

            if (! is_array($suggestion) || $suggestion === []) {
                throw ValidationException::withMessages(['address' => __('callsheet::validation.no_suggestion')]);
            }

            $changes = array_intersect_key($suggestion, array_flip(AddressFieldsData::POSTAL_FIELDS));
            $fields = $address->fields()->with($changes);

            $collides = AddressModel::query()
                ->where('contact_id', $address->contact_id)
                ->whereKeyNot($address->getKey())
                ->where('fingerprint', AddressFingerprint::of($fields))
                ->exists();

            if ($collides) {
                throw ValidationException::withMessages(['address' => __('callsheet::validation.duplicate_address')]);
            }

            Tables::db()->transaction(fn (): bool => $address->fill([
                ...$fields->columns(),
                'verification_status' => VerificationStatus::Verified,
                'verification_suggestion' => null,
                'validation_issues' => null,
                'verified_at' => $address->verified_at ?? now(),
            ])->save());
        } catch (Throwable $exception) {
            AddressSuggestionApplyingFailedActionEvent::dispatch($exception, $address);

            throw $exception;
        }

        AddressSuggestionAppliedActionEvent::dispatch($address, $address->contact_id);

        return $address;
    }
}
