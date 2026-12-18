<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support;

use RefactorCircus\Keystone\Database\Tables as KeystoneTables;

/**
 * The table each of Callsheet's records lives in, from `callsheet.tables`,
 * and the connection they live on, from `callsheet.database.connection`.
 * Models, migrations, validation rules and transactions all ask here.
 */
final class Tables extends KeystoneTables
{
    protected const string CONFIG = 'callsheet.tables';

    /**
     * @var array<string, string>
     */
    public const array DEFAULTS = [
        'contacts' => 'callsheet_contacts',
        'addresses' => 'callsheet_addresses',
        'defaults' => 'callsheet_defaults',
        'contact_points' => 'callsheet_contact_points',
    ];
}
