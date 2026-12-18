<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RefactorCircus\Callsheet\Domains\Address\Http\Requests\ApplyAddressSuggestionRequest;
use RefactorCircus\Callsheet\Domains\Address\Http\Requests\CheckAddressRequest;
use RefactorCircus\Callsheet\Domains\Address\Http\Requests\DestroyAddressRequest;
use RefactorCircus\Callsheet\Domains\Address\Http\Requests\IndexAddressesRequest;
use RefactorCircus\Callsheet\Domains\Address\Http\Requests\ShowAddressRequest;
use RefactorCircus\Callsheet\Domains\Address\Http\Requests\StoreAddressRequest;
use RefactorCircus\Callsheet\Domains\Address\Http\Requests\UpdateAddressRequest;
use RefactorCircus\Callsheet\Domains\Address\Http\Requests\VerifyAddressRequest;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;

final class AddressController
{
    /**
     * List addresses.
     *
     * The addresses in the books the user may view, filtered by purpose, contact
     * or text, a page at a time. `meta.on_file` carries the read-only addresses
     * a host keeps on file for the purpose.
     */
    public function index(IndexAddressesRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Add an address to a contact.
     *
     * Validates the fields against the country's rules (call `GET
     * /countries/{code}` first for a non-US country).
     */
    public function store(StoreAddressRequest $request, ContactModel $contact): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Show an address.
     */
    public function show(ShowAddressRequest $request, AddressModel $address): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Update an address.
     *
     * Only the fields sent change; the result is validated against the country's
     * rules again.
     */
    public function update(UpdateAddressRequest $request, AddressModel $address): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Delete an address.
     */
    public function destroy(DestroyAddressRequest $request, AddressModel $address): Response
    {
        return $request->persist();
    }

    /**
     * Check an address without saving it.
     *
     * Validation errors, readiness per purpose and the formatted label, as an
     * address with these fields would have.
     */
    public function check(CheckAddressRequest $request): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Verify an address now.
     *
     * Runs the configured verifier synchronously. Answers 409 while
     * `callsheet.verification.driver` is null.
     */
    public function verify(VerifyAddressRequest $request, AddressModel $address): JsonResponse
    {
        return $request->persist();
    }

    /**
     * Apply the verifier's suggestion.
     *
     * Replaces the address's fields with the correction the verifier suggested.
     */
    public function applySuggestion(ApplyAddressSuggestionRequest $request, AddressModel $address): JsonResponse
    {
        return $request->persist();
    }
}
