<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Http\Requests;

use Illuminate\Http\Response;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Interchange\Actions\ExportContactsAction;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportContactsData;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportedContactsData;
use RefactorCircus\Callsheet\Http\Request;
use RefactorCircus\Callsheet\Support\Results;

final class ExportContactsRequest extends Request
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
        return ExportContactsData::rules();
    }

    public function persist(): Response
    {
        $validated = $this->validated();
        $result = app(ExportContactsAction::class)->execute($this->viewer(), ExportContactsData::fromValidated($validated));

        $exported = Results::of($result, ExportedContactsData::class);

        return response($exported->body, 200, ['Content-Type' => $exported->mediaType, 'Content-Disposition' => 'attachment; filename="contacts.'.($exported->mediaType === 'application/vcard+json' ? 'json' : 'vcf').'"']);
    }
}
