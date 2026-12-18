<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Address\Actions\CreateAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Data\CreateAddressData;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Http\Request;

final class StoreAddressRequest extends Request
{
    public function authorize(): bool
    {
        return $this->changeable('update', $this->contact());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return CreateAddressData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(CreateAddressAction::class)->execute($this->contact(), CreateAddressData::fromValidated($validated));

        return (new AddressResource($result))->response()->setStatusCode(201);
    }
}
