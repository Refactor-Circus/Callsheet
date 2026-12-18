<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Contact\Actions\ShowContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class ShowContactMcpRequest extends Request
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
        $result = app(ShowContactAction::class)->execute($this->contact(), $this->viewer());

        return (new ContactResource($result))->toStructuredResponse();
    }
}
