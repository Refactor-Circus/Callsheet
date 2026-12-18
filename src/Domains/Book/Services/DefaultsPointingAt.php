<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Services;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Book\Actions\ClearDefaultAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Data\ClearDefaultAddressData;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;

/**
 * Clears the defaults pointing at addresses about to go, holder by holder,
 * through ClearDefaultAddressAction so each fires its own events.
 */
final class DefaultsPointingAt
{
    public function __construct(private readonly ClearDefaultAddressAction $clear) {}

    /**
     * @param  list<string>  $addressIds
     */
    public function clear(array $addressIds): int
    {
        if ($addressIds === []) {
            return 0;
        }

        $defaults = DefaultAddressModel::query()->whereIn('address_id', $addressIds)->with('holder')->get();

        foreach ($defaults as $default) {
            $holder = $default->holder;

            if ($holder instanceof Model) {
                $this->clear->execute(null, new ClearDefaultAddressData($default->purpose, $holder));
            } else {
                $default->delete();
            }
        }

        return $defaults->count();
    }

    /**
     * Point every default at one address to another (a merge).
     *
     * @param  array<string, string>  $map  old address id => new address id
     */
    public function repoint(array $map): void
    {
        foreach ($map as $from => $to) {
            if ($from !== $to) {
                DefaultAddressModel::query()->where('address_id', $from)->update(['address_id' => $to]);
            }
        }
    }
}
