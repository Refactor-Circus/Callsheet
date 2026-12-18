<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Privacy\Http\Requests\EraseContactsMatchingRequest;
use RefactorCircus\Callsheet\Domains\Privacy\Http\Requests\ExportSubjectDataRequest;

final class PrivacyController
{
    public function export(ExportSubjectDataRequest $request): JsonResponse
    {
        return $request->persist();
    }

    public function eraseMatching(EraseContactsMatchingRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
