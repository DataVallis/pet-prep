<?php

/*
|--------------------------------------------------------------------------
| Surprise situations (M6-N02, PRODUCT_SPEC §14.2, David 2026-12-23)
|--------------------------------------------------------------------------
|
| »Your dog ate chocolate. What do you do?« — one now and then, one answer, a short
| explanation with its source. No penalty, no points (SituationService).
|
| Keys are stable ids — never rename or reuse one (pet_situations stores them).
| `options[0]` is always the right one here; the server shuffles them per child.
| `urgent` true = dangerous: the right answer is ALWAYS »tell a grown-up / call the vet« and
| after a wrong answer the app adds the line that in real life this can't wait. Never give treatment steps to a child.
| Texts in the app languages (en, sl, de).
|
*/

$s = fn (string $species, bool $urgent, array $q, array $options, array $explain, string $source): array => compact('species', 'urgent', 'q', 'options', 'explain', 'source');
$t = fn (string $sl, string $en, string $de): array => compact('sl', 'en', 'de');

return [
    // A new one at the earliest this many days (pet's clock) after the last one was answered,
    // and after the pet arrived.
    'gap_days' => 4,

    'items' => [
        // ── Dog ────────────────────────────────────────────────────────
        'dog_chocolate' => $s('dog', true,
            $t('Kuža je s kavča ukradel čokolado in jo pojedel. Kaj narediš?', 'Your dog stole some chocolate from the sofa and ate it. What do you do?', 'Dein Hund hat Schokolade vom Sofa stibitzt und gefressen. Was machst du?'),
            [
                $t('Takoj povem odraslemu, da pokliče veterinarja', 'Tell a grown-up straight away so they can call the vet', 'Ich sage es sofort einem Erwachsenen, damit er die Tierarztpraxis anruft'),
                $t('Počakam in gledam, ali mu bo slabo', 'Wait and see whether it gets sick', 'Ich warte ab, ob ihm schlecht wird'),
                $t('Dam mu veliko vode in ne povem nikomur', 'Give it lots of water and tell nobody', 'Ich gebe ihm viel Wasser und sage es niemandem'),
            ],
            $t('Čokolada je za pse strupena. Ne čakamo na znake, odrasli takoj pokliče veterinarja.', 'Chocolate is poisonous to dogs. We do not wait for signs, a grown-up calls the vet right away.', 'Schokolade ist für Hunde giftig. Wir warten nicht auf Anzeichen, ein Erwachsener ruft sofort in der Tierarztpraxis an.'),
            'https://www.petpoisonhelpline.com/poison/chocolate/'),
        'dog_grapes' => $s('dog', true,
            $t('Na tla ti pade nekaj grozdja in kuža ga pohrusta. Kaj narediš?', 'You drop a few grapes and your dog gobbles them up. What do you do?', 'Dir fallen ein paar Weintrauben hinunter und dein Hund frisst sie auf. Was machst du?'),
            [
                $t('Takoj povem odraslemu, da pokliče veterinarja', 'Tell a grown-up straight away so they can call the vet', 'Ich sage es sofort einem Erwachsenen, damit er die Tierarztpraxis anruft'),
                $t('Nič, sadje je zdravo', 'Nothing, fruit is healthy', 'Nichts, Obst ist gesund'),
                $t('Dam mu še jabolko', 'Give it an apple as well', 'Ich gebe ihm noch einen Apfel'),
            ],
            $t('Grozdje in rozine lahko psu poškodujejo ledvice, tudi če jih poje malo. Odrasli takoj pokliče veterinarja.', 'Grapes and raisins can damage a dog’s kidneys, even a few of them. A grown-up calls the vet right away.', 'Weintrauben und Rosinen können die Nieren eines Hundes schädigen, auch wenn es nur wenige sind. Ein Erwachsener ruft sofort in der Tierarztpraxis an.'),
            'https://www.vcahospitals.com/know-your-pet/grape-raisin-and-currant-poisoning-in-dogs'),
        'dog_gum' => $s('dog', true,
            $t('Kuža je iz torbe potegnil žvečilne gumije brez sladkorja in jih nekaj pojedel. Kaj narediš?', 'Your dog pulled sugar-free chewing gum out of a bag and ate some. What do you do?', 'Dein Hund hat zuckerfreie Kaugummis aus der Tasche geholt und einige gefressen. Was machst du?'),
            [
                $t('Takoj povem odraslemu in shranim škatlico', 'Tell a grown-up straight away and keep the packet', 'Ich sage es sofort einem Erwachsenen und hebe die Packung auf'),
                $t('Škatlico vržem stran in grem naprej', 'Throw the packet away and carry on', 'Ich werfe die Packung weg und mache weiter'),
                $t('Počakam do večera', 'Wait until the evening', 'Ich warte bis zum Abend'),
            ],
            $t('V gumijih brez sladkorja je lahko ksilitol, ki je za pse zelo nevaren. S škatlico odrasli veterinarju pove, kaj je kuža pojedel.', 'Sugar-free gum can contain xylitol, which is very dangerous for dogs. With the packet, a grown-up can tell the vet what the dog ate.', 'Zuckerfreie Kaugummis können Xylit enthalten, das für Hunde sehr gefährlich ist. Mit der Packung kann ein Erwachsener der Tierarztpraxis sagen, was der Hund gefressen hat.'),
            'https://www.fda.gov/consumers/consumer-updates/paws-xylitol-its-dangerous-dogs'),
        'dog_onion' => $s('dog', true,
            $t('Med kuhanjem ti pade na tla kos čebule in kuža ga pogoltne. Kaj narediš?', 'While you are cooking, a piece of onion falls on the floor and your dog swallows it. What do you do?', 'Beim Kochen fällt ein Stück Zwiebel auf den Boden und dein Hund schluckt es. Was machst du?'),
            [
                $t('Povem odraslemu, da pokliče veterinarja', 'Tell a grown-up so they can call the vet', 'Ich sage es einem Erwachsenen, damit er die Tierarztpraxis anruft'),
                $t('Nič, zelenjava psu ne škodi', 'Nothing, vegetables do not harm a dog', 'Nichts, Gemüse schadet einem Hund nicht'),
                $t('Dam mu še kos, da vidim, ali mu je všeč', 'Give it another piece to see if it likes it', 'Ich gebe ihm noch ein Stück, um zu sehen, ob es ihm schmeckt'),
            ],
            $t('Čebula in česen sta za pse strupena, surova ali kuhana. Znaki se lahko pokažejo šele čez nekaj dni.', 'Onion and garlic are poisonous to dogs, raw or cooked. Signs may only show after a few days.', 'Zwiebel und Knoblauch sind für Hunde giftig, roh oder gekocht. Anzeichen zeigen sich manchmal erst nach einigen Tagen.'),
            'https://www.pdsa.org.uk/pet-help-and-advice/pet-health-hub/conditions/onion-and-garlic-poisoning-in-dogs'),
        'dog_tablets' => $s('dog', true,
            $t('Na tleh je prazen ovitek zdravila, kuža pa se oblizuje. Kaj narediš?', 'There is an empty medicine packet on the floor and your dog is licking its lips. What do you do?', 'Auf dem Boden liegt eine leere Medikamentenpackung und dein Hund schleckt sich das Maul. Was machst du?'),
            [
                $t('Takoj pokličem odraslega in mu dam ovitek', 'Call a grown-up at once and give them the packet', 'Ich rufe sofort einen Erwachsenen und gebe ihm die Packung'),
                $t('Počakam, ali bo zaspan', 'Wait and see whether it gets sleepy', 'Ich warte ab, ob er müde wird'),
                $t('Ovitek skrijem, da ne bo kdo jezen', 'Hide the packet so nobody gets angry', 'Ich verstecke die Packung, damit niemand böse wird'),
            ],
            $t('Človeška zdravila so lahko za psa strupena. Veterinarja pokličemo takoj in ne čakamo na znake. Nihče ne bo jezen, ker si povedal.', 'Human medicine can be poisonous to a dog. We call the vet at once and do not wait for signs. Nobody will be angry that you told them.', 'Medikamente für Menschen können für einen Hund giftig sein. Wir rufen sofort in der Tierarztpraxis an und warten nicht auf Anzeichen. Niemand ist böse, wenn du es sagst.'),
            'https://www.pdsa.org.uk/pet-help-and-advice/pet-health-hub/conditions/ibuprofen-poisoning-in-dogs-and-cats'),
        'dog_sock' => $s('dog', true,
            $t('Kuža je pogoltnil nogavico. Zdaj se igra, kot da ni nič. Kaj narediš?', 'Your dog swallowed a sock. Now it is playing as if nothing happened. What do you do?', 'Dein Hund hat eine Socke verschluckt. Jetzt spielt er, als wäre nichts gewesen. Was machst du?'),
            [
                $t('Takoj povem odraslemu, da pokliče veterinarja', 'Tell a grown-up straight away so they can call the vet', 'Ich sage es sofort einem Erwachsenen, damit er die Tierarztpraxis anruft'),
                $t('Nič, saj je videti v redu', 'Nothing, it looks fine', 'Nichts, er sieht ja gut aus'),
                $t('Poskusim ga pripraviti do bruhanja', 'Try to make it throw up', 'Ich versuche, ihn zum Erbrechen zu bringen'),
            ],
            $t('Nogavica lahko zamaši črevo. Veterinarja pokličemo takoj, še preden je kužku slabo. Doma ga nikoli ne silimo k bruhanju.', 'A sock can block the gut. We call the vet at once, before the dog feels ill. Never try to make a dog throw up at home.', 'Eine Socke kann den Darm verstopfen. Wir rufen sofort in der Tierarztpraxis an, noch bevor es dem Hund schlecht geht. Zu Hause bringen wir ihn nie zum Erbrechen.'),
            'https://www.pdsa.org.uk/pet-help-and-advice/pet-health-hub/conditions/gut-blockages-in-dogs'),
        'dog_heat' => $s('dog', true,
            $t('Vroč poletni dan je. Kuža zelo hitro sope, slini se in noče vstati. Kaj narediš?', 'It is a hot summer day. Your dog is panting very fast, drooling and will not get up. What do you do?', 'Es ist ein heißer Sommertag. Dein Hund hechelt sehr schnell, sabbert und will nicht aufstehen. Was machst du?'),
            [
                $t('Takoj pokličem odraslega, to je lahko vročinski udar', 'Call a grown-up at once, it may be heatstroke', 'Ich rufe sofort einen Erwachsenen, das kann ein Hitzschlag sein'),
                $t('Vržem mu žogo, da se zbudi', 'Throw a ball to wake it up', 'Ich werfe ihm einen Ball, damit er munter wird'),
                $t('Pokrijem ga z odejo in ga pustim spati', 'Cover it with a blanket and let it sleep', 'Ich decke ihn zu und lasse ihn schlafen'),
            ],
            $t('To so znaki vročinskega udara. Kužka umaknemo v senco, odrasli ga začne hladiti z vodo in takoj pokliče veterinarja.', 'These are signs of heatstroke. The dog goes into the shade, a grown-up starts cooling it with water and calls the vet at once.', 'Das sind Anzeichen für einen Hitzschlag. Der Hund kommt in den Schatten, ein Erwachsener kühlt ihn mit Wasser und ruft sofort in der Tierarztpraxis an.'),
            'https://www.pdsa.org.uk/pet-help-and-advice/pet-health-hub/conditions/heatstroke-in-dogs'),
        'dog_paw' => $s('dog', true,
            $t('Na sprehodu kuža stopi na steklo. Iz tačke mu teče kri in v rani je košček stekla. Kaj narediš?', 'On a walk your dog steps on glass. Its paw is bleeding and there is a bit of glass in the wound. What do you do?', 'Beim Gassigehen tritt dein Hund in Glas. Seine Pfote blutet und in der Wunde steckt ein Glassplitter. Was machst du?'),
            [
                $t('Pokličem odraslega in stekla ne vlečem ven', 'Call a grown-up and do not pull the glass out', 'Ich rufe einen Erwachsenen und ziehe das Glas nicht heraus'),
                $t('Steklo hitro izvlečem s prsti', 'Quickly pull the glass out with my fingers', 'Ich ziehe das Glas schnell mit den Fingern heraus'),
                $t('Greva naprej, saj bo nehalo teči', 'Keep walking, it will stop bleeding', 'Wir gehen weiter, es hört schon auf zu bluten'),
            ],
            $t('Rano s steklom mora pregledati veterinar. Stekla ne vlečemo ven, ker lahko poškodbo poslabšamo.', 'A vet has to look at a wound with glass in it. We do not pull the glass out, because that can make it worse.', 'Eine Wunde mit Glas muss in der Tierarztpraxis untersucht werden. Wir ziehen das Glas nicht heraus, weil das die Verletzung schlimmer machen kann.'),
            'https://www.pdsa.org.uk/pet-help-and-advice/pet-health-hub/symptoms/wounds-and-skin-injuries'),
        'dog_sting' => $s('dog', true,
            $t('Kužka je pičila čebela in gobček mu hitro oteka. Kaj narediš?', 'A bee stung your dog and its face is swelling up fast. What do you do?', 'Eine Biene hat deinen Hund gestochen und seine Schnauze schwillt schnell an. Was machst du?'),
            [
                $t('Takoj pokličem odraslega, da pokliče veterinarja', 'Call a grown-up at once so they can call the vet', 'Ich rufe sofort einen Erwachsenen, damit er die Tierarztpraxis anruft'),
                $t('Želo stisnem s prsti', 'Squeeze the sting with my fingers', 'Ich drücke den Stachel mit den Fingern zusammen'),
                $t('Počakam do jutri', 'Wait until tomorrow', 'Ich warte bis morgen'),
            ],
            $t('Hitra oteklina na glavi ali vratu je lahko alergija. Takrat veterinarja pokličemo takoj.', 'Fast swelling on the face or neck can be an allergic reaction. Then we call the vet at once.', 'Eine schnelle Schwellung im Gesicht oder am Hals kann eine Allergie sein. Dann rufen wir sofort in der Tierarztpraxis an.'),
            'https://www.pdsa.org.uk/pet-help-and-advice/pet-health-hub/conditions/insect-bites-and-stings-in-dogs'),
        'dog_tick' => $s('dog', false,
            $t('Pri božanju otipaš majhno bulico. Klop je! Kaj narediš?', 'While stroking your dog you feel a small lump. It is a tick! What do you do?', 'Beim Streicheln spürst du ein kleines Knöpfchen. Es ist eine Zecke! Was machst du?'),
            [
                $t('Pokličem odraslega, da ga odstrani s pripomočkom za klope', 'Call a grown-up to remove it with a tick tool', 'Ich rufe einen Erwachsenen, der sie mit einem Zeckenwerkzeug entfernt'),
                $t('Stisnem ga in potegnem s prsti', 'Squeeze it and pull it off with my fingers', 'Ich drücke sie zusammen und ziehe sie mit den Fingern heraus'),
                $t('Pustim ga, sam bo odpadel', 'Leave it, it will fall off by itself', 'Ich lasse sie, sie fällt von allein ab'),
            ],
            $t('Klopa odstranimo čim prej, vendar ga ne stiskamo in ne pulimo. Odrasli ga nežno zavrti s posebnim pripomočkom.', 'A tick should come off soon, but we never squeeze or pull it. A grown-up gently twists it with a special tool.', 'Eine Zecke soll bald weg, aber wir drücken und ziehen nicht. Ein Erwachsener dreht sie vorsichtig mit einem Spezialwerkzeug heraus.'),
            'https://www.pdsa.org.uk/pet-help-and-advice/pet-health-hub/conditions/how-to-remove-a-tick-from-a-dog-or-cat'),
        'dog_growl' => $s('dog', false,
            $t('Kuža je iz sklede. Stopiš bližje in zarenči. Kaj narediš?', 'Your dog is eating from its bowl. You step closer and it growls. What do you do?', 'Dein Hund frisst aus seinem Napf. Du kommst näher und er knurrt. Was machst du?'),
            [
                $t('Mirno se umaknem in povem odraslemu', 'Calmly step back and tell a grown-up', 'Ich gehe ruhig zurück und sage es einem Erwachsenen'),
                $t('Ga okregam in mu vzamem skledo', 'Scold it and take the bowl away', 'Ich schimpfe und nehme ihm den Napf weg'),
                $t('Ga objamem, da se pomiri', 'Hug it to calm it down', 'Ich umarme ihn, damit er sich beruhigt'),
            ],
            $t('Z renčanjem kuža pove: pusti mi prostor. Ustaviš se in se umakneš. Psa, ki je ali spi, nikoli ne motimo.', 'A growl means: give me space. You stop and step back. Never disturb a dog that is eating or sleeping.', 'Knurren heißt: Lass mir Platz. Du bleibst stehen und gehst zurück. Einen Hund, der frisst oder schläft, stören wir nie.'),
            'https://www.dogstrust.org.uk/dog-advice/training/unwanted-behaviours/aggressive-behaviour'),
        'dog_unknown_owner' => $s('dog', false,
            $t('V parku srečaš prikupnega neznanega psa z lastnikom. Rad bi ga pobožal. Kaj narediš?', 'In the park you meet a cute dog you do not know, with its owner. You would love to stroke it. What do you do?', 'Im Park triffst du einen süßen fremden Hund mit seinem Menschen. Du möchtest ihn gern streicheln. Was machst du?'),
            [
                $t('Vprašam lastnika in počakam, da pes sam pride k meni', 'Ask the owner and wait for the dog to come to me', 'Ich frage den Menschen und warte, bis der Hund zu mir kommt'),
                $t('Stečem k njemu in ga objamem', 'Run up and hug it', 'Ich laufe hin und umarme ihn'),
                $t('Pobožam ga od zadaj, da me ne vidi', 'Stroke it from behind so it does not see me', 'Ich streichle ihn von hinten, damit er mich nicht sieht'),
            ],
            $t('Vedno najprej vprašamo lastnika. Potem pustimo psu, da sam izbere, ali bo prišel bližje.', 'Always ask the owner first. Then let the dog choose whether to come closer.', 'Wir fragen immer zuerst. Dann darf der Hund selbst entscheiden, ob er näher kommt.'),
            'https://www.bluecross.org.uk/advice/dog/how-to-approach-a-dog'),
        'dog_unknown_running' => $s('dog', false,
            $t('Proti tebi priteče neznan pes brez lastnika. Kaj narediš?', 'A strange dog without an owner runs up to you. What do you do?', 'Ein fremder Hund ohne Menschen läuft auf dich zu. Was machst du?'),
            [
                $t('Stojim pri miru, sem tiho, prekrižam roke in gledam stran', 'Stand still, stay quiet, fold my arms and look away', 'Ich bleibe still stehen, verschränke die Arme und schaue weg'),
                $t('Zbežim, kar me nesejo noge', 'Run away as fast as I can', 'Ich renne weg, so schnell ich kann'),
                $t('Kričim in maham z rokami', 'Shout and wave my arms', 'Ich schreie und fuchtle mit den Armen'),
            ],
            $t('Če tečeš ali kričiš, te bo pes lovil. Če stojiš kot drevo, postaneš dolgočasen. Potem se počasi umakneš.', 'If you run or shout, the dog will chase you. If you stand like a tree, you become boring. Then you slowly move away.', 'Wenn du rennst oder schreist, jagt dir der Hund nach. Stehst du wie ein Baum, wirst du langweilig. Dann gehst du langsam weg.'),
            'https://www.bluecross.org.uk/sites/default/files/d8/downloads/14865_proof_4LR_WEB.pdf'),
        'dog_fireworks' => $s('dog', false,
            $t('Zunaj poka ognjemet. Kuža se trese in zleze pod posteljo. Kaj narediš?', 'Fireworks are banging outside. Your dog is shaking and crawls under the bed. What do you do?', 'Draußen knallt ein Feuerwerk. Dein Hund zittert und kriecht unter das Bett. Was machst du?'),
            [
                $t('Pustim mu skrivališče in sem mirno blizu', 'Let it have its hiding place and stay calmly nearby', 'Ich lasse ihm sein Versteck und bleibe ruhig in der Nähe'),
                $t('Potegnem ga ven, da se navadi', 'Pull it out so it gets used to it', 'Ich ziehe ihn heraus, damit er sich daran gewöhnt'),
                $t('Grem z njim gledat ognjemet', 'Take it outside to watch the fireworks', 'Ich gehe mit ihm das Feuerwerk anschauen'),
            ],
            $t('Skrivališče psu pomaga, da se počuti varno. Lahko ga pobožaš, če mu je všeč. Nikoli ga ne kregamo in ne vlečemo ven.', 'A hiding place helps a dog feel safe. You may stroke it if it likes that. Never scold it or pull it out.', 'Ein Versteck hilft dem Hund, sich sicher zu fühlen. Du darfst ihn streicheln, wenn er das mag. Wir schimpfen nie und ziehen ihn nicht heraus.'),
            'https://www.bluecross.org.uk/advice/dog/behaviour-and-training/dogs-and-fireworks'),
        'dog_car' => $s('dog', false,
            $t('Sončen in topel dan je. Greste v trgovino, kuža je v avtu. Kaj predlagaš?', 'It is a sunny, warm day. You are going into a shop and the dog is in the car. What do you suggest?', 'Es ist ein sonniger, warmer Tag. Ihr geht einkaufen und der Hund ist im Auto. Was schlägst du vor?'),
            [
                $t('Kuža ne ostane v avtu: eden počaka z njim zunaj v senci', 'The dog does not stay in the car: someone waits with it outside in the shade', 'Der Hund bleibt nicht im Auto: Jemand wartet mit ihm draußen im Schatten'),
                $t('Malo odpremo okno, pa bo v redu', 'Open the window a little and it will be fine', 'Wir machen das Fenster einen Spalt auf, dann passt das'),
                $t('Pustimo mu vodo in gremo za eno uro', 'Leave it some water and go for an hour', 'Wir stellen ihm Wasser hin und gehen für eine Stunde'),
            ],
            $t('V avtu postane zelo hitro smrtno vroče, tudi če je okno malo odprto. Psa na topel dan nikoli ne pustimo v avtu.', 'A car gets deadly hot very quickly, even with the window open a crack. Never leave a dog in a car on a warm day.', 'Im Auto wird es sehr schnell lebensgefährlich heiß, auch wenn das Fenster einen Spalt offen ist. An einem warmen Tag lassen wir einen Hund nie im Auto.'),
            'https://www.pdsa.org.uk/pet-help-and-advice/looking-after-your-pet/all-pets/dogs-die-in-hot-cars-and-on-hot-walks'),
        'dog_bone' => $s('dog', false,
            $t('Po kosilu ostane pečena piščančja kost. Kuža te proseče gleda. Kaj narediš?', 'A roast chicken bone is left after lunch. Your dog looks at you with pleading eyes. What do you do?', 'Nach dem Essen bleibt ein gebratener Hühnerknochen übrig. Dein Hund schaut dich bettelnd an. Was machst du?'),
            [
                $t('Kost gre v smeti, kuža dobi svojo hrano ali pasji priboljšek', 'The bone goes in the bin, the dog gets its own food or a dog treat', 'Der Knochen kommt in den Müll, der Hund bekommt sein Futter oder ein Leckerli'),
                $t('Dam mu kost, psi imajo radi kosti', 'Give it the bone, dogs love bones', 'Ich gebe ihm den Knochen, Hunde lieben Knochen'),
                $t('Kost skrijem na vrtu, da jo najde', 'Hide the bone in the garden for it to find', 'Ich verstecke den Knochen im Garten, damit er ihn findet'),
            ],
            $t('Kuhane in pečene kosti se zlomijo v ostre koščke, ki lahko psa poškodujejo.', 'Cooked bones break into sharp pieces that can hurt a dog.', 'Gekochte und gebratene Knochen zersplittern in scharfe Stücke, die einen Hund verletzen können.'),
            'https://www.akc.org/expert-advice/nutrition/can-dogs-eat-bones/'),

        // ── Cat ────────────────────────────────────────────────────────
        'cat_lily' => $s('cat', true,
            $t('Nekdo je prinesel šopek lilij. Muca se je podrgnila ob cvetove in ima na kožuhu cvetni prah. Kaj narediš?', 'Someone brought a bunch of lilies. Your cat rubbed against them and has pollen on its fur. What do you do?', 'Jemand hat einen Strauß Lilien mitgebracht. Deine Katze hat sich daran gerieben und hat Blütenstaub im Fell. Was machst du?'),
            [
                $t('Takoj povem odraslemu, da pokliče veterinarja', 'Tell a grown-up straight away so they can call the vet', 'Ich sage es sofort einem Erwachsenen, damit er die Tierarztpraxis anruft'),
                $t('Nič, rože niso nevarne', 'Nothing, flowers are not dangerous', 'Nichts, Blumen sind nicht gefährlich'),
                $t('Pustim, da se sama poliže', 'Let the cat lick itself clean', 'Ich lasse sie sich selbst sauber lecken'),
            ],
            $t('Vsi deli lilije, tudi cvetni prah, so za muce zelo strupeni. Muca ga polže s kožuha, zato ne čakamo.', 'Every part of a lily, even the pollen, is very poisonous to cats. The cat licks it off its fur, so we do not wait.', 'Alle Teile der Lilie, auch der Blütenstaub, sind für Katzen sehr giftig. Die Katze leckt ihn vom Fell, darum warten wir nicht.'),
            'https://www.pdsa.org.uk/pet-help-and-advice/pet-health-hub/conditions/lily-poisoning-in-cats'),
        'cat_string' => $s('cat', true,
            $t('Muca se je igrala z vrvico in je kos pogoltnila. Kaj narediš?', 'Your cat was playing with a piece of string and swallowed some of it. What do you do?', 'Deine Katze hat mit einer Schnur gespielt und ein Stück verschluckt. Was machst du?'),
            [
                $t('Takoj povem odraslemu, da pokliče veterinarja', 'Tell a grown-up straight away so they can call the vet', 'Ich sage es sofort einem Erwachsenen, damit er die Tierarztpraxis anruft'),
                $t('Nič, vrvica je tanka', 'Nothing, string is thin', 'Nichts, eine Schnur ist ja dünn'),
                $t('Dam ji mleko, da gre lažje dol', 'Give it milk to help it go down', 'Ich gebe ihr Milch, damit sie besser rutscht'),
            ],
            $t('Vrvica, volna ali nitka lahko mucki poškoduje črevo. Veterinarja pokličemo čim prej. Vrvice po igri vedno pospravimo.', 'String, wool or thread can injure a cat’s gut. We call the vet as soon as possible. Always put string away after playing.', 'Schnur, Wolle oder Faden können den Darm einer Katze verletzen. Wir rufen so schnell wie möglich in der Tierarztpraxis an. Schnüre räumen wir nach dem Spielen immer weg.'),
            'https://vcahospitals.com/know-your-pet/ingestion-of-foreign-bodies-in-cats'),
        'cat_pee' => $s('cat', true,
            $t('Muca gre vedno znova na pesek, napenja se in mijavka, lulati pa ne more. Kaj narediš?', 'Your cat keeps going to the litter tray, strains and cries, but cannot pee. What do you do?', 'Deine Katze geht immer wieder aufs Katzenklo, presst und miaut, kann aber nicht pinkeln. Was machst du?'),
            [
                $t('Takoj povem odraslemu, to je nujno', 'Tell a grown-up straight away, this is an emergency', 'Ich sage es sofort einem Erwachsenen, das ist ein Notfall'),
                $t('Zamenjam pesek in počakam do jutri', 'Change the litter and wait until tomorrow', 'Ich wechsle die Streu und warte bis morgen'),
                $t('Zaprem jo v kopalnico', 'Shut it in the bathroom', 'Ich sperre sie ins Bad'),
            ],
            $t('Muca, ki ne more lulati, mora takoj k veterinarju. Brez pomoči je lahko zelo hudo bolna v nekaj dneh.', 'A cat that cannot pee has to see a vet at once. Without help it can become very seriously ill within days.', 'Eine Katze, die nicht pinkeln kann, muss sofort in die Tierarztpraxis. Ohne Hilfe kann sie in wenigen Tagen sehr schwer krank werden.'),
            'https://icatcare.org/articles/urethral-obstruction-in-cats'),
        'cat_onion' => $s('cat', true,
            $t('Muca je polizala omako s čebulo iz tvojega krožnika. Kaj narediš?', 'Your cat licked onion sauce off your plate. What do you do?', 'Deine Katze hat Zwiebelsoße von deinem Teller geschleckt. Was machst du?'),
            [
                $t('Povem odraslemu, da pokliče veterinarja', 'Tell a grown-up so they can call the vet', 'Ich sage es einem Erwachsenen, damit er die Tierarztpraxis anruft'),
                $t('Dam ji še malo, saj ji je všeč', 'Give it a bit more, it likes it', 'Ich gebe ihr noch etwas, es schmeckt ihr ja'),
                $t('Nič, bilo je samo malo', 'Nothing, it was only a little', 'Nichts, es war ja nur wenig'),
            ],
            $t('Čebula in česen sta za muce strupena, tudi kuhana in v omaki.', 'Onion and garlic are poisonous to cats, also cooked and in a sauce.', 'Zwiebel und Knoblauch sind für Katzen giftig, auch gekocht und in einer Soße.'),
            'https://pdsa.org.uk/pet-help-and-advice/pet-health-hub/other-veterinary-advice/onion-and-garlic-poisoning-in-cats'),
        'cat_chocolate' => $s('cat', true,
            $t('Muca je odgriznila košček tvoje čokolade. Kaj narediš?', 'Your cat bit off a piece of your chocolate. What do you do?', 'Deine Katze hat ein Stück von deiner Schokolade abgebissen. Was machst du?'),
            [
                $t('Takoj povem odraslemu, da pokliče veterinarja', 'Tell a grown-up straight away so they can call the vet', 'Ich sage es sofort einem Erwachsenen, damit er die Tierarztpraxis anruft'),
                $t('Počakam in gledam, ali ji bo slabo', 'Wait and see whether it gets sick', 'Ich warte ab, ob ihr schlecht wird'),
                $t('Preostanek ji pustim', 'Let it have the rest', 'Ich lasse ihr den Rest'),
            ],
            $t('Čokolada je strupena tudi za muce. Ne čakamo na znake, odrasli takoj pokliče veterinarja.', 'Chocolate is poisonous to cats too. We do not wait for signs, a grown-up calls the vet right away.', 'Schokolade ist auch für Katzen giftig. Wir warten nicht auf Anzeichen, ein Erwachsener ruft sofort in der Tierarztpraxis an.'),
            'https://vcahospitals.com/know-your-pet/chocolate-poisoning-in-cats'),
        'cat_tail' => $s('cat', false,
            $t('Božaš muco. Rep ji začne hitro švigati sem in tja, ušesa položi nazaj. Kaj narediš?', 'You are stroking your cat. Its tail starts to swish fast and its ears go flat. What do you do?', 'Du streichelst deine Katze. Ihr Schwanz peitscht schnell hin und her und sie legt die Ohren an. Was machst du?'),
            [
                $t('Neham jo božati in ji dam prostor', 'Stop stroking and give it space', 'Ich höre auf und lasse ihr Platz'),
                $t('Božam jo hitreje', 'Stroke it faster', 'Ich streichle sie schneller'),
                $t('Vzamem jo v naročje in jo držim', 'Pick it up and hold on to it', 'Ich nehme sie auf den Arm und halte sie fest'),
            ],
            $t('Hitro švigajoč rep in položena ušesa pomenijo: dovolj imam. Če nehaš, te muca ne bo opraskala.', 'A fast swishing tail and flat ears mean: I have had enough. If you stop, the cat has no reason to scratch you.', 'Ein peitschender Schwanz und angelegte Ohren heißen: Mir reicht es. Wenn du aufhörst, muss die Katze nicht kratzen.'),
            'https://www.pdsa.org.uk/pet-help-and-advice/looking-after-your-pet/kittens-cats/cat-body-language'),
        'cat_hiding' => $s('cat', false,
            $t('Prišli so obiski in muca se je skrila za kavč. Prijatelj bi se rad igral z njo. Kaj narediš?', 'Visitors have arrived and your cat is hiding behind the sofa. A friend wants to play with it. What do you do?', 'Besuch ist da und deine Katze hat sich hinter dem Sofa versteckt. Ein Freund möchte mit ihr spielen. Was machst du?'),
            [
                $t('Pustim jo pri miru, prišla bo, ko bo sama želela', 'Leave it alone, it will come out when it wants to', 'Ich lasse sie in Ruhe, sie kommt, wenn sie möchte'),
                $t('Potegnem jo ven za tačke', 'Pull it out by its paws', 'Ich ziehe sie an den Pfoten heraus'),
                $t('Odmaknemo kavč, da ne more več tja', 'Move the sofa so it cannot hide', 'Wir schieben das Sofa weg, damit sie sich nicht verstecken kann'),
            ],
            $t('Muca mora vedno imeti možnost, da se umakne in skrije. Tako se počuti varno.', 'A cat must always be able to run off and hide. That is how it feels safe.', 'Eine Katze muss sich immer zurückziehen und verstecken können. So fühlt sie sich sicher.'),
            'https://www.cats.org.uk/help-and-advice/cats-and-your-family/cats-and-children'),
        'cat_milk' => $s('cat', false,
            $t('Babica želi mucki natočiti skodelico kravjega mleka. Kaj ji poveš?', 'Grandma wants to pour your cat a saucer of cow’s milk. What do you tell her?', 'Oma möchte der Katze ein Schälchen Kuhmilch geben. Was sagst du ihr?'),
            [
                $t('Hvala, ampak muca naj pije svežo vodo', 'Thank you, but the cat should drink fresh water', 'Danke, aber die Katze soll frisches Wasser trinken'),
                $t('Super, vse muce potrebujejo mleko', 'Great, every cat needs milk', 'Super, alle Katzen brauchen Milch'),
                $t('Natoči ji kar dve', 'Pour it two', 'Gib ihr gleich zwei'),
            ],
            $t('Veliko odraslih muc mleka ne prebavi dobro in jih potem boli trebuh. Najboljša pijača je sveža voda.', 'Many adult cats cannot digest milk well and get a tummy ache. The best drink is fresh water.', 'Viele erwachsene Katzen vertragen Milch nicht gut und bekommen Bauchweh. Das beste Getränk ist frisches Wasser.'),
            'https://www.pdsa.org.uk/what-we-do/blog/vet-qa-can-cats-drink-milk'),
    ],
];
