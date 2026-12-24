<?php

namespace App\Services\Klaviyo;

use App\Models\KlaviyoObject;
use App\Support\WebsiteLocale;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

/**
 * The lists and segments the sync keeps in Klaviyo (M6-S19, David 2026-12-24). Names are Slovenian:
 * David reads them in Klaviyo.
 *
 * - **Lists hold only people who consented to marketing** (one list per purpose).
 * - **Segments** slice the profiles by property (language, animal, source, stage). Klaviyo also sends a
 *   campaign to »never subscribed« profiles, so every segment meant for sending REQUIRES the
 *   subscribed status; the two that do not are named accordingly.
 *
 * An object is looked up by name once (adopted when it exists), then only its id is used: a rename in
 * Klaviyo stays, a segment deleted there is not made again; a deleted list is, because contacts need it.
 */
class KlaviyoCatalog
{
    /** purpose of the signup => list name */
    public const LISTS = [
        'early_access' => 'PetPrep · Zgodnji dostop',
        'newsletter' => 'PetPrep · Novice',
    ];

    /** Klaviyo allows 15 new segments per minute, 1 per second, 100 per day; the rest waits an hour. */
    public const MAX_NEW_SEGMENTS_PER_RUN = 10;

    public function __construct(private readonly KlaviyoClient $klaviyo) {}

    /**
     * Ids of our lists, created when missing.
     *
     * @param  list<string>  $existing  ids of all lists of the account
     * @return array<string, string> purpose => Klaviyo list id
     */
    public function lists(array $existing): array
    {
        $ids = [];
        foreach (self::LISTS as $key => $name) {
            $configured = $key === 'early_access' ? (string) config('services.klaviyo.list_id') : '';
            if ($configured !== '') {
                $ids[$key] = $configured;

                continue;
            }
            $row = KlaviyoObject::where(['kind' => 'list', 'key' => $key])->first();
            if ($row !== null && in_array($row->klaviyo_id, $existing, true)) {
                $ids[$key] = $row->klaviyo_id;

                continue;
            }
            $ids[$key] = $this->klaviyo->findByName('lists', $name) ?? $this->klaviyo->createList($name);
            KlaviyoObject::updateOrCreate(['kind' => 'list', 'key' => $key], ['klaviyo_id' => $ids[$key]]);
            if ($row !== null) {
                // The old list is gone: offer its people to the new one.
                DB::update('UPDATE klaviyo_profiles SET payload_hash = NULL, lists = lists - ?::text WHERE jsonb_exists(lists, ?)', [$key, $key]);
            }
        }

        return $ids;
    }

    /**
     * Creates the missing segments, at most MAX_NEW_SEGMENTS_PER_RUN. A refusal never fails the
     * sync of the contacts: it is logged and tried again next hour.
     *
     * @param  list<string>  $languages  languages that occur among the synced profiles
     */
    public function ensureSegments(array $languages): int
    {
        $known = KlaviyoObject::where('kind', 'segment')->pluck('key')->all();
        $missing = array_diff_key(self::segments($languages), array_flip($known));
        $created = 0;
        foreach (array_slice($missing, 0, self::MAX_NEW_SEGMENTS_PER_RUN, true) as $key => $segment) {
            try {
                $id = $this->klaviyo->findByName('segments', $segment['name']);
                if ($id === null) {
                    $id = $this->klaviyo->createSegment($segment['name'], $segment['conditions']);
                    $created++;
                    Sleep::for(1100)->milliseconds();
                }
                KlaviyoObject::updateOrCreate(['kind' => 'segment', 'key' => $key], ['klaviyo_id' => $id]);
            } catch (KlaviyoException $e) {
                Log::warning('Klaviyo segment not created; tried again next hour.', ['segment' => $key, 'status' => $e->status, 'codes' => $e->codes]);
                if ($e->isRetryable()) {
                    break;
                }
            }
        }

        return $created;
    }

    /**
     * @param  list<string>  $languages
     * @return array<string, array{name: string, conditions: list<array<string, mixed>>}> conditions are ANDed
     */
    public static function segments(array $languages): array
    {
        $subscribed = self::consent('subscribed');
        $out = ['subscribers' => ['name' => 'PetPrep · Vsi naročniki', 'conditions' => [$subscribed]]];
        foreach (array_intersect(WebsiteLocale::ALL, $languages) as $locale) {
            $out['language_'.$locale] = ['name' => 'PetPrep · Jezik '.strtoupper($locale), 'conditions' => [$subscribed, self::text('petprep_language', $locale)]];
        }

        return $out + [
            'species_dog' => ['name' => 'PetPrep · Žival: pes', 'conditions' => [$subscribed, self::contains('petprep_species', 'dog')]],
            'species_cat' => ['name' => 'PetPrep · Žival: mačka', 'conditions' => [$subscribed, self::contains('petprep_species', 'cat')]],
            'source_quiz' => ['name' => 'PetPrep · Vir: kviz pasem', 'conditions' => [$subscribed, self::contains('petprep_sources', 'breed_quiz')]],
            'source_cost' => ['name' => 'PetPrep · Vir: kalkulator', 'conditions' => [$subscribed, self::contains('petprep_sources', 'real_cost')]],
            'stage_website' => ['name' => 'PetPrep · Faza: samo spletna stran', 'conditions' => [$subscribed, self::text('petprep_stage', 'website')]],
            'stage_app' => ['name' => 'PetPrep · Faza: v aplikaciji, brez nakupa', 'conditions' => [$subscribed, self::text('petprep_stage', 'app')]],
            'stage_trial' => ['name' => 'PetPrep · Faza: preizkus', 'conditions' => [$subscribed, self::text('petprep_stage', 'trial')]],
            'stage_customer' => ['name' => 'PetPrep · Faza: kupec', 'conditions' => [$subscribed, self::text('petprep_stage', 'customer')]],
            'app_no_consent' => ['name' => 'PetPrep · Starši iz aplikacije BREZ privolitve (ne pošiljaj)', 'conditions' => [self::consent('never_subscribed'), self::flag('petprep_app_parent')]],
            'notify_real_pet' => ['name' => 'PetPrep · Obvesti: Moj pravi ljubljenček (samo to obvestilo)', 'conditions' => [self::consent('any'), self::flag('petprep_notify_real_pet')]],
        ];
    }

    /** @return array<string, mixed> */
    private static function consent(string $subscription): array
    {
        return ['type' => 'profile-marketing-consent', 'consent' => [
            'channel' => 'email', 'can_receive_marketing' => true, 'consent_status' => ['subscription' => $subscription],
        ]];
    }

    /** @return array<string, mixed> */
    private static function text(string $property, string $value): array
    {
        return self::property($property, ['type' => 'string', 'operator' => 'equals', 'value' => $value]);
    }

    /** @return array<string, mixed> */
    private static function contains(string $property, string $value): array
    {
        return self::property($property, ['type' => 'list', 'operator' => 'contains', 'value' => $value]);
    }

    /** @return array<string, mixed> */
    private static function flag(string $property): array
    {
        return self::property($property, ['type' => 'boolean', 'operator' => 'equals', 'value' => true]);
    }

    /**
     * @param  array<string, mixed>  $filter
     * @return array<string, mixed>
     */
    private static function property(string $property, array $filter): array
    {
        return ['type' => 'profile-property', 'property' => "properties['{$property}']", 'filter' => $filter];
    }
}
