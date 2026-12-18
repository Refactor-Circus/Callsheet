<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use RefactorCircus\Callsheet\Domains\Contact\Concerns\HasSharedAddressBook;
use RefactorCircus\Keystone\Authorization\Contracts\Scope;

/**
 * @property int $id
 * @property int|null $organization_id
 * @property string $name
 * @property-read Organization|null $organization
 */
final class Team extends Model implements Scope
{
    use HasSharedAddressBook;

    public $timestamps = false;

    protected $guarded = [];

    public function parentScope(): ?Scope
    {
        return $this->organization;
    }

    public function grantsByItself(Authenticatable $user, string $ability): bool
    {
        return false;
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }
}
