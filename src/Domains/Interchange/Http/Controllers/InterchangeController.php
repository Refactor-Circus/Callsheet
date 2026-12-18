<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RefactorCircus\Callsheet\Domains\Interchange\Http\Requests\ExportContactsRequest;
use RefactorCircus\Callsheet\Domains\Interchange\Http\Requests\ImportVCardRequest;

final class InterchangeController
{
    /**
     * Export contacts.
     *
     * As vCard 4.0 (`text/vcard`, the default) or jCard
     * (`application/vcard+json`, `format=jcard`).
     */
    public function export(ExportContactsRequest $request): Response
    {
        return $request->persist();
    }

    /**
     * Import contacts from a vCard or jCard file.
     *
     * A multipart upload. Answers what was created, updated and skipped, and
     * each issue found.
     */
    public function import(ImportVCardRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
