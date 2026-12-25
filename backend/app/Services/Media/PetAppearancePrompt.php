<?php

namespace App\Services\Media;

use App\Enums\BreedType;
use App\Enums\LifeStage;
use App\Enums\PetOrigin;
use App\Enums\PetPhaseClip;
use App\Enums\PetPose;
use App\Enums\PetStateEnum;
use App\Enums\PetTransition;
use App\Enums\Species;
use App\Models\Pet;
use InvalidArgumentException;

/**
 * Turns a breed + sampled traits into the image / video prompts (M4-08).
 *
 * Prompt = breed name + natural description of the traits + fixed photography
 * style. Built only from breed config and traits — never from a pet name,
 * child nickname or any other personal data.
 *
 * Species templates (M5-R06-07, CAT_SPEC §8): the species comes from the
 * breed (BreedType::species()). Dogs use the original constants below —
 * byte-identical (DogMediaPromptSnapshotTest); cats use the CAT_* templates,
 * which never contain the word "dog". Cats have DNA v2 only: the legacy v1
 * prompt path refuses a cat.
 */
class PetAppearancePrompt
{
    public const STYLE = 'Full body in frame, standing on all four paws, three-quarter side view at the dog\'s eye level. '
        .'Natural soft daylight, plain neutral home interior background, sharp focus, true-to-life fur texture and colours, '
        .'realistic 35mm photograph. Only the dog: no people, no children, no hands, no text, no watermark, no logo.'.' '.self::NO_GEAR;

    /**
     * David 2026-12-08 (production: Bafo's bowls eating clip, look #1, grew a studded collar that
     * was neither in its key image nor asked for): the animal never wears anything in generated
     * media — the collar is its own »Želje« item (M6-W06) and only its own picture / clip shows it
     * (withoutGear()). Appended to every animal style below; GEAR_NEGATIVE goes into NEGATIVE.
     */
    public const NO_GEAR = 'The animal wears nothing: no collar, no harness, no leash, no name tag, no bandana and no clothes.';

    public const GEAR_NEGATIVE = 'collar, studded collar, harness, leash, name tag, bandana, clothes';

    /** M6-W06: the worn item (the collar) — its own prompts drop the »wears nothing« rule. */
    public static function withoutGear(string $text): string
    {
        return str_replace([' '.self::NO_GEAR, ', '.self::GEAR_NEGATIVE], '', $text);
    }

    public const NEGATIVE = 'cartoon, illustration, drawing, 3d render, anime, painting, deformed anatomy, extra legs, '
        .'extra tail, missing legs, blurry, low quality, text, letters, watermark, logo, people, person, child, hands, '.self::GEAR_NEGATIVE;

    /** Adopted dogs (M5-R01): neutral — no "sad shelter dog" clichés (David 2026-10-05). */
    public const ADOPTED_AVOID = 'Not sad, not scared, not thin, not injured, no cage, no kennel bars, no shelter background.';

    /**
     * Stage growth edit (M5-R01): the same individual dog at its new age. David 2026-11-28 (production:
     * a mutt's »young« edit still showed the fluffy puppy — »change only what ageing changes« let the
     * model copy the puppy body): keep the IDENTITY only, re-draw proportions, size and coat.
     */
    public const EDIT_KEEP = 'Keep only the identity of this individual dog: identical coat colours, coat pattern and markings, '
        .'identical eye colour, the same ear shape and ear set, the same breed type. '
        .'Change the body proportions, the size and the coat texture and length to the new age: do not keep the earlier age\'s proportions, paws or coat.';

    /**
     * David 2026-11-28: what a dog's body looks like at the stage it grows INTO (stage edits only —
     * the text-to-image cue LifeStage::promptCue() is unchanged). A puppy is never an edit target.
     */
    public const STAGE_EDIT_CHANGES = [
        'young' => 'It is clearly no longer a puppy: noticeably bigger and taller than in the reference image, with clearly longer legs, '
            .'a longer muzzle, a head that is smaller in proportion to the body, a leaner and deeper chest and a longer body; '
            .'the paws are in proportion to the legs, no longer oversized, and the soft, fluffy puppy coat is replaced by the sleeker, smoother adult coat of the breed. '
            .'It looks like a teenage dog, not a puppy.',
        'adult' => 'It is clearly a fully grown adult dog, no longer a young one: the full adult size and height of the breed, a fully developed deep chest, '
            .'a filled-out, muscular body, an adult head with an adult-length muzzle and the complete adult coat of the breed; '
            .'nothing lanky, leggy or puppy-like is left.',
        'senior' => 'It is clearly an old dog now: a clearly greying muzzle with grey around the eyes and on the face, a slightly thinner, duller and coarser coat, '
            .'a softer, slightly less muscular body, a slightly lower head carriage and a calm, relaxed posture; the same adult size as in the reference image.',
    ];

    /**
     * David 2026-11-28: the »looks older« check's automatic retries (StillQualityService::checkStageCandidate)
     * each add the next, stronger sentence (variant 0 = none). Same species-free wording for cats.
     */
    public const STAGE_EDIT_VARIANT_NOTES = [
        1 => 'Make the age difference unmistakable at first glance: anyone comparing the two photographs must see an older animal, not the same young one again.',
        2 => 'Do not copy the body of the reference image: draw the animal anew at its new age and size, taking only its colours, markings, eyes and ears from the reference image.',
    ];

    /** Variants of the stage edit prompt (0 = base, then each STAGE_EDIT_VARIANT_NOTES step). */
    public const STAGE_EDIT_VARIANTS = 3;

    /**
     * David 2026-11-28: the photo style of a stage edit — the room, light and camera distance of the
     * reference image, so the growth in size is visible (full-body framing alone hid it).
     */
    public const STAGE_EDIT_STYLE = 'The same room, background, light and camera distance and angle as in the reference image, so the change in size is visible. '
        .'Full body in frame, standing on all four paws, three-quarter side view at the dog\'s eye level. '
        .'Sharp focus, true-to-life fur texture and colours, realistic 35mm photograph. Only the dog: no people, no children, no hands, no text, no watermark, no logo.'.' '.self::NO_GEAR;

    /** State videos (M4-03): the same dog, subtle realistic motion, nothing else changes. */
    public const VIDEO_STYLE = 'Keep the dog\'s exact appearance, size, coat colours and markings from the image; the same single dog throughout. '
        .'Static locked-off camera, no zoom, no pan, no cuts, same room and natural light. '
        .'Subtle, slow, realistic dog motion that could loop seamlessly. No people, no hands, no other animals, no text.'.' '.self::NO_GEAR;

    public const VIDEO_NEGATIVE = self::NEGATIVE.', camera movement, camera shake, zoom, pan, scene cut, morphing, '
        .'second dog, other animals, changing fur colour, changing markings, fast motion';

    // ── Cat templates (M5-R06-07, CAT_SPEC §8 — draft (D), verified in the AI Lab before cats switch on) ──

    /** Cats sit or stand naturally (a cat rarely poses "standing on all four paws" like a show dog). */
    public const CAT_STYLE = 'Full body in frame, sitting or standing naturally, three-quarter side view at the cat\'s eye level. '
        .'Natural soft daylight, plain neutral home interior background, sharp focus, true-to-life fur texture and colours, '
        .'realistic 35mm photograph. Only the cat: no people, no children, no hands, no text, no watermark, no logo.'.' '.self::NO_GEAR;

    /** Same as NEGATIVE (it has no species word) + the classic cat-anatomy failures. */
    public const CAT_NEGATIVE = self::NEGATIVE.', extra ears, missing whiskers';

    /** The cat is indoor-only in the game (CAT_SPEC Q7): "adopted" also covers a cat given by acquaintances (§1). */
    public const CAT_ADOPTED_AVOID = 'Not sad, not scared, not thin, not injured, no cage, no carrier, no shelter background.';

    /** David 2026-11-28: as EDIT_KEEP — keep the identity, re-draw proportions, size and coat. */
    public const CAT_EDIT_KEEP = 'Keep only the identity of this individual cat: identical coat colours, coat pattern and markings, '
        .'identical eye colour, the same ear shape and ear set, the same breed type. '
        .'Change the body proportions, the size and the coat texture and length to the new age: do not keep the earlier age\'s proportions or coat.';

    /** David 2026-11-28: as STAGE_EDIT_CHANGES for a cat (a breed's `stage_notes` still follow, e.g. the young Maine Coon). */
    public const CAT_STAGE_EDIT_CHANGES = [
        'young' => 'It is clearly no longer a kitten: noticeably bigger than in the reference image, with longer legs and a longer body, '
            .'a head and ears that are smaller in proportion to the body and a longer, leaner face; '
            .'the soft, fuzzy kitten coat is replaced by the smoother coat of a young cat of the breed. It looks like a young cat, not a kitten.',
        'adult' => 'It is clearly a fully grown adult cat, no longer a young one: the full adult size of the breed, a broader face and chest, '
            .'a filled-out body in adult proportions and the full adult coat of the breed; nothing lanky or kitten-like is left.',
        'senior' => 'It is clearly an older cat now: slightly leaner, with slightly bonier hips and spine, a slightly less glossy, coarser coat '
            .'and a calm, relaxed posture; the same adult size as in the reference image.',
    ];

    /** David 2026-11-28: as STAGE_EDIT_STYLE for a cat (sitting or standing). */
    public const CAT_STAGE_EDIT_STYLE = 'The same room, background, light and camera distance and angle as in the reference image, so the change in size is visible. '
        .'Full body in frame, sitting or standing naturally, three-quarter side view at the cat\'s eye level. '
        .'Sharp focus, true-to-life fur texture and colours, realistic 35mm photograph. Only the cat: no people, no children, no hands, no text, no watermark, no logo.'.' '.self::NO_GEAR;

    /**
     * AI Lab custom motion (training / game clips, 2026-10-20): same look lock,
     * camera and safety rules as VIDEO_STYLE, but full natural motion instead
     * of a subtle loop — a recall or a ball chase is not a slow idle loop.
     */
    public const CUSTOM_MOTION_STYLE = 'Keep the dog\'s exact appearance, size, coat colours and markings from the image; the same single dog throughout. '
        .'Static locked-off camera, no zoom, no pan, no cuts, same room and natural light. '
        .'Realistic, natural dog movement with correct anatomy and weight. No people, no hands, no other animals, no text.'.' '.self::NO_GEAR;

    public const CAT_CUSTOM_MOTION_STYLE = 'Keep the cat\'s exact appearance, size, coat colours and markings from the image; the same single cat throughout. '
        .'Static locked-off camera, no zoom, no pan, no cuts, same room and natural light. '
        .'Realistic, natural cat movement with correct anatomy and weight. No people, no hands, no other animals, no text.'.' '.self::NO_GEAR;

    public const CAT_VIDEO_STYLE = 'Keep the cat\'s exact appearance, size, coat colours and markings from the image; the same single cat throughout. '
        .'Static locked-off camera, no zoom, no pan, no cuts, same room and natural light. '
        .'Subtle, slow, realistic cat motion that could loop seamlessly. No people, no hands, no other animals, no text.'.' '.self::NO_GEAR;

    public const CAT_VIDEO_NEGATIVE = self::CAT_NEGATIVE.', camera movement, camera shake, zoom, pan, scene cut, morphing, '
        .'second cat, other animals, changing fur colour, changing markings, fast motion';

    /**
     * @param  array<string, string>  $traits
     */
    public function imagePrompt(string $breedKey, array $traits): string
    {
        return 'A photorealistic photograph of a single '.$this->describe($breedKey, $traits).'. '.$this->style(self::speciesOf($breedKey));
    }

    /**
     * The species of a breed key (DNA `breed` / config key); an unknown key
     * keeps the original dog templates.
     */
    public static function speciesOf(string $breedKey): Species
    {
        return BreedType::tryFrom($breedKey)?->species() ?? Species::Dog;
    }

    /**
     * Reference image prompt for a pet at its current life stage and origin
     * (M5-R01): the DNA description (breed + traits — never a name or other
     * personal data) + stage cue + origin cue + photo style. DNA v1 pets
     * (no traits) use the breed name + the cues. The stored DNA prompt is
     * never rewritten.
     */
    public function imagePromptForPet(Pet $pet, ?LifeStage $stage = null): string
    {
        [$breedKey, $traits] = $this->dnaOf($pet);

        return $this->stagedImagePrompt($breedKey, $traits, $stage ?? $pet->life_stage, $this->originOf($pet));
    }

    /**
     * Reference image prompt from breed + traits + optional stage / origin
     * cues (imagePromptForPet; the AI Lab uses it to try a stage, M5-R06-07).
     * Empty traits (DNA v1 dogs) → the breed name only; a cat always needs traits.
     *
     * @param  array<string, string>  $traits
     */
    public function stagedImagePrompt(string $breedKey, array $traits, ?LifeStage $stage = null, ?PetOrigin $origin = null): string
    {
        $species = self::speciesOf($breedKey);
        $this->refuseCatWithoutTraits($species, $traits);
        $subject = $traits !== [] ? $this->describe($breedKey, $traits, $stage) : $this->displayName($breedKey);

        return trim(implode(' ', array_filter([
            'A photorealistic photograph of a single '.$subject.'.',
            $stage !== null ? $this->stageSentence($breedKey, $species, $stage) : null,
            $this->originSentence($origin, $species),
            $this->style($species),
        ])));
    }

    /**
     * DNA v1 pets (fixed prompt anchor, M4): the stored prompt + the stage /
     * origin cues (M5-R01). Without a stage and for a bought dog the stored
     * prompt is returned unchanged.
     */
    public function legacyPromptForPet(Pet $pet): string
    {
        // DNA v1 has dog prompts only (M5-R06-07): a cat never takes this path.
        if ($pet->speciesValue() !== Species::Dog) {
            throw new InvalidArgumentException('Legacy pet DNA v1 prompts are for dogs only.');
        }

        $dna = is_array($pet->pet_dna) ? $pet->pet_dna : [];
        $base = (string) ($dna['prompt'] ?? $dna['prompt_anchor'] ?? '');
        $stage = $pet->life_stage;
        $cues = array_filter([
            $stage !== null ? 'The dog is '.$stage->promptCue().'.' : null,
            $this->originSentence($this->originOf($pet)),
        ]);

        return $cues === [] ? $base : rtrim($base, '. ').'. '.implode(' ', $cues);
    }

    /**
     * Image-to-image prompt for the stage growth (M5-R01): the dog of the
     * reference image, now at the new stage, identity kept. `$variant` = the
     * »looks older« check's retry step (David 2026-11-28; 0 = first try).
     */
    public function stageEditPrompt(Pet $pet, LifeStage $stage, int $variant = 0): string
    {
        [$breedKey, $traits] = $this->dnaOf($pet);

        return $this->stageEditPromptFor($breedKey, $traits, $stage, $this->originOf($pet), $variant);
    }

    /**
     * stageEditPrompt() from breed + traits + origin (a shared look of the
     * free-pet pool has no origin, M4-10).
     *
     * David 2026-11-28: cue + what the body looks like at the new stage
     * (STAGE_EDIT_CHANGES) + the retry variant's note + keep identity only
     * (EDIT_KEEP) + the reference image's room / camera (STAGE_EDIT_STYLE).
     *
     * @param  array<string, string>  $traits
     */
    public function stageEditPromptFor(string $breedKey, array $traits, LifeStage $stage, ?PetOrigin $origin = null, int $variant = 0): string
    {
        $species = self::speciesOf($breedKey);
        $this->refuseCatWithoutTraits($species, $traits);
        $subject = $traits !== [] ? $this->describe($breedKey, $traits, $stage) : $this->displayName($breedKey);
        $note = self::STAGE_EDIT_VARIANT_NOTES[max(0, min($variant, self::STAGE_EDIT_VARIANTS - 1))] ?? null;

        if ($species === Species::Cat) {
            return trim(implode(' ', array_filter([
                'The same cat as in the reference image ('.$subject.'), shown at a later age: now '.$stage->promptCue($species).'.',
                self::CAT_STAGE_EDIT_CHANGES[$stage->value] ?? null,
                $this->stageNote($breedKey, $stage),
                $note,
                self::CAT_EDIT_KEEP,
                $origin === PetOrigin::Adopted ? self::CAT_ADOPTED_AVOID : null,
                self::CAT_STAGE_EDIT_STYLE,
            ])));
        }

        return trim(implode(' ', array_filter([
            'The same dog as in the reference image ('.$subject.'), shown at a later age: now '.$stage->promptCue().'.',
            self::STAGE_EDIT_CHANGES[$stage->value] ?? null,
            $note,
            self::EDIT_KEEP,
            $origin === PetOrigin::Adopted ? self::ADOPTED_AVOID : null,
            self::STAGE_EDIT_STYLE,
        ])));
    }

    /**
     * @return array{0: string, 1: array<string, string>} breed key, DNA v2 traits (empty for v1)
     */
    private function dnaOf(Pet $pet): array
    {
        $dna = is_array($pet->pet_dna) ? $pet->pet_dna : [];
        $breedKey = (string) ($dna['breed'] ?? $pet->breed_type->value);
        $traits = (int) ($dna['version'] ?? 1) >= 2 && is_array($dna['traits'] ?? null) ? $dna['traits'] : [];

        return [$breedKey, $traits];
    }

    private function originOf(Pet $pet): ?PetOrigin
    {
        return $pet->origin instanceof PetOrigin ? $pet->origin : PetOrigin::tryFrom((string) $pet->origin);
    }

    private function originSentence(?PetOrigin $origin, Species $species = Species::Dog): ?string
    {
        $cue = $origin?->promptCue($species);

        if ($cue === null) {
            return null;
        }

        return $cue.'. '.($species === Species::Cat ? self::CAT_ADOPTED_AVOID : self::ADOPTED_AVOID);
    }

    /**
     * "The dog is <cue>." — for a cat "The cat is <cue>." plus the breed's
     * optional stage note (`stage_notes` in config/breed_appearance.php, e.g.
     * the Maine Coon kitten is already larger; the young Maine Coon is not
     * fully grown yet — CAT_SPEC §8).
     */
    private function stageSentence(string $breedKey, Species $species, LifeStage $stage): string
    {
        if ($species !== Species::Cat) {
            return 'The dog is '.$stage->promptCue().'.';
        }

        return trim('The cat is '.$stage->promptCue($species).'. '.($this->stageNote($breedKey, $stage) ?? ''));
    }

    private function stageNote(string $breedKey, LifeStage $stage): ?string
    {
        $note = config("breed_appearance.{$breedKey}.stage_notes.{$stage->value}");

        return is_string($note) && $note !== '' ? rtrim($note, '. ').'.' : null;
    }

    /**
     * A cat always has DNA v2 traits (PairingService never builds v1 DNA for
     * a cat): without them the prompt would be a bare breed name.
     *
     * @param  array<string, string>  $traits
     */
    private function refuseCatWithoutTraits(Species $species, array $traits): void
    {
        if ($species === Species::Cat && $traits === []) {
            throw new InvalidArgumentException('A cat needs DNA v2 traits; legacy DNA v1 is for dogs only.');
        }
    }

    private function style(Species $species): string
    {
        return $species === Species::Cat ? self::CAT_STYLE : self::STYLE;
    }

    private function displayName(string $breedKey): string
    {
        $noun = self::speciesOf($breedKey) === Species::Cat ? ' cat' : ' dog';

        return (string) config("breed_appearance.{$breedKey}.display_name", str_replace('_', ' ', $breedKey).$noun);
    }

    /**
     * "medium sturdy mixed-breed dog with a short coat in … and …" — breed + traits only.
     *
     * A growing cat stage (M5-R06-07 QA): when the breed has `stage_overrides`
     * for $stage (e.g. the Maine Coon kitten / young cat, whose `stage_notes`
     * say "not fully grown"), those trait values and `features` replace the
     * adult ones, so the prompt never claims a full frill or a very long tail
     * for a kitten. Dog breeds have no overrides — their output is unchanged.
     *
     * @param  array<string, string>  $traits
     */
    public function describe(string $breedKey, array $traits, ?LifeStage $stage = null): string
    {
        $breed = (array) config("breed_appearance.{$breedKey}", []);
        $override = $stage !== null ? (array) ($breed['stage_overrides'][$stage->value] ?? []) : [];
        if ($override !== []) {
            foreach ($override as $key => $value) {
                if ($key === 'features') {
                    $breed['features'] = (array) $value;
                } elseif (isset($traits[$key]) && is_string($value)) {
                    $traits[$key] = $value;
                }
            }
        }
        $displayName = (string) ($breed['display_name'] ?? $this->displayName($breedKey));
        $order = (array) ($breed['prompt_order'] ?? array_keys($traits));

        $t = [];
        foreach ($order as $key) {
            if (isset($traits[$key]) && $traits[$key] !== '') {
                $t[$key] = $traits[$key];
            }
        }
        // Traits not mentioned in prompt_order still go into the prompt.
        $t += $traits;

        $subject = trim(implode(' ', array_filter([
            $t['size'] ?? null,
            $t['build'] ?? null,
            $displayName,
        ])));

        $parts = [];

        if (isset($t['coat_color'])) {
            $coat = 'a '.trim(($t['coat_length'] ?? '').' coat').' in '.$t['coat_color'];
            $pattern = $t['coat_pattern'] ?? null;
            $parts[] = $pattern === null || $pattern === 'solid' ? $coat.($pattern === 'solid' ? ' (solid colour)' : '') : $coat.' '.$pattern;
        }

        if (isset($t['markings']) && $t['markings'] !== 'no special markings') {
            $parts[] = $t['markings'];
        }

        if (isset($t['ear_carriage'])) {
            $parts[] = $t['ear_carriage'].' ears';
        }

        if (isset($t['eye_color'])) {
            $parts[] = str_starts_with($t['eye_color'], 'one ') ? $t['eye_color'].' eye' : $t['eye_color'].' eyes';
        }

        if (isset($t['tail'])) {
            $parts[] = 'a '.$t['tail'].' tail';
        }

        // Fixed breed features every pet of the breed has (M5-R06-07, e.g. the
        // Maine Coon's frill and lynx tufts — FIFe C16). Dog breeds have none.
        foreach ((array) ($breed['features'] ?? []) as $feature) {
            if (is_string($feature) && $feature !== '') {
                $parts[] = $feature;
            }
        }

        $known = ['size', 'build', 'coat_length', 'coat_color', 'coat_pattern', 'markings', 'ear_carriage', 'eye_color', 'tail'];
        foreach ($t as $key => $value) {
            if (! in_array($key, $known, true)) {
                $parts[] = str_replace('_', ' ', (string) $key).': '.$value;
            }
        }

        $description = match (count($parts)) {
            0 => '',
            1 => ' with '.$parts[0],
            default => ' with '.implode(', ', array_slice($parts, 0, -1)).' and '.end($parts),
        };

        return $subject.$description;
    }

    public function negativePrompt(Species $species = Species::Dog): string
    {
        return $species === Species::Cat ? self::CAT_NEGATIVE : self::NEGATIVE;
    }

    public function videoNegativePrompt(Species $species = Species::Dog): string
    {
        return $species === Species::Cat ? self::CAT_VIDEO_NEGATIVE : self::VIDEO_NEGATIVE;
    }

    /** Negative prompt of a start-only clip (a loop / same-pose phase clip, fix 2026-10-23): no "fast motion". */
    public function loopNegativePrompt(Species $species = Species::Dog): string
    {
        return $species === Species::Cat ? self::CAT_LOOP_NEGATIVE : self::LOOP_NEGATIVE;
    }

    /** Negative prompt of a SLEEP clip (David 2026-11-19): no waking, head lifting, twitching, tail or camera movement. */
    public function sleepNegativePrompt(Species $species = Species::Dog): string
    {
        return $species === Species::Cat ? self::CAT_SLEEP_NEGATIVE : self::SLEEP_NEGATIVE;
    }

    /**
     * State video prompt from the pet's DNA (breed + traits) and the state —
     * the start image fixes the look, the text repeats it so the model keeps it.
     *
     * Cats (M5-R06-07): cat templates and cat state modifiers; a state the
     * species never has (a cat's `accident` / `chewing`, a dog's
     * `scratching`) throws InvalidArgumentException.
     *
     * @param  array<string, string>  $traits  DNA v2 traits; empty for v1 pets / unknown
     */
    public function videoPrompt(string $breedKey, PetStateEnum $state, array $traits = [], ?LifeStage $stage = null): string
    {
        $species = self::speciesOf($breedKey);

        if ($species === Species::Cat) {
            // The video starts from the current stage image: describe that stage (kitten tail, …).
            $subject = $traits !== []
                ? $this->describe($breedKey, $traits, $stage)
                : (string) config("breed_appearance.{$breedKey}.display_name", 'cat');

            return 'The same '.$subject.' as in the image, '.$state->promptModifier($species).'. '.self::CAT_VIDEO_STYLE;
        }

        $subject = $traits !== []
            ? $this->describe($breedKey, $traits)
            : (string) config("breed_appearance.{$breedKey}.display_name", 'dog');

        return 'The same '.$subject.' as in the image, '.$state->promptModifier().'. '.self::VIDEO_STYLE;
    }

    // ── M5-T08 state media (APP_REFINEMENT_SPEC §7): key images, loops, transitions ──

    /** Key image edit: everything but the pose stays as in the reference image. */
    public const KEYFRAME_KEEP = 'Keep it clearly the same individual animal: identical coat colours, coat pattern and markings, '
        .'identical eye colour, ears, size and age. Keep the same room, floor, background, natural light, camera position and framing; '
        .'the whole body stays in frame. Change only the pose.';

    /**
     * Pose images only (fix 2026-10-27, David): an edit of a standing reference image
     * blended the old and the new pose (front half standing, rear sitting, six paws).
     */
    public const POSE_ANATOMY = 'Correct, natural %s anatomy: exactly four legs and four paws, one head and one tail; '
        .'the whole body is in the new pose, no part of it is left in the pose of the reference image.';

    /**
     * David 2026-11-04 (production: a bed key image kept two ghost-white paws of the original pose on
     * the floor and a 4th paw under the bed): every edit in which the animal MOVES away from its pose
     * in the reference image (state key images, pose images, item key images) says that nothing of the
     * old pose stays behind. `%s` = dog | cat.
     */
    public const NO_REMNANTS = 'Nothing of the %1$s\'s pose in the reference image is left behind: no extra, ghost-like, faded or '
        .'semi-transparent paws, legs or body parts on the floor or anywhere else, and no second %1$s — where it was before there is only the empty floor.';

    public const KEYFRAME_STYLE = 'Realistic 35mm photograph, sharp focus, true-to-life fur texture and colours. '
        .'Only the animal: no people, no children, no hands, no text, no watermark, no logo.'.' '.self::NO_GEAR;

    /**
     * Loop clip (fix 2026-10-23): sent with the key image as the START frame only —
     * Kling 3.0 Pro froze clips whose end frame was the same image. The motion must
     * be clearly visible; the clip comes back close to the start pose so it can loop.
     */
    public const LOOP_NOTE = 'The movement is clearly visible and natural, never a still image; the clip ends close to the starting pose so it can loop.';

    /** Loop style: VIDEO_STYLE's look lock, camera and safety rules — without "subtle, slow". */
    public const LOOP_STYLE = 'Keep the dog\'s exact appearance, size, coat colours and markings from the image; the same single dog throughout. '
        .'Static locked-off camera, no zoom, no pan, no cuts, same room and natural light. '
        .'Realistic, natural, lively dog motion with correct anatomy and weight. No people, no hands, no other animals, no text.'.' '.self::NO_GEAR;

    public const CAT_LOOP_STYLE = 'Keep the cat\'s exact appearance, size, coat colours and markings from the image; the same single cat throughout. '
        .'Static locked-off camera, no zoom, no pan, no cuts, same room and natural light. '
        .'Realistic, natural, lively cat motion with correct anatomy and weight. No people, no hands, no other animals, no text.'.' '.self::NO_GEAR;

    /** Negative prompt of a start-only clip (loop / same-pose phase): VIDEO_NEGATIVE without "fast motion". */
    public const LOOP_NEGATIVE = self::NEGATIVE.', camera movement, camera shake, zoom, pan, scene cut, morphing, '
        .'second dog, other animals, changing fur colour, changing markings, frozen frame, still image, no movement';

    public const CAT_LOOP_NEGATIVE = self::CAT_NEGATIVE.', camera movement, camera shake, zoom, pan, scene cut, morphing, '
        .'second cat, other animals, changing fur colour, changing markings, frozen frame, still image, no movement';

    /** Phase clip without an end frame (PetPhaseClip::sharesFrames, fix 2026-10-23). */
    public const SAME_FRAME_PHASE_NOTE = 'The movement is clearly visible and natural, never a still image; it ends close to the starting pose.';

    /**
     * David 2026-11-19 (bed clip of shared look #11 failed 3× — the puppy woke, lifted its head and
     * flailed its tail; his Dobermann's good bed clip only breathes): every SLEEP clip (the Sleeping
     * state loop, the bed item clip) is calm. Replaces LOOP_NOTE / LOOP_STYLE / LOOP_NEGATIVE
     * (»clearly visible«, »lively«, negative »still image, no movement«) for them only. The
     * technical check uses the low-motion threshold for these clips, so calm passes it.
     */
    public const SLEEP_NOTE = 'Only the slow, gentle breathing moves; everything else stays exactly as in the image and the clip ends in the same pose, so it can loop.';

    /** Variant 1+ of a sleep clip (an automatic retry after a failed check): stricter still. */
    public const SLEEP_STILL_NOTE = 'Perfectly still, like a photograph in which only the gentle breathing moves.';

    public const SLEEP_STYLE = 'Keep the dog\'s exact appearance, size, coat colours and markings from the image; the same single dog throughout. '
        .'Static locked-off camera, no zoom, no pan, no cuts, same room and natural light. '
        .'Calm, realistic sleeping dog with correct anatomy and weight. No people, no hands, no other animals, no text.'.' '.self::NO_GEAR;

    public const CAT_SLEEP_STYLE = 'Keep the cat\'s exact appearance, size, coat colours and markings from the image; the same single cat throughout. '
        .'Static locked-off camera, no zoom, no pan, no cuts, same room and natural light. '
        .'Calm, realistic sleeping cat with correct anatomy and weight. No people, no hands, no other animals, no text.'.' '.self::NO_GEAR;

    /** What a sleep clip must never do (Kling v3 Pro `negative_prompt` — supports_negative_prompt in config/media.php). */
    public const SLEEP_AVOID = 'waking up, opening eyes, lifting the head, raising the head, getting up, standing up, '
        .'tail wagging, twitching, jerky movement, sudden motion, fast motion, camera movement';

    public const SLEEP_NEGATIVE = self::NEGATIVE.', camera shake, zoom, pan, scene cut, morphing, '
        .'second dog, other animals, changing fur colour, changing markings, '.self::SLEEP_AVOID;

    public const CAT_SLEEP_NEGATIVE = self::CAT_NEGATIVE.', camera shake, zoom, pan, scene cut, morphing, '
        .'second cat, other animals, changing fur colour, changing markings, '.self::SLEEP_AVOID;

    /** Prompt variants of a sleep clip (0 = first try; each automatic retry after a failed check is calmer). */
    public const SLEEP_PROMPT_VARIANTS = 3;

    /**
     * M5-T08: the edit prompt of a state's KEY IMAGE — the animal of the
     * stage's reference image in the state's pose (PetStateEnum::keyPose).
     * Breed + traits + stage only, never personal data.
     *
     * @param  array<string, string>  $traits  DNA v2 traits; empty for a v1 dog
     */
    public function keyframePrompt(string $breedKey, PetStateEnum $state, array $traits = [], ?LifeStage $stage = null): string
    {
        $species = self::speciesOf($breedKey);
        $this->refuseCatWithoutTraits($species, $traits);
        $noun = $species === Species::Cat ? 'cat' : 'dog';
        $subject = $traits !== [] ? $this->describe($breedKey, $traits, $stage) : $this->displayName($breedKey);

        return 'The same '.$noun.' as in the reference image ('.$subject.'), now '.$state->keyPose($species).'. '
            .self::KEYFRAME_KEEP.' '.sprintf(self::NO_REMNANTS, $noun).' '.self::KEYFRAME_STYLE;
    }

    /**
     * M5-T08: a state's loop video — clearly visible natural motion that stays in
     * the key pose and comes back close to it (start frame = the key image, no end
     * frame since the fix of 2026-10-23). Same look lock and camera rules as videoPrompt().
     *
     * @param  array<string, string>  $traits
     */
    public function loopVideoPrompt(string $breedKey, PetStateEnum $state, array $traits = [], ?LifeStage $stage = null, int $variant = 0): string
    {
        $species = self::speciesOf($breedKey);
        $subject = $this->clipSubject($breedKey, $species, $traits, $stage);

        if ($state === PetStateEnum::Sleeping) {
            return $this->sleepClipPrompt($subject, $species, $state->loopMotion($species), $variant, '');
        }

        $style = $species === Species::Cat ? self::CAT_LOOP_STYLE : self::LOOP_STYLE;

        return 'The same '.$subject.' as in the image, '.$state->loopMotion($species).'. '.self::LOOP_NOTE.' '.$style;
    }

    /**
     * David 2026-11-19: a calm SLEEP clip (Sleeping loop, bed item clip). `$variant` (0 …
     * SLEEP_PROMPT_VARIANTS − 1) escalates per automatic retry after a failed check: 1 adds
     * SLEEP_STILL_NOTE, 2 is the shortest, most static wording. `$grounded` = the item sentences
     * (empty for the state loop).
     */
    private function sleepClipPrompt(string $subject, Species $species, string $motion, int $variant, string $grounded): string
    {
        $variant = max(0, min(self::SLEEP_PROMPT_VARIANTS - 1, $variant));
        $style = $species === Species::Cat ? self::CAT_SLEEP_STYLE : self::SLEEP_STYLE;
        $grounded = $grounded !== '' ? $grounded.' ' : '';

        return match ($variant) {
            0 => 'The same '.$subject.' as in the image, '.$motion.'. '.$grounded.self::SLEEP_NOTE.' '.$style,
            1 => 'The same '.$subject.' as in the image, '.$motion.'. '.self::SLEEP_STILL_NOTE.' '.$grounded.self::SLEEP_NOTE.' '.$style,
            default => 'A still, calm video of the same '.$subject.' exactly as in the start image: it stays asleep and does not move at all except slow, gentle breathing; '
                .'eyes closed, head resting, the camera does not move. '.$grounded.self::SLEEP_STILL_NOTE.' '.$style,
        };
    }

    /**
     * M5-T08: a transition clip from the start pose to the end pose (played
     * once). Natural motion — not a subtle loop — with the same camera and
     * safety rules as the AI Lab custom motion.
     *
     * @param  array<string, string>  $traits
     */
    public function transitionVideoPrompt(string $breedKey, PetTransition $transition, array $traits = [], ?LifeStage $stage = null): string
    {
        $species = self::speciesOf($breedKey);
        $subject = $this->clipSubject($breedKey, $species, $traits, $stage);
        $style = $species === Species::Cat ? self::CAT_CUSTOM_MOTION_STYLE : self::CUSTOM_MOTION_STYLE;

        return 'The same '.$subject.' as in the start image '.$transition->motion($species)
            .', ending exactly in the pose of the end image. '.$style;
    }

    /**
     * Prompt variants of a pose image (David 2026-11-02, self-healing activity clips): variant 0
     * is the normal prompt; after fal refused a request deterministically (`no_media_generated`)
     * the next attempt uses the next variant — never the identical request again
     * (ActivityClipRetryService). Variants beyond the last are exhausted (simple mode).
     */
    public const POSE_PROMPT_VARIANTS = 2;

    /**
     * M5-T09 / T10: a POSE image of a school / game phase clip — an edit of the
     * stage's reference image (same animal, room, light, framing); only the pose
     * changes. No toy, no person, no text.
     *
     * The empty room (fix 2026-11-02, pet 19: »now WITHOUT the dog« was refused by Nano Banana
     * Pro Edit with `no_media_generated` 7× in a row) describes the WANTED photograph positively —
     * the same room as the reference image with nothing in the middle of the floor — and never
     * names the species, so the dog and the cat text are the same. `$variant` (0 … POSE_PROMPT_VARIANTS − 1)
     * is a differently worded request of the same picture for a retry after such a refusal.
     *
     * @param  array<string, string>  $traits
     */
    public function posePrompt(string $breedKey, PetPose $pose, array $traits = [], ?LifeStage $stage = null, int $variant = 0): string
    {
        $species = self::speciesOf($breedKey);
        $this->refuseCatWithoutTraits($species, $traits);
        $noun = $species === Species::Cat ? 'cat' : 'dog';
        $variant = max(0, min(self::POSE_PROMPT_VARIANTS - 1, $variant));

        if ($pose === PetPose::Empty) {
            return $variant === 0
                ? 'A realistic 35mm photograph of the empty room from the reference image: the same room, floor, walls, furniture, '
                    .'natural light, camera position and framing exactly as in the reference image, with nothing standing in the '
                    .'centre of the floor. Sharp focus. Only the empty room: no animal, no people, no hands, no toys, no text, no watermark, no logo.'
                : 'A photograph of an empty interior: exactly the room, floor, walls, furniture and lighting seen in the reference image, '
                    .'from the same camera position and with the same framing, as it looks when nobody is there. The floor in the middle '
                    .'of the picture is clear. Realistic, natural light, sharp focus. Nothing added: no animals, no people, no toys, no text, no watermark, no logo.';
        }

        $subject = $traits !== [] ? $this->describe($breedKey, $traits, $stage) : $this->displayName($breedKey);

        if ($variant > 0) {
            return 'A realistic photograph of the same '.$noun.' as in the reference image ('.$subject.'), '.$pose->prompt().'. '
                .sprintf(self::POSE_ANATOMY, $noun).' '
                .self::KEYFRAME_KEEP.' '.sprintf(self::NO_REMNANTS, $noun).' No toys. '.self::KEYFRAME_STYLE;
        }

        return 'The same '.$noun.' as in the reference image ('.$subject.'), now '.$pose->prompt().'. '
            .sprintf(self::POSE_ANATOMY, $noun).' '
            .self::KEYFRAME_KEEP.' '.sprintf(self::NO_REMNANTS, $noun).' No toys. '.self::KEYFRAME_STYLE;
    }

    /**
     * M5-T09 / T10: a school / game PHASE clip (3 s, played once): start frame →
     * end frame, natural motion, same camera and safety rules as a transition. The
     * app draws the ball / feather over the clip, so no toy is named.
     *
     * @param  array<string, string>  $traits
     */
    public function phaseVideoPrompt(string $breedKey, PetPhaseClip $clip, array $traits = [], ?LifeStage $stage = null): string
    {
        $species = self::speciesOf($breedKey);
        $subject = $this->clipSubject($breedKey, $species, $traits, $stage);
        $style = $species === Species::Cat ? self::CAT_CUSTOM_MOTION_STYLE : self::CUSTOM_MOTION_STYLE;

        // Fix 2026-10-23: a same-pose clip gets no end frame — it must move visibly and come back.
        $ending = $clip->sharesFrames() ? '. '.self::SAME_FRAME_PHASE_NOTE : ', ending exactly in the frame of the end image.';

        return 'The same '.$subject.' as in the start image '.$clip->motion()
            .$ending.' No toys, no ball, no feather. '.$style;
    }

    // ── M6-W03 »Želje« item content (SHOP_SPEC §5, David 2026-11-03) ──

    /** Prompt variants of every item request after fal's `no_media_generated` (ItemMediaService::heal()). */
    public const ITEM_PROMPT_VARIANTS = 2;

    /**
     * David 2026-11-19: the wording of an item key image / clip escalates with each automatic retry
     * after a FAILED CHECK inside the existing budget (`max_still_retries` = 2 → 3 tries): try n uses
     * variant max(prompt_variant, quality_retries) — ItemMedia::checkVariant(). Variant 2 = the
     * strictest placement (bed / bowls) or the most static sleep clip (bed); other items reuse variant 1.
     */
    public const ITEM_CHECK_VARIANTS = 3;

    /** Item key image edit: the same animal, room and framing; only the pose changes and the item is added. */
    public const ITEM_KEEP = 'Keep it clearly the same individual animal: identical coat colours, coat pattern and markings, '
        .'identical eye colour, ears, size and age. Keep the same room, floor, background, natural light, camera position and framing; '
        .'the whole body stays in frame. Change only the pose and add exactly this one object, at a natural size for the animal.';

    /**
     * David 2026-11-19 (production: a »Navy cushion bed« pasted into the room like a razor-sharp,
     * studio-lit product photo, floating above the floor with a detached shadow blob): the object is
     * RE-RENDERED as a real object in this room — same light, focus, perspective and grain, resting
     * on the floor with a soft contact shadow — never pasted.
     */
    public const ITEM_INTEGRATION = 'The object is a real object standing in this room, photographed together with the animal in one shot — not a pasted '
        .'cut-out or product photo: it rests flat on the floor in the same perspective as the floor, lit by the same light as the room '
        .'(same direction, softness, colour temperature and brightness), with the same focus, depth of field, softness and grain as the '
        .'floor right around it, and a soft natural contact shadow exactly where it touches the floor; no hard cut-out edges, no studio '
        .'light, no grey backdrop, no separate, offset or floating shadow, no gap between the object and the floor.';

    /**
     * David 2026-11-19 (shared look #11: a round bed with almost no contact shadow, studio-sharp in
     * a soft room — still »half pasted« after ITEM_INTEGRATION): how the bed / the bowls meet the
     * floor. `%s` = dog | cat.
     */
    public const BED_CONTACT = 'The bed\'s bottom edge touches the floor along its whole length and sinks slightly under the %s\'s weight; '
        .'a soft contact shadow lies under the entire base, darkest right where it meets the floor; the bed has the same depth of field, '
        .'softness and grain as the room — never sharper than the floor around it; no bright outline or halo around it.';

    public const BOWLS_CONTACT = 'Each bowl — or the stand that holds the bowls — stands flat on the floor with its whole base touching it; a soft contact shadow lies under each entire base, '
        .'darkest right where it meets the floor; the bowls have the same depth of field, softness and grain as the room — never sharper '
        .'than the floor around them; no bright outline or halo around them.';

    /** Variant 2 of a bed key image (the last automatic retry; bowls: BOWLS_POSE_FIRST): the floor contact first, stated as the rule. */
    public const CONTACT_FIRST = 'Most important: the object stands ON the floor of this room like a real object — never above it, never touching it at only one point, never pasted on top of the photo.';

    /**
     * 2026-12-25 (production, cat bowls on a stand: 6 of 6 key images refused — an upright or a second
     * head, »the water bowl appears empty«; the floor contact was always right): the last automatic
     * retry of a bowls key image leads with what really failed — the moved head and the water.
     * `%1$s` = dog | cat.
     */
    public const BOWLS_POSE_FIRST = 'Most important: the %1$s has only ONE head, and it is lowered toward the bowls — its old upright head is gone completely; both bowls are full, the water almost up to the rim.';

    /**
     * 2026-12-25: what the bowls KEY IMAGE check may not fail — with a stand in front of it the animal's
     * head is naturally just behind the bowls, and clear water in a steel bowl is hard to see. An
     * upright head, a second head or a plainly dry bowl still fail. `%1$s` = dog | cat.
     */
    public const BOWLS_STILL_RULE = 'For scene_ok: a head lowered toward the bowls is right whether it is above, between or just behind them (do not measure the exact spot); '
        .'it is wrong only if the %1$s holds its head upright, looks away from the bowls or already eats or drinks. '
        .'Clear still water is hard to see in a metal or white bowl: any water line, reflection or sheen counts as water; the water bowl is wrong only if it is plainly dry or missing';

    /** With the catalogue picture as 2nd reference: take its design only, never its photo. */
    public const ITEM_REFERENCE_DESIGN_ONLY = 'Use the second reference image only for the object\'s design (shape, colours, materials, details); '
        .'do not copy that photograph\'s studio lighting, background, shadow, sharpness or camera angle.';

    /**
     * M6-W06 (David 2026-12-06): items the animal WEARS (the collar) — never on the floor, so the
     * floor-contact wording of ITEM_INTEGRATION / the floor grounding of the clip do not apply.
     */
    public const WORN_ITEMS = ['collar'];

    /** M6-W06: the collar is worn — it sits around the neck like a real collar, photographed in the room. */
    public const WORN_INTEGRATION = 'The object is a real collar worn by the animal, photographed together with it in one shot — not a pasted '
        .'cut-out or product photo: it lies snugly around the neck and follows its shape, the fur gently overlaps or parts around it where it '
        .'would naturally, it is lit by the same light as the room (same direction, softness, colour temperature and brightness) with the same '
        .'focus, depth of field and grain as the fur around it, and a soft natural shadow on the fur under it; no hard cut-out edges, no studio '
        .'lighting, never floating in front of the neck.';

    public static function isWorn(string $itemKey): bool
    {
        return in_array($itemKey, self::WORN_ITEMS, true);
    }

    /** Item key image style: KEYFRAME_STYLE without »sharp focus« — the focus of the reference image. */
    public const ITEM_STYLE = 'Realistic 35mm photograph with the same natural light, focus and depth of field as the reference image, '
        .'true-to-life fur texture and colours. Only the animal and this one object: no people, no children, no hands, no text, no watermark, no logo.'.' '.self::NO_GEAR;

    public const ITEM_PICTURE_STYLE = 'Realistic product photograph, the object alone and whole in the centre of the frame, '
        .'on a plain soft light-grey background, soft even studio light, a gentle shadow under it, sharp focus, true-to-life materials and colours. '
        .'Only the object: no animal, no people, no hands, no text, no price tag, no logo, no watermark.';

    /**
     * M6-W03: the CATALOGUE picture of an item design — the object alone (no animal), the same
     * object description that every pet-with-item prompt uses.
     */
    public function itemPicturePrompt(string $description, int $variant = 0): string
    {
        $variant = max(0, min(self::ITEM_PROMPT_VARIANTS - 1, $variant));

        return $variant === 0
            ? 'A product photograph of '.$description.'. '.self::ITEM_PICTURE_STYLE
            : 'A clean pet-shop catalogue photo showing '.$description.', standing on its own. '.self::ITEM_PICTURE_STYLE;
    }

    /**
     * M6-W03: the KEY IMAGE of a bought item — an edit of the stage's reference image: the same
     * animal now with the item (`$itemKey` decides what it does with it). `$withPicture` = the
     * design's catalogue picture is the second reference image. Breed + traits + stage only.
     *
     * David 2026-11-19: the object is re-rendered INTO the room (ITEM_INTEGRATION; the catalogue
     * picture gives its design only), the bed is sized for the breed (`$size` = ItemMediaService::sizeOf())
     * and the animal lies IN it, and the style keeps the reference image's focus (no »sharp focus«).
     * 2026-11-20 (production: »the dog is a puppy, not an extra-large dog«): a puppy / young animal
     * gets items sized for it as it is in the picture (`$size` null + `$stage`, itemSize()); the
     * bowls key image is the NEUTRAL start pose of both bowls clips (itemPose()).
     *
     * @param  array<string, string>  $traits
     * @param  array{class: string, bed_cm: int}|null  $size
     */
    public function itemImagePrompt(string $breedKey, string $itemKey, string $description, array $traits = [], ?LifeStage $stage = null, bool $withPicture = false, int $variant = 0, ?array $size = null): string
    {
        $species = self::speciesOf($breedKey);
        $this->refuseCatWithoutTraits($species, $traits);
        $noun = $species === Species::Cat ? 'cat' : 'dog';
        $subject = $traits !== [] ? $this->describe($breedKey, $traits, $stage) : $this->displayName($breedKey);
        $variant = max(0, min(self::ITEM_CHECK_VARIANTS - 1, $variant));
        $object = $withPicture
            ? $description.' — the same design as the object in the second reference image (same shape, colours and materials)'
            : $description;
        $action = self::itemPose($itemKey, $species, $object);
        // David 2026-11-04: the animal fully in / with the item, exactly four legs, nothing else on the floor.
        $anatomy = sprintf(self::POSE_ANATOMY, $noun).' '.self::itemPlacement($itemKey, $noun).' '.self::itemSize($itemKey, $noun, $size, $stage, $species).' '.sprintf(self::NO_REMNANTS, $noun);
        $contact = self::itemContact($itemKey, $noun);
        $integration = (self::isWorn($itemKey) ? self::WORN_INTEGRATION : self::ITEM_INTEGRATION).($contact !== '' ? ' '.$contact : '').($withPicture ? ' '.self::ITEM_REFERENCE_DESIGN_ONLY : '');

        // David 2026-12-08: only the worn item (the collar) itself may be worn — NO_GEAR is dropped there.
        $prompt = match (true) {
            $variant === 0 => 'The same '.$noun.' as in the first reference image ('.$subject.'), now '.$action.'. '.$anatomy.' '.$integration.' '.self::ITEM_KEEP.' '.self::ITEM_STYLE,
            // David 2026-11-19: the last retry of a bed key image leads with the floor contact;
            // 2026-12-25: of a bowls key image with the lowered single head and the water.
            $variant >= 2 && $contact !== '' => ($itemKey === 'bowls' ? sprintf(self::BOWLS_POSE_FIRST, $noun) : self::CONTACT_FIRST).' A realistic photograph, taken in one shot, of the same '.$noun.' as in the first reference image ('.$subject.') in the same room: the '.$noun.' is '.$action.'. '
                .$anatomy.' '.$integration.' '.self::ITEM_KEEP.' '.self::ITEM_STYLE,
            default => 'A realistic photograph of the same '.$noun.' as in the first reference image ('.$subject.') in the same room: the '.$noun.' is '.$action.'. '
                .$anatomy.' '.$integration.' '.self::ITEM_KEEP.' '.self::ITEM_STYLE,
        };

        return self::isWorn($itemKey) ? self::withoutGear($prompt) : $prompt;
    }

    /** David 2026-11-19: the floor contact of the bed / the bowls in their key image ('' for toys / treats). */
    public static function itemContact(string $itemKey, string $noun): string
    {
        return match ($itemKey) {
            'bed' => sprintf(self::BED_CONTACT, $noun),
            'bowls' => self::BOWLS_CONTACT,
            default => '',
        };
    }

    /**
     * David 2026-11-19: how big the item is next to the animal. The bed: big enough that the whole
     * animal lies INSIDE it with room to spare (dogs: the breed's size class and inside length);
     * bowls: sized for the dog. Toys / treats keep their own described size.
     *
     * 2026-11-20 (production: the check rejected the bowls of a Dobermann PUPPY because the prompt
     * and the rubric said »extra-large dog«): a puppy / kitten or a young animal gets items sized
     * for it AS IT IS IN THE PICTURE — never the adult class (ItemMediaService::sizeOf() is null for
     * those stages); the adult class only for adult / senior (and legacy pets without a stage).
     *
     * @param  array{class: string, bed_cm: int}|null  $size
     */
    public static function itemSize(string $itemKey, string $noun, ?array $size, ?LifeStage $stage = null, ?Species $species = null): string
    {
        $young = self::youngNoun($stage, $species ?? ($noun === 'cat' ? Species::Cat : Species::Dog));
        if ($size === null && $young !== null) {
            return match ($itemKey) {
                'bed' => 'The bed is sized for this '.$young.' as it is in the picture, not for the adult breed: clearly longer and wider than the '.$young
                    .' lying curled up, so the whole '.$young.' fits inside it with room around it, in natural proportion to it; never a small bed under it.',
                'bowls' => 'The bowls are sized for this '.$young.' as it is in the picture, not for the adult breed: small and low enough that it reaches into them comfortably, in natural proportion to its head.',
                'collar' => 'The collar is sized for the neck of this '.$young.' as it is in the picture: snug but comfortable, never loose or oversized.',
                default => 'The object has a natural size next to this '.$young.'.',
            };
        }

        return match ($itemKey) {
            'bed' => $size !== null
                ? 'The bed is a bed for a '.$size['class'].' '.$noun.', about '.$size['bed_cm'].' cm long inside — clearly longer and wider than this '.$noun
                    .' lying curled up, so the whole '.$noun.' fits inside it with room around it; never a small bed under a big '.$noun.'.'
                : 'The bed is big enough for this '.$noun.': the whole '.$noun.' fits inside it with room around it; never a small bed under a big '.$noun.'.',
            'bowls' => 'The bowls are sized for '.($size !== null ? 'a '.$size['class'].' '.$noun : 'this '.$noun).', in natural proportion to its head.',
            'collar' => 'The collar is sized for the neck of this '.$noun.': snug but comfortable, never loose, oversized or too thin for it.',
            default => 'The object has a natural size next to the '.$noun.'.',
        };
    }

    /** 2026-11-20: »puppy« / »kitten« / »young dog« / »young cat« for a growing animal; null for adult / senior / no stage. */
    public static function youngNoun(?LifeStage $stage, Species $species): ?string
    {
        $cat = $species === Species::Cat;

        return match ($stage) {
            LifeStage::Puppy => $cat ? 'kitten' : 'puppy',
            LifeStage::Young => $cat ? 'young cat' : 'young dog',
            default => null,
        };
    }

    /**
     * M6-W03: the CLIP of a bought item — start frame = the item key image only. Bed and toys
     * loop (the clip comes back close to the start), bowls and treats are played once.
     *
     * David 2026-11-19: the object stays a real object on the floor of the room — same size, place,
     * light and focus as in the start image (both variants).
     * 2026-11-20: the bowls clip starts from the NEUTRAL key image pose (head lowered toward the bowls,
     * mouth closed) and lowers into the FOOD bowl (itemMotion()); never into the water bowl.
     *
     * @param  array<string, string>  $traits
     */
    public function itemClipPrompt(string $breedKey, string $itemKey, string $description, array $traits = [], ?LifeStage $stage = null, int $variant = 0): string
    {
        $species = self::speciesOf($breedKey);
        $noun = $species === Species::Cat ? 'cat' : 'dog';
        $subject = $this->clipSubject($breedKey, $species, $traits, $stage);
        $style = $species === Species::Cat ? self::CAT_LOOP_STYLE : self::LOOP_STYLE;
        $loops = in_array($itemKey, ['bed', 'toy_1', 'toy_2', 'collar'], true);
        $note = $loops ? self::LOOP_NOTE : self::SAME_FRAME_PHASE_NOTE;
        $motion = self::itemMotion($itemKey, $species);
        $grounded = ($itemKey === 'bed' ? 'The '.$noun.' stays lying inside the bed. ' : '')
            .(self::isWorn($itemKey)
                // M6-W06: the collar is worn — it stays around the neck, never on the floor.
                ? 'The collar stays around the '.$noun.'\'s neck the whole time, the same size, colour and position as in the image; it never slips off, floats, grows, shrinks or changes.'
                : 'The object stays a real object resting on the floor of this room, the same size, in the same place, light and focus as in the image; it never floats, grows, shrinks or changes.');

        if ($itemKey === 'bed') {
            // David 2026-11-19: the bed clip is a calm sleep clip, calmer with every retry (variants 0–2).
            return $this->sleepClipPrompt($subject, $species, $motion, $variant,
                ($variant === 0 ? 'The object stays exactly as in the image ('.$description.'). ' : '').$grounded);
        }

        if ($itemKey === 'bowls') {
            $food = self::foodOf($species);
            $only = 'It eats only from the bowl with '.$food.'; it never drinks and never puts its head in the bowl with water.';

            return match (true) {
                $variant === 0 => 'The same '.$subject.' as in the image, starting with its head lowered toward the two bowls, then '.$motion.'. '.$only.' The bowls stay exactly as in the image ('.$description.'). '.$grounded.' '.$note.' '.$style,
                $variant === 1 => 'A realistic video of the same '.$subject.' as in the start image: from its head lowered toward the two bowls, '.$motion.'. '.$only.' '.$grounded.' '.$note.' '.$style,
                default => 'A realistic video of the same '.$subject.' as in the start image, standing still at the bowls: it turns its head to the bowl with '.$food
                    .' — not the bowl with water — lowers its muzzle into it and eats, chewing with clearly visible jaw movement, then lifts its head and licks its lips. '
                    .$only.' Its body and legs do not move. '.$grounded.' '.$style,
            };
        }

        if ($species === Species::Cat && self::isToy($itemKey)) {
            $grounded .= ' '.self::CAT_TOY_STAYS;
        }

        $prompt = $variant === 0
            ? 'The same '.$subject.' as in the image, '.$motion.'. The object stays exactly as in the image ('.$description.'). '.$grounded.' '.$note.' '.$style
            : 'A realistic video of the same '.$subject.' as in the start image: '.$motion.'. '.$grounded.' '.$note.' '.$style;

        // David 2026-12-08: the collar clip keeps its collar — NO_GEAR is dropped only there.
        return self::isWorn($itemKey) ? self::withoutGear($prompt) : $prompt;
    }

    /** Negative prompt of an item clip (start frame only, like a loop; the bed: a sleep clip — David 2026-11-19). */
    public function itemClipNegativePrompt(Species $species, string $itemKey = ''): string
    {
        return match ($itemKey) {
            'bed' => $this->sleepNegativePrompt($species),
            // 2026-11-20: the eating clip never drinks (drinking is its own clip).
            'bowls' => $this->loopNegativePrompt($species).', '.self::EAT_NEGATIVE,
            'toy_1', 'toy_2' => $this->loopNegativePrompt($species).($species === Species::Cat ? ', '.self::CAT_TOY_NEGATIVE : ''),
            // David 2026-12-08: »collar« is negative everywhere except in the collar's own clip.
            default => self::isWorn($itemKey) ? self::withoutGear($this->loopNegativePrompt($species)) : $this->loopNegativePrompt($species),
        };
    }

    /** 2026-12-25: a cat's toy (often tiny, with a string) stays whole and in view for the whole clip. */
    public const CAT_TOY_STAYS = 'The whole toy, with every part of it (tail, string, feathers), stays visible in every frame; the paw only touches it lightly and never covers, throws or drags it away.';

    /** 2026-12-25: added to the loop negative prompt of a cat's toy clips. */
    public const CAT_TOY_NEGATIVE = 'pouncing, jumping, toy disappearing, toy hidden under the paw, toy flying away, toy jumping to another place, toy losing its tail or string, second toy';

    private static function isToy(string $itemKey): bool
    {
        return in_array($itemKey, ['toy_1', 'toy_2'], true);
    }

    /** 2026-11-20: added to the loop negative prompt of the bowls' EATING clip. */
    public const EAT_NEGATIVE = 'drinking water, lapping water, head in the water bowl, walking away, leaving the bowls, bowls moving';

    /** The food word of the bowls (the designs: »brown dry kibble« for dogs, »brown cat food« for cats). */
    private static function foodOf(Species $species): string
    {
        return $species === Species::Cat ? 'cat food' : 'kibble';
    }

    /**
     * David 2026-11-20: what the animal does in the bowls' DRINKING clip (David's wording; the start of
     * the clip check's intent). Since the production fix of the same day the clip starts from the
     * NEUTRAL key image (head lowered toward the bowls, mouth closed), so it first lowers its head into the
     * bowl WITH WATER.
     */
    public const DRINK_MOTION = 'lowering its head into the bowl with clear water and drinking water from it: lapping the water with its tongue, small calm head movements, staying in the same spot';

    public const CAT_DRINK_MOTION = 'lowering its head into the bowl with clear water and drinking water from it: lapping the water with quick small flicks of its tongue, small calm head movements, staying in the same spot';

    /**
     * 2026-11-20 (production: every drinking clip failed with »eating kibble in the first frame«): the
     * check rule of both bowls clips — the first frame is the neutral start pose, the action is
     * judged over the whole clip. `%1$s` = the animal, `%2$s` = what it must do, `%3$s` = the fail.
     */
    public const BOWLS_CHECK_RULE = 'the first frame is the neutral start pose at the bowls (the %1$s\'s head lowered toward the two bowls, above or just behind them, mouth closed, not eating or drinking yet) — that is right, never a fail by itself; '
        .'judge the action over the whole clip: action_done is false only if the %1$s %3$s, or never %2$s';

    /** The drinking clip is calm: LOOP_STYLE with calm instead of lively motion. */
    public const DRINK_STYLE = 'Keep the dog\'s exact appearance, size, coat colours and markings from the image; the same single dog throughout. '
        .'Static locked-off camera, no zoom, no pan, no cuts, same room and natural light. '
        .'Realistic, natural, calm dog motion with correct anatomy and weight. No people, no hands, no other animals, no text.'.' '.self::NO_GEAR;

    public const CAT_DRINK_STYLE = 'Keep the cat\'s exact appearance, size, coat colours and markings from the image; the same single cat throughout. '
        .'Static locked-off camera, no zoom, no pan, no cuts, same room and natural light. '
        .'Realistic, natural, calm cat motion with correct anatomy and weight. No people, no hands, no other animals, no text.'.' '.self::NO_GEAR;

    /** Added to the loop negative prompt of a drinking clip: never eating, never leaving the bowls. */
    public const DRINK_NEGATIVE = 'eating kibble, eating food, chewing food, food in the mouth, head in the food bowl, touching the food bowl, sniffing the kibble, '
        .'walking away, leaving the bowls, turning away, lying down, jumping, spilling water, empty water bowl, bowls moving';

    /**
     * David 2026-11-20 (»1+A se strinjam«): the bowls' DRINKING clip — start frame = the SAME bowls key
     * image as the eating clip (both bowls are in it), the animal drinks from the water bowl, calmly,
     * in the same spot. Played once after an accepted »Voda«. Variants escalate per check retry like
     * the other item clips (ItemMedia::checkVariant()).
     * 2026-11-20 (production: Kling kept EATING — the old key image showed the head in the kibble):
     * the start frame is now the neutral pose (head lowered toward the bowls, mouth closed); the animal
     * lowers its head into »the bowl with clear water« (named by its content, not by a side — the
     * key image's composition is not fixed) and never touches the food bowl.
     *
     * @param  array<string, string>  $traits
     */
    public function itemDrinkClipPrompt(string $breedKey, string $description, array $traits = [], ?LifeStage $stage = null, int $variant = 0): string
    {
        $species = self::speciesOf($breedKey);
        $noun = $species === Species::Cat ? 'cat' : 'dog';
        $subject = $this->clipSubject($breedKey, $species, $traits, $stage);
        $style = $species === Species::Cat ? self::CAT_DRINK_STYLE : self::DRINK_STYLE;
        $motion = $species === Species::Cat ? self::CAT_DRINK_MOTION : self::DRINK_MOTION;
        $food = self::foodOf($species);
        $only = 'The '.$noun.' drinks only from the bowl with water; it never eats, never touches or sniffs the bowl with '.$food.' and never puts its head in it.';
        $grounded = 'Both bowls stay real objects resting on the floor of this room, the same size, in the same place, light and focus as in the image; they never float, slide, grow, shrink or change.';
        $note = 'The lapping and the small head movements are clearly visible and natural, never a still image.';

        return match (true) {
            $variant === 0 => 'The same '.$subject.' as in the image, starting with its head lowered toward the two bowls, then '.$motion.'. '.$only.' The bowls stay exactly as in the image ('.$description.'). '.$grounded.' '.$note.' '.$style,
            $variant === 1 => 'A realistic video of the same '.$subject.' as in the start image: from its head lowered toward the two bowls, '.$motion.'. '.$only.' '.$grounded.' '.$note.' '.$style,
            default => 'A realistic, calm video of the same '.$subject.' as in the start image, standing still at the bowls: it turns its head to the bowl with clear water — not the bowl with '.$food
                .' — lowers its muzzle into the water and laps it with its tongue, small calm head movements. '.$only.' Its body and legs do not move. '.$grounded.' '.$style,
        };
    }

    /** Negative prompt of the bowls' drinking clip: the loop negative + no eating, no walking away. */
    public function itemDrinkClipNegativePrompt(Species $species): string
    {
        // QA #1459: a cat's bowl holds cat food, not kibble.
        $negative = $species === Species::Cat ? str_replace('kibble', 'cat food', self::DRINK_NEGATIVE) : self::DRINK_NEGATIVE;

        return $this->loopNegativePrompt($species).', '.$negative;
    }

    /**
     * What the drinking clip should show (the item clip check's »action_done«): the prompt's motion +
     * the neutral-start rule (2026-11-20, BOWLS_CHECK_RULE) — it fails only for eating or never drinking.
     */
    public static function itemDrinkClipIntent(Species $species): string
    {
        $food = self::foodOf($species);

        return ($species === Species::Cat ? self::CAT_DRINK_MOTION : self::DRINK_MOTION).'; '
            .sprintf(self::BOWLS_CHECK_RULE, $species === Species::Cat ? 'cat' : 'dog', 'drinks from the bowl with water', 'eats '.$food.' or puts its head into the bowl with '.$food);
    }

    /**
     * What the drinking clip's scene is (the clip check): the neutral start pose at the bowls (its key
     * image), then the head into the bowl with water; the size relative to the animal's stage (2026-11-20).
     *
     * @param  array{class: string, bed_cm: int}|null  $size
     */
    public static function itemDrinkScene(Species $species, string $description, ?array $size = null, ?LifeStage $stage = null): string
    {
        $noun = $species === Species::Cat ? 'cat' : 'dog';

        return 'starting at '.$description.' with its head lowered toward the two bowls, then lowering it into the bowl with clear water. '.self::itemSize('bowls', $noun, $size, $stage, $species);
    }

    /**
     * QA #1459 m4: what the bowls' EATING clip's scene is (the clip check) — the same neutral start
     * pose as the drinking clip, then the head into the bowl with kibble / cat food.
     *
     * @param  array{class: string, bed_cm: int}|null  $size
     */
    public static function itemEatScene(Species $species, string $description, ?array $size = null, ?LifeStage $stage = null): string
    {
        $noun = $species === Species::Cat ? 'cat' : 'dog';

        return 'starting at '.$description.' with its head lowered toward the two bowls, then lowering it into the bowl with '.self::foodOf($species).'. '.self::itemSize('bowls', $noun, $size, $stage, $species);
    }

    /**
     * David 2026-11-04: where the animal's body is in an item key image (the bed: entirely in it —
     * production had a 4th paw sticking out under the bed; 2026-11-19: a big Dobermann lay ON TOP
     * of a small bed, body hanging over it — the animal lies IN the bed, on its cushion inside the
     * rim). `$noun` = dog | cat.
     */
    private static function itemPlacement(string $itemKey, string $noun): string
    {
        if (self::isWorn($itemKey)) {
            // M6-W06: the collar is around the neck; nothing new on the floor.
            return 'The collar is around the '.$noun.'\'s neck, clearly visible at the front of the neck. All four legs belong to the '.$noun.'\'s body; nothing else is added to the room or the floor.';
        }

        return $itemKey === 'bed'
            ? 'The whole '.$noun.' lies in the bed, on its cushion inside its rim or sides: its body, all four legs and paws and its tail are inside the bed or tucked under its own body; no paw, leg or part of the body hangs over the edge or out under or beside the bed.'
            : 'All four legs belong to the '.$noun.'\'s body; apart from the '.$noun.' and this one object nothing else is on the floor.';
    }

    /**
     * What an item key image should show (the vision check's scene — StillQualityService): the
     * same words as the prompt's action, plus the size rule (David 2026-11-19).
     *
     * @param  array{class: string, bed_cm: int}|null  $size
     */
    public static function itemScene(string $itemKey, Species $species, string $description, ?array $size = null, ?LifeStage $stage = null): string
    {
        $noun = $species === Species::Cat ? 'cat' : 'dog';

        return self::itemPose($itemKey, $species, $description).'. '.self::itemSize($itemKey, $noun, $size, $stage, $species)
            .($itemKey === 'bowls' ? ' '.sprintf(self::BOWLS_STILL_RULE, $noun) : '');
    }

    /** What the animal does with the item in its key image. */
    private static function itemPose(string $itemKey, Species $species, string $object): string
    {
        $cat = $species === Species::Cat;

        return match ($itemKey) {
            'bed' => $cat ? 'curled up asleep in '.$object.', eyes closed, relaxed' : 'lying curled up asleep in '.$object.', eyes closed, relaxed',
            // 2026-11-20 (production: Kling kept eating in the DRINKING clip, its check saw kibble in
            // frame 1 and a water bowl without visible water): a NEUTRAL pose both bowls clips start
            // from — not eating or drinking yet, both bowls visibly filled. 2026-12-25: »lowered toward
            // the bowls« instead of »between, just above« (impossible behind a raised stand).
            'bowls' => 'standing right at '.$object.', its head lowered toward the two bowls, its muzzle just above or just behind them, mouth closed — not eating or drinking yet; '
                .'the food bowl is visibly filled with '.($cat ? 'cat food' : 'dry kibble').' and the water bowl is filled almost to the rim with clear water '
                .'(a visible water line around the edge and a bright soft reflection of the window on the water surface — clearly water, never an empty-looking bowl)',
            // M6-W06 (David 2026-12-06): the collar replaces the IDLE scene — a calm, alert sitting pose.
            'collar' => 'sitting calmly on the floor facing the camera, relaxed and alert, wearing '.$object.' around its neck, the collar clearly visible at the front of its neck',
            'treats' => $cat ? 'crouched on the floor, sniffing and nibbling '.$object.' lying in front of its front paws' : 'sitting on the floor, holding '.$object.' gently in its mouth',
            default => $cat ? 'in a playful crouch on the floor, batting at '.$object.' with one front paw' : 'lying on the floor in a playful pose, holding '.$object.' between its front paws and mouthing it',
        };
    }

    /** What an item clip should show the animal doing (the clip check's »action_done«) — the prompt's motion. */
    public static function itemClipIntent(string $itemKey, Species $species): string
    {
        if ($itemKey === 'bowls') {
            // 2026-11-20: the eating clip starts from the neutral pose too (BOWLS_CHECK_RULE).
            $food = self::foodOf($species);

            return self::itemMotion($itemKey, $species).'; '
                .sprintf(self::BOWLS_CHECK_RULE, $species === Species::Cat ? 'cat' : 'dog', 'eats from the bowl with '.$food, 'drinks or puts its head into the bowl with water');
        }

        return self::itemMotion($itemKey, $species);
    }

    /** What the animal does in the item clip. */
    private static function itemMotion(string $itemKey, Species $species): string
    {
        $cat = $species === Species::Cat;

        return match ($itemKey) {
            // David 2026-11-19: calm — the old »clearly visible breathing, an ear twitching, a small shift of a paw« woke the puppy.
            'bed' => 'sleeping in its bed, '.PetStateEnum::SLEEP_MOTION,
            // 2026-11-20: from the neutral key image pose into the food bowl (never the water bowl).
            'bowls' => 'lowering its head into the bowl with '.self::foodOf($species).' and eating from the food bowl: chewing with clearly visible jaw movement, then lifting its head and licking its lips contentedly',
            'collar' => 'sitting calmly in the same spot wearing its collar: breathing, looking around with small head turns, blinking, ears moving'.($cat ? ', the tail tip flicking gently' : ', a gentle tail wag'),
            'treats' => 'eating the treat: picking it up, chewing it with clearly visible jaw movement, then licking its lips happily',
            // 2026-12-25 (production: a small toy mouse vanished, »teleported« or lost its string tail in
            // 5 clips): no pounce and no fast batting — the paw must not cover or throw the toy.
            default => $cat
                ? 'playing with the toy: tapping it softly with one front paw a few times while staying in its crouch, its eyes on the toy, the whole toy in view in the same spot'
                : 'playing with the toy: tugging and shaking it playfully, tail wagging, staying in the same spot on the floor',
        };
    }

    /** @param  array<string, string>  $traits */
    private function clipSubject(string $breedKey, Species $species, array $traits, ?LifeStage $stage): string
    {
        $fallback = (string) config("breed_appearance.{$breedKey}.display_name", $species === Species::Cat ? 'cat' : 'dog');

        if ($traits === []) {
            return $fallback;
        }

        // Cats describe their stage (kitten tail, …) like videoPrompt(); dogs stay stage-free.
        return $species === Species::Cat ? $this->describe($breedKey, $traits, $stage) : $this->describe($breedKey, $traits);
    }

    /**
     * Breed key + DNA v2 traits of a pet (empty traits for a v1 dog).
     *
     * @return array{0: string, 1: array<string, string>}
     */
    public function subjectOf(Pet $pet): array
    {
        return $this->dnaOf($pet);
    }

    /**
     * AI Lab only (clip comparison, 2026-10-20): the state video prompt with
     * the state's motion replaced by an admin-written motion ("sits on
     * command, then holds the sit …"). Subject, look lock, static camera and
     * the "no people, no hands, no other animals, no text" rules stay as in
     * videoPrompt(); only "subtle, slow, loopable" is dropped (CUSTOM_MOTION_STYLE).
     *
     * @param  array<string, string>  $traits
     */
    public function customMotionVideoPrompt(string $breedKey, string $motion, array $traits = []): string
    {
        $species = self::speciesOf($breedKey);
        $motion = rtrim(trim($motion), " \t.");

        if ($species === Species::Cat) {
            $subject = $traits !== [] ? $this->describe($breedKey, $traits) : (string) config("breed_appearance.{$breedKey}.display_name", 'cat');

            return 'The same '.$subject.' as in the image '.$motion.'. '.self::CAT_CUSTOM_MOTION_STYLE;
        }

        $subject = $traits !== [] ? $this->describe($breedKey, $traits) : (string) config("breed_appearance.{$breedKey}.display_name", 'dog');

        return 'The same '.$subject.' as in the image '.$motion.'. '.self::CUSTOM_MOTION_STYLE;
    }
}
