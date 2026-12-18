<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\ListContactPointsAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Resources\ContactPointResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class ListContactPointsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->viewable($this->contact());
    }

    protected function rules(): array
    {
        return ['contact_id' => ['required', 'string', 'size:26']];
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(ListContactPointsAction::class)->execute($this->contact());

        return ContactPointResource::collection($result)->toStructuredResponse();
    }
}
