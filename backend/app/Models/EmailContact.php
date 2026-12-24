<?php

namespace App\Models;

use App\Jobs\DeleteKlaviyoProfile;
use App\Services\Klaviyo\KlaviyoAudience;
use App\Services\Klaviyo\KlaviyoClient;
use Database\Factories\EmailContactFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * One e-mail address left on petprep.si (M6-S09, David 2026-11-17: all e-mails in ONE segmented
 * store). Unique, lower-case. Written only by EmailSignupService; list / detail / CSV / delete in
 * /admin (superadmin). Never deleted automatically (David 2026-11-15): a contact — and its
 * signups, ON DELETE CASCADE — goes only when the person asks.
 *
 * `consent_version` / `consented_at` of the contact are the HIGHEST-RANKED consent ever given — NOT a
 * per-purpose consent. Consent per purpose (newsletter vs early access) for the Klaviyo sync (M6-S10)
 * is read from the signup rows (`email_signups.consent_version` + `purpose`). A repeat
 * signup never clears `unsubscribed_at`.
 *
 * `provider_synced_at` = when EmailContactKlaviyoSync (M6-S10, hourly) last sent the contact to
 * Klaviyo (display only; what changed is decided by the hash in `klaviyo_profiles`, M6-S19).
 * `unsubscribed_at` is written by that sync from Klaviyo's suppressions. Deleting a contact asks
 * Klaviyo to delete the profile too (DeleteKlaviyoProfile, after commit, 10 min delay).
 *
 * @property int $id
 * @property string $email lower-case
 * @property Carbon $first_seen_at
 * @property Carbon $last_seen_at
 * @property int $signups_count
 * @property string $consent_version
 * @property Carbon $consented_at
 * @property Carbon|null $unsubscribed_at
 * @property Carbon|null $provider_synced_at
 * @property Carbon $created_at
 * @property-read Collection<int, EmailSignup> $signups
 */
class EmailContact extends Model
{
    /** @use HasFactory<EmailContactFactory> */
    use HasFactory;

    /**
     * Versions of the consent sentence the website may show, OLDEST FIRST: `2026-11` = the newsletter
     * sentence (THREEJS_OPPORTUNITIES T9), `ea-2026-11` = the early-access form's own sentence (website
     * PR #463). A new wording is appended here; the contact's stored consent is only ever replaced by
     * a later entry (every signup row keeps the exact version it was given under).
     *
     * @var list<string>
     */
    public const CONSENT_VERSIONS = ['2026-11', 'ea-2026-11'];

    /**
     * Set before delete() when the contact goes only because an app parent withdrew »Obvestite me«
     * (Phase2InterestService) — not because the person asked to be erased.
     */
    public bool $withdrawnOnly = false;

    /** @var list<string> */
    protected $fillable = [
        'email', 'first_seen_at', 'last_seen_at', 'signups_count', 'consent_version', 'consented_at',
        'unsubscribed_at', 'provider_synced_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'consented_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'provider_synced_at' => 'datetime',
            'signups_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // The person asked to be erased (M6-S10): Klaviyo may hold the address even when this sync
        // never sent it (the website subscribes early access itself), so ask Klaviyo to delete the
        // profile for every deleted contact. 10 min later, so Klaviyo's own asynchronous import /
        // subscribe jobs from a run moments ago cannot recreate it afterwards.
        static::deleted(function (EmailContact $contact) {
            $isParent = app(KlaviyoAudience::class)->parents()->whereRaw('lower(email) = ?', [$contact->email])->exists();
            if ($contact->withdrawnOnly && $isParent) {
                return; // Not an erasure: the next sync updates the parent's profile.
            }
            if ($isParent) {
                // Erased on request, but the app account stays: the sync must not send it again (M6-S19).
                KlaviyoProfile::exclude($contact->email);

                return;
            }
            KlaviyoProfile::where('email', $contact->email)->delete();
            if (app(KlaviyoClient::class)->hasKey()) {
                DeleteKlaviyoProfile::dispatch($contact->email)->delay(now()->addMinutes(10))->afterCommit();
            } else {
                Log::warning('E-mail contact deleted while KLAVIYO_PRIVATE_KEY is not set on the server — if the address is in Klaviyo (website early access), delete it there by hand.');
            }
        });
    }

    /**
     * Oldest first, so `->last()` of a loaded relation is the latest signup.
     *
     * @return HasMany<EmailSignup, $this>
     */
    public function signups(): HasMany
    {
        return $this->hasMany(EmailSignup::class)->orderBy('id');
    }

    /** The latest signup of a contact whose `signups` are loaded (null without any). */
    public function latestSignup(): ?EmailSignup
    {
        return $this->signups->last();
    }
}
