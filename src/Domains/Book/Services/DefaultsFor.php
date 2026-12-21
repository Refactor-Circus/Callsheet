<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Support\Morphs;

/**
 * A holder's defaults: which address stands for each purpose.
 */
final class DefaultsFor
{
    /**
     * @return array<string, string> purpose => address id
     */
    public function of(?Model $holder): array
    {
        if ($holder === null) {
            return [];
        }

        /** @var array<string, string> */
        return DefaultAddressModel::query()
            ->where('holder_type', $holder->getMorphClass())
            ->where('holder_id', Morphs::key($holder))
            ->pluck('address_id', 'purpose')
            ->all();
    }

    /**
     * Mark each address with the purposes it is the user's default for.
     *
     * @param  iterable<AddressModel>  $addresses
     */
    public function mark(?Authenticatable $user, iterable $addresses): void
    {
        $defaults = $this->of($user instanceof Model ? $user : null);

        foreach ($addresses as $address) {
            $address->defaultFor = array_keys(array_filter($defaults, static fn (string $id): bool => $id === $address->id));
        }
    }
}
