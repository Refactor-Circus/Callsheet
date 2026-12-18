<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Data\StatsData;
use RefactorCircus\Callsheet\Domains\Book\Events\StatsShowingActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\StatsShownActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Support\Access;
use RefactorCircus\Keystone\Actions\Action;

final class ShowStatsAction extends Action
{
    /**
     * Counts over the contacts the user may view: contacts, shared ones,
     * addresses by country (top 20) and verification status, and contact
     * points by kind.
     */
    protected function handle(?Authenticatable $user): StatsData
    {
        StatsShowingActionEvent::dispatch($user);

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
        );

        StatsShownActionEvent::dispatch($user);

        return $stats;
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
