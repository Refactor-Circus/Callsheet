<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ImportContactData;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ImportedContactData;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ImportedVCardData;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ImportVCardData;
use RefactorCircus\Callsheet\Domains\Interchange\Events\VCardImportedActionEvent;
use RefactorCircus\Callsheet\Domains\Interchange\Events\VCardImportingActionEvent;
use RefactorCircus\Callsheet\Domains\Interchange\Events\VCardImportingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Interchange\Exceptions\VCardDisabledException;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Results;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Callsheet\Support\VCard\VCardReader;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Keystone\Packages\PackageRegistry;
use Throwable;

final class ImportVCardAction extends Action
{
    public function __construct(
        private readonly VCardReader $reader,
        private readonly ImportContactAction $import,
    ) {}

    /**
     * Import a vCard 3.0 or 4.0 file into the user's book (or one of the
     * user's scopes), up to `vcard.max_cards` cards and `vcard.max_bytes`.
     * Each card goes through ImportContactAction keyed by its UID (or a
     * hash of the card), so importing the same file twice changes nothing.
     * The import is audited once, as a batch.
     *
     * @throws ValidationException on `file`
     */
    protected function handle(?Authenticatable $user, ImportVCardData $data): ImportedVCardData
    {
        $announced = [
            $user,
            $data->scope?->getMorphClass(),
            $data->scope === null ? null : Morphs::key($data->scope),
        ];

        VCardImportingActionEvent::dispatch(...$announced);

        try {
            if (! app(PackageRegistry::class)->get('callsheet')->active('vcard')) {
                throw VCardDisabledException::make();
            }

            $owner = $user instanceof Model ? $user
                : throw ValidationException::withMessages(['owner_type' => __('callsheet::validation.owner_required')]);
            $content = $data->content();
            $maxBytes = config('callsheet.vcard.max_bytes', 5 * 1024 * 1024);
            $maxCards = config('callsheet.vcard.max_cards', 1000);

            if (strlen($content) > (is_int($maxBytes) ? $maxBytes : 5 * 1024 * 1024)) {
                throw ValidationException::withMessages(['file' => __('validation.max.file', ['attribute' => 'file', 'max' => intdiv(is_int($maxBytes) ? $maxBytes : 0, 1024)])]);
            }

            $cards = $this->reader->read($content, is_int($maxCards) ? $maxCards : 1000);
            [$created, $updated, $skipped, $dropped, $ids, $issues] = [0, 0, 0, 0, [], []];

            Tables::db()->transaction(function () use ($cards, $owner, $data, &$created, &$updated, &$skipped, &$dropped, &$ids, &$issues): void {
                foreach ($cards as $index => ['row' => $row, 'dropped' => $lost]) {
                    $row = [...$row, 'scope_type' => $data->scope?->getMorphClass(), 'scope_id' => $data->scope === null ? null : Morphs::key($data->scope)];
                    $result = Results::of($this->import->execute(ImportContactData::from($row), $owner), ImportedContactData::class);

                    $dropped += $lost;
                    $ids[] = $result->contact->id;
                    match (true) {
                        $result->created => $created++,
                        $result->changed => $updated++,
                        default => $skipped++,
                    };

                    foreach ($result->issues as $issue) {
                        $issues[] = ['card' => $index, ...$issue];
                    }
                }
            });

            $imported = new ImportedVCardData($created, $updated, $skipped, $dropped, $ids, $issues);
        } catch (Throwable $exception) {
            VCardImportingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        VCardImportedActionEvent::dispatch($user, $created, $updated, $skipped, $dropped);

        return $imported;
    }
}
