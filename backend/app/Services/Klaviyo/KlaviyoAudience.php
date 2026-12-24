<?php

namespace App\Services\Klaviyo;

use App\Enums\UserRole;
use App\Models\ChallengeCredit;
use App\Models\ChapterCredit;
use App\Models\DevicePushToken;
use App\Models\EmailContact;
use App\Models\EmailSignup;
use App\Models\Family;
use App\Models\RealPetSubscription;
use App\Models\User;
use App\Models\WishCredit;
use App\Services\Validation\Phase2InterestService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Who goes to Klaviyo and with what (M6-S19): every website contact and every app PARENT, one profile
 * per address.
 *
 * - Never a child, a child's data, any name, the pet's name or breed in the app, a device or an IP.
 * - Parents of internal / test families and superadmins are left out (Family::counted()).
 * - A list (= consent to marketing) comes only from a WEBSITE consent for that purpose. An app account
 *   and the app's »Obvestite me« are no consent to news: profile only.
 */
class KlaviyoAudience
{
    /** @return Builder<User> */
    public function parents(): Builder
    {
        return User::query()
            ->where('role', UserRole::Parent->value)
            ->where('is_superadmin', false)
            ->whereNotNull('email') // Google / Apple accounts may have none (M2-10c)
            ->whereHas('family', fn ($q) => $q->counted());
    }

    /**
     * The profiles of these addresses.
     *
     * @param  Collection<int, string>  $emails  lower-case
     * @return Collection<string, array{properties: array<string, mixed>, lists: array<string, Carbon>, unsubscribed: bool, contact_seen_at: Carbon|null}>
     *                                                                                                                                                     keyed by e-mail; `lists` = purpose => time of the consent
     */
    public function profiles(Collection $emails): Collection
    {
        $contacts = EmailContact::with('signups')->whereIn('email', $emails)->get()->keyBy('email');
        $parents = $this->parents()->with('family')->whereIn(DB::raw('lower(users.email)'), $emails)
            ->orderBy('id')->get()->keyBy(fn (User $u) => strtolower($u->email));

        $families = $parents->map(fn (User $u) => $u->family?->id)->filter()->unique()->values();
        $species = Family::query()->whereKey($families)->with('pets:id,family_id,species')->get()
            ->mapWithKeys(fn (Family $f) => [$f->id => $f->pets->map(fn ($p) => $p->species->value)->unique()->values()->all()]);
        $customers = $this->customerFamilies($families);
        $locales = DevicePushToken::whereIn('user_id', $parents->pluck('id'))->whereNotNull('locale')
            ->orderBy('last_seen_at')->orderBy('id')->pluck('locale', 'user_id'); // latest device wins

        return $emails->mapWithKeys(function (string $email) use ($contacts, $parents, $species, $customers, $locales) {
            /** @var EmailContact|null $contact */
            $contact = $contacts->get($email);
            /** @var User|null $parent */
            $parent = $parents->get($email);
            /** @var Collection<int, EmailSignup> $signups */
            $signups = $contact?->signups ?? collect();
            $website = $signups->whereIn('consent_version', EmailContact::CONSENT_VERSIONS)->values();
            $latest = fn (string $field) => $website->pluck($field)->filter()->last();
            $familyId = $parent?->family?->id;

            $lists = [];
            foreach (array_keys(KlaviyoCatalog::LISTS) as $purpose) {
                $first = $website->firstWhere('purpose', $purpose);
                if ($first !== null) {
                    $lists[$purpose] = $first->created_at;
                }
            }

            $sources = $signups->pluck('source');
            if ($parent !== null) {
                $sources->push('app');
            }

            return [$email => [
                // Every key is always sent, null included: Klaviyo merges, so a missing key would keep an old value.
                // The first three names are shared with the website's own subscribe (its src/lib/klaviyo.ts).
                'properties' => [
                    'petprep_language' => $locales->get($parent?->id) ?? $signups->pluck('locale')->filter()->last(),
                    'petprep_signup_page' => $latest('page_path'),
                    'petprep_breed' => $latest('breed'),
                    'petprep_species' => $website->pluck('species')->merge($species->get($familyId, []))->filter()->unique()->sort()->values()->all(),
                    'petprep_sources' => $sources->unique()->sort()->values()->all(),
                    'petprep_signed_up_at' => $contact?->first_seen_at->toIso8601String(),
                    'petprep_app_parent' => $parent !== null,
                    'petprep_app_registered_at' => $parent?->created_at?->toIso8601String(),
                    'petprep_stage' => match (true) {
                        $parent === null => 'website',
                        $customers->contains($familyId) => 'customer',
                        $parent->family?->trial_claimed_at !== null => 'trial',
                        default => 'app',
                    },
                    'petprep_notify_real_pet' => $signups->contains('source', Phase2InterestService::SIGNUP_SOURCE),
                ],
                'lists' => $lists,
                'unsubscribed' => $contact?->unsubscribed_at !== null,
                'contact_seen_at' => $contact?->last_seen_at,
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
