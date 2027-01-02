<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Actions;

use Illuminate\Database\Eloquent\Builder;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Privacy\Events\ContactsPrunedActionEvent;
use RefactorCircus\Callsheet\Domains\Privacy\Events\ContactsPruningActionEvent;
use RefactorCircus\Callsheet\Domains\Privacy\Events\ContactsPruningFailedActionEvent;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class PruneContactsAction extends Action
{
    /**
     * Retention (D-018): delete contacts untouched (not updated, not
     * resolved for use) for `retention.contacts_inactive_days` (never while
     * null; self cards are kept), and clear verification results past their
     * `verification_retain_until`.
     *
     * @return array{contacts: int, verifications: int}
     */
    protected function handle(): array
    {
        $announced = [now()->toIso8601String()];

        ContactsPruningActionEvent::dispatch(...$announced);

        try {
            $days = config('callsheet.retention.contacts_inactive_days');

            /** @var array{contacts: int, verifications: int} $counts */
            $counts = Tables::db()->transaction(function () use ($days): array {
                $deleted = 0;

                if (is_int($days) && $days > 0) {
                    $cutoff = now()->subDays($days);
                    $stale = ContactModel::query()
                        ->whereNull('self_key')
                        ->where('updated_at', '<', $cutoff)
                        ->where(fn (Builder $query): Builder => $query->whereNull('last_used_at')->orWhere('last_used_at', '<', $cutoff));

                    DefaultAddressModel::query()->whereIn('address_id', AddressModel::query()->whereIn('contact_id', (clone $stale)->select('id'))->select('id'))->delete();
                    $deleted = self::count((clone $stale)->delete());
                }

                $cleared = AddressModel::query()
                    ->whereNotNull('verification_retain_until')
                    ->where('verification_retain_until', '<', now())
                    ->update(array_fill_keys(AddressModel::VERIFICATION_COLUMNS, null));

                return ['contacts' => $deleted, 'verifications' => $cleared];
            });
        } catch (Throwable $exception) {
            ContactsPruningFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        ContactsPrunedActionEvent::dispatch($counts['contacts'], $counts['verifications']);

        return $counts;
    }

    private static function count(mixed $deleted): int
    {
        return is_int($deleted) ? $deleted : 0;
    }
}
