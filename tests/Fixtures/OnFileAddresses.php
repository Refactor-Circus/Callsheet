<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Tests\Fixtures;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormattedAddressData;
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressOnFileProvider;
use RefactorCircus\Callsheet\Domains\Book\Data\AddressSnapshotData;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolvedAddressData;

/**
 * A host's address on file: the billing address its ERP holds.
 */
final class OnFileAddresses implements AddressOnFileProvider
{
    public function for(Authenticatable $user, string $purpose): array
    {
        if ($purpose !== 'billing') {
            return [];
        }

        $fields = new AddressFieldsData('US', 'NY', 'New York', null, '10001', null, '350 Fifth Avenue');

        return [new ResolvedAddressData($purpose, 'erp', new AddressSnapshotData($fields, new FormattedAddressData('350 Fifth Avenue, New York, NY 10001', ['350 Fifth Avenue', 'New York, NY 10001'], ['350 FIFTH AVENUE', 'NEW YORK, NY 10001'])))];
    }
}
