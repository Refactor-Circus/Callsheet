<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionStartingEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;

/**
 * An owner's data is about to be exported for a subject access request.
 */
final class SubjectDataExportingActionEvent implements ActionStartingEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $ownerType,
        public string $ownerId,
    ) {}
}
