<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Http\Requests;

use Illuminate\Http\JsonResponse;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Interchange\Actions\ImportVCardAction;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ImportedVCardData;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ImportVCardData;
use RefactorCircus\Callsheet\Http\Request;
use RefactorCircus\Callsheet\Support\Results;

final class ImportVCardRequest extends Request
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
        return ImportVCardData::rules();
    }

    public function persist(): JsonResponse
    {
        $validated = $this->validated();
        $result = app(ImportVCardAction::class)->execute($this->viewer(), ImportVCardData::fromValidated($validated));

        return response()->json(['data' => Results::of($result, ImportedVCardData::class)->toArray()]);
    }
}
