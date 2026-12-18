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
    /**
     * List a contact's contact points.
     *
     * Values are masked unless the user may update the contact.
     */
    public function index(IndexContactPointsRequest $request, ContactModel $contact): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Add a contact point.
     *
     * A phone (normalised to E.164), email, URL or handle.
     */
    public function store(StoreContactPointRequest $request, ContactModel $contact): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Update a contact point.
     */
    public function update(UpdateContactPointRequest $request, ContactPointModel $point): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Remove a contact point.
     */
    public function destroy(DestroyContactPointRequest $request, ContactPointModel $point): Response
    {
        return $request->persist();
    }
}
