<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Actions;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Privacy\Data\SubjectExportData;
use RefactorCircus\Callsheet\Domains\Privacy\Events\SubjectDataExportedActionEvent;
use RefactorCircus\Callsheet\Domains\Privacy\Events\SubjectDataExportingActionEvent;
use RefactorCircus\Callsheet\Domains\Privacy\Events\SubjectDataExportingFailedActionEvent;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\VCard\VCardWriter;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ExportSubjectDataAction extends Action
{
    public function __construct(private readonly VCardWriter $writer) {}

    /**
     * The owner's data for a subject access request (D-018): the self card,
     * every contact they own (shared ones included) with addresses and
     * contact points, and their defaults, plus the book as vCard.
     */
    protected function handle(Model $owner): SubjectExportData
    {
        $announced = [$owner->getMorphClass(), Morphs::key($owner)];

        SubjectDataExportingActionEvent::dispatch(...$announced);

        try {
            $contacts = ContactModel::query()
                ->where('owner_type', $owner->getMorphClass())
                ->where('owner_id', Morphs::key($owner))
                ->with(['addresses', 'contactPoints'])
                ->orderBy('created_at')
                ->get();
            $self = $contacts->first(static fn (ContactModel $contact): bool => $contact->isSelf());
            $defaults = DefaultAddressModel::query()
                ->where('holder_type', $owner->getMorphClass())
                ->where('holder_id', Morphs::key($owner))
                ->get();

            $export = new SubjectExportData(
                json: [
                    'self' => $self === null ? null : self::contact($self),
                    'contacts' => array_values($contacts->reject(static fn (ContactModel $contact): bool => $contact->isSelf())->map(self::contact(...))->all()),
                    'defaults' => array_values($defaults->map(static fn (DefaultAddressModel $default): array => ['purpose' => $default->purpose, 'address_id' => $default->address_id])->all()),
                ],
                vcard: $this->writer->vcard($contacts),
            );
        } catch (Throwable $exception) {
            SubjectDataExportingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        SubjectDataExportedActionEvent::dispatch($owner->getMorphClass(), Morphs::key($owner), $contacts->count());

        return $export;
    }

    /**
     * @return array<string, mixed>
     */
    private static function contact(ContactModel $contact): array
    {
        return [
            ...$contact->attributesToArray(),
            'addresses' => $contact->addresses->map->attributesToArray()->all(),
            'contact_points' => $contact->contactPoints->map->attributesToArray()->all(),
        ];
    }
}
