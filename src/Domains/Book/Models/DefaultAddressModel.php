<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A holder's (an owner's or a scope's) default address for one purpose.
 *
 * @property string $id
 * @property string $holder_type
 * @property string $holder_id
 * @property string $purpose
 * @property string $address_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AddressModel $address
 */
class DefaultAddressModel extends Model
{
    use DispatchesModelEvents;
    use HasUlids;

    protected $guarded = [];

    public function getTable(): string
    {
        return Tables::name('defaults');
    }

    public function getConnectionName(): ?string
    {
        return parent::getConnectionName() ?? Tables::connection();
    }

    /**
     * @return BelongsTo<AddressModel, $this>
     */
    public function address(): BelongsTo
    {
        return $this->belongsTo(AddressModel::class, 'address_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function holder(): MorphTo
    {
        return $this->morphTo('holder', 'holder_type', 'holder_id');
    }

    public function isHeldBy(Model $holder): bool
    {
        return $this->holder_type === $holder->getMorphClass() && $this->holder_id === Morphs::key($holder);
    }
}
