<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * The verifier's suggestion replaced an address's fields.
 */
final class AddressSuggestionAppliedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public AddressModel $address,
        public string $contactId,
    ) {}
}
