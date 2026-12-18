<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RefactorCircus\Callsheet\Domains\Contact\Http\Requests\CopyContactRequest;
use RefactorCircus\Callsheet\Domains\Contact\Http\Requests\DestroyContactRequest;
use RefactorCircus\Callsheet\Domains\Contact\Http\Requests\IndexContactsRequest;
use RefactorCircus\Callsheet\Domains\Contact\Http\Requests\ShowContactRequest;
use RefactorCircus\Callsheet\Domains\Contact\Http\Requests\StoreContactRequest;
use RefactorCircus\Callsheet\Domains\Contact\Http\Requests\UpdateContactRequest;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;

final class ContactController
{
    public function index(IndexContactsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    public function store(StoreContactRequest $request): JsonResponse
    {
        return $request->persist();
    }

    public function show(ShowContactRequest $request, ContactModel $contact): JsonResponse|Response
    {
        return $request->persist();
    }

    public function update(UpdateContactRequest $request, ContactModel $contact): JsonResponse
    {
        return $request->persist();
    }

    public function destroy(DestroyContactRequest $request, ContactModel $contact): Response
    {
        return $request->persist();
    }

    public function copy(CopyContactRequest $request, ContactModel $contact): JsonResponse
    {
        return $request->persist();
    }
}
