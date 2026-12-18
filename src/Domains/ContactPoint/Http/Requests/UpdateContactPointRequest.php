<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\UpdateContactPointAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\UpdateContactPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Resources\ContactPointResource;
use RefactorCircus\Callsheet\Http\Request;

final class UpdateContactPointRequest extends Request
{
    public function authorize(): bool
    {
        return $this->changeable('update', $this->point());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return UpdateContactPointData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(UpdateContactPointAction::class)->execute($this->point(), UpdateContactPointData::fromValidated($validated));

        return (new ContactPointResource($result))->response();
    }
}
