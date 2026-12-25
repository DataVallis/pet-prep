<?php

namespace App\Services\RealPet\Assistant;

use Illuminate\Support\Str;

/**
 * Fixed emergency rule of the AI assistant (M6-A01, PHASE2_SPEC §7): words that mean »call a vet
 * now«, checked BEFORE any AI. It must work when the AI is down, over budget or wrong, so it is a
 * plain word list (Slovenian, English and German, always all three). It rather warns once too
 * often: the parent can answer »not an emergency« and ask again.
 */
class EmergencySigns
{
    private const EATEN = '(pojed|poje\b|sned|zauzi|zauzil|pozr|pogoltn|popil|poliza|jedel|jedla|jedl|zvecil|ate\b|eat|swallow|ingest|drank|licked|chewed|gefressen|frass|frisst|verschluck|gegessen|getrunken|geleckt)';

    private const TOXIC = '(cokolad|chocolat|schoko|grozdj|rozin|grape|raisin|traube|rosine|ksilitol|xylit|birkenzucker|cebul|onion|zwiebel|cesen|cesna|garlic|knoblauch|lilij|\blily|\blilies|\blilie|ibuprofen|paracetamol|acetaminophen|aspirin|tablet|zdravil|\bpills?\b|medication|medicine|medikament|baterij|batter(y|ies)|batterie|makadamij|macadamia|cigaret|zigarette|nikotin|nicotine|marihuan|cannabis|konoplj|hasis|alkohol|alcohol|cistil|bleach|detergent|reinigungsmittel)';

    private const OBJECT = '(\bigl|\bkost|igrac|\bnit|vrvic|kamen|trnek|nogavic|needle|\bbones?\b|\btoy|string|\bstone|\bhook|\bsock|nadel|knochen|spielzeug|faden|schnur|\bhaken|socke)';

    /** @return array<string, string> sign → pattern over lower-case text without diacritics */
    private static function patterns(): array
    {
        return [
            'breathing' => '/(tezko|komaj|ne more|\bne)\s+(\w+\s+)?diha|dusi se|se dusi|se je dusi|lovi sapo|hlasta za zrakom'
                .'|(can\W?t|cannot|not|struggl\w*|difficult\w*|trouble|hard)\s+(to\s+|with\s+)?(\w+\s+)?breath|chok(ing|es)|gasping'
                .'|atemnot|atmet\s+(\w+\s+)?(nicht|schwer|kaum)|keine luft|erstick/',
            'seizure' => '/\bkrc(i|e|ev|ih)\b|epilep|bozjast|seizure|convuls|krampf|krampft/',
            'collapse' => '/zgrudi|nezavest|ne odziva|ne odzove|omedle|collaps|unconscious|unresponsive|passed out|faint(ed|ing)|zusammengebrochen|bewusstlos|reagiert nicht|ohnmacht/',
            'poison' => '/zastrup|\bstrup(a|u|om)?\b|antifriz|podganj|misji strup|poison|antifreeze|rat bait|slug (bait|pellet)|vergift|\bgift\b.{0,30}(gefressen|gegessen|geschluckt|verschluckt|erwischt)|(frisst|frass)\W.{0,20}\bgift\b|rattengift|schneckenkorn|giftkoder|frostschutz'
                .'|'.self::EATEN.'.{0,60}'.self::TOXIC.'|'.self::TOXIC.'.{0,60}'.self::EATEN.'/',
            'swallowed_object' => '/(pogoltn|pozr|swallow|verschluck).{0,60}'.self::OBJECT.'|'.self::OBJECT.'.{0,60}(pogoltn|pozr|swallow|verschluck)/',
            'bloated_belly' => '/(napihnjen|napet|trd)\w*\s+(\w+\s+)?trebuh|trebuh\w*\s+(\w+\s+){0,2}(napihnjen|napet|trd)|skusa bruhati|sili (ga |jo )?na bruhanje'
                .'|\bbloat|(swollen|hard)\s+(belly|stomach|abdomen)|(belly|stomach|abdomen)\s+(\w+\s+){0,2}(swollen|hard)\b|retching'
                .'|(aufgeblaht|geschwollen|hart)\w*\s+bauch|bauch\s+(\w+\s+){0,2}(aufgeblaht|geschwollen|hart)|magendrehung/',
            'cannot_pee' => '/ne\s+(more\s+)?(vec\s+)?(lula|polula|urinira)|(can\W?t|cannot|unable to|not|hasn\W?t|isn\W?t|won\W?t)\s+(\w+\s+)?(pee\b|peed|peeing|urinat)|straining to (pee|urinate)'
                .'|(kein\w*|nicht)\s+(\w+\s+)?(urin|pinkel)|pinkelt\s+(\w+\s+)?nicht/',
            'injury' => '/povozi|zbil\w*.{0,20}\bavto|\bavto\w*.{0,20}zbil|padl?\w*\s.{0,20}(okna|balkona|nadstropj)|\bkac(a|e|i|o)\b.{0,20}(pic|ugriz)|(pic|ugriz)\w*.{0,20}\bkac|kacji'
                .'|hit by (a |the )?(car|truck|van|bike)|run over|fell (from|out of|off) (a |the )?(\w+ )?(window|balcony)|snake ?bite|bitten by a snake'
                .'|angefahren|uberfahren|vom balkon|aus dem fenster|schlangenbiss/',
            'bleeding' => '/(mocno|zelo)\s+krvavi|krvavi.{0,20}(mocno|ne ustavi|ne neha)|krvavit\w*.{0,20}(ne ustavi|mocn)|bruha\w*\s+(\w+\s+)?kri\b|krvav\w*\s+(drisk|blat|bruh)|kri v (blatu|urinu)'
                .'|bleeding (heavily|a lot|badly)|(won\W?t|doesn\W?t|not) stop bleeding|vomit\w* blood|blood in (his |her |the )?(vomit|stool|poop|urine)'
                .'|blutet (stark|sehr)|nicht auf zu bluten|erbricht blut|blut im (kot|urin)/',
            'heatstroke' => '/vrocinsk\w*\s+(udar|kap)|pregret|heat ?stroke|overheat|hitzschlag|uberhitz/',
            'gum_colour' => '/(bled|bel|modr|siv)\w*\s+dlesn|dlesn\w*\s+(\w+\s+)?(bled|bel|modr|siv)|(pale|white|blue|gr[ae]y) gums|gums\s+(\w+\s+)?(pale|white|blue|gr[ae]y)|(blass|weiss|blau|grau)\w*\s+(schleimh|zahnfleisch)|(schleimh|zahnfleisch)\w*\s+(\w+\s+){0,2}(blass|weiss|blau|grau)/',
        ];
    }

    /** @return list<string> the signs found, in the fixed order above (empty = none) */
    public function find(string $text): array
    {
        $plain = (string) preg_replace('/\s+/', ' ', Str::lower(Str::ascii($text)));

        return array_keys(array_filter(self::patterns(), fn (string $pattern): bool => preg_match($pattern, $plain) === 1));
    }

    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(self::patterns());
    }
}
