<?php

namespace App\Jobs;

use App\Services\Klaviyo\EmailContactKlaviyoSync;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * Hourly push of website e-mail contacts to Klaviyo (M6-S10) — see EmailContactKlaviyoSync.
 * Unique (one run at a time); a network error, 429 or 5xx throws and the run is retried; nothing is
 * marked as sent for a batch Klaviyo did not accept. Logs counts only, never e-mails.
 */
class SyncEmailContactsToKlaviyo implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    /** Below the Redis `retry_after` (150 s, config/queue.php) so a slow run is never started twice. */
    public int $timeout = 120;

    public int $uniqueFor = 3600;

    public function handle(EmailContactKlaviyoSync $sync): void
    {
        $result = $sync->run();
        if ($result === null) {
            Log::info('Klaviyo sync skipped: KLAVIYO_PRIVATE_KEY / KLAVIYO_LIST_ID not set.');

            return;
        }
        Log::info('Klaviyo sync done.', $result);
    }
}
