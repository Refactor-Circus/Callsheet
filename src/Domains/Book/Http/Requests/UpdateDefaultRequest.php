<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Actions\SetDefaultAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Data\SetDefaultAddressData;
use RefactorCircus\Callsheet\Domains\Book\Resources\DefaultAddressResource;
use RefactorCircus\Callsheet\Http\Request;

final class UpdateDefaultRequest extends Request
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
        return SetDefaultAddressData::rules();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['purpose' => $this->route('purpose')]);
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(SetDefaultAddressAction::class)->execute($this->viewer(), SetDefaultAddressData::fromValidated($validated));

        return (new DefaultAddressResource($result))->response();
    }
}
