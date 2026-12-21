<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;

/**
 * A contact point's verification was recorded (or cleared, when `verified_at` is null).
 */
final class ContactPointVerificationRecordedActionEvent implements ActionFinishedEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public ContactPointModel $point,
        public string $contactId,
        public ?string $source,
    ) {}
}
