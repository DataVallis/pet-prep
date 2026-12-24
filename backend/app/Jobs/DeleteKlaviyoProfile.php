<?php

namespace App\Jobs;

use App\Models\KlaviyoProfile;
use App\Services\Klaviyo\KlaviyoClient;
use App\Services\Klaviyo\KlaviyoException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * A website e-mail contact was deleted in /admin (the person asked):
 * ask Klaviyo to delete the profile too (M6-S10). The e-mail is personal data — encrypted payload,
 * never logged. Retried with a long backoff; still failing → error in the log (no address) so the
 * admin deletes it by hand in Klaviyo.
 */
class DeleteKlaviyoProfile implements ShouldBeEncrypted, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [60, 300, 1800, 7200];

    public function __construct(public readonly string $email) {}

    public function handle(KlaviyoClient $klaviyo): void
    {
        if (! $klaviyo->hasKey()) {
            // Visible in failed_jobs instead of a silent success (QA m3).
            $this->fail(new \RuntimeException('KLAVIYO_PRIVATE_KEY is not set — delete the profile by hand in Klaviyo.'));

            return;
        }
        $klaviyo->requestDeletion($this->email);
        // Signed up again since the deletion was asked for: the next sync sends the new sign-up afresh.
        KlaviyoProfile::where('email', $this->email)->update(['payload_hash' => null, 'lists' => '[]']);
    }

    public function failed(?\Throwable $e): void
    {
        Log::error('Klaviyo profile deletion failed after retries — delete the profile by hand in Klaviyo (Profiles → search the address the admin deleted).', ['status' => $e instanceof KlaviyoException ? $e->status : null]);
    }
}
