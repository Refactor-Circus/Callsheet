<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Http\Requests;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RefactorCircus\Callsheet\Domains\Contact\Actions\ShowContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Resources\ContactResource;
use RefactorCircus\Callsheet\Domains\Interchange\Actions\ExportContactsAction;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportContactsData;
use RefactorCircus\Callsheet\Domains\Interchange\Data\ExportedContactsData;
use RefactorCircus\Callsheet\Http\Request;
use RefactorCircus\Callsheet\Support\Results;
use RefactorCircus\Keystone\Packages\PackageRegistry;

final class ShowContactRequest extends Request
{
    public function authorize(): bool
    {
        return $this->viewable($this->contact());
    }

    public function persist(): JsonResponse|Response
    {
        if ($this->prefersVCard()) {
            return $this->vcard();
        }

        $result = app(ShowContactAction::class)->execute($this->contact(), $this->viewer());

        return (new ContactResource($result))->response();
    }

    private function prefersVCard(): bool
    {
        return app(PackageRegistry::class)->get('callsheet')->active('vcard') && $this->prefers(['application/json', 'text/vcard']) === 'text/vcard';
    }

    private function vcard(): Response
    {
        $exported = Results::of(app(ExportContactsAction::class)->execute($this->viewer(), new ExportContactsData(ids: [$this->contact()->id])), ExportedContactsData::class);

        return response($exported->body, 200, ['Content-Type' => $exported->mediaType]);
    }
}
