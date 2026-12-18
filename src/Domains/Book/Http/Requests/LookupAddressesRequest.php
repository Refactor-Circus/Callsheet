<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Actions\LookupAddressesAction;
use RefactorCircus\Callsheet\Domains\Book\Data\LookupData;
use RefactorCircus\Callsheet\Domains\Book\Resources\LookupRowResource;
use RefactorCircus\Callsheet\Http\Request;

final class LookupAddressesRequest extends Request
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
        return LookupData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(LookupAddressesAction::class)->execute($this->viewer(), LookupData::fromValidated($validated));

        return LookupRowResource::collection($result)->response();
    }
}
