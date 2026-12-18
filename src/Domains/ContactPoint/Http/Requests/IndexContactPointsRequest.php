<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\ListContactPointsAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Resources\ContactPointResource;
use RefactorCircus\Callsheet\Http\Request;

final class IndexContactPointsRequest extends Request
{
    public function authorize(): bool
    {
        return $this->viewable($this->contact());
    }

    public function persist(): JsonResponse
    {
        $result = app(ListContactPointsAction::class)->execute($this->contact());

        return ContactPointResource::collection($result)->response();
    }
}
