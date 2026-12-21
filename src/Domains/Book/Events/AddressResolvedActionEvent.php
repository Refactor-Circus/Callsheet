<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolveAddressData;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;

/**
 * An address was resolved for a purpose; `source` is null when none was found.
 */
final class AddressResolvedActionEvent implements ActionFinishedEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ?Authenticatable $user,
        public ResolveAddressData $data,
        public ?string $source,
    ) {}
}
