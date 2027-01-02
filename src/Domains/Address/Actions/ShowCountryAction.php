<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Actions;

use RefactorCircus\Callsheet\Domains\Address\Contracts\CountryData;
use RefactorCircus\Callsheet\Domains\Address\Data\CountryFormatData;
use RefactorCircus\Callsheet\Domains\Address\Events\CountryShowingActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\CountryShowingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\CountryShownActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Exceptions\CountryNotFoundException;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class ShowCountryAction extends Action
{
    public function __construct(private readonly CountryData $countries) {}

    /**
     * A country's address format and subdivisions, for building a form.
     *
     * @throws CountryNotFoundException for a country the book does not allow
     */
    protected function handle(string $code, ?string $locale = null): CountryFormatData
    {
        $code = strtoupper($code);

        CountryShowingActionEvent::dispatch($code, $locale);

        try {
            if (! in_array($code, $this->countries->allowed(), true)) {
                throw CountryNotFoundException::for($code);
            }

            $country = new CountryFormatData(
                $this->countries->format($code, $locale),
                $this->countries->subdivisions($code, [], $locale),
            );
        } catch (Throwable $exception) {
            CountryShowingFailedActionEvent::dispatch($exception, $code, $locale);

            throw $exception;
        }

        CountryShownActionEvent::dispatch($code, $locale);

        return $country;
    }
}
