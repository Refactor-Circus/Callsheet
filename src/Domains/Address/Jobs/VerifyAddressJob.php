<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use RefactorCircus\Callsheet\Domains\Address\Actions\VerifyAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;

/**
 * Verifies an address after its create or update committed
 * (`verification.mode: after_commit`). An address deleted meanwhile is
 * skipped.
 */
final class VerifyAddressJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public function __construct(public string $addressId) {}

    public function handle(VerifyAddressAction $verify): void
    {
        $address = AddressModel::query()->find($this->addressId);

        if ($address !== null) {
            $verify->execute($address);
        }
    }
}
