<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Data\DuplicateCandidateData;
use RefactorCircus\Callsheet\Domains\Contact\Enums\ContactKind;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Callsheet\Support\Visibility;
use RefactorCircus\Keystone\Models\Concerns\DispatchesModelEvents;

/**
 * A person or an organization in one owner's address book, optionally
 * shared with a scope. Names follow vCard (RFC 6350): `full_name` is FN,
 * the parts are N, `organization`/`organization_unit` ORG and `job_title`
 * TITLE. `full_name` is never split; when blank it is built from the parts.
 *
 * @property string $id
 * @property string $owner_type
 * @property string $owner_id
 * @property string|null $scope_type
 * @property string|null $scope_id
 * @property ContactKind $kind
 * @property string|null $self_key
 * @property string|null $full_name
 * @property string|null $honorific_prefix
 * @property string|null $given_name
 * @property string|null $additional_name
 * @property string|null $family_name
 * @property string|null $honorific_suffix
 * @property string|null $nickname
 * @property string|null $organization
 * @property string|null $organization_unit
 * @property string|null $job_title
 * @property string|null $label
 * @property string|null $note
 * @property string|null $external_source
 * @property string|null $external_id
 * @property Carbon|null $last_used_at
 * @property array<string, mixed>|null $meta
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, AddressModel> $addresses
 * @property-read Collection<int, ContactPointModel> $contactPoints
 */
class ContactModel extends Model
{
    use DispatchesModelEvents;
    use HasUlids;

    /**
     * The self card's `self_key`: one per owner, kept by a unique index.
     */
    public const string SELF = 'self';

    /**
     * The name columns, in vCard N order, then ORG and TITLE.
     *
     * @var list<string>
     */
    public const array NAME_FIELDS = [
        'full_name', 'honorific_prefix', 'given_name', 'additional_name', 'family_name',
        'honorific_suffix', 'nickname', 'organization', 'organization_unit', 'job_title',
    ];

    /**
     * Possible duplicates found when the contact was created, for
     * ContactResource; never stored.
     *
     * @var list<DuplicateCandidateData>|null
     */
    public ?array $possibleDuplicates = null;

    protected $guarded = [];

    protected $attributes = [
        'kind' => 'person',
    ];

    protected static function booted(): void
    {
        static::saving(static function (ContactModel $contact): void {
            if ($contact->full_name === null || trim($contact->full_name) === '') {
                $contact->full_name = $contact->derivedFullName();
            }
        });
    }

    public function getTable(): string
    {
        return Tables::name('contacts');
    }

    public function getConnectionName(): ?string
    {
        return parent::getConnectionName() ?? Tables::connection();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ContactKind::class,
            'meta' => 'array',
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo('owner', 'owner_type', 'owner_id');
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function scope(): MorphTo
    {
        return $this->morphTo('scope', 'scope_type', 'scope_id');
    }

    /**
     * @return HasMany<AddressModel, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(AddressModel::class, 'contact_id')->chaperone('contact');
    }

    /**
     * @return HasMany<ContactPointModel, $this>
     */
    public function contactPoints(): HasMany
    {
        return $this->hasMany(ContactPointModel::class, 'contact_id')->chaperone('contact');
    }

    /**
     * Contacts the actor may view: their own book, the books shared with
     * their scopes, and what the callsheet.contacts.view ability reaches.
     * Everything while the actor is null (authorization off).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleTo(Builder $query, ?Model $actor): Builder
    {
        return app(Visibility::class)->constrain($query, $actor);
    }

    /**
     * Contacts in one owner's own book: not shared, self card included.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeInOwnerBook(Builder $query, Model $owner): Builder
    {
        return $query->where('owner_type', $owner->getMorphClass())
            ->where('owner_id', Morphs::key($owner))
            ->whereNull('scope_type');
    }

    /**
     * Contacts shared with one scope.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeInScopeBook(Builder $query, Model $scope): Builder
    {
        return $query->where('scope_type', $scope->getMorphClass())
            ->where('scope_id', Morphs::key($scope));
    }

    public function isSelf(): bool
    {
        return $this->self_key === self::SELF;
    }

    public function isShared(): bool
    {
        return $this->scope_type !== null;
    }

    public function isOwnedBy(Model $owner): bool
    {
        return $this->owner_type === $owner->getMorphClass() && $this->owner_id === Morphs::key($owner);
    }

    /**
     * The book the contact lives in: `scope:{type}:{id}` when shared, else
     * `owner:{type}:{id}`. Duplicates, merges and erasure never cross it.
     */
    public function bookKey(): string
    {
        return $this->scope_type !== null
            ? 'scope:'.$this->scope_type.':'.$this->scope_id
            : 'owner:'.$this->owner_type.':'.$this->owner_id;
    }

    /**
     * The name to show: the full name, else the organization, else the
     * label, else ''.
     */
    public function displayName(): string
    {
        foreach ([$this->full_name, $this->organization, $this->label] as $name) {
            if (is_string($name) && trim($name) !== '') {
                return $name;
            }
        }

        return '';
    }

    /**
     * The full name built from the name parts, or the organization for an
     * organization, or null when there is nothing to build from.
     */
    public function derivedFullName(): ?string
    {
        $parts = array_filter(
            [$this->honorific_prefix, $this->given_name, $this->additional_name, $this->family_name, $this->honorific_suffix],
            static fn (?string $part): bool => $part !== null && trim($part) !== '',
        );

        if ($parts !== []) {
            return implode(' ', array_map(trim(...), $parts));
        }

        if ($this->organization !== null && trim($this->organization) !== '') {
            return trim($this->organization);
        }

        return null;
    }
}
