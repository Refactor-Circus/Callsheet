<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Contact\Actions\ShowSelfAction;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Http\Request;

final class ShowSelfRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize();
    }

    public function persist(): JsonResponse
    {
        $result = app(ShowSelfAction::class)->execute($this->viewer());

        return (new ContactResource($result))->response()->setStatusCode(200);
    }
}
