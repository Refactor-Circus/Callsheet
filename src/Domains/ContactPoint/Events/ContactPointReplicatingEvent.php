<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The ContactPointModel `replicating` Eloquent event.
 */
final class ContactPointReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public ContactPointModel $contactPoint) {}

    public function model(): Model
    {
        return $this->contactPoint;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
