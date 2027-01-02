<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Data\BookData;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Domains\ContactPoint\Services\ContactPointNormaliser;
use RefactorCircus\Callsheet\Domains\Privacy\Data\EraseContactsMatchingData;
use RefactorCircus\Callsheet\Domains\Privacy\Events\ContactsMatchingErasedActionEvent;
use RefactorCircus\Callsheet\Domains\Privacy\Events\ContactsMatchingErasingActionEvent;
use RefactorCircus\Callsheet\Domains\Privacy\Events\ContactsMatchingErasingFailedActionEvent;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class EraseContactsMatchingAction extends Action
{
    public function __construct(private readonly ContactPointNormaliser $normaliser) {}

    /**
     * Erase the contacts in the given books that carry a data subject's
     * email or phone (D-018), with the defaults pointing at their
     * addresses. Answers the count per book; neither the events nor the
     * result ever carry the identifier.
     *
     * @return array<string, int> book key => contacts erased
     */
    protected function handle(EraseContactsMatchingData $data): array
    {
        $announced = [array_map(static fn (BookData $book): string => $book->key(), $data->books)];

        ContactsMatchingErasingActionEvent::dispatch(...$announced);

        try {
            $keys = $this->keys($data);

            /** @var array<string, int> $counts */
            $counts = Tables::db()->transaction(function () use ($data, $keys): array {
                $counts = [];

                foreach ($data->books as $book) {
                    $contacts = $book->contacts()->whereHas('contactPoints', function (Builder $points) use ($keys): void {
                        $points->where(function (Builder $match) use ($keys): void {
                            foreach ($keys as [$kind, $key]) {
                                $match->orWhere(fn (Builder $one): Builder => $one->where('kind', $kind)->where('comparison_key', $key));
                            }
                        });
                    });

                    DefaultAddressModel::query()
                        ->whereIn('address_id', AddressModel::query()->whereIn('contact_id', (clone $contacts)->select('id'))->select('id'))
                        ->delete();

                    $counts[$book->key()] = self::count((clone $contacts)->delete());
                }

                return $counts;
            });
        } catch (Throwable $exception) {
            ContactsMatchingErasingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        ContactsMatchingErasedActionEvent::dispatch($counts);

        return $counts;
    }

    /**
     * The comparison keys the identifiers normalise to.
     *
     * @return list<array{0: ContactPointKind, 1: string}>
     */
    private function keys(EraseContactsMatchingData $data): array
    {
        $keys = [];

        foreach ([[ContactPointKind::Email, $data->email], [ContactPointKind::Phone, $data->phone]] as [$kind, $value]) {
            if ($value === null) {
                continue;
            }

            try {
                $keys[] = [$kind, $this->normaliser->normalise($kind, $value)->comparisonKey];
            } catch (ValidationException) {
                throw ValidationException::withMessages([$kind->value => __('callsheet::validation.'.$kind->value.'_invalid')]);
            }
        }

        return $keys;
    }

    private static function count(mixed $deleted): int
    {
        return is_int($deleted) ? $deleted : 0;
    }
}
