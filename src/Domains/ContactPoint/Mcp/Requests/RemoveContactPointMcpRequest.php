<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\RemoveContactPointAction;
use RefactorCircus\Callsheet\Mcp\Request;

final class RemoveContactPointMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->changeable('delete', $this->point());
    }

    protected function rules(): array
    {
        return ['contact_point_id' => ['required', 'string', 'size:26']];
    }

    protected function respond(array $validated): ResponseFactory
    {
        app(RemoveContactPointAction::class)->execute($this->point());

        return Response::structured(['data' => ['deleted' => true]]);
    }
}
