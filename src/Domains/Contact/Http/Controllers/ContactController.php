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
    /**
     * List contacts.
     *
     * The contacts the user may view, the self card first, then by name, a page
     * at a time.
     */
    public function index(IndexContactsRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Create a contact.
     *
     * With its addresses and contact points. `possible_duplicates` lists likely
     * duplicates when `callsheet.duplicates.on_create` is suggest.
     */
    public function store(StoreContactRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show a contact.
     *
     * As JSON, or as a vCard 4.0 card when the request prefers `text/vcard`.
     */
    public function show(ShowContactRequest $request, ContactModel $contact): JsonResponse|Response
    {
        return $request->persist();
    }

    /**
     * Update a contact.
     */
    public function update(UpdateContactRequest $request, ContactModel $contact): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Delete a contact.
     *
     * With its addresses, contact points and the defaults pointing at them.
     */
    public function destroy(DestroyContactRequest $request, ContactModel $contact): Response
    {
        return $request->persist();
    }

    /**
     * Copy a contact into the user's book.
     */
    public function copy(CopyContactRequest $request, ContactModel $contact): JsonResponse
    {
        return $request->persist();
    }
}
