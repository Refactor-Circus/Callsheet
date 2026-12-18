<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Console\Commands;

use Illuminate\Console\Command;

class CallsheetCommand extends Command
{
    /**
     * The command signature.
     */
    protected $signature = 'callsheet:placeholder';

    /**
     * The command description.
     */
    protected $description = 'Placeholder Artisan command shipped by the package callsheet.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->line('Callsheet placeholder command executed.');

        return self::SUCCESS;
    }
}
