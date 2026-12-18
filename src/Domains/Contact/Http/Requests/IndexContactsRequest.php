<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Contact\Actions\ListContactsAction;
use RefactorCircus\Callsheet\Domains\Contact\Data\ListContactsData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Http\Request;

final class IndexContactsRequest extends Request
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
        return ListContactsData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(ListContactsAction::class)->execute($this->viewer(), ListContactsData::fromValidated($validated));

        return ContactResource::collection($result)->response();
    }
}
