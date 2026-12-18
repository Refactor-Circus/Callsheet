<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Address\Actions\ListAddressesAction;
use RefactorCircus\Callsheet\Domains\Address\Data\ListAddressesData;
use RefactorCircus\Callsheet\Domains\Address\Data\ListedAddressesData;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Address\Resources\AddressResource;
use RefactorCircus\Callsheet\Domains\Book\Resources\ResolvedAddressResource;
use RefactorCircus\Callsheet\Http\Request;
use RefactorCircus\Callsheet\Support\Results;

final class IndexAddressesRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', AddressModel::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ListAddressesData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(ListAddressesAction::class)->execute($this->viewer(), ListAddressesData::fromValidated($validated));

        $listed = Results::of($result, ListedAddressesData::class);

        return AddressResource::collection($listed->page)->additional(['meta' => ['on_file' => $this->onFile($listed)]])->response();
    }

    /**
     * @return array<array-key, mixed>
     */
    private function onFile(ListedAddressesData $listed): array
    {
        return ResolvedAddressResource::collection($listed->onFile)->resolve($this);
    }
}
