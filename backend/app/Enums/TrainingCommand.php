<?php

namespace App\Enums;

use App\Models\Pet;

/**
 * The commands a child can train (M5-R03, David 2026-10-06; REALISM_SPEC §4).
 * AKC (S36) lists come, sit, down/stay, loose-leash walking as first
 * commands; v1 is David's choice. Mirrored by the
 * pet_training_skills_command_check / pet_training_sessions_command_check
 * constraints.
 */
enum TrainingCommand: string
{
    /** "Sedi". */
    case Sit = 'sit';

    /** "Pridi" (recall). */
    case Come = 'come';

    /** "Prostor" (go to your place / stay there). Reduces chewing (proposal). */
    case Place = 'place';

    /** "Lulat zunaj" (house training). Reduces puppy accidents (proposal). */
    case Potty = 'potty';

    /*
     * Chapter 2 »Najstnik« teen commands (M6-C02, CHAPTERS_SPEC §3.2, O5 — David 2026-12-05).
     * Sources: Royal Kennel Club Good Citizen Dog Scheme (Bronze »Control at door / gate«,
     * Silver »Road walk« on a loose lead, »Food manners«). Offered only to a pet in chapter ≥ 2
     * (forPet()). One-word values: PetPhaseClip::command() splits clip names on »_«.
     */

    /** "K nogi" (heel — walks at the child's side). */
    case Heel = 'heel';

    /** "Pusti" (leave it — turns away from food on the floor). */
    case Leave = 'leave';

    /** "Počakaj" (wait at the door until released). */
    case Wait = 'wait';

    /**
     * The integer stored in `activities_log.value` of a `command_learned` row (school
     * milestone, David 2026-11-28; the column is an integer). Never reuse a code.
     */
    public function code(): int
    {
        return match ($this) {
            self::Sit => 1,
            self::Come => 2,
            self::Place => 3,
            self::Potty => 4,
            self::Heel => 5,
            self::Leave => 6,
            self::Wait => 7,
        };
    }

    /** A chapter-2 »Najstnik« command (M6-C02). */
    public function isTeen(): bool
    {
        return in_array($this, self::teen(), true);
    }

    /** @return list<self> the chapter-2 teen commands */
    public static function teen(): array
    {
        return [self::Heel, self::Leave, self::Wait];
    }

    /**
     * The commands this pet can train: the four of chapter 1, plus the teen commands from
     * chapter 2 on (a pet in chapter 1 never sees them — payloads stay as before).
     *
     * @return list<self>
     */
    public static function forPet(Pet $pet): array
    {
        return $pet->chapterNumber() >= 2
            ? self::cases()
            : array_values(array_filter(self::cases(), fn (self $c) => ! $c->isTeen()));
    }

    public static function fromCode(?int $code): ?self
    {
        foreach (self::cases() as $case) {
            if ($case->code() === $code) {
                return $case;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
