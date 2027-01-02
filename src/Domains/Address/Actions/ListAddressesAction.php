<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Address\Data\ListAddressesData;
use RefactorCircus\Callsheet\Domains\Address\Data\ListedAddressesData;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressesListedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressesListingActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressesListingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressOnFileProvider;
use RefactorCircus\Callsheet\Domains\Book\Services\DefaultsFor;
use RefactorCircus\Callsheet\Support\Access;
use RefactorCircus\Callsheet\Support\Search;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListAddressesAction extends Action
{
    public function __construct(
        private readonly DefaultsFor $defaults,
        private readonly AddressOnFileProvider $onFile,
    ) {}

    /**
     * The addresses the user may view, those serving `purpose` (marked for
     * it, or for nothing) when one is asked for: the user's default for it
     * first, then the most recently updated. The host's addresses on file
     * for the purpose come alongside, read-only.
     */
    protected function handle(?Authenticatable $user, ListAddressesData $data): ListedAddressesData
    {
        AddressesListingActionEvent::dispatch($user, $data);

        try {
            $actor = Access::actor($user);
            $defaults = $this->defaults->of($user instanceof Model ? $user : null);
            $query = AddressModel::query()
                ->whereHas('contact', fn (Builder $contacts): Builder => $contacts->visibleTo($actor))
                ->with('contact');

            if ($data->contactId !== null) {
                $query->where('contact_id', $data->contactId);
            }

            if ($data->purpose !== null) {
                $query->where(fn (Builder $purposes): Builder => $purposes
                    ->whereJsonContains('purposes', $data->purpose)
                    ->orWhereJsonLength('purposes', 0));

                if (isset($defaults[$data->purpose])) {
                    $query->orderByRaw('case when id = ? then 0 else 1 end', [$defaults[$data->purpose]]);
                }
            }

            if ($data->q !== null && trim($data->q) !== '') {
                $term = $data->q;
                $query->where(fn (Builder $search): Builder => Search::any($search, ['recipient', 'organization', 'label', 'address_line1', 'locality', 'postal_code'], $term)
                    ->orWhereHas('contact', fn (Builder $contact): Builder => Search::any($contact, ['full_name', 'given_name', 'family_name', 'organization', 'label'], $term)));
            }

            $page = $query->orderByDesc('updated_at')->orderByDesc('id')
                ->paginate(perPage: $data->perPage, page: $data->page);

            $this->defaults->mark($user, $page->items());

            $onFile = $data->purpose !== null && $user !== null ? $this->onFile->for($user, $data->purpose) : [];
        } catch (Throwable $exception) {
            AddressesListingFailedActionEvent::dispatch($exception, $user, $data);

            throw $exception;
        }

        AddressesListedActionEvent::dispatch($user, $data);

        return new ListedAddressesData($page, $onFile);
    }
}
