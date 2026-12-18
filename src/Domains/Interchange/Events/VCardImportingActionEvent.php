<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;

/**
 * A vCard file is about to be imported.
 */
final class VCardImportingActionEvent implements ActionStartingEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ?Authenticatable $user,
        public ?string $scopeType,
        public ?string $scopeId,
    ) {}
}
