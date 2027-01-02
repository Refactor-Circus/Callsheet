<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Data\SetDefaultAddressData;
use RefactorCircus\Callsheet\Domains\Book\Events\DefaultAddressSetActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\DefaultAddressSettingActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\DefaultAddressSettingFailedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Book\Services\Holders;
use RefactorCircus\Callsheet\Support\Access;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Actions\Action;
use Throwable;

final class SetDefaultAddressAction extends Action
{
    public function __construct(
        private readonly Holders $holders,
        private readonly Config $config,
    ) {}

    /**
     * Make an address the holder's default for a purpose, replacing any
     * earlier one. Refused on `address_id` when the address is not one the
     * holder's user may view, or (while `defaults.require_matching_purpose`)
     * when it is marked for other purposes only.
     */
    protected function handle(?Authenticatable $user, SetDefaultAddressData $data): DefaultAddressModel
    {
        $holder = $this->holders->resolve($user, $data->holder);

        $announced = [$this->holders->current($holder, $data->purpose), $data];

        DefaultAddressSettingActionEvent::dispatch(...$announced);

        try {
            $address = AddressModel::query()->find($data->addressId);
            $viewer = $holder instanceof Authenticatable ? $holder : $user;

            if ($address === null || ! Access::can($viewer, 'view', $address)) {
                throw ValidationException::withMessages(['address_id' => __('callsheet::validation.address_not_in_book')]);
            }

            if ($this->config->get('callsheet.defaults.require_matching_purpose') === true && ! $address->servesPurpose($data->purpose)) {
                throw ValidationException::withMessages(['address_id' => __('callsheet::validation.default_purpose', ['purpose' => $data->purpose])]);
            }

            $default = Tables::db()->transaction(fn (): DefaultAddressModel => DefaultAddressModel::query()->updateOrCreate(
                ['holder_type' => $holder->getMorphClass(), 'holder_id' => Morphs::key($holder), 'purpose' => $data->purpose],
                ['address_id' => $address->id],
            ));
        } catch (Throwable $exception) {
            DefaultAddressSettingFailedActionEvent::dispatch($exception, ...$announced);

            throw $exception;
        }

        DefaultAddressSetActionEvent::dispatch($default, $data->purpose, $address->id);

        return $default;
    }
}
