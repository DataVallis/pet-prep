<?php

namespace App\Services\Klaviyo;

use App\Enums\UserRole;
use App\Models\ChallengeCredit;
use App\Models\ChapterCredit;
use App\Models\DevicePushToken;
use App\Models\EmailContact;
use App\Models\EmailSignup;
use App\Models\Family;
use App\Models\KlaviyoProfile;
use App\Models\RealPetSubscription;
use App\Models\User;
use App\Models\WishCredit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Who goes to Klaviyo and with what (M6-S19). David 2026-12-24: Klaviyo costs per profile and our own
 * server sends the system e-mails, so ONLY people who agreed to news are there; one profile per address.
 *
 * - Agreed = a website sign-up with a consent (one list per purpose), or the news box / switch in the
 *   app (`users.news_consent_at`, list `newsletter`; counts once the address is confirmed). An app account and »Obvestite me« are no consent.
 * - When that person is also an app parent, the profile says so (stage, animal), to write to them sensibly.
 * - Never a child, a child's data, any name, the pet's name or breed in the app, a device or an IP.
 * - Parents of internal / test families, superadmins and children are left out, also when the same
 *   address sits in a website contact.
 * - After an objection, erasure or withdrawal only NEWER consents count (KlaviyoProfile::exclude()).
 */
class KlaviyoAudience
{
    /** App parents whose account may be mentioned at Klaviyo (sent only with a consent). @return Builder<User> */
    public function parents(): Builder
    {
        return User::query()
            ->where('role', UserRole::Parent->value)
            ->where('is_superadmin', false)
            ->whereNotNull('email') // Google / Apple accounts may have none (M2-10c)
            ->whereNull('klaviyo_opted_out_at')
            ->whereHas('family', fn ($q) => $q->counted());
    }

    /**
     * The profiles of those of these addresses that may be at Klaviyo.
     *
     * @param  Collection<int, string>  $emails  lower-case
     * @return Collection<string, array{properties: array<string, mixed>, lists: array<string, Carbon>, unsubscribed: bool, app_consent_at: Carbon|null}>
     *                                                                                                                                                    keyed by e-mail; `lists` = purpose => time of the consent
     */
    public function profiles(Collection $emails): Collection
    {
        $contacts = EmailContact::with('signups')->whereIn('email', $emails)->get()->keyBy('email');
        $parents = $this->parents()->with('family')->whereIn(DB::raw('lower(users.email)'), $emails)
            ->orderBy('id')->get()->keyBy(fn (User $u) => strtolower($u->email));

        // Every account of these addresses, sendable or not: ours and children's never leave.
        $accounts = User::whereIn(DB::raw('lower(users.email)'), $emails)->with('family.users:users.id,is_superadmin')->get();
        $ours = $accounts->filter(fn (User $u) => ! $u->isParent() || $u->is_superadmin
            || $u->family?->is_internal || $u->family?->users->contains('is_superadmin', true))
            ->mapWithKeys(fn (User $u) => [strtolower($u->email) => true]);
        $cutoffs = KlaviyoProfile::whereIn('email', $emails)->whereNotNull('excluded_at')->pluck('excluded_at', 'email');
        foreach ($accounts->whereNotNull('klaviyo_opted_out_at') as $u) {
            $cutoffs[strtolower($u->email)] = $u->klaviyo_opted_out_at->max($cutoffs[strtolower($u->email)] ?? $u->klaviyo_opted_out_at);
        }
        $families = $parents->map(fn (User $u) => $u->family?->id)->filter()->unique()->values();
        $species = Family::query()->whereKey($families)->with('pets:id,family_id,species')->get()
            ->mapWithKeys(fn (Family $f) => [$f->id => $f->pets->map(fn ($p) => $p->species->value)->unique()->values()->all()]);
        $customers = $this->customerFamilies($families);
        $locales = DevicePushToken::whereIn('user_id', $parents->pluck('id'))->whereNotNull('locale')
            ->orderBy('last_seen_at')->orderBy('id')->pluck('locale', 'user_id'); // latest device wins

        return $emails->mapWithKeys(function (string $email) use ($contacts, $parents, $species, $customers, $locales, $ours, $cutoffs) {
            /** @var EmailContact|null $contact */
            $contact = $contacts->get($email);
            /** @var User|null $parent */
            $parent = $parents->get($email);
            $cutoff = $cutoffs[$email] ?? null;
            /** @var Collection<int, EmailSignup> $signups */
            $signups = ($contact?->signups ?? collect())->whereIn('consent_version', EmailContact::CONSENT_VERSIONS)
                ->filter(fn (EmailSignup $s) => $cutoff === null || $s->created_at->gt($cutoff))->values();
            // A typo at sign-up must not subscribe a stranger: the consent waits for the confirmed address.
            $appConsent = $parent?->email_verified_at !== null ? $parent->news_consent_at : null;
            $left = $contact?->unsubscribed_at;
            $back = $left !== null && $appConsent !== null && $appConsent->gt($left); // said yes in the app after leaving

            $lists = [];
            foreach (array_keys(KlaviyoCatalog::LISTS) as $purpose) {
                $at = $back ? null : $signups->firstWhere('purpose', $purpose)?->created_at;
                if ($purpose === 'newsletter') {
                    $at = $appConsent ?? $at;
                }
                if ($at !== null) {
                    $lists[$purpose] = $at;
                }
            }
            if ($lists === [] || $ours->has($email)) {
                return [];
            }
            $latest = fn (string $field) => $signups->pluck($field)->filter()->last();
            $familyId = $parent?->family?->id;
            $sources = $signups->pluck('source');
            if ($parent !== null) {
                $sources->push('app');
            }

            return [$email => [
                // Every key is always sent, null included: Klaviyo merges, so a missing key would keep an old value.
                // The first three names are shared with the website's own subscribe (its src/lib/klaviyo.ts).
                'properties' => [
                    'petprep_language' => $locales->get($parent?->id) ?? $latest('locale'),
                    'petprep_signup_page' => $latest('page_path'),
                    'petprep_breed' => $latest('breed'),
                    'petprep_species' => $signups->pluck('species')->merge($species->get($familyId, []))->filter()->unique()->sort()->values()->all(),
                    'petprep_sources' => $sources->unique()->sort()->values()->all(),
                    'petprep_signed_up_at' => ($signups->first()?->created_at ?? $appConsent)?->toIso8601String(),
                    'petprep_app_parent' => $parent !== null,
                    'petprep_app_registered_at' => $parent?->created_at?->toIso8601String(),
                    'petprep_stage' => match (true) {
                        $parent === null => 'website',
                        $customers->contains($familyId) => 'customer',
                        $parent->family?->trial_claimed_at !== null => 'trial',
                        default => 'app',
                    },
                ],
                'lists' => $lists,
                'unsubscribed' => $left !== null && ! $back,
                'app_consent_at' => $appConsent,
            ]];
        });
    }

    /**
     * Families with a live (not SANDBOX, not revoked) purchase or redeemed gift voucher.
     *
     * @param  Collection<int, int>  $families
     * @return Collection<int, int>
     */
    private function customerFamilies(Collection $families): Collection
    {
        $live = fn ($q) => $q->whereNull('environment')->orWhere('environment', '!=', 'SANDBOX');
        $ids = collect();
        foreach ([ChallengeCredit::class, ChapterCredit::class, WishCredit::class] as $credit) {
            $ids = $ids->merge($credit::whereIn('family_id', $families)->whereNull('revoked_at')->where($live)->pluck('family_id'));
        }

        return $ids->merge(RealPetSubscription::whereIn('family_id', $families)->where($live)->pluck('family_id'))
            ->map(fn ($id) => (int) $id)->unique()->values();
    }
}
