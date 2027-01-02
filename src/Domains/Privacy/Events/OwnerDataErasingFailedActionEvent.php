<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `EraseOwnerDataAction` threw after it announced
 * `OwnerDataErasingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class OwnerDataErasingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public string $ownerType,
        public string $ownerId,
    ) {}
}
