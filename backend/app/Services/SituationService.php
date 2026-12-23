<?php

namespace App\Services;

use App\Enums\AppFeature;
use App\Models\Pet;
use App\Models\PetSituation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * M6-N02 (PRODUCT_SPEC §14.2): surprise situations with a decision (»Your dog ate chocolate. What
 * do you do?«) — content and rhythm in config/situations.php.
 *
 *  - One open situation per child and pet; the next one at the earliest `gap_days` calendar days
 *    (pet's clock) after the last answer, or after the pet arrived. Never while the child is locked
 *    out (vet, pause, payment, contract, game over) or the pet sleeps (quiet hours).
 *  - Each situation once; when all were shown, the ones whose latest answer was wrong come again
 *    until they are right. Then nothing more.
 *  - One answer, final. No penalty, no points, no push, nothing in the Care Score.
 */
class SituationService
{
    public function __construct(
        private readonly AppSettingsService $settings,
        private readonly PetSleepService $sleep,
    ) {}

    /**
     * The child's open situation (created when one is due), or null when there is nothing to show.
     *
     * @return array{id: int, urgent: bool, question: string, options: list<string>}|null
     */
    public function current(Pet $pet, User $child): ?array
    {
        if (! $this->mayShow($pet, $child)) {
            return null;
        }

        $row = DB::transaction(function () use ($pet, $child): ?PetSituation {
            // The pet row serialises two devices of the same child.
            Pet::whereKey($pet->id)->lockForUpdate()->firstOrFail(['id']);
            $rows = PetSituation::where('pet_id', $pet->id)->where('user_id', $child->id)->orderBy('id')->get();
            $open = $rows->firstWhere('answered_at', null);
            if ($open !== null) {
                if ($this->item($open->situation_key) !== null) {
                    return $open;
                }
                // The content was withdrawn: drop the unanswered row.
                $open->delete();
                $rows = $rows->whereNotNull('answered_at')->values();
            }

            $today = $pet->localDate(now());
            $since = $rows->last()->answered_at ?? $pet->born_at;
            $dueOn = $since === null ? null : CarbonImmutable::parse($pet->localDate($since))->addDays((int) config('situations.gap_days'))->toDateString();
            if ($dueOn === null || $today < $dueOn) {
                return null;
            }

            $latest = $rows->keyBy('situation_key'); // the last row per key wins
            $keys = array_keys(array_filter(self::items(), fn (array $item): bool => $item['species'] === $pet->speciesValue()->value));
            $pool = array_values(array_filter($keys, fn (string $k): bool => ! $latest->has($k)))
                ?: array_values(array_filter($keys, fn (string $k): bool => $latest->get($k)?->correct === false));
            if ($pool === []) {
                return null;
            }

            $key = $pool[random_int(0, count($pool) - 1)];
            $order = array_keys(self::items()[$key]['options']);
            shuffle($order);

            return PetSituation::create([
                'pet_id' => $pet->id,
                'user_id' => $child->id,
                'situation_key' => $key,
                'option_order' => $order,
                'shown_at' => now(),
            ]);
        });

        return $row === null ? null : $this->payload($row);
    }

    /**
     * Answer the open situation. Null = no such open situation of this child on this pet (unknown,
     * already answered) or an option that does not exist.
     *
     * @param  int  $option  the position as shown
     * @return array{correct: bool, right_option: int, explanation: string, urgent: bool, source_url: string}|null
     */
    public function answer(Pet $pet, User $child, int $id, int $option): ?array
    {
        return DB::transaction(function () use ($pet, $child, $id, $option): ?array {
            $row = PetSituation::whereKey($id)->where('pet_id', $pet->id)->where('user_id', $child->id)
                ->whereNull('answered_at')->lockForUpdate()->first();
            $item = $row === null ? null : $this->item($row->situation_key);
            if ($row === null || $item === null || ! isset($row->option_order[$option])) {
                return null;
            }

            $choice = $row->option_order[$option];
            $row->update(['answered_at' => now(), 'choice' => $choice, 'correct' => $choice === 0]);

            return [
                'correct' => $choice === 0,
                'right_option' => (int) array_search(0, $row->option_order, true),
                'explanation' => $this->text($item['explain']),
                'urgent' => $item['urgent'],
                'source_url' => $item['source'],
            ];
        });
    }

    private function mayShow(Pet $pet, User $child): bool
    {
        return $this->settings->appFeatureEnabled(AppFeature::Situations, $pet->family)
            && $pet->actionLockReasonFor($child) === null
            && ! $this->sleep->asleepAt($pet, now());
    }

    /** @return array{id: int, urgent: bool, question: string, options: list<string>} */
    private function payload(PetSituation $row): array
    {
        $item = self::items()[$row->situation_key];

        return [
            'id' => $row->id,
            'urgent' => $item['urgent'],
            'question' => $this->text($item['q']),
            'options' => array_values(array_map(fn (int $i): string => $this->text($item['options'][$i]), $row->option_order)),
        ];
    }

    /** @return array<string, array{species: string, urgent: bool, q: array<string, string>, options: list<array<string, string>>, explain: array<string, string>, source: string}> */
    private static function items(): array
    {
        return config('situations.items');
    }

    /** @return array{species: string, urgent: bool, q: array<string, string>, options: list<array<string, string>>, explain: array<string, string>, source: string}|null */
    private function item(string $key): ?array
    {
        return self::items()[$key] ?? null;
    }

    /** @param  array<string, string>  $text */
    private function text(array $text): string
    {
        return $text[app()->getLocale()] ?? $text['en'];
    }
}
