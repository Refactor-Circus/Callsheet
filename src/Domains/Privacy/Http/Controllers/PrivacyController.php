<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Http\Controllers;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Privacy\Http\Requests\EraseContactsMatchingRequest;
use RefactorCircus\Callsheet\Domains\Privacy\Http\Requests\ExportSubjectDataRequest;

final class PrivacyController
{
    /**
     * Export the user's own data.
     *
     * The self card, the user's contacts and defaults, as JSON and as vCard.
     */
    public function export(ExportSubjectDataRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Erase contacts matching a data subject.
     *
     * Erases the contacts carrying the email or phone in the given books. The
     * identifier is never echoed.
     */
    public function eraseMatching(EraseContactsMatchingRequest $request): JsonResponse
    {
        return $request->persist();
    }
}
