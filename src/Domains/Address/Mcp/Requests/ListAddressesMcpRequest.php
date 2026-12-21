<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Address\Actions\ListAddressesAction;
use RefactorCircus\Callsheet\Domains\Address\Data\ListAddressesData;
use RefactorCircus\Callsheet\Domains\Address\Data\ListedAddressesData;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Domains\Book\Resources\ResolvedAddressResource;
use RefactorCircus\Callsheet\Mcp\Request;
use RefactorCircus\Callsheet\Support\Results;

final class ListAddressesMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', AddressModel::class);
    }

    protected function rules(): array
    {
        return ListAddressesData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(ListAddressesAction::class)->execute($this->viewer(), ListAddressesData::fromValidated($validated));

        $listed = Results::of($result, ListedAddressesData::class);
        $response = AddressResource::collection($listed->page)->toStructuredResponse()->getStructuredContent();
        $response['meta'] = [...(is_array($response['meta'] ?? null) ? $response['meta'] : []), 'on_file' => $this->onFile($listed)];

        return Response::structured($response);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function onFile(ListedAddressesData $listed): array
    {
        return ResolvedAddressResource::collection($listed->onFile)->resolve(request());
    }
}
