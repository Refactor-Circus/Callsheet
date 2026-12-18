<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Http\Requests\DestroyContactPointRequest;
use RefactorCircus\Callsheet\Domains\ContactPoint\Http\Requests\IndexContactPointsRequest;
use RefactorCircus\Callsheet\Domains\ContactPoint\Http\Requests\StoreContactPointRequest;
use RefactorCircus\Callsheet\Domains\ContactPoint\Http\Requests\UpdateContactPointRequest;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;

final class ContactPointController
{
    public function index(IndexContactPointsRequest $request, ContactModel $contact): JsonResponse
    {
        return $request->persist();
    }

    public function store(StoreContactPointRequest $request, ContactModel $contact): JsonResponse
    {
        return $request->persist();
    }

    public function update(UpdateContactPointRequest $request, ContactPointModel $point): JsonResponse
    {
        return $request->persist();
    }

    public function destroy(DestroyContactPointRequest $request, ContactPointModel $point): Response
    {
        return $request->persist();
    }
}
