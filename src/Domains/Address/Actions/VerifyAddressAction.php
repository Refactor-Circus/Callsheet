<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Actions;

use RefactorCircus\Callsheet\Domains\Address\Events\AddressVerifiedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressVerifyingActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressVerifyingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Exceptions\VerifierNotConfiguredException;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressVerification;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class VerifyAddressAction extends Action
{
    public function __construct(private readonly AddressVerification $verification) {}

    /**
     * Send an address to the configured verifier and store its answer:
     * status, provenance, the suggestion, geocode and retention. The user's
     * fields never change here (ApplyAddressSuggestionAction does that), and
     * a failing driver stores `error` rather than throwing (D-014).
     *
     * @throws VerifierNotConfiguredException while `verification.driver` is null
     */
    protected function handle(AddressModel $address): AddressModel
    {
        if (! $this->verification->enabled()) {
            throw VerifierNotConfiguredException::missing();
        }

        AddressVerifyingActionEvent::dispatch($address);

        try {
            $result = $this->verification->verify($address);

            Tables::db()->transaction(fn (): bool => $address->fill($this->verification->columns($result))->save());
        } catch (Throwable $exception) {
            AddressVerifyingFailedActionEvent::dispatch($exception, $address);

            throw $exception;
        }

        AddressVerifiedActionEvent::dispatch($address, $address->contact_id);

        return $address;
    }
}
