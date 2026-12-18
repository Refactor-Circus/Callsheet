<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RefactorCircus\Callsheet\Domains\Interchange\Http\Requests\ExportContactsRequest;
use RefactorCircus\Callsheet\Domains\Interchange\Http\Requests\ImportVCardRequest;

final class InterchangeController
{
    public function export(ExportContactsRequest $request): Response
    {
        return $request->persist();
    }

    public function import(ImportVCardRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
