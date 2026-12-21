<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The ContactModel `updating` Eloquent event.
 */
final class ContactUpdatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public ContactModel $contact) {}

    public function model(): Model
    {
        return $this->contact;
    }

    public function hook(): string
    {
        return 'updating';
    }
}
