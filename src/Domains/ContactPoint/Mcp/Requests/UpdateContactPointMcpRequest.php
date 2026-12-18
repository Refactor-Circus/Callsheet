<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Requests;

use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\UpdateContactPointAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\UpdateContactPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Resources\ContactPointResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class UpdateContactPointMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->changeable('update', $this->point());
    }

    protected function rules(): array
    {
        return ['contact_point_id' => ['required', 'string', 'size:26']] + UpdateContactPointData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(UpdateContactPointAction::class)->execute($this->point(), UpdateContactPointData::fromValidated($validated));

        return (new ContactPointResource($result))->toStructuredResponse();
    }
}
