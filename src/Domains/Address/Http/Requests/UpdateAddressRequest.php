<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Address\Actions\UpdateAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Data\UpdateAddressData;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Http\Request;

final class UpdateAddressRequest extends Request
{
    public function authorize(): bool
    {
        return $this->changeable('update', $this->address());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return UpdateAddressData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(UpdateAddressAction::class)->execute($this->address(), UpdateAddressData::fromValidated($validated));

        return (new AddressResource($result))->response();
    }
}
