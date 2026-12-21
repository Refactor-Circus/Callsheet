<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Contact\Actions\CopyContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Data\CopyContactData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Mcp\Request;
use RefactorCircus\Callsheet\Support\Results;

final class CopyContactMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->viewable($this->contact()) && $this->allows('create', ContactModel::class);
    }

    protected function rules(): array
    {
        return ['contact_id' => ['required', 'string', 'size:26']] + CopyContactData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = Results::of(app(CopyContactAction::class)->execute($this->viewer(), $this->contact(), CopyContactData::fromValidated($validated)), ContactModel::class)->load(['addresses', 'contactPoints']);

        return (new ContactResource($result))->toStructuredResponse();
    }
}
