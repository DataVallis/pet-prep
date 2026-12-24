<?php

namespace App\Console\Commands;

use App\Jobs\SyncEmailContactsToKlaviyo;
use App\Services\Klaviyo\EmailContactKlaviyoSync;
use Illuminate\Console\Command;

/** Hourly (M6-S10): queue the e-mail → Klaviyo sync. `--now` runs it in this process; `--fresh`
 * first forgets what was sent (after switching to another Klaviyo account). */
class SyncKlaviyoCommand extends Command
{
    protected $signature = 'klaviyo:sync-contacts {--now : Run in this process instead of queueing} {--fresh : Forget what was already sent and send everything again}';

    protected $description = 'Push e-mail contacts and app parents to Klaviyo and pull its unsubscribes';

    public function handle(EmailContactKlaviyoSync $sync): int
    {
        if ($this->option('fresh')) {
            $sync->forgetState();
        }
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
