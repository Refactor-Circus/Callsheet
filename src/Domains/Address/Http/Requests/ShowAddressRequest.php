<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Address\Actions\ShowAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Http\Request;

final class ShowAddressRequest extends Request
{
    public function authorize(): bool
    {
        return $this->viewable($this->address());
    }

    public function persist(): JsonResponse
    {
        $result = app(ShowAddressAction::class)->execute($this->address(), $this->viewer());

        return (new AddressResource($result))->response();
    }
}
