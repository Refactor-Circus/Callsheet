<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Interchange\Actions\ExportContactsAction;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportContactsData;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportedContactsData;
use RefactorCircus\Callsheet\Mcp\Request;
use RefactorCircus\Callsheet\Support\Results;

final class ExportContactsMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', ContactModel::class);
    }

    protected function rules(): array
    {
        return ExportContactsData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(ExportContactsAction::class)->execute($this->viewer(), ExportContactsData::fromValidated($validated));

        $exported = Results::of($result, ExportedContactsData::class);

        return Response::structured(['data' => ['format' => $exported->mediaType, 'count' => $exported->count, 'body' => $exported->body]]);
    }
}
