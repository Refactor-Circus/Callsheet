<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Actions;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\ReadinessIssueData;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressFingerprint;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressValidator;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\RecordContactPointVerificationAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\RecordContactPointVerificationData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Domains\ContactPoint\Services\ContactPointNormaliser;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ImportContactData;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ImportedContactData;
use RefactorCircus\Callsheet\Domains\Interchange\Events\ContactImportedActionEvent;
use RefactorCircus\Callsheet\Domains\Interchange\Events\ContactImportingActionEvent;
use RefactorCircus\Callsheet\Domains\Interchange\Events\ContactImportingFailedActionEvent;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use RefactorCircus\Keystone\Support\Surface;
use Throwable;

final class ImportContactAction extends Action
{
    public function __construct(
        private readonly AddressValidator $validator,
        private readonly ContactPointNormaliser $normaliser,
        private readonly RecordContactPointVerificationAction $verification,
        private readonly Surface $surface,
    ) {}

    /**
     * Run with a validated ImportContactData, or a raw row (an Impex batch
     * item), which is validated through ImportContactData::from() first.
     */
    public function execute(mixed ...$arguments): mixed
    {
        if (is_array($arguments[0] ?? null)) {
            $arguments[0] = ImportContactData::from($arguments[0]);
        }

        return parent::execute(...$arguments);
    }

    /**
     * Upsert one contact by `(external_source, external_id)` in its owner's
     * book, its addresses by fingerprint, its contact points by comparison
     * key and its defaults by holder and purpose, under the `import`
     * surface. Importing the same data again writes nothing. Leniently: an
     * address failing its country's rules is kept with its
     * `validation_issues`, a phone that does not parse is kept raw, and
     * each is listed in the result's `issues`.
     */
    protected function handle(ImportContactData $data, ?Model $owner = null): ImportedContactData
    {
        ContactImportingActionEvent::dispatch($data);

        try {
            $owner = $data->owner ?? $owner
                ?? throw ValidationException::withMessages(['owner_type' => __('callsheet::validation.owner_required')]);

            $result = $this->surface->using('import', fn (): ImportedContactData => Tables::db()->transaction(fn (): ImportedContactData => $this->perform($data, $owner)));
        } catch (Throwable $exception) {
            ContactImportingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        ContactImportedActionEvent::dispatch($result->contact, $result->created, $result->changed);

        return $result;
    }

    private function perform(ImportContactData $data, Model $owner): ImportedContactData
    {
        $issues = [];
        $contact = ContactModel::query()
            ->where('owner_type', $owner->getMorphClass())
            ->where('owner_id', Morphs::key($owner))
            ->where('external_source', $data->externalSource)
            ->where('external_id', $data->externalId)
            ->first();
        $created = $contact === null;

        $contact ??= new ContactModel([
            'owner_type' => $owner->getMorphClass(),
            'owner_id' => Morphs::key($owner),
            'external_source' => $data->externalSource,
            'external_id' => $data->externalId,
        ]);
        $contact->fill([
            ...$data->contact,
            'scope_type' => $data->scope?->getMorphClass(),
            'scope_id' => $data->scope === null ? null : Morphs::key($data->scope),
        ]);
        $changed = $contact->isDirty();

        if ($changed) {
            $contact->save();
        }

        foreach ($data->addresses as $index => $address) {
            $changed = $this->address($contact, $owner, $address, "addresses.{$index}", $issues) || $changed;
        }

        foreach ($data->contactPoints as $index => $point) {
            $changed = $this->point($contact, $point, "contact_points.{$index}", $issues) || $changed;
        }

        return new ImportedContactData($contact, $created, $changed, $issues);
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  list<array{path: string, code: string, field: string|null}>  $issues
     */
    private function address(ContactModel $contact, Model $owner, array $input, string $path, array &$issues): bool
    {
        $check = $this->validator->check(AddressFieldsData::fromColumns($input));
        $fields = $check->fields;
        $stored = array_map(static fn (ReadinessIssueData $issue): array => $issue->toArray(), $check->issues);

        foreach ($check->issues as $issue) {
            $issues[] = ['path' => $path, 'code' => $issue->code, 'field' => $issue->field];
        }

        $address = $contact->addresses()->where('fingerprint', AddressFingerprint::of($fields))->first()
            ?? new AddressModel(['contact_id' => $contact->id, ...$fields->columns(), 'purposes' => []]);
        $purposes = self::strings($input['purposes'] ?? []);

        $address->purposes = Purposes::union('addresses', $address->purposeList(), $purposes);
        $address->validation_issues = $stored === [] ? null : $stored;

        if (array_key_exists('label', $input)) {
            $address->label = is_string($input['label']) ? $input['label'] : null;
        }

        $changed = $address->isDirty() || ! $address->exists;

        if ($changed) {
            $address->save();
        }

        foreach (self::strings($input['default_for'] ?? []) as $purpose) {
            $default = DefaultAddressModel::query()->firstOrNew(['holder_type' => $owner->getMorphClass(), 'holder_id' => Morphs::key($owner), 'purpose' => $purpose]);
            $default->address_id = $address->id;

            if ($default->isDirty()) {
                $default->save();
                $changed = true;
            }
        }

        return $changed;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  list<array{path: string, code: string, field: string|null}>  $issues
     */
    private function point(ContactModel $contact, array $input, string $path, array &$issues): bool
    {
        $kind = ContactPointKind::from(self::string($input['kind'] ?? null) ?? 'email');

        try {
            $normalised = $this->normaliser->normalise($kind, self::string($input['value'] ?? null) ?? '', $contact, self::string($input['country'] ?? null), self::string($input['extension'] ?? null), self::string($input['service'] ?? null), lenient: true);
        } catch (ValidationException $exception) {
            $field = array_key_first($exception->errors());
            $issues[] = ['path' => $path, 'code' => 'invalid', 'field' => $field === null ? null : (string) $field];

            return false;
        }

        if (! $normalised->isValid) {
            $issues[] = ['path' => $path, 'code' => 'invalid', 'field' => 'value'];
        }

        $point = $contact->contactPoints()->where('kind', $kind)->where('comparison_key', $normalised->comparisonKey)->first();
        $point ??= $contact->contactPoints()->make(['kind' => $kind, ...$normalised->columns(), 'purposes' => []]);
        $point->purposes = Purposes::union('contact_points', $point->purposeList(), self::strings($input['purposes'] ?? []));

        if (array_key_exists('label', $input)) {
            $point->label = self::string($input['label']);
        }

        if (($input['primary'] ?? false) === true) {
            $point->is_primary = true;
        }

        $changed = $point->isDirty() || ! $point->exists;

        if ($changed) {
            $point->save();
        }

        $verifiedAt = $input['verified_at'] ?? null;

        if ($verifiedAt instanceof DateTimeInterface || is_string($verifiedAt)) {
            $at = Carbon::parse($verifiedAt);

            if ($point->verified_at?->equalTo($at) !== true) {
                $this->verification->execute($point, new RecordContactPointVerificationData($at, self::string($input['verification_source'] ?? null) ?? 'import'));
                $changed = true;
            }
        }

        return $changed;
    }

    private static function string(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $values): array
    {
        return array_values(array_filter(is_array($values) ? $values : [], is_string(...)));
    }
}
