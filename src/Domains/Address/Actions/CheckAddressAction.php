<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Actions;

use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressFormatter;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressCheckOutcomeData;
use RefactorCircus\Callsheet\Domains\Address\Data\CheckAddressData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormatOptionsData;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressCheckedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressCheckingActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressCheckingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressReadiness;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressValidator;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class CheckAddressAction extends Action
{
    public function __construct(
        private readonly AddressValidator $validator,
        private readonly AddressReadiness $readiness,
        private readonly AddressFormatter $formatter,
    ) {}

    /**
     * Check fields against the country's rules without writing: the field
     * errors, readiness per purpose asked about, and the formatted address.
     */
    protected function handle(CheckAddressData $data): AddressCheckOutcomeData
    {
        AddressCheckingActionEvent::dispatch($data);

        try {
            $check = $this->validator->check($data->fields);
            $readiness = [];

            foreach ($data->purposes as $purpose) {
                $readiness[$purpose] = $this->readiness->issues($data->fields, $purpose);
            }

            $allowed = ! array_key_exists('country_code', $check->errors);
            $formatted = $allowed ? $this->formatter->format($check->fields, new FormatOptionsData(locale: $check->fields->locale)) : null;
        } catch (Throwable $exception) {
            AddressCheckingFailedActionEvent::dispatch($exception, $data);

            throw $exception;
        }

        AddressCheckedActionEvent::dispatch($data, $check->passes());

        return new AddressCheckOutcomeData($check->fields, $check->errors, $readiness, $formatted);
    }
}
