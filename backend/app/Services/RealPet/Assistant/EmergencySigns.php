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
    private const EATEN = '(pojed|poje\b|sned|zauzi|pozr|pogoltn|popil|poliza|jedel|jedla|jedl|zvecil|grizl|grize|griz|prezvec|\bate\b|\beat(s|en|ing)?\b|swallow|ingest|\bdrank|\blick|\bchew|nibbl|got into|gefressen|\bfrass|\bfrisst|verschluck|gegessen|getrunken|geleckt|geknabbert|knabbert|erwischt|gekaut)';

    private const TOXIC = '(cokolad|chocolat|schoko|grozdj|rozin|\bgrape|raisin|traube|rosine|ksilitol|xylit|birkenzucker|cebul|\bonion|zwiebel|cesen|cesna|garlic|knoblauch|lilij|\blily|\blilies|\blilie|tablet|zdravil|\bpills?\b|medication|medicine|medikament|baterij|\bbatter(y|ies)|batterie|makadamij|macadamia|cigaret|zigarette|nikotin|nicotine|marihuan|cannabis|konoplj|hasis|alkohol|alcohol|cistil|\bbleach|detergent|reinigungsmittel|vab[aeo] za (mis|podg|polz)|hladiln\w* tekocin|\bcoolant|kuhlmittel)';

    /** Medicines for people: dangerous also when a person gave them. */
    private const HUMAN_MEDICINE = '(ibuprofen|paracetamol|acetaminophen|tylenol|lekadol|aspirin|nalgesin|naprox|naproksen|diklofenak|diclofenac|nurofen|voltaren)';

    private const GIVEN = '(\bdal[aio]?\b|\bdali\b|\bdobil|\bgave\b|\bgiven\b|\bgegeben\b|\bbekommen\b|\bgab\b)';

    private const OBJECT = '(\bigl|\bkost|igrac|\bnit|vrvic|kamen|trnek|nogavic|needle|\bbones?\b|\btoys?\b|\bstring|\bstone|\bhook|\bsock|\bnadel|knochen|spielzeug|\bfaden|schnur|\bhaken|\bsocke)';

    private const SNAKE = '(\bkac(a|e|i|o)\b|\bgad(a|u)?\b|\bmodras|\bsnake|\bviper|\badder|schlange|kreuzotter)';

    private const BITE = '(\bpic\w*|ugriz\w*|\bbit(e|ten)?\b|gebissen|\bbiss)';

    /** Not the pet but a person needs help (a bite that happened; play-biting is an ordinary question). */
    public const PERSON = 'person_hurt';

    private const PERSON_WORDS = '(\\botrok|\\bhcer|\\bsin(a|u|cka)?\\b|\\bmene\\b|\\bme\\b|\\bmoz(a|u)?\\b|\\bzen(o|i|a)\\b|\\bcloveka?|\\bsosed(a|o|u|je)?\\b|\\bchild|\\bkid|\\bdaughter|\\bson\\b|\\bbaby|\\bhusband|\\bwife|\\bneighbou?rs?\\b(?!\\W?s\\b)|\\bkind(er)?\\b|\\btochter|\\bsohn|\\bmich\\b|\\bmann\\b|\\bfrau\\b|(?<!vom )\\bnachbar(in|n)?\\b)';

    /** Up to $n characters inside one sentence. */
    private static function near(string $a, string $b, int $n = 40): string
    {
        return "{$a}[^.!?]{0,{$n}}{$b}|{$b}[^.!?]{0,{$n}}{$a}";
    }

    /** @return array<string, string> sign → pattern over lower-case text without diacritics */
    private static function patterns(): array
    {
        $cannot = "(can\W?t|cannot|not|unable to|hasn\W?t|isn\W?t|won\W?t|doesn\W?t|didn\W?t)";

        return [
            self::PERSON => '/'.self::near('(\bugriznil\w*|\bugrizen\w*|(?<!\ba )\bbit(ten)?\b|\bgebissen\b)', self::PERSON_WORDS, 40).'/',
            'breathing' => '/'.self::near('(\btezko|\bkomaj|ne more)', '\b(za)?diha', 25).'|\bne\s+(\w+\s+)?diha|dusi se|se (je )?(za)?dusi|lovi sapo|hlasta za zrakom|\bhrop(e|el|la|ec)|tezave z dihanj'
                ."|{$cannot}\\s+(\\w+\\s+)?breath|".self::near('(struggl|difficult|trouble|\bhard\b|labou?red|heavily)', 'breath', 25).'|chok(ing|es|ed)\b|gasping'
                .'|atemnot|atemprobleme|atmet\s+(\w+\s+)?(nicht|schwer|kaum)|(keine|kaum) luft|erstick|rochelt/',
            'seizure' => '/\bkrc(i|e|ev|ih)\b|epilep|bozjast|seizure|convuls|\bfitting\b|krampfanfall|krampft|\bkrampf(e|t)?\b/',
            'collapse' => '/zgrudi|nezavest|ne odziva|ne odzove|omedle|ne more vstati|ne vstane vec|collaps|unconscious|unresponsive|passed out|\bfaint(ed|ing)|(will not|won\W?t|can\W?t|cannot) (wake|get) up'
                .'|zusammengebrochen|umgekippt|kollabiert|bewusstlos|reagiert nicht|ohnmacht|(kann|steht) nicht (mehr )?auf|wacht nicht (mehr )?auf/',
            'poison' => '/zastrup|\bstrup(a|u|om)?\b|antifriz|podganj|misji strup|polzomor|poison|antifreeze|rat bait|slug (bait|pellet)|vergift|rattengift|schneckenkorn|giftkoder|frostschutz'
                .'|'.self::near('\bgift\b', '(gefressen|gegessen|geschluckt|verschluckt|erwischt|frisst|frass)', 30)
                .'|'.self::near(self::EATEN, self::TOXIC, 60)
                .'|'.self::near('('.self::EATEN.'|'.self::GIVEN.')', self::HUMAN_MEDICINE, 60).'/',
            'swallowed_object' => '/'.self::near('(pogoltn|pozr|pojed|\bpoje\b|swallow|\bate\b|\beaten\b|verschluck|gefressen|\bfrass)', self::OBJECT, 60).'/',
            'bloated_belly' => '/'.self::near('(napihnjen|\bnapet|\btrd[aio]?\b)', 'trebuh', 25).'|'.self::near('(skusa|sili|hoce|poskusa)', '(bruha(ti|nje)|(iz)?bljuva)', 20).'|'.self::near('(bruha|bljuva|davi se)', 'nic ne (pride|gre)', 40)
                .'|\bbloat|'.self::near('(swollen|\bhard\b)', '(belly|stomach|abdomen)', 25).'|\bretching|dry heav|(trying|tries|wants) to (vomit|throw up|be sick)'
                .'|'.self::near('(aufgeblaht|geschwollen|\bhart)', 'bauch', 25).'|magendrehung|\bwurgt\b|will (sich )?(erbrechen|ubergeben)/',
            // »Koliko časa zdrži, da ne lula?«, »Kako ga naučim, da ne lula v stanovanju?« are about house
            // training: that phrase alone is skipped, the rest of the text is still searched.
            'cannot_pee' => '/\b(koliko|kako)\b[^.!?,]{0,30}\b(zdrzi|nauc|navad|odvad|prepreci)[^.!?]{0,25}\bda ne (po)?(lula|urinira)\w*(*SKIP)(*FAIL)|'.self::near('(stranisc|\bpesk|litter|katzenklo|katzentoilette)', '(\bni nic|nic ne (pride|naredi)|\bnothing\b|\bnichts\b)', 40).'|\b(ne|ni)\s+(\w+\s+){0,3}(po)?(lula|urinira)|napenja\s+(\w+\s+){0,2}(stranisc|pesk|lulanj)'
                ."|{$cannot}\\s+(\\w+\\s+){0,2}(pee\\b(?! train)|peed\\b|peeing\\b|urinat)|\\bno (urine|pee)\\b|strain\\w*\\s+(\\w+\\s+){0,3}(pee|urinate|litter)"
                .'|(kein\w*|nicht)\s+(\w+\s+){0,2}(urin|pinkel|gepinkelt)|pinkelt\s+(\w+\s+){0,2}nicht/',
            'injury' => '/povozi|'.self::near('(zbil\w*|zadel\w*)', '\bavto', 20).'|\bpad(el|la|li)\b[^.!?]{0,25}(okna|balkona|nadstropj|terase)|kacji|'.self::near(self::SNAKE, self::BITE, 30)
                .'|\b(hit|struck) by (a |the )?(car|truck|van|bike)|\b(car|truck|van)\b.{0,10}\bhit\b|run over|\bfell\b[^.!?]{0,25}(window|balcony|roof|floor)'
                .'|angefahren|uberfahren|vom balkon|aus dem fenster|vom dach|schlangenbiss/',
            'bleeding' => '/'.self::near('(mocno|\bzelo|ne ustavi|ne neha)', 'krvav\w*', 25).'|'.self::near('(bruha|blat|\burin|\blula|iztrebk|drisk|izblju)', '\bkr(i|vjo)\b', 20).'|\bkrvav\w*\s+(\w+\s+)?(drisk|blat|bruh|urin)|(drisk|blat|urin)\w*\s+(\w+\s+)?krvav'
                .'|bleeding (heavily|a lot|badly|profusely)|(won\W?t|doesn\W?t|not) stop bleeding|(vomit|throw)\w*( up)? blood|bloody (diarrh|stool|poop|vomit|urine)|blood in (his |her |the |its )?(vomit|stool|poop|urine|pee)'
                .'|blutet (stark|sehr)|(nicht|nicht mehr) auf zu bluten|(erbricht|spuckt|pinkelt) blut|blutige\w* (durchfall|stuhl|kot|urin|erbroch)|blut im (kot|urin|stuhl|erbroch)/',
            'heatstroke' => '/vrocinsk\w*\s+(udar|kap)|pregre(t|l)|heat ?stroke|overheat|hitzschlag|uberhitz/',
            'gum_colour' => '/'.self::near('(\bbled|\bbel[aeio]?\b|\bmodr|\bsiv)', 'dlesn', 25).'|'.self::near('(\bpale\b|\bwhite\b|\bblue\b|\bgr[ae]y\b)', '\bgums\b', 25).'|'.self::near('(\bblass|\bweiss|\bblau|\bgrau)', '(schleimh|zahnfleisch)', 25).'/',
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
