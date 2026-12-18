<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Actions\ResolveAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolveAddressData;
use RefactorCircus\Callsheet\Domains\Book\Resources\ResolvedAddressResource;
use RefactorCircus\Callsheet\Http\Request;

final class ShowResolvedAddressRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->holderAllowed();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ResolveAddressData::rules();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['purpose' => $this->route('purpose')]);
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(ResolveAddressAction::class)->execute($this->viewer(), ResolveAddressData::fromValidated($validated));

        return $result === null ? response()->json(['data' => null]) : (new ResolvedAddressResource($result))->response();
    }
}
