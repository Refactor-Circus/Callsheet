<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Listeners;

use Illuminate\Contracts\Config\Repository as Config;
use RefactorCircus\Callsheet\Domains\Address\Actions\VerifyAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Enums\VerificationMode;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressCreatedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressUpdatedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Jobs\VerifyAddressJob;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressVerification;

/**
 * Verifies a new address, or one whose postal fields changed, as
 * `verification.mode` says: queued after commit, inline, or not at all.
 */
final class VerifyChangedAddress
{
    public function __construct(
        private readonly AddressVerification $verification,
        private readonly VerifyAddressAction $verify,
        private readonly Config $config,
    ) {}

    public function handle(AddressCreatedActionEvent|AddressUpdatedActionEvent $event): void
    {
        $changed = $event instanceof AddressCreatedActionEvent ? ! $event->existing : $event->postalChanged;

        if (! $changed) {
            return;
        }

        match ($this->verification->mode()) {
            VerificationMode::AfterCommit => $this->queue($event->address->id),
            VerificationMode::Inline => $this->verify->execute($event->address),
            VerificationMode::Off => null,
        };
    }

    private function queue(string $addressId): void
    {
        $queue = $this->config->get('callsheet.verification.queue');

        VerifyAddressJob::dispatch($addressId)->onQueue(is_string($queue) ? $queue : null)->afterCommit();
    }
}
