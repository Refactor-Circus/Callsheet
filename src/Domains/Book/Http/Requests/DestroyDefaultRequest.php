<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Requests;

use Illuminate\Http\Response;
use RefactorCircus\Callsheet\Domains\Book\Actions\ClearDefaultAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Data\ClearDefaultAddressData;
use RefactorCircus\Callsheet\Http\Request;

final class DestroyDefaultRequest extends Request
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
        return ClearDefaultAddressData::rules();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['purpose' => $this->route('purpose')]);
    }

    public function persist(): Response
    {
        $validated = $this->validated();
        app(ClearDefaultAddressAction::class)->execute($this->viewer(), ClearDefaultAddressData::fromValidated($validated));

        return response()->noContent();
    }
}
