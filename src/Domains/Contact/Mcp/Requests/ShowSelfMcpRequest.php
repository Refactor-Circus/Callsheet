<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Contact\Actions\ShowSelfAction;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class ShowSelfMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(ShowSelfAction::class)->execute($this->viewer());

        return (new ContactResource($result))->toStructuredResponse();
    }
}
