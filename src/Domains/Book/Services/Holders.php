<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Support\Morphs;

/**
 * Who holds a default: the named holder, else the acting user.
 */
final class Holders
{
    /**
     * @throws ValidationException on `holder_type` when neither is given
     */
    public function resolve(?Authenticatable $user, ?Model $holder): Model
    {
        $holder ??= $user instanceof Model ? $user : null;

        return $holder ?? throw ValidationException::withMessages(['holder_type' => __('callsheet::validation.owner_required')]);
    }

    public function current(Model $holder, string $purpose): ?DefaultAddressModel
    {
        return DefaultAddressModel::query()
            ->where('holder_type', $holder->getMorphClass())
            ->where('holder_id', Morphs::key($holder))
            ->where('purpose', $purpose)
            ->first();
    }
}
