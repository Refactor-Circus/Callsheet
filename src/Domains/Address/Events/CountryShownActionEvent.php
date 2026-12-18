<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keystone\Contracts\ActionFinishedEvent;
use RefactorCircus\Keystone\Contracts\ReadActionEvent;

/**
 * A country's address format was shown.
 */
final class CountryShownActionEvent implements ActionFinishedEvent, ReadActionEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public string $code,
        public ?string $locale,
    ) {}
}
