<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy\Console\Commands;

use Illuminate\Console\Command;
use RefactorCircus\Callsheet\Domains\Privacy\Actions\PruneContactsAction;

final class PruneCallsheetCommand extends Command
{
    protected $signature = 'callsheet:prune';

    protected $description = 'Delete inactive contacts and expired address verification results';

    public function handle(PruneContactsAction $prune): int
    {
        $counts = $prune->execute();
        $contacts = is_array($counts) && is_int($counts['contacts'] ?? null) ? $counts['contacts'] : 0;
        $verifications = is_array($counts) && is_int($counts['verifications'] ?? null) ? $counts['verifications'] : 0;

        $this->components->info("Pruned {$contacts} inactive contacts and {$verifications} expired verification results.");

        return self::SUCCESS;
    }
}
