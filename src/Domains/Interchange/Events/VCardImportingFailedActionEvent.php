<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Events;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use Throwable;

/**
 * `ImportVCardAction` threw after it announced `VCardImportingActionEvent`.
 * Carries what that event does, plus the exception, which still reaches the
 * caller.
 */
final class VCardImportingFailedActionEvent implements ActionFailedEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ?Authenticatable $user,
        public ?string $scopeType,
        public ?string $scopeId,
    ) {}
}
