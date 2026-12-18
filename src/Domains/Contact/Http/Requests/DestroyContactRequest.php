<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Http\Requests;

use Illuminate\Http\Response;
use RefactorCircus\Callsheet\Domains\Contact\Actions\DeleteContactAction;
use RefactorCircus\Callsheet\Http\Request;

final class DestroyContactRequest extends Request
{
    public function authorize(): bool
    {
        return $this->changeable('delete', $this->contact());
    }

    public function persist(): Response
    {
        app(DeleteContactAction::class)->execute($this->contact());

        return response()->noContent();
    }
}
