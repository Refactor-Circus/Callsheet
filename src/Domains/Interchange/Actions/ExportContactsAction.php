<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportContactsData;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportedContactsData;
use RefactorCircus\Callsheet\Domains\Interchange\Events\ContactsExportedActionEvent;
use RefactorCircus\Callsheet\Domains\Interchange\Events\ContactsExportingActionEvent;
use RefactorCircus\Callsheet\Domains\Interchange\Events\ContactsExportingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Interchange\Exceptions\VCardDisabledException;
use RefactorCircus\Callsheet\Support\Access;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Search;
use RefactorCircus\Callsheet\Support\VCard\VCardWriter;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Keystone\Packages\PackageRegistry;
use Throwable;

final class ExportContactsAction extends Action
{
    public function __construct(private readonly VCardWriter $writer) {}

    /**
     * The contacts the user may view (filtered as asked) as vCard 4.0 or
     * jCard, each card with its addresses (and their postal labels) and
     * contact points.
     *
     * @throws VCardDisabledException while `callsheet.vcard.enabled` is off
     */
    protected function handle(?Authenticatable $user, ExportContactsData $data): ExportedContactsData
    {
        ContactsExportingActionEvent::dispatch($user, $data);

        try {
            if (! app(PackageRegistry::class)->get('callsheet')->active('vcard')) {
                throw VCardDisabledException::make();
            }

            $query = ContactModel::query()->visibleTo(Access::actor($user))->with(['addresses', 'contactPoints'])->orderBy('full_name')->orderBy('id');

            if ($data->ids !== null) {
                $query->whereKey($data->ids);
            }

            if ($data->scope !== null) {
                $query->inScopeBook($data->scope);
            }

            if ($data->owner === 'me' && $user instanceof Model) {
                $query->where('owner_type', $user->getMorphClass())->where('owner_id', Morphs::key($user));
            }

            if ($data->q !== null && trim($data->q) !== '') {
                Search::any($query, ['full_name', 'organization', 'label'], $data->q);
            }

            $contacts = $query->get();
            $exported = $data->format === 'jcard'
                ? new ExportedContactsData((string) json_encode($this->writer->jcard($contacts), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'application/vcard+json', $contacts->count())
                : new ExportedContactsData($this->writer->vcard($contacts), 'text/vcard;charset=utf-8', $contacts->count());
        } catch (Throwable $exception) {
            ContactsExportingFailedActionEvent::dispatch($exception, $user, $data);

            throw $exception;
        }

        ContactsExportedActionEvent::dispatch($user, $exported->count);

        return $exported;
    }
}
