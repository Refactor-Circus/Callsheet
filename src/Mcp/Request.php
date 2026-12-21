<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Mcp;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Exceptions\CopyToEditException;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Keystone\Mcp\Requests\Request as KeystoneRequest;

/**
 * Base MCP request for Callsheet's tools. Keystone's request authorizes,
 * validates and turns failures into tool errors; this adds the address
 * book's rules: a record in another book is not found, and a shared
 * contact the actor may see but not change says to copy it. Each request
 * implements `respond()` with the validated input.
 */
abstract class Request extends KeystoneRequest
{
    /**
     * @param  array<string, mixed>  $validated
     */
    abstract protected function respond(array $validated): Response|ResponseFactory;

    /**
     * @param  array<string, mixed>  $validated
     */
    final protected function handle(array $validated): Response|ResponseFactory
    {
        return $this->respond($validated);
    }

    /**
     * The record an id argument names, or not found.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $class
     * @return TModel
     */
    protected function record(string $argument, string $class): Model
    {
        $id = $this->get($argument);

        return $class::query()->findOrFail(is_string($id) ? $id : '');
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
            throw (new ModelNotFoundException)->setModel($model::class);
        }

        return true;
    }

    /**
     * @throws CopyToEditException when the actor may see but not change it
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
        return $this->record('contact_id', ContactModel::class);
    }

    protected function address(): AddressModel
    {
        return $this->record('address_id', AddressModel::class);
    }

    protected function point(): ContactPointModel
    {
        return $this->record('contact_point_id', ContactPointModel::class);
    }

    protected function countryCode(): string
    {
        $code = $this->get('country_code');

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
