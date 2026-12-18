<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;

/**
 * An owner's data was exported for a subject access request.
 */
final class SubjectDataExportedActionEvent implements ActionFinishedEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $ownerType,
        public string $ownerId,
        public int $contacts,
    ) {}
}
