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
use App\Models\Phase2Interest;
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
 * - Parents of internal / test families, superadmins and children are left out, also when the same
 *   address sits in a website contact.
 * - An app parent needs no verified address and no newer privacy policy (David 2026-12-24: whoever is in
 *   our database may go to Klaviyo); without a website consent they are a profile that gets no mail.
 * - After an objection or erasure only NEWER website sign-ups count (KlaviyoProfile::exclude()).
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
            ->whereNull('klaviyo_opted_out_at')
            ->whereHas('family', fn ($q) => $q->counted());
    }

    /**
     * The profiles of those of these addresses that may be at Klaviyo.
     *
     * @param  Collection<int, string>  $emails  lower-case
     * @return Collection<string, array{properties: array<string, mixed>, lists: array<string, Carbon>, unsubscribed: bool}>
     *                                                                                                                       keyed by e-mail; `lists` = purpose => time of the consent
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
        // »Obvestite me« belongs to the parent who ticked it, whatever address they typed.
        $notify = Phase2Interest::whereIn('email_signup_id', $contacts->flatMap(fn (EmailContact $c) => $c->signups->modelKeys()))
            ->whereIn('user_id', $this->parents()->select('id'))->pluck('email_signup_id')->flip();

        $families = $parents->map(fn (User $u) => $u->family?->id)->filter()->unique()->values();
        $species = Family::query()->whereKey($families)->with('pets:id,family_id,species')->get()
            ->mapWithKeys(fn (Family $f) => [$f->id => $f->pets->map(fn ($p) => $p->species->value)->unique()->values()->all()]);
        $customers = $this->customerFamilies($families);
        $locales = DevicePushToken::whereIn('user_id', $parents->pluck('id'))->whereNotNull('locale')
            ->orderBy('last_seen_at')->orderBy('id')->pluck('locale', 'user_id'); // latest device wins

        return $emails->mapWithKeys(function (string $email) use ($contacts, $parents, $species, $customers, $locales, $ours, $cutoffs, $notify) {
            /** @var EmailContact|null $contact */
            $contact = $contacts->get($email);
            /** @var User|null $parent */
            $parent = $parents->get($email);
            /** @var Collection<int, EmailSignup> $signups */
            $signups = ($contact?->signups ?? collect())->filter(fn (EmailSignup $s) => ($cutoffs[$email] ?? null) === null || $s->created_at->gt($cutoffs[$email]));
            $website = $signups->whereIn('consent_version', EmailContact::CONSENT_VERSIONS)->values();
            $signups = $website->merge($signups->filter(fn (EmailSignup $s) => $notify->has($s->id)))->sortBy('id')->values();
            if ($ours->has($email) || ($parent === null && $signups->isEmpty())) {
                return [];
            }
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
                    'petprep_signed_up_at' => $signups->first()?->created_at->toIso8601String(),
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
