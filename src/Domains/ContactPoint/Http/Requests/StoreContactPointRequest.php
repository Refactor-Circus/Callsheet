<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\AddContactPointAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\AddContactPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Resources\ContactPointResource;
use RefactorCircus\Callsheet\Http\Request;

final class StoreContactPointRequest extends Request
{
    public function authorize(): bool
    {
        return $this->changeable('update', $this->contact());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return AddContactPointData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(AddContactPointAction::class)->execute($this->contact(), AddContactPointData::fromValidated($validated));

        return (new ContactPointResource($result))->response()->setStatusCode(201);
    }
}
