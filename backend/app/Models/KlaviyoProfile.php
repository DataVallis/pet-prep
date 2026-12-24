<?php

namespace App\Models;

use App\Jobs\DeleteKlaviyoProfile;
use App\Services\Klaviyo\KlaviyoClient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * What the sync last sent to Klaviyo for one address (M6-S19). Written only by
 * EmailContactKlaviyoSync and, for `excluded_at`, by exclude() (a contact erased in /admin, »Klaviyo: stop« on a user).
 *
 * @property int $id
 * @property string $email lower-case
 * @property string|null $payload_hash sha256 of the last properties + lists accepted by Klaviyo
 * @property list<string> $lists keys of KlaviyoCatalog::LISTS already handled for this address
 * @property Carbon|null $synced_at
 * @property Carbon|null $excluded_at erased or objected: sign-ups up to this moment never count again
 */
class KlaviyoProfile extends Model
{
    /** @var array<string, mixed> */
    protected $guarded = [];

    /** @var array<string, mixed> */
    protected $attributes = ['lists' => '[]'];

    /**
     * Delete the Klaviyo profile of this address and never send it again (an erasure or an objection
     * of a person whose app account stays). The app account is marked too, so a changed e-mail does
     * not bring it back. A NEW sign-up on the website is sent again, but only what it says itself:
     * no older consent and nothing from the app account; a NEW consent in the app lifts that.
     */
    public static function exclude(string $email): void
    {
        $email = strtolower(trim($email));
        User::whereRaw('lower(email) = ?', [$email])->update(['klaviyo_opted_out_at' => now(), 'news_consent_at' => null, 'news_consent_version' => null]);
        self::updateOrCreate(['email' => $email], ['payload_hash' => null, 'lists' => [], 'excluded_at' => now()]);
        // Later, so an import Klaviyo is still working on cannot recreate the profile.
        if (app(KlaviyoClient::class)->hasKey()) {
            DeleteKlaviyoProfile::dispatch($email)->delay(now()->addMinutes(10))->afterCommit();
        } else {
            Log::warning('A person withdrew or objected while KLAVIYO_PRIVATE_KEY is not set on the server — if the address is in Klaviyo (website early access), delete it there by hand.');
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['lists' => 'array', 'synced_at' => 'datetime', 'excluded_at' => 'datetime'];
    }
}
