<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Http\Requests;

use Illuminate\Http\Response;
use RefactorCircus\Callsheet\Domains\Address\Actions\DeleteAddressAction;
use RefactorCircus\Callsheet\Http\Request;

final class DestroyAddressRequest extends Request
{
    public function authorize(): bool
    {
        return $this->changeable('delete', $this->address());
    }

    public function persist(): Response
    {
        app(DeleteAddressAction::class)->execute($this->address());

        return response()->noContent();
    }
}
