<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Contact\Concerns\HasSharedAddressBook;
use RefactorCircus\Keystone\Authorization\Contracts\Scope;

/**
 * @property int $id
 * @property string $name
 */
final class Organization extends Model implements Scope
{
    use HasSharedAddressBook;

    public $timestamps = false;

    protected $guarded = [];

    public function parentScope(): ?Scope
    {
        return null;
    }

    public function grantsByItself(Authenticatable $user, string $ability): bool
    {
        return false;
    }
}
