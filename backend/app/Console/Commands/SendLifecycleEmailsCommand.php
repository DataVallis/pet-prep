<?php

namespace App\Console\Commands;

use App\Services\Lifecycle\LifecycleEmailService;
use Illuminate\Console\Command;

/** M6-S20: queue the due service e-mails to parents (every 15 minutes); `emails:send` sends them. */
class SendLifecycleEmailsCommand extends Command
{
    protected $signature = 'emails:lifecycle';

    protected $description = 'Queue the service e-mails to parents: trial ending / ended, nobody cared for the pet, challenge finished';

    public function handle(LifecycleEmailService $emails): int
    {
        $queued = array_filter($emails->processDue());
        if ($queued !== []) {
            $this->info(collect($queued)->map(fn (int $n, string $kind): string => "{$kind} {$n}")->implode(', '));
        }

        return self::SUCCESS;
    }
}
