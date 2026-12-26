<?php

namespace App\Services\RealPet\Assistant;

use Illuminate\Support\Str;

/**
 * Our own checked care knowledge for the AI assistant (M6-A03b, PHASE2_SPEC §7 A7): finds the few
 * entries a question is about, so the model answers from them and not from memory.
 *
 *  - Foods: resources/data/assistant-foods.json, written by scripts/export-care-knowledge.mjs from
 *    the published food base (docs/research/care). Never edit it by hand.
 *  - Everyday care (meals, water, sleep …): TOPICS below, each with its source ids from
 *    docs/research/{dog,cat}-data/sources.md.
 *
 * Plain word search over Slovenian, English and German, no AI and no external call. A wrong hit only
 * costs a few tokens; a missed one means the model answers without our entry, as before.
 */
class CareKnowledge
{
    /** At most this many foods and topics go into one question (cost). */
    public const MAX_FOODS = 4;

    public const MAX_TOPICS = 3;

    /** Words of a food's name that do not say which food it is (without diacritics and endings). */
    private const FILLER = '(?:kuhan|surov|pecen|susen|suh|mlet|majhn|mal|sladk|slan|mastn|div|energijsk|sportn|rdec|macj|mack|muc|pasj|drug|brez|napitk|pijac|hran|meso|mes'
        .'|cooked|raw|baked|dried|plain|wild|fresh|store|bought|sweet|salty|salted|fatty|energy|sports|drinks|other|with|without|dog|cat|kitten|food|meat|for|the|and'
        .'|roh|gekocht|getrocknet|suss|salzig|fett|frisch|ander|ohne|hund|katze|futter|fleisch|fur|aus|vom|von|mit|und|oder|der|die|das|iz|za|ali)';

    /** Everyday names the food base does not use (without diacritics). */
    private const ALIASES = [
        'corn' => ['koruza', 'mais'], 'cereal' => ['cerealien', 'kosmici'], 'xylitol' => ['birkenzucker', 'brezov sladkor'],
        'catnip' => ['minze'], 'sweet-potato' => ['susskartoffeln'],
    ];

    /** Names that are also everyday words: »med sprehodom« (during) is not honey, »kako« (how) not a persimmon. */
    private const HOMONYMS = [
        'med' => 'med(?:u|om)?(?! \w+(?:om|em|jo|o|mi|ma)\b)',
        'kaki' => 'kaki(?:s|j\w{1,2})?',
    ];

    /** Endings a name may take after its stem (cases and plurals). */
    private const ENDINGS = '(?:a|e|i|o|u|s|n|m|es|en|er|om|em|ov|ev|ih|ah|am|ja|je|ju|jo|ami|imi|ega|emu|ne|no|ni|na|nega|cek|cka|ka|ke|ko|jem|jev|ije|ov\w{1,3})';

    /**
     * @var list<array{topic: string, species: 'dog'|'cat', words: string, fact: string, sources: string}>
     */
    private const TOPICS = [
        ['topic' => 'meals', 'species' => 'dog', 'words' => self::MEALS, 'fact' => 'Meals per day: 8 to 12 weeks old 4, 3 to 6 months 3, 6 to 12 months 2, adult at least 2 (one source: 1 can be enough), senior 2 to 3 smaller ones.', 'sources' => 'S14,S18,S19'],
        ['topic' => 'meals', 'species' => 'cat', 'words' => self::MEALS, 'fact' => 'Meals per day: 6 to 12 weeks old 4, 3 to 6 months 3, 6 to 12 months 2, adult and senior 1 to 2.', 'sources' => 'C2,C3'],
        ['topic' => 'not_eating', 'species' => 'cat', 'words' => self::NOT_EATING, 'fact' => 'A cat that stops eating for a few days in a row risks a serious liver disease; it needs a vet promptly.', 'sources' => 'C24,C25'],
        ['topic' => 'water', 'species' => 'dog', 'words' => self::WATER, 'fact' => 'Fresh water must be available at all times. Dogs usually need about 60 to 80 ml per kg of body weight a day (another source: 20 to 70); more than 100 ml per kg a day is not normal.', 'sources' => 'S18,S22,S23'],
        ['topic' => 'water', 'species' => 'cat', 'words' => self::WATER, 'fact' => 'Fresh water at all times, bowls washed and refilled daily and placed at least 50 cm from the food and the litter box. Cats need about 55 to 70 ml per kg of body weight a day, food included.', 'sources' => 'C2,C4,C5'],
        ['topic' => 'sleep', 'species' => 'dog', 'words' => self::SLEEP, 'fact' => 'Sleep per day: 4 to 12 weeks old 15 to 20 hours, 3 to 6 months 14 to 16, older than 6 months 12 to 14; senior dogs sleep more.', 'sources' => 'S14,S28'],
        ['topic' => 'sleep', 'species' => 'cat', 'words' => self::SLEEP, 'fact' => 'Cats sleep 12 to 16 hours a day, kittens up to 20.', 'sources' => 'C12'],
        ['topic' => 'exercise', 'species' => 'dog', 'words' => '\bsprehod|\bgiban|\btek(a|e|el|anje)?\b|\bvadb|\bwalk|\bexercis|\brun(ning)?\b|spazier|bewegung|\bgassi|auslauf|joggen', 'fact' => 'Adult dogs need 30 minutes to 2 hours of activity a day, depending on the breed. Senior dogs do better with frequent short walks than one long one.', 'sources' => 'S14,S24'],
        ['topic' => 'play', 'species' => 'cat', 'words' => '\bigra|\bplay|\btoy|spiel|dolgcas|\bbored|langweil', 'fact' => 'Two or three play sessions of 10 to 15 minutes a day; kittens more often. Move the toy away from the cat like prey, not in front of its face.', 'sources' => 'C10,C11'],
        ['topic' => 'house_training', 'species' => 'dog', 'words' => '\blula|\bkaka|\bpolula|\bpokaka|na potrebo|stranisc|sobn\w* cist|navad\w* na cist|\bpee|\bpoop|\bpotty|toilet|house.?train|pinkel|stubenrein|\bkot\b|geschaft', 'fact' => 'A puppy can hold its bladder about one hour per month of age (plus or minus an hour). Take it out about every 2 hours by day and after eating, naps and play. Training usually takes 4 to 6 months, sometimes a year.', 'sources' => 'S30,S31'],
        ['topic' => 'litter_box', 'species' => 'cat', 'words' => '\bpesk|\bpesek|stranisc|\blula|\bkaka|\bpolula|\bpokaka|\blitter|\bpee|\bpoop|toilet|katzenklo|katzentoilette|streu|pinkel', 'fact' => 'Adult cats usually pee 2 to 4 times and poo 1 to 2 times a day. Scoop the box once or twice a day and change all the litter with a wash about once a week.', 'sources' => 'C5,C6,C7'],
        ['topic' => 'teething', 'species' => 'dog', 'words' => '\bzob|\bgriz|\bzvec|\bteeth|\bchew|\bbit(e|es|ing)\b|\bnip|zahn|\bkau|\bbeiss|knabber', 'fact' => 'Baby teeth fall out from about 12 to 16 weeks and the adult teeth are in at about 6 months; the intense chewing usually ends then. Later chewing often comes from boredom, stress or being left alone.', 'sources' => 'S32,S33'],
        ['topic' => 'scratching', 'species' => 'cat', 'words' => '\bprask|scratch|kratz', 'fact' => 'Scratching is normal and necessary, never punish it. Take the cat to its scratcher and reward it there at once.', 'sources' => 'C23'],
        ['topic' => 'training', 'species' => 'dog', 'words' => '\bsola|\bsolan|\buci\b|\bnauci|\bukaz|\bubog|\bodpoklic|\btrain|\bteach|\bcommand|\bobey|\brecall|erzieh|\btraini|beibring|\bkommando|gehorch|ruckruf', 'fact' => 'Training can start at about 8 weeks. Keep a puppy session to 5 to 10 minutes and at most about 15 minutes a day. First: come, loose-leash walking, sit, down, stay. Obedience can dip at about 8 months.', 'sources' => 'S36,S37,S43'],
        ['topic' => 'socialisation', 'species' => 'dog', 'words' => 'socializ|socialis|sozialisier|navad\w* na (ljudi|otrok|druge)|get used to', 'fact' => 'The most important time to meet people, sounds and other animals is from about 3 to 14 weeks of age.', 'sources' => 'S44'],
    ];

    private const MEALS = 'kolikokrat[^.!?]{0,40}(\bje\b|\bjesti|hran|obrok|\bjed)|\bobrok|\bhranjen|\bhranim|\bhraniti|how (often|many times)[^.!?]{0,40}(\beat|\bfeed|\bfed\b)|\bmeals?\b|\bfeeding|wie oft[^.!?]{0,40}(fress|futter)|mahlzeit|\bfutter(n|ung)\b';

    private const NOT_EATING = '(\bne|noce|nehal\w*|zavrac\w*)\s+(\w+\s+){0,2}(je\b|jesti|hran)|\bnic ne (je|poje)\b|\bni (\w+ ){0,2}(jedel|jedla|pojedel|pojedla)|brez apetit|\b(not|won\W?t|stopped|refus\w*|hasn\W?t|doesn\W?t|isn\W?t)\s+(\w+\s+){0,2}(eat|food)|no appetite|(frisst|isst)\s+(\w+\s+){0,3}(nicht|nichts|kaum)|kein(en)? appetit|nichts gefressen';

    private const WATER = '\bvod[aeo]\b|\bpij|\bpopi|\bzej|\bdrink|\bthirst|\bwater|trink|wasser|durst';

    private const SLEEP = '\bspi(jo|m|s)?\b|\bspan|\bspati|\bsleep|\bschlaf';

    /** @var list<array{slug: string, species: string, level: string, names: list<string>, answer: string, what_to_do: string, serving: string|null}>|null */
    private static ?array $foods = null;

    /**
     * @return array{foods: list<array{food: string, level: string, facts: string, if_eaten: string, how_to_give: string|null}>, care: list<string>}
     */
    public function find(string $text, string $species): array
    {
        $plain = self::plain($text);

        return ['foods' => $this->foodsIn($plain, $species), 'care' => $this->topicsIn($plain, $species)];
    }

    /** @return list<array{topic: string, species: 'dog'|'cat', words: string, fact: string, sources: string}> */
    public static function topics(): array
    {
        return self::TOPICS;
    }

    /** @return list<string> slugs of the foods found, best first */
    public function foodSlugs(string $text, string $species): array
    {
        return array_column($this->rankedFoods(self::plain($text), $species), 'slug');
    }

    /** @return list<array{food: string, level: string, facts: string, if_eaten: string, how_to_give: string|null}> */
    private function foodsIn(string $plain, string $species): array
    {
        return array_map(fn (array $f): array => [
            'food' => str_replace('-', ' ', $f['slug']), 'level' => $f['level'], 'facts' => $f['answer'],
            'if_eaten' => $f['what_to_do'], 'how_to_give' => $f['serving'],
        ], $this->rankedFoods($plain, $species));
    }

    /**
     * The more words of a name are in the question, the better the hit; of equal ones the more
     * dangerous food comes first (the base is sorted that way by LEVELS).
     *
     * @return list<array{slug: string, species: string, level: string, names: list<string>, answer: string, what_to_do: string, serving: string|null}>
     */
    private function rankedFoods(string $plain, string $species): array
    {
        $levels = array_flip(['toxic', 'dangerous', 'not_recommended', 'small_amounts']);
        $hits = [];
        foreach (self::foods() as $food) {
            if ($food['species'] === $species && ($score = self::score([...$food['names'], ...(self::ALIASES[$food['slug']] ?? [])], $plain)) > 0) {
                $hits[] = [$score, $levels[$food['level']] ?? 0, $food];
            }
        }
        usort($hits, fn (array $a, array $b): int => [$b[0], $a[1]] <=> [$a[0], $b[1]]);

        return array_column(array_slice($hits, 0, self::MAX_FOODS), 2);
    }

    /** @return list<string> */
    private function topicsIn(string $plain, string $species): array
    {
        $hits = array_filter(self::TOPICS, fn (array $t): bool => $t['species'] === $species && preg_match('/'.$t['words'].'/', $plain) === 1);

        return array_slice(array_column($hits, 'fact'), 0, self::MAX_TOPICS);
    }

    /**
     * Matching words of the best of the food's names; 0 = only filler matched (»raw«, »suho«).
     *
     * @param  list<string>  $names
     */
    private static function score(array $names, string $plain): int
    {
        $best = 0;
        foreach ($names as $name) {
            // »Koruza (zrna sladke koruze)«, »Bučke / cukini«: any of the parts is enough.
            foreach (preg_split('/[(),\/…]|\b(?:in|and|und|ali|or|oder)\b/u', self::plain($name)) ?: [] as $part) {
                $words = array_filter(preg_split('/[^a-z0-9]+/', $part) ?: [], fn (string $w): bool => strlen($w) >= 3);
                $found = array_filter($words, fn (string $w): bool => preg_match('/\b'.self::stem($w).'\b/', $plain) === 1);
                $named = array_filter($found, fn (string $w): bool => preg_match('/^'.self::FILLER.self::ENDINGS.'?$/', $w) !== 1);
                // »Cat food« has only filler words: then all of them must be there.
                if ($named !== [] || (count($words) > 1 && count($found) === count($words))) {
                    $best = max($best, count($found));
                }
            }
        }

        return $best;
    }

    /** A pattern for the word in its other forms: »čokolada« finds »čokolado«, »piščanec« finds »piščanca«. */
    private static function stem(string $word): string
    {
        if (isset(self::HOMONYMS[$word])) {
            return self::HOMONYMS[$word];
        }
        $stem = match (true) {
            preg_match('/^(\w{3,})e([cknl])$/', $word, $m) === 1 => $m[1].'e?'.$m[2],
            preg_match('/^(\w{2,}?)(?:ies|y)$/', $word, $m) === 1 => $m[1].'(?:y|ie)',
            preg_match('/^(\w{3,}?)(?:es|en)$/', $word, $m) === 1 => $m[1].'(?:es|en)?',
            preg_match('/^(\w{3,})s$/', $word, $m) === 1 => $m[1].'s?',
            preg_match('/^(\w{4,})[aeiou]$/', $word, $m) === 1 => $m[1],
            // »pesa« (beet) must not find »pes« (dog): a short stem needs an ending.
            preg_match('/^(\w{2,3})[aeiou]$/', $word, $m) === 1 => $m[1].'(?=\w)',
            default => $word,
        };

        return $stem.self::ENDINGS.'?';
    }

    private static function plain(string $text): string
    {
        return (string) preg_replace('/\s+/', ' ', Str::lower(Str::ascii($text)));
    }

    /** @return list<array{slug: string, species: string, level: string, names: list<string>, answer: string, what_to_do: string, serving: string|null}> */
    public static function foods(): array
    {
        return self::$foods ??= json_decode((string) file_get_contents(resource_path('data/assistant-foods.json')), true, flags: JSON_THROW_ON_ERROR);
    }
}
