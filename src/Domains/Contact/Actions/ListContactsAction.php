<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use RefactorCircus\Callsheet\Domains\Contact\Data\ListContactsData;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactsListedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactsListingActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactsListingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Access;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Search;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListContactsAction extends Action
{
    /**
     * The contacts the user may view, the self card first, then by name.
     *
     * @return LengthAwarePaginator<int, ContactModel>
     */
    protected function handle(?Authenticatable $user, ListContactsData $data): LengthAwarePaginator
    {
        ContactsListingActionEvent::dispatch($user, $data);

        try {
            $query = ContactModel::query()->visibleTo(Access::actor($user));

            if ($data->kind !== null) {
                $query->where('kind', $data->kind);
            }

            if ($data->scope !== null) {
                $query->inScopeBook($data->scope);
            }

            if ($data->owner === 'me' && $user instanceof Model) {
                $query->where('owner_type', $user->getMorphClass())->where('owner_id', Morphs::key($user));
            }

            if ($data->q !== null && trim($data->q) !== '') {
                Search::any($query, ['full_name', 'given_name', 'family_name', 'nickname', 'organization', 'label'], $data->q);
            }

            $page = $query
                ->orderByRaw('case when self_key is null then 1 else 0 end')
                ->orderBy('full_name')
                ->orderBy('id')
                ->paginate(perPage: $data->perPage, page: $data->page);
        } catch (Throwable $exception) {
            ContactsListingFailedActionEvent::dispatch($exception, $user, $data);

            throw $exception;
        }

        ContactsListedActionEvent::dispatch($user, $data);

        return $page;
    }
}
