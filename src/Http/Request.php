<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Http;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Exceptions\CopyToEditException;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Keystone\Http\Requests\Request as KeystoneRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Base JSON API request for Callsheet. Adds what every address book route
 * needs: a record in another book answers 404 rather than 403, and a
 * shared contact the actor may see but not change answers 403 with
 * `copy_to_edit`.
 */
abstract class Request extends KeystoneRequest
{
    /**
     * The model a route parameter bound, or 404.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $class
     * @return TModel
     */
    protected function bound(string $parameter, string $class): Model
    {
        $model = $this->route($parameter);

        if (! $model instanceof $class) {
            throw new NotFoundHttpException;
        }

        return $model;
    }

    /**
     * Whether the actor may view the model; one they may not is not found.
     */
    protected function viewable(Model $model): bool
    {
        if (! parent::authorize()) {
            return false;
        }

        if (! $this->allows('view', $model)) {
            throw new NotFoundHttpException;
        }

        return true;
    }

    /**
     * Whether the actor may update or delete the model: not found when they
     * may not see it, `copy_to_edit` when they may see but not change it.
     *
     * @throws CopyToEditException
     */
    protected function changeable(string $ability, Model $model): bool
    {
        if (! $this->viewable($model)) {
            return false;
        }

        if (! $this->allows($ability, $model)) {
            throw CopyToEditException::make();
        }

        return true;
    }

    protected function contact(): ContactModel
    {
        return $this->bound('contact', ContactModel::class);
    }

    protected function address(): AddressModel
    {
        return $this->bound('address', AddressModel::class);
    }

    protected function point(): ContactPointModel
    {
        return $this->bound('point', ContactPointModel::class);
    }

    protected function countryCode(): string
    {
        $code = $this->route('code');

        return strtoupper(is_string($code) ? $code : '');
    }

    protected function viewer(): ?Authenticatable
    {
        $user = $this->user();

        return $user instanceof Authenticatable ? $user : null;
    }

    /**
     * Whether the actor may manage the holder a call names, if it names
     * one; the actor's own defaults need nothing more.
     */
    protected function holderAllowed(): bool
    {
        $holder = app(Morphs::class)->holderFrom($this->all());

        return $holder === null || $this->allows('manage', DefaultAddressModel::class, [$holder]);
    }

    /**
     * Whether the actor may use an address book ability, such as
     * callsheet.stats.view, optionally within a scope.
     */
    protected function allowsAbility(string $ability, ?Model $scope = null): bool
    {
        return $this->authorizer()->allows($this->user(), $ability, $scope);
    }
}
