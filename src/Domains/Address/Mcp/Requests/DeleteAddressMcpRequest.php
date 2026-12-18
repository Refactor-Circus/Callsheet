<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Mcp\Requests;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use RefactorCircus\Callsheet\Domains\Address\Actions\DeleteAddressAction;
use RefactorCircus\Callsheet\Mcp\Request;

final class DeleteAddressMcpRequest extends Request
{
    protected function authorize(): bool
    {
        return $this->changeable('delete', $this->address());
    }

    protected function rules(): array
    {
        return ['address_id' => ['required', 'string', 'size:26']];
    }

    protected function respond(array $validated): ResponseFactory
    {
        app(DeleteAddressAction::class)->execute($this->address());

        return Response::structured(['data' => ['deleted' => true]]);
    }
}
