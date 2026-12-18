<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Book\Actions\ResolveAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolveAddressData;
use RefactorCircus\Callsheet\Domains\Book\Resources\ResolvedAddressResource;
use RefactorCircus\Callsheet\Mcp\Request;

final class ResolveAddressMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return parent::authorize() && $this->holderAllowed();
    }

    protected function rules(): array
    {
        return ResolveAddressData::rules();
    }

    protected function respond(array $validated): ResponseFactory
    {
        $result = app(ResolveAddressAction::class)->execute($this->viewer(), ResolveAddressData::fromValidated($validated));

        return $result === null ? Response::structured(['data' => null]) : (new ResolvedAddressResource($result))->toStructuredResponse();
    }
}
