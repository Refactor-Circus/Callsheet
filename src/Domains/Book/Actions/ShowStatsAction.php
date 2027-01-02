<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use RefactorCircus\Callsheet\Domains\Address\Enums\VerificationStatus;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Data\StatsData;
use RefactorCircus\Callsheet\Domains\Book\Events\StatsShowingActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\StatsShowingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\StatsShownActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Support\Access;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ShowStatsAction extends Action
{
    /**
     * How many contacts the widgets show in each list.
     */
    private const int RECENT = 5;

    /**
     * How many scopes `contacts_by_scope` lists.
     */
    private const int SCOPES = 10;

    /**
     * Counts over the contacts the user may view: contacts, shared ones,
     * addresses by country (top 20) and verification status, contact
     * points by kind, contacts by scope, the contacts changed last, and the
     * addresses that need attention (validation issues kept from a lenient
     * import, or unverifiable).
     */
    protected function handle(?Authenticatable $user): StatsData
    {
        StatsShowingActionEvent::dispatch($user);

        try {
            $actor = Access::actor($user);
            $contacts = ContactModel::query()->visibleTo($actor);
            $addresses = AddressModel::query()->whereHas('contact', fn (Builder $contact): Builder => $contact->visibleTo($actor));
            $points = ContactPointModel::query()->whereHas('contact', fn (Builder $contact): Builder => $contact->visibleTo($actor));

            $stats = new StatsData(
                contacts: (clone $contacts)->count(),
                sharedContacts: (clone $contacts)->whereNotNull('scope_type')->count(),
                addresses: (clone $addresses)->count(),
                contactPoints: (clone $points)->count(),
                addressesByCountry: self::counts((clone $addresses)->toBase()->selectRaw('country_code as k, count(*) as c')->groupBy('country_code')->orderByDesc('c')->limit(20)->get()->all()),
                addressesByVerification: self::counts((clone $addresses)->toBase()->selectRaw("coalesce(verification_status, 'none') as k, count(*) as c")->groupBy('verification_status')->get()->all()),
                contactPointsByKind: self::counts((clone $points)->toBase()->selectRaw('kind as k, count(*) as c')->groupBy('kind')->get()->all()),
                contactsByScope: self::byScope((clone $contacts)->toBase()->selectRaw('scope_type, scope_id, count(*) as c')->groupBy('scope_type', 'scope_id')->orderByDesc('c')->orderBy('scope_type')->orderBy('scope_id')->limit(self::SCOPES)->get()->all()),
                recentContacts: self::recent((clone $contacts)->latest('updated_at')->orderByDesc('id')->limit(self::RECENT)->get()->all()),
                addressesNeedingAttention: self::needingAttention(clone $addresses)->count(),
                attentionAddresses: self::attention(self::needingAttention(clone $addresses)->with('contact')->latest('updated_at')->orderByDesc('id')->limit(self::RECENT)->get()->all()),
            );
        } catch (Throwable $exception) {
            StatsShowingFailedActionEvent::dispatch($exception, $user);

            throw $exception;
        }

        StatsShownActionEvent::dispatch($user);

        return $stats;
    }

    /**
     * Addresses kept with validation issues, or that the verifier could not
     * verify.
     *
     * @param  Builder<AddressModel>  $addresses
     * @return Builder<AddressModel>
     */
    private static function needingAttention(Builder $addresses): Builder
    {
        return $addresses->where(fn (Builder $query): Builder => $query
            ->whereNotNull('validation_issues')
            ->orWhere('verification_status', VerificationStatus::Unverifiable->value));
    }

    /**
     * @param  array<int, object>  $rows
     * @return list<array{scope_type: string|null, scope_id: string|null, count: int}>
     */
    private static function byScope(array $rows): array
    {
        $scopes = [];

        foreach ($rows as $row) {
            $type = $row->scope_type ?? null;
            $id = $row->scope_id ?? null;
            $count = $row->c ?? 0;

            $scopes[] = [
                'scope_type' => is_string($type) ? $type : null,
                'scope_id' => is_scalar($id) ? (string) $id : null,
                'count' => is_numeric($count) ? (int) $count : 0,
            ];
        }

        return $scopes;
    }

    /**
     * @param  array<int, ContactModel>  $contacts
     * @return list<array{id: string, display_name: string, kind: string, updated_at: string|null}>
     */
    private static function recent(array $contacts): array
    {
        return array_values(array_map(fn (ContactModel $contact): array => [
            'id' => $contact->id,
            'display_name' => $contact->displayName(),
            'kind' => $contact->kind->value,
            'updated_at' => $contact->updated_at?->toIso8601String(),
        ], $contacts));
    }

    /**
     * @param  array<int, AddressModel>  $addresses
     * @return list<array{id: string, contact_id: string, contact_name: string, country_code: string, reasons: list<string>}>
     */
    private static function attention(array $addresses): array
    {
        return array_values(array_map(fn (AddressModel $address): array => [
            'id' => $address->id,
            'contact_id' => $address->contact_id,
            'contact_name' => $address->contact->displayName(),
            'country_code' => $address->country_code,
            'reasons' => array_values(array_filter([
                $address->validation_issues !== null ? 'validation_issues' : null,
                $address->verification_status === VerificationStatus::Unverifiable ? 'unverifiable' : null,
            ])),
        ], $addresses));
    }

    /**
     * @param  array<int, object>  $rows
     * @return array<string, int>
     */
    private static function counts(array $rows): array
    {
        $counts = [];

        foreach ($rows as $row) {
            $key = $row->k ?? null;
            $count = $row->c ?? 0;
            $counts[is_scalar($key) ? (string) $key : 'none'] = is_numeric($count) ? (int) $count : 0;
        }

        return $counts;
    }
}
