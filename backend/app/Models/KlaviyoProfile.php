<?php

namespace App\Models;

use App\Jobs\DeleteKlaviyoProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What the sync last sent to Klaviyo for one address (M6-S19). Written only by
 * EmailContactKlaviyoSync and, for `excluded_at`, by exclude() (a contact erased in /admin, »Klaviyo: stop« on a user).
 *
 * @property int $id
 * @property string $email lower-case
 * @property string|null $payload_hash sha256 of the last properties + lists accepted by Klaviyo
 * @property list<string> $lists keys of KlaviyoCatalog::LISTS already handled for this address
 * @property Carbon|null $synced_at
 * @property Carbon|null $excluded_at erased on request while the app account stays: never sent again
 */
class KlaviyoProfile extends Model
{
    /** @var array<string, mixed> */
    protected $guarded = [];

    /** @var array<string, mixed> */
    protected $attributes = ['lists' => '[]'];

    /**
     * Never send this address again and delete its Klaviyo profile (an erasure or an objection of a
     * person whose app account stays). Only a new sign-up on the website lifts it.
     */
    public static function exclude(string $email): void
    {
        $email = strtolower(trim($email));
        self::updateOrCreate(['email' => $email], ['payload_hash' => null, 'lists' => [], 'excluded_at' => now()]);
        // Later, so an import Klaviyo is still working on cannot recreate the profile.
        DeleteKlaviyoProfile::dispatch($email)->delay(now()->addMinutes(10))->afterCommit();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['lists' => 'array', 'synced_at' => 'datetime', 'excluded_at' => 'datetime'];
    }
}
