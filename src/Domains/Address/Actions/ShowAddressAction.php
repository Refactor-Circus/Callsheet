<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressShowingActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressShownActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Services\DefaultsFor;
use RefactorCircus\Keystone\Actions\Action;

final class ShowAddressAction extends Action
{
    public function __construct(private readonly DefaultsFor $defaults) {}

    /**
     * One address, marked with the purposes it is the user's default for.
     */
    protected function handle(AddressModel $address, ?Authenticatable $user = null): AddressModel
    {
        AddressShowingActionEvent::dispatch($address);

        $this->defaults->mark($user, [$address]);

        AddressShownActionEvent::dispatch($address);

        return $address;
    }
}
