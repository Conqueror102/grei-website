<?php

namespace App\Console\Commands;

use App\Support\OperationsMonitor;
use Illuminate\Console\Command;

class CheckOperations extends Command
{
    protected $signature = 'grei:check-operations {--alert : Notify active owners of current issues}';

    protected $description = 'Check backup freshness, storage, media and notification failures';

    public function handle(OperationsMonitor $monitor): int
    {
        $issues = $monitor->issues();
        foreach ($issues as $issue) {
            $this->warn($issue);
        }if ($this->option('alert')) {
            $monitor->alert($issues);
        }if (! $issues) {
            $this->info('No operational issues detected.');
        }

        return $issues ? self::FAILURE : self::SUCCESS;
    }
}
