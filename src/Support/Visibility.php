<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressBookScopes;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Keystone\Authorization\Contracts\Permissions;
use RefactorCircus\Keystone\Authorization\Contracts\Scope;
use RefactorCircus\Keystone\Authorization\ScopeChain;

/**
 * Who sees and changes which contacts. The policies and the `visibleTo()`
 * query scope both ask here, so a list never shows what a show refuses.
 *
 * - view: the owner; a member of the contact's scope (as AddressBookScopes
 *   answers, plus the scopes' parents while
 *   `callsheet.sharing.include_parent_scopes`); or the
 *   callsheet.contacts.view ability in that scope or everywhere.
 * - update / delete: the owner; a member while
 *   `callsheet.sharing.members_can_edit`; or the callsheet.contacts.update /
 *   delete ability in the contact's scope or everywhere.
 *
 * Bound per request (scoped): it remembers each actor's scopes.
 */
final class Visibility
{
    /**
     * @var array<string, list<Model>>
     */
    private array $scopes = [];

    public function __construct(
        private readonly AddressBookScopes $books,
        private readonly Config $config,
    ) {}

    public function canView(?Authenticatable $user, ContactModel $contact): bool
    {
        if (! $user instanceof Model) {
            return false;
        }

        return $contact->isOwnedBy($user)
            || $this->isMember($user, $contact)
            || $this->allows($user, 'callsheet.contacts.view', $contact);
    }

    public function canUpdate(?Authenticatable $user, ContactModel $contact): bool
    {
        if (! $user instanceof Model) {
            return false;
        }

        return $contact->isOwnedBy($user)
            || ($this->membersCanEdit() && $this->isMember($user, $contact))
            || $this->allows($user, 'callsheet.contacts.update', $contact);
    }

    public function canDelete(?Authenticatable $user, ContactModel $contact): bool
    {
        if (! $user instanceof Model) {
            return false;
        }

        return $contact->isOwnedBy($user)
            || ($this->membersCanEdit() && $this->isMember($user, $contact))
            || $this->allows($user, 'callsheet.contacts.delete', $contact);
    }

    /**
     * Whether the contact is shared with one of the user's scopes.
     */
    public function isMember(Model $user, ContactModel $contact): bool
    {
        if ($contact->scope_type === null || ! $user instanceof Authenticatable) {
            return false;
        }

        foreach ($this->scopesOf($user) as $scope) {
            if ($scope->getMorphClass() === $contact->scope_type && Morphs::key($scope) === $contact->scope_id) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the user may share into (or act for) the scope: they belong to
     * it, or hold the ability there.
     */
    public function canUseScope(?Authenticatable $user, Model $scope, string $ability = 'callsheet.contacts.update'): bool
    {
        if (! $user instanceof Model) {
            return false;
        }

        foreach ($this->scopesOf($user) as $member) {
            if ($member->is($scope)) {
                return true;
            }
        }

        return app(Permissions::class)->allows($user, $ability, $scope);
    }

    /**
     * The scopes whose shared books the user reads.
     *
     * @return list<Model>
     */
    public function scopesOf(Model $user): array
    {
        if (! $user instanceof Authenticatable) {
            return [];
        }

        $key = Morphs::identity($user);

        if (isset($this->scopes[$key])) {
            return $this->scopes[$key];
        }

        $scopes = [];

        foreach ($this->books->scopesFor($user) as $scope) {
            $chain = $this->includeParents() && $scope instanceof Scope ? ScopeChain::of($scope) : [$scope];

            foreach ($chain as $link) {
                if ($link instanceof Model) {
                    $scopes[Morphs::identity($link)] = $link;
                }
            }
        }

        return $this->scopes[$key] = array_values($scopes);
    }

    /**
     * Forget what was remembered about a user's scopes, after they change
     * mid-request.
     */
    public function forget(?Model $user = null): void
    {
        if ($user === null) {
            $this->scopes = [];

            return;
        }

        unset($this->scopes[Morphs::identity($user)]);
    }

    /**
     * Limit a contact query to what the actor may view; nothing is limited
     * for a null actor (authorization off).
     *
     * @param  Builder<ContactModel>  $query
     * @return Builder<ContactModel>
     */
    public function constrain(Builder $query, ?Model $actor): Builder
    {
        if (! $actor instanceof Authenticatable) {
            return $query;
        }

        $permissions = app(Permissions::class);

        if ($permissions->allows($actor, 'callsheet.contacts.view')) {
            return $query;
        }

        /** @var array<string, list<string>> $byType */
        $byType = [];

        foreach ($this->scopesOf($actor) as $scope) {
            $byType[$scope->getMorphClass()][] = Morphs::key($scope);
        }

        foreach ($this->scopeClasses() as $class) {
            $instance = new $class;
            $granted = $permissions->scopesWith($actor, 'callsheet.contacts.view', $instance->getMorphClass()) ?? [];

            foreach ($granted as $key) {
                $byType[$instance->getMorphClass()][] = (string) $key;
            }
        }

        return $query->where(function (Builder $where) use ($actor, $byType): void {
            $where->where(function (Builder $own) use ($actor): void {
                $own->where('owner_type', $actor->getMorphClass())->where('owner_id', Morphs::key($actor));
            });

            foreach ($byType as $type => $ids) {
                $where->orWhere(function (Builder $shared) use ($type, $ids): void {
                    $shared->where('scope_type', $type)->whereIn('scope_id', array_values(array_unique($ids)));
                });
            }
        });
    }

    private function allows(Model $user, string $ability, ContactModel $contact): bool
    {
        if (! $user instanceof Authenticatable) {
            return false;
        }

        $scope = $contact->scope_type !== null ? $contact->scope : null;

        return app(Permissions::class)->allows($user, $ability, $scope instanceof Model ? $scope : null);
    }

    /**
     * @return list<class-string<Model>>
     */
    private function scopeClasses(): array
    {
        $scopes = $this->config->get('callsheet.scopes', []);

        return array_values(array_filter(is_array($scopes) ? $scopes : [], static fn (mixed $class): bool => is_string($class) && is_a($class, Model::class, true)));
    }

    private function includeParents(): bool
    {
        return $this->config->get('callsheet.sharing.include_parent_scopes') === true;
    }

    private function membersCanEdit(): bool
    {
        return $this->config->get('callsheet.sharing.members_can_edit') === true;
    }
}
