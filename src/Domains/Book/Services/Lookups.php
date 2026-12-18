<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Data\LookupRowData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Access;
use RefactorCircus\Callsheet\Support\Visibility;

/**
 * Answers a lookup row per id in the order sent: `ok` when the actor may
 * view it, `forbidden` when its contact is in one of the actor's books but
 * a host policy refuses it, otherwise `not_found` (another book's record
 * looks missing, as on show).
 */
final class Lookups
{
    public function __construct(private readonly Visibility $visibility) {}

    /**
     * @template TModel of Model
     *
     * @param  list<string>  $ids
     * @param  iterable<TModel>  $found
     * @param  callable(TModel): ContactModel  $contactOf
     * @return list<LookupRowData>
     */
    public function rows(?Authenticatable $user, array $ids, iterable $found, callable $contactOf): array
    {
        $byId = [];

        foreach ($found as $model) {
            $key = $model->getKey();
            $byId[is_string($key) ? $key : ''] = $model;
        }

        $rows = [];

        foreach ($ids as $id) {
            $model = $byId[$id] ?? null;

            if ($model === null) {
                $rows[] = new LookupRowData($id, 'not_found');
            } elseif (Access::can($user, 'view', $model)) {
                $rows[] = new LookupRowData($id, 'ok', $model);
            } else {
                $rows[] = new LookupRowData($id, $this->visibility->canView($user, $contactOf($model)) ? 'forbidden' : 'not_found');
            }
        }

        return $rows;
    }

    /**
     * @param  list<string>  $ids
     * @return list<LookupRowData>
     */
    public function contacts(?Authenticatable $user, array $ids): array
    {
        return $this->rows($user, $ids, ContactModel::query()->whereKey($ids)->get(), static fn (ContactModel $contact): ContactModel => $contact);
    }

    /**
     * @param  list<string>  $ids
     * @return list<LookupRowData>
     */
    public function addresses(?Authenticatable $user, array $ids): array
    {
        return $this->rows($user, $ids, AddressModel::query()->whereKey($ids)->with('contact')->get(), static fn (AddressModel $address): ContactModel => $address->contact);
    }
}
