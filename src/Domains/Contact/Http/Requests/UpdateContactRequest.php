<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Contact\Actions\UpdateContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Data\UpdateContactData;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Http\Request;

final class UpdateContactRequest extends Request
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
        return UpdateContactData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(UpdateContactAction::class)->execute($this->contact(), UpdateContactData::fromValidated($validated));

        return (new ContactResource($result))->response();
    }
}
