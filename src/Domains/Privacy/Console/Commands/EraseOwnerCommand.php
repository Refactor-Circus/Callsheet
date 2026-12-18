<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Callsheet\Domains\Privacy\Actions\EraseOwnerDataAction;
use RefactorCircus\Callsheet\Domains\Privacy\Data\EraseOwnerData;

final class EraseOwnerCommand extends Command
{
    protected $signature = 'callsheet:erase-owner {type : The owner\'s morph type} {id : The owner\'s id} {--force : Skip the confirmation}';

    protected $description = 'Erase everything an owner has in the address book';

    public function handle(EraseOwnerDataAction $erase): int
    {
        $data = EraseOwnerData::from(['owner_type' => $this->argument('type'), 'owner_id' => $this->argument('id')]);

        if (! $this->option('force') && ! $this->confirm("Erase all address book data of {$data->ownerType} {$data->ownerId}?")) {
            return self::FAILURE;
        }

        $counts = $erase->execute($data);
        $contacts = is_array($counts) && is_int($counts['contacts'] ?? null) ? $counts['contacts'] : 0;

        $this->components->info("Erased {$contacts} contacts.");

        return self::SUCCESS;
    }
}
