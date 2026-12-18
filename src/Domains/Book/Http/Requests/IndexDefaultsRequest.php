<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Actions\ListDefaultsAction;
use RefactorCircus\Callsheet\Domains\Book\Data\ListDefaultsData;
use RefactorCircus\Callsheet\Domains\Book\Resources\DefaultAddressResource;
use RefactorCircus\Callsheet\Http\Request;

final class IndexDefaultsRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->holderAllowed();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ListDefaultsData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(ListDefaultsAction::class)->execute($this->viewer(), ListDefaultsData::fromValidated($validated));

        return DefaultAddressResource::collection($result)->response();
    }
}
