<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Book\Actions\FindDuplicateContactsAction;
use RefactorCircus\Callsheet\Domains\Book\Data\FindDuplicateContactsData;
use RefactorCircus\Callsheet\Domains\Book\Resources\DuplicateCandidateResource;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Http\Request;

final class FindDuplicateContactsRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('viewAny', ContactModel::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return FindDuplicateContactsData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(FindDuplicateContactsAction::class)->execute($this->viewer(), FindDuplicateContactsData::fromValidated($validated));

        return DuplicateCandidateResource::collection($result)->response();
    }
}
