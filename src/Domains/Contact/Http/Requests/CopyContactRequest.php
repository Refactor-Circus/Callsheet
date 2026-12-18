<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Contact\Actions\CopyContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Data\CopyContactData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Http\Request;
use RefactorCircus\Callsheet\Support\Results;

final class CopyContactRequest extends Request
{
    public function authorize(): bool
    {
        return $this->viewable($this->contact()) && $this->allows('create', ContactModel::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return CopyContactData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = Results::of(app(CopyContactAction::class)->execute($this->viewer(), $this->contact(), CopyContactData::fromValidated($validated)), ContactModel::class)->load(['addresses', 'contactPoints']);

        return (new ContactResource($result))->response()->setStatusCode(201);
    }
}
