<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Keystone\Auth\Authorizer;
use RefactorCircus\Keystone\Packages\PackageRegistry;

/**
 * Authorization checks the actions need themselves (an address named in a
 * default or a resolve must be viewable), answered as the package's
 * requests answer them: everything is allowed while
 * `callsheet.authorization.enabled` is off.
 */
final class Access
{
    public static function enabled(): bool
    {
        return self::authorizer()->enabled();
    }

    /**
     * The user whose visibility limits queries, or null for no limit.
     */
    public static function actor(?Authenticatable $user): ?Model
    {
        return self::authorizer()->actor($user);
    }

    /**
     * @param  Model|class-string<Model>  $subject
     */
    public static function can(?Authenticatable $user, string $ability, Model|string $subject): bool
    {
        return self::authorizer()->can($user, $ability, $subject);
    }

    public static function allows(?Authenticatable $user, string $ability, mixed $scope = null): bool
    {
        return self::authorizer()->allows($user, $ability, $scope);
    }

    private static function authorizer(): Authorizer
    {
        return Authorizer::for(app(PackageRegistry::class)->get('callsheet'));
    }
}
