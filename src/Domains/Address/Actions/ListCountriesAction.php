<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Actions;

use RefactorCircus\Callsheet\Domains\Address\Contracts\CountryData;
use RefactorCircus\Callsheet\Domains\Address\Data\CountrySummaryData;
use RefactorCircus\Callsheet\Domains\Address\Events\CountriesListedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\CountriesListingActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\CountriesListingFailedActionEvent;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ListCountriesAction extends Action
{
    public function __construct(private readonly CountryData $countries) {}

    /**
     * The allowed countries with their names in the locale, sorted by name.
     *
     * @return list<CountrySummaryData>
     */
    protected function handle(?string $locale = null): array
    {
        CountriesListingActionEvent::dispatch($locale);

        try {
            $countries = array_map(
                fn (string $code): CountrySummaryData => new CountrySummaryData($code, $this->countries->name($code, $locale)),
                $this->countries->allowed(),
            );

            usort($countries, static fn (CountrySummaryData $a, CountrySummaryData $b): int => strcoll($a->name, $b->name));
        } catch (Throwable $exception) {
            CountriesListingFailedActionEvent::dispatch($exception, $locale);

            throw $exception;
        }

        CountriesListedActionEvent::dispatch($locale);

        return $countries;
    }
}
