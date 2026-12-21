<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Privacy\Actions\ExportSubjectDataAction;
use RefactorCircus\Callsheet\Domains\Privacy\Data\SubjectExportData;
use RefactorCircus\Callsheet\Http\Request;
use RefactorCircus\Callsheet\Support\Results;

final class ExportSubjectDataRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->user() instanceof Model;
    }

    public function persist(): JsonResponse
    {
        $result = app(ExportSubjectDataAction::class)->execute($this->user());

        $export = Results::of($result, SubjectExportData::class);

        return response()->json(['data' => $export->json, 'vcard' => $export->vcard]);
    }
}
