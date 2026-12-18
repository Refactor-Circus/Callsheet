<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressValidator;

/**
 * After a country-data upgrade, lists stored addresses that no longer pass
 * their country's rules (a renamed province, a new postal format).
 */
final class AuditAddressesCommand extends Command
{
    protected $signature = 'callsheet:audit-addresses {--country= : Only this ISO 3166-1 alpha-2 country}';

    protected $description = 'List stored addresses that no longer pass their country rules';

    public function handle(AddressValidator $validator): int
    {
        $rows = [];
        $country = $this->option('country');
        $query = AddressModel::query()->orderBy('id');

        if (is_string($country) && $country !== '') {
            $query->where('country_code', strtoupper($country));
        }

        foreach ($query->lazy() as $address) {
            $check = $validator->check($address->fields());

            if (! $check->passes()) {
                $rows[] = [$address->id, $address->country_code, implode(', ', array_keys($check->errors))];
            }
        }

        $this->table(['Address', 'Country', 'Failing fields'], $rows);
        $this->components->info(count($rows).' addresses no longer pass their country rules.');

        return self::SUCCESS;
    }
}
