<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The AddressModel `replicating` Eloquent event.
 */
final class AddressReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public AddressModel $address) {}

    public function model(): Model
    {
        return $this->address;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
