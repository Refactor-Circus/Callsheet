<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Address\Actions\ApplyAddressSuggestionAction;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Http\Request;

final class ApplyAddressSuggestionRequest extends Request
{
    public function authorize(): bool
    {
        return $this->changeable('update', $this->address());
    }

    public function persist(): JsonResponse
    {
        $result = app(ApplyAddressSuggestionAction::class)->execute($this->address());

        return (new AddressResource($result))->response();
    }
}
