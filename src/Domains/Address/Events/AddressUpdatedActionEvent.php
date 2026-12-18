<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * An address was edited in place; `postalChanged` says whether a fingerprinted field changed (and verification was cleared).
 */
final class AddressUpdatedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public AddressModel $address,
        public string $contactId,
        public bool $postalChanged,
    ) {}
}
