<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Mcp\Requests;

use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Privacy\Actions\ExportSubjectDataAction;
use RefactorCircus\Callsheet\Domains\Privacy\Data\SubjectExportData;
use RefactorCircus\Callsheet\Mcp\Request;
use RefactorCircus\Callsheet\Support\Results;

final class ExportMyDataMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->user() instanceof Model;
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(ExportSubjectDataAction::class)->execute($this->user());

        $export = Results::of($result, SubjectExportData::class);

        return Response::structured(['data' => $export->json, 'vcard' => $export->vcard]);
    }
}
