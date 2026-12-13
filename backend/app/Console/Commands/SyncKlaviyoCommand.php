<?php

namespace App\Console\Commands;

use App\Jobs\SyncEmailContactsToKlaviyo;
use Illuminate\Console\Command;

/** Hourly (M6-S10): queue the website e-mail contacts → Klaviyo sync. `--now` runs it in this process. */
class SyncKlaviyoCommand extends Command
{
    protected $signature = 'klaviyo:sync-contacts {--now : Run in this process instead of queueing}';

    protected $description = 'Push website e-mail contacts to Klaviyo and pull its unsubscribes';

    public function handle(): int
    {
        if ($this->option('now')) {
            SyncEmailContactsToKlaviyo::dispatchSync();
            $this->info('Klaviyo sync ran (see the log for counts).');
        } else {
            SyncEmailContactsToKlaviyo::dispatch();
            $this->info('Klaviyo sync queued.');
        }

        return self::SUCCESS;
    }
}
