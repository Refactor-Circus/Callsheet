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
    public function index(IndexAddressesRequest $request): JsonResponse
    {
        return $request->persist();
    }

    public function store(StoreAddressRequest $request, ContactModel $contact): JsonResponse
    {
        return $request->persist();
    }

    public function show(ShowAddressRequest $request, AddressModel $address): JsonResponse
    {
        return $request->persist();
    }

    public function update(UpdateAddressRequest $request, AddressModel $address): JsonResponse
    {
        return $request->persist();
    }

    public function destroy(DestroyAddressRequest $request, AddressModel $address): Response
    {
        return $request->persist();
    }

    public function check(CheckAddressRequest $request): JsonResponse
    {
        return $request->persist();
    }

    public function verify(VerifyAddressRequest $request, AddressModel $address): JsonResponse
    {
        return $request->persist();
    }

    public function applySuggestion(ApplyAddressSuggestionRequest $request, AddressModel $address): JsonResponse
    {
        return $request->persist();
    }
}
