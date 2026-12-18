<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

/**
 * The DefaultAddressModel `replicating` Eloquent event.
 */
final class DefaultAddressReplicatingEvent implements ModelLifecycleEvent
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public DefaultAddressModel $defaultAddress) {}

    public function model(): Model
    {
        return $this->defaultAddress;
    }

    public function hook(): string
    {
        return 'replicating';
    }
}
