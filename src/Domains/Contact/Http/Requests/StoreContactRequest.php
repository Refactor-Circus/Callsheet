<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Contact\Actions\CreateContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Data\CreateContactData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Http\Request;
use RefactorCircus\Callsheet\Support\Results;

final class StoreContactRequest extends Request
{
    public function authorize(): bool
    {
        return parent::authorize() && $this->allows('create', ContactModel::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return CreateContactData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = Results::of(app(CreateContactAction::class)->execute($this->viewer(), CreateContactData::fromValidated($validated)), ContactModel::class)->load(['addresses', 'contactPoints']);

        return (new ContactResource($result))->response()->setStatusCode(201);
    }
}
