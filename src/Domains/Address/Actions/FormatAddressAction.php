<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Actions;

use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressFormatter;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormatOptionsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormattedAddressData;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressFormattedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressFormattingActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressFormattingFailedActionEvent;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class FormatAddressAction extends Action
{
    public function __construct(private readonly AddressFormatter $formatter) {}

    /**
     * An address as its country writes it: one line, display lines, and a
     * postal label.
     */
    protected function handle(AddressFieldsData $fields, ?FormatOptionsData $options = null): FormattedAddressData
    {
        AddressFormattingActionEvent::dispatch($fields);

        try {
            $formatted = $this->formatter->format($fields, $options ?? new FormatOptionsData(locale: $fields->locale));
        } catch (Throwable $exception) {
            AddressFormattingFailedActionEvent::dispatch($exception, $fields);

            throw $exception;
        }

        AddressFormattedActionEvent::dispatch($fields);

        return $formatted;
    }
}
