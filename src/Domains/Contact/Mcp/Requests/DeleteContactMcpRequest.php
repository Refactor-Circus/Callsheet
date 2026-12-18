<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Contact\Actions\DeleteContactAction;
use RefactorCircus\Callsheet\Mcp\Request;

final class DeleteContactMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->changeable('delete', $this->contact());
    }

    protected function rules(): array
    {
        return ['contact_id' => ['required', 'string', 'size:26']];
    }

    protected function respond(array $validated): ResponseFactory
    {
        app(DeleteContactAction::class)->execute($this->contact());

        return Response::structured(['data' => ['deleted' => true]]);
    }
}
