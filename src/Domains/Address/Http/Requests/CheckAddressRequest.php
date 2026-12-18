<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Address\Actions\CheckAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Data\CheckAddressData;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressCheckResource;
use RefactorCircus\Callsheet\Http\Request;

final class CheckAddressRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return CheckAddressData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(CheckAddressAction::class)->execute(CheckAddressData::fromValidated($validated));

        return (new AddressCheckResource($result))->response();
    }
}
