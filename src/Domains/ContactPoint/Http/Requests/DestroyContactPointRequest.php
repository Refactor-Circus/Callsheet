<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Http\Requests;

use Illuminate\Http\Response;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\RemoveContactPointAction;
use RefactorCircus\Callsheet\Http\Request;

final class DestroyContactPointRequest extends Request
{
    public function authorize(): bool
    {
        return $this->changeable('delete', $this->point());
    }

    public function persist(): Response
    {
        app(RemoveContactPointAction::class)->execute($this->point());

        return response()->noContent();
    }
}
