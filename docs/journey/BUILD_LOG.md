# PetPrep — Dnevnik razvoja (Build Log)

> **Namen:** surovina za vsebine — objave na omrežjih, zgodbo za investitorje, gradiva za partnerje, sporočila za starše (mame) in otroke. Vsak vnos pove *kaj* se je zgodilo, *zakaj* je pomembno in kako to povedati posameznim publikam.
> **Pravila:** samo resnična dejstva (kar je bilo res narejeno ali odločeno) · številke z virom · brez osebnih podatkov otrok · kar še ni zgrajeno, je označeno kot *načrt*.
> **Vzdrževanje:** orkestrator (Claude) doda vnos po vsaki pomembni seji (`/handoff`). Najnovejši vnos je na vrhu.

Legenda publik: 📣 omrežja · 💼 investitorji · 🤝 partnerji (trgovine, zavetišča, veterinarji, šole) · 👩 starši / mame · 🧒 otroci · 🛠 tehnična publika (dev skupnost, LinkedIn)

---

## 2026-12-26 — Zgodba dobi konec

**Kaj:** zgrajen je zaključni zaslon »Vajina zgodba«. Po koncu poglavja družina vidi slike svojega ljubljenčka skozi obdobja, certifikate, sprehode in skupne dni, starš pa izbere eno od štirih poti: pravi ljubljenček, še vadimo, zaenkrat je dovolj ali zaključimo zgodbo. Zaključena zgodba gre med »Spomine«, kjer slike in videi ostanejo. V treh jezikih, za stikalom in še izklopljeno.
**Zakaj je pomembno:** do zdaj je po certifikatu nalog preprosto zmanjkalo. Zdaj ima zgodba pravi konec, brez slovesa in brez krivde, odločitev pa sprejme starš skupaj z otrokom.
- 👩 Starši: »Ko je izziv končan, se skupaj ozrete nazaj in mirno odločite, kako naprej.«
- 🧒 Otroci: »Zgodba je zaključena. Bravo! Slike in videe najdeš med Spomini.«
- 💼 Investitorji: naraven prehod iz izziva v »Moj pravi ljubljenček« ali v novo poglavje, brez vsiljenih ponudb.
- 🛠 Tehnično: brez novih AI slik; zaslon bere samo to, kar že imamo.

---

## 2026-12-26 — Vse cene na enem mestu

**Kaj:** cenik na petprep.si v 15 jezikih zdaj poleg 12-tedenskega izziva (49,99 €) pokaže tudi, kar prihaja: poglavji 2 in 3 (19,99 € in 14,99 €, skupaj 29,99 €) ter »Moj pravi ljubljenček« (5,99 € ali 10,99 € na mesec). Vse je označeno »prihaja«, ker še ni v prodaji.
**Zakaj je pomembno:** družina vidi celo pot od priprave do pravega ljubljenčka in njeno ceno, vlagatelj pa celoten poslovni model.
- 👩 Starši: »Izziv kupite enkrat. Naslednja poglavja bodo prav tako enkraten nakup, naročnina bo samo za pravega ljubljenčka.«
- 💼 Investitorji: dva vira po izzivu — enkratna poglavja in mesečna naročnina.

---

## 2026-12-26 — Poglavje 3 »Starost« je celo

**Kaj:** zadnji trije kosi poglavja 3: otrok starejšega psa trikrat pelje k veterinarju (vsaka dva tedna, koraki prilagojeni starejšemu psu — nežno dvigni na tehtnico, mirno govori med pregledom sklepov, doma mehka postelja), ob začetku poglavja vidi kartico »Minilo je nekaj let …«, starš pa lahko že ob poglavju 2 kupi paket 2 + 3 za 29,99 € namesto 34,98 €. Vse je za stikalom in izklopljeno, dokler David ne vklopi.
**Zakaj je pomembno:** poglavje 3 nima bolezni ne slovesa — pokaže, da tudi star pes potrebuje redno, mirno skrb. Paket znižuje ceno za družine, ki ostanejo dlje.
- 👩 Starši: »Ko kuža ostari, ga otrok redno pelje na pregled in se nauči, da star pes potrebuje mir.«
- 💼 Investitorji: paket 2 + 3 = 29,99 € na družino po prvem izzivu (neto ≈ 20,90 € v SI).
- 🛠 Tehnično: en nakup v trgovini = dva kredita za poglavji, vračilo prekliče oba; brez novih AI posnetkov.

---

## 2026-12-26 — Asistent bere iz naše baze, ne iz spomina

**Kaj:** ko starš vpraša »Ali sme jesti sir?«, strežnik k vprašanju doda naš preverjeni vnos o siru. Baza ima 284 vnosov o hrani za pse in muce ter dejstva o obrokih, vodi, spanju in šolanju. Še izklopljeno. Preizkus s pravim modelom 26. 12. 2026: 10 izmišljenih vprašanj, vsi odgovori skladni z bazo, 0,007 $ na odgovor.
**Zakaj je pomembno:** baza, ki smo jo zgradili za spletno stran, zdaj dela tudi v asistentu. Česar v njej ni, asistent pove naravnost.
**Kako povedati:**
- 🛠 »»Pes je med sprehodom šepal« ni vprašanje o medu. Tudi to je bilo treba naučiti.«

---

## 2026-12-25 — Asistent opravi prvi izpit

**Kaj:** AI asistentu smo postavili 30 izmišljenih vprašanj v treh jezikih, od »koliko briketov na dan« do »noge mu odpovedujejo«. V vseh 30 primerih je nujnost ocenil ustrezno ali strožje, nikoli ni predlagal odmerka ali zdravila za ljudi. Odgovor stane pol centa. Ocenili smo jih sami, ne veterinar.

**Zakaj je pomembno:** preizkus je našel tudi naše napake. Pravilo za nujne znake ni razumelo »poskuša nekaj izbljuvati, pa nič ne pride ven«, in nihče ni pomislil na vprašanje »pes je ugriznil otroka«. Zdaj asistent najprej pošlje človeka k zdravniku.

- 🛠 »Najbolj koristna vprašanja so bila tista, na katera je pravilo molčalo.«
- 👩 *(načrt)* »Na vprašanje o ugrizu asistent najprej poskrbi za otroka.«

## 2026-12-25 — Klepet z asistentom dobi zaslon

**Kaj:** starš v aplikaciji odpre klepet za svojega pravega psa ali muco. Na vrhu je vedno »Je nujno? Ne čakajte na odgovor« z gumbom za klic svojega veterinarja, šele pod njim vprašanja. Vsak odgovor ima oznako, od »Takoj k veterinarju« do »Opazujte doma«. Še izklopljeno za vse.
**Zakaj je pomembno:** pred prvim vprašanjem starš v celoti vidi, kaj pošljemo in komu, in ga prosimo, naj ne piše imen otrok.
**Kako povedati:**
- 👩 *(načrt)* »Asistent vam pove, kako nujno je, in veterinarja pokličete z enim dotikom.«

---

## 2026-12-25 — Asistent, ki najprej pogleda, ali je nujno

**Kaj:** na strežniku je zgrajen klepet z AI asistentom za pravega psa ali muco (še izklopljen). Preden vprašanje sploh pride do AI, ga preveri preprosto pravilo za 11 nujnih znakov v treh jezikih. »Pojedel je čokolado« takoj dobi »pokličite veterinarja«.
**Zakaj je pomembno:** v sili ne sme odločati model, ki se lahko zmoti ali ne odgovori.
**Kako povedati:**
- 👩 *(načrt)* »Vprašate, kar vas skrbi, in izveste, kako nujno je.«
- 🛠 »Najpomembnejši del našega AI asistenta ni AI.«

---

## 2026-12-25 — Dopust kot naloga poglavja

**Kaj:** v poglavju 2 starš na kartici »Naloge poglavja 2« vidi, ali je otrok pred dopustom pripravil varstvo (kdo skrbi, torba), poleg zvezdic obiska pri veterinarju.
**Zakaj je pomembno:** načrtovanje vnaprej je del odgovornosti za psa — kdo bo skrbel zanj, ko družine ni doma.
**Kako povedati:** 👩 »Vidite, ali je otrok pomislil na psa, preden ste šli na dopust.« · 🛠 isti mehanizem kot dopust v izzivu, brez novih posnetkov.
*Stanje:* zgrajeno, za stikalom »Poglavja«; na telefonu še ni preverjeno.

## 2026-12-25 — Najstnik gre k veterinarju

**Kaj:** v poglavju 2 »Najstnik« otrok v 4. tednu pelje kužka na cepljenje in redni pregled. Spakira torbo (povodec, potni list s cepljenji, priboljšek za pogum), počaka, da od obroka mine ura, in pri štirih korakih — čakalnica, tehtnica, ušesa in zobje, cepljenje — ter doma izbere, kako kužka pomiri. Šteje prvi odgovor; napačen samo nauči. Na koncu 1–3 zvezdice, ki jih vidi tudi starš.
**Zakaj je pomembno:** obisk pri veterinarju je za otroka pogosto prvi stik z »zdravnikom za živali«. Tukaj vadi, da je pes pri pregledu prestrašen in da ga pomiri miren glas, ne sila. Brez igel, brez bolečine, brez kastracije.
**Kako povedati:** 👩 »Otrok se nauči, kaj vzeti s seboj in kako psa pomiriti pri veterinarju.« · 🧒 »Tvoj kuža gre na pregled — pomagaj mu biti pogumen!« · 🤝 veterinarji: dober povod za sodelovanje (»prvi obisk« za otroke). · 🛠 nov posnetek ni bil potreben, zato obisk ne stane nič in nikoli ne čaka.
*Stanje:* zgrajeno, za stikalom »Poglavja« (privzeto izklopljeno); na telefonu še ni preverjeno.
---

## 2026-12-25 — Poglavje 3 ostane mirno

**Kaj:** poglavje 3 »Starost« se vedno konča z »mirno starostjo«: kuža se postara, skrb se prilagodi, na koncu je certifikat in kuža živi naprej. Bolezni in slovesa ni. Možnost »Slovo« smo odstranili iz aplikacije in strežnika.
**Zakaj je pomembno:** otrok se nauči skrbi za starejšega psa brez žalosti, ki je ne bi mogli odgovorno voditi brez strokovnjakov. Poglavje 3 zato lahko gre v javnost brez dolgega strokovnega pregleda.
**Kako povedati:** staršem: »Zadnje poglavje je nežno: kuža se postara, a ostane z vami.« Vlagateljem: zadnje poglavje je pripravljeno na prodajo brez dodatnega tveganja za vsebino.

## 2026-12-25 — Mačka, skledi in nevidna voda

**Kaj:** slika muce ob skledah na lesenem stojalu je padla 6-krat od 6. Večina slik je bila videti dobra: preverjanje je zahtevalo glavo točno med skledama in v jekleni skledi ni videlo čiste vode. Ena je bila res napačna (muca z dvema glavama). Navodilo in preverjanje sta zdaj jasnejša, z igračo miško pa se muca igra mirneje, ker je miška pri hitrih skokih v videu izginjala.
**Zakaj je pomembno:** ponavljanje istega poskusa stane, popravljen vzrok pomaga vsem mucam in kužkom.
**Kako povedati:**
- 🛠 »Včasih se ne moti slikar, ampak kritik.«

---

## 2026-12-24 — Slab video se popravi sam

**Kaj:** v videu »lačen« enega od kužkov je skledo postavila človeška roka. Preverjanje jo je opazilo, a samo zapisalo. Zdaj zna strežnik ob hudi napaki (roka, ovratnica, druga žival, pokvarjeno telo, zamrznjena slika) video enkrat narediti znova, vsega skupaj za največ 5 $ na dan. Drobne napake samo zapiše. Zaenkrat za stikalom, ki ga vklopi David.
**Zakaj je pomembno:** otrok vidi samo svojega kužka, nihče pa ne pregleduje na stotine videov na roke.
**Kako povedati:**
- 🛠 »AI pregleda delo drugega AI-ja in popravi samo tisto, kar je res narobe.«
- 💼 »Kakovost se preverja sama, strošek ima zgornjo mejo.«

## 2026-12-24 — Ko AI trikrat zgreši, poskusi še jutri

**Kaj:** AI včasih naredi mačko z dvema glavama ali miško, ki sredi videa izgine. Takih datotek ne pokažemo. Od 46 datotek za »Želje« so 4 padle trikrat zapored in so obstale. Zdaj strežnik čez dan in čez tri dni sam naredi novo sliko in iz nje nov video, z dnevno omejitvijo stroška.
**Zakaj je pomembno:** pri 140 pasmah tega nihče ne more popravljati na roke.
**Kako povedati:**
- 👩 »Slabega videa ne pokažemo. Počakamo na dobrega.«
- 🛠 »Napake AI so naključne, zato pomaga nov poskus z novo začetno sliko.«

## 2026-12-24 — Vsi stiki na enem mestu, brez enega samega odvečnega maila

**Kaj:** v Klaviyo gredo samo ljudje, ki želijo novice: s spletne strani ali iz aplikacije, kjer je ob registraciji nova neobvezna kljukica in v Nadzoru stikalo. Strežnik sam naredi sezname in skupine po jeziku, živali in fazi. Prenos je tih, nihče ne dobi pozdravnega maila za nazaj. Ključ je vpisan, prvi prenos steče po objavi 24. 12.
**Zakaj je pomembno:** novice dobi samo, kdor je vanje privolil, in odjava velja povsod. Podatki otrok in imena nikoli ne gredo ven.
**Kako povedati:**
- 👩 »Pišemo vam samo, če ste to želeli.«
- 🛠 »Skupine po jeziku nastanejo same, privolitev pa ostane pogoj za vsako.«

## 2026-12-24 — Starš dobi mail, preden je prepozno

**Kaj:** strežnik zna staršu pisati, ko se brezplačni teden izteka (»otrok je skrbel 5 od 7 dni«), ko se konča, ko 24 ur ni nihče poskrbel za ljubljenčka in ko je izziv zaključen. 15 jezikov, brez cen in brez imena otroka, odjava z enim klikom. Zaenkrat za izklopljenim stikalom.
**Zakaj je pomembno:** starš brez vklopljenih obvestil do zdaj ni izvedel, da ljubljenček potrebuje pomoč. Pošiljanje ne stane nič dodatnega.
**Kako povedati:**
- 👩 »Če otrok pozabi na ljubljenčka, boste izvedeli pravočasno.«

## 2026-12-23 — Kaj narediš, če kuža poje čokolado?

**Kaj:** otrok na nekaj dni dobi vprašanje iz resničnega življenja: kuža je pojedel čokolado, muca grize lilijo, na sprehodu priteče tuj pes. Izbere odgovor in takoj izve, kaj je prav in zakaj. 24 situacij za psa in muco, vsaka z virom. Starš pa lahko vidi, koliko bi pravi pes te velikosti stal od prihoda ljubljenčka do danes. Tretja novost je dopust: starš ga napove, otrok izbere, kdo bo skrbel za ljubljenčka, in spakira torbo. Vse troje je še za stikalom.
**Zakaj je pomembno:** pri nevarnih situacijah je pravi odgovor vedno isti: takoj povej odraslemu. Brez kazni in točk, otrok se lahko zmoti brez strahu.
**Kako povedati:**
- 👩 »Vaš otrok bo vedel, kaj narediti, še preden se zgodi zares.«
- 🧒 »Kuža je ukradel čokolado. Kaj narediš?«

## 2026-12-22 — Zdravilo daš zares, s prstom

**Kaj:** ko kuža okreva po bolezni, otrok zdravila ne izbere več z gumbom, ampak ga da: tableto povleče v gobček (ali jo prej skrije v priboljšek), brizgo počasi iztisne, razmakne dlako med lopaticami in iztisne ampulo, kapne v uho in ga masira, h kapljicam za oko pride od zgoraj. Vse je narisano, za psa in muco. Popravljeni sta tudi dve napaki, ki ju je David našel na telefonu: sporočilo »ni čas za zdravilo« takoj po danem odmerku in dvojna obvestila po menjavi Applove ekipe.
**Zakaj je pomembno:** otrok se nauči prijema, ne odgovora; pet različnih zdravil je pet različnih gibov.
**Kako povedati:**
- 👩 »Otrok vadi, kako se psu da tableto, še preden jo mora dati pravemu psu.«
- 🧒 »Pozor, tableto lahko izpljune. Poznaš zvijačo s priboljškom?«

## 2026-12-20 — Poglavje 3 »Starost« je pripravljeno (za stikalom)

**Kaj:** po poglavju 2 lahko družina z istim kužkom nadaljuje v poglavje 3: »minilo je nekaj let« in kuža je starejši. Šest tednov skrbi, prilagojene starejšemu psu, na koncu certifikat »Skrb za starejšega ljubljenčka«. Starš sam izbere, kako se zgodba konča — privzeto »Mirna starost«, kjer kuža živi naprej. Vse je za stikalom in izklopljeno.
**Zakaj je pomembno:** tretji nakup iste družine z ljubljenčkom, ki ga otrok že pozna. Občutljivi del (bolezen, slovo) se ne pokaže nikomur, dokler ga ne pregledata veterinar in otroški psiholog.
**Za koga:** *starši* — »vi odločite, kako se konča; brez presenečenj« (šele po pregledu); *vlagatelji* — tretje poglavje za 14,99 € (*načrt*, ko bo izdelek v trgovinah); *partnerji* — veterinarje in otroške psihologe vabimo k pregledu vsebine.
## 2026-12-20 — Pravi pes dobi opomnike na telefon

**Kaj:** »Moj pravi ljubljenček« (del za družino, ki je po izzivu dobila pravega psa ali muco) zdaj staršem sam pošlje opomnik: zjutraj na dan, ko je na vrsti cepljenje, zaščita pred zajedavci ali pregled pri veterinarju, in zvečer, če bi se niz dni z opravljenimi nalogami prekinil. Ko družina ob koncu izziva klikne »Dobili smo pravega psa«, je obrazec že izpolnjen z vrsto in pasmo psa, s katerim je otrok vadil. Vse je še za stikalom, družine tega še ne vidijo.
**Zakaj je pomembno:** naročnina za pravega psa ima smisel le, če aplikacija pomaga vsak dan; opomnik na dan cepljenja je prva stvar, ki jo lastniki psov pričakujejo. Prenos iz izziva pa poveže 12 tednov vaje z življenjem s pravim psom.
**Kako povedati:**
- 👩 »Ko pride pravi pes, vas PetPrep spomni na cepljenje in zajedavce, otrok pa še naprej odkljukava sprehode.«
- 💼 »Faza 2 dobiva dnevno uporabo: opomniki so osnova za mesečno naročnino skozi življenje psa.«

---

## 2026-12-19 — Izdelki tam, kamor ljudje res pridejo

**Kaj:** darilni bon (49,99 €) in komplet za tisk »Obljuba o ljubljenčku« (6,90 €) sta zdaj tudi na straneh o hrani za pse in mačke, na straneh pasem in na pobarvankah, z naslovom »Za otroka, ki si želi ljubljenčka« v vseh 15 jezikih. Vsak klik na nakup zdaj šteje, s katere vrste strani je prišel.
**Zakaj:** petprep.si ima od novembra okoli 620 tisoč prikazov v Googlu in skoraj 2.000 klikov, 96 % na teh straneh, a tam ni bilo nobenega izdelka, samo prijava na zgodnji dostop. Prodaja je bila nič.
**Kako povedati:** 💼 »Promet že imamo; zdaj merimo, koliko ga postane prodaje.« · 👩 »Na vsaki strani o tem, kaj pes sme jesti, je zdaj tudi darilo za otroka, ki si želi psa.«

---

## 2026-12-19 — Simulirani otrok najde napako, preden jo najde pravi

**Kaj:** Pred izidom verzije 4.2.0 smo aplikacijo znova »preigrali« z avtomatskimi otroki: 12 tednov s psom in muco, 7-dnevni brezplačni preizkus štirih novih družin (tudi nemške) do nakupa in certifikata ter okrevanje po bolezni v nemščini. Simulacija je našla napako: po bolezni zaradi pozabljenega sprehoda se naloga veterinarja (3 dni dosežen cilj korakov) nikoli ni zaključila, zato otrok ni dobil nazaj 3 točk, ki si jih je zaslužil. Popravljeno istega dne, s testom.
**Zakaj je pomembno:** napako v pravilih igre najdemo v simulaciji, ne pri otroku — in tisti, ki so jo že srečali, dobijo točke nazaj samodejno.
**Kako povedati:**
- 🛠 »Vsako verzijo pred izidom odigra simuliran otrok: 120 dni, 5 družin, vsak push v 15 jezikih.«
- 👩 Okrevanje po bolezni zdaj res vrne vseh 9 točk, če otrok skrbi kot je treba.
- 💼 Avtomatski pregledi igre pred vsako izdajo — kakovost brez QA ekipe.

## 2026-12-17 — »Wusstest du?« tudi v nemščini

**Kaj:** Vseh 922 dejstev o pasmah (»Ali si vedel?«) je zdaj tudi v nemščini: 829 jih nastane iz nemških predlog generatorja, 93 ročno napisanih (border collie, maine coon, ragdoll) je prevedenih na roko. Prevod ni »nova vsebina«: že odobrena dejstva ostanejo odobrena.
**Zakaj je pomembno:** avstrijski otrok, ki ima aplikacijo v nemščini, dobi tudi zanimivosti o svoji pasmi v svojem jeziku — z istimi viri kot v slovenščini in angleščini.
**Kako povedati:**
- 📣 »Wusstest du? Jetzt auch auf Deutsch — 922 Fakten zu 144 Rassen, jede mit Quelle.«
- 💼 Prevod vsebine z viri v nov jezik v enem dnevu, brez ponovnega pregleda.
- 👩 Starši v Avstriji vidijo zanimivosti o pasmi v nemščini (z verzijo 4.1.9).

## 2026-12-17 — Google nam pošilja lastnike psov, zdaj jih tudi nagovorimo

**Kaj:** Analiza Google Search Console: v dveh mesecih in pol 1.854 klikov in 588 tisoč prikazov, v prvi polovici decembra več kot v celem novembru. 80 % klikov pride na strani »Ali pes/mačka sme jesti …« (785 strani v 15 jezikih), ki so v Googlu na 5. do 9. mestu, a klikne le 0,6 % ljudi, ker je Google že pokazal cel odgovor. Opisi zdaj povedo sodbo in kaj je na strani (koliko je varno, znaki, kaj storiti), pojavno okno pa lastnike vpraša »Imate otroke? Naj vadijo skrb za ljubljenčka.«
**Zakaj je pomembno:** Spletna stran že prinaša promet iz 15 držav brez oglasov; zdaj ga obračamo v prijave za aplikacijo.
**Kako povedati:**
- 📣 »Ali pes sme jesti datlje? 3.736 ljudi je to vprašalo Google in dobilo PetPrep.«
- 💼 Organski promet raste iz meseca v mesec (november 856 klikov, prva polovica decembra 987) brez stroškov oglaševanja.
- 🤝 Veterinarji in trgovine dobijo vir, ki ga starši že najdejo sami.
- 👩 Odgovori na vprašanja o hrani za pse in mačke so v vašem jeziku in z viri.

## 2026-12-13 — PetPrep govori nemško

**Kaj:** Aplikacija ima tretji jezik — nemščino za Avstrijo. Prevedenih je vseh 25 sklopov besedil aplikacije (vsak zaslon za otroka in starša), obvestila, certifikat odgovornosti, izvoz podatkov, 592 imen barv pasem, 46 vprašanj pri veterinarju in 30 oblik predmetov. Otroka nagovarjamo s »du«, starše s »Sie«; v besedilih so avstrijske besede (»Sackerl« za vrečko, »Jän.« za januar). Dejstva o pasmah ostajajo zaenkrat v angleščini.
**Zakaj je pomembno:** Avstrija je naš prvi tuji trg — od 1. 7. 2026 mora vsak, ki prvič vzame psa, prej opraviti tečaj. PetPrep je praktični spremljevalec otroka med tečajem in prihodom psa, zdaj v jeziku družine.
**Kako povedati:**
- 📣 »PetPrep spricht jetzt Deutsch 🇦🇹 — dein Hund wartet auf dich.«
- 💼 Prvi tuji trg je odprt brez dodatnih stroškov: ista aplikacija, isti strežnik, tretji jezik v enem dnevu.
- 🤝 Avstrijski ponudniki tečajev in zavetišča lahko družinam priporočijo aplikacijo v nemščini.
- 👩 Starši v Avstriji lahko aplikacijo uporabljajo v nemščini (z naslednjo verzijo v trgovinah).

## 2026-12-13 — Starš pred preizkusom ve, kaj sledi; otrok vidi, da kuža spi

**Kaj:** v aplikaciji (nove gradnje s preizkusom) starš ob izbiri ljubljenčka vidi okvir »7 dni brezplačno, brez kartice«: prvi teden je celoten izziv in šteje v 12 tednov, brez nakupa kuža zaspi in počaka, nadaljevanje je enkraten nakup po ceni iz trgovine, brez naročnine. Med preizkusom kartica pove »Brezplačni preizkus: še N dni«. Otrok, čigar ljubljenček čaka na nakup, ne vidi več »Igra počaka na starša«, ampak »Kuža spi in te čaka. Ko bo pripravljen, ga bo zbudil starš.«
**Zakaj:** David 7. 12. (TRIAL_SPEC): starš mora pred začetkom jasno vedeti trajanje, posledico in ceno; otrok ne sme dobiti občutka krivde ali poziva k nakupu.
**Kako povedati:** *starši* — »Brez kartice, brez naročnine. Po 7 dneh se nič ne zaračuna, kuža samo zaspi.« *Otroci* — »Kuža spi in te čaka.« *Vlagatelji* — pošten preizkus brez temnih vzorcev (pomembno za trgovine in starše).

## 2026-12-13 — Otrok lahko staršem pove, da si želi naslednje poglavje

**Kaj:** teden dni po koncu 12-tedenskega izziva otrok v aplikaciji vidi mirno kartico: »Tvoj kuža je pripravljen na novo dogodivščino: poglavje »Najstnik«. Želiš staršem povedati?« Z enim dotikom pošlje željo, starš dobi eno obvestilo in na kartici poglavja vidi, da si otrok to želi. »Ne zdaj« (otrokov ali staršev) kartico skrije za 30 dni; po trikrat »Ne zdaj« od starša se opomniki ustavijo sami, starš jih lahko kadarkoli izklopi ali spet vklopi.
**Zakaj je pomembno:** nakup poglavja 2 se začne pri otroku, ki psa pozna — brez cene, brez pritiska in brez »kuža je žalosten«. Starš ima ves čas nadzor.
**Za koga:** *starši* — »otrok vas lahko prosi, odločite vi; opomnike lahko izklopite«; *vlagatelji* — merljiv lijak želja → nakup za drugi nakup iste družine (delež poslanih želja, delež nakupov iz želje, delež izklopljenih opomnikov).

## 2026-12-13 — E-naslovi same od sebe v Klaviyo

**Kaj:** strežnik vsako uro pošlje nove e-naslove za zgodnji dostop s spletne strani v Klaviyo, z jezikom, stranjo in pasmo, ki jo je starš izbral. Kdor se odjavi v Klaviyu, je odjavljen tudi pri nas; kdor zahteva izbris, izgine iz obeh. Odjave nikoli ne razveljavimo.
**Zakaj je pomembno:** konec ročnega izvoza CSV; novice lahko gredo ciljano (npr. lastnikom bodočih koderjev), zasebnost ostane taka, kot jo obljublja stran.
**Za koga:** *starši* — »odjava in izbris delujeta povsod naenkrat«; *vlagatelji* — e-poštni seznam raste sam in je segmentiran.

## 2026-12-13 — Nega dlake pri pasmah in prostor za pasje frizerje

**Kaj:** pri 37 pasmah, ki po virih potrebujejo frizerja (koder, shih tzu, šnavcerji, terierji, samojed …), ima stran pasme na petprep.si nov razdelek »Nega dlake«: kaj naredi frizer (striženje, trimanje, izčesavanje podlanke), kako pogosto (npr. »približno na 6–8 tednov«) in koliko česanja je doma — vse z viri, v 15 jezikih. Pod nasvetom so pripravljena mesta za salone partnerje: gumbi samo za kraje, kjer salon je, do trije saloni naključno, jasna oznaka »Partner · oglasno sporočilo«.
**Zakaj je pomembno:** družina pred nakupom vidi, da nekatere pasme pomenijo tudi redne obiske pri frizerju. To je hkrati prvi plačljiv partnerski izdelek brez vpliva na otroško aplikacijo.
**Za koga:** *starši* — »preden izberete kodra, vedite, da gre k frizerju vsakih 6–8 tednov«; *partnerji* — »vaš salon tam, kjer družine izbirajo pasmo«; *vlagatelji* — prvi ponavljajoči se prihodek od lokalnih partnerjev (pilot, prvi salon še ni podpisan).

## 2026-12-13 — Prvi korak »Mojega pravega ljubljenčka«

**Kaj:** zgrajeno jedro Faze 2 na strežniku: družina, ki dobi pravega psa ali muco, ga vpiše (ime, pasma, rojstvo, prihod), dobi dnevne naloge (pes: jutranji in večerni sprehod, zajtrk, večerja, voda; muca: hrana, voda, pesek, igra), ki jih **otroci odkljukajo** — starš vidi, kdo je kaj opravil in koliko dni zapored je bilo vse narejeno. Zraven opomniki za cepljenja, zajedavce in veterinarja (»Opravljeno« sam nastavi naslednji datum), teža, sprehodi s tedensko vsoto in zdravstveni dnevnik. Isti dan še del v aplikaciji: starš ga odpre z nadzorne plošče (»Dobili smo …«), otrok v nastavitvah odkljuka svoje naloge. Za zdaj skrito za stikalom v administraciji.
**Zakaj je pomembno:** to je del, ki ostane po izzivu — naročnina skozi življenje živali namesto enkratnega nakupa. In otrok ostane vključen tudi pri pravem psu: naloge iz igre se prenesejo v resnično življenje.
**Za koga:** 💼 vlagatelji — začetek ponavljajočega se prihodka (*načrt*: naročnina, ko bo v trgovinah). 👩 starši — »vidim, ali otrok res sprehaja psa, kot je obljubil«. 🧒 otroci — kljukica in niz dni tudi za pravega kužka. 🛠 tehnična publika — ločen model od igre (brez razpada, medijev, točk), dan družine v njenem časovnem pasu, izvoz in izbris po GDPR od prvega dne.
## 2026-12-13 — Kaj zdaj, ko je izziv končan?

**Kaj:** ko otrok konča 12-tedenski izziv, starš v aplikaciji dobi eno samo vprašanje: »Ste že dobili pravega psa?«. Če ja, virtualni kuža ostane kot spomin. Če še ne, aplikacija ponudi poglavje 2 »Najstnik«: isti kuža, 8 novih tednov, trmasta puberteta in trije novi ukazi (K nogi, Pusti, Počakaj), na koncu certifikat »Najstnik«. Nakup je enkraten (cena iz trgovine), poglavje se začne samo.
**Zakaj je pomembno:** družina, ki še ni pripravljena na pravega psa, ne izgubi ljubljenčka, ki ga otrok pozna — in PetPrep dobi drugi nakup od iste družine brez pritiska (ena kartica, »Ne zdaj« jo skrije).
**Za koga:** *starši* — »če še niste pripravljeni, otrok vadi naprej z istim kužem«; *vlagatelji* — drugi enkratni nakup po izzivu (poglavja, BUSINESS_MODEL §3a), izdelek v trgovinah je zadnji korak.

## 2026-12-13 — Spletna stran govori o brezplačnem tednu

**Kaj:** petprep.si v vseh 15 jezikih namesto »mešanček brezplačen za vedno« obljublja tisto, kar aplikacija od 7. 12. res daje: prvih 7 dni celotnega izziva brezplačno, s katerokoli pasmo, brez kartice. Nova kartica »Brezplačni prvi teden« na ceniku, novo vprašanje »Kaj se zgodi po 7 dneh?« in posodobljeni pogoji.
**Zakaj je pomembno:** stran in aplikacija zdaj obljubljata isto; starš ve, da ga po tednu ne čaka samodejno plačilo, ampak spi ljubljenček, ki se ob nakupu zbudi.
**Za koga:** *starši* — »preizkusite pravo stvar 7 dni, brez kartice«; *vlagatelji* — en jasen brezplačni vstop namesto brezplačnega psa za vedno.

## 2026-12-11 — Brez nočnega alarma zaradi poznega kakca

**Kaj:** avtomatski 12-tedenski preizkus je našel nepravičen primer: če je kuža naredil kakec tik pred spanjem, je staršu ponoči zasvetil alarm »Nujno«, čeprav otrok v tihih urah ne more nič narediti. David je izbral pravilo: ura alarma teče samo izven tihih ur, enako kot pri bolezni. Kakec ob 20:50 zdaj sproži alarm šele ob 7:50, če ga zjutraj nihče ne počisti.
**Zakaj je pomembno:** igra ne kaznuje otroka za čas, ko spi, starš pa ponoči ne dobi lažnega alarma.
**Za koga:** *starši* — »alarm pomeni, da je otrok res pozabil, ne da je spal«; *vlagatelji* — avtomatski preizkus celotnega izziva je že prvi teden našel in odpravil pravilo, ki ga ročno preizkušanje ne bi.
## 2026-12-08 — Pot nazaj po bolezni

**Kaj:** otrok je skrbel za psa skoraj ves dan, a en nered je ostal nepočiščen 6 ur in pes je zbolel — četrtič. Z −10 točkami na bolezen je bilo potrdilo (70) nedosegljivo in otrok ni imel več razloga skrbeti. Zdaj lahko za vsako novo bolezen dobi nazaj do 9 točk: lekcija pri veterinarju (5 vprašanj o vzroku in negi, vse pravilno), veterinarjeva naloga 3 dni in zdravila ob pravem času — tableta, ki jo kuža lahko izpljune, sirup z brizgo v lice, ampula proti bolham med lopatice. Ena točka je vedno izgubljena. *Strežnik in aplikacija narejena 8. 12. 2026, na telefonu še ni preverjeno.*
**Zakaj:** kazen brez poti nazaj ubije motivacijo; prelahka pot nazaj pa nauči, da se zanemarjanje »odkupi«. Prava pot je tista, ki jo pozna vsak lastnik psa: veterinar, navodila, zdravila ob uri.
**Za koga:** 👩 starši — napaka ni konec, otrok se iz nje nauči, kaj je šlo narobe. 🧒 otroci — »Suki je zbolel, ker nisem počistil. Zdaj vem.« 🤝 veterinarji — vprašanja z viri (RSPCA, PDSA, CDC, iCatCare, Cats Protection, FDA, AKC), vsako s povezavo na vir. 🛠 tehnična publika — vse risano, brez novih AI-videov (0 $ dodatnih stroškov).

## 2026-12-08 — Claude lahko sam pogleda v administracijo

**Kaj:** PetPrep ima strežnik MCP (`api.petprep.si/mcp`): Claude se z osebnim žetonom superadmina poveže na administracijo in sam prebere zdravje sistema, napake strežnika in aplikacije, neuspela opravila, dnevnik, številke za investitorje, družine, ljubljenčke in AI medije. 14 orodij, vsa samo za branje; vsak klic je zapisan, žeton se prekliče z enim klikom.
**Zakaj:** do zdaj je moral David za vsako napako na strežnik prek SSH s svojega računalnika in kopirati izpise; zdaj Claude sam najde napako, preden jo kdo opazi.
**Za koga:** 🛠 tehnična publika — MCP (Model Context Protocol) prek HTTP v Laravelu brez dodatnega paketa, prijava z žetonom v glavi, revizijski dnevnik. 💼 investitorji — majhna ekipa z AI-operaterjem, ki sam nadzira produkcijo. 👩 starši — imen in e-naslovov (ne otrok ne staršev) Claude ne vidi; vidi samo številke in id-je.

## 2026-12-08 — Kuža brez ovratnice, ki je nihče ni kupil

**Kaj:** AI je Bafu v videu, ko je jedel iz skled, sam od sebe nadel ovratnico s špičkami. Odslej vsak poziv za slike in videe pove, da žival ne nosi ničesar, AI-preverjanje pa tak posnetek zavrne. Ovratnico ima kuža samo, če jo otrok dobi v »Željah«. Pregledali smo 156 zadnjih posnetkov: napaka je bila samo v tem enem.
**Zakaj:** ovratnica je stvar, ki si jo otrok zaželi in jo starš kupi; če se pojavi sama, je to zmedeno in razvrednoti nakup.
**Za koga:** 🛠 tehnična publika — video modeli dodajajo stvari, ki jih nihče ni zahteval; pomaga negativni poziv + preverjanje vsakega posnetka z drugim AI-modelom. 👩 starši — kar kupite, je res nekaj posebnega.

## 2026-12-08 — Ko model trmasto vztraja pri ovratnici

**Kaj:** tudi z novimi pozivi je video model Kling 3.0 Bafu pri jedi vsakič nadel tanko belo ovratnico; preverjanje je vseh 6 poskusov zavrnilo. Preizkusili smo štiri poti (močnejši poziv, končno sliko, Veo, starejši Kling 2.6). Samo Kling 2.6 Pro je naredil posnetek brez ovratnice, kjer kuža res je. Zdaj sistem po taki zavrnitvi sam preklopi na Kling 2.6.
**Zakaj:** negativni poziv ni zagotovilo; preverjanje vsakega posnetka in rezervni model skupaj preprečita, da bi otrok videl napačen posnetek, in ustavita trošenje za ponovitve, ki ne morejo uspeti.
**Za koga:** 🛠 tehnična publika — en model ima lahko »trmo« pri določeni živali; pomaga zamenjava modela, ne daljši poziv. 💼 investitorji — AI-stroški so pod nadzorom: neuspeli poskus sproži zamenjavo modela, ne neskončnih ponovitev.

## 2026-12-07 — Najstnik je trmast

**Kaj:** v poglavju 2 se kuža nauči treh novih ukazov — »K nogi«, »Pusti« in »Počakaj« — in postane trmast: ukaz, ki ga že zna, včasih preprosto preskoči. Trma izgine, če otrok vadi vsaj štiri dni v tednu.
**Zakaj je pomembno:** številka ni izmišljena — raziskava Asher idr. (2020) je pokazala, da psi pri osmih mesecih skrbnika ubogajo redkeje (2,14-krat večji obeti neubogljivosti). Otrok se nauči, da doslednost premaga trmo.
**Za koga:** 👩 *starši* — »najstnik ni poreden, samo preizkuša — tako kot pravi pes«; 🧒 *otroci* — »vadi vsak dan in kuža te bo spet poslušal«; 💼 — vsebina drugega plačljivega poglavja; 🛠 — trma kot razmerje obetov, pogojeno z doslednostjo.

## 2026-12-07 — Teden zastonj namesto mešančka za vedno

**Kaj:** strežnik zna 7-dnevni preizkus: v novi aplikaciji je vsak nov ljubljenček (katerakoli pasma, tudi mešanček) na 12-tedenskem izzivu, prvi v družini pa ima 7 dni brezplačno s celotno igro in vsemi videi. Potem kuža spi, dokler starš ne kupi, in se nato nadaljuje, kjer je ostal. En preizkus na družino, opomniki samo staršem.
**Zakaj:** brezplačni mešanček za vedno nas stane strežnik in AI brez konca, staršu pa da odgovor, za katerega bi moral plačati. Teden polne izkušnje pokaže vrednost, nato pa odloči starš.
**Za koga:** starši — »teden zastonj, brez kartice«; vlagatelji — jasen lijak preizkus → nakup, strošek AI omejen na kombinacijo pasma + barva; partnerji — nič novega.

## 2026-12-07 — Administracija, ki pokaže družine (in številke za vlagatelje)

**Kaj:** administracija ima novo stran »Družine«: vsaka družina v eni vrstici s starši, otroki in ljubljenčki kot povezavami, državo (iz časovnega pasu telefona), jezikom aplikacije in zadnjo skrbjo. Uporabniki so grupirani po družinah, vsak ljubljenček pa ima povezavo nazaj na družino in otroke, ki zanj skrbijo. Nova stran »Statistika za investitorje« pokaže rast, aktivne družine, DAU / MAU, zadrževanje po tednih registracije, države in pasme — brez naših testnih računov.
**Zakaj je pomembno:** David je imel 40 uporabnikov v ravni tabeli in ni videl, kdo spada h komu in od kod so. Za vlagatelje rabimo številke, ki jih lahko pokažemo brez popravljanja na roko.
**Kako povedati:** *vlagatelji* — »Vidimo vsako kohorto družin: koliko jih po 1, 2, 4 in 8 tednih še skrbi za ljubljenčka, in iz katerih držav prihajajo.« *starši* — za lokacijo ne zbiramo nič novega: država izhaja iz časovnega pasu telefona, brez IP naslova ali GPS.

## 2026-12-07 — Trgovina, ki se jo vidi

**Kaj:** petprep.si ima zdaj svojo »Trgovino«: v glavi strani z ikono vrečke, v meniju na telefonu, v nogi in kot trak »Kupite že danes« pod ceniki. Na eni strani sta oba izdelka, ki ju prodajamo na spletu (darilni bon 49,99 €, komplet »Obljuba o ljubljenčku« 6,90 €), s ceno in gumbom za nakup. Stran darilnega bona se zdaj začne s sliko pravega bona, ceno in gumbom, namesto z maskoto in odstavki.
**Zakaj je pomembno:** isti dan, ko je bon začel prodajati v živo, je David opazil, da obiskovalec sploh ne vidi, da kaj prodajamo. Trgovina, ki je ni videti, ne prodaja.
**Kako povedati:** *starši* — »Darilo za otroka, ki prosi za kužka: bon za 12-tedenski preizkus, natisnete ga doma.« *Vlagatelji* — prvi spletni prihodki gredo skozi lastno trgovino (Stripe), poleg nakupov v aplikaciji.

## 2026-12-06 — Poglavje 2 »Najstnik«: isti kuža raste naprej

**Kaj:** začeli smo graditi poglavja. Po 12-tedenskem izzivu se kuža zdaj ne postara več sam od sebe — ostane, kakršen je bil na koncu, dokler družina ne kupi naslednjega poglavja. Strežnik že zna kupiti in začeti poglavje 2 »Najstnik« (8 tednov), ob koncu pa izda svoj certifikat »Najstnik«. Zaslon v aplikaciji, najstniški ukazi in otrokova želja so *načrt*.
**Zakaj je pomembno:** otrok ne izgubi kuže, s katerim je preživel 12 tednov — zgodba gre naprej z istim ljubljenčkom. Družina plača samo, če želi nadaljevati (19,99 €), mi pa ne plačujemo AI medijev za staranje, ki ga nihče ni kupil.
**Za koga:** 👩 *starši* — »po izzivu se nič ne zgodi brez vas; nadaljujete, ko ste pripravljeni«; 🧒 *otroci* — »tvoj kuža postane najstnik — in najstniki so trmasti«; 💼 — drugi nakup iste družine (odgovor na B8: premajhen prihodek na družino); 🛠 — starost je zdaj funkcija poglavja: zamrznitev ob koncu, nadaljevanje od zamrznjene starosti.

## 2026-12-06 — Namesto tačke prava pasma

**Kaj:** ko starš izbere plačljivo pasmo in barvo, se lastna AI-slika ljubljenčka pripravlja nekaj minut (pri novi kombinaciji pasme in barve), redko pa tudi ne uspe. Do zdaj je otrok takrat videl le tačko in ime pasme. Zdaj vidi fotografijo izbrane pasme v izbrani barvi — isto, kot jo je starš videl pri izbiri in kot je v registru na petprep.si. Ko je prava slika gotova, jo zamenja sama.
**Zakaj:** prvi trenutek z novim ljubljenčkom ne sme biti prazen; rezerva ne stane nič, ker fotografije za vse barve že obstajajo, in nikoli ne pokaže psa napačne barve (David je izbral to možnost pred »rezervnim videzom z videi«).
**Za publike:** 👩 »Kuža je takoj tu, tudi če se njegova slika še pripravlja.« · 🛠 rezervni medij brez dodatnega AI klica: javna slika iz registra pasem, podpisane povezave ostanejo samo za lastne medije.

## 2026-12-06 — Ovratnica za ljubljenčka

**Kaj:** v »Želje« je prišla šesta stvar: ovratnica. Pes izbira med rdečo z obeskom, rjavo usnjeno in modro s tačkami, muca med rdečo z zvončkom, rožnato s pentljo in zeleno z ribico. Otrok prosi, starš kupi (5,99 €), ljubljenček pa jo potem nosi, ko počiva — AI naredi njegovo sliko in kratek posnetek z ravno to ovratnico.
**Zakaj je pomembno:** ovratnica je prva stvar, ki jo ima vsak pravi pes; otrok se nauči, da tudi ta stane. Rešitev stane ≈ 0,49 $ AI na dizajn in videz (skupno za vse z istim videzom) namesto ≈ 12 $ za cel nov videz — zato je cena ista kot pri postelji.
**Za koga:** 🧒 *otroci* — »izberi ovratnico, ki je všeč tebi in kužku«; 👩 *starši* — »samo videz, brez vpliva na igro, in odločite vi«; 💼 — še en izdelek v »Želje« brez novega stroška razvoja medijev. Nakup bo deloval, ko bo izdelek v App Store in Google Play.

---

## 2026-12-06 — Kuža se uči prinašati

**Kaj:** igra z žogo ni več samo za veselje. Kuža se prinašanja uči postopoma — prvi trije krogi na dan mu dodajo po 10 %, po približno štirih dneh zna. Potem vsak krog žoge šteje 10 % dnevnega gibanja, a največ 40 % na dan in največ en krog na 10 minut. Vsaj 60 % mora ostati pravi sprehod s telefonom v žepu — in dan samo z igro je še vedno dan brez sprehoda.
**Zakaj je pomembno:** pravi pes se igre nauči, igra prinašanja je resnično gibanje, a sprehoda ne nadomesti. Otrok dobi nagrado za trud pri učenju, izdelek pa ostane zvest bistvu: hoditi z njim.
**Kako povedati:** 🧒 »Nauči kužka prinašati — ko zna, ti igra pomaga pri dnevnem gibanju.« · 👩 »Igra šteje največ 40 % gibanja; brez pravega sprehoda kuža zboli kot prej.« · 🛠 »Brez novih AI posnetkov, samo pravila na strežniku in vrstica na zaslonu — gre z OTA.«

---

## 2026-12-06 — Pozabljeno geslo in potrditev e-pošte

**Kaj:** starš, ki pozabi geslo, si ga zdaj nastavi sam: v prijavi tapne »Pozabljeno geslo?«, dobi 6-mestno kodo po e-pošti (velja 30 minut) in vpiše novo geslo. Ob registraciji dobi še kodo za potrditev e-naslova; na nadzorni plošči ga čaka nevsiljiva kartica »Potrdi e-pošto«. E-pošta je v vseh 15 jezikih, koda je v bazi shranjena samo kot podpis (nikoli v čitljivi obliki), po 5 napačnih poskusih propade. Nič ni zaklenjeno: vsi obstoječi računi veljajo za potrjene, nepotrjen račun deluje normalno. Za telefone pride z izdajo 4.1.9 v trgovinah (M2-10b).
**Zakaj je pomembno:** do zdaj je pozabljeno geslo pomenilo pisanje podpori; to je zadnji manjkajoči kos osnovnega upravljanja računa pred javno izdajo. Potrjen e-naslov je pogoj za zanesljiva obvestila in račune za nakupe.
**Kako povedati:** 👩 »Pozabili geslo? Koda po e-pošti in v minuti ste nazaj — tudi otrokov ljubljenček vas počaka.« · 🛠 »Kode namesto povezav: brez deep linkov, brez spletne strani za ponastavitev; koda kot HMAC, ena živa koda na namen, omejitve pošiljanja.« · 💼 »Osnovni računski tokovi so zaključeni za lansiranje.«

---

## 2026-12-06 — »Ali ste vedeli?« tudi za starše

**Kaj:** starš ima zdaj na Pregledu mirno kartico z eno preverjeno zanimivostjo o pasmi svojega ljubljenčka (z virom, ki ga lahko odpre) in »Vodnik po pasmi« z vsemi zanimivostmi — tudi o družini in zdravju (z opombo, da ni veterinarsko preverjeno). Preklop »Kar bere otrok« pokaže, katere zanimivosti je otrok že prebral.
**Zakaj je pomembno:** starš se uči skupaj z otrokom, ne da bi ga kaj prekinjalo (brez oken, brez obvestil), in dobi iztočnico za pogovor: »Si vedel, da …?«. Vsebina je ista, ki jo David odobri v administraciji — nič novega brez vira.
**Kako povedati:** 👩 »Kaj bere vaš otrok o svojem kužku? Zdaj vidite tudi vi — in dobite svoje zanimivosti o pasmi, vsako z virom.« · 💼 »Vsebina z viri postane skupni prostor otroka in starša — osnova za Fazo 2 (pomoč pri izbiri prave živali).« · 🛠 »Brez spremembe strežnika: isti API, druga publika.«

---

## 2026-12-06 — Po zavetišču nov začetek

**Kaj:** do zdaj je otrok, čigar kuža je zaradi zanemarjanja odšel v virtualno zavetišče, ostal pred zaklenjenim zaslonom za vedno — starš ni mogel narediti ničesar. Zdaj starš na kartici otroka tapne »Izberi novega ljubljenčka« in izbere kot za novega otroka: brezplačnega ljubljenčka ali nov 12-tedenski izziv s pasmo po izbiri. Otrok ne potrebuje nove kode — ko odpre aplikacijo, vidi novega ljubljenčka in najprej podpiše novo pogodbo. Stari kuža ostane v zavetišču (nakup ga ne vrne).
**Zakaj je pomembno:** posledica ostane resnična (kuža se ne vrne), lekcija pa se ne konča z zaklenjenim telefonom — otrok lahko pokaže, da se je naučil.
**Za koga:** 👩 *starši* — »če gre narobe, se lahko začne znova, z lažjim ljubljenčkom ali novim izzivom«; 🧒 *otroci* — »kuža, ki ga zanemariš, odide; novega dobiš samo, če ti starši zaupajo«; 💼 — vsak nov izziv po zavetišču je nov nakup.

---

## 2026-12-06 — Opomnik za obrok, tudi brez interneta

**Kaj:** otrokov telefon si zdaj sam nastavi opomnik ob začetku vsakega obroka, ki ga da otrok — za danes in jutri. Zato pride tudi, ko telefon ni na internetu (na izletu, v avtu, brez podatkov). Nikoli med šolo ali spanjem; obroke v tihih urah še vedno da starš in zanje opomnika ni. V obvestilu ni imena otroka.
**Zakaj je pomembno:** prava žival ne čaka na Wi-Fi. Do zdaj so obvestila prihajala samo s strežnika in samo, ko je bil kuža že lačen; zdaj otrok izve za obrok takoj, ko se začne.
**Kako povedati:** 🧒 »Ko je čas za obrok, ti telefon to pove — tudi brez interneta.« · 👩 »Opomniki za obrok delujejo tudi brez povezave in nikoli ne zmotijo šole ali spanja.« · 🛠 »Lokalna obvestila iz urnika strežnika, brez nove gradnje aplikacije (OTA).«

---

## 2026-12-06 — Avtomatski otrok, ki 12 tednov skrbi za psa in muco

**Kaj:** napisali smo test, ki v eni uri odigra celih 12 tednov: »priden otrok« vsake pol ure pogleda v aplikacijo in naredi to, kar mu ponuja (nahrani, napoji, počisti, pelje ven, sprehod, igra s palico, lopatka za stranišče, česanje), strežnik pa medtem teče kot v produkciji. Muca: brez ene same napake. Kuža: brez napak, razen enega primera, o katerem odloča David — če kuža naredi kakec tik pred spanjem, ga otrok ne more več počistiti, staršu pa ponoči zasveti alarm. Oba ljubljenčka sta dobila certifikat s 100 točkami. Ragdoll ima zdaj še 7 ročno preverjenih zanimivosti, ki čakajo Davidovo potrditev.
**Zakaj je pomembno:** napake, ki se pokažejo šele v 5. ali 9. tednu, človek pri ročnem preizkušanju skoraj nikoli ne najde. Zdaj jih poišče stroj, kadarkoli ga poženemo.
**Za koga:** *starši* — »aplikacijo smo preizkusili skozi celih 12 tednov, preden jo dobi vaš otrok«; *vlagatelji* — avtomatiziran preizkus celotnega izziva (85 dni, dva ljubljenčka) v ~1 uri; 🛠 — test sam je odkril, da je testna baza v eni dolgi transakciji počasnela (ne produkcija).
## 2026-12-06 — Pregled aplikacije skozi oči otroka (12 tednov)

**Kaj:** po hrošču »pes prede« smo celotno aplikacijo prešli kot otrok, ki 12 tednov skrbi za psa ali muco. Besedila po vrstah so že zaščitena s testi (vsak pasji stavek ima mačjo različico ali razlog, zakaj je samo pasji). Našli in popravili smo tri stvari: certifikat za muco je govoril o »sprehodih« (zdaj »igra in čiščenje stranišča«), ragdoll ni imel nobene zanimivosti »Ali si vedel?« (zdaj ima, test pa odslej zahteva zanimivosti za vsako pasmo), in »Luna je zrasel!« pri psički z dekliškim imenom (zdaj »Kuža Luna je zrasel!«).
**Zakaj je pomembno:** otrok takšne malenkosti opazi prvi — in certifikat je stvar, ki jo družina natisne in obesi.
**Za koga:** *starši* — »certifikat opisuje skrb, ki jo je otrok res opravljal, za psa ali muco«; *otroci* — nič novega, samo pravilneje; 🛠 — »vsaka pasma mora imeti zanimivosti« je zdaj test, ne pravilo v glavi.
## 2026-12-06 — Psi ne predejo

**Kaj:** otrok je pri crkljanju psa opazil, da pes »prede«. Igra crkljanja je bila skupna psu in muci in je obema predvajala isti zvok predenja. Zdaj muca prede, pes pa tiho, zadovoljno sopiha (»hah-hah«) — nov zvok, sintetiziran kot vsi ostali zvoki v igri, brez tujih posnetkov.
**Zakaj je pomembno:** PetPrep uči, kakšna je prava žival. Napačen zvok je drobna napaka, a otrok jo opazi takoj — in ravno to je dokaz, da otroci pozorno spremljajo, kako se žival odziva.
**Kako povedati:** 🧒 »Ko pobožaš kužka, ti zadovoljno zasopiha — muca pa zaprede.« · 👩 »Tudi zvoki so pravi za vrsto živali; napako je opazil otrok testerja in popravljena je bila isti dan.« · 📣 »Otrok nas je popravil: psi ne predejo. 🐶«

---

## 2026-12-06 — Administracija z dvostopenjsko prijavo

**Kaj:** vsak superadmin se v administracijo zdaj prijavi z geslom **in** 6-mestno kodo iz aplikacije za overjanje (Google Authenticator, 1Password …). Ob prvi prijavi poveže aplikacijo in dobi 8 rezervnih kod. Napisano brez dodatnega paketa (standard RFC 6238, preverjen z uradnimi testnimi vektorji).
**Zakaj je pomembno:** administracija vidi podatke vseh družin; ukradeno geslo samo ni več dovolj. Zaključek varnostne revizije 25. 11.
**Za koga:** *starši* — »do podatkov vaše družine ima dostop samo ekipa z dvostopenjsko prijavo«; *investitorji / partnerji* — revizija → popravki → 2FA v dveh dneh; *otroci* — nič vidnega.

## 2026-12-05 — Varnostna revizija: gesla ven iz repozitorija, admin samo prek HTTPS

**Kaj:** revizija 25. 11. je pokazala, da je bil v repozitoriju (ki je bil javen) »cheatsheet« z gesli produkcije in privzetim geslom superadmina. Datoteka je izbrisana, seeder ne pozna več nobenega gesla, privzeti račun `admin@petprep.io` je David izbrisal in zamenjal gesla. Administracija dobi stran za menjavo gesla, dostop prek golega IP naslova (nešifriran HTTP) pa je zaprt — ostane samo preverjanje zdravja strežnika `/up`.
Popravljeni sta še dve stvari z istega seznama: napačne PIN kode ne morejo več ustaviti prijave vsem otrokom (prej je za to zadostovalo ~10 naslovov IP), isti nakup v trgovini ne more dati dveh izzivov, otrok pa PDF certifikata (ki se odpre zunaj aplikacije) odpre samo s pomočjo starša, aplikacija za trgovine pa govori samo prek HTTPS.
**Zakaj je pomembno:** v administraciji so podatki vseh družin. Starši morajo vedeti, da do njih ne pride nihče s starim geslom ali po nešifrirani povezavi.
**Za koga:** *starši* — »podatki otrok so dostopni samo prek šifrirane povezave, gesla niso shranjena nikjer v kodi«; *investitorji / partnerji* — redna varnostna revizija in popravki v istem dnevu; *otroci* — nič vidnega.

## 2026-12-05 — Zgodba v poglavjih (*načrt*)

**Kaj:** David je potrdil smer, kako PetPrep zasluži več na družino brez naročnine: izziv postane zgodba v poglavjih. Poglavje 1 je današnji 12-tedenski izziv z mladičkom, poglavje 2 »Najstnik« (puberteta, trma, šolanje, prvi dopust z varstvom, veterinar, nov certifikat) in poglavje 3 »Starost« (staranje, bolezen, slovo — zelo previdno, pod nadzorom staršev). Ob certifikatu bo družina dobila priročnik s partnerji za korake pred nakupom: zavetišča, preverjeni vzreditelji, šole za mladičke, začetni paket. Vse je še *načrt*, brez specifikacije in dokončnih cen.
**Zakaj je pomembno:** danes družina plača enkrat 49,99 €; poglavja podaljšajo odnos in plačajo AI medije naslednjih življenjskih faz, priročnik pa poveže certifikat z resničnim prvim korakom k psu.
**Kako povedati:** 💼 »Ena zgodba, več poglavij: prihodek raste s psom, ne z naročnino.« · 🤝 »Ob certifikatu vas družina najde, ko je pripravljena na psa.« · 👩 »Ko je mladiček velik, pride najstnik — z novimi izzivi.« (*načrt*)

---

## 2026-12-05 — Reeli gredo na YouTube sami

**Kaj:** David je naročil, da se končni reeli objavljajo na YouTube Shorts (@petprep-si) brez ročnega nalaganja. Agent reel in besedila (naslov, opis, hashtagi) odloži na Google Drive, GitHub Actions pa vsak dan od 17:00 objavi enega — z oznako »AI-generated« in »Not made for kids«. Googlova revizija API-ja ni bila potrebna (YouTube je to potrdil, test kot »unlisted« je ostal neomejen); avtomatika se vklopi z dvema nastavitvama v GitHubu.
**Zakaj je pomembno:** reden ritem objav brez Davidovega časa; isti `.md` z besedili za TikTok, Instagram in YouTube ostane edini vir.
**Kako povedati:** 📣 »Nov PetPrep reel vsak dan ob 17:00.« · 🛠 »Drive → GitHub Actions → YouTube Data API v Node brez knjižnic; en reel na dan, varovalka proti podvajanju po naslovu, za javne objave revizija API-ja ni več potrebna (preverjeno s testom).«

**Dopolnitev (isti dan, po prvem javnem reelu):** David je opazil, da je samodejna naslovnica »Suki grew up« temen prehod in da se reeli pogosto začnejo s črnim okvirjem. Skripta zdaj pred nalaganjem odreže temen začetek, izbere svetel in umirjen okvir za naslovnico (ali sekundo iz `Sličica:` v `.md`). 🛠 »ffmpeg signalstats: svetlost vsakega okvirja → odrez pojemanja iz črne in izbira naslovnice brez človeka.«

---

## 2026-12-03 — Ko AI model za preverjanje izgine čez noč

**Kaj:** od ~2. 12. 2026 noben AI pregled kakovosti slik in posnetkov ni uspel: ponudnik (OpenRouter prek fal) je umaknil model Gemini 2.5 Flash in vsak klic je vrnil napako. Sistem je bil narejen tako, da se v tem primeru »odpre« — vsebina se je pokazala z oznako »ni AI-preverjeno«, otroci niso ostali brez ljubljenčka. David je 3. 12. odobril Gemini 3.8 Flash. Pravi klici fal so pokazali: slika ≈ 0,0015 $, posnetek ≈ 0,0048 $ — a prvi preizkus posnetka je bil odrezan sredi odgovora, ker novi model »razmišlja« znotraj omejitve dolžine odgovora. Meja je zdaj 2000 žetonov, rezervacija proračuna 0,011 $ na klic; odrezan odgovor se ne ponavlja (isti odgovor bi stal enako), branje odgovora pa vzame zadnji JSON blok namesto vsega med prvim in zadnjim oklepajem. *Načrt:* ponovno preverjanje vsebin, ki so nastale med izpadom (ROADMAP M5-T18b), po Davidovem OK.
**Zakaj je pomembno:** kontrola kakovosti je del obljube staršem (»otrok ne vidi pokvarjenih posnetkov«). Izpad zunanjega modela ne sme ustaviti aplikacije in ne sme tiho porabiti denarja za ponovitve, ki ne morejo uspeti.
**Kako povedati:** 👩 »Vsako sliko in posnetek pred prikazom preveri drug AI model; če ta kdaj ne deluje, vsebino označimo in jo preverimo pozneje.« · 💼 »AI pregled stane ≈ 0,15 centa na sliko in ≈ 0,5 centa na posnetek; ob naslednjem umiku modela ga zamenjamo z eno nastavitvijo (brez nove kode).« · 🛠 »Modeli z razmišljanjem štejejo misli v `max_tokens` — izmerite pravi klic, preden nastavite mejo; neveljaven odgovor pri temperaturi 0 nima smisla ponavljati.«

---

## 2026-11-28 — Ko kuža odraste, mora biti tudi na sliki večji

**Kaj:** mešanček »Bafo« je opolnoči prešel iz mladička v mladega psa, nova slika pa je še vedno kazala puhastega mladička (velike tace, mladičja dlaka, okrogla glava). AI je sliko ustvaril pravilno po proračunu (≈ 0,15 $), a poziv je bil preblag (»spremeni samo, kar spremeni staranje«) in nič ni preverilo, ali je kuža res videti starejši. Zdaj poziv natančno opiše novo telo (daljše noge in gobec, manjša glava v razmerju, gladka odrasla dlaka, isti prostor in razdalja kamere) in ohrani samo to, kar je »on« (barve, oznake, oči, ušesa). Vsako novo sliko obdobja AI primerja s prejšnjo (»ista žival in vidno starejša«, ≈ 0,003 $); privzeto se rezultat samo zapiše za administratorja, v strogem načinu se slika naredi znova (največ 2-krat).
**Zakaj je pomembno:** rast je jedro obljube »kuža raste z otrokom«. Če je pes po 9 tednih na sliki še vedno mladiček, otrok ne vidi, da čas teče in da ga je pripeljal skozi obdobje.
**Kako povedati:** 🧒 »Ko tvoj kuža odraste, ga vidiš večjega — z daljšimi nogami in odraslo dlako.« · 👩 »Slika vsakega obdobja je isti pes, starejši — AI to tudi preveri.« · 🛠 »Image-to-image urejanje zna kopirati vhodno sliko; dodali smo primerjavo dveh slik z vizijskim modelom (0,003 $) kot vratarja pred 0,15 $ sliko in 26 videi, ki iz nje sledijo.«

---

## 2026-11-28 — »Pika zna ukaz »Prostor«!«: naučen ukaz je praznik

**Kaj:** tester je kužka naučil ukaz »Prostor« (94 % → 100 %), a rezultat je bil isti »Bravo!« kot vsak dan — dosežek je bil le majhna zelena vrstica. David: »bilo bi lahko bolj izpostavljeno«. Zdaj je vaja, ki ukaz nauči **prvič**, zaslon mejnika: velik naslov z imenom kužka, poza ukaza, značka z izbruhom zvezdic, zvonček in vibracija; podrobnosti vaje so zložene spodaj. Profil kužka pokaže »Ukazi: Sedi ✓ · Prostor ✓ · …«, starši dobijo obvestilo in vrstico v časovnici. Aplikacija je pripravljena (samo JS), deluje, ko strežnik pošlje novo polje (*v delu*).
**Zakaj je pomembno:** naučen ukaz je cilj šole in dokaz odgovornosti, ki jo otrok gradi — če ga aplikacija ne praznuje, ga otrok (in starš) spregleda.
**Kako povedati:** 🧒 »Ko se kuža nauči nov ukaz, ti to pokaže z velikim napisom in zvezdicami.« · 👩 »Dobite obvestilo, ko vaš otrok kužka nauči nov ukaz — brez imena otroka.« · 🛠 »Mejnik pride samo iz strežnikovega `command_learned` (enkrat na ukaz), nikoli iz 100 % v aplikaciji; zvok samo prek lenega nalaganja nativnega sloja.«

---

## 2026-11-27 — »Ali si vedel?« za vse pasme, ne samo za dve

**Kaj:** David je opazil, da mu doberman Suki še nikoli ni pokazal zanimivosti. Vzrok: vsebina je obstajala samo za border collieja in maine coona, na produkciji pa ni bila uvožena niti ta (`/admin/breed-facts` prazen). Zdaj skripta iz podatkov registra pasem (istih kot na petprep.si) in njihovih dobesednih citatov napiše **821 osnovnih zanimivosti za 139 pasem** (EN + SL): koliko gibanja potrebuje, kako pogosto nega dlake, velikost, država izvora, dlaka, višina, teža, življenjska doba, do kdaj raste. Uvoz teče ob vsakem deployu; nova pasma dobi zanimivosti po runbooku. *(Otroci jih vidijo po Davidovi odobritvi v administraciji.)*
**Zakaj je pomembno:** funkcija je bila zgrajena, a za 139 od 141 pasem nevidna. Zanimivost nastane samo, če citat vira sam pove vse, kar pove stavek — test preveri vsako številko.
**Kako povedati:** 🧒 »Doberman potrebuje vsak dan več kot 2 uri gibanja. Zato je dnevni cilj tvojega odraslega psa 12.000 korakov.« · 👩 »Vsaka zanimivost ima vir, ki ga vidite.« · 💼 »Vsebina za 141 pasem iz enega preverjenega vira podatkov, brez ročnega pisanja.« · 🛠 »Generator + mehansko preverjanje številk proti citatu; `verified_hash` veže preverjanje na točno to besedilo.«

---

## 2026-11-27 — Pošteno pred nakupom: kaj stvar v »Željah« res naredi

**Kaj:** tester je mački kupil »Palico s perjem« (5,99 €), ker je mislil, da se bo otrok potem z njo igral z mačko. V resnici se kupljena igrača pokaže le v mačkinih prizorih — z njo se igra sama, ko je razigrana; otrokova vsakodnevna igra »Palica s peresom« je enaka tudi brez nakupa. Zdaj ima vsaka stvar (postelja / košara, skledi, dve igrači, priboljški, paket) pod imenom kratek opis, kaj naredi — starš ga vidi pred gumbom »Kupi«, otrok otroško različico v »Želje«, brez cen. Opisi so napisani iz kode (kateri prizor stvar zamenja), ne iz želja.
**Zakaj je pomembno:** PetPrep obljublja, da je nakup samo videz in nikoli »plačaj, da bo lažje«. Če starš misli, da je dal 5 € za novo igro, je to razočaranje — in izguba zaupanja, ki je vredna več kot nakup.
**Kako povedati:** 👩 »Pred nakupom piše, kaj stvar res naredi: postelja — kuža v njej spi; igrača — z njo se igra sam, ko je razigran. Igre in ocena ostanejo enake.« 🧒 »Ko bo muca razigrana, se bo s palico igrala sama.« 🛠 »Opis izbere ena čista funkcija po vrsti stvari in živali; besedila se spremenijo skupaj s pravili prizorov.«

## 2026-11-24 — Ena skrb naenkrat: kuža zdaj res poje in popije

**Kaj:** pri hitrem pritiskanju Ven → Hrana → Voda je vsak naslednji pritisk prekinil posnetek skled, da se video skoraj ni videl. Zdaj so med posnetkom (največ 5 s) gumbi za nego zaposleni in pritisk se prezre (David: »prezri«, ne v vrsto). Brez posnetka (način »Slika«, brez skled) ni čakanja. Poleg tega sveti samo naslednji korak: ven › čiščenje › pesek › hrana › voda (ko skleda ni polna). Vse ostane pritisnljivo. Samo aplikacija (OTA), brez spremembe strežnika.
**Zakaj je pomembno:** otrok vidi posledico vsake skrbi — da kuža je in pije — in ne samo bliskanje. Poudarjen naslednji korak vodi brez kazni za drugačen vrstni red.
**Kako povedati:** 🧒 »Počakaj, da kuža poje — potem mu natoči vodo.« 👩 »Aplikacija pokaže, kaj je naslednje, a otroka nikoli ne zaklene.« 🛠 »UI beat ≤ 5 s, samo ko se klip predvaja; pravila dovoljenja ostanejo strežnikova.«

## 2026-11-22 — Merimo, kar šteje: od kod pridejo starši, ali gledajo pregled in ali bi plačali za pomočnika za pravo žival

**Kaj:** zgrajeni so trije signali iz načrta validacije (strežnik 21. 11., #1484; stikalo 22. 11., #1501; aplikacija 22. 11., #1502). **Vse je za stikalom v administraciji »Validacijski signali« (Izklopljeno / Samo testne družine / Vsi), ki je privzeto izklopljeno — dokler politika zasebnosti teh podatkov ne opiše, staršem ni nič od tega vidno; David ga preizkuša samo na testnih družinah.** Ko bo vklopljeno: (1) Ob registraciji (z e-pošto ali ob prvi prijavi z Googlom / Apple) neobvezno vprašanje »Kje ste izvedeli za PetPrep?« z 10 možnostmi; pri »Oglas« in »Drugo« lahko starš dopiše kodo kampanje. Starši, ki so se registrirali prej, dobijo vprašanje enkrat kot kartico na pregledu. (2) Aplikacija strežniku sporoči, kdaj starš odpre pregled — ob zagonu, vrnitvi v aplikacijo ali tapu na obvestilo, največ enkrat na 30 minut, brez podatkov o otroku (merilo H6: vsaj 3 odpiranja v dneh 8–14). (3) Lažna vrata »Dobili smo pravo žival«: vrstica z oznako »V pripravi« odpre zaslon z vprašanjem, koliko bi starš plačal (samo brezplačno / 2,99 € / 5,99 € na mesec), in »Obvestite me, ko bo na voljo« z e-pošto; z »Ne obveščajte me več« starš soglasje kadarkoli umakne (merilo H7). Pomočnik sam še ne obstaja — *načrt*. V administraciji je lijak razdeljen po viru prihoda ter kaže H6 in H7. Brez analitičnega orodja, vse na lastnem strežniku. Na telefonu še ni preverjeno; staršem še ni na voljo (*načrt*: vklop po posodobitvi politike zasebnosti).
**Zakaj je pomembno:** cilj validacije je 100 družin, ki plačajo s pravim denarjem. Brez teh treh številk ne vemo, kateri kanal pripelje družine, ali starši pregled res uporabljajo in ali je Faza 2 vredna gradnje — preden porabimo denar za oglase ali razvoj.
**Kako povedati:** (šele po vklopu) 👩 »Vprašanje, kje ste nas našli, je neobvezno; e-pošto za obvestilo lahko kadarkoli umaknete v aplikaciji.« 💼 »Merimo kanal, angažiranost staršev in pripravljenost plačati za Fazo 2 — z lastnimi podatki, brez analitičnega SDK.« 🛠 »Lažna vrata z GDPR umikom (`{notify: false}`, deluje tudi pri izklopljenem stikalu), signal odpiranja z 30-minutnim debounceom na obeh straneh, vse za stikalom v administraciji, tipi iz OpenAPI (Scramble → schema.ts).«

## 2026-11-20 — Skledi drugič: pes najprej stoji ob skledah, šele nato je ali pije

**Kaj:** po namestitvi videa pitja (dopoldne 20. 11.) so vsi 4 videi pitja (dva lastna ljubljenčka, dva skupna videza, vsi mladički) in en video hranjenja padli na AI preverjanju po 3 poskusih. Razlogi: »pes je briketke, ne pije vode«, »skleda z vodo je prazna«, »že v prvi sličici je briketke« — in pri hranjenju »to je mladiček, ne zelo velik pes, skledi sta prevelika«. Vzrok: oba videa sta začela iz iste slike, na kateri pes že je iz sklede s hrano, voda pa se ni videla; velikost skled in postelje je bila opisana za odraslo pasmo (dobermann → »zelo velik pes«). Popravek: nova slika skled pokaže psa ob obeh skledah z glavo med njima, z zaprtimi usti, v eni skledi briketi, v drugi vidno čista voda; iz nje gre hranjenje v skledo z briketi in pitje v skledo z vodo, preverjanje pa začetni položaj sprejme. Postelja in skledi so zdaj velike za žival v trenutnem obdobju (mladiček za mladička). Stare slike skled se po namestitvi naredijo znova samodejno: za 4 ljubljenčke / videze s skledami takoj (≈ 3,3 $ pri enem poskusu, največ ≈ 10 $), za videze, ki jih nihče nima, šele ob nakupu (do takrat 0 $). Brez novih AI klicev na stvar.
**Zakaj je pomembno:** David je 19. 11. zahteval, da vsebina pride prava v 3 poskusih brez njegovega posredovanja. Napaka ni bila v modelu, ampak v začetni sliki — en popravek poziva reši oba videa.
**Kako povedati:** 🧒 »Tvoj kuža zdaj najprej stoji pri skledah — potem je ali pije, kar mu daš.« 👩 »Mladiček dobi skledi in posteljo v svoji velikosti.« 🛠 »Image-to-video: začetna sličica določa dejanje. Nevtralna poza + ime sklede po vsebini (ne po strani) + preverjanje, ki dovoli začetni položaj; velikost po življenjskem obdobju, ne po odrasli pasmi.«

## 2026-11-20 — Voda je voda: ob »Voda« ljubljenček zdaj pije, ne je

**Kaj:** ko je imel ljubljenček kupljeni skledi, je otrok ob »Voda« videl sporočilo »Sveža voda!«, posnetek pa je pokazal, kako pes je briketke. David je potrdil predlog (»1+A se strinjam«): skledi dobita drug kratek posnetek — ljubljenček mirno pije iz sklede z vodo. Nastane iz iste slike skled (na njej sta obe skledi), zato nova slika ni potrebna: en dodaten 3-sekundni video ≈ 0,34 $ na videz pasme + barve + obdobja, vsak naslednji kupec istih skled pri istem videzu 0 $. Narejen je samodejno tudi za skledi, ki so že kupljene. Strežnik je narejen; predvajanje v aplikaciji je v ločenem mobilnem PR.
**Zakaj je pomembno:** otrok se uči, da sta hrana in voda dve različni skrbi — posnetek mora pokazati prav to, kar je otrok naredil. Neskladje (voda → hranjenje) bi to učenje pokvarilo.
**Kako povedati:** 🧒 »Ko natočiš vodo, tvoj kuža zdaj res pije.« 👩 »Vsaka skrb ima svoj prizor — hranjenje in pitje sta različna.« 🛠 »Drugi Kling posnetek iz iste ključne slike: +0,34 $ na videz, deljeno med vsemi kupci istega videza.«

## 2026-11-19 — Kuža v postelji naj spi, ne pa se zbuja: mirni posnetki spanja v 3 poskusih

**Kaj:** posnetek postelje mladička stafordširskega bulterierja je 3-krat padel na preverjanju (skupaj 1,01 $): mladiček se je sredi posnetka zbudil, dvignil glavo, mahal z repom in se spet ulegel. Vzrok je bil v pozivu — prosil je za »vidno dihanje, trzanje ušesa, premik tačke«, Kling pa je to v 3–5 sekundah pretiraval. Zdaj posnetki spanja (postelja in stanje »spi«, pes in mačka) prosijo za trdno spanje: samo mirno dihanje, oči zaprte, glava na mestu, brez prebujanja in repa; zraven gre negativni poziv. Vsak od 3 poskusov je mirnejši od prejšnjega, ključna slika postelje pa vsakič strožja glede stika s tlemi (senca pod celo podlago, ne ostrejša od sobe). Če vseeno vsi 3 padejo, postelja ne čaka na skrbnika: takoj se pokaže zadnja dobra slika ljubljenčka na postelji. Brez novih AI-klicev.
**Zakaj je pomembno:** dober posnetek spanja (kot pri Davidovi Suki, ki samo diha) je tisto, kar otrok gleda največ časa — mora biti miren in naraven, in nikoli ne sme obtičati na »Na poti …«.
**Kako povedati:** 👩 »Ljubljenček v svoji postelji mirno spi — kot pravi.« 🛠 »Pozivi za Kling: manj je več — ‚clearly visible motion' je delal živčne posnetke; mirni poziv + negativni poziv + stopnjevanje po poskusih v istem proračunu.«

## 2026-11-19 — Postelja ne sme lebdeti: AI zdaj preveri, ali je kupljena stvar res v sobi

**Kaj:** David je kupil posteljo »Modra blazina« za 7 mesecev staro dobermanko. Video »Spi« je bil slab: postelja je bila videti kot prilepljena fotografija iz kataloga (ostra, osvetljena kot v studiu, brez sence na tleh, lebdela nad parketom), velik pes pa je ležal NA premajhni postelji. Pri treh drugih psih je bila ista postelja v redu. Vzrok: slika ljubljenčka s stvarjo je nastala iz kataloške fotografije stvari, poziv je zahteval »ostro« sliko in ni omenil svetlobe, sence ne velikosti; AI preverjanje je gledalo samo tačke in prosojne ostanke, kratki videi stvari pa sploh niso imeli AI preverjanja. Zdaj AI pri sliki preveri še, ali stvar stoji na tleh, ali je posneta v isti sobi in ali je prave velikosti; **vsak video stvari** pred prikazom preveri AI (≈ 0,001 $). Neuspešen se ne pokaže in se naredi znova; pozivi stvar vrišejo v sobo in posteljo prilagodijo pasmi (dobermann: ~120 cm). Že narejene vsebine preveri ročni ukaz.
**Zakaj je pomembno:** otrok in starš vidita ljubljenčka s stvarjo, ki so jo kupili — če je videti ponarejeno, izgubimo zaupanje. Vsak video gre zdaj skozi enaka vrata kot slike, za manj kot desetinko centa.
**Kako povedati:** 👩 »Vsak posnetek ljubljenčka z novo stvarjo pred prikazom pregleda AI — realističnost, velikost, svetloba.« 💼 »Samodejni nadzor kakovosti AI vsebin: < 1 % stroška vsebine, ki jo varuje.« 🛠 »Vision-LLM rubrika (grounded / integrated / scale) nad kontaktnim listom + prvo sličico; napaka predmeta sproži novo ključno sliko, ne samo nov video.«

## 2026-11-17 — Ena baza za vse e-naslove s spletne strani

**Kaj:** Vsak e-naslov, ki ga obiskovalec pusti na petprep.si (kalkulator, kviz pasem, zgodnji dostop), gre zdaj v **eno bazo**. En e-naslov je en stik, vsaka oddaja pa vrstica z vsem, kar pomaga pri targetiranju: kje na strani je bil naslov oddan (stran in del strani), za kakšen namen (novice ali zgodnji dostop), jezik, pasma, rezultat kviza ter UTM oznake in od kod je obiskovalec prišel. Stara tabela e-naslovov s kalkulatorja je prenesena vanjo, stari obrazci v predpomnilniku pa delujejo naprej. V administraciji je seznam s filtri (vir, namen, pasma, jezik, datum), podrobnosti stika z vsemi oddajami in izvoz CSV filtriranega seznama. IP-ja, brskalnika in imena ne shranjujemo, nič se ne briše samodejno.
**Zakaj je pomembno:** David: »Vse maile iz povsod zbiramo v naši bazi … segmentirani«. Tako lahko pozneje starše z isto pasmo ali iz iste kampanje nagovorimo ciljano, partnerji pa še vedno dobijo samo številke, nikoli naslovov. Prenos v Klaviyo (job v ozadju) je *načrt* (M6-S10), do takrat je pot ročni uvoz iz CSV.
**Kako povedati:** 🛠 »En stik, veliko oddaj: segmentacija brez sledenja obiskovalcu.« 🤝 »Številke po virih in pasmah, brez naslovov.« 👩 »Naslov uporabljamo samo za novice, ki ste jih izrecno odobrili.«

## 2026-11-17 — Lemon Squeezy reče »ne«, Stripe reče »da«: lastna trgovina v enem popoldnevu

**Kaj:** Lemon Squeezy je zavrnil trgovino PetPrep (ne sprejema več novih trgovin in se 31. 3. 2027 zapre). Isti dan je darilni bon in komplet »Obljuba o ljubljenčku« prevzel **Stripe Managed Payments** — Stripe (Link) je prodajalec in skrbi za DDV v več kot 80 državah. PetPrep zdaj sam ustvari kodo bona, jo pokaže na strani »hvala« in jo pošlje po e-pošti od maskote Curia (s priloženim natisljivim bonom, v 15 jezikih). Vsaka e-pošta gre najprej v vrsto v bazi; če pošiljanje ne uspe, strežnik poskusi znova (po 5 minutah … do 24 ur) in na koncu opozori. Administracija je postala trgovina: naročila, izdelki iz Stripe, prodaja danes / ta mesec, zgodovina po kupcu, »Pokaži kodo« (vsak ogled zabeležen).
**Zakaj je pomembno:** Prvi prihodek s spletne strani ne visi več na ponudniku, ki se zapira. Koda bona je naša, zato je unovčitev preprostejša in hitrejša (brez klica tretje strani), podpora pa lahko izgubljeno kodo najde v adminu.
**Kako povedati:** 👩 »Kupite darilni bon, kodo dobite takoj na zaslonu in po e-pošti — z natisljivim bonom za pod jelko.« 🧒 »Bon za 12-tedenski izziv — preizkus, preden pride pravi kuža.« 💼 »Plačila prek Stripe Managed Payments: DDV in spori pri Stripe, PetPrep obdrži kodo, dostavo in podatke o naročilih.« 🛠 »Stripe Checkout + podpisani webhook brez SDK-ja, ena pot izpolnitve za webhook in stran ›hvala‹ (idempotentno), vrsta e-pošte v Postgresu s `FOR UPDATE SKIP LOCKED` in eksponentnimi poskusi.«

## 2026-11-17 — Pred nakupom psa: kviz pasem in kalkulator za vsako pasmo, v 15 jezikih

**Kaj:** V eni noči je spletna stran dobila podstran »Pred nakupom psa« (v glavi strani) s kvizom »Katera pasma je za vas?« in kalkulator »Koliko je dela s psom?« za vseh 111 psov iz registra — vse v 15 jezikih. Kviz ima 9 vprašanj in priporoči 3 pasme samo na podlagi oznak z viri (velikost, gibanje, »primerno za« / »razmislite o«); vedno doda tudi kartico o posvojitvi. Vsaka nova pasma v registru dobi stran kalkulatorja sama. Stran Partnerji in medijski komplet sta zdaj tudi v 15 jezikih.
**Zakaj je pomembno:** David je postavil pravilo »vse v vseh jezikih«. Starš, ki še ne ve, katerega psa bi, zdaj na eni strani dobi predlog pasem, realne številke dela in stroškov ter pot do preizkusa v PetPrepu. Partnerji dobijo anonimne številke (koliko družin je razmišljalo o kateri pasmi), ne naslovov.
**Kako povedati:** 👩 »Ne veste, kateri pes bi bil za vas? 9 vprašanj, 3 pasme, z viri — in za vsako, koliko dela in denarja pomeni.« 🧒 »Poglej, kateri kuža bi se ujel z našo družino.« 🤝 »Na strani ›Pred nakupom psa‹ je mesto za vas — tudi kartica ›Je vaš dom pripravljen?‹ za opremo doma.« 💼 »111 pasem × 15 jezikov = 1.665 strani kalkulatorja iz enega registra, brez ročnega dela za nove pasme.« 🛠 »Next.js statične strani iz registry.json, točkovanje kot čista funkcija, preverjena na ~55.000 kombinacijah odgovorov; števci na našem API-ju, brez piškotkov.«

## 2026-11-16 — Šola: kuža se spet vidi

**Kaj:** David je na telefonu poslal posnetek šole: »Moti me tukaj, da je vse čez glavo.« Zgoraj so bili trije sloji — vrstica s pikami, dvovrstično pravilo in velik ukaz »Lulat zunaj! 👂« — ravno čez glavo in ušesa mladička. Zdaj je zgoraj samo tanka vrstica s pikami in ×; ukaz je tik nad priboljškom, pravilo (krajše: »Uboga → priboljšek · Ne uboga → počakaj«) pa pod njim, spodaj čez tla.
**Zakaj je pomembno:** v šoli otrok pohvali samo, ko kuža uboga. Če ne vidi kužkove glave, ne vidi, ali je ubogal — igra izgubi smisel. Pravilo velja odslej za vse igre: nič čez glavo ljubljenčka.
- 🧒 Otrokom: »Ukaz in priboljšek sta spodaj skupaj — kuža je v sredini, da vidiš, kdaj te uboga.«
- 👩 Staršem: majhna sprememba, ki jo opazi vsak otrok; posodobitev pride sama (OTA), brez nove gradnje v trgovini.
- 🛠 Tehnično: samo razpored (časi in točkovanje strežnika nespremenjeni); test preverja, da sta ukaz in pravilo v spodnjem delu in × zgoraj.

---

## 2026-11-16 — Vsaka pasma v vseh svojih barvah: na spletni strani in v aplikaciji

**Kaj:** border collie je bil od 26. 10. edina pasma, ki jo je na petprep.si mogoče pogledati v vseh standardnih barvah — šlo je za test. Zdaj nočno opravilo vsako noč naredi barvne fotografije za ~10 pasem (skupaj ~347 slik za 102 pasmi, ≈ 52 $ AI), Claude vsako sliko pregleda, na stran gredo samo dobre. Vsaka nova pasma dobi barve že v svojem nočnem zagonu. V aplikaciji starš pri izbiri barve zdaj vidi fotografijo pasme v tej barvi.
**Zakaj je pomembno:** »rdeče-bel« ali »modri merle« staršu in otroku ne pove veliko — fotografija pove. Registar pasem s fotografijami v vseh barvah je hkrati SEO vrednost (ljudje iščejo pasme po barvi).
**Kako povedati:** 👩 »Preden izberete barvo, jo vidite.« · 📣 kolaž ene pasme v vseh barvah · 💼 AI-cevovod, ki sam ustvari in pregleda stotine slik za ~0,15 $ na sliko · 🛠 en vir slik (spletna stran) za stran in aplikacijo.

---

## 2026-11-16 — Igra se konča, otrok pa ne more ven: × je zdaj vedno nad kartico

**Kaj:** David je na iPhonu igral palico s peresom z muco. Po lovu se je vrnila uvodna kartica z »Muca po zadnji igri počiva. Igrata se lahko spet ob 21:13.« in onemogočenim »Začni lov« — nič ni reagiralo, aplikacijo je moral ubiti. Vzrok: polprosojno ozadje kartice je bilo narisano čez zgornjo vrstico, zato je × izgledal tam, a dotika ni dobil; iOS pa nima sistemskega »nazaj«. Zdaj je × v vseh igrah vedno nad kartico (uvod, rezultat, napaka), uvodna kartica palice ima še gumb »Zapri«.
**Zakaj je pomembno:** otrok, ki obtiči v igri, ne ve, kako naprej — in starš dobi vtis pokvarjene aplikacije. Izhod mora biti vedno viden in delujoč.
- 👩 Staršem: »Iz vsake igre je vedno izhod — × zgoraj desno, tudi ko mora muca počivati.«
- 🛠 Tehnično: plasti igralnega zaslona imajo jasen vrstni red (`GAME_Z`); zgornja vrstica je zdaj nad kartico. Test v Jestu po pravilih risanja Fabric preveri, da je × nad kartico — prejšnji testi so × »pritisnili« ne glede na to, kaj ga prekriva. Posodobitev prek OTA.

---

## 2026-11-16 — Manj besedila, več reda: seznam otrok v Nadzoru je zložen

**Kaj:** David je posnel zaslon »Nadzor in družina«: pri vsakem otroku so bile vse nastavitve (prilagojen način, lažje kretnje, zvoki, prikaz) z dolgimi razlagami, gumb »Dodaj otroka« pa je bil čisto spodaj in je izgledal kot del zadnjega otroka. »Preveč informacij … daj gumb čisto na vrh.« Zdaj je »Dodaj otroka« na vrhu, vsak otrok pa pokaže samo osnovno (ime, ljubljenček, naprave, kratka vrstica vklopljenih posebnih nastavitev) in »Več nastavitev« za ostalo. Besedilo privolitve za prilagojen način ostane vedno vidno.
**Zakaj je pomembno:** družina s tremi otroki je imela več zaslonov besedila; starš zdaj na prvi pogled vidi, kaj je pri katerem otroku vklopljeno.
- 👩 Staršem: »Seznam otrok je krajši — nastavitve posameznega otroka odprete z ›Več nastavitev‹.«
- 🛠 Tehnično: en vzorec za zložljive starševske razdelke (`ExpandRow` + `MoreInfo`), brez novega native modula — pride s posodobitvijo OTA.

---

## 2026-11-16 — Trije psi in mačka, štirje urniki: tihe ure za vsakega ljubljenčka in ura 12 / 24 h

**Kaj:** David: »Mi imamo 3 pse in mačko. Hčerka mačko, sin psa. Jaz psa in žena psa. Zdaj pa ko nastavim school hours mi avtomatsko za vse živali velja. To ni ok.« Tihe ure so bile ena nastavitev za celo družino. Zdaj vsak ljubljenček sledi družinskim uram, starš pa mu lahko nastavi lastne (šola, spanje). Hkrati: ure v aplikaciji in obvestilih po telefonu (24-urni ali 12-urni zapis) z ročno izbiro, ure pa se ne tipkajo več, ampak nastavijo z vrtljivimi kolesi kot na budilki (minute po 15).
**Zakaj je pomembno:** družina z več živalmi in več otroki nima enega urnika; če velja ena ura za vse, en ljubljenček spi, ko bi moral jesti, drugi pa je lačen med poukom. In ker gremo v tujino: v ZDA nihče ne bere »17:00«.
- 👩 Staršem: »Vsak ljubljenček ima lahko svoje tihe ure. Sprememba družinskih ur ne premakne tistih, ki imajo svoje.«
- 🧒 Otrokom: »Tvoj kuža spi takrat, ko imaš ti šolo — ne takrat, ko jo ima sestra.«
- 💼 Investitorjem: pripravljeno za trge z 12-urnim zapisom (ZDA, Kanada, Avstralija) brez nove gradnje v trgovini — vse prek posodobitve OTA.
- 🛠 Tehnično: en dostop `Pet::quietHours()` (lastne ure ljubljenčka → družinske → privzete, po uri ljubljenčka), sprememba velja kot pri družini (brez preračuna zaključenih dni); ura v obvestilu se oblikuje za vsak telefon posebej (izbira osebe, »samodejno« = nastavitev telefona); kolesa brez nove nativne knjižnice. 18 novih testov na strežniku, 18 v aplikaciji.

---

## 2026-11-15 — »Koliko dela je z labradorcem?«: povzetek brez datotek in e-naslovi brez podvajanja

**Kaj:** Povzetek za starše smo isti dan naredili dvakrat. Najprej kot PDF v Lemon Squeezy, potem je David rekel, da to pri 300 pasmah in veliko jezikih ne gre: nihče ne bo nalagal tisočih datotek. Zdaj stran povzetek sestavi sama iz izbir obiskovalca (pes ali mladiček, jezik, valuta, njegove ocene stroškov), starš ga natisne ali shrani kot PDF. E-naslov je neobvezen: starš ga pusti s privolitvijo za novice, strežnik ga shrani enkrat, tudi če ga vpiše večkrat. IP-ja in imena ne shranjujemo, strežnik ne pošilja e-pošte.
**Zakaj je pomembno:** partner, ki bo imel logotip na strani, hoče vedeti, koliko družin jo je videlo in katere pasme jih zanimajo. Dobi številke, ne naslovov.
- 🛠 Ena stran namesto 4.500 datotek (300 pasem × 15 jezikov): podatki ostanejo na enem mestu.
- 🤝 Partnerjem: »povemo vam, koliko družin je razmišljalo o labradorcu; njihovih naslovov ne delimo«.
- 👩 Staršem: povzetek dobite brez e-naslova; če ga pustite, ga shranimo samo z vašo privolitvijo.
- 📣 Isti dan je stran prenesena na petprep.si (»Koliko dela je z labradorcem?«, slovensko in angleško; `pet-prep-website` PR #406).
## 2026-11-15 — Sit kuža ne ostane brez hrane: lakota ne pade pod 25 % do naslednjega obroka

**Kaj:** David je v nedeljo ob 15:32 poslal posnetek zaslona: francoski buldog, mladiček 6 mesecev, jutranji obrok opravljen (6–10 ✓), naslednji ob 17:00 — lakota pa 0 %. Vzrok je računski: lakota pade 12 % na uro, polna skleda zdrži 8 ur in 20 minut, okni pa se začneta 11 ur narazen. Med tednom šola (tihe ure, upadanje ×0,1) to skrije, ob vikendu ne. Otrok ni mogel storiti ničesar (nujni obrok je samo po zamujenem obroku), starš pa je uro kasneje dobil alarm »Nujno« — za popolnoma oskrbovanega kužka. David je izbral rešitev št. 1 z mejo 25 %: dokler je zadnji obrok opravljen, lakota obstane pri 25 % in počaka na naslednje okno; ko se okno odpre, pada naprej. Po zamujenem obroku ostane vse po starem (0 %, nujni obrok, alarm). Velja za pse in mačke, tudi za obstoječe ljubljenčke; samo strežnik, brez nove različice aplikacije.
**Zakaj je pomembno:** igra mora kaznovati zanemarjanje, ne pridnosti. Alarm staršu, ki ga sproži naša matematika in ne otrok, uniči zaupanje v vsa ostala obvestila.
**Kako povedati:** 🧒 »Če kužka nahraniš ob pravem času, do naslednjega obroka ne ostane brez hrane.« 👩 »Alarm zaradi lakote dobite samo, če je obrok res zamujen — tudi ob vikendih.« 💼 »Pravila igre preverjamo na resničnih dnevih; vsako pravilo ima test, ki simulira dan minuto za minuto.« 🛠 »Upadanje ostane čista funkcija: stanje, čas, tihe ure in zdaj še urnik obrokov; zamujen tik se razreže na odseke ob odprtju okna.«

---

## 2026-11-15 — Three.js: prototip »Koliko dela je labradorec?«

**Kaj:** David je vprašal, kje lahko three.js naredi korak naprej, tudi poslovno. Odgovor: na spletni strani, ne v aplikaciji — pes v aplikaciji ostane realističen video. Narejen je prototip za petprep.si: en dan z labradorcem v 3D, vsako opravilo pade kot žeton na kup, kup se pomnoži na teden, leto in 13 let (odrasel labradorec: 7.177 ur sprehodov in 9.570 obrokov), nato stroški z izbiro valute in poziv partnerjem. V prizoru so info točke z dejstvi in viri. Samo prototip (`docs/prototypes/real-cost/`), *ni objavljen*.
**Zakaj je pomembno:** kalkulator »koliko res stane in koliko dela je pes« je v poslovnem modelu kot vaba za starše, a še ni bil zgrajen; hkrati je prostor, ki ga lahko sponzorira zavarovalnica.
**Kako povedati:** 🧒 »Poglej, koliko opravil pade na kup v enem dnevu — in v 13 letih.« 👩 »Preden se odločite: številke iz virov, stroški v vaši valuti.« 🤝 »Želite postati naš partner? Tu lahko predstavite svojo storitev.« 🛠 »three.js + cannon-es, ena stran brez strežnika; številke skrbi iz registra pasem, stroški PDSA, tečaj ECB fiksiran na 13. 11. 2026.«

## 2026-11-15 — Priboljšek šele, ko je pripravljen (in pravilo za vse funkcije)

**Kaj:** David je na produkciji kupil priboljške in dal prvega: število se je zmanjšalo za 1, na zaslonu pa se ni zgodilo nič — video, kako kuža poje priboljšek, še ni bil narejen. Vzrok: strežnik je video sicer začel pripravljati ob nakupu, a gumb »Priboljšek« in strežniška pot za dajanje priboljška pripravljenosti sploh nista preverjala. Zdaj je gumb viden, a onemogočen z napisom »Priboljški se še pripravljajo — to lahko traja nekaj minut«, strežnik dajanje zavrne in **priboljšek se ne porabi**. Ko je video pripravljen, se gumb vklopi sam in otrok dobi obvestilo.

**Pravilo za naprej (David):** »Če nek video še ne obstaja, mora biti funkcija onemogočena.« Zapisano je v PRODUCT_SPEC §10.1 in v navodilih za razvoj; narejen je pregled vseh 17 skupin otrokovih dejanj (tabela v ARCHITECTURE). Šola in igre so to pravilo že imele, priboljški so bili edini primer »tiho se nič ne zgodi«. Osnovna skrb (hranjenje, voda, čiščenje, sprehod) ne potrebuje svoje animacije in ni nikoli zaklenjena.

**Številke:** video priboljška stane ≈ 0,49 $ enkrat na videz in obdobje (0,15 $ slika + 0,34 $ video); naslednji kupci istega videza 0 $. 9 novih strežniških testov, 14 novih testov aplikacije.

**Kako povedati:** 👩 Kar otrok kupi z vami, deluje od prvega tapa — če še ni pripravljeno, aplikacija to pove in ničesar ne porabi. 🧒 Priboljšek daš, ko je pripravljen; nič se ne izgubi. 💼 Plačana vsebina se nikoli ne porabi brez prikazane vrednosti; pravilo velja za vse prihodnje plačljive dodatke. 🛠 En koncept pripravljenosti (`media_ready` + 422 `media_not_ready`) za posnetke v `pet_media` in `item_media`.

---

## 2026-11-15 — Menjava peska s tremi kretnjami: vleci, drgni, drži

**Kaj:** David je po popravku menjave peska rekel: »Želim da je bolj interaktivno.« Tedenska menjava ima zdaj za vsak korak svojo kretnjo in risbo, ki sledi prstu: stranišče povlečeš do koša (nagne se in star pesek se strese vanj, trije vleki), z drgnjenjem umiješ osem madežev (pena pod prstom), s pritiskom in držanjem vreče nasuješ svež pesek do označene črte (5 sekund). Vse je narisano v aplikaciji — brez AI posnetkov, strošek 0 $. Strežnik se ni spremenil: ista 30-sekundna seja, ista ocena, ista tedenska rutina. Zgrajeno in pokrito s testi (36 novih), **na telefonu še ni preverjeno**.
**Zakaj je pomembno:** prej so bili vsi trije koraki isto drgnjenje po mirujoči sliki; zdaj otrok z roko naredi to, kar se pri menjavi peska res dela — izprazni, umije, napolni.
**Kako povedati:** 🧒 »Stresi star pesek v koš, zdrgni madeže in nasuj svežega do črte.« 👩 »Opravilo, ki ga otrok razume z rokami — tri kretnje za tri korake, 30 sekund.« 🛠 »Nova igra brez spremembe API-ja: tri kretnje preslikane na iste poteze, ki jih strežnik že ocenjuje; gre v OTA.«

## 2026-11-15 — Nadgradnja v izziv: starš izbere, ali se ocena skrbi obdrži

**Kaj:** Do zdaj se je ocena skrbi ob nadgradnji brezplačnega ljubljenčka v 12-tedenski izziv vedno začela na novo. David: otrok, ki že mesec dni lepo skrbi za mešančka in za nagrado dobi izziv, ne sme začeti od začetka. Zdaj starš na plačilnem zaslonu izbere »Obdrži dosedanjo oceno« ali »Začni na novo«. Vsaka izbira ima razlago, kaj pomeni za oceno in potrdilo; pri oceni pod 70 aplikacija opozori, če bi jo starš obdržal. 12 tednov v obeh primerih teče od nakupa, izbira je dokončna.
**Zakaj je pomembno:** nakup izziva je pogosto nagrada za dobro skrb — ponastavitev ocene bi bila ravno takrat kazen. Otrok s slabim začetkom pa lahko dobi čist list.
**Kako povedati:** 👩 »Mesec dobre skrbi šteje tudi v izzivu — ali pa začnete na novo. Izberete vi.« 🧒 otrok o izbiri ne vidi ničesar; njegova ocena ostane ali se začne znova. 💼 manj trenja pri nadgradnji iz brezplačnega v plačljivo. 🛠 »Ura izziva in začetek ocene sta ločena: 84 dni od nakupa, ocena od otrokovega začetka.«

## 2026-11-15 — »Nazaj« ne konča nobene igre več

**Kaj:** David je potrdil (»1 ja«), da pravilo iz iger nege velja za vse igre: palica s peresom, žoga, crkljanje, čiščenje nereda, lopatka, copat in šola. Če otrok na Androidu med igro potegne od roba zaslona (sistemska kretnja »nazaj«), igra teče naprej in v vrstici se za 4 sekunde pokaže »Za konec igre tapni ×.«. Pravilo je zdaj na enem mestu v igralnem sloju, zato ga dobi tudi vsaka nova igra. Samo aplikacija (OTA), 0 $.
**Zakaj je pomembno:** met, krog šole ali napolnjeno srce se ne sme izgubiti zaradi kretnje, ki je otrok ni nameraval narediti.
**Kako povedati:** 👩 »Igra se konča, ko otrok tapne ×, ne po nesreči.« · 🛠 eno pravilo v `GameScreen` namesto kopij po igrah; gostiteljski sloj ne sme imeti svojega poslušalca za »nazaj« nad igro.

## 2026-11-15 — Menjava peska: stranišče na zaslonu in igra, ki se ne prekine sama

**Kaj:** David je na Androidu posnel tedensko menjavo peska pri brezplačni domači mački: med igro je bil na zaslonu posnetek sedeče muce (brez stranišča), po prvem koraku pa je igra padla nazaj na »Začni menjavo«. Vzroka: oder je pokazal posnetek muce, kadar ga muca ima; drgnjenje od roba zaslona pa je Android razumel kot kretnjo »nazaj«, ki je igro ustavila. Zdaj menjava vedno kaže risbo stranišča po korakih (star pesek → prazno z mehurčki → svež pesek), »nazaj« pa med igrami nege samo pokaže »Za konec igre tapni ×.«. Brez novih posnetkov (0 $), samo aplikacija (OTA).
**Zakaj je pomembno:** otrok, ki pridno drgne, ne sme izgubiti igre zaradi sistemske kretnje; in opravilo mora pokazati to, kar otrok v resnici čisti.
**Kako povedati:** 🧒 »Zdaj res vidiš stranišče, ki ga prazniš, umivaš in polniš.« 👩 »Igra se ne prekine več sama, če otrok s prstom zaide na rob zaslona.« 🛠 »Robna kretnja ‚nazaj‘ + igra z drgnjenjem = izgubljena seja; rešitev: nazaj je namig, izhod je ×.«

## 2026-11-11 — Prijava staršev je zaščitena pred ugibanjem gesla

**Kaj:** Prijava s e-naslovom in geslom ima zdaj omejitev: največ 10 poskusov na minuto in 30 na uro z enega naslova IP, račun pa se po 5 napačnih geslih v 15 minutah za 15 minut zaklene (z katerega koli naslova). Uspešna prijava in odgovor aplikacije se nista spremenila; stare različice aplikacije pokažejo običajno »Prijava ni uspela«. Otroška prijava s PIN-om in Google / Apple prijava sta že imeli omejitve in ostaneta takšni. Preverjeno v testih (zaklep, ponastavitev, drugi računi niso prizadeti).
**Zakaj je pomembno:** prijava staršev je vrata do družinskih podatkov in do plačil; brez omejitve bi lahko nekdo neomejeno ugibal gesla.
**Kako povedati:** 👩 »Račun je zaščiten pred ugibanjem gesla: po več napačnih poskusih se začasno zaklene.« 💼 »Varnostna osnova za prodajo prek spleta.« 🛠 skupen pristop z omejitvami spletne prijave (M6-S01b).

## 2026-11-11 — Bon se unovči s prijavo, brez vpisovanja e-naslova *(strežnik pripravljen, izklopljeno do izida v trgovinah)*

**Kaj:** David se je odločil (22.20), da stran za unovčitev ne sprašuje po e-naslovu. Starš se prijavi z istim računom kot v aplikaciji — Google, Apple ali e-naslov + geslo — in vnese kodo. Strežnik (M6-S01b) izda prijavo, ki velja **15 minut** in **samo za unovčitev**: za katero koli drugo funkcijo jo strežnik zavrne (test preveri vse poti API-ja). Prijava nikoli ne ustvari računa in ga ne poveže z drugim. Za Google in Apple sta ločena spletna ID-ja; prijava v aplikaciji se ne spremeni. Omejitve: 10 poskusov na minuto na naslov, po 5 napačnih geslih je spletna prijava računa za 15 minut zaklenjena, največ 20 unovčitev na družino na uro. 26 novih testov, prilagojeni vsi testi bona.
**Zakaj je pomembno:** starši s prijavo Apple imajo skrit e-naslov in ga ne poznajo, aplikacija pa e-naslova ne prikaže — po prejšnji poti bona ne bi mogli unovčiti. Aplikacija ostane brez polja za kodo (pravila Apple).
**Kako povedati:** 👩 »Bon unovčite na petprep.si: prijavite se tako kot v aplikaciji in vpišite kodo.« *(načrt — ko je stran objavljena)* · 🛠 »Kratkoživ žeton z eno samo pravico, varovalka na vseh drugih poteh, OIDC preusmeritev brez skript ponudnikov na strani.«

---

## 2026-11-11 — Prvi izdelki za prodajo prek spletne strani

**Kaj:** Na `main` so prvi izdelki, ki jih lahko kupite prek spletne strani. Darilni bon za 12-tedenski izziv (strežnik #1047, spletna stran pet-prep-website#372) je izklopljen, dokler aplikacija ni v trgovinah. Natisljivi komplet »Obljuba o ljubljenčku« (spletna stran pet-prep-website#371) je za stikalom, dokler David ne potrdi besedila. Stran za partnerje in sponzorje (strežnik #1049, spletna stran pet-prep-website#368) je objavljena.
**Zakaj je pomembno:** prvič PetPrep prodaja tudi zunaj trgovin z aplikacijami; obe novi prodaji sta do potrditve skriti.
**Kako povedati:** 👩 »Izziv lahko podarite. Kupite bon, natisnete ga in ga podarite.« (šele ko je bon vklopljen). 💼🤝 »Partnerska stran je na spletu; odgovorov na povpraševanja ne pošiljamo samodejno.«

---

## 2026-11-11 — Darilni bon za 12-tedenski izziv: strežnik je pripravljen *(izklopljeno do izida v trgovinah)*

**Kaj:** Strežnik zna sprejeti darilni bon s spletne strani (M6-S01). Bon se kupi prek Lemon Squeezy (49,99 €, velja 12 mesecev); koda bona je licenčni ključ Lemon Squeezy. Starš na spletu vnese kodo in e-naslov svojega računa v aplikaciji → družina dobi en kupljen 12-tedenski izziv, ki ga v aplikaciji dodeli ljubljenčku po svoji izbiri. Koda se najprej preveri pri Lemon Squeezy in porabi šele, ko je račun starša najden; vračilo v Lemon Squeezy bon razveljavi in izziv prekliče po istih pravilih kot vračilo v trgovini. Strežnik nikjer ne hrani kode (samo njen prstni odtis in zadnje 4 znake) in nobenega podatka kupca. Stikalo »Darilni boni« v administraciji je **izklopljeno**, dokler aplikacija ni v trgovinah. 64 novih testov za bon + 8 regresijskih testov, ki dokazujejo, da se nakupi v trgovini (RevenueCat) obnašajo popolnoma enako kot prej (posnetek odgovorov, posnet na `main` pred spremembo).
**Zakaj je pomembno:** prvi način, da nekdo PetPrep **podari** — babica, boter ali prijatelj družine lahko kupi izziv, ne da bi imel aplikacijo; prvi prihodek mimo trgovin z aplikacijami.
**Po neodvisnem pregledu (QA) še isti dan:** 7 popravkov, vsak z novim testom, ki je pred popravkom padel (10 testov) — najpomembnejši: vračilo bona se ne more več izgubiti, če Lemon Squeezy ne pošlje številke naročila; koda gre v Lemon Squeezy z ohranjenimi velikimi in malimi črkami; veljavnost 12 mesecev vedno teče od nakupa.
**Kako povedati:** 👩 »Izziv lahko podarite: kupite bon na petprep.si, natisnete ga in podarite. Starš ga unovči s svojim e-naslovom iz aplikacije.« *(načrt — ko je stran objavljena)* · 💼 »Neposredna prodaja prek spleta (Lemon Squeezy) poleg nakupa v aplikaciji; ista pravila vračil.« · 🛠 »Unovčitev: najprej preverjanje ključa brez učinka, potem račun, potem aktivacija — nikoli zunanji klic v transakciji baze; webhook s HMAC in idempotentnim dnevnikom.«
## 2026-11-11 — Povpraševanja partnerjev: strežnik je pripravljen (spletni obrazec sledi)

**Kaj:** strežnik zna sprejeti povpraševanje podjetja za sodelovanje (sponzorstvo serije, sponzorirane vsebine, zavarovalnica, imenik, zavetišče): shrani ga, Davidu pošlje kratko opozorilo v Discord (samo vrsta in povezava, brez imen in e-naslovov) in ga pokaže na seznamu v administraciji, ki ga vidi samo superadmin. Zaščita pred neželenimi vnosi: omejitev 5 povpraševanj na uro in skrito polje; stikalo v administraciji obrazec izklopi. Povpraševanja se po 12 mesecih izbrišejo, IP-ja ne hranimo. Samodejne e-pošte ni — David odgovori sam.
**Zakaj je pomembno:** partnerji lahko pišejo, ne da bi PetPrep zbiral več osebnih podatkov, kot jih potrebuje za odgovor. Obrazec na strani partnerjev je še *načrt* (spletni del M6-S03).
**Kako povedati:** 🤝 »Napišite nam, odgovorimo osebno.« · 💼 »Partnerski stik brez avtomatizacije, ki bi zbirala podatke.« (obrazec na strani še ni objavljen)

## 2026-11-11 — Naučen ukaz ne pada več (pri uporabnikih od 11. 11. 2026)

**Kaj:** David je opazil, da so ukazi njegovega psa vsako jutro padli s 100 % na 98 %. Vzrok je bilo pravilo »dan brez cele vaje = −2 % vsem ukazom« (tudi vaja, končana po 1. krogu, ne šteje kot dnevna vaja). Odločil je: **naučen ukaz (100 %, »naučeno«) ne pada, tudi če en dan ni vaje.** Ukazi, ki še niso naučeni, še vedno počasi pozabljajo (−2 % na dan brez vaje). 6 novih testov.
**Zakaj je pomembno:** otrok, ki je ukaz naučil do konca, ne sme vsak dan videti, da je nekaj izgubil — to je delovalo kot napaka in kazen za uspeh.
**Kako povedati:** 🧒 »Ko kuža ukaz zna, ga zna za vedno.« · 👩 »Kar se otrok enkrat do konca nauči s kužkom, ostane; vaja je potrebna za ukaze, ki jih še utrjuje.«

## 2026-11-11 — »Mešanček + izziv« in opomnik staršu 7. dan (pri uporabnikih od 11. 11. 2026)

**Kaj:** v novi aplikaciji lahko starš 12-tedenski izziv izbere tudi z mešančkom ali domačo mačko že ob ustvarjanju (ista cena 49,99 €; ljubljenček ob rojstvu počaka na nakup); izbirnik vseeno priporoča »Začnite brezplačno, izziv lahko dodate kadarkoli.« Ko je otrok za brezplačnega ljubljenčka v prvih 7 dneh skrbel vsaj 5 dni, dobijo starši eno obvestilo (brez imena otroka, nikoli ponoči) in kartico »Maja že 7 dni skrbi za kužka Pika. Je čas za pravi preizkus?«, ki vodi naravnost do nadgradnje. Stare aplikacije delujejo kot prej.
**Zakaj je pomembno:** opomnik pride takrat, ko otrok pokaže, da mu je mar — to je trenutek za ponudbo pravega preizkusa (načrt validacije §4.3). Koliko staršev se odzove, še ni izmerjeno.
**Kako povedati:** 👩 »Ko otrok res skrbi, vas opomnimo — enkrat, brez pritiska.« · 🧒 (otrok ne vidi nič, nobenih cen) · 💼 »Ponudba ob pravem trenutku: po 5 od 7 dni skrbi, ne po koledarju.«

## 2026-11-11 — Nadgradnja brezplačnega ljubljenčka v izziv je zgrajena (pri uporabnikih od 11. 11. 2026)

**Kaj:** starš lahko mešančka ali domačo mačko, za katerega otrok že skrbi, z gumbom »Začni 12-tedenski izziv z [ime]« nadgradi v 12-tedenski izziv z istim ljubljenčkom — 12 tednov, ocena in potrdilo štejejo od nakupa, starost ostane, dnevi prej so v zgodovini označeni »pred izzivom«; aplikacija pred nakupom strežniku pove, za katerega ljubljenčka kupuje, da se plačilo nikoli ne izgubi. *(Pri uporabnikih od 11. 11. 2026, deploy + OTA.)*
**Zakaj je pomembno:** otrok se naveže na svojega ljubljenčka; za izziv ni več treba začeti znova z drugim (načrt validacije V2).
**Kako povedati:** 👩 »Isti kuža ali muca, zdaj s 12-tedenskim programom in potrdilom.« · 🧒 »Izziv se je začel! Teden 1 od 12.« · 💼 »Pot od brezplačnega preizkusa do plačila brez novega začetka.«

## 2026-11-10 — Lijak: prve prave številke namesto predpostavk

**Kaj:** v administraciji je stran »Lijak«: koliko družin je po tednu registracije dodalo otroka, dobilo ljubljenčka, koliko otrok je bilo aktivnih 1. in 7. dan, koliko družin je plačalo, vztrajalo do 4. tedna in prišlo do certifikata. Hkrati je zapisan 8-tedenski načrt validacije (cilj: 100 plačljivih družin).
**Zakaj je pomembno:** CPA, konverzija in CAC v poslovnem modelu so bile predpostavke. Od zdaj ima vsak korak številko — brez analitičnega SDK, samo iz podatkov, ki jih igra že zapisuje.
**Kako povedati:** 💼 »Ne ugibamo: vsak korak od registracije do certifikata merimo sami, brez orodij tretjih strani v otroški aplikaciji.« · 🛠 »Ena bralna poizvedba po tedenskih kohortah, nič novega sledenja.«

## 2026-11-10 — Odločeno: brezplačnega ljubljenčka bo mogoče nadgraditi v 12-tedenski izziv *(načrt)*

**Kaj:** David je odločil, da bo starš lahko brezplačnega mešančka ali domačo mačko, za katerega otrok že skrbi, nadgradil v 12-tedenski izziv **z istim ljubljenčkom** — 49,99 €, isti izdelek v trgovinah, 12 tednov teče od nakupa, ime, videz, starost in naučeni ukazi ostanejo. Dnevi pred nakupom ostanejo vidni z oznako »pred izzivom«, a ne štejejo v oceno in potrdilo. Gradnja v dveh korakih: najprej nadgradnja obstoječega ljubljenčka (M6-U01), nato »mešanček + izziv« že ob ustvarjanju in en opomnik staršu 7. dan (M6-U02). Specifikacija (`FREE_PET_UPGRADE_SPEC.md`) je preverjena v kodi; **zgrajeno še ni nič.**
**Zakaj je pomembno:** do zdaj je bil brezplačni ljubljenček slepa ulica — za izziv je moral starš začeti znova z drugo, pasemsko živaljo, čeprav se je otrok na svojega ljubljenčka že navezal. Nadgradnja istega ljubljenčka je naravna točka, kjer brezplačna uporaba preide v plačano.
**Kako povedati** (navzven šele, ko bo funkcija v aplikaciji uporabnikov): 👩 »Izziv lahko začnete s kužkom ali muco, za katero otrok že skrbi — nič se ne začne znova.« · 🧒 »Izziv se je začel! Teden 1 od 12.« (otrok nikoli ne vidi cen) · 💼 »Brezplačni ljubljenček ni več slepa ulica: nadgradnja istega ljubljenčka je načrtovan vzvod konverzije, ura 12 tednov teče od nakupa.« · 🛠 »Ura izziva, ločena od rojstva: en stolpec brez polnjenja obstoječih, starost ostane na rojstvu.«

## 2026-11-09 — Vsak ljubljenček ima svoj časovni pas

**Kaj:** vsak ljubljenček ima lahko svoj časovni pas (privzeto je pas družine), zato lahko David v Lizboni skrbi za svojega psa po lizbonskem času, žena in otroka v Sloveniji pa svoje pse hranijo ob 19:00 po ljubljanskem času.
**Zakaj je pomembno:** en pas na družino ni ustrezal družinam, katerih člani so na različnih koncih; po menjavi pasu družine na Lizbono otroci v Ljubljani niso mogli nahraniti psov ob svoji večerji.
**Kako povedati:** 👩 »Na poti? Vsak kuža lahko živi po uri tistega, ki zanj skrbi.« · 🛠 »En stolpec (`pets.timezone`) in en pomočnik (`Pet::effectiveTimezone()`) za vsa pravila po uri.«

## 2026-11-08 — Muca brez odvečnega posnetka skoka

**Kaj:** strežnik za novo muco ne ustvari več posnetka skoka (`wand_pouncing`), ki ga preprosta igra s palico ne predvaja — vsak nov videz muce je zato ≈ 0,34 $ cenejši (7,40 → 7,06 $ po ceniku fal), obstoječi posnetki pa ostanejo.

## 2026-11-08 — Palica s peresom: ko se muca pritaji, spusti pero

**Kaj:** igro s palico smo naredili čisto preprosto — ko se muca pritaji (👀), otrok spusti pero in muca ga ujame ★; trije ulovi in igra je končana (~20–30 s), brez kazni za prezgodnji ali zamujen izpust.
**Zakaj je pomembno:** David je igro preizkusil na iPhonu in nihče ni dobil točke (pero je moralo popolnoma mirovati že pol sekunde po znaku, nato pa hitro, a ne prehitro stran); zdaj jo mlajši otrok razume v prvem poskusu, učna točka — muca mora lov končati z ulovom — pa ostane.
**Kako povedati:** 🧒 »Ko se muca pritaji, spusti pero — ujela ga bo!« · 👩 »Igra je kratka in jasna: otrok se nauči, da mora muca plen na koncu ujeti.« · 🛠 »Ko testiranje pokaže, da pravila nihče ne zna, pravilo poenostaviš — ne razlagaš ga.«

## 2026-11-08 — Časovni pas družine se da zamenjati (in aplikacija ga predlaga na potovanju)

**Kaj:** starš v Nadzoru zamenja časovni pas družine (z opozorilom, največ enkrat na dan, tudi med izzivom), pregled mu menjavo predlaga, ko je telefon v drugem pasu, ob tem pa smo popravili napako, zaradi katere bi menjava proti zahodu (npr. Ljubljana → Lizbona) sredi dneva izbrisala današnje korake.
**Kako povedati:** 👩 »Na dopustu v tujini kuža spi po vašem času, ne po domačem — en dotik v Nadzoru.«

## 2026-11-08 — Mladiček mora zjutraj takoj ven

**Kaj:** po noči (tihe ure) mora mladiček ven v 30 minutah — 5-mesečna Suki z nočjo do 7:00 mora ven najkasneje ob 7:30 (prej je aplikacija rekla »najkasneje ob 12:00«), otrok pa ob koncu noči dobi obvestilo »Dobro jutro! Kuža mora po noči čim prej ven.«

## 2026-11-05 — Čiščenje diska po deployu zdaj res briše stare slike

**Kaj:** samodejno čiščenje starih Docker slik ob deployu na produkciji ni odstranilo ničesar (disk je bil spet na 89 %), ker produkcijski Docker prenesene slike izpiše brez oznake (`ghcr.io/…:<none>`); zdaj jih briše po ID-ju slike, ohrani trenutno, prejšnjo in vse, kar teče, test pa preverja točno tak izpis kot na strežniku.

## 2026-11-05 — Pod imenom kužka piše, kako je in kaj rabi

**Kaj:** v glavi otroškega zaslona je pod imenom in pasmo zdaj ena kratka vrstica z ikono: »Spi«, »Lačen«, »Žejen«, »Utrujen — rabi sprehod« (muca: »Utrujena — rabi igro«), »Bolan«, »Igriv«, »Zadovoljen«; pri neredu »Luža na tleh — počisti«, pri ustavljeni igri »Igra ustavljena«. Ista vrstica je pri staršu na kartici v »Pregled družine« in na podrobnostih otroka. Prej je tam pisalo »Kupljen pri vzreditelju · datum« — to je zdaj v listu »O tvojem kužku« (tap na glavo).
**Zakaj je pomembno:** otrok ne rabi brati štirih merilnikov, da ve, kaj narediti; starš na prvi pogled vidi, kako je ljubljenček. Odloča samo stanje, ki ga izračuna strežnik — nobenih novih pravil (David 5. 11. 2026, možnost A).
**Kako povedati:** 🧒 »Pod imenom kužka ti piše, kaj rabi.« · 👩 »Na prvi pogled vidite, kako je ljubljenček — enako kot otrok.« · 🛠 »Ena čista funkcija nad strežnikovim stanjem, zaklepom in neredom; aplikacija ničesar ne preračunava.«

## 2026-11-04 — Po ponovnem zagonu strežnika igra ne obstane več za ves dan

**Kaj:** po ponovnem zagonu strežnika ob ~13:19 se igralna zanka (minutna obdelava vseh ljubljenčkov) ~9 ur ni izvajala — zagon je prekinil tekočo obdelavo, njena »zapora proti prekrivanju« pa je ostala in bi po privzetem veljala 24 ur. Kužki v tem času niso lačnili, ob 22:00 niso zaspali, pri staršu je ostal star »Nujno«. Ob 22:15 smo zaporo ročno pobrisali. Zdaj: (1) vsaka taka zapora poteče po nekaj minutah (minutna obdelava po 3 min), (2) razporejevalnik ob vsakem zagonu sam pobriše stare zapore, (3) če zanka stoji več kot 5 minut, dobi skrbnik eno sporočilo na Discord (samo število minut) in stran System health pokaže, kaj narediti.
**Zakaj je pomembno:** igra mora teči tudi, ko strežnik pade ali se znova zažene — in če ne teče, moramo to izvedeti v 5 minutah, ne naslednji dan od staršev.
**Kako povedati:** 🛠 »Zapora, ki naj prepreči dvojni zagon, je po ponovnem zagonu tiho ustavila igro za 9 ur. Popravek: kratek rok zapor, čiščenje ob zagonu in alarm, ki ni odvisen od same zanke.« · 💼 »Spremljamo srčni utrip igre vsako minuto; zastoj > 5 min sproži opozorilo.«

## 2026-11-04 — AI pregleda vsako sliko, preden iz nje nastane video

**Kaj:** na produkciji je imela slika kužka na novi postelji odvečno tačko pod posteljo in dve prosojni »duhovni« tački na tleh (ostanek prejšnje poze), 3-sekundni posnetek iz nje pa enako. Ponovno ustvarjanje je vrnilo isto sliko, ker je strežnik poslal popolnoma enake vhode (isto seme). Zdaj vsako novo ključno sliko, pozo, sliko s kupljeno stvarjo in sliko v katalogu pred posnetkom pregleda AI model (Gemini 2.5 Flash prek fal): ena žival, štiri tačke, nič prosojnega, stvar je tam. Slaba slika stvari se naredi znova z novim semenom (največ dvakrat); če še vedno ni dobra, se ne uporabi — stvar se pokaže brez posnetka — in admin dobi eno sporočilo. Slike ljubljenčka se prve dni samo ocenjujejo (»senca«), dokler ne vidimo, ali model presoja pravilno; nato tudi zanje velja isto. Vsak ročni »Regenerate« ima zdaj novo seme. Že narejene slike stvari se enkrat samodejno preverijo — tudi Davidova postelja se tako popravi sama.
**Številke:** pregled ene slike ≈ 0,001 $ (OpenRouter cena: 0,30 $ / 2,50 $ na milijon žetonov; fal-ov vzorec 0,0008 $), slika sama 0,15 $, posnetek iz nje 0,34–0,56 $ — preverjanje stane < 1 % tega, kar varuje.
**Zakaj je pomembno:** otrok nikoli ne sme videti psa s petimi tačkami; zdaj to ujamemo, preden plačamo posnetek, ne šele potem.
**Kako povedati:** 👩 »Vsako sliko vašega ljubljenčka pred uporabo pregleda še ena umetna inteligenca — kot lektor.« · 💼 samodejna kontrola kakovosti za ~0,1 % stroška medijev, brez ročnega pregledovanja. · 🛠 »Isti seed + isti prompt + isti input = ista slika; ›Regenerate‹ mora vedno spremeniti vsaj seed. In: preveri still, preden plačaš video iz njega.«

## 2026-11-04 — En pokvarjen kuža ne ustavi več vseh ostalih

**Kaj:** minutna obdelava zdaj vsakega ljubljenčka obdela posebej — če pri enem pride do napake, se razveljavi samo njegov korak, vsi ostali kužki pa normalno lačnijo, žejajo in se jim alarmi pravočasno spustijo; skrbnik dobi eno obvestilo na Discord na kužka na dan.
**Zakaj je pomembno:** napaka pri enem psu je 4. 11. najverjetneje za eno uro zamrznila alarm pri drugem (»Nujno« pri Suki) — igra mora biti pravična do vsakega otroka, ne glede na to, kaj se zgodi drugje.
**Kako povedati:** 🛠 »Ena slaba vrstica v bazi ne sme ustaviti igre tisočim drugim: vsak kuža v svoji transakciji, napaka se zabeleži in zanka gre naprej.«

## 2026-11-04 — »Nujno« pomeni: nekaj je treba narediti zdaj

**Kaj:** David je na pregledu družine pri Suki videl rdeče »Nujno« z razlogom »Kuža že več kot uro nima hrane, vode ali čistoče.«, čeprav je bilo vse počiščeno, nahranjeno in napojeno že uro prej (vse metrike zelene). Semafor je bral shranjeno raven alarma, ki se je spustila šele, ko so bile vse metrike nad 30 %. Zdaj strežnik »Nujno« zaradi alarma pokaže samo, dokler metrika **ta trenutek** kaže 0 % več kot 1 uro; zamujena rutina od prej danes ostane pod »Zamujeno«.
**Zakaj je pomembno:** starš mora rdečemu zaupati — če kaže »Nujno«, ko ni nič narobe, ga hitro začne ignorirati, tudi ko bo res nujno.
**Kako povedati:** 👩 »Rdeča pomeni: ukrepaj zdaj. Kar je otrok zamudil prej v dnevu, vidite pod ›Zamujeno‹.« · 🛠 »Semafor naj bere stanje, ne shranjenega zastavice — zastavica je le zgodovina, kdo jo je zadnji postavil.«

## 2026-11-04 — Šola: brez zavajajočega napisa »Tapni«

Na Davidov predlog smo iz šole odstranili napis »Tapni« pod gumbom, ker je otrok mislil, da mora tapniti takoj — zdaj mu pravi trenutek pokažeta samo utripajoči gumb in napis »Zdaj!«.

## 2026-11-04 — Kupljene stvari tudi v albumu (M6-W03)

**Kaj:** v albumu »Moj kuža« (in pri staršu v »Posnetkih«) ploščica »Spi« zdaj pokaže ljubljenčka na njegovi postelji, vsaka kupljena stvar pa ima svojo ploščico — prej je album kazal še star posnetek spanja na tleh.

## 2026-11-04 — Poln disk je ustavil produkcijo; zdaj se to ne more več zgoditi neopazno (D31)

**Kaj:** ponoči (~3.00–4.15) se je disk strežnika (38 GB) napolnil do 100 %, baza se je ustavila in aplikacija je kazala »Ni povezave«. Krivec: 20,5 GB starih slik izdaj — od hitrejšega deploya (D28) vsak deploy prenese novo sliko, stare pa nihče ni brisal. David je ročno počistil (48 %). Zdaj deploy sam obdrži samo trenutno in prejšnjo izdajo (za povrnitev), se ne začne, če ostane manj kot 5 GB prostega, in ob ≥ 80 % pride v Discord eno opozorilo na dan; disk je viden tudi v »Zdravju sistema«.
**Zakaj je pomembno:** izpad ni bil hrošč v igri, ampak gospodinjstvo strežnika — takšne stvari morajo biti avtomatske, preden pride beta.
**Isti dan še enkrat (11.00–12.35):** disk je napolnila spletna stran (vsak njen deploy ~2,85 GB, skoraj vsako uro). Zdaj deploy API-ja pobriše tudi stare slike spletne strani (starejše od 6 ur, nikoli trenutne, prejšnje ali tiste v uporabi), spletna stran pa dobi lastno čiščenje. Popoldne (pet-prep-website #234, D32) se spletna stran po Davidovi odločitvi (»načeloma ni treba deployat tako pogosto«) deploya samo še enkrat na dan ob 3.47 — merge požene le teste, vsak deploy pobriše stare slike in ne začne pri < 5 GB prostega; nova vsebina je na petprep.si do ~1 dan po merge-u.
**Kako povedati:** 🛠 »Digest-pulled Docker slike niso nikoli ›dangling‹ — `image prune -f` jih ne pobere. Pravilo: obdrži `:production` + `:previous` + kar teče, vse ostalo stran.« · 💼 en izpad ~1 h pred beto, vzrok odpravljen v istem dnevu, z opozorilom vnaprej.

## 2026-11-03 — Strežnik naredi vsebino kupljenih stvari: dizajni, slike v katalogu, ljubljenček s svojo posteljo (M6-W03, strežnik)

**Kaj:** vsaka stvar v »Željah« ima zdaj tri dizajne za kužka in tri za muco (npr. okrogla siva postelja, modra blazina, pletena košara) — 24 dizajnov. Za vsakega strežnik enkrat naredi sliko v katalogu (24 slik, skupaj 3,60 $). Ko starš kupi izbrani dizajn, strežnik iz ljubljenčkove trenutne slike naredi njegovo sliko z novo stvarjo in kratek video (spi na postelji, jé iz skled, se igra z igračo, poje priboljšek) — približno 0,49 $ na stvar, a samo prvič za isti videz pasme, barve in obdobja; vsak naslednji kupec istega dizajna stane 0 $. Ko ljubljenček zraste, dobi stvar novo vsebino za novo obdobje. Če AI kaj zavrne, strežnik sam poskusi drugače (največ dvakrat oz. z drugačnim opisom); če ne gre, se stvar pokaže brez posebnega videa — otrok nikoli ne obtiči na »Na poti«, skrbnik dobi eno obvestilo. Postelja, ki jo je David kupil pred dnevi, dobi svojo vsebino sama po namestitvi.
**Zakaj je pomembno:** nakup se zdaj res vidi v ljubljenčkovem vsakdanu, strošek pa je enkraten na videz in deljen med kupci — marža ostaja visoka tudi pri brezplačnem planu.
**Kako povedati:** 👩 »Otrok izbere videz, vi kupite točno tega — in ga vidi v ljubljenčkovem dnevu.« · 🧒 »Tvoja muca zdaj spi v košari, ki si jo izbral.« · 💼 AI vsebina stvari stane ≈ 0,49 $ enkrat na videz in dizajn, nato 0 $ (cena 5,99 €). · 🛠 lastna tabela, samopopravljanje brez ročnih korakov, vse prek proračunske varovalke.

## 2026-11-03 — Kupljene stvari se pokažejo v prizorih ljubljenčka (M6-W03, aplikacija)

**Kaj:** ko starš kupi posteljo, skledi, igračo ali priboljške in strežnik pripravi njihovo vsebino, jih otrok vidi v prizorih: ljubljenček spi na svoji postelji, po hranjenju ali vodi enkrat jé iz svojih skled, igra se s svojo igračo (z dvema igračama izmenično), gumb »Priboljšek« pa zavrti, kako poje priboljšek. Do takrat piše »Na poti …«, potem »Že ima«. Nova so tudi **videzi**: pri vsaki stvari otrok izbira med tremi slikami (npr. tremi posteljami), starš pa kupi točno izbranega.
**Zakaj je pomembno:** nakup ima zdaj viden smisel — otrok vidi, da ljubljenček nekaj potrebuje in da starš odloča; hkrati ostaja samo videz (nikoli vpliva na igro ali oceno).
**Kako povedati:** *starši* — »Otrok izbere videz, vi odločite; stvar se pokaže v ljubljenčkovem vsakdanu.« · *otroci* — »Tvoj kuža zdaj spi na postelji, ki si jo izbral.« · *investitorji* — prvi del trgovinice z vidnim učinkom; vsebina se ustvari enkrat na videz in se deli med kupci.

## 2026-11-02 — Igra s palico pri muci ne zapre več aplikacije

**Kaj:** David je na iPhonu (TestFlight) odprl igro »Palica s peresom« pri muci in aplikacija se je po približno sekundi zaprla. Vzrok je bil v eni vrstici risbe igralnega polja: barvo je izračunala funkcija, ki ne sme teči na grafični niti telefona — taka napaka zapre celo aplikacijo, ne le igre. Popravek je majhen (barve so izračunane vnaprej), dobi ga obstoječa gradnja s posodobitvijo prek zraka. Testi zdaj takšno napako odkrijejo pri vsaki igri, še preden pride na telefon.
**Zakaj je pomembno:** igre za muco so nova funkcija; zrušena aplikacija je najslabša izkušnja za otroka. Ugotovljeno in popravljeno isti dan.
- 👩 Starši / 🧒 otroci: igra s palico pri muci spet deluje (po naslednji posodobitvi aplikacije).
- 🛠 Tehnično: Reanimated / worklets — klic ne-worklet funkcije iz `useDerivedValue` je v release gradnji usoden (fatal), napake ne ujame noben error boundary; Jest mock zdaj preveri `__closure` vsakega UI workleta.

## 2026-11-02 — Igre in šola se popravijo same

**Kaj:** pri enem kužku je AI 7-krat zapored zavrnil isto sliko (»prazna soba, kuža je odšel«), zato igra z žogo 4 dni ni bila na voljo. Strežnik zdaj tak primer popravi sam: sliko opiše drugače, po zavrnitvi poskusi z drugo različico (nikoli ista zahteva), in če res ne gre, igro odpre v preprostem načinu (klasična zanka, žoga odleti in se vrne). Ko so posnetki pozneje narejeni, se polna igra vrne sama.
**Zakaj je pomembno:** otrok nikoli ne obtiči pred zaklenjeno igro; skrbniku ni treba ročno klikati pri tisočih kužkih (David 2. 11. 2026, možnost B). Poraba AI ostane pod istimi omejitvami.
- 👩 Starši / 🧒 otroci: igra in šola sta vedno na voljo — v najslabšem primeru v preprostejši obliki, ki se sama izboljša.
- 💼 Investitorji: samozdravilni medijski cevovod — skaliranje brez ročnega dela na izdelek.
- 🛠 Tehnično: vrsta napake fal se shrani; različice poziva; »preprost način« na strežniku (`phase_groups` brez skupine) uporabi način aplikacije, ki že obstaja — brez nove različice aplikacije.

## 2026-11-02 — Skupni telefon: obvestila samo za kužka, ki je odprt

**Kaj:** starš, ki na enem telefonu igra kot več otrok (»Igraj kot«), je dobival otroška obvestila (»kuža je naredil nered«, lačen, ven …) za vse kužke, ki so se kdaj igrali na tem telefonu — tap pa je odprl kužka, ki je bil ravno odprt, torej pogosto napačnega. David je odločil: telefon sledi kužku, ki je bil na njem nazadnje odprt; starševska obvestila pa gredo še naprej za vse kužke.
**Zakaj je pomembno:** obvestilo vedno vodi do pravega kužka; manj zmede in odvečnih obvestil v družinah z enim telefonom.
- 👩 Starši: na skupnem telefonu otroška obvestila samo za kužka, ki je odprt; vaša nujna obvestila (alarm, bolezen …) za vse.
- 🛠 Samo strežnik (časovni žig zadnje otroške registracije naprave, filter ob pošiljanju) — brez nove različice aplikacije, deluje tudi na starih gradnjah.

## 2026-10-31 — Nadgradnja strežnika na Laravel 12 (pripravljena)

**Kaj:** David je odobril nadgradnjo ogrodja strežnika z Laravel 11 na Laravel 12. Laravel 11 ne dobiva več varnostnih popravkov; GitHub je opozarjal na 5 znanih ranljivosti v ogrodju in knjižnici za Markdown, ki so popravljene samo v novi različici. Pripravljeno je vse razen datoteke z zaklenjenimi različicami paketov (`composer.lock`) — to David ustvari na svojem računalniku, ker oblačno okolje ne doseže repozitorija paketov. Med pregledom je Claude zaprl še eno nepotrebno pot za datoteke (`/storage/…`), ki je ni nič uporabljalo, in testna orodja (Pest) umaknil iz produkcijske slike.
**Zakaj je pomembno:** varnost — podpisane povezave do videov in slik ljubljenčkov so jedro aplikacije; ostanemo na podprti različici z rednimi varnostnimi popravki. Za uporabnike se nič ne spremeni.
- 👩 Starši: strežnik ostaja na podprti, varnostno posodobljeni različici ogrodja.
- 💼 Investitorji: tehnični dolg iz revizije (M0-07) se zapira; brez spremembe funkcij in brez izpada.
- 🛠 Nadgradnja ogrodja brez spremembe kode aplikacije: Filament 3 ostane (podpira Laravel 12), lock se razreši za produkcijski PHP 8.3 (`config.platform.php`), celoten nabor testov teče v CI.

## 2026-10-31 — »Zdaj!« v vsaki vaji šole

**Kaj:** David je v angleški vaji videl namig »Now!« ob trenutku, ko kuža uboga, in mu je bil všeč; v poznejši slovenski vaji »Zdaj!« ni bilo in je tapnil prezgodaj. Mislil je, da gre za jezik, a vzrok je bil napredek: namig je bil le za začetnike (pod 50 % napredka ukaza), »Sedi« pa je vmes to mejo presegel. Na Davidovo željo se »Zdaj!« zdaj pokaže v vsaki vaji, pri vsakem napredku; prav tako je namig »Tapni« ves čas na žetonu (tudi po tapu; skrit le, ko piše »Počakaj«). Test zdaj preveri, da ima vsak jezik (tudi prihodnji) te napise.
**Zakaj je pomembno:** otrok vedno ve, kdaj je pravi trenutek za pohvalo — tudi ko ukaz že dobro zna. Pravila točkovanja ostanejo enaka; gre na telefone brez nove gradnje (OTA).
- 👩 Starši: namig »Zdaj!« je vedno tam, v vseh jezikih aplikacije.
- 🛠 Iz telefonskega testa do popravka isti dan: vzrok ni bil prevod, temveč meja napredka — odstranjena, z avtomatskim preverjanjem vseh jezikov.

## 2026-10-31 — »Obroki danes« spet tik nad gumbi

**Kaj:** David je želel vrstico z današnjimi obroki (»7–9 ✓ · 13–15 ✓ · 19–21«) nazaj tam, kjer je bila: »vse kar narediš je samo da Meals today prestaviš dol. to je to«. Zdaj je spet tik nad gumbi Hrani / Voda / Pelji ven / Sprehod / Očisti, ne več med sporočili na vrhu.
**Zakaj je pomembno:** otrok vidi, kdaj je čas za hrano, prav ob gumbu »Hrani« — in vrstica ostane vidna tudi, ko sporočila na vrhu skrije.
**Številke:** ista kartica in vsebina; 0 sprememb strežnika; samo JS — gre z OTA na isto gradnjo.
- 🧒 »Kdaj je kuža lačen? Poglej tik nad gumbom Hrani.«
- 🛠 Kartica ni več del zgornjega stolpca; stolpec se konča nad njo (izmerjena višina).

## 2026-10-31 — Priboljšek lahko otrok tapne ali povleče do psa (in dobi namig »Tapni«)

**Kaj:** David je na telefonu preizkusil šolo: brisanje luže s krpo mu je bilo všeč (»wipe je top«), prav tako priboljšek, ki odleti do psa. Priboljšek pa je poskusil **povleči** do psa — ni vedel, da ga je treba tapniti: »nisem vedel da tapneš na njega, mogoče bi lahko tak diskreten namig bil tap«. Zdaj žeton sprejme oboje: šteje trenutek dotika (kot doslej), vlečenje pa priboljšek samo premakne s prstom in ob spustu odleti do psa. Začetniki (ukaz naučen manj kot 50 %) vidijo na žetonu majhen prst, ki poskakuje, in napis »Tapni«, dokler prvič ne tapnejo.
**Zakaj je pomembno:** otrok naredi tisto, kar se mu zdi naravno — in igra mora to sprejeti, ne pa ga kaznovati z »Zamujeno«. Ker šteje dotik, vlečenje ne doda zamika: pravilo »pohvali takoj, ko uboga« ostane enako pošteno za počasnejše prste.
**Številke:** 0 sprememb pravil strežnika in podatkov; vlečenje se začne po 8 točkah premika; en tap na ukaz; 9 novih testov; samo JS — gre z OTA na isto gradnjo.
- 📣 »Ustanovitelj je priboljšek vlekel do psa namesto tapnil. Zdaj gre oboje — in začetnik dobi drobcen namig ›Tapni‹.«
- 👩 Starši: otrok se ne more zmotiti s kretnjo — šteje, kdaj se dotakne priboljška, ne kako.
- 🧒 »Ko kuža uboga, tapni priboljšek — ali ga povleci do kužka!«
- 🛠 `TokenDrag` prevzame dotik šele po 8 pt (responder capture), `Pressable` je že štel `onPressIn`; vlečenje nikoli ne kliče `game.praise`.

## 2026-10-31 — Igra z žogo: video je prekril vse, zdaj ima vsaka igra vedno izhod

**Kaj:** David je na iPhonu (nova gradnja v TestFlightu) odprl igro z žogo: kuža se je lepo predvajal čez cel zaslon, vse ostalo pa je izginilo — ni bilo žoge, gumba »Pokliči!«, zgornje vrstice ne × in iz igre ni bilo mogoče ven. Vzrok je bil v tem, kako nova arhitektura React Native razvrsti plasti: video je imel znotraj svoje plasti višjo »številko nadstropja« (`zIndex`) in jo je sistem primerjal z gumbi igre, zato je video pristal na vrhu. Enako bi se zgodilo v šoli, pri palici in pri crkljanju. Popravek: vsaka plast igre je zdaj svoje zaprto »nadstropje« (video vedno spodaj), vsaka igra ima vedno viden ×, Androidov »nazaj« jo zapre, če se igra v 15 s ne pripravi ali se zlomi, pa se pokaže »Igra se ne odziva.« z gumbom »Nazaj«. Pri neredu, ki ga je treba počistiti, izhod čiščenje nadaljuje na preprostem zaslonu (pravilo ostane, otrok ni ujet). Popravek pride na telefone s posodobitvijo (OTA), brez nove gradnje.
**Zakaj je pomembno:** otrok nikoli ne sme ostati ujet v zaslonu brez izhoda — to je osnovno pravilo prijazne aplikacije za otroke. Napako je ujel prvi test na pravem telefonu, zato zdaj test v Jestu posnema pravila risanja na telefonu in bi to napako ujel že pred gradnjo.
**Številke:** 6 vrst iger z istim izhodom (žoga, šola, palica, crkljanje, čiščenje, nega); izhod v sili po 15 s, skrit × se vrne najpozneje po 20 s; 0 sprememb nativne kode (prstni odtis gradnje enak).
- 📣 »Prvi test na pravem telefonu je našel napako, ki je noben test na računalniku ni videl. Popravljeno isti dan — brez nove različice v trgovini.«
- 👩 Starši: v vsaki igri je × vedno viden; če se igra zatakne, otrok dobi gumb »Nazaj«.
- 🧒 »Če igra ne dela, pritisni ×.«
- 🛠 Fabric dvigne otroke pogleda brez lastnega konteksta nalaganja v najbližji kontekst in jih razvrsti po `zIndex` — `zIndex: 2` globoko v video odru je premagal celoten HUD. Jest zdaj posnema ta pravila (`fabricPaintOrder`).
## 2026-10-31 — Šola, ki jo otrok razume v prvem poskusu: pravilo ves čas na zaslonu in »Zdaj!« za začetnike

**Kaj:** David je novo šolo preizkusil na telefonu (TestFlight, angleško, mladiček doberman, ukaz »Pridi«) in ni vedel, kaj mora delati: »ne vem kaj moram delat … naj navodila skos kaže … pes kr nekaj dela«. Posnetek zaslona je pokazal pet stvari: pravilo je bilo odrezano (»…«) in je takoj izginilo; ko je kuža prišel bližje, ga nič ni opozorilo, da je zdaj trenutek za ♥ (»Zamujeno«); majhne rumene ikone 👃 ni prebral; v premoru je tapnil najbolj opazen gumb »Končaj«, misleč, da nadaljuje; na koncu je pisalo »poskusi jutri« z eno zvezdico, čeprav je imel še 4 vaje. Isti dan popravljeno: pravilo je zdaj trak, ki ostane ves čas vaje (»Ko kuža uboga → pritisni ♥. Če ne uboga → počakaj.«); dokler kuža ukaza ne zna do polovice, gumb v pravem trenutku zasveti in pokaže »Zdaj!«; ko kuža ne uboga, piše »Ne uboga — ne pohvali, počakaj.« in kaj kuža počne, gumb pa potemni; v premoru je glavni gumb »Nadaljuj« z odštevanjem, »Končaj« je majhen; rezultat je prijazen (»Bravo!« / »Dober začetek!« / »Vaja dela mojstra«), pove, koliko vaj je danes še, pravilno čakanje pokaže kot zeleno kljukico in da en namig.
**Zakaj je pomembno:** učna točka šole — *pohvali takoj, ko uboga, sicer počakaj* — mora biti jasna v prvem poskusu, sicer otrok odneha. Namig »Zdaj!« pomaga samo začetnikom (do 50 % napredka), da se veščina še vedno nauči. Pravila strežnika (časi, okno pohvale 1,5 s, točkovanje) so ostala enaka, sprememba gre na telefone brez nove gradnje (posodobitev OTA).
**Številke:** 5 težav z enega testa → 5 popravkov v enem dnevu; namig do 50 % napredka ukaza; odštevanje ≤ 3 s, nikoli dlje od premora strežnika (2,5 s); 20 novih testov; 0 novih nativnih knjižnic.
- 📣 »Prvi test na telefonu: ustanovitelj ni vedel, kaj narediti. Še isti dan: pravilo ves čas na zaslonu in »Zdaj!«, ko kuža uboga.« (zgodba o hitrem učenju iz testa)
- 👩 Starši: otrok vedno vidi pravilo; začetniki dobijo namig, ki izgine, ko kuža ukaz napol zna; rezultat nikoli ne graja in pove, koliko vaj je še danes.
- 🧒 »Ko kuža uboga, pritisni ♥. Če ne uboga, počakaj — tudi to je zvezdica!«
- 💼 Hiter cikel test → popravek (isti dan, posodobitev brez trgovine) pri ključni učni zanki izdelka.
- 🛠 Samo prikaz: čisti pomočniki (`praiseHintOn`, `tokenWaiting`, `breakCountdown`, `resultHeadline`) nad istim urnikom strežnika; `GameLine` se zdaj prelomi namesto »…« v vseh igrah.

## 2026-10-31 — »Kaj lahko jedo psi?« — baza znanja z viri za vsako živilo

**Kaj:** David je na Instagramu videl priljubljeno objavo »These Foods Can Kill Your Dog« in rekel: to damo v PetPrep, v aplikacijo in na spletno stran, za vse živali. V enem dopoldnevu je nastala baza znanja: za psa 55 in za mačko 44 živil, vsako s stopnjo nevarnosti, razlogom, znaki, kaj storiti, razlago za otroke in viri (ASPCA, Merck Veterinary Manual, FDA, VCA, Cornell, Blue Cross, Cats Protection …) z dobesednimi citati; vsako je neodvisno preveril drugi AI agent. Na petprep.si dobi vsako živilo svojo stran (EN + SL), nočno opravilo pa vsak večer doda 10 novih, dokler seznam (~180 živil na vrsto) ni prazen.
**Zakaj je pomembno:** objava, ki je navdihnila idejo, ima napake (mandlji, mleko in čili pod »lahko ubije psa«). PetPrep vsako živilo razvrsti po dejanski nevarnosti z virom — natančnost je naša razlika in hkrati to, kar iskalniki in AI asistenti (ChatGPT, Google AI Overviews) radi citirajo. Za mačke smo našli, da ksilitol in makadamija nista opisana kot strupena (Merck) — stopnje so vedno po vrsti.
**Številke:** 99 strani živil × 2 jezika v prvem valu, 139 virov, 4 pisci + 2 neodvisna preverjevalca, 10 živil na noč naprej.
- 📣 »Mandlji psa ne ubijejo, grozdje pa lahko. Na petprep.si za vsako živilo: kako nevarno je, zakaj in kaj storiti — z viri.«
- 👩 Starši: ena stran za vsako »Ali lahko pes je …?«, z znaki in jasnim »pokličite veterinarja«; razlaga za otroke na vsaki strani.
- 🧒 »Grozdje je za ljudi, ne za kužke. Raje mu daj pasji priboljšek!«
- 💼 Vsebinski motor za SEO/GEO, ki raste sam (nočna avtomatika), s preverjanjem kakovosti, kot ga imajo zanimivosti pasem.
- 🛠 Vsebina v gitu (`docs/research/care/`), izvoz `care-knowledge.json`, spletna stran jo vsako uro prevzame (`care-sync.yml`); objavi se samo jezik, katerega `verified_hash` ustreza besedilu.

## 2026-10-31 — Palica s peresom kot pravi lov, crkljanje po pravilu 3 sekund, nega čez cel zaslon

**Kaj:** v aplikaciji so zgrajene še zadnje tri igre novega igralnega sloja (GAMES_SPEC fazi 2 in 4; potrebujejo novo gradnjo v trgovini). **Palica s peresom (muca):** testerji so se pritoževali, da igra ni zabavna, da traja minuto, da je besedilo pod palcem, da pravila niso jasna in da hitro metanje peresa iz zaslona zmaga. Zdaj je en lov ~25 s: muca čez cel zaslon (zalezovanje → pritajena zanka → skok → ulov, vsi posnetki naloženi pred začetkom), pero sledi prstu malo nad njim (palec ga ne prekrije) in svetlo igralno polje; pred skokom nad muco utripajo očke 👀 z obročem odštevanja, ki se obarva jantarno, če se pero v zadnji sekundi premakne; ★ za vsak izmik in ★, ko otrok muco pusti ujeti pero; besedilo samo zgoraj, vsaj 2 s; na koncu zvezdice strežnika in en namig. Poteg iz zaslona je en premik izven polja (prej se je dolg poteg razdelil in prvi kos je štel). **Crkljanje (pes in muca):** tri srca po ~3 s počasnega božanja, vmes premor, ko ljubljenček »prosi za več« (💗 »Še!«); prehitro božanje → 🐢. **Česanje, menjava peska, nega pasme in praskalnik** tečejo čez cel zaslon z istimi pravili.
**Zakaj je pomembno:** igra s palico zdaj nagrajuje to, kar uči (opazuj mačko: ko se pritaji, plen obmiruje; na koncu jo pusti, da ujame), in ne več mahanja; crkljanje uči varno božanje psa (»pravilo 3 sekund«). Vse to stane 0 $ (brez novih AI posnetkov), stare gradnje aplikacije ostanejo pri starih igrah in se ne sesujejo.
**Številke:** lov ~23–29 s (prej 60 s), 3 skoki + ulov = 4 zvezdice, šteje pri 2; vsi časi iz seje strežnika (👀 1,5 s pred skokom, zadnja 1 s brez premika, izmik 150–1500 ms, ≤ 4000 pt/s, ≥ 40 pt); zrcalo ocene strežnika v aplikaciji s istimi testnimi primeri (počasno enakomerno premikanje: 0 od 200 lovov uspešnih, pošten otrok: 100 od 100 z vsemi 4 zvezdicami); crkljanje 3 × 3 s + premor 1 s (~12–20 s); 4 novi lastni zvoki (< 28 kB); 53 novih testov.
- 📣 »Muca se pritaji — ti pero umiriš. Skoči — ti ga umakneš. Na koncu ga ujame. Kot pravi lov.« (z novo različico aplikacije)
- 👩 Starši: ob neuspehu en namig in takoj nov poskus, brez kazni; crkljanje uči »boži 3 sekunde, nato počakaj, ali želi še« (Humane Society of Huron Valley); zvoke in vibracijo izklopite pri otroku.
- 🧒 »Ko vidiš 👀, ustavi pero!« · »Boži počasi, 3 sekunde — potem počakaj.«
- 🛠 Aplikacija pošlje `rules: 2`, prebere vse čase iz seje (brez njih seja ni igrljiva — pravila nikoli ne ugiba), vsak premik nosi `in_zone` / `speed_ok`; strežnik ostane razsodnik.

## 2026-10-31 — Šola, kot jo vidi otrok: kuža čez cel zaslon, en priboljšek, nobenega »previjanja traku«

**Kaj:** šola za kužke je v aplikaciji prenovljena na novem igralnem sloju (GAMES_SPEC faza 3; potrebuje novo gradnjo v trgovini). David je 30. 10. na telefonu videl: majhno kartico s psom, en sam velik gumb »Pohvali«, besedilo, ki se je menjalo vsako sekundo, psa, ki je skakal med pozami, droben oblaček »Sedi!« in »vstajanje« iz obrnjenega posnetka, ki je bilo videti kot previjanje traku. Zdaj: kuža je čez cel zaslon (vsi trije posnetki ukaza naloženi vnaprej, nikoli rez sredi posnetka), ukaz je velik čip z zvokom, otrok ima en velik žeton — **priboljšek, če je družina kupila priboljške, sicer »Pohvali« ♥** —, zgoraj je največ ena kratka vrstica, ki ostane vsaj 2 sekundi, odziv je velik ✓ »Bravo!« ali mehak jantarni ✗, kuža pa se v stojo vrne pod tem odzivom (obrnjenega posnetka ni več). Vaja ima 2 kroga po 3 ukaze; po 1. krogu lahko otrok konča (napredek šteje, dnevna vaja samo cela). Na koncu vidi vseh 6 izidov po krogih z zvezdicami.
**Zakaj je pomembno:** učna točka šole — *pohvali takoj, ko uboga* — se vidi samo, če otrok jasno vidi psa in trenutek, ko uboga. Rez pod odzivom stane 0 $ (brez novih AI posnetkov); stare gradnje aplikacije ostanejo pri stari šoli in se ne sesujejo.
**Številke:** 2 × 3 ukaze, premor 2,5 s, odziv z zatemnitvijo 1,2 s, okno pohvale 1,5 s (nespremenjeno), vrstica ≥ 2 s in ≤ 32 znakov, 2 nova lastna zvoka (< 16 kB), 0 novih AI posnetkov; 38 novih testov.
- 📣 »Kuža čez cel zaslon, ti mu daš priboljšek, ko res uboga — ne prej, ne pozneje.« (z novo različico aplikacije)
- 👩 Starši: šola je krajša na krog (~20–30 s), po prvem krogu lahko otrok neha brez kazni; priboljšek je samo videz — šola ne porabi kupljenih priboljškov; zvoke in vibracijo izklopite pri otroku (»Zvoki in vibracija v igrah«).
- 🧒 »Ko kuža sede, tapni kost! Če ne uboga, počakaj — tudi to je zvezdica.«
- 🛠 Strežnik pošlje urnik (`rules: 2`), aplikacija ga predvaja na štirih predvajalnikih brez reza sredi posnetka; neizogiben rez se zgodi samo pod ≥ 85 % zatemnitvijo prekrivnega odziva.

## 2026-10-31 — Palica s peresom: ko se muca pritaji, pero res miruje (tudi počasno »mahanje« ne prinese nič)

**Kaj:** David je odločil **strogo pravilo mirovanja** za novo igro s palico (v2): znak 👀 se pokaže **1,5 s** pred vsakim skokom muce, v **zadnji sekundi** pred skokom pa mora pero popolnoma mirovati. Prej je bil znak 0,9 s pred skokom in v zadnjih 0,8 s je bil dovoljen en premik. Samo nastavitev na strežniku (`config/wand.php`), brez nove kode.
**Zakaj je pomembno:** simulacija QA je pokazala luknjo — otrok, ki pero **enakomerno počasi premika ves čas** (poteg vsakih ~1 s) in se na muco sploh ne odziva, je pri starem pravilu dobil zvezdice v **~90 % lovov**. Po novem: tak »avtopilot« dobi zvezdice v **≈ 0 %** lovov (test: 0 od 200), pošten otrok, ki opazi znak in potezo ustavi v ~0,3–0,45 s, pa dobi **vse 4 zvezdice** (test: 100 od 100; simulacija QA ~98–100 %). Igra torej res nagrajuje to, kar uči: opazuj mačko.
**Kako povedati:** 🧒 *načrt (aplikacija v2 še v gradnji):* »Ko vidiš 👀, ustavi pero — muca se pripravlja na skok!« · 👩 »Igra ne nagrajuje mahanja, ampak opazovanje: ko se mačka pritaji, plen obmiruje — tako se z mačko igramo tudi doma.« · 🛠 »Pravilo je v urniku vsake seje (znak = skok − 1500 ms, okno 1000 ms, 0 premikov), zato ga lahko spremenimo brez nove aplikacije; testi s 200 naključnimi lovi preverijo, da počasno mahanje pade in pošten igralec uspe.«

---

## 2026-10-30 — Palica s peresom in šola: nova pravila na strežniku (hitro metanje peresa ne prinese nič)

**Kaj:** strežniški del faz 2–4 nove igre (GAMES_SPEC, pravila potrdil David 30. 10.). **Palica s peresom (muca):** namesto minute en **lov ~25 s** s tremi skoki in ulovom, točkovan v **zvezdicah** — izmik šteje samo, če otrok pero **umiri, ko se muca pritaji**, in ga **potegne stran 0,15–1,5 s po skoku**; ulov šteje, če muco pusti, da ujame. Igra šteje pri 2 od 4 zvezdic. **Šola (pes):** vaja = **2 kroga po 3 ukaze** s premorom, brez »previjanja nazaj« (rez skrije prekrivni odziv 1,2 s), otrok lahko **konča po prvem krogu** (napredek šteje, dnevna rutina samo cela vaja). Namesto »Pohvali« bo **priboljšek** — samo če ga je družina kupila v »Željah«, in šola ga ne porabi. Brezplačno (ffmpeg, 0 $) strežnik naredi še zanko pritajene muce. **Aplikacija za nova pravila je še *načrt*** — stare različice aplikacije ostanejo pri starih pravilih, nič se ne pokvari.
**Zakaj je pomembno:** testerji so pri palici našli napako — **z metanjem peresa celo minuto si dobil boljši rezultat** kot z dobro igro. Novo pravilo nagrajuje odziv na viden znak (mačka se pritaji → miruj; skoči → umakni), ne števila potegov: test dokazuje, da neprekinjeno hitro metanje prinese **0 zvezdic**, pošten igralec pa vse 4 (počasno neprekinjeno premikanje je takrat še večinoma štelo — strožje pravilo je David odločil 31. 10., vnos zgoraj). Igre so krajše (~25 s namesto 60 s; vaja šole ~35–64 s), en zgrešen skok ne podre več cele igre.
**Kako povedati:** 🧒 *načrt:* »Ko se muca pritaji, pero miruje. Ko skoči — hitro stran! Na koncu jo pusti, da ujame.« · 👩 »Igra uči, kako se z mačko res igramo: plen beži stran, na koncu ga muca ujame — sicer je razočarana (Ontario SPCA).« · 🛠 »Pravila so različičena: aplikacija ob začetku pošlje `rules: 2`, strežnik shrani različico v sejo; stare gradnje dobijo v1 bajt za bajtom.« · 💼 »Popravek goljufanja in krajše igre brez enega dodatnega evra za AI.«

---

## 2026-10-30 — Kakec z vrečko, luža s krpo: čiščenje postane igra

**Kaj:** GAMES_SPEC faza 1, del 2. Neredi imajo nove, jasne risbe po CGP v2 (David je 30. 10. izbral skico A): kakec je mehak trinadstropni rjav zavoj brez obraza (1–3 kosi, za isti nered vedno enako), luža je plitva rumena luža z robom, odsevom in kapljico, pregrizen copat ima 3 kosmiče, mačje grudice so svetle in zaobljene. Risbe zamenjajo »krogce in tulce« povsod — na glavnem zaslonu, v stari igri tapkanja in pri mačjem pesku (pridejo z OTA). Na novi gradnji (isti igralni sloj kot nova žoga) je čiščenje prava igra: **vrečko** povlečeš čez kakec (stisne se vanjo, vrečka se zaveže in odleti v koš), **lužo** obrišeš s krpo kot strgalno srečko do ~90 % (skrči se in posuši), **copat** in kosmiče povlečeš v škatlo in kužku daš **igračo za grizenje**, pri muci **lopatko** povlečeš skozi pesek, grudice se primejo, stresi jih navzgor v vrečko in pesek se zgladi. Ob prvem čiščenju vrste se enkrat pokaže učni namig.
**Zakaj je pomembno:** David je na telefonu videl nejasne ikone (»krogeci in tulci za iztrebke«). Zdaj otrok ne tapka abstraktnih pik, ampak naredi to, kar bo naredil s pravim psom: pobere z vrečko in mirno pobriše. Namig »Ne kregaj ga — pelji ga pogosteje ven.« ima vir (VCA Animal Hospitals: mladička ne kaznujemo, počistimo mirno in ga bolj pazimo).
**Številke:** 4 vrste čiščenja (vrečka, krpa, škatla + igrača, lopatka) · 0 novih AI posnetkov · 0 sprememb na strežniku (en klic na koncu, kot doslej) · 2 učna namiga, vsak enkrat na telefon · 30 testov Jest za logiko in igre.
**Kako povedati:** 📣 »Na sprehodu vedno pobereš z vrečko — v PetPrep tudi.« · 👩 »Čiščenje uči prave navade: vrečka za kakec, mirno brisanje luže, igrača namesto copata. Brez kazni, brez rdečih barv.« · 🧒 »Povleci vrečko čez kakec — hop v koš! Lužo obriši, da se posuši.« · 🛠 »Iste svg risbe v starih in novih gradnjah, igre za zastavico zmožnosti; luža je Skia plast z `clear` potezami (strgalna srečka), zadetki so worklet funkcije na UI niti.« *(Na telefonu še ni preverjeno — pride z novo gradnjo v trgovini.)*

---

## 2026-10-30 — Žoga, ki ji kuža res sledi: nov igralni sloj

**Kaj:** zgrajen je nativni igralni sloj aplikacije (GAMES_SPEC faza 1, del 1) in na njem nova igra z žogo. Kuža je čez cel zaslon; vsi posnetki žoge se naložijo ob odprtju igre in se menjajo samo na koncu posnetka ali ob enaki pozi (nič več »skakanja« med posnetki, ki ga je David videl na telefonu). Žoga je narisana v 2,5D (60 sličic na sekundo na UI niti): otrok jo povleče in spusti, žoga leti v loku, se odbije in odkotali **na stran, kamor steče kuža**; otrok kužka **pokliče** (»Pokliči!«) in na koncu **ujame** žogo, ki se prikotali nazaj (★). 3 meti na krog, »Še en krog«. Kratki zvoki (5 lastnih, sintetiziranih iz matematičnih formul, vsak < 30 kB) in vibracija samo ob uspehu; starš jih izklopi s stikalom »Zvoki in vibracija v igrah«. Stare gradnje aplikacije ostanejo pri stari žogi.
**Zakaj je pomembno:** David je 30. 10. na telefonu videl majhno statično žogo, ki se ni ujemala z videom, in kužka, ki je skakal med posnetki. Zdaj je otrok aktiven ves met (vrže → pokliče → ujame), kar je bliže pravemu prinašanju (pes pride, ko ga pokličeš). Isti sloj bodo uporabljali čiščenje, palica s peresom in šola (naslednje faze).
**Številke:** 4 nove nativne knjižnice (potrebna nova gradnja v trgovini) · 0 novih AI posnetkov · 5 zvokov, skupaj ~74 kB · krog ~25–30 s.
**Kako povedati:** 📣 »Žoga zdaj leti tja, kamor teče kuža — in ko ga pokličeš, ti jo prinese.« · 👩 »Igra brez kazni: zgrešena žoga samo obstane. Zvoke in vibracijo lahko izklopite; telefonov tihi način je upoštevan, mikrofona aplikacija ne uporablja.« · 🧒 »Vrzi, pokliči, ujemi — za vsako ujeto žogo zvezdica!« · 🛠 »Video ostane AI, igra je nativni sloj: Skia + Reanimated worklets, expo-video predvajalniki, prednaloženi enkrat, čista logika verige posnetkov (nikoli rez sredi posnetka, preliv le iz zanke) s testi.« *(Še ni preverjeno na telefonu.)*

---

## 2026-10-30 — Žoga ve, kam je kuža stekel (in to brez novih AI posnetkov)

**Kaj:** prvi strežniški del nove igre z žogo (GAMES_SPEC faza 1). Strežnik iz obstoječega posnetka »kuža čaka« brezplačno (ffmpeg na našem strežniku) naredi brezšivno zanko — kuža poskakuje na mestu brez skoka ob ponovitvi — in iz posnetka »kuža steče za žogo« izmeri, na katero stran kuža zbeži iz slike (levo, desno, nejasno = sredina), da bo žoga v igri odletela tja, kamor teče kuža. Če meritev ne ugane, jo superadmin z enim klikom popravi. Dodano je tudi stikalo staršev **»Zvoki in vibracija v igrah«** (privzeto vklopljeno, David 30. 10.) — zaenkrat samo na strežniku. **Nova igra v aplikaciji je še *načrt*** (gradi se vzporedno).
**Zakaj je pomembno:** Davidov test je pokazal, da žoga leti »gor in nazaj«, kuža pa steče na stran — igra ni ustrezala videu. Popravek stane **0 $** na videz (brez novih generacij), skupni videz se izmeri enkrat za vse ljubljenčke, manjkajoča meritev igre nikoli ne zaklene.
**Kako povedati:** 🛠 »Stran izhoda izmerimo iz razlike med zadnjo sličico (prazna soba) in sličicami, kjer je pes še viden — 64 × 64 sivih sličic, en klic ffmpeg.« · 💼 »Igre postajajo interaktivne brez dodatnih AI stroškov na družino.« · 👩 *načrt:* »V igrah bodo zvoki in vibracija — z enim stikalom jih lahko izklopite.«

---

## 2026-10-30 — Nova družina dobi stisnjene posnetke že od prvega dne

**Kaj:** ko je stiskanje vklopljeno, strežnik vsak nov AI posnetek stisne, še preden ga družina prvič vidi — po preverjanju kakovosti in pred prikazom. Če stiskanje ne prinese dovolj ali bi se slika vidno spremenila, se pokaže izvirnik kot doslej. **Zakaj:** aplikacija prenese cele datoteke; nov ljubljenček ima ~20 posnetkov po ~14 MB, kar je za prvo izkušnjo (in mobilne podatke) preveč. Izmerili smo hitre nastavitve: `veryfast` stisne 5-s posnetek v ~4 s (namesto ~10 s) z enakim prihrankom (~94 % na gladkem testnem posnetku), zato je nov posnetek pripravljen le ~7 s pozneje.
**Kako povedati:** 👩 »Prvi posnetki vašega kužka se naložijo hitreje in porabijo manj mobilnih podatkov.« · 🛠 »Stiskamo v cevovodu, med oceno kakovosti in prikazom — z merjenjem SSIM, sicer ostane izvirnik.«

---

## 2026-10-30 — Videi ostanejo »premium«, disk pa se razbremeni

**Kaj:** strežnik zna vsak shranjen AI posnetek enkrat ponovno stisniti (H.264, CRF 21) v **isti ločljivosti (1076 × 1924) in hitrosti (24 sličic/s)** — in ga zamenja samo, če je vsaj 30 % manjši **in** je po meritvi videti enako (SSIM ≥ 0,98, enaka dolžina in število sličic). Sicer ostane izvirnik. Teče ponoči, za stikalom v administraciji, ki je privzeto izklopljeno; David najprej izmeri 10 pravih posnetkov (`--sample=10`). Dodano še poročilo o porabi diska (samo branje, nič ne briše).
**Zakaj:** posnetki iz Klinga pridejo z ~23 Mbps (5 s ≈ 14–15 MB); na produkciji je 30. 10. 2026 že ~1,56 GB posnetkov. Pri CRF 21 pričakujemo ~2–4 Mbps (okoli 85 % manj). Disk (38 GB, 28 % zaseden) še ni problem — zato pravila varujejo kakovost, ne hitrosti.
**Kako povedati:** 🛠 »Vsak AI posnetek stisnemo samo enkrat in samo, če meritev SSIM potrdi, da je videti enako — sicer obdržimo izvirnik.« · 💼 »Strošek hrambe na ljubljenčka pade za velikostni razred, brez vpliva na izkušnjo otroka.« · 👩 staršem: nič se ne spremeni, posnetki ostanejo ostri.

---

## 2026-10-30 — Varčni posnetki brez »previjanja nazaj«

**Kaj:** David je na telefonu videl obrnjen prehod »spanje → budnost« (posnetek »budnost → spanje«, predvajan nazaj): ko kuža vstane, je »videti kot previjanje kasete nazaj«. Isti dan smo ga opustili — ta prehod spet naredi AI (fal). Varčna posnetka A (en posnetek pozornosti) in C (3-sekundne mirne zanke naprej-nazaj) ostaneta. Strošek celotnega nabora kužka na videz in obdobje: 12,07 $ → **10,39 $** (−14 %; z obratom je bilo 9,83 $). Kužki, ki so obrat že dobili, ga kažejo, dokler ne dobijo pravega posnetka — samodejno ob naslednjem ustvarjanju njihovih medijev ali z ukazom `media:frugal-unreverse` za preostale (najprej brezplačen `--dry-run`) — skupen videz enkrat za vse kužke, ~0,56 $ na videz.
**Zakaj je pomembno:** prihranek ni vreden nenaravnega giba — kakovost videza ima prednost pred 0,56 $ na videz. Odločitev je padla v nekaj urah po prvem ogledu na napravi, popravilo ne pusti »luknje« (do novega posnetka ostane stari).
**Kako povedati:** 💼 »AI strošek na kužka še vedno −14 %; varčujemo samo tam, kjer razlike ni videti.« · 🛠 »Obrnjen video je pri gibih proti gravitaciji (vstajanje) takoj opazen; ping-pong mirnih zank pa ne.« · 👩 staršem: kuža pri vstajanju zdaj vstane naravno.

---

## 2026-10-30 — Varčni posnetki: ~2,24 $ manj na kužka, brez vidne razlike

> *Posodobitev istega dne:* prehod B (obrnjen »budnost → spanje«) je bil opuščen — glej vnos zgoraj; veljavni prihranek je ~1,68 $ (10,39 $).


**Kaj:** David je odobril tri prihranke pri AI posnetkih kužkov, skrite za stikalom v administraciji (privzeto izklopljeno): en posnetek »pozornosti« v šoli namesto štirih enakih, prehod »spanje → budnost« kot obrnjen »budnost → spanje« (naš strežnik, 0 $) in mirne zanke (spanje, utrujenost, bolezen) dolge 3 s, predvajane naprej-nazaj brez šiva. Strošek celotnega nabora kužka na videz in obdobje pade z 12,07 $ na 9,83 $ (−19 %). Slike ostanejo 1K (2K zavrnjeno).
**Zakaj je pomembno:** isti premium videz za manj denarja — vsak prihranek se da pred vklopom brezplačno preveriti na že narejenih posnetkih (`media:frugal-preview`); obstoječi kužki se ne spremenijo, aplikacije ni treba posodabljati.
**Kako povedati:** 💼 »AI strošek na kužka −19 % brez izgube kakovosti — ponavljajoče se gibe ustvarimo enkrat in jih na strežniku obrnemo ali zrcalimo.« · 🛠 »Mapiranje virov medijev nad enotnim seznamom posnetkov: branje, pripravljenost in API ostanejo en vir resnice; ffmpeg reverse / ping-pong v polni ločljivosti.«

## 2026-10-29 — »Katero različico imam?« v nastavitvah

**Kaj:** v starševskem »Nadzor → O aplikaciji« je vrstica **»Različica aplikacije«** (npr. »3.1.9 (42) · posodobitev 6bf527d · 29. 10. 13:17« ali »vgrajena različica«) in gumb **»Preveri posodobitve«**, ki novo posodobitev prenese in ponudi »Znova zaženi zdaj«. Otrok vidi isto vrstico sivo na dnu nastavitev. **Zakaj:** posodobitev brez trgovine (OTA) se prenese v ozadju in začne veljati šele ob naslednjem zagonu — David je preizkušal šolo na stari kodi telefona, medtem ko je strežnik že imel novo. Zdaj se na prvi pogled vidi, katera koda teče, in jo je mogoče takoj posodobiti. **Kako povedati:** 👩 »V nastavitvah vidite, katero različico imate, in jo z enim dotikom posodobite.« · 🛠 commit OTA je isti kot v `app-release.json` (`EXPO_PUBLIC_GIT_COMMIT`), preverjanje samo na gumb, nikoli ob zagonu.

---

## 2026-10-29 — Dan okrevanja po veterinarju

**Kaj:** dan, ko je kuža (vsaj del dneva) pri veterinarju, ne more več povzročiti nove bolezni zaradi sprehoda. **Zakaj:** David je na lastnem psu Kuzi videl zanko — cel dan pri veterinarju, doma ob 19:00, korakov ni bilo več mogoče narediti, naslednje jutro spet bolan. Otrok ni naredil nič narobe, igra pa ga je kaznovala. **Kako povedati:** starši — »aplikacija je poštena: po veterinarju pes počiva«; otroci — »ko se kuža vrne od veterinarja, si tisti dan odpočije«.

## 2026-10-28 — Najprej domači zaslon, šola in igre počakajo na svoje posnetke

**Kaj:** po ustvarjanju novega ljubljenčka strežnik najprej naredi vse, kar otrok vidi na glavnem zaslonu (stoji, spi, je, igra se …, prehod v spanje), slike poz za šolo in igre začne delati takoj za tem, posnetke iger in šole pa odda šele, ko je domači nabor oddan. Šola in igre so do takrat **zaklenjene** z mirnim »Šola se še pripravlja — to lahko traja nekaj minut«; strežnik začetka vaje ne dovoli niti starejši aplikaciji. Če posnetek ne uspe, dejavnost ostane zaklenjena, strežnik ga vsako uro sam ponovi (največ 3 poskusi) in nato obvesti skrbnika.
**Zakaj:** David je v produkciji videl, da je priprava trajala 15+ minut in da je šola že delovala brez animacij (samo s pozami). Njegova odločitev: domači zaslon najprej, šola in igre nikoli brez svojih animacij. Vnaprejšnje generiranje vseh barv pasem zaenkrat ne. Isti nabor posnetkov, brez dodatnega stroška.
**Kako povedati:** 🧒 »Ko je šola pripravljena, se gumb sam prižge.« · 👩 »Aplikacija najprej pripravi tvojega ljubljenčka, šola in igre se odklenejo, ko so nastavljene — nikoli napol.« · 🛠 vrstni red brez dodatnih klicev AI, strežnik je edini vir resnice (422 `media_not_ready`). *Na telefonu še ni preverjeno.*

---

## 2026-10-28 — Šola: 7 minut na dan

**Kaj:** dnevni čas za šolo je zdaj 7 minut na psa (prej 5), za vse pasme. **Zakaj:** vaja ima zdaj 6 ukazov in traja približno minuto; s 5 minutami bi otrok naredil le 4–5 vaj, s 7 spet približno 6 (dva otroka po približno 3). **Kako povedati:** 👩 »Kuža lahko vadi do 7 minut na dan — po priporočilih (5–10 minut vaj, mladiček do 15 minut na dan).«

---

## 2026-10-28 — Šola brez »dvojnega« psa (aplikacija)

**Kaj:** v »Šoli« aplikacija ob začetku vaje vnaprej naloži vse posnetke ukaza (največ 4) in jih med vajo menja v trenutku, brez prelivanja; kuža čaka v živi zanki, izvede ukaz, drži položaj in nato vstane, preden pride naslednji ukaz. Če posnetki v 12 s niso pripravljeni, ta vaja teče s slikami.
**Zakaj:** Davidov posnetek z iPhona (dobermanov mladiček, »Prostor«) je pokazal dvojne slike, poskakovanje med pozami in zamrznjene slike.
**Kako povedati:** 🧒 »Kuža se zdaj res usede in spet vstane.« · 👩 gladek prikaz, brez dodatnih stroškov (vzvratni posnetki nastanejo na strežniku, 0 $). *Na telefonu še ni preverjeno.*

---

## 2026-10-28 — Šola: kuža vstane, 6 ukazov, posnetki iz strežnika za 0 $ (strežnik)

**Kaj:** strežnik iz vsakega shranjenega posnetka šole sam (ffmpeg, brez AI) naredi še tri: čakanje v zanki, držanje poze v zanki in »vstane« (posnetek izvajanja nazaj, do 2,5 s). Vaja ima zdaj 6 ukazov (~60 s): kuža uboga natanko, ko konča gib, po pohvali vstane in počaka na naslednji ukaz. Obstoječe videze strežnik napolni sam vsakih 10 minut.
**Zakaj:** Davidov posnetek z iPhona (dobermanov mladiček, »Prostor«) je pokazal dvojne slike, skoke med pozami in zamrznjene slike. Izmerjeno: ~1–2,5 s in ~260–370 MB pomnilnika na posnetek, ~3,5–5 MB na ukaz na videz, 0 $.
**Kako povedati:** 🧒 »Kuža se usede — in spet vstane, ko ga pohvališ.« · 👩 gladka šola brez dodatnih stroškov; ena vaja nauči toliko kot prej. · 🛠 »stand up« = `reverse` v ffmpeg, ne nov AI klic. *Na telefonu še ni preverjeno.*

---

## 2026-10-27 — »Želje« v aplikaciji: otrok prosi, starš odloči

**Kaj:** otrok v aplikaciji odpre »Želje« in pri stvareh za ljubljenčka (postelja, skledi, dve igrači, priboljški) tapne »Prosi starša« — brez ene same cene. Starš na nadzorni plošči vidi »Želje (N)«, pri vsaki prošnji izbere »Kupi« (cena iz trgovine) ali »Ne zdaj« (otrok vidi le »Mogoče kdaj drugič«), lahko kupi tudi presenečenje ali paket »Dobrodošlica«. Priboljšek ima svoj gumb na zaslonu ljubljenčka (največ dva na dan).
**Zakaj:** otrok se nauči, da ljubljenček stane tudi po nakupu in da o denarju odloča starš (SHOP_SPEC S4/S5).
**Kako povedati:** 👩 »Otrok prosi, vi odločite — cen nikoli ne vidi.« · 🧒 »Prosi starša za posteljo za svojega kužka.« · 💼 dodaten prihodek tudi v brezplačni verziji. *Nakup deluje, ko bodo izdelki v trgovinah (M6-W02); prave slike stvari so načrt (M6-W03).*

---

## 2026-10-27 — »Želje«: strežnik je pripravljen

**Kaj:** Otrok lahko (ko bo aplikacija nared) prosi za posteljo, sklede, igračo ali priboljške za svojega ljubljenčka — brez cen. Starš dobi obvestilo »Vaš otrok si želi posteljo.« (brez imen), seznam želja vidi na nadzorni plošči in izbere »Kupi« ali »Ne zdaj«. Pravila na strežniku: največ 3 odprte prošnje, po »Ne zdaj« spet čez 7 dni, priboljšek največ 2× na dan, kupljena stvar gre ljubljenčku želje. Pri vračilu v trgovini stvar izgine.
**Zakaj je pomembno:** Otrok spozna, da ljubljenček stane tudi po nakupu in da odloča starš. Za PetPrep prvi prihodek tudi iz brezplačne verzije — brez »plačaj, da bo lažje« (stvari ne vplivajo na igro).
- 👩 Starši: nakup je vedno vaš, otrok cen ne vidi; obvestilo največ enkrat na 10 minut.
- 💼 Investitorji: drugi vir prihodka (5,99 € / 2,99 € / paket 15,99 €) poleg izziva, tudi pri brezplačnem planu.
- 🛠 Tehnično: 5 novih tabel, 6 končnih točk, webhook RevenueCat za 6 izdelkov, idempotenten zahtevek z `Idempotency-Key`, 40 testov.

---

## 2026-10-26 — Prilagojen način: aplikacija jasno pove, da potiske na iPhonu šteje samo Apple Watch

**Kaj:** Na testu v družini je bil prilagojen način (potiski invalidskega vozička) vklopljen na iPhonu brez ure — dva dni 0 potiskov. Apple Zdravje potiske zapisuje samo z Apple Watch (Invalidski voziček = Da); sam iPhone jih ne šteje. Do zdaj je to pisalo v eni drobni vrstici. Zdaj je pod stikalom jasen okvir »Kdo šteje potiske« (iPhone: samo Apple Watch; Android: naprava ali aplikacija za Health Connect; brez ure: »Vpiši sprehod«), po 12:00 brez potiskov pa starš na kartici otroka vidi »Danes še ni potiskov« z gumbom »Vpiši sprehod«. Otroku tega ne kažemo.
**Zakaj je pomembno:** Dostopnost ni samo stikalo — starš mora vedeti, kaj potrebuje, sicer kuža ostane brez sprehoda brez otrokove krivde.
- 👩 Starši: če otrok uporablja voziček in nima ure, vpišete minute sprehoda — aplikacija vas sama opozori.
- 🤝 Partnerji (organizacije za otroke z oviranostmi): jasna navodila, katera naprava šteje potiske.
- 🛠 Tehnično: samo JS (gre z OTA), pravilo `noPushesHintDue` (prilagojen način, 0 korakov in vpisov danes, ≥ 12:00 družinskega časa) z Jest testi.

---

## 2026-10-26 — #walkyourpet: frazo so izumili otroci

**Kaj:** Davidova otroka sta imela na obisku prijateljico. Ko so se odločali, ali gredo ven, je rekla napol slovensko, napol angleško: »Lahko bi šli **walk your pet**« 😁. David je odločil, da je to od zdaj znamčna fraza in hashtag PetPrep: `#walkyourpet` gre na vsako objavo, »Walk your pet.« je zadnja vrstica in poziv. Prvi Instagram story (»#walkyourpet is a thing now.«) je narejen. Pravila: `brand/WALKYOURPET.md`.
**Zakaj je pomembno:** Najboljši slogani niso izmišljeni v pisarni. Otrok, ki aplikacijo pozna, je sam povezal ljubljenčka z odhodom ven — točno to, kar PetPrep hoče: pri psu so sprehodi v igri resnični koraki otroka.
- 📣 Omrežja: `#walkyourpet` na vsaki objavi; zgodbe resničnih trenutkov »gremo ven zaradi ljubljenčka« (brez obrazov in imen otrok brez soglasja).
- 💼 Investitorji: organski dokaz, da igra spremeni vedenje (otroci gredo ven), in mednarodna fraza, ki je ni treba prevajati.
- 👩 Starši: aplikacija, zaradi katere otroci sami predlagajo, da gredo ven.
- 🧒 Otroci: walk your pet!

---

## 2026-10-26 — Sporočila se umaknejo: × ali poteg navzgor

**Kaj:** Tudi stolpec sporočil pod imenom je na iPhonu še pokrival kužkovo glavo. Zdaj ga otrok skrije z okroglim × ali s potegom navzgor: ostane ena tanka vrstica z najnujnejšim sporočilom v nekaj besedah (»Ven čez ~2 h 25 min«), številko ostalih (»+2«) in majhnimi okroglimi gumbi za »Šola«, »Igra« in nego. Dotik ali poteg navzdol vse spet pokaže. Če se zgodi kaj novega in nujnega (nered, rok »Pelji ven« postane rdeč), se sporočila sama enkrat odprejo — da otrok ne zamudi pomembnega. Telefon si zapomni izbiro.
**Zakaj je pomembno:** Kuža je središče igre; otrok sam odloči, ali hoče gledati psa ali seznam, nujno pa ga vseeno najde.
- 🧒 Otroci: potegni sporočila navzgor in vidiš celega kužka; ko je nujno, ti jih aplikacija sama pokaže.
- 👩 Starši: manj nereda na zaslonu, a nujna opozorila se nikoli ne skrijejo potihoma (rdeča pilula, samodejno odprtje).
- 🛠 Tehnično: `modules/hud/topStack.ts` (`collapsedSummary`, `alertTokens` / `reconcileAlerts`, kretnje), `topStackPrefs.ts` (Zustand + SecureStore), `BehaviourPanel` + čipi `compact`; samo JS (OTA). Na telefonu še ni preverjeno.

## 2026-10-25 — Pes je spet glavni: sporočila na vrh, spodaj samo gumbi

**Kaj:** David je na iPhonu opazil, da kužka zaradi ikon skoraj ni videti: kartica »Kuža je pregriznil copat« z velikim gumbom, rdeče opozorilo »Pelji ven«, »Šola« / »Igra« in namigi so ležali čez sredino in spodnji del psa. Zdaj so vsa sporočila v ozkem stolpcu takoj pod imenom psa, levo od merilnikov; spodaj je samo vrstica gumbov Hrani / Voda / Pelji ven / Sprehod / Očisti. Najnujnejše je zgoraj, vidni sta največ dve kartici, ostalo odpre »+N več«.
**Zakaj je pomembno:** PetPrep stoji na tem, da otrok skrbi za »živega« kužka — če ga ne vidi, je to samo seznam opravil.
- 🧒 Otroci: tvoj kuža je zdaj viden cel; kaj moraš narediti, piše zgoraj pod njegovim imenom.
- 👩 Starši: manj nereda na zaslonu, najpomembnejše opozorilo vedno prvo.
- 🛠 Tehnično: `modules/hud/topStack.ts` (vrstni red po nujnosti, največ 2, »+N«), `BehaviourPanel` kot zgornji stolpec; samo JS (OTA). Na telefonu še ni preverjeno.

## 2026-10-25 — Izbirnik ljubljenčka po pripombah testerjev: seznam pasem v oknu, obvezna polja, pošten opis brezplačnega mešančka

**Kaj:** Prvi testerji so pri »Dodaj otroka« naleteli na pet stvari, ki so isti dan v aplikaciji. »Pokaži vse pasme (59)« zdaj odpre **okno s celim seznamom in iskanjem** (zapre se z ×, potegom navzdol ali tipko nazaj; izbira pasme okno zapre) — prej se je seznam razprl v zaslon in je bilo treba neskončno drseti. Pri brezplačnem mešančku je »Posvojen (zavetišče)« edina možnost, zato je **izbrana sama**. Vsa obvezna polja imajo **zvezdico** in legendo »* obvezno polje« (tudi pri vzdevku otroka, certifikatu in brisanju). »Od kod pride« je postalo slovnično pravilno **»Od kod prihaja«**. Ko starš izbere brezplačni načrt, aplikacija prijazno pove, da je mešanček **omejen preizkus** — brez 12-tedenskega programa in certifikata, z zgodovino zadnjih 7 dni, samo posvojen, z osnovnimi videi (mirovanje, spanje) in brez nege po pasmi — ter povabi: »Za poln doživljaj izberite pasmo v 12-tedenskem izzivu.«
**Zakaj je pomembno:** testerji, ki so preizkusili mešančka, so mislili, da je aplikacija revna — v resnici so videli preizkusno različico. Zdaj to vedo vnaprej, in to samo z dejstvi, ki jih aplikacija res uveljavlja.
- 👩 Starši: manj tapkanja, jasno, kaj je obvezno, in pošteno, kaj dobite brezplačno in kaj z izzivom.
- 💼 Investitorji: povratne informacije testerjev v enem dnevu v aplikaciji; brezplačni načrt zdaj jasno vodi k plačljivemu izzivu.
- 🛠 Tehnično: `BreedListSheet` (Modal + `useSwipeToClose`), `soleOption` / `withValidOrigin` (`originAuto`), skupni `components/ui/RequiredLabel` (`FieldLabel`, `RequiredLegend`, `requiredA11yLabel`), `freeTrialText(species)`; vse samo JS (OTA). Na telefonu še ni preverjeno.

## 2026-10-25 — Spletna stran zdaj pove resnico tudi, ko ima novo pasmo samo iPhone

**Kaj:** petprep.si je za 40 pasem pisal »Kmalu v aplikaciji«, čeprav jih uporabniki iPhona že imajo (prišle so s posodobitvijo prek zraka — OTA). Zapis izdaje se je zgodil samo, ko sta posodobitev dobila **oba** sistema, Android pa od 21. 10. čaka na novo gradnjo v trgovini. David je odločil: pasma je »v aplikaciji«, ko jo ima **vsaj ena** platforma. Zapis smo popravili za nazaj (OTA 3.1.8, 25. 10.): vseh 67 pasem v registru je zdaj »V aplikaciji«. Spletna stran se odslej posodobi **sama** — vsako uro preveri izvoz registra, ga zgradi in objavi.
**Zakaj je pomembno:** register je izložba izdelka; »Kmalu« pri 40 pasmah, ki so že na telefonih, je pomenilo, da smo javno kazali manj, kot imamo, in da je bil vsak izid odvisen od ročnega dela.
- 📣 Omrežja: »67 pasem psov in mačk — vse že v aplikaciji (iPhone).«
- 👩 Starši: na strani pasme »V aplikaciji« zdaj pomeni, da jo lahko izberete (na Androidu nekatere pasme pridejo z naslednjo posodobitvijo v trgovini).
- 💼 Investitorji: od zapisa izdaje do spletne strani brez ročnega koraka (≤ 1 ura).
- 🛠 Tehnično: `mobile-ota.sh` → `released=true` pri ≥ 1 platformi (+ `platforms`), `record-app-release.mjs` za nazaj na `340ff3b1`, GitHub Actions `registry-sync.yml` v repoju spletne strani (javni repo, brez skrivnosti; lint + build + tsc, nato commit + dispatch deploya).

## 2026-10-24 — Nega po pasmi tudi za obstoječe pse in potisno obvestilo za frizerja (M5-R14 – R20, Davidovi odgovori)

**Kaj:** David je odgovoril na odprta vprašanja nege po pasmi. Otrokove mini-igre (zobje, gube, ušesa, kremplji) štejejo v oceno skrbi kot česanje (potrjeno, preverjeno s testom). Starši ob začetku vsakega obdobja dobijo **potisno obvestilo** za pasjega frizerja oz. kopanje (enkrat na obdobje, ponoči počaka do konca tihih ur, ne po potrditvi). **Obstoječi psi** teh pasem (26 pasem psov ima vsaj eno nalogo ali opozorilo o vročini) dobijo nego **od naslednje polnoči**, ko imajo vsi otroci, ki zanje skrbijo, in vsaj en starš novo različico aplikacije — aplikacija zdaj ob vsaki zahtevi pove, kaj zna. Nikoli za nazaj: prvo obdobje pričakuje le sorazmerni del (pri yorkshirskem terierju, vklopljenem sredi tedna, npr. 4 ščetkanja namesto 7). Kodrasti bišon ostane pri frizerju na 8 tednov (PDSA). Po neodvisnem pregledu (PR #377) je David odločil še: **prvi opomnik za frizerja oz. kopanje pride šele po prvem polnem obdobju** — pri bišonu 8 tednov po rojstvu ali po vklopu, ne takoj.
**Zakaj je pomembno:** družine, ki že igrajo, dobijo isto realistično nego brez kazni za čas, ko je aplikacija še ni poznala; otrok s starejšo aplikacijo nikoli ne dobi naloge, ki je ne vidi.
- 👩 Starši: obvestilo »Čas je za obisk pri pasjem frizerju« (vikanje, brez imena v besedilu); obstoječi kuža dobi nego od polnoči po posodobitvi.
- 🧒 Otroci: tudi »stari« kuža zdaj potrebuje zobke, gubice, ušesa ali kremplje — od jutri naprej.
- 💼 Investitorji: nove funkcije pridejo do obstoječih uporabnikov brez kazni za preteklost — pomembno za zadrževanje družin v beti.
- 🛠 Tehnično: glava `X-PetPrep-Features` → `users.client_features`, `pets.care_tasks_since`, ukaz `pets:care-tasks` (vsakih 5 min, idempotenten), sorazmerje prvega obdobja `CareTaskService::timesFrom`, nova vrsta obvestila `care_reminder` (CHECK razširjen); po pregledu: obdobja opomnikov od rojstva / vklopa brez obdobja 0, ukaz bere vse pse v kosih s časovno omejitvijo (brez fiksne meje 500 / 1000), `pets.care_reminder_check_at`, obvestilo le staršem z novo aplikacijo, varen rollback.

## 2026-10-24 — Nega po pasmi: zobje, gube, ušesa, kremplji, frizer, kopanje in vročina (M5-R14 / R15 / R18 / R19 / R20)

**Kaj:** David je odločil, kako igra vodi preostale potrebe pasem iz virov: zobe, gube, ušesa in kremplje opravi **otrok** kot kratko igro (strgalna srečka kot pri česanju; pri krempljih tapne vsak kremplj), pasjega frizerja in kopanje dobi **starš kot opomnik** z gumbom »Opravljeno«, psi s sploščenim obrazom pa poleti med 11. in 16. uro pred sprehodom dobijo mirno opozorilo na vročino. Naloga obstaja **samo, kjer vir pove pogostost**: od 36 pasem s potrebo iz virov jih ima 26 vsaj eno nalogo ali opozorilo — 7 pasem ščetkanje zob vsak dan, 4 brisanje gub vsak dan, 7 čiščenje ušes, 4 striženje krempljev, 8 obisk frizerja, 5 kopanje, 4 opozorilo na vročino (angleški buldog, francoski buldog, bostonski terier, mops). Pri ostalih vir pogostosti ne navede, zato naloge ni — dejstvo ostane v opisu pasme.
**Zakaj je pomembno:** pravi mops potrebuje vsak dan čiste gubice, pravi papiljon vsak dan umite zobe in buldog ne sme na sprehod v vročini — otrok to izkusi, preden pes pride domov; staršu pa aplikacija pove, kaj bo moral urediti sam (frizer, kopanje). Vsaka številka ima vir in citat.
- 👩 Starši: »Opomniki za nego« v podrobnostih otroka (frizer, kopanje), potrdite z »Opravljeno« — ne vplivajo na oceno skrbi; zamujena nega otroka je vidna v poročilu, brez kazni.
- 🧒 Otroci: nova kratka igra »Umij zobke« / »Obriši gubice« / »Očisti ušesa« / »Pristriži kremplje«; ko kuža spi, počaka; poleti sredi dneva »Prevroče za sprehod«.
- 💼 Investitorji: igra sledi resnični negi po pasmi iz veterinarskih virov (PDSA, AKC, PetMD, VCA, RVC VetCompass) — razlika med »tamagočijem« in pripravo na pravega psa; brez vremenskih podatkov in brez novih zunanjih storitev.
- 🛠 Tehnično: Laravel + Expo, en splošen model nalog (pogostost [koliko, dni obdobja] v `breed_stage_params`, sledljiva do `data.json`), ponovna uporaba sej in ocenjevanja česanja, reže v ledgerju, opomniki zunaj ocene, polobla iz časovnega pasu družine; vse samo JS (OTA). Na telefonu še ni preverjeno.

## 2026-10-24 — Ko se aplikacija zatakne, to izvemo mi, ne pa tuje podjetje (M5-05)

**Kaj:** mobilna aplikacija zdaj sama sporoči, ko se zaslon sesuje, ko pride do neujete napake ali ko obljuba (promise) ostane brez obravnave. Kratko tehnično poročilo (vrsta in besedilo napake, del sklada klicev, različica aplikacije, iOS / Android, ime zaslona) gre neposredno na strežnik PetPrep in se pokaže v »Zdravje sistema« → »Napake v aplikaciji«, nova napaka pa takoj tudi v kanalu Discord. Brez povezave telefon hrani do 20 poročil, ista napaka v 10 minutah gre samo enkrat; poročanje nikoli ne ustavi aplikacije. Pride s posodobitvijo OTA, brez nove gradnje. **Zaenkrat izklopljeno** — vklopimo ga, ko ga opisujejo politika zasebnosti in obrazca o zasebnosti v App Store in Google Play.
**Zakaj je pomembno:** pred beto z 20–50 družinami moramo sesutja videti, preden jih starši prijavijo — brez Sentryja ali drugega zunanjega orodja (David, 19. 10.), torej noben podatek o napakah ne zapusti naših strežnikov.
- 👩 Starši: poročilo ne vsebuje imen, e-pošte ali česar koli o ljubljenčku (telefonske številke, kode in parametri naslovov se izbrišejo že na telefonu); ne shranimo niti, kdo ga je poslal — samo, ali je bil prijavljen starš ali otrok. Po 30 dneh se izbriše.
- 💼 Investitorji: lasten nadzor kakovosti aplikacije (napake po različicah in platformah, 24 h / 7 dni) brez stroška zunanjega orodja in brez deljenja podatkov otrok s tretjimi.
- 🛠 Tehnično: React Native (meje napak, `ErrorUtils`, Hermes sledenje zavrnitvam), trajna vrsta v datoteki (zapis takoj, tudi tik pred sesutjem), Laravel (`POST /api/app-errors`, omejitev 30 / min na IP in uporabnika, prstni odtis napake, 3 tabele z združevanjem namesto vrstice na dogodek), Filament, Discord. Ni še preverjeno na telefonu.

## 2026-10-24 — Mediji ljubljenčkov pripravljeni za objektno shrambo (M4-05)

**Kaj:** strežnik zna slike in videe ljubljenčkov hraniti v zasebnem vedru Hetzner Object Storage (EU) namesto na disku strežnika. Aplikacija dobi iste naše povezave z rokom; strežnik preveri pravice in telefon preusmeri na povezavo vedra, ki velja 5 minut. Obstoječe datoteke prenese ukaz, ki vsako datoteko preveri (MD5) in nič ne briše; nočna varnostna kopija vedro zrcali na drugo lokacijo. **Še ni vklopljeno** — preklopi David, ko ustvari vedri (*načrt* za vklop).
**Zakaj je pomembno:** en strežnik ima 40 GB diska (ocena ~1.000–2.000 psov); vedro (~5 € na TB na mesec) to mejo odstrani in prenos videov ne obremenjuje več strežnika.
- 💼 Investitorji: rast števila družin ne zahteva več večjega strežnika zaradi medijev; strošek shrambe raste linearno in nizko (~5 €/TB/mes, Hetzner cenik).
- 👩 Starši: mediji ostanejo v EU, dostop imajo še vedno samo otroci-skrbniki in starši družine, povezave potečejo.
- 🛠 Tehnično: Laravel + Flysystem S3 (aws-sdk-php), podpisan `/api/media` → 302 na presigned URL (≤ 300 s), predpomnilnik v aplikaciji ostane po poti + `v`, `media:move-to-object-storage --dry-run / --verify / --prune-local`, rclone zrcalo v drugo vedro s 35-dnevno hrambo izbrisanih.

## 2026-10-24 — Posodobitve »po zraku« delujejo; dokumenti usklajeni z resničnim stanjem

**Kaj:** revizija vseh odprtih nalog v načrtu proti kodi in GitHubu. Ugotovitev: posodobitve aplikacije brez trgovine (OTA) že tečejo po vsakem posodabljanju strežnika — iPhone jih dobiva od 23. 10. 2026, Android pa pravilno počaka na novo gradnjo, ker se je spremenila izvorna koda. Dokument je trdil, da OTA »čaka na žeton«. Poleg tega je bilo v kodi že narejenih več nalog, ki so bile v načrtu odprte (podpis pogodbe s prstom, izbira pasme pred rojstvom, zaklep pri ustavitvi igre, 20 pasem, portreti pasem na spletu).
**Zakaj je pomembno:** popravki za iPhone pridejo k družinam isti dan brez čakanja na App Store; načrt zdaj pove, kaj res manjka (pravni pregled, Android gradnja, beta z 20–50 družinami).
- 🛠 Tehnično: Expo EAS Update s prstnim odtisom izvorne kode — GitHub Actions po vsakem deployu odloči »OTA ali nova gradnja« za vsako platformo posebej.

## 2026-10-24 — Opozorila za administratorje v Discord (M5-T19)

**Kaj:** opozorila, ki so doslej prišla le v zvonček administracije (proračun za AI pri 80 % in 100 %, nizko ali porabljeno dobroimetje fal.ai), gredo zdaj — ko je nastavljen webhook — enkrat tudi v administratorski kanal Discord: rumeno ali rdeče sporočilo z zneski in povezavo na pravo stran administracije. Gumb »Test Discord« v »Zdravje sistema« preveri povezavo. Odločil David 24. 10. namesto e-pošte (produkcija nima poštnega strežnika).
**Zakaj je pomembno:** opozorilo pride na telefon v trenutku, ne šele ko nekdo odpre administracijo — mediji novih kupcev ne obstanejo zaradi neopaženega praznega proračuna.
- 💼 Investitorji: nadzor stroškov AI v realnem času (opozorilo pri 80 % proračuna takoj v ekipni kanal), brez dodatnega orodja ali stroška.
- 🛠 Tehnično: Laravel, Discord webhook (vdelava z barvo, ponovitev ob 429 po `retry_after`), isto odpravljanje ponovitev kot obvestila v Filamentu; naštete vrste opozoril za kasnejše razširitve (napake, namestitve — *načrt*). Brez podatkov otrok.

## 2026-10-23 — Vsak AI posnetek je preverjen, preden ga otrok vidi

**Kaj:** na testnem dobermančku v produkciji je posnetek »sedi« pokazal kužka, ki stoji, nato pa se mu v zadnjih ~0,7 s noge »stopijo« v sedečo pozo. David je odločil: vsak nov AI posnetek gre najprej skozi samodejno preverjanje — brezplačno tehnično (ffmpeg: zamrznjena slika, nenadni skoki, gibanje zgoščeno v zadnji četrtini, zadnja sličica proti končni pozi, dolžina) in AI pregled 6 sličic (anatomija, ista žival, dejanje se res zgodi, napake). Neuspešen posnetek se samodejno ustvari **enkrat** znova; če spet pade, ga otrok ne vidi (aplikacija pokaže pozo ali starejša pravila) in čaka na pregled v administraciji. Posnetki šole »izvaja« so zdaj dolgi **5 s** namesto 3 s, z navodilom za naravno gibanje (»počasi spusti zadnji del, najprej se zložijo zadnje noge …«).
**Zakaj je pomembno:** otrok ne sme videti žival, ki se »tali« — vseh posnetkov pa ne moremo gledati ročno. Strošek: tehnični del 0 $, AI pregled ≤ 0,01 $ na posnetek (*ocena; AI pregled bo vklopljen, ko David potrdi ceno*); daljši posnetki šole dvignejo nabor psa z 11,17 $ na 12,07 $ (enkrat na pasmo + barvo + obdobje).
- 👩 Starši: »Kar vidi vaš otrok, je preverjeno — posnetke z napako zadržimo.«
- 💼 Investitorji: kakovost AI medijev je avtomatiziran proces z merili, ne ročni pregled; strošek preverjanja je zanemarljiv glede na strošek posnetka.
- 🛠 Tehnično: najprej v načinu »senca« (samo beleži, vse prikaže), dokler meje niso umerjene na pravih posnetkih — šele nato »uveljavi«; kandidat (`candidate_path`) do odločitve, zahtevek preverjanja je vrstica z unikatnim ključem (brez dvojne porabe), ena ponovitev na verigo generiranja, `media:quality-check --dry-run` za obstoječe posnetke. Ni še preverjeno s pravim klicem fal.

---

## 2026-10-23 — Kuža se spet premika: popravek »zamrznjenih« posnetkov

**Kaj:** na prvem pravem plačljivem ljubljenčku v produkciji (testni uporabnik, doberman mladiček) so bili posnetki stanj in del posnetkov šole skoraj negibni — 73 sličic s povprečno razliko ~0,08 / 255 med sličicami. Vzrok: model Kling 3.0 Pro dobi isto sliko kot začetek in konec posnetka in vrne skoraj mirujočo sliko. Zdaj dobi samo začetno sliko in jasno navodilo za naravno gibanje (dihanje, mahanje z repom, obračanje glave, vohanje); že narejene posnetke administrator z enim ukazom ali gumbom naredi znova (pred zagonom vidi ceno — za enega psa 17 posnetkov ≈ 7,50 $).
**Zakaj je pomembno:** ljubljenček mora delovati živo, sicer otrok ne verjame, da skrbi zanj. Napaka je bila najdena na testnem računu, preden jo je videla katera koli družina.
- 💼 Investitorji: kakovost AI medijev merimo (razlika med sličicami), popravek stane enkrat na videz.
- 🛠 Tehnično: »isti okvir → brez `end_image_url`« na enem mestu (`FalAiService::endFrameUrl`), `recipe start_only`, ukaz `media:regenerate-frozen` (suho izvajanje brez klica fal).

---

## 2026-10-23 — »Lažje kretnje«: igre brez potega s prstom, kadar jih otrok potrebuje (M5-T17)

**Kaj:** David je odločil, da ima starš za vsakega otroka posebno stikalo **»Lažje kretnje«** (ločeno od »Prilagojenega načina«). Ko je vklopljeno, otrok v vseh štirih igrah s potegom namesto potega drži prst ali pritisne gumb: pri **česanju** krtača češe sama, pri **palici s peresom** pero samo beži pred muco (gumb »Pomigaj s palico«), pri **menjavi peska** se stranišče z držanjem postopoma čisti z vrstico napredka, pri **žogi** otrok z držanjem nabere moč meta in jo s spustom vrže. Ko je na telefonu vklopljen VoiceOver ali TalkBack, aplikacija držanje uporabi sama. Brez stikala ostane samo poteg — tudi pri česanju, kjer je bilo držanje od 21. 10. na voljo vsem.
**Zakaj je pomembno:** otrok, ki mu potegi delajo težave (motorika, bralnik zaslona), lahko igra iste igre po istih pravilih — točke, čas in to, kar gre na strežnik, so enaki (testi preverijo, da strežnikov ocenjevalnik sprejme držanje: npr. pri palici premiki vsakih 0,56–0,90 s, nikoli strojno enakomerno).
- 👩 Starši: eno stikalo v seznamu otrok; ničesar ne sprašujemo in ne shranjujemo, zakaj.
- 🧒 Otroci: »Pridrži in spusti« namesto »povleci«.
- 🛠 Tehnično: `useGestureMode` = stikalo strežnika ALI `AccessibilityInfo.isScreenReaderEnabled` + `screenReaderChanged`; samo JS, pride z OTA. *Načrt:* značka dostopnosti v nogi petprep.si, ko bo to pri uporabnikih (samo dejstva, brez »certificirano«).

---

## 2026-10-22 — Najprej izračun, nato klik: nadgradnja obstoječih ljubljenčkov na nove medije (M5-T16)

**Kaj:** David je odločil, da obstoječi plačani ljubljenčki novih medijev (ključne slike, brezšivne zanke, prehodi, posnetki šole in iger) ne dobijo samodejno. V administraciji je zdaj stran »Nadgradnja na nove medije«: najprej pokaže izračun, ki nič ne porabi — koliko ljubljenčkov, po videzu (pasma + barva + obdobje), kaj manjka in koliko bi stalo (0 $, ko videz to že ima), primerjavo s preostankom proračuna in koliko dni bi trajalo pri trenutni dnevni meji — nato superadmin klikne »Nadgradi« in potrdi znesek. Ustvarjanje teče v ozadju, en klic AI na element videza, ne glede na število ljubljenčkov; proračun in stikala veljajo, zavrnjeno se ponovi ponoči.
**Zakaj je pomembno:** strošek nadgradnje je znan vnaprej (npr. videz psa iz prejšnje različice ≈ 5,79 $ za poze in posnetke šole in iger, vsak naslednji ljubljenček istega videza 0 $) in odločitev ostane pri človeku.
- 💼 Investitorji: stroški AI so predvidljivi — izračun pred porabo, enkraten strošek na videz, dnevna meja.
- 👩 Starši: obstoječi ljubljenčki lahko dobijo nove posnetke brez dodatnega plačila, ko jih vključimo (*načrt*: po prvem pravem nakupu in preverjanju kakovosti).
- 🛠 Tehnično: Laravel `StateMediaUpgradePlanner` (predogled po skupnem videzu, postavke brez dvojnega štetja), Filament stran, čakalna opravila po 25 ljubljenčkov, revizija v `app_setting_changes`; Pest dokazuje: predogled 0 klicev fal, 3 ljubljenčki istega videza → 20 klicev (5 poz + 15 posnetkov), ne 60.
- 🔒 Neodvisni QA pregled: potrjeni znesek je zdaj meja — če se med potrditvijo pojavi nov ljubljenček ali znesek zraste, se nič ne uvrsti; Pest dokazuje, da je pravi strošek enak predogledu tudi za ljubljenčke prve različice, unikatne medije in ljubljenčke, ki so zrasli v novo obdobje. David: nadgradnja sme porabiti ves dnevni proračun, potrditev pokaže delež.

## 2026-10-22 — Opozorilo, ko ostane le še 20 % proračuna za AI (M5-T15)

**Kaj:** proračuni za AI ostanejo omejeni (dobroimetje fal.ai polnimo sami), zato sistem zdaj opozori, ko dnevni ali mesečni proračun doseže 80 %, in še enkrat pri 100 % (takrat so novi klici zavrnjeni). Velja za produkcijo in AI Lab posebej, v odstotkih — ne glede na to, kakšen znesek je nastavljen. Pasica na nadzorni plošči in v »System health« (zelena / rumena / rdeča), obvestilo superadminom v administraciji, vsak prag največ enkrat na dan / mesec. Novo: stanje računa fal.ai iz fal Platform API z opozorilom pod 20 $ (nastavljivo).
**Zakaj je pomembno:** prvi kupec nove pasme + barve + obdobja psa stane ≈ 11,17 $ medijev; brez opozorila bi ob polnem proračunu ali praznem računu fal mediji novih kupcev tiho počakali na naslednji dan.
- 💼 Investitorji: stroški AI so pod nadzorom — trdna dnevna in mesečna meja, opozorilo pri 80 %, enkraten strošek na videz (vsak naslednji kupec istega videza 0 $).
- 🛠 Tehnično: Laravel `AiBudgetMonitor` (odstotki od meje, deduplikacija v tabeli `ai_budget_alerts`), čakalno opravilo vsakih 5 min, Filament database notifications, fal Platform API `GET /v1/account/billing?expand=credits`.

## 2026-10-22 — Sklop M5-T končan: 16 izboljšav po prvem testiranju s testerji v enem dnevu

**Kaj:** vse, kar so beta testerji opazili 20. 10. 2026 (spec `APP_REFINEMENT_SPEC.md`), je v kodi: ura »Pelji ven« kot rok (rdeča zadnjih 30 min), sporočila v vrsti (najmanj 2,5 s + 60 ms na znak, viden »×«), ena tabela, kaj je dovoljeno kdaj (speč kuža se ne igra, ne hodi v šolo, ga ne crkljamo in ne češemo), ure »7:00«, kartica »Kako skrbim za …« za otroka in starša, igre čakajo na vse svoje posnetke, zaslon »Pripravljamo: …« z novico »Vse je pripravljeno«, česanje kot strgalna srečka z možnostjo držanja, rojstni dan pri 1 letu, prilagojen način s potiski vozička in starševim vpisom sprehoda (samo danes, največ 240 min na dan), poze in brezšivni posnetki vsakega stanja s prehodi, izbira »Video / Slika« ter posnetki šole in iger po fazah. Ena naloga (primerjava modelov, M5-T07) je odpadla — David je izbral Kling 3.0 Pro in Nano Banana Pro za vse. 19 PR-jev v aplikaciji (21. 10. 04:51 → 22. 10. 04:38 UTC) in 2 na spletni strani (politika zasebnosti: zdravje in prilagojen način).
**Zakaj je pomembno:** od testiranja do celotnega sklopa v kodi je minil en dan; vsaka sprememba ima teste in dokumentacijo v istem PR-ju. Na telefonu še ni preverjena nobena — pride z naslednjo izdajo v trgovinah (sprememba prilagojenega načina potrebuje nov native build, zato posodobitve »po zraku« do takrat ne pridejo).
- 👩 Starši: aplikacija zdaj pove, zakaj gumb ne dela (»💤 Kuža spi do 7:00«), pokaže pravila skrbi za vašega ljubljenčka in omogoča prilagojen način za otroka na vozičku (vklop je vaša izrecna privolitev; hranimo samo, da je vklopljen). Pri slabem signalu izberite »Slika« — brez prenosa videov.
- 🧒 Otroci: »Ko je ura rdeča, hitro peljimo kužka ven! In poglej, kako se v šoli usede, ko mu rečeš Sedi.«
- 💼 Investitorji: poln nabor medijev za psa (stanja + šola + igre) stane po ceniku fal 11,17 $ na pasmo + barvo + obdobje, za muco 7,40 $ — enkrat; vsak naslednji kupec iste pasme in barve 0 $. David je dnevno mejo porabe AI v produkciji določil na 25 $ (22. 10.), da nov nabor nastane v enem dnevu.
- 🤝 Partnerji (šole, društva): prilagojen način — sprehod z vozičkom šteje enako kot koraki (1 potisk = 1 korak), starš lahko vpiše minute sprehoda.
- 🛠 Tehnično: Laravel storitve (`PetSleepService`, `PetPreparationService`, `PetBirthdayService`, `GameMediaReadiness`), Kling 3.0 Pro z `end_image_url` za zanke in posnetke od poze do poze, stikali v superadmin panelu (»Mediji stanj«, »Posnetki šole in iger«), največja posodobitev v živo 8,8 kB (Reverb meja dvignjena na 64 kB). Pravi klic fal za nove vrste medijev še ni bil narejen — prvi pravi nakup bo prvi test.

## 2026-10-21 — Šola in igre: kuža res naredi, kar piše

**Kaj:** plačljiv pes ima v »Šoli« za vsak ukaz tri kratke posnetke (3 s) svojega psa — čaka na ukaz, ga izvede (se usede, pride, gre na blazino, gre k vratom) in drži položaj; pri igri z žogo steče iz slike in žogo prinese nazaj, plačljiva muca se pri palici s peresom pritaji, skoči in pero ulovi. Žogo in pero nariše aplikacija sama.
**Zakaj je pomembno:** beta testerji so videli kužka, ki v šoli »igra« namesto da bi sedel — zdaj se posnetek vedno ujema z besedilom (»stanje → medij«), kar je Davidovo pravilo za premium izkušnjo.
- 👩 Starši: ko otrok reče »Sedi!« in kuža uboga, ga otrok vidi sesti — pohvali pravi trenutek.
- 🧒 Otroci: »Reci Sedi! in poglej, kako se kuža usede. Ko ti prinese žogo, ga pohvali!«
- 💼 Investitorji: šola + igre dodajo po ceniku fal 5,79 $ na pasmo + barvo + obdobje (5 poz, 15 posnetkov po 3 s); poln pes skupaj 11,17 $, muca 7,40 $ — enkrat, vsak naslednji kupec iste pasme in barve 0 $. Krajši posnetki (3 s namesto 5 s) prihranijo 40 %.
- 🛠 Tehnično: Kling 3.0 Pro z začetno in končno sliko (`end_image_url`) od poze do poze, poze kot Nano Banana Pro Edit referenčne slike; aplikacija preslika urnik vaje (strežnik) na fazo in posnetek predvaja enkrat; v načinu »Slika« samo poze. Na telefonu še ni preverjeno.
- 🔍 Neodvisni pregled (QA PR #332): gib »izvaja« se zdaj konča tik pred trenutkom, ko kuža uboga, zato je ves čas, ko pohvala šteje (150–1500 ms), na sliki končni položaj; posnetki iger se naredijo pred šolo in neuspel posnetek igre nikoli ne zaklene; priprava »Pripravljamo …« (in njena novica v 2 h) ne čaka več na šolo in igre; David ima za posnetke šole in iger svoje stikalo v administraciji (privzeto vklopljeno). Izmerjeno: največja posodobitev v živo (mladiček z vsemi posnetki) 8,8 kB.

## 2026-10-21 — Video ali slika: otrok izbere prikaz

**Kaj:** v otroški aplikaciji je nov gumb z zobnikom »Nastavitve« (jezik in **»Prikaz: Video / Slika«**); isto izbiro ima starš pri vsakem otroku. »Slika« pokaže pozo tega, kar ljubljenček ravno počne (spi, je lačen, bolan …), in ne prenese nobenega videa. Privzeto ostane video.
**Zakaj je pomembno:** beta testerji so želeli mirnejši prikaz in manj porabe podatkov; ker ima vsako stanje svojo pozo (M5-T08), slika še vedno pove resnico o kužku (»stanje → medij«).
- 👩 Starši: na mobilnih podatkih brez Wi-Fi izberite »Slika« — aplikacija ne prenaša videov. Nastavite jo lahko na daljavo, iz svojega telefona.
- 🧒 Otroci: »Hočeš videti kužka, kako spi? Izberi Slika ali Video.«
- 💼 Investitorji: ista vsebina, manj prenosa — en nabor poz (5 slik po 0,15 $) zadošča za način brez videa.
- 🛠 Tehnično: `users.media_display` (`video` | `picture`), `PATCH /api/child/settings` in razširjen `PATCH /api/parent/children/{child}/settings`; aplikacija v načinu slike ne ustvari predvajalnika (`PetMediaView mode="picture"`), zato se video ne prenese.

## 2026-10-21 — Vsako stanje svoja poza: posnetki brez skoka

**Kaj:** plačljiv ljubljenček ima zdaj za vsako stanje svojo pozo — stoji, spi, utrujen, ob prazni posodi, bolan, igriv poklon (mladiček tudi luža in copat, muca praskanje), vedno isti kuža v isti sobi in svetlobi. Posnetek stanja se začne in konča točno v tej pozi, zato se ponavlja brez vidnega ponovnega začetka (zvečer kuža spi in se ne uleže znova na začetku vsakega ponavljanja). Ko zaspi ali se zbudi, se enkrat predvaja prehod (leže / vstane), nato posnetek novega stanja. Dokler posnetka stanja še ni, je na zaslonu poza tega stanja — nikoli posnetek drugega stanja.
**Zakaj je pomembno:** David je zahteval premium in zelo realistično aplikacijo — kar otrok vidi, se mora vedno ujemati s tem, kar piše na zaslonu (»stanje → medij, nikoli obratno«).
- 👩 Starši: kuža na zaslonu vedno kaže tisto, kar se mu res dogaja — lačen sedi ob prazni posodi, bolan leži.
- 🧒 Otroci: »Ko kuža zaspi, vidiš, kako se uleže.«
- 💼 Investitorji: celoten nabor stanj za pasmo + barvo + obdobje stane po ceniku fal 5,38 $ (slika, 5 poz, 6 posnetkov po 5 s, 2 prehoda) — enkrat; vsak naslednji kupec iste pasme in barve 0 $. Obstoječi ljubljenčki se ne dopolnjujejo samodejno (brez nenačrtovanega stroška).
- 🛠 Tehnično: pozo naredi Nano Banana Pro Edit iz referenčne slike obdobja; Kling 3.0 Pro dobi isto sliko kot začetni in končni okvir (`end_image_url`, preverjeno v dokumentaciji fal 21. 10. 2026); aplikacija ima čisto stanje predvajalnika (zanka, enkratni prehod s prednaloženo zanko pod njim, poza kot rezerva) s testi; pripravljeno za šolo, igre po fazah in način »Slika« (M5-T09–T11).
## 2026-10-21 — Prilagojen način: sprehod s potiski vozička

**Kaj:** starš pri otroku vklopi »Prilagojen način« in otrokov sprehod s kužkom potem šteje potiske invalidskega vozička namesto korakov — iz Apple Zdravje (Apple Watch v načinu invalidskega vozička) ali Health Connect. En potisk šteje kot en korak; cilji, energija in ocena skrbi so enaki. Otrok v aplikaciji vidi »potiski« (okno sprehoda, navodila), starš v poročilu prav tako; potisno obvestilo za sprehod je za vse enako in ne omenja enote. Ker na iPhonu potiske samodejno zapiše samo Apple Watch, lahko starš v podrobnostih otroka **vpiše minute današnjega sprehoda** (samo za danes; vsaka minuta = 100 korakov, skupaj največ 240 minut na dan) — otroku ni treba ničesar. Ko starš način izklopi, s tem prekliče privolitev: iz zgodovine izginejo vse oznake potiskov (dnevi štejejo kot koraki, točke ostanejo enake).
**Zakaj je pomembno:** izziv »si pripravljen na psa?« mora biti pošten tudi za otroka, ki ne hodi. Ne vprašamo in ne shranimo, zakaj je način vklopljen — to je dostopnost, ne diagnoza.
- 👩 Starši: »Prilagojen način« je eno stikalo pri otroku (vklop je vaša privolitev); nič ne razlagate in nič o zdravju razen vklopa ne shranimo. Brez Apple Watch tapnete »Vpiši sprehod«.
- 🧒 Otroci: »Danes potrebuje 6.000 potiskov vozička za sprehod. Potiski mu dajo energijo.«
- 💼 Investitorji: dostopnost brez novih podatkov o otroku — isti cilji, isti Care Score, en dodaten vir v aplikaciji Zdravje.
- 🤝 Partnerji (šole, društva): PetPrep lahko uporabljajo tudi otroci na vozičku.
- 🛠 Tehnično: HealthKit `PushCount` / Health Connect `WheelchairPushes` (vsak s svojim dovoljenjem samo za branje), strežnik dobi `unit: pushes`, protigoljufija in idempotentnost na otroka nespremenjeni; razmerje 1 : 1 (David potrdil 21. 10.), ker avtoritativnega vira ni (55 potiskov / min za zmerno intenzivnost — Rice 2021 — je mera intenzivnosti, ne dnevnega cilja). *Branje potiskov pride z naslednjim native buildom.*

## 2026-10-21 — Rojstni dan: ljubljenček dopolni 1 leto

**Kaj:** ko ljubljenček po starosti simulacije dopolni 1 leto, ima ves dan na glavi rojstnodnevni klobuček, otrok pa dobi kartico »Vse najboljše, Luna!« z varno »torto« (pasja ali mačja poslastica brez čokolade) in namigom z virom — »Čokolada je za pse strupena« (FDA), pri muci »Mleko ni poslastica za odraslo muco« (Agriculture Victoria, ASPCA). Enkrat na ljubljenčka dobita obvestilo otrok in starš.
**Zakaj je pomembno:** praznik, ki ga otrok doživi zaradi svoje skrbi, in hkrati ena resnična, uporabna lekcija o varnosti hrane — ravno takrat, ko bi doma kdo psu ponudil kos torte.
- 👩 Starši: obvestilo »Kuža danes praznuje prvi rojstni dan.« (zadržano čez tihe ure) in vrstica v podrobnostih otroka.
- 🧒 Otroci: klobuček, »Vse najboljše, Luna!«, torta brez čokolade in »Ali si vedel?«.
- 💼 Investitorji: ura simulacije je dovolj natančna, da praznik pride na pravi dan: vsak mladiček psa (dan 70) ali pasemski mucek (dan 63) in vsak mlad pes (dan 21) praznuje v 12-tedenskem izzivu — 50 pasem psov in 7 mačk preverjenih iz istih podatkov, po katerih teče igra.
- 🛠 Tehnično: datum iz iste formule starosti kot življenjska obdobja (čas čakanja na plačilo ne šteje), praznovanje atomsko enkrat na ljubljenčka, brez novih AI stroškov (klobuček riše aplikacija; posnetek pride z M5-T08+).

## 2026-10-21 — Česanje kot strgalna srečka

**Kaj:** ko otrok češe kužka ali muco, krtača zdaj sledi prstu, iz dlake se pokažejo iskrice, »umazane« lise (šest, dve na vsak korak: glava in vrat, hrbet, boki in rep) z vsako potezo zbledijo, vrstica »Počesano« pa se polni do 100 %. Kdor ne more potegniti s prstom, pridrži prst na ljubljenčku ali gumb »Počeši enkrat« — česanje teče samo. VoiceOver in TalkBack imata dejanje »Počeši«.
**Zakaj je pomembno:** prej je otrok 30 sekund drgnil po zaslonu in videl samo števec potez; zdaj vidi, kaj je naredil in kaj še manjka — in vidi, da je treba počesati vse dele telesa. Pravila in točke so ostala ista (strežnik ni spremenjen), zato je posodobitev prišla brez nove različice v trgovini.
- 👩 Starši: tudi otrok, ki ne more potegniti s prstom, lahko češe (držanje namesto potega, bralnik zaslona).
- 🧒 Otroci: »Počeši vse lise, da bo dlaka mehka in svetleča!«
- 💼 Investitorji: dostopnost je vgrajena v igre, ne dodana kasneje.
- 🛠 Tehnično: čista logika (`brushing.ts`) zrcali strežnikovo pravilo (≥ 150 ms med potezami, vsi trije deli, ne strojno enakomerno); iskrice iz bazena 8 pogledov na nativnem gonilniku, brez React posodobitve ob vsakem premiku prsta.

## 2026-10-21 — »Pripravljamo: Luna«: prve minute z novim ljubljenčkom

**Kaj:** ko otrok podpiše pogodbo in ljubljenček še ni povsem pripravljen, zdaj vidi maskoto Curio, ki se nežno ziba, in »Pripravljamo: Luna — To lahko traja nekaj minut.« Najprej se pripravi to, kar otrok vidi v prvih minutah (kuža stoji, spi, je), nato šola in igre. Kar še ni pripravljeno, je mirno označeno (»Šola se še pripravlja« s pozo, »Igra se še pripravlja«). Ko je vse pripravljeno, otrok enkrat dobi »Vse je pripravljeno: Luna« v aplikaciji, otrok in starši pa obvestilo. Zaslon nikoli ne traja več kot 15 minut.
**Zakaj je pomembno:** prvi stik z ljubljenčkom mora delovati premium in mirno — brez praznih zaslonov, napol delujočih iger ali tehničnih sporočil (David 20. 10.: uporabnik ne sme videti, kako se ljubljenček pripravlja).
- 👩 Starši: v podrobnostih otroka piše »Pripravljamo: Luna«, dokler ljubljenček ni pripravljen; obvestilo »Vse je pripravljeno« dobite tudi vi (vikanje, brez imena v besedilu).
- 🧒 Otroci: »Pripravljamo: Luna … To lahko traja nekaj minut.« in potem »Vse je pripravljeno: Luna«
- 💼 Investitorji: odločitev o modelih (21. 10.) — en model za vse posnetke, krajši posnetki šole in iger (3 s) znižajo ocenjeni strošek paketa na pasmo + barvo + obdobje s ≈ 16,20 $ na ≈ 12,59 $ (cenik fal); vsak naslednji kupec iste pasme in barve ne stane nič dodatnega.
- 🛠 Tehnično: strežnik pošlje povzetek pripravljenosti v stanju in vsakem dogodku v živo, vrstni red izdelave se spremeni brez novega stroška, obvestilo »pripravljen« je atomsko enkratno na ljubljenčka; čas priprave se meri v administraciji (konec − začetek priprave).

## 2026-10-21 — »Kako skrbim za …«: navodila, ki se ne morejo zlagati

**Kaj:** otrok ima zdaj kartico »Kako skrbim za kužka / muco« (ali »… za: Luna«, če ima ime): koliko obrokov in kdaj, koliko korakov danes, kdaj doliti vodo, kolikokrat na teden česati, kdaj spi, pri mladičku koliko ur zdrži in zakaj »Pelji ven« ni isto kot sprehod, pri muci igra s palico, pesek in praskalnik. Odpre se sama prvič, nato z gumbom »?«.
**Zakaj je pomembno:** vsaka številka pride iz istih nastavitev, po katerih teče igra (faza starosti, pasma, okna hranjenja družine, tihe ure) — ko se pravilo spremeni, se spremenijo tudi navodila. Otrok ne bere splošnih nasvetov, ampak pravila svojega ljubljenčka.
- 👩 Starši: tihe ure, ki jih nastavite, otrok vidi kot »Spi od 21:00 do 7:00«; obroke v tihih urah kot »jih da starš«.
- 🧒 Otroci: »Mladiček zdrži približno 2 h. Prej ga pelji ven s tipko »Pelji ven«.«
- 🛠 Tehnično: strežnik pošlje samo številke (`care_guide`), aplikacija sestavi stavke v SL in EN; testi preverijo, da sprememba parametra faze spremeni navodila. Branje na glas pride kasneje (David).

## 2026-10-21 — Spečega ljubljenčka ne motimo

**Kaj:** ko kuža ali muca spi (tihe ure družine — noč in šolsko okno), otrok zdaj ne more niti crkljati niti česati; gumba sta vidna, a siva, pod njima piše »💤 Kuža spi do 7:00«. Strežnik ta dejanja med spanjem zavrne z uro bujenja. Česanje, ki ga spanje onemogoči, se nikoli ne šteje kot zamujeno. Vse ure v aplikaciji so zdaj zapisane kot »7:00« namesto »07:00«.
**Zakaj je pomembno:** pravi pes ali mačka potrebuje miren spanec — otrok se nauči, da žival, ki spi, pustimo pri miru, in da pravila ne kaznujejo za to, česar ni bilo mogoče narediti.
- 👩 Starši: tihe ure, ki jih nastavite (npr. šola 8–14), veljajo za vse igre in nego, ki bi ljubljenčka zbudila.
- 🧒 Otroci: »Muca spi do 7:00 — takrat jo pocrkljaš.«
- 🛠 Tehnično: ena definicija spanja (`PetSleepService`) za šolo, igro, crkljanje in česanje; teden pričakuje največ toliko česanj, kolikor je dni s prostim časom izven tihih ur; ena funkcija za zapis ure v aplikaciji in na strežniku.

## 2026-10-20 — Sit kuža ne je spet čez pol ure

**Kaj:** Pri testiranju na telefonu je otrok zamudil kosilo (13–15) in kužka nahranil z nujnim obrokom ob 18:09 — po starem pravilu bi ga lahko spet nahranil že ob 19:00. Zdaj nujni obrok, ki je največ 2 uri pred naslednjim oknom, velja kot obrok tega okna: okno dobi kljukico, naslednji obrok je šele naslednje okno, zamujeni obrok pa ostane zamujen. Popravljeno je tudi sporočilo po nujnem obroku (»Ta obrok je bil pozen …« namesto »Obrok je bil zamujen«, ki je zvenelo, kot da obroka sploh ni bilo).
**Zakaj je pomembno:** simulacija mora biti realistična — pravi pes, ki je pravkar jedel, ne je čez 50 minut znova. Otrok se nauči, da zamujenega obroka ne nadoknadi z dvojnim hranjenjem.
- 👩 Starši: aplikacija otroka ne nagradi za zamudo in ga ne spodbuja k prenajedanju psa.
- 🧒 Otroci: »Kuža je pravkar jedel — naslednji obrok je zvečer.«
- 🛠 Tehnično: eno pravilo (`mealCountsFrom`: 2 h pred oknom, nikoli pred koncem prejšnjega okna) uporabljajo gumb, HUD, obvestila in ocena.

## 2026-10-20 — AI laboratorij: primerjava posnetkov za šolo in igre

**Kaj:** v AI laboratoriju lahko David za video zdaj napiše lasten opis gibanja (ali izbere predlogo: pes »sede na ukaz in obsedi«, »priteče h kameri«, »gre na podlogo in se uleže«, »šprinta za žogico«, »prinese žogico«; mačka »preži, migne in skoči na palico s peresom«) in izbere dolžino posnetka (Kling 3–15 s, Veo 4, 6 ali 8 s). Ocena cene in omejitev na zagon upoštevata izbrano dolžino. Dodan je model Kling 3.0 Standard (0,084 $/s brez zvoka, Pro 0,112 $/s) — samo za primerjavo.
**Zakaj šteje:** preden izberemo cenejše modele za posnetke »šole« (ukazi) in iger, mora David na lastne oči videti, ali ostanejo zelo realistični. Produkcijski model se ni spremenil.
**Za vlagatelje / 🛠:** »Stroške AI videa optimiziramo z merjenjem: isti pes, isti ukaz, več modelov drug ob drugem, s ceno vsakega posnetka.«

## 2026-10-19 — Zdravje sistema: napake vidimo brez strežnika

**Kaj:** v administraciji je nova stran **»Zdravje sistema«**. Vsaka napaka strežnika se zapiše v bazo (združeno: ista napaka = ena vrstica s številom ponovitev), stran pokaže odprte napake, neuspela opravila v ozadju, ali igralna zanka teče (utrip vsako minuto), zataknjene dnevne rutine ljubljenčkov in zasedenost diska. Rdeča značka v meniju pove, da je kaj narobe.
**Zakaj šteje:** istega dne smo odkrili, da se je zapiranje dnevnih rutin za muce več dni ustavljalo vsakih 30 minut — napaka je bila zapisana samo v dnevnik na strežniku, ki ga brez SSH nihče ne vidi. Zdaj bi jo David videl prvo jutro.
**Zasebnost:** brez zunanje storitve (David je izbral to namesto Sentryja); napake ne vsebujejo podatkov otrok (ne vsebine zahtev, imen, e-pošte, vrednosti iz baze).
**Za vlagatelje / 🛠:** »Nadzor napak v produkciji smo zgradili v enem dnevu, brez stroškov in brez pošiljanja podatkov tretjim.«

## 2026-10-19 — Aplikacija se ob zagonu ne more več zatakniti

**Kaj:** po preklopu »Igraj kot …« je Davidov iPhone 14 minut stal na zaslonu »Nalagam …«, nato se je aplikacija naložila sama. Dnevnik strežnika je pokazal, da v tem času z aplikacije ni prišla niti ena zahteva — težava je bila v telefonu, ne na strežniku. Vzrok: prva zahteva ob zagonu (»kdo je prijavljen?«) ni imela roka, zagonski zaslon pa ni imel izhoda. Zdaj ima vsak korak zagona rok; najpozneje po 26 sekundah aplikacija ponudi »Poskusi znova« ali »Odjava« (za starševskimi vrati), prijava pa ostane.
**Zakaj šteje:** neskončen vrtavček je za otroka enak pokvarjeni aplikaciji. Napaka v omrežju ne sme nikoli pomeniti zaklenjenega telefona ali odjave.
**Za starše:** »Če je povezava slaba, PetPrep v nekaj sekundah pove, da ni povezave, in ponudi ponovni poskus — vaš otrok ostane prijavljen.« **Za vlagatelje / 🛠:** vzrok najden iz kode in dnevnika strežnika v eni seji; popravek je samo JavaScript (OTA, brez nove različice v trgovini), s testi za vsako pot zatikanja.

## 2026-10-17 — Otrok ostane prijavljen

**Kaj:** otroka je aplikacija na vsake dva dni vrgla na zaslon »Kdo se prijavlja?«. Vzrok ni bil strežnik (žetoni ne potečejo), ampak iPhone: ko je telefon zaklenjen, iOS aplikacijo občasno zažene v ozadju (štetje korakov, obvestila), takrat pa zaklenjeni Keychain ne izda žetona — aplikacija je to razumela kot »ni prijave«. Zdaj zaklenjen telefon nikoli ne pomeni odjave; žeton je berljiv po prvem odklepu telefona, obstoječi se ob naslednjem zagonu samodejno premaknejo.
**Zakaj šteje:** otrok skrbi za ljubljenčka vsak dan — vsaka nepotrebna odjava pomeni, da mora starš znova ustvariti kodo.
**Za starše:** »Ko se otrok enkrat prijavi, ostane prijavljen, dokler se sam ne odjavi.« **Za vlagatelje:** napako smo našli v 15 minutah iz enega posnetka zaslona; popravek gre uporabnikom brez nove verzije v trgovini (OTA).

## 2026-10-15 — Madžarski kratkodlaki ptičar (vižla): dvaindvajseta pasma po dvajsetih (M5-R10-40)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **madžarskega kratkodlakega ptičarja (vižlo)** (35. mesto). Šestintrideseta plačljiva pasma psa; v izbirniku je za basetom. Odrasla vižla v igri potrebuje **12.000 korakov na dan** (The Royal Kennel Club: več kot 2 uri gibanja; PDSA: najmanj dve uri), starejša od 9 let 9.000; uči se hitreje kot mešanček (Coren: 25. mesto). Česanje enkrat na teden, opozorilo »počakaj s sprehodom« po obroku in socializacija mladička so del izziva od prvega dne.

**Zakaj je pomembno:** Vižla je čudovit, ljubeč pes, ki pa zahteva veliko: dve uri gibanja na dan, družbo skoraj ves dan (PDSA: rada ima ljudi in težko ostaja sama) in izkušenega lastnika. PDSA je ne priporoča za dom z zelo majhnimi otroki in opozarja na močan lovski nagon. Prav takšno pasmo je vredno najprej »preizkusiti« — 12.000 korakov vsak dan 12 tednov pove več kot fotografija.

**Številke:** 9 novih virov (S326–S334), 1 migracija, brez nove oznake, nov izvor FCI (Madžarska), 3 novi ključi zdravja v registru (entropij, avtoimunske bolezni, nagnjenost k vnetju ušes), 3 + 6 oznak v izbirniku, 3 zgrajene potrebe z virom (česanje 1×/teden, premor po obroku, socializacija) in 3 zapisane za kasneje (kremplji, ušesa, zobje — *načrt*). Meja starejšega 108 mesecev je začasna (spodnja meja RKC »več kot 12 let«).

**Kako povedati:**
- 👩 Starši: »Vižla potrebuje vsak dan okoli dve uri gibanja in skoraj ves dan družbo. V PetPrepu boste videli, ali otrok zmore 12.000 korakov na dan 12 tednov zapored, preden se odločite za pravega psa.«
- 🧒 Otroci: »Vižla je zlato-rdeč, hiter in pameten pes. Vsak dan gresta na dolg sprehod, po obroku malo počakaš, enkrat na teden ga počešeš — in hitro se uči!«
- 💼 Investitorji: »Dvaindvajseta pasma, ki jo je sistem sam izbral po javni lestvici AKC — z viri, testi in pregledom, brez ročnega dela.«
- 🤝 Partnerji (veterinarji, vzreditelji): »Pri vižli PetPrep omenja displazijo kolkov, entropij, epilepsijo, avtoimunske bolezni, nekatere vrste raka, ščitnico, zasuk želodca in vnetja ušes — brez statistik; staršem svetuje, naj vzreditelja vprašajo za slikanje kolkov in komolcev staršev.«
- 📣 Omrežja: vižlo **lahko objavljamo** (RKC Breed Watch kategorija 1, brez točk o dobrobiti), rdečkasto zlato, z naravnim repom; nikoli kot psa za majhne otroke ali začetnike.
- 🛠 Tehnično: »Brez novega ključa oznak; česanje, opozorilo po obroku in socializacija so samo nove vrstice v `breed_stage_params`; AI videz dobi novo lastnost psa `nose` (nos iste barve kot dlaka); izvoz registra dobi nov izvor FCI `HU`.«

---

## 2026-10-15 — Baset: enaindvajseta pasma po dvajsetih (M5-R10-39)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **baseta** (34. mesto). Petintrideseta plačljiva pasma psa; v izbirniku je za belgijskim ovčarjem malinois z namigom »česanje 1× na teden«.

**Zakaj je pomembno:** Baset je miren, potrpežljiv družinski pes (PDSA: z otroki se zelo dobro razume), a je hkrati pasma, pri kateri The Royal Kennel Club sodnike na razstavah prosi za posebno pozornost (Breed Watch kategorija 3: veke, predolga ušesa, vnetje kožnih gub, odvečna koža, prekomerna teža). Zato v PetPrepu nosi dve mirni oznaki o dobrobiti, AI pa ga vedno pokaže z zmernimi potezami — brez pretirano dolgih ušes, povešenih vek in globokih gub. Družina pred nakupom vidi tudi nego, ki je vsak dan resnična: kratek sprehod (do ene ure), premor po obroku zaradi nevarnosti zasuka želodca in tedensko česanje.

**Številke:** 7 novih virov (S319–S325) in 1 nov vir za seznam testov vzreditelja (K23), 1 migracija, brez nove oznake, 3 novi ključi zdravja v registru (zavihane veke, glavkom, vnetje kožnih gub), 3 + 6 oznak v izbirniku, 3 zgrajene potrebe z virom (česanje 1× na teden, opozorilo po obroku, socializacija) in 3 v načrtu (pregled kožnih gub, striženje krempljev, pregled ušes in kopanje), dnevni cilj 6.000 korakov (starejši 4.500), meja starejšega psa 90 mesecev (začasno), učenje 0,5×.

**Kako povedati:**
- 👩 Starši: »Baset je potrpežljiv in rad ima otroke, a rad je in se hitro zredi, potrebuje družbo in vsak dan pregled kožnih gub. V PetPrepu boste videli, ali otrok vsak dan zmore sprehod, počaka po obroku in ga redno počeše, preden se odločite za pravega.«
- 🧒 Otroci: »Baset ima dolga mehka ušesa in odličen nos. Vsak dan ga pelji na sprehod, po obroku malo počakaj, enkrat na teden ga počeši — in ne pozabi: pri učenju potrebuje več potrpežljivosti!«
- 💼 Investitorji: »Enaindvajseta pasma, ki jo je sistem sam izbral po javni lestvici AKC; pasme s skrbmi za dobrobit dobijo mirne oznake in AI z zmernimi potezami — brez ugibanja in brez obljub o zdravju.«
- 🤝 Partnerji (veterinarji, vzreditelji): »Pri basetu PetPrep omenja zavihane veke, glavkom, vnetje kožnih gub, zasuk želodca, bolezen medvretenčnih ploščic, vnetja ušes in prekomerno težo — brez statistik; staršem svetuje, naj vzreditelja vprašajo za uradni DNA-test The Royal Kennel Club za glavkom (POAG).«
- 📣 Omrežja: baseta **lahko objavljamo** (ni pes s sploščenim obrazom), trobarvnega ali limonasto-belega, z zmernimi ušesi in tesnimi vekami; nikoli s pretirano dolgimi ušesi, povešenimi vekami ali gubami kot »luštno«.
- 🛠 Tehnično: »Brez novega ključa oznak; česanje, opozorilo po obroku in socializacija so samo nove vrstice v `breed_stage_params`; AI videz dobi novo lastnost psa `skin` za zmerne gube; meja starejšega 90 iz spodnje meje The Royal Kennel Club je začasna (na seznamu za Davida).«

---

## 2026-10-14 — Ko posodobimo strežnik, aplikacija ostane mirna (M5-F13)

**Kaj se je zgodilo:** Ob vsaki posodobitvi strežnika (nekaj minut) je aplikacija prej »izgubila povezavo« in izgledala pokvarjeno. Zdaj ostanejo zadnji podatki na zaslonu, pokaže se majhna mirna pasica »Posodabljamo PetPrep — takoj smo nazaj.«, aplikacija sama počaka (kolikor strežnik reče, običajno 15 s) in se ob vrnitvi sama osveži — tudi živa povezava s kužkom. Dejanje, ki ga otrok tapne med posodobitvijo, se ne pošlje dvakrat; otrok dobi prijazno »Poskusi čez trenutek«.

**Zakaj je pomembno:** Strežnik posodabljamo pogosto (vsaka sprememba gre samodejno v produkcijo). Otrok ali starš tega ne sme občutiti kot napako — brez odjave, brez rdečih opozoril, brez slepih ulic.

**Kako povedati:**
- 👩 Starši: »Ko PetPrep posodabljamo, aplikacija za trenutek pokaže 'Posodabljamo PetPrep' in nadaljuje sama — nič se ne izgubi.«
- 🧒 Otroci: »Če piše 'Posodabljamo PetPrep', kuža samo malo počaka. Takoj smo nazaj!«
- 🛠 Tehnično: »503 iz Laravelovega vzdrževalnega načina = stanje 'posodabljamo' (ne napaka); TanStack Query ponavlja po `Retry-After`, `GET /up` sonda, ob vrnitvi `invalidateQueries`; Reverb: ponovna avtorizacija kanala z backoffom in osvežitev po ponovni naročnini. Mutacije se ne ponavljajo samodejno. Samo JS — posodobitev OTA, prstni odtis nespremenjen.«

---

## 2026-10-14 — Posodobitev brez »smo v vzdrževanju« (D19)

**Kaj se je zgodilo:** Deploy zdaj najprej vpraša bazo, ali nova različica prinaša spremembe sheme. Če ne, strežnik ne gre v način vzdrževanja: zamenja delavce, nato aplikacijo, spletni strežnik (Caddy) pa med tem do 10 sekund počaka nanjo, namesto da bi vrnil napako. Strežnika za sprotne posodobitve (Reverb) in Caddy pusti pri miru, kadar se njune nastavitve niso spremenile.

**Zakaj je pomembno:** Prej je vsak deploy za minuto ali več vračal »503« in prekinil povezavo vseh telefonov. Zdaj sprememba brez migracije pomeni le nekaj sekund preklopa. Ali odprte povezave telefonov res ostanejo, bomo preverili ob prvem pravem deployu (načrt).

**Kako povedati:**
- 👩 Starši: »Ko izboljšamo aplikacijo, je ne ugasnemo več za minuto — večina posodobitev gre mimo skoraj neopazno.«
- 🛠 Tehnično: »`migrate:status --pending=3` z novo sliko pred vzdrževanjem; Reverb in Caddy se ne zaženeta znova, ko se prstni odtis njunih vhodov (config, composer.lock, public/, Caddyfile, .env, osnovna slika) ne spremeni; Caddy `lb_try_duration 10s`; 333 preverjanj v testni skripti.«

---

## 2026-10-14 — Produkcija se spreminja samo, ko se tako odločimo (D18)

**Kaj se je zgodilo:** Združena koda na `main` zdaj sproži samo teste. Produkcijski strežnik, na katerem so družine, posodobimo ročno z enim klikom v GitHubu (Run workflow → `production`); posodobitev aplikacije (OTA) gre ven šele za tem. Razvojni strežnik smo zaenkrat preložili.

**Zakaj je pomembno:** Do zdaj je šla vsaka združena sprememba takoj v produkcijo — tudi več kot desetkrat na dan, tudi samodejno dodane pasme — in vsakič je aplikacija na telefonu za trenutek izgubila povezavo. Zdaj družine dobijo posodobitev v miru in v enem kosu.

**Kako povedati:**
- 👩 Starši: »Vaša aplikacija se posodobi samo, ko je posodobitev preverjena in jo izdamo — ne vsakič, ko programer kaj spremeni.«
- 💼 Investitorji: »Ročna odobritev vsake produkcijske izdaje — standardna praksa pred javnim zagonom.«
- 🛠 Tehnično: »Push na `main` = samo CI; deploy samo `workflow_dispatch` s `target=production`, deploy skripta zavrne napačen strežnik (`--expect-domain`); 236 + 285 avtomatskih preverjanj.«

---

## 2026-10-14 — Belgijski ovčar malinois: dvajseta pasma po dvajsetih (M5-R10-38)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **belgijskega ovčarja malinois** (33. mesto). FCI pozna eno pasmo, belgijskega ovčarja, s štirimi sortami; v igri je samo kratkodlaki malinois. Štiriintrideseta plačljiva pasma psa; v izbirniku je za ameriškim koker španjelom z namigom »česanje 2× na teden«.

**Zakaj je pomembno:** Malinois je zahteven pes: The Royal Kennel Club piše, da potrebuje več kot 2 uri gibanja na dan, American Kennel Club pa, da ni dobra izbira za prvega psa in da se najbolje znajde v družini s starejšimi, odgovornimi otroki; PetMD dodaja, da lahko »pase« malčke in ima močan lovski nagon. Prav za takšno pasmo je PetPrep najbolj koristen — družina pred nakupom vidi, koliko dela je res. Pri negi viri ne navedejo števila (The Royal Kennel Club »več kot enkrat na teden«, American Kennel Club in PetMD »občasno«), zato igra predlaga česanje 2× na teden in odločitev zapiše na seznam za Davida.

**Številke:** 7 novih virov (S312–S318), 1 migracija, brez nove oznake, 1 nov ključ zdravja (PRA) in nov izvor FCI (Belgija), 2 + 8 oznak v izbirniku, 2 zgrajeni potrebi z virom (česanje 2× na teden — predlog, socializacija) in 3 v načrtu (redno striženje krempljev, čiščenje ušes enkrat na mesec, vsakodnevna nega zob), dnevni cilj 12.000 korakov (starejši 9.000), meja starejšega psa 90 mesecev (začasno), učenje 1,5×.

**Kako povedati:**
- 👩 Starši: »Belgijski ovčar malinois ni pes za začetnike in ne za dom z majhnimi otroki — potrebuje več kot dve uri gibanja na dan in veliko miselnega dela. V PetPrepu boste videli, ali vaš otrok res vsak dan zmore 12.000 korakov in redno šolanje, preden se odločite za pravega.«
- 🧒 Otroci: »Malinois je pameten pes, poln energije, s pokončnimi ušesi in črno masko. Vsak dan ga pelji na dolg sprehod, z njim vadi v šoli in ga dvakrat na teden počeši!«
- 💼 Investitorji: »Dvajseta pasma, ki jo je sistem sam izbral po javni lestvici AKC; ko vir ne da številke, aplikacija predlaga vrednost, jo označi kot nepreverjeno in vprašanje zapiše za ustanovitelja, namesto da bi ugibala.«
- 🤝 Partnerji (veterinarji, vzreditelji): »Pri malinoisu PetPrep displazijo kolkov in komolcev, sivo mreno in dedno bolezen mrežnice (PRA) omenja le kot ozadje, brez statistik in obljub o zdravju; imenovanega testa za vzreditelja na strani The Royal Kennel Club nismo našli, zato ga ne navajamo.«
- 📣 Omrežja: malinoisa **lahko objavljamo** (ni pes s sploščenim obrazom), plav (fawn) s črno masko, z naravnimi pokončnimi ušesi in celim repom; nikoli kot pes za začetnike, nikoli z majhnimi otroki, nikoli kot pes čuvaj ali zaščitni pes.
- 🛠 Tehnično: »Brez novega ključa oznak; česanje (2× na teden, `verified=false`) in socializacija sta samo novi vrstici v `breed_stage_params`; meja starejšega 90 iz spodnje meje The Royal Kennel Club je začasna (na seznamu za Davida); izvoz registra dobi nov izvor FCI (Belgija / BE) in nov ključ zdravja `pra_inherited_blindness` — besedila na spletni strani pridejo s PR spletne strani.«

## 2026-10-14 — Barva psa in skupni AI mediji za plačljive pasme (M5-R21)

**Kaj se je zgodilo:** Starš pri plačljivi pasmi zdaj izbere tudi **barvo dlake** — samo barve, ki jih dovoljuje standard pasme (39 plačljivih pasem — 33 psov in 6 mačk — skupaj 178 barv; pri 3 pasmah je barva ena sama, zato izbire ni). Hkrati se je spremenilo, kako nastajajo slike in videi: dokler je v administraciji stikalo »Unikatni AI mediji za vsakega ljubljenčka« izklopljeno (privzeto), si vsi novi ljubljenčki iste pasme in barve **delijo en videz** — slike in videi se ustvarijo enkrat, ob prvem ljubljenčku, vsak naslednji (tudi v drugi družini) jih dobi takoj in brez novega klica AI. Ko je stikalo vklopljeno, ima vsak ljubljenček svoj unikaten videz kot doslej. Mešanček in domača mačka ostaneta na skupnem naboru 20 videzov (M4-10). Administrator lahko skupni videz ustvari znova; na novo nastanejo samo obdobja, v katerih so aktivni ljubljenčki, ostala obdržijo svoje slike.

**Zakaj je pomembno:** Unikaten nabor medijev stane ≈ 4,63 $ na kupljenega mladička plačljive pasme (slika 0,15 $ + 8 videov po 0,56 $) in podobno ob vsakem prehodu obdobja. S skupnimi mediji je to enkraten strošek na pasmo + barvo + obdobje, vsak nadaljnji nakup iste kombinacije pa ≈ 0 $ — za zagon to pomeni, da strošek AI ne raste z vsakim novim uporabnikom. Starš pa dobi psa take barve, kot si ga družina res želi.

**Številke:** 39 plačljivih pasem s seznamom barv (178 barv), 1 migracija (`pets.coat_colour`, `pet_looks.colour_key` z edinstvenim indeksom pasma + barva), 1 novo stikalo v administraciji (privzeto izklopljeno), 0 $ za drugo in vsako nadaljnjo žival iste pasme + barve, ko so mediji obdobja shranjeni. Dve družini, ki hkrati kupita isto pasmo in barvo, sprožita **eno** generiranje.

**Kako povedati:**
- 👩 Starši: »Izberete lahko barvo psa — samo barve, ki jih priznava standard pasme, zato je pes videti kot pravi predstavnik svoje pasme. Če imate dva psa iste pasme in barve, sta videti enaka.«
- 🧒 Otroci: »Izberi, ali bo tvoj labradorec črn, rumen ali čokoladen!«
- 💼 Investitorji: »Strošek AI medijev pri plačljivih pasmah ni več strošek na uporabnika, ampak enkraten strošek na kombinacijo pasma + barva + obdobje; unikatne medije lahko kadar koli vklopimo z enim stikalom.«
- 🤝 Partnerji (vzreditelji): »Izbirnik barv sledi standardu pasme — barv, ki jih standard izključuje, ni mogoče izbrati.«
- 📣 Omrežja: »Kakšne barve bo vaš kuža?« — prikaz izbirnika barv pri izbiri pasme (na telefonu še ni preverjeno).
- 🛠 Tehnično: »Skupni videz se ustvari z insert-or-ignore na delnem edinstvenem indeksu (pasma, barva), generiranje si prisvoji ena vrstica, ostali ljubljenčki počakajo in se povežejo, ko je datoteka shranjena; pasma brez seznama barv varno ostane pri skupnem videzu (barva iz uteži videza), nikoli nenamerno unikatna.«

---

## 2026-10-14 — Tudi proračun AI laboratorija v administraciji (M4-07c)

**Kaj se je zgodilo:** Na strani »Proračun za AI« je drugi razdelek za AI laboratorij (primerjave modelov in fotografije pasem za register na spletu): dnevni in mesečni proračun ter omejitev na en zagon, s prikazom porabe. Prej je bil samo v strežniški nastavitvi.

**Zakaj je pomembno:** Testiranje in samodejno dodajanje pasem imata svoj, od ljubljenčkov ločen proračun, ki ga zdaj spremenimo v minuti — denar za ljubljenčke ostane nedotaknjen.

**Kako povedati:**
- 🛠 Tehnično: »Oba proračuna v `app_settings`, primerjava neodvisna od vrstnega reda ključev v jsonb, shranjevanje obeh v eni transakciji.«

---

## 2026-10-14 — Varnostne kopije baze in medijev izven strežnika — pripravljene (D5)

**Kaj se je zgodilo:** Zgradili smo nočno varnostno kopijo, ki bazo ter vse AI slike in videe ljubljenčkov šifrirano pošlje v ločeno shrambo v drugem podatkovnem centru (restic na Hetzner Storage Box). Kopija baze je »vse ali nič« — nepopolna kopija se zavrže. Kopije hranimo **približno 35 dni** (vsi posnetki zadnjih 35 dni), zato podatki izbrisane družine iz kopij izginejo najkasneje v 35 dneh. *Začne teči, ko David nastavi shrambo (enkratna nastavitev); prvi preizkus obnove sledi takrat.*

**Zakaj je pomembno:** Doslej so bile kopije baze na istem disku kot baza, slike in videi pa sploh niso imeli kopije. Če bi disk odpovedal, bi družine izgubile zgodovino svojega ljubljenčka, mi pa bi morali vse AI medije plačati še enkrat.

**Številke:** 1 skripta, 41 avtomatskih preverjanj; hramba ≈ 35 dni; posodablja se samo novo (inkrementalno).

**Kako povedati** *(šele ko teče in je obnova preizkušena)*:
- 👩 Starši: »Slike in videi vašega ljubljenčka ter napredek otroka so vsako noč shranjeni tudi na drugem mestu. Ko račun izbrišete, iz varnostnih kopij izginejo najkasneje v 35 dneh.«
- 💼 Investitorji: »Šifrirane nočne kopije v drugem podatkovnem centru z dokumentiranim postopkom obnove.«
- 🛠 Tehnično: »restic v Dockerju, pg_dump prek stdin z oznako db-pending → db, media volumen samo za branje, ops ključavnica samo za dump, časovne omejitve, healthcheck ping.«

---

## 2026-10-14 — Ameriški koker španjel: devetnajsta pasma po dvajsetih (M5-R10-37)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **ameriškega koker španjela** (32. mesto; v ZDA mu rečejo kar »Cocker Spaniel«, angleški koker španjel je na 36. mestu). Triintrideseta plačljiva pasma psa; v izbirniku je za bretonskim ptičarjem z namigom »česanje vsak dan«.

**Zakaj je pomembno:** Ameriški koker je prijazen družinski pes, dober z otroki in drugimi živalmi (PetMD, VCA, American Kennel Club), a njegova dolga svilnata dlaka zahteva veliko dela: The Royal Kennel Club piše, da ga je treba česati vsak dan, VCA pa, da potrebuje frizerja enkrat na mesec in tedenski pregled ušes. Viri se ne razhajajo le pri negi, temveč tudi pri gibanju: The Royal Kennel Club piše »več kot 2 uri na dan«, American Kennel Club in PetMD pa, da ne potrebuje veliko gibanja. Igra po pravilu vzame številko The Royal Kennel Club, oznake za gibanje pa ne pokaže; odločitev je na seznamu za Davida.

**Številke:** 9 novih virov (S303–S311), 1 migracija, brez nove oznake in brez novega ključa zdravja, 4 testi za vzreditelja (The Royal Kennel Club: genetska raznolikost, oči, DNK prcd-PRA, kolki), 3 + 3 oznake v izbirniku, 2 zgrajeni potrebi z virom (česanje vsak dan, socializacija) in 2 v načrtu (frizer enkrat na mesec, tedenski pregled ušes), dnevni cilj 12.000 korakov (starejši 9.000), meja starejšega psa 90 mesecev (začasno), učenje 1,5×.

**Kako povedati:**
- 👩 Starši: »Ameriški koker španjel je prijazen z otroki in drugimi živalmi, a njegovo dlako je treba česati vsak dan. V PetPrepu boste videli, ali vaš otrok res vsak dan zmore počesati psa in z njim prehoditi 12.000 korakov, preden se odločite za pravega.«
- 🧒 Otroci: »Ameriški koker španjel ima dolga, mehka ušesa in svilnato dlako. Vsak dan ga počeši, pelji na sprehod — in pazi, da ne poje preveč priboljškov!«
- 💼 Investitorji: »Devetnajsta pasma, ki jo je sistem sam izbral po javni lestvici AKC; ko si viri nasprotujejo (gibanje, pogostost česanja), aplikacija uporabi pravilo in nasprotje zapiše kot odprto vprašanje, namesto da bi ugibala.«
- 🤝 Partnerji (veterinarji, vzreditelji): »Pri ameriškem kokerju PetPrep navaja teste staršev, ki jih priporoča The Royal Kennel Club (pregled oči, test DNK za PRA, kolki, genetska raznolikost); vnetja ušes, kože, displazijo kolkov in von Willebrandovo bolezen omenjamo le kot ozadje, brez statistik in obljub o zdravju.«
- 📣 Omrežja: ameriškega kokerja **lahko objavljamo** (ni pes s sploščenim obrazom), plav (buff) z naravnim repom; nikoli kot »pes brez dela z nego« in nikoli zamenjan z angleškim kokerjem.
- 🛠 Tehnično: »Brez novega ključa oznak ali zdravja; česanje (7× na teden) in socializacija sta samo novi vrstici v `breed_stage_params`; meja starejšega 90 iz spodnje meje The Royal Kennel Club je začasna (na seznamu za Davida); izvoz registra brez novih ključev — besedila na spletni strani so že pripravljena.«

---

## 2026-10-14 — Proračun za AI se zdaj nastavi z enim klikom (M4-07b)

**Kaj se je zgodilo:** Nov kuža (angleški buldog) je dobil sliko, videov pa ne. Razlog ni bila napaka, temveč varovalka: dnevni proračun za AI (5 $) je bil porabljen — en kupljen pes s polnim naborom videov stane okoli 4,63 $ (slika ~0,15 $ + 8 videov po ~0,56 $). Doslej je bilo za dvig limita treba na strežnik in ponovno zagnati aplikacijo. Zdaj ima administracija stran **»Proračun za AI«**: dnevni in mesečni limit, poraba danes in ta mesec, zgodovina sprememb in gumb, ki zavrnjene medije takoj pošlje znova.

**Zakaj je pomembno:** Med beto (~20 družin) bo vsak nakup izziva porabil skoraj ves dnevni limit. Limit lahko zdaj dvignemo v minuti, brez dostopa do strežnika — in ga z 0 tudi v trenutku ustavimo. Ljubljenček brez medijev medtem vedno deluje naprej (varovalka zapre samo AI, ne igre).

**Številke:** 5 $ / dan in 50 $ / mesec privzeto; ena slika ≈ 0,15 $, en 5-sekundni video ≈ 0,56 $; meje obrazca 500 $ / dan in 5000 $ / mesec (zaščita pred tipkarsko napako); 19 novih testov Pest.

**Kako povedati:**
- 💼 Investitorji: »Stroške AI nadzorujemo pri vsakem klicu: ocena pred klicem, dnevni in mesečni limit, ki ga lastnik spremeni v minuti, in samodejni ponovni poskus naslednjo noč. Brez presenečenj na računu.«
- 🛠 Tehnično: »Limit je v `app_settings` (predpomnilnik 60 s, revizija sprememb), `AiSpendGuard` ga bere pred vsako rezervacijo; `.env` ostane privzeta vrednost.«
- 👩 Starši: (ni za starše — notranja administracija.)

---

## 2026-10-14 — Bretonski ptičar: osemnajsta pasma po dvajsetih (M5-R10-36)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **bretonskega ptičarja** (»Brittany«, v Franciji »epagneul breton«; 31. mesto). Dvaintrideseta plačljiva pasma psa; v izbirniku je zdaj 33 psov (z mešančkom). Srednje velik francoski ptičar, najmanjši med ptičarji (po standardu RKC 48–51 cm za psa in 47–50 cm za psico, 13,6–18,1 kg po standardu American Kennel Club): več kot dve uri gibanja na dan (12.000 korakov za odraslega psa, 9.000 za starejšega), česanje 1× na teden in tedenska »Nova izkušnja« za mladička.

**Zakaj je pomembno:** Bretonski ptičar je nežen in potrpežljiv z otroki, a je lovski pes z veliko energije: The Royal Kennel Club piše, da potrebuje več kot dve uri gibanja na dan, American Kennel Club, da potrebuje veliko gibanja in miselne zaposlitve, PetMD pa, da ne mara biti dolgo sam in da ima močan lovski nagon. Zato v izbirniku dobi oznake »aktivno družino«, »družinsko življenje« in »družino z otroki«, a tudi »vsak dan potrebuje veliko gibanja«, »potrebuje miselne izzive«, »rad ima družbo«, »izpada mu dlaka« in »močan lovski nagon — lahko lovi manjše živali« — s 12.000 koraki na dan je med najzahtevnejšimi psi v 12-tedenskem izzivu. Mejo starejšega psa (7 let in 6 mesecev) je sistem vzel iz spodnje meje »več kot 10 let« (The Royal Kennel Club), ker velike britanske raziskave življenjske dobe (McMillan 2024) v tem zagonu ni mogel prebrati — meja je **začasna** in čaka Davida. Pasma **sme biti v marketingu** (ni pes s sploščenim obrazom, Breed Watch kategorija 1), a nikoli kot miren hišni pes in nikoli s kupiranim repom kot ciljem. Striženja krempljev (enkrat na mesec po potrebi) in čiščenja ušes (American Kennel Club, PetMD) igra še ne vodi — *načrt* (M5-R19, M5-R20).

**Številke:** 7 novih virov (S296–S302), 1 migracija, brez nove oznake, 1 nov ključ zdravja v registru (siva mrena, brez statistik), brez testov za vzreditelja (The Royal Kennel Club jih za pasmo ne navaja), 3 + 5 oznak v izbirniku, 2 zgrajeni potrebi z virom (česanje 1× na teden, socializacija — zdaj 22 pasem s citatom vira o socializaciji) in 2 v načrtu (kremplji, ušesa), dnevni cilj 12.000 korakov, učenje 1,5×, meja starejšega 90 mesecev (začasno), 33 psov v izbirniku (32 plačljivih + mešanček); testi: nov `BrittanyBreedTest`, izvoz registra 60 testov, 3.107 testov Pest in 2.539 testov Jest zelenih. Portret in stran v registru sledita po objavi (do naslednje izdaje aplikacije stran kaže »Kmalu«). Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Bretonski ptičar je nežen z otroki, a potrebuje več kot dve uri gibanja na dan in ne mara biti dolgo sam. V PetPrepu boste videli, ali vaš otrok res vsak dan zmore z njim prehoditi 12.000 korakov, preden se odločite za pravega.«
- 🧒 Otroci: »Bretonski ptičar je oranžno-bel lovski pes, pogosto z naravno kratkim repom. Rad teče, rad se uči in ne mara biti sam — greš z njim na dolg sprehod?«
- 💼 Investitorji: »Osemnajsta pasma, ki jo je sistem sam izbral po javni lestvici AKC; vse vrednosti po potrjenih pravilih in z viri; odprta vprašanja (začasna meja starejšega psa, česanje 1× proti RKC »več kot enkrat na teden«, oznaki za druge ljubljenčke in pogosto česanje) so zapisana za ustanovitelja.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri bretonskem ptičarju ne ugiba: ker The Royal Kennel Club za pasmo ne navaja testov staršev, jih ne navajamo niti mi; displazijo kolkov, epilepsijo, hipotiroidizem in sivo mreno (PetMD) omenjamo samo kot ozadje, brez obljub o zdravju.«
- 📣 Omrežja: bretonskega ptičarja **lahko objavljamo** (ni pes s sploščenim obrazom), oranžno-bel z naravno kratkim repom; nikoli kot »miren hišni pes« in nikoli s kupiranim repom kot ciljem.
- 🛠 Tehnično: »Brez novega ključa oznak; česanje (1× na teden) in socializacija sta samo novi vrstici v `breed_stage_params`; meja starejšega 90 iz spodnje meje RKC je začasna (na seznamu za Davida); izvoz registra dobi en nov ključ zdravja (`cataracts`), seznam testov za vzreditelja je pošteno `not_found`.«

---

## 2026-10-14 — Šetlandski ovčar: sedemnajsta pasma po dvajsetih (M5-R10-35)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **šetlandskega ovčarja** ali »sheltieja« (29. mesto; 30. mesto, border collie, je v aplikaciji že od začetka). Enaintrideseta plačljiva pasma psa; v izbirniku je zdaj 32 psov (z mešančkom). Majhen ovčarski pes iz Velike Britanije (po standardu FCI idealno 37 cm za psa in 35,5 cm za psico, 6,8–11,3 kg po American Kennel Club): približno ena ura gibanja na dan (RKC: do ene ure; 6.000 korakov za odraslega psa, 4.500 za starejšega), česanje vsak dan in tedenska »Nova izkušnja« za mladička.

**Zakaj je pomembno:** Sheltie je nežen družinski pes, a z dvojno dlako in pastirskim nagonom: The Royal Kennel Club in PDSA pišeta, da ga je treba česati vsak dan, American Kennel Club pa, da potrebuje redno telesno in miselno zaposlitev in da se zaradi pastirskega nagona najbolje znajde s starejšimi otroki. Zato v izbirniku dobi oznaki »družinsko življenje« in »družino z otroki«, a tudi »potrebuje miselne izzive«, »pri igri lahko »pase« otroke«, »potrebuje česanje večkrat na teden« in »izpada mu dlaka« — česanje vsak dan je tako ena najpogostejših rutin v 12-tedenskem izzivu. Mejo starejšega psa (7 let in 6 mesecev) je sistem tokrat vzel iz spodnje meje »več kot 10 let« (The Royal Kennel Club, PDSA), ker velike britanske raziskave življenjske dobe (McMillan 2024) v tem zagonu ni mogel prebrati — meja je **začasna** in čaka Davida. Pasma **sme biti v marketingu** (ni pes s sploščenim obrazom), a nikoli kot pretežno bel dvojni merle in nikoli kot tih pes (American Kennel Club: »very vocal«). Striženja krempljev in dlake med blazinicami tačk (American Kennel Club) igra še ne vodi — *načrt* (M5-R19).

**Številke:** 7 novih virov (S289–S295), 1 migracija, brez nove oznake, 1 nov ključ zdravja v registru (brez statistik), 3 novi ključi testov DNK za vzreditelja, 2 + 4 oznake v izbirniku, 2 zgrajeni potrebi z virom (česanje vsak dan, socializacija) in 1 v načrtu (kremplji), dnevni cilj 6.000 korakov, učenje 1,8×, meja starejšega 90 mesecev (začasno), 32 psov v izbirniku (31 plačljivih + mešanček); testi: nov `ShetlandSheepdogBreedTest`, izvoz registra 59 testov, 3.080 testov Pest in 2.530 testov Jest zelenih. Portret in stran v registru sledita po objavi (do naslednje izdaje aplikacije stran kaže »Kmalu«). Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Sheltie je nežen družinski pes, a njegova dolga dlaka potrebuje česanje vsak dan, sam pa potrebuje tudi miselne izzive. V PetPrepu boste videli, ali vaš otrok res vsak dan zmore počesati psa in z njim prehoditi 6.000 korakov, preden se odločite za pravega.«
- 🧒 Otroci: »Sheltie je majhen, pameten ovčar s puhasto grivo. Vsak dan ga počeši, pelji na sprehod in ga nauči kaj novega!«
- 💼 Investitorji: »Sedemnajsta pasma, ki jo je sistem sam izbral po javni lestvici AKC; vse vrednosti po potrjenih pravilih in z viri; odprta vprašanja (začasna meja starejšega psa, Breed Watch brez imenovane točke) so zapisana za ustanovitelja.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri sheltieju pokaže teste staršev po The Royal Kennel Club — genetsko raznolikost in pregled oči z leglom kot minimum ter teste DNK (CEA/CH, MDR1, dve obliki PRA, von Willebrandova bolezen) in pregled komolcev in kolkov kot najboljšo prakso — brez obljub o zdravju.«
- 📣 Omrežja: sheltieja **lahko objavljamo** (ni pes s sploščenim obrazom), sable z belim ovratnikom; nikoli pretežno bel dvojni merle in nikoli kot »tih pes«.
- 🛠 Tehnično: »Brez novega ključa oznak; česanje (7× na teden) in socializacija sta samo novi vrstici v `breed_stage_params`; meja starejšega 90 iz spodnje meje RKC je začasna (na seznamu za Davida); izvoz registra dobi en nov ključ zdravja (`collie_eye_pra`) in tri nove ključe testov za vzreditelja.«

---

## 2026-10-14 — Angleški springer španjel: šestnajsta pasma po dvajsetih (M5-R10-34)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **angleškega springer španjela** (28. mesto). Trideseta plačljiva pasma psa; v izbirniku je zdaj 31 psov (z mešančkom). Srednje velik lovski pes iz Velike Britanije (18–23 kg, približno 51 cm): več kot 2 uri gibanja na dan (12.000 korakov za odraslega psa, 9.000 za starejšega), česanje 2× na teden in tedenska »Nova izkušnja« za mladička.

**Zakaj je pomembno:** Springer je prijazen družinski pes, a z veliko energije: The Royal Kennel Club in PDSA pišeta »več kot 2 uri gibanja na dan«, American Kennel Club pa, da ga ne smete dolgo puščati samega. Zato v izbirniku dobi oznake »aktivna družina«, »družinsko življenje«, »z otroki« in »z drugimi ljubljenčki«, a tudi »vsak dan potrebuje veliko gibanja« in »rad ima družbo«. Mejo starejšega psa (10 let in 2 meseca) je sistem izračunal iz velike britanske raziskave življenjske dobe (McMillan 2024, mediana 13,5 leta) po potrjenem pravilu — tokrat brez predloga za Davida. The Royal Kennel Club pasmi ne pripisuje posebnih skrbi za dobrobit (Breed Watch kategorija 1), zato **sme biti v marketingu** — brez obljub o zdravju in nikoli brez omembe 2 ur gibanja na dan. Striženja pri frizerju (vsake 3 mesece, PDSA) in striženja krempljev (American Kennel Club) igra še ne vodi — *načrt* (M5-R18, M5-R19).

**Številke:** 8 novih virov (S281–S288), 1 migracija, brez nove oznake, 1 nov ključ zdravja v registru (brez statistik), 5 novih ključev testov DNK za vzreditelja, 4 + 4 oznake v izbirniku, 2 zgrajeni potrebi z virom (česanje, socializacija) in 2 v načrtu (frizer; kremplji), dnevni cilj 12.000 korakov, učenje 1,5×, meja starejšega 122 mesecev, 31 psov v izbirniku (30 plačljivih + mešanček); testi: nov `EnglishSpringerSpanielBreedTest`, izvoz registra 58 / 58, 3.036 testov Pest in 2.487 testov Jest zelenih. Portret in stran v registru sledita po objavi (do naslednje izdaje aplikacije stran kaže »Kmalu«). Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Springer je čudovit družinski pes, a potrebuje več kot dve uri gibanja na dan in družbo. V PetPrepu boste videli, ali vaš otrok res vsak dan zmore 12.000 korakov s psom, preden se odločite za pravega.«
- 🧒 Otroci: »Springer obožuje sprehode in igro — in tebe! Vsak dan ga pelji daleč na sprehod in ga dvakrat na teden počeši.«
- 💼 Investitorji: »Šestnajsta pasma, ki jo je sistem sam izbral po javni lestvici AKC; vse vrednosti po potrjenih pravilih in z viri, brez novega odprtega vprašanja za ustanovitelja.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri springerju pokaže teste staršev po The Royal Kennel Club — kolke, komolce, oči z gonioskopijo ter teste DNK (AMS, DAMS, fukozidoza, PFK, PRA) — brez obljub o zdravju.«
- 📣 Omrežja: springerja **lahko objavljamo** (ni pasma s skrbjo za dobrobit), jetrno-bel z naravnim repom; nikoli ne skrivamo, da potrebuje več kot 2 uri gibanja na dan.
- 🛠 Tehnično: »Brez novega ključa oznak; česanje in socializacija sta samo novi vrstici v `breed_stage_params`; meja starejšega 122 iz McMillan 2024 je potrjena (`verified=true`); izvoz registra dobi en nov ključ zdravja in pet novih ključev testov za vzreditelja.«

---

## 2026-10-14 — En telefon za starša in otroka (M2-11)

**Kaj:** starš na nadzorni plošči tapne »Igraj kot Maja« in izroči telefon — brez kode, brez drugega telefona. Nazaj pride s svojo prijavo (geslo ali Google / Apple), zato otrok do starševske plošče ne more. Na skupnem telefonu se koraki štejejo samo, dokler je izbran otrokov profil, otroku prihajajo njegovi opomniki, staršu pa njegova obvestila le, ko je prijavljen. Enako velja za odrasle, ki preizkušajo pasmo sami.
**Zakaj:** David pri testiranju na enem telefonu ni mogel nazaj k staršu; veliko družin (in vsi, ki preizkušajo pasmo zase) ima en telefon.
**Kako povedati:** 👩 »En telefon je dovolj — preklopite na otroka z enim dotikom.« · 💼 nižji prag za začetek (ni treba drugega telefona) · 🛠 deljena seja na otroka, časovna okna korakov, preklic žetona starša.

---

## 2026-10-13 — Curio, maskota PetPrepa, na TikToku

- **Kaj:** znak »Radovednež« iz logotipa je postal 3D lik Curio (DNA, referenčni list, profilna slika). Trije reeli: »Meet Curio«, »Feeding time« in zgodba »The Promise« (Day 1 vs Day 14). Prva dva sta dobila ~350–600 ogledov in skoraj nič sledilcev.
- **Zakaj je pomembno:** brez zgodbe in brez enotne vloge lika ljudje gledajo, a ne sledijo. Odločitev: Curio je vedno ljubljenček, format je serija z obljubo nadaljevanja.
- **Za koga:** starši (prepoznavna obljuba otroka), investitorji (organski kanal z nizkimi stroški: slike brezplačno, video ~9 kreditov Higgsfield na posnetek).
## 2026-10-13 — Čivava: petnajsta pasma po dvajsetih (M5-R10-33)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **čivavo** (27. mesto; havanski bišon in sibirski haski z 25. in 26. mesta sta že v aplikaciji). Devetindvajseta plačljiva pasma psa; v izbirniku je zdaj 30 psov (z mešančkom). Igra gradi kratkodlako čivavo (1,8–2,7 kg): pol ure gibanja na dan (3.000 korakov za odraslega psa, 2.300 za starejšega), česanje 1× na teden, opozorilo »počakaj s sprehodom« eno uro po obroku in tedenska »Nova izkušnja« za mladička.

**Zakaj je pomembno:** Čivava je drobna, a zahtevna: viri (PDSA, American Kennel Club) pravijo, da ni za družine z majhnimi otroki in da težko ostane sama — zato v izbirniku dobi oznaki »majhen pes — bolje za starejše otroke« in »rad ima družbo«, ne pa »družinsko življenje«. Edina velika britanska raziskava o čivavah (VetCompass) zajema predvsem mlade pse in sama opozarja, da je njena srednja (mediana) starost ob smrti zato prenizka; sistem te številke ni slepo uporabil, ampak je mejo starejšega psa (9 let) predlagal iz »več kot 12 let« (The Royal Kennel Club, PDSA) in jo označil kot **predlog za Davida**. Ni pes s sploščenim obrazom, zato **sme biti v marketingu** — nikoli z otroki ali kot modni dodatek (Royal Veterinary College odsvetuje nakup »na hitro ali kot dodatek«). Nege zob ter čiščenja ušes in kopanja igra še ne vodi — *načrt* (M5-R15, nova M5-R20).

**Številke:** 9 novih virov (S272–S280), 1 migracija, brez nove oznake, 5 novih ključev zdravja v registru (brez statistik), 2 + 3 oznake v izbirniku, 3 zgrajene potrebe z virom (česanje, premor po obroku, socializacija) in 2 v načrtu (zobje; ušesa in kopanje), dnevni cilj 3.000 korakov, učenje 0,7×, meja starejšega 108 mesecev (predlog Claude — odprto za Davida), 30 psov v izbirniku (29 plačljivih + mešanček); testi: Pest 2.922 testov, Jest 157 skupin / 2.381 testov, izvoz registra 57 / 57. Portret in stran v registru sledita v ločenih PR. Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Čivava je majhna, a ni igračka: potrebuje nekoga doma skoraj ves čas, nežne otroke in vsak dan pol ure gibanja. V PetPrepu boste videli, ali vaš otrok zmore skrb tudi za takega malčka, preden se odločite za pravega.«
- 🧒 Otroci: »Čivava je drobcena, zato je ne dvigaj kar tako — rada ima mir in družbo. Vsak dan jo pelji na sprehod in jo enkrat na teden počeši!«
- 💼 Investitorji: »Petnajsta pasma, ki jo je sistem sam izbral po javni lestvici AKC — in sam opazil, da edina raziskava o življenjski dobi zaradi mlade populacije daje prenizko številko, zato je mejo predlagal ustanovitelju, namesto da bi jo slepo uporabil.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri čivavi pokaže teste staršev — presejanje CM/SM, pregled oči, kolkov, srca in pogačice — in opozori, da so bolezni zob pri čivavah pogoste, brez obljub o zdravju.«
- 📣 Omrežja: čivavo **lahko objavljamo** (ni pes s sploščenim obrazom, nikoli merle), nikoli z otroki ali kot modni dodatek.
- 🛠 Tehnično: »Brez novega ključa oznak; česanje, premor po obroku in socializacija so samo nove vrstice v `breed_stage_params`; meja starejšega in prihod starejšega sta `verified=false`; izvoz registra dobi izvor FCI Mehika in pet novih ključev zdravja.«

---

## 2026-10-13 — Izbris računa prekliče tudi prijavo z Apple (M2-10c)

**Kaj:** ko starš, ki se prijavlja z Apple, izbriše račun, strežnik v ozadju pri Applu prekliče žetone (Apple REST `/auth/token` + `/auth/revoke`, lasten podpis ES256 brez dodatne knjižnice, ločena čakalna vrsta `auth`, ker koda velja le 5 minut). Testi: 28 novih, vsi zeleni.
**Zakaj:** App Store (smernica 5.1.1(v)) to zahteva za vsako aplikacijo s prijavo z Apple — brez tega bi bila oddaja zavrnjena.
**Kako povedati:** 👩 »Ko izbrišete račun, izbrišemo vse — tudi povezavo z vašim Apple ID-jem.« · 🛠 ES256 client secret z openssl, DER→R‖S.

---

## 2026-10-13 — Prijava z Googlom in Apple za starše (M2-10c)

**Kaj:** starš se lahko registrira in prijavi z enim dotikom — »Nadaljuj z Googlom« (iPhone in Android) ali »Nadaljuj z Apple« (iPhone). Strežnik sam preveri podpis žetona pri Googlu / Apple (brez dodatne knjižnice), račun z geslom se zaradi varnosti nikoli ne poveže samodejno, izbris računa pa starš brez gesla potrdi s ponovno prijavo. Otrok ostane na PIN-u. Testi: 2.927 strežniških (Pest) in 2.440 aplikacijskih (Jest), vsi zeleni.
**Zakaj:** registracija z e-pošto in geslom je največji upad pri prvem zagonu; prijava z enim dotikom je standard, ki ga starši pričakujejo. Apple prijava je na iPhonu obvezna, če ponudimo Google.
**Kako povedati:** 👩 »Brez novega gesla — prijavite se z Googlom ali Apple, otrok pa še vedno samo s PIN-om.« · 💼 nižje trenje pri registraciji (aktivacija) · 🛠 lastno preverjanje RS256 JWT nad JWKS, zaščita pred prevzemom računa s predregistracijo.

---

## 2026-10-13 — Mali ameriški ovčar: štirinajsta pasma po dvajsetih (M5-R10-32)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **malega ameriškega ovčarja** (24. mesto). Osemindvajseta plačljiva pasma psa; v izbirniku je zdaj 29 psov (z mešančkom). Mali ameriški ovčar je energičen pastirski pes, po standardu FCI majhen (9,1–18,1 kg): vsaj ena ura gibanja na dan (6.000 korakov za odraslega psa, 4.500 za starejšega), česanje 2× na teden in tedenska »Nova izkušnja« za mladička (AKC priporoča zgodnjo, dosledno socializacijo).

**Zakaj je pomembno:** Za to pasmo The Royal Kennel Club (pasmo je priznal aprila 2026; strani ni bilo mogoče odpreti) in PDSA nista dala podatkov — sistem je pravila zgradil iz standardov FCI in AKC, tabele tež AKC in strani PetMD, ki jo je napisala in pregledala veterinarka. Ker raziskave o življenjski dobi za pasmo ni, je meja starejšega psa (108 mesecev = 9 let, iz spodnje meje PetMD »12–13 let«) **predlog, ki ga mora David še potrditi**. Česanje 2× na teden je vrednost po pravilu (PetMD »a couple times a week«); oznake »potrebuje česanje večkrat na teden« pa pes nima, ker se viri ne ujemata (AKC: večji del leta zadošča enkrat na teden). Pes nima težav zaradi telesne zgradbe, zato **sme biti v marketingu** — nikoli kot pes za majhne otroke, ker jih lahko »pase«. Redno striženje krempljev (AKC) igra še ne vodi — *načrt* (M5-R19).

**Številke:** 8 novih virov (S264–S271), 1 migracija, brez nove oznake, 1 nov ključ testa staršev (pregled pogačice), 4 ključi zdravja v registru (brez statistik), 3 + 4 oznake v izbirniku, 2 zgrajeni potrebi z virom (česanje 2× na teden, socializacija) in 1 v načrtu (kremplji), dnevni cilj 6.000 korakov, meja starejšega 108 mesecev (predlog Claude — odprto za Davida), 29 psov v izbirniku (28 plačljivih + mešanček); testi: Pest 2.895 testov, Jest 157 skupin / 2.372 testov, izvoz registra 56 / 56. Portret in stran v registru sledita v ločenih PR. Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Mali ameriški ovčar je pameten, ljubeč družinski pes, ki potrebuje vsaj uro gibanja na dan, »službo« za glavo in družbo — sam doma ne zdrži dobro. V PetPrepu boste videli, ali vaš otrok zmore vsakodnevne sprehode in česanje dvakrat na teden, preden se odločite za pravega kužka.«
- 🧒 Otroci: »Mali ameriški ovčar je pisan pastirski kuža — rad bi te »pasel«, zato ga vsak dan pelji na dolg sprehod in mu daj kakšno nalogo!«
- 💼 Investitorji: »Štirinajsta pasma, ki jo je sistem sam izbral po javni lestvici AKC — tudi brez britanskih virov so vse številke iz virov ali stalnih pravil, kjer pravilo ne da vrednosti, pa sistem številko označi kot predlog za ustanovitelja, namesto da bi jo izmislil.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri malem ameriškem ovčarju pokaže teste staršev, ki jih navaja PetMD — test DNK MDR1, pregled oči, kolkov in pogačice — brez obljub o zdravju.«
- 📣 Omrežja: malega ameriškega ovčarja **lahko objavljamo** (barva merle je v standardu, rep vedno naraven), nikoli kot psa za majhne otroke.
- 🛠 Tehnično: »Brez novega ključa oznak; česanje in socializacija sta samo novi vrstici v `breed_stage_params`; meja starejšega in prihod starejšega sta `verified=false`; izvoz registra dobi razpon življenjske dobe in nov ključ testa staršev `patella_scheme`.«

---

## 2026-10-13 — Bostonski terier: trinajsta pasma po dvajsetih (M5-R10-31)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **bostonskega terierja** (23. mesto). Sedemindvajseta plačljiva pasma psa; v izbirniku je zdaj 28 psov (z mešančkom). Bostonski terier je majhen, živahen pes za stanovanje: do ena ura gibanja na dan (6.000 korakov za odraslega psa, 4.500 za starejšega), česanje 1× na teden (RKC, PDSA in AKC enako) in tedenska »Nova izkušnja« za mladička (AKC priporoča zgodnjo socializacijo).

**Zakaj je pomembno:** Bostonski terier je pes s sploščenim obrazom (PDSA, The Royal Kennel Club), zato ima v izbirniku mirno oznako »kratek gobček — težave z dihanjem in vročino« in ga **ne uporabljamo v marketingu** (priporočilo BVA, kot francoski in angleški buldog, boksar in shih tzu). Oznako »družino z otroki« ima s pogojema virov: prava socializacija mladička in otroci, ki znajo z živalmi ravnati nežno. Dve potrebi z virom igra še ne vodi — sprehod ne v vročini dneva (PDSA) in redno striženje krempljev (AKC) — *načrt* (M5-R14, nova M5-R19). Kuža v igri postane »starejši« pri 7,5 leta (90 mesecev; začasno, dokler ne preverimo še ene raziskave o življenjski dobi).

**Številke:** 11 novih virov (S253–S263), 1 migracija, brez nove oznake, 1 nov ključ zdravja v registru (izbuljene oči — poškodbe in suhe oči), 3 + 2 oznak v izbirniku (oznake o dlaki ni, ker se RKC in AKC ne ujemata), 2 zgrajeni potrebi z virom (česanje 1× na teden, socializacija) in 2 v načrtu, dnevni cilj 6.000 korakov, meja starejšega 90 mesecev (začasno, spodnja meja RKC »več kot 10 let« — odprto za Davida), 28 psov v izbirniku (27 plačljivih + mešanček); testi: Pest 2.868 testov, Jest 157 skupin / 2.363 testov, izvoz registra 55 / 55. Portret in stran v registru sledita v ločenih PR. Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Bostonski terier je majhen, prijazen pes za stanovanje, ki rad ima družbo — a ima sploščen obraz, zato lahko težje diha in ne prenaša vročine. V PetPrepu boste videli, ali vaš otrok zmore redno, nežno skrb, preden se odločite za pravega kužka.«
- 🧒 Otroci: »Bostonski terier je majhen, vesel kuža z belimi lisami — enkrat na teden ga lepo počeši in z njim ravnaj nežno!«
- 💼 Investitorji: »Trinajsta pasma, ki jo je sistem sam izbral po javni lestvici AKC — vse številke iz virov ali stalnih pravil; pravilo dobrobiti samodejno izključi pasmo s sploščenim obrazom iz marketinga, potreba z virom brez mehanike (kremplji) pa samodejno postane naloga v načrtu.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri bostonskem terierju upošteva stališče BVA o brahicefalnih psih in nasvet PDSA, naj se ne giblje v vročini dneva — brez obljub o zdravju; The Royal Kennel Club za to pasmo ne navaja testov staršev, zato aplikacija pokaže splošni seznam.«
- 📣 Omrežja: bostonskega terierja **ne objavljamo** (pes s sploščenim obrazom — priporočilo BVA, kot francoski in angleški buldog, boksar in shih tzu); v seznamu vseh pasem ga lahko navedemo kot dejstvo.
- 🛠 Tehnično: »Brez novega ključa oznak (`brachycephalic_breathing` od francoskega buldoga); česanje in socializacija sta samo novi vrstici v `breed_stage_params`; meja starejšega psa je označena kot začasna; izvoz registra dobi nov ključ zdravja `prominent_eyes_injury_dry_eye`.«

---

## 2026-10-13 — Pomeranec: dvanajsta pasma po dvajsetih (M5-R10-30)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **pomeranca** (22. mesto). Šestindvajseta plačljiva pasma psa; v izbirniku je zdaj 27 psov (z mešančkom). Pomeranec je majhen špic za stanovanje: do 30 minut gibanja na dan (3.000 korakov za odraslega psa, 2.300 za starejšega), česanje 3× na teden (PDSA: »two-three times per week«) in tedenska »Nova izkušnja« za mladička (AKC priporoča zgodnjo socializacijo). Prvič je dodana oznaka »majhen pes — bolje za starejše otroke«: AKC piše, da se pomeranec bolje znajde v družinah s starejšimi otroki.

**Zakaj je pomembno:** Pomeranec je pes, ki ga družine pogosto izberejo prav zaradi majhnosti — in prav zato je pomembno pošteno povedati, da drobnemu psu bolj ustrezajo starejši otroci, ki znajo z njim nežno ravnati. Kuža v igri postane »starejši« pri 9 letih (108 mesecev; začasno, dokler ne preverimo še ene raziskave o življenjski dobi). Vse potrebe z virom so v igri od prvega dne.

**Številke:** 8 novih virov (S245–S252), 1 migracija, 1 nova oznaka (`older_children`), 3 + 3 oznake v izbirniku, 2 zgrajeni potrebi z virom (česanje 3× na teden, socializacija), dnevni cilj 3.000 korakov, meja starejšega 108 mesecev (začasno, spodnja meja RKC »več kot 12 let« — odprto za Davida), 27 psov v izbirniku (26 plačljivih + mešanček).

**Kako povedati:**
- 👩 Starši: »Pomeranec je majhen, vesel pes za stanovanje — a njegova gosta dvojna dlaka potrebuje česanje večkrat na teden, drobnemu psu pa bolj ustrezajo starejši otroci. V PetPrepu boste videli, ali vaš otrok zmore redno, nežno nego, preden pripeljete domov pravega kužka.«
- 🧒 Otroci: »Pomeranec je majhna puhasta kepica! Večkrat na teden ga lepo počeši in z njim ravnaj zelo nežno — je čisto majhen.«
- 💼 Investitorji: »Dvanajsta pasma, ki jo je sistem sam izbral po javni lestvici AKC — vse številke iz virov ali stalnih pravil; ko vir pove nekaj, česar noben obstoječi ključ ne pokrije, sistem doda novo mirno oznako (tu: bolje za starejše otroke).«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri pomerancu upošteva priporočene teste staršev The Royal Kennel Club (slikanje CM/SM, shema za oči BVA/KC/ISDS) in nasvet AKC o starejših otrocih — brez obljub o zdravju.«

---

## 2026-10-13 — Nemška doga: enajsta pasma po dvajsetih (M5-R10-29)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **nemško dogo** (21. mesto). Petindvajseta plačljiva pasma psa: več kot dve uri gibanja na dan (12.000 korakov za odraslega psa, 9.000 za starejšega), česanje 1× na teden, po obroku eno uro opozorilo »Počakaj s sprehodom« (PDSA svari pred zasukom želodca) in tedenska »Nova izkušnja« za mladička. Prvič je dodana oznaka »veke in oči — preverite preglede oči«: The Royal Kennel Club pri tej pasmi sodnikom naroča, naj pazijo na veke, ki niso v stiku z očesom.

**Zakaj je pomembno:** Nemška doga je največja pasma, ki jo imamo — in hkrati pasma s kratkim življenjem (The Royal Kennel Club: manj kot 10 let). Kuža v igri postane »starejši« že pri 4,5 leta (začasno, iz majhne britanske raziskave), kar družini pošteno pokaže, kako hitro se pri velikih psih spremenijo potrebe. Vse potrebe z virom so v igri od prvega dne.

**Številke:** 6 novih virov (S239–S244), 1 migracija, 1 nova oznaka (`eyelid_problems`), 3 + 9 oznak v izbirniku, 3 zgrajene potrebe z virom (česanje, premor po obroku, socializacija), 1 nov ključ testa staršev (DNK test IMGD), meja starejšega 54 mesecev (začasno, mediana VetCompass 6,0 leta iz 23 primerov — odprto za Davida).

**Kako povedati:**
- 👩 Starši: »Nemška doga je nežen velikan — a potrebuje več kot dve uri gibanja na dan, veliko hišo z vrtom in običajno živi manj kot 10 let. V PetPrepu boste videli, ali vaš otrok zmore vsakodnevne dolge sprehode, preden pripeljete domov psa, večjega od njega.«
- 🧒 Otroci: »Doga je ogromna in rada teče! Vsak dan jo pelji na dolg sprehod — a po obroku najprej malo počakaj, da kuža v miru prebavi.«
- 💼 Investitorji: »Enajsta pasma, ki jo je sistem sam izbral po javni lestvici AKC — vse številke iz virov ali stalnih pravil; ko vir pokaže skrb za dobrobit, ki je noben obstoječi ključ ne pokrije, sistem doda novo mirno oznako (tu: veke).«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri nemški dogi upošteva točke Breed Watch The Royal Kennel Club (veke, zadnje noge) in priporočene teste staršev (DNK test IMGD, kolki, komolci, oči) — brez obljub o zdravju.«

---

## 2026-10-13 — »Ali si vedel?« v otrokovi aplikaciji (M5-R09c)

**Kaj se je zgodilo:** Otrok s pasemskim ljubljenčkom (danes border collie ali maine coon) ima v aplikaciji gumb **knjiga** in zaslon **»Moja pasma«**: resnične zanimivosti o svoji pasmi, vsaka z virom, iskanje (deluje tudi brez šumnikov), teme in »Prebrano: 8 od 40«. Okno **»Ali si vedel?«** s sliko lastnega ljubljenčka se pokaže samo od sebe največ 2-krat na teden — in samo v **mirnem trenutku**: ko je otrok pravkar uspešno poskrbel za ljubljenčka, so vse vrednosti vsaj 50 %, ni nereda, igre ali zaklepa, niso tihe ure in ni prvih 10 sekund po odprtju. Sicer otrok vidi le čip »Nekaj novega o tvoji pasmi« — tudi dotik čipa šteje kot okno tega dne (David, 13. 10.), zato sta skupaj največ dve na teden. Strežnik ima zadnjo besedo (dve napravi nikoli ne pokažeta dveh oken).

**Zakaj je pomembno:** Zanimivost je **nagrada za skrb, ne prekinitev** — in pogosto razloži pravilo igre (»zato je tvoj cilj toliko korakov«). Miren vmesnik po CGP: brez zvoka, brez konfetov, ena drobna rožnata pika.

**Številke:** 4 nove končne točke v aplikaciji (že na strežniku od R09b), 3 novi zasloni / elementi (okno, čip, »Moja pasma«), 69 novih testov (skupaj 2320). Ploščic s hitrimi številkami ni, ker zanje ni vira. Na telefonu še ni preverjeno; zanimivosti se pokažejo, ko jih David odobri v administraciji.

**Kako povedati:**
- 👩 Starši: »Vaš otrok med skrbjo izve resnične stvari o pasmi svojega ljubljenčka — vsaka z virom, največ dvakrat na teden samodejno in nikoli sredi igre ali v tihih urah.«
- 🧒 Otroci: »Tapni knjigo in odkrij, kaj zna tvoja pasma! Ko lepo poskrbiš za ljubljenčka, te včasih čaka presenečenje: Ali si vedel?«
- 💼 Investitorji: »Vsebina z revizijsko sledjo, ki se v aplikaciji pokaže ob pravem trenutku — pravila 'mirnega trenutka' so preizkušena s testi, nova vsebina ne potrebuje nove verzije aplikacije.«
- 🛠 Tehnično: »'Miren trenutek' je čista funkcija (vsaka ovira posebej testirana); kontrolni hook posluša predpomnilnik mutacij TanStack Query za sprejete skrbi, 422 `refused` je odgovor, ne napaka.«

---

## 2026-10-13 — »Ali si vedel?«: prvih 85 preverjenih zanimivosti (M5-R09a)

**Kaj se je zgodilo:** Za border collieja (42) in maine coona (43) je pripravljenih **85 zanimivosti** v angleščini in slovenščini — 54 za otroke, 31 za starše. Vsaka ima vir (npr. FCI, Battersea, PDSA, CFA, GCCF), povezavo in dobesedni citat. Drugi, neodvisni pregled je vsak citat ponovno prebral na izvirni strani: **19 besedil je zožil** na to, kar vir res pove, 2 citata podaljšal, zavrnil ni nobenega. Vsaka zanimivost nosi »prstni odtis« preverjenega besedila — če se besedilo kdaj spremeni, gre samodejno nazaj v pregled.

**Zakaj je pomembno:** »Nič brez vira« zdaj velja tudi za vsebino, ne le za kodo. Pri treh virih se nasvet razlikuje (nega maine coona: PDSA vsak dan, CFA 2- do 3-krat na teden, GCCF tedensko) — zanimivosti zato poimenujejo vir, namesto da bi si izmislile povprečje.

**Številke:** 85 zanimivosti, 26 virov, 0 zavrnjenih; 6 virov ni bilo mogoče odpreti (*načrt*: poznejši dodatek). Na strežnik še ni uvoženo, David jih mora še odobriti; aplikacija jih še ne prikaže (R09c / R09d).

**Kako povedati:**
- 👩 Starši: »Vsaka zanimivost o pasmi ima vir in dobesedni citat, preverila sta jo dva neodvisna pregleda, objavi pa jo šele ustanovitelj.«
- 🧒 Otroci: *načrt* — »Ali si vedel, da je maine coon največja pasemska mačka?«
- 💼 Investitorji: »85 zanimivosti z revizijsko sledjo (vir, citat, prstni odtis preverjanja) — dodajanje vsebine brez nove verzije aplikacije.«
- 🛠 Tehnično: »Vsebina v gitu, `verified_hash` = SHA-256 preverjenega besedila; uvoz je idempotenten, spremenjeno besedilo pade nazaj v osnutek.«

---

## 2026-10-13 — Shih tzu: deseta pasma po dvajsetih (M5-R10-28)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **shih tzuja** (20. mesto; 19. bernski planšarski pes je že v aplikaciji). Štiriindvajseta plačljiva pasma psa: do ena ura gibanja na dan (6.000 korakov za odraslega, 4.500 za starejšega), starejši od 9,5 leta (0,75 × mediana 12,7 leta iz britanske raziskave VetCompass — začasno, dokler ne preverimo še raziskave McMillan 2024), uči se pol tako hitro kot mešanček (Coren: 70. mesto).

**Zakaj je pomembno:** Shih tzu je majhen pes za stanovanje in po PDSA odličen za začetnike — a z veliko nege: The Royal Kennel Club svetuje česanje vsak dan, zato ga otrok v igri češe vsak dan (»Počeši«, od prvega dne). PDSA svetuje tudi premor med obrokom in gibanjem (otrok po obroku vidi opozorilo »Počakaj s sprehodom«) in socializacijo od mladosti (»Nova izkušnja«). Ima krajši gobček (britansko veterinarsko združenje BVA ga uvršča med brahicefalne pasme), zato ima v izbirniku mirno oznako »krajši gobček — lahko težje diha« in ga **ne uporabljamo v marketingu**. Nege obraza (PDSA) in ščetkanja zob (VetCompass / RVC) igra še ne vodi — *načrt* (M5-R14, M5-R15).

**Številke:** 8 novih virov (S229–S236), 1 migracija, brez nove oznake, brez novih ključev zdravja, 1 nova koda države izvora v registru (Tibet (Kitajska)), 3 + 2 oznak v izbirniku (oznake o dlaki ni, ker se RKC in PDSA ne ujemata), 3 zgrajene potrebe z virom (česanje vsak dan, premor po obroku, socializacija) in 2 v načrtu; število testov: glej PR #214. Portret in stran v registru sledita v ločenih PR. Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Shih tzu je majhen, prijazen pes, primeren tudi za stanovanje in za začetnike — a potrebuje česanje vsak dan. V PetPrepu boste videli, ali vaš otrok zmore vsakodnevno nego, preden pripeljete domov psa z dolgo dlako.«
- 🧒 Otroci: »Shih tzu ima dolgo, mehko dlako — in rad je počesan. Vsak dan ga počeši, pa po obroku malo počakaj s sprehodom, da kuža v miru prebavi!«
- 💼 Investitorji: »Deseta pasma, ki jo je sistem sam izbral po javni lestvici AKC — vse številke iz virov ali stalnih pravil; pravilo dobrobiti samodejno izključi pasmo s krajšim gobčkom iz marketinga, odprta vprašanja (meja starosti, oznaka za gobček) so zapisana za ustanovitelja.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri shih tzuju upošteva stališče BVA o brahicefalnih psih in opozori na nego obraza in zob — brez obljub o zdravju; The Royal Kennel Club za to pasmo trenutno ne navaja dodatnih testov staršev.«
- 📣 Omrežja: shih tzuja **ne objavljamo** (pes s krajšim gobčkom — priporočilo BVA, kot francoski in angleški buldog ter boksar); v seznamu vseh pasem ga lahko navedemo kot dejstvo.
- 🛠 Tehnično: »Brez novega ključa oznak (`short_muzzle_breathing` od boksarja); česanje, opozorilo po obroku in socializacija so samo nove vrstice v `breed_stage_params`; meja starejšega psa je označena kot začasna; izvoz registra dobi novo kodo države FCI `CN-XZ`.«

---

## 2026-10-13 — Pritlikavi šnavcer: deveta pasma po dvajsetih (M5-R10-27)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **pritlikavega šnavcerja** (18. mesto). Triindvajseta plačljiva pasma psa: okoli ena ura gibanja na dan (6.000 korakov za odraslega, 4.500 za starejšega), starejši od 8,7 leta (0,75 × mediana 11,6 leta iz britanske raziskave VetCompass — začasno, dokler ne preverimo še raziskave McMillan 2024), uči se 1,5-krat hitreje kot mešanček (Coren: 12. mesto).

**Zakaj je pomembno:** Pritlikavi šnavcer je majhen pes za stanovanje, ki mu dlaka ne izpada — a zato potrebuje redno nego: PDSA svetuje česanje 2- do 3-krat na teden, zato ga otrok v igri češe 3× na teden (»Počeši«, od prvega dne). Socializacijo (»Nova izkušnja«) dobi kot vsak mladiček. Ni pasma s skrbjo za dobrobit (The Royal Kennel Club Breed Watch kategorija 1), zato je lahko v marketingu. Britanska veterinarska raziskava (RVC / VetCompass) lastnikom svetuje, naj dajo prednost negi zob — tega igra še ne vodi, *načrt* (M5-R15). Bele barve igra (še) ne riše, ker jo ameriški standard izključi; odloči David.

**Številke:** 8 novih virov (S221–S228), 1 migracija, brez nove oznake, 4 novi ključi zdravja in 1 nov test staršev v registru, 3 + 1 oznak v izbirniku; število testov: glej PR #212. Portret in stran v registru sledita v ločenih PR. Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Pritlikavi šnavcer je majhen, igriv in radoveden pes, primeren tudi za stanovanje, dlaka mu ne izpada — a ni ‚hipoalergen' in potrebuje česanje večkrat na teden. V PetPrepu boste videli, ali vaš otrok zmore redno nego, preden pripeljete domov psa z brado.«
- 🧒 Otroci: »Pritlikavi šnavcer ima brado in košate obrvi — in rad je počesan. Trikrat na teden ga počeši, pa bo videti kot pravi gospod!«
- 💼 Investitorji: »Deveta pasma, ki jo je sistem sam izbral po javni lestvici AKC — vse številke iz virov ali stalnih pravil, odprta vprašanja (barva, meja starosti, nega zob) zapisana za ustanovitelja.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri pritlikavem šnavcerju svetuje, naj vzreditelj pokaže DNK test staršev za MAC in pregled oči (RKC) — in opozori na nego zob, brez obljub o zdravju.«
- 📣 Omrežja: »Majhen pes, velika brada: pritlikavi šnavcer je zdaj v PetPrepu. Ali bo vaš otrok zmogel česanje 3× na teden?« *(brez obljub o zdravju, nikoli »hipoalergen«)*
- 🛠 Tehnično: »Brez novega ključa oznak; vse številke igre so iz stalnih pravil runbooka, česanje in socializacija sta samo novi vrstici v `breed_stage_params`; meja starejšega psa je označena kot začasna.«

---

## 2026-10-12 — »Ali si vedel?«: strežnik in administracija za zanimivosti o pasmah (M5-R09b)

**Kaj se je zgodilo:** Strežnik zdaj zna hraniti in deliti resnične zanimivosti o pasmah. Vsaka zanimivost ima vir, dobesedni citat in povezavo; v aplikacijo pride šele, ko jo David v administraciji **odobri** (osnutek → preverjeno → odobreno). Otrok vidi samo otroške zanimivosti pasme svojega ljubljenčka (brez povezav ven), starš vse za pasme svoje družine — pri zdravju z opombo »ni veterinarsko preverjeno«. Samodejno okno pri otroku strežnik omeji na **največ 2-krat na teden** in vsaj 2 dni narazen, nikoli prvi dan in nikoli med zaklepom. Vsebina se piše v repozitoriju in se uvozi z enim ukazom. Mešanček in domača mačka zanimivosti nimata.

**Zakaj je pomembno:** »Nič brez vira« je zdaj pravilo v kodi, ne samo v dokumentu: neodobreno se ne more pokazati, sprememba odobrenega besedila ga samodejno vrne v pregled. Zanimivosti so nagrada, ne motnja — strežnik skrbi, da jih ni preveč, tudi če ima otrok dva telefona.

**Številke:** 3 nove tabele, 4 nove končne točke, 55 novih testov strežnika. Aplikacija tega še ne prikaže (R09c otrok, R09d starš); vsebina (R09a) se še piše.

**Kako povedati:**
- 👩 Starši: »Vsaka zanimivost o pasmi ima vir, ki ga lahko odprete — in vsako pred objavo preverimo.«
- 🧒 Otroci: *načrt* — »Dvakrat na teden izveš nekaj novega o svoji pasmi.«
- 💼 Investitorji: »Vsebina z revizijsko sledjo: vir, citat, preverjanje in odobritev za vsako zanimivost — nove zanimivosti brez nove verzije aplikacije.«
- 🛠 Tehnično: »Vsebina v gitu, uvoz z upsert po ključu in razpršilom vsebine; omejitev 2 na teden programa (čas zaklepa do plačila se ne šteje) po družinskem času, čez več naprav.«
## 2026-10-12 — Boksar: osma pasma po dvajsetih (M5-R10-26)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **boksarja** (17. mesto). Dvaindvajseta plačljiva pasma psa: vsaj dve uri gibanja na dan (12.000 korakov za odraslega, 9.000 za starejšega), starejši od 8,5 leta (0,75 × mediana 11,3 leta iz raziskave McMillan 2024 — ni začasno), uči se enako hitro kot mešanček (Coren: 48. mesto).

**Zakaj je pomembno:** Boksar je prva pasma, ki je od prvega dne dobila vse tri nove mehanike skrbi: česanje 1× na teden (»Počeši«), opozorilo »Počakaj s sprehodom« 60 minut po obroku in tedensko »Novo izkušnjo« za mladička — vse iz citatov PDSA in The Royal Kennel Club. Ker PDSA piše, da boksar rad ima družbo ljudi in sam doma lahko postane tesnoben, je dobil novo mirno oznako »rad ima družbo — naj bo nekdo večino dneva doma«. Boksar ima zmerno kratek gobček (VetCompass; The Royal Kennel Club Breed Watch kategorija 2), zato ima v izbirniku novo mirno oznako »krajši gobček — lahko težje diha« (ne »kratek gobček — težave z dihanjem in vročino« kot buldoga — noben vir boksarja ne omenja vročine) in po pravilu dobrobiti (BVA) ni v marketingu — odločitev je odprta za Davida, ker je obraz le zmerno kratek. Čiščenje gub na obrazu (PDSA: »čiste in suhe«) igra še ne vodi — *načrt* (M5-R14).

**Številke:** 8 novih virov (S213–S220), 1 migracija, 2 novi oznaki (`needs_company`, `short_muzzle_breathing`), 4 novi ključi zdravja v registru, 3 + 8 oznak v izbirniku; izvoz registra **46** testov (zeleni). Portret in stran v registru sledita v ločenih PR. Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Boksar je vesel, igriv družinski pes, a potrebuje vsaj dve uri gibanja na dan, nekoga, ki je večino dneva doma, in ni za dom z majhnimi otroki. V PetPrepu boste videli, ali vaš otrok zmore tak tempo — preden pripeljete domov velikega psa.«
- 🧒 Otroci: »Boksar je pravi klovn — rad se igra in rad je s tabo. Po obroku pa mora malo počivati, preden gresta ven!«
- 💼 Investitorji: »Osma pasma, ki jo je sistem sam izbral po javni lestvici AKC — prva, ki je ob dodajanju takoj dobila vse nove mehanike skrbi, z novo oznako iz vira in odprtim vprašanjem o marketingu za ustanovitelja.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri boksarju svetuje, naj vzreditelj pokaže preglede komolcev, oči in kolkov staršev (RKC) — in pove, da je obraz zmerno kratek, brez obljub o zdravju.«
- 📣 Omrežja: *(boksarja v marketingu za zdaj ne prikazujemo — priporočilo BVA za pse s kratkim gobčkom; odloči David)*
- 🛠 Tehnično: »Dva nova ključa oznak (`needs_company`, `short_muzzle_breathing`, dodatno v API-ju in `schema.ts`); vse številke igre so iz stalnih pravil runbooka, mehanike česanja, premora po obroku in socializacije pa so samo nove vrstice v `breed_stage_params`.«

---

## 2026-10-12 — Certifikat odgovornosti (M2-01d)

**Kaj se je zgodilo:** Ko otrok konča 12-tedenski izziv (84 dni programa od podpisa pogodbe, čas čakanja na plačilo se ne šteje), strežnik izračuna končni Care Score iz vseh zaključenih dni. **70 ali več → Certifikat odgovornosti**, manj → **Poročilo o izzivu** z oceno. Starš dobi obvestilo, v aplikaciji tapne »Ustvari certifikat«, izbere jezik (angleščina ali slovenščina), po želji popravi ime otroka in ime ljubljenčka in dobi PDF (A4, v slogu PetPrep: metin rob, Radovednež, pečat, številka PP-2026-…). Ponovno ga lahko ustvari s popravki; številka in ocena ostaneta. Otrok certifikat vidi na svojem zaslonu. Pri skupnem psu ima vsak otrok svoj certifikat in svojo oceno.

**Zakaj je pomembno:** Certifikat je obljuba izziva — objektiven dokaz, da je otrok 12 tednov res skrbel. Prag 70 pomeni, da certifikat nekaj velja; poročilo pod pragom je pošten odgovor »še ni pripravljen«.

**Številke:** 34 novih testov strežnika (vseh 2.579 zelenih), ~55 novih testov aplikacije; PDF se izriše v ~0,4 s; brez novih nativnih modulov (ni potreben nov build). Ni preverjeno na telefonu.

**Kako povedati:**
- 👩 Starši: »Po 12 tednih dobite certifikat z oceno skrbi — v jeziku, ki ga izberete, z imenom, kot ga želite.«
- 🧒 Otroci: »Ko izziv končaš, te čaka tvoj certifikat.«
- 💼 Investitorji: »Izziv se konča z dokazom, ne z občutkom: prag 70 od 100, ocena iz tisočih zabeleženih rutin.«
- 🛠 Tehnično: »Zapis se ustvari šele, ko je zadnji dan zaprt — ocena je deterministična; PDF z dompdf, podpisani URL, brez oddaljenih virov.«

---

## 2026-10-12 — »Dolij, ko se prazni«: voda brez dnevne omejitve (M5-F11)

**Kaj se je zgodilo:** David je na telefonu opazil, da otrok, ki je dal vodo ob 8., 11. in 14. uri, ob 17:00 pri 72 % žeje ni mogel več — aplikacija je rekla »jutri«. Odločil je »Dolij, ko se prazni«: **dnevne omejitve vode ni več.** Vodo lahko daš, ko žeja pade na **60 % ali manj** (prag je nastavljiv po pasmi) in je od zadnjega dolivanja minilo vsaj 3 ure (muca 4 ure). Če še ni čas, aplikacija pove točno uro (»Vodo mu lahko daš ob 18:10«) — izračunano po enakem upadanju kot v igri, tudi čez tihe ure. *Zgrajeno na strežniku; na telefonu še ni preverjeno — tudi obstoječe aplikacije pokažejo uro brez posodobitve.*

**Zakaj je pomembno:** pravi pes pije, ko je žejen, ne po urniku. Igra otroka ne sme kaznovati, ker je bil priden in je dal vodo zgodaj. Prag 60 % prepreči »klikanje« vode pri polni posodi, ocena skrbi pa še vedno pričakuje vsaj 3 dolivanja na dan (dodatna nikoli ne škodijo).

**Številke:** prag 60 % za vseh 29 vrstic nastavitev pasem (22 pasjih, 7 mačjih); razmik 180 min (psi) / 240 min (mačke); mešanček pri −10 %/h pride s 100 % na 60 % v slabih 4 urah, v tihih urah 10× počasneje.

**Kako povedati:**
- 👩 Starši: »Otrok lahko psu da vodo vedno, ko se posoda prazni — ne le trikrat na dan. Aplikacija mu pove, kdaj je spet čas.«
- 🧒 Otroci: »Ko je posoda napol prazna, kužku dolij vode! Če je še polna, ti aplikacija pove, ob kateri uri lahko spet.«
- 💼 Investitorji: »Pravila sledijo resničnim potrebam živali, ne umetnim omejitvam — in popravek je prišel do vseh uporabnikov brez posodobitve aplikacije.«
- 🛠 Tehnično: »`breed_configs.water_refill_below` (60), `DecayMath` (ena formula za tick in napoved, binarno iskanje do minute v 48 h), obstoječi razlog `water_too_soon` + `next_allowed_at`, zato stare gradnje delujejo; `water_times_per_day` ostane samo za oceno.«
## 2026-10-12 — Davidove odločitve: vsi mladički, opravičeni tedni, česanje kavalirja 4× na teden

**Kaj se je zgodilo:** David je zaprl odprta vprašanja treh novih funkcij. »Nova izkušnja« (socializacija) velja zdaj za **vse mladičke** — za vseh 22 pasem psov, tudi za brezplačnega mešančka. Teden, ko je bil kuža večinoma bolan ali je bila igra ustavljena, v poročilu ni več »zamujen«, ampak **»opravičen«**; poročilo otroka šteje tedne šele od dneva, ko je začel skrbeti za psa. Pri česanju je kavalir zdaj **4× na teden** (prej 7), pet pasem »večkrat na teden« ostane pri 2× (zdaj potrjeno), nemški kratkodlaki ptičar pri 2×. Obe funkciji ostaneta samo za nove pse. Opozorilo »Počakaj s sprehodom« se pokaže tudi po obroku, ki ga ponoči da starš.

**Zakaj je pomembno:** pravila so zdaj poštena do otroka — kar ni bilo v njegovi moči (bolezen psa, pavza, čas pred pridružitvijo), ne izgleda kot zamuda. Socializacija je dobra za vsakega mladička, ne le za pasme, pri katerih jo vir izrecno omeni.

**Številke:** 22 pasem psov z novo izkušnjo (12 s citatom PDSA, 10 po Davidovi odločitvi); opravičen teden = bolezen / pavza pokrije vsaj 50 % tedna (isto pravilo kot pri tedenskih rutinah); 7 vrstic česanja posodobljenih v produkciji z enkratno migracijo (urejanja v administraciji imajo prednost).

**Kako povedati:**
- 👩 Starši: »Če je bil kuža bolan ali ste igro ustavili, teden ni zamujen — v poročilu piše ›opravičen‹.«
- 🧒 Otroci: »Vsak mladiček, tudi mešanček, se uči o svetu — vsak teden mu pokaži nekaj novega!«
- 💼 Investitorji: »Pravila so poštena do otroka: poročilo loči med zamujenim in opravičenim tednom.«
- 🛠 Tehnično: »`SocialisationService::statusOf` uporabi isto pravilo kot dnevnik rutin (`RoutineLedgerService::blockedShare`, 50 % tedna); podatkovna migracija posodobi le nedotaknjene vrstice in zapiše revizijo.«

---

## 2026-10-12 — Mladiček spoznava svet: »Nova izkušnja« (M5-R17)

**Kaj se je zgodilo:** David je odločil »tedenska naloga«: dokler je kuža mladiček (do 9 mesecev starosti v igri), otrok enkrat na teden izbere novo izkušnjo — nov človek, drug kuža, nov zvok ali novo mesto — in jo z enim tapom označi kot opravljeno. Starš jo vidi v poročilu (tedenska vrstica) in v časovnici. Brez kazni: zamujen teden se pokaže kot zamujen, ocena skrbi in semafor ostaneta enaka.

**Zakaj je pomembno:** viri (PDSA) pri več pasmah pravijo, da mora mladiček od malega spoznati veliko ljudi, psov in novih izkušenj — sicer lahko odraste v plašnega ali preveč zaščitniškega psa. Šola v igri uči ukaze, socializacije pa do zdaj ni bilo. Zdaj otrok že v igri vadi navado, ki jo pravi mladiček nujno potrebuje.

**Številke:** 12 pasem z nalogo (labradorec, nemški ovčar, bigel, veliki koder, avstralski ovčar, havanski bišon, sibirski haski, rotvajler, angleški buldog, cane corso, welsh corgi pembroke, doberman) — pri vsaki je dobeseden citat PDSA v naših podatkih; 1 naloga na teden; mladiček, ki pride star 2 meseca, ima 7 takih tednov. Mešanček, border collie in 7 drugih pasem naloge (še) nimajo — David odloči, ali jo dobijo vsi mladički. 34 novih testov (19 na strežniku, 15 v aplikaciji), med njimi test, da opravljen ali zamujen teden ne spremeni ocene skrbi.

**Kako povedati:**
- 👩 Starši: »Mladiček mora spoznati svet. V PetPrep otrok vsak teden kužku pokaže nekaj novega — novega človeka, drugega psa, nov zvok ali novo mesto — vi pa v poročilu vidite, ali je to res naredil.«
- 🧒 Otroci: »Tvoj mladiček se uči o svetu! Vsak teden mu pokaži nekaj novega in tapni, kaj je bilo.«
- 💼 Investitorji: »Vsaka potreba pasme iz vira je v igri — zdaj tudi socializacija mladička, brez kazni, a vidna staršem.«
- 🤝 Partnerji (zavetišča, vzreditelji, veterinarji): »Socializacija v prvih mesecih je eden najpomembnejših nasvetov za nove lastnike — PetPrep ga otroku pokaže kot tedensko nalogo.«
- 🛠 Tehnično: »`SocialisationService` (teden programa, obdobje mladička iz `breed_stage_params`), `POST /api/child/pet/socialisation`, vrata `socialisation_enabled` kot pri česanju; namenoma ni rutina v knjigi rutin, zato ne more vplivati na Care Score. Velja za nove pse iz nove aplikacije; na telefonu še ni preverjeno.«

---

## 2026-10-12 — Nova oznaka: močan lovski nagon (M5-R10)

**Kaj se je zgodilo:** David je potrdil novo oznako v izbirniku pasem: **»močan lovski nagon — lahko lovi manjše živali«** (EN »strong prey drive — may chase small pets«). Dobi jo samo pet pasem, pri katerih vir (PDSA) dobesedno piše o močnem lovskem nagonu: francoski buldog, jazbečar, zahodnoškotski beli terier, sibirski haski in doberman. Ob tem je David zaključil odprta vprašanja pri dobermanu: meja starejšega psa ostane 83 mesecev (dokler ni dostopna študija McMillan 2024), slovensko ime »doberman« je pravo, v igri samo barve standarda FCI, posebnih omejitev za marketing ni.

**Zakaj je pomembno:** Družine, ki doma že imajo zajca, morskega prašička ali mačko, morajo to vedeti pred izbiro psa. Oznaka je mirna in brez številk, in jo dobi le pasma z izrecnim citatom — pri biglu, bernskem planšarskem psu, rotvajlerju, kavalirju in nemškem ovčarju viri le svetujejo nadzor, zato je nimajo.

**Številke:** 1 nova oznaka, 5 pasem, 0 novih virov (vsi citati so že bili v raziskavi: S81, S127, S147, S162, S211). Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Imate doma manjšo žival? PetPrep pri vsaki pasmi z virom pove, ali ima močan lovski nagon.«
- 🤝 Partnerji (zavetišča): »Pes z močnim lovskim nagonom in zajec v istem domu — PetPrep na to opozori že ob izbiri pasme.«
- 🛠 Tehnično: »Nov ključ `chases_small_pets` v zaprtem besednjaku oznak; test preveri, da ga ima natanko pet pasem in da vsak sklic kaže na citat z besedami ›high prey drive‹.«

---

## 2026-10-12 — Po obroku počitek, potem sprehod (M5-R16)

**Kaj se je zgodilo:** David je odločil »1 ura, samo opozorilo«. Ko otrok nahrani cane corsa ali dobermana, aplikacija 60 minut nad gumbi in na zaslonu sprehoda pokaže mirno opozorilo: »Počakaj s sprehodom. Kuža prebavlja. Velik pes naj po obroku počiva približno eno uro. Na sprehod lahko greš ob 12:40.« Koraki se štejejo naprej, ni kazni in ni točk.

**Zakaj je pomembno:** PDSA za obe pasmi piše »Remember to leave a gap after eating and before exercising.« — zasuk želodca (GDV) je nujno stanje. Prava navada lastnika velikega psa, ki se je otrok nauči v igri, brez strahu in brez kaznovanja. Številka 60 je Davidova odločitev, vir je zapisan pri vsaki pasmi.

**Številke:** 2 pasmi z opozorilom (cane corso S199, doberman S211), 60 minut, 1 nova nastavitev pasme (`meal_exercise_gap_minutes`, urejanje v administraciji), 1 nova vrednost v stanju za otroka (`digesting_until`); novi testi: Pest **11**, Jest **7**. Bernski planšarski pes počaka na preverjen citat vira (v podatkih je le povzetek). Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Pri velikih pasmah, kot sta cane corso in doberman, aplikacija otroka po obroku spomni, naj s sprehodom počaka približno uro — tako kot svetujejo veterinarji PDSA.«
- 🧒 Otroci: »Kuža je pojedel? Naj malo počiva — trebušček prebavlja. Na sprehod gresta čez eno uro!«
- 💼 Investitorji: »Vsaka potreba pasme z virom postane del igre — tudi majhna navada, kot je počitek po obroku. Brez kazni: igra uči, ne straši.«
- 🛠 Tehnično: »`breed_stage_params` `meal_exercise_gap_minutes` (vrstica samo za pasme z dobesednim citatom), `CareScheduleService::digestingUntil`, `feeding.digesting_until` v stanju otroka, `DigestionNote` v HUD-u in na zaslonu sprehoda (ena ura brez osveževanja); PR #199.«

---

## 2026-10-12 — Kuža se zdaj tudi češe (M5-R13)

**Kaj se je zgodilo:** David je odločil »kot pri mački«: pes dobi tedensko rutino česanja, kot jo že ima muca. Število česanj na teden je iz virov (The Royal Kennel Club, PDSA) za vsako pasmo. Otrok tapne »Počeši« in 30 sekund s prstom češe dlako; če ostane vsaj polovica česanj tedna neopravljena, ima kuža vozel v dlaki — brez kazni, naslednje (daljše) česanje ga razreši. Pri skupnem psu šteje otroku, ki je česal; starš vidi vrstico »Česanje« v poročilu.

**Zakaj je pomembno:** pravilo »vsaka potreba pasme z virom je v aplikaciji« (11. 10.) zdaj velja tudi za pasjo dlako. Yorkshirski terier ali veliki koder sta lepa, a zahtevata vsakodnevno nego — družina to v izzivu občuti, preden kupi psa.

**Številke:** 20 pasem z rutino — 8 pasem 1× na teden (labradorec, francoski buldog, bigel, jazbečar, rotvajler, angleški buldog, cane corso, doberman), 6 pasem 2× (nemški kratkodlaki ptičar po PDSA »enkrat ali dvakrat na teden«; nemški ovčar, avstralski ovčar, westie, bernski planšar in haski, kjer viri pravijo le »večkrat na teden« — 2 je naš predlog), 2 pasmi 3× (zlati prinašalec, welsh corgi pembroke), 4 pasme vsak dan (veliki koder, havanski bišon, yorkshirski terier, kavalir); mešanček in border collie brez česanja (viri molčijo). 25 novih testov (13 na strežniku, 12 v aplikaciji).

**Kako povedati:**
- 👩 Starši: »Pri pasmi vidite, kolikokrat na teden jo je treba počesati (npr. yorkshirski terier vsak dan, rotvajler enkrat na teden) — in otrok to v igri res dela.«
- 🧒 Otroci: »Tvoj kuža ima rad, da ga počešeš! Tapni Počeši in s prstom pobožaj dlako.«
- 💼 Investitorji: »Ena mehanika, dve vrsti: česanje muce smo razširili na 20 pasjih pasem, vsaka številka ima vir ali je jasno označena kot predlog.«
- 🛠 Tehnično: »`CatChoreService` za psa z `grooming_enabled` (funkcija `dog_grooming`), `BreedStageParamsSeeder::DOG_GROOMING`, isti `ChoreOverlay` s pasjimi besedili; PR #195. Velja za nove pse iz nove aplikacije; na telefonu še ni preverjeno.«

---

## 2026-10-12 — Popravki na telefone v minutah: OTA posodobitve (M5-F10)

**Kaj se je zgodilo:** PetPrep dobi posodobitve »po zraku« (Expo EAS Update) — *zgrajeno, še ni preverjeno na telefonu; deluje po prvi novi gradnji v trgovini in z žetonom `EXPO_TOKEN`*. Ob vsakem zelenem prenosu mobilne kode na `main` GitHub Actions izračuna prstni odtis nativnega dela aplikacije. Če je enak kot pri gradnji v trgovini, gre posodobitev takoj na telefone. Če ni, CI jasno javi, da je potrebna nova gradnja v trgovini.

**Zakaj je pomembno:** Popravek besedila ali napake ne čaka več dni na pregled v App Store / Google Play. Prstni odtis poskrbi, da stara gradnja nikoli ne dobi kode, ki je ne zna izvesti.

**Številke:** brezplačni načrt EAS Update — 1.000 aktivnih uporabnikov na mesec (dovolj za beta z ~20 testerji); 0 € dodatnih stroškov do tja.

**Kako povedati:**
- 👩 Starši (*ko bo preverjeno*): »Popravki pridejo sami, ob naslednjem odprtju aplikacije.«
- 💼 Investitorji: »Release cikel za popravke iz dni v minute, brez tveganja za nativno kodo.«
- 🛠 Tehnično: »`expo-updates` s politiko `fingerprint`, `eas build:list --runtime-version` odloči med `eas update` in »potrebna gradnja«.«

---

## 2026-10-12 — Izbirnik za stotine pasem, pošten izvor mešančka in jezik za otroka (M5-F09)

**Kaj se je zgodilo:** David je na telefonu pregledal izbirnik in otroško aplikacijo ter dal tri pripombe, ki so isti dan v kodi. (1) Izbirnik pasem pokaže samo **prve 4 pasme** (brezplačno in najbolj priljubljene), ostale so za gumbom **»Pokaži vse pasme«**; iskanje vedno išče po vseh. (2) **Mešanček in domača mačka sta samo »posvojena«** — možnost »kupljen pri vzreditelju« pri njiju izgine, z razlago, da vzreditelji vzrejajo samo čistokrvne živali; strežnik enako pravilo uveljavi tudi za starejše gradnje. (3) Otrok lahko **jezik zamenja tudi po prijavi** — gumb z globusom v glavi zaslona.

**Zakaj je pomembno:** Pasem bo na stotine; seznam z oznakami bi bil na telefonu neuporaben, iskanje pa je hitrejše. Izvor živali mora biti realen — igra uči, kako pride žival v družino. Otroci si jezik pogosto izberejo sami, ne le starši.

**Številke:** 4 pasme v predogledu; 18 novih testov (14 v aplikaciji, 4 na strežniku), posodobljeni obstoječi testi, kjer je bil mešanček »kupljen«.

**Kako povedati:**
- 👩 Starši: »Izbira pasme je zdaj pregledna: najbolj priljubljene takoj, vse ostale z enim dotikom ali iskanjem.«
- 🧒 Otroci: »Jezik lahko zamenjaš kar v igri — tapni globus.«
- 💼 Investitorji: »Izbirnik je pripravljen na katalog s stotinami pasem.«
- 🛠 Tehnično: »`visibleBreeds` + `BREED_PREVIEW_COUNT`, pravilo izvora `originsFor` / `withValidOrigin` v aplikaciji in popravek v `GeneratePinRequest` (brez 422 za stare gradnje).«

---

## 2026-10-12 — Doberman: sedma pasma po dvajsetih (M5-R10-25)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **dobermana** (16. mesto). Enaindvajseta plačljiva pasma psa: vsaj dve uri gibanja na dan (12.000 korakov za odraslega, 9.000 za starejšega), starejši od 6,9 leta (začasno), uči se 1,9-krat hitreje kot mešanček (Coren: 5. mesto).

**Zakaj je pomembno:** Doberman je odličen družinski pes (The Royal Kennel Club), a velik, močan in zelo dejaven: PDSA ga ne priporoča družinam z majhnimi otroki in ne kot prvega psa. Zato izbirnik pokaže oboje — »Primerno za: aktivno družino, družinsko življenje, veliko hišo z vrtom« in »velik pes — ni za dom z majhnimi otroki«, »močan pes — potrebuje izkušenega lastnika«. Česanje 1× na teden, premor med obrokom in gibanjem ter socializacijo od malega je postopek zapisal kot potrebe z virom (naloge M5-R13, M5-R16 in M5-R17 — *načrt*), čeprav jih igra še ne vodi. V igri ima doberman vedno naravna ušesa in naraven rep — tako kot predvideva standard FCI.

**Številke:** 6 novih virov (S207–S212), 1 migracija, 0 novih oznak, 4 novi ključi zdravja in 1 nov ključ testa v registru; Pest **2.516** testov, Jest **2.088**, izvoz registra **45** testov (vsi zeleni). Meja starejšega psa (83 mesecev) je začasna: temelji na mediani VetCompass iz le 37 primerov. Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Doberman je predan družini, a potrebuje vsaj dve uri gibanja na dan in izkušenega lastnika. V PetPrepu boste videli, ali vaš otrok zmore tak tempo — preden pripeljete domov velikega psa.«
- 🧒 Otroci: »Doberman je hiter, pameten in se zelo hitro uči. Rad bi tekel s teboj vsak dan — dve uri!«
- 💼 Investitorji: »Sedma pasma, ki jo je sistem sam izbral po javni lestvici AKC — z jasno oznako, za koga pasma ni primerna, in odprtimi vprašanji za ustanovitelja v enem samodejnem zagonu.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri dobermanu pove, naj vzreditelj pokaže DNA test za von Willebrandovo bolezen, pregled oči, DNA test DINGS2 in rentgen kolkov staršev (RKC) — in nikoli ne obljublja zdravja.«
- 📣 Omrežja: »Dve uri gibanja na dan, vsak dan. Kmalu boste lahko dobermana preizkusili v PetPrepu — z naravnimi ušesi in repom.« *(ko bo nakup v trgovini deloval)*
- 🛠 Tehnično: »Brez novega ključa oznak: vse oznake dobermana so že obstajale; vse številke igre so iz stalnih pravil runbooka.«

---

## 2026-10-12 — Welsh corgi pembroke: šesta pasma po dvajsetih (M5-R10-24)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **welsh corgija pembroke** (15. mesto). Dvajseta plačljiva pasma psa: okoli ena ura gibanja na dan (6.000 korakov za odraslega, 4.500 za starejšega), starejši od 9 let, uči se 1,5-krat hitreje kot mešanček (Coren: 11. mesto).

**Zakaj je pomembno:** Corgi je majhen, a delaven pastirski pes. PDSA opozarja, da lahko grize za pete otrok, ki tečejo — zato v izbirniku stoji »pri igri lahko »pase« otroke« — in da potrebuje socializacijo z otroki od malega. Česanje 2–3× na teden in socializacijo je postopek zapisal kot potrebi z virom (naloga M5-R13 in M5-R17), čeprav ju igra še ne vodi. Pasma prvič nima nobene oznake »Primerno za«, ker je noben vir ne podpre — raje nič kot izmišljeno.

**Številke:** 5 novih virov (S202–S206), 1 migracija, 0 novih oznak, 1 nov ključ zdravja v registru; Pest **2.488** testov, Jest **2.079**, izvoz registra **44** testov (vsi zeleni). Na telefonu še ni preverjeno.

**Kako povedati:**
- 👩 Starši: »Corgi je prijazen in se rad uči, a zna pasti otroke in jih grizljati za pete. V PetPrepu boste videli, ali vaš otrok zmore uro sprehoda na dan.« *(česanja psov aplikacija še ne vodi — načrt, M5-R13)*
- 🧒 Otroci: »Corgi je majhen pastirski pes z velikim srcem. Rad teče in se igra — ampak ko tečeš, te lahko poskusi »pasti«!«
- 💼 Investitorji: »Šesta pasma, ki jo je sistem sam izbral po javni lestvici AKC — od raziskave do odprtih vprašanj za ustanovitelja v enem samodejnem zagonu.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri corgiju pove, naj vzreditelj pokaže rentgen kolkov staršev (RKC) — in nikoli ne obljublja zdravja.«
- 📣 Omrežja: »Kratke noge, veliko energije: ura gibanja na dan. Kmalu boste lahko corgija preizkusili v PetPrepu.« *(ko bo nakup v trgovini deloval)*
- 🛠 Tehnično: »Prva pasma s prazno skupino »Primerno za« — izbirnik jo preprosto skrije; vse številke igre so iz stalnih pravil runbooka.«

---

## 2026-10-12 — Cane corso: peta pasma po dvajsetih (M5-R10-23)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **cane corsa** (14. mesto; 12. avstralski ovčar in 13. kavalir sta že v aplikaciji). Raziskava: **5 novih virov (S197–S201)** — standard FCI (2023) in nomenklatura, standard AKC, PDSA in raziskava o življenjski dobi pasme (Korec idr. 2017, mediana **9,29 leta**). Pasme The Royal Kennel Club ne priznava, zato so gibanje, nega in oznake iz PDSA. Pravila igre: odrasel **120 minut = 12.000 korakov** na dan, starejši 90 minut = 9.000, mladiček od 2.000 navzgor (12.000 doseže pri 12 mesecih); uči se enako hitro kot mešanček (ni v Corenovi lestvici). Meja starejšega psa (**84 mesecev = 7 let**) je **predlog Claude, čaka Davida** — nobeno potrjeno pravilo ni dalo vrednosti.

**Zakaj je pomembno:** Cane corso je velik in močan pes. PDSA ga ne priporoča družinam z majhnimi otroki (lahko jih po nesreči podre), primernejši je za izkušene lastnike, potrebuje okoli dve uri gibanja in miselne izzive, in se slini — zato sta nastali **dve novi oznaki**: »velik pes — ni za dom z majhnimi otroki« in »se slini — imejte pri roki krpo«. Standard FCI iz leta 2023 predvideva **nekupirana ušesa in naraven rep**; tako ga kaže tudi PetPrep. Tri potrebe z virom igra še ne vodi in so zapisane kot naloga: česanje 1× na teden (M5-R13), **premor med obrokom in gibanjem** zaradi nevarnosti zasuka želodca (nova naloga M5-R16) ter **socializacija od mladosti** (nova naloga M5-R17). Ni pasma s skrbjo za dobrobit zaradi telesne oblike, zato je lahko v marketingu — nikoli z majhnimi otroki in nikoli s kupiranimi ušesi.

**Številke:** 5 novih virov (S197–S201), 1 migracija, 2 novi oznaki, 2 novi nalogi (M5-R16, M5-R17), 1 nova država izvora v registru (Italija); Pest **2.461** testov, Jest **2.070**, izvoz registra **43** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Cane corso potrebuje veliko gibanja, izkušenega lastnika in ni za dom z majhnimi otroki. V PetPrepu boste videli, ali vaša družina zmore dve uri sprehoda na dan.«
- 🧒 Otroci: »Cane corso je velik in močan pes, ki rad dela in se uči. Po obroku mora malo počivati, preden gre na sprehod.« *(v igri še ni — načrt, M5-R16)*
- 💼 Investitorji: »Peta pasma, ki jo je sistem sam izbral po javni lestvici AKC — tudi ko kinološka zveza pasme ne pozna, postopek najde druge preverjene vire in vse, česar ne ve zagotovo, označi za odločitev ustanovitelja.«
- 🤝 Partnerji (veterinarji, zavetišča): »PetPrep pri cane corsu jasno pove: ni za dom z majhnimi otroki in potrebuje izkušenega lastnika — to so pogosti razlogi, da veliki psi končajo v zavetišču.«
- 📣 Omrežja: »Velik pes, velike obveznosti: dve uri gibanja na dan in izkušene roke. Kmalu boste lahko cane corsa preizkusili v PetPrepu, preden ga pripeljete domov.« *(ko bo nakup v trgovini deloval)*
- 🛠 Tehnično: »Prva pasma brez strani The Royal Kennel Club (pravilo »sicer PDSA«), dve novi oznaki naenkrat in druga meja starejšega psa z `verified=false`.«

---

## 2026-10-12 — Yorkshirski terier: četrta pasma po dvajsetih (M5-R10-22)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **yorkshirskega terierja** (11. mesto). Raziskava: **7 novih virov (S190–S196)** — standard FCI in nomenklatura, standard in stran The Royal Kennel Club, PDSA ter velika britanska raziskava VetCompass (O'Neill idr. 2025) z mediano življenjske dobe **13,56 leta**. Pravila igre: odrasel **30 minut = 3.000 korakov** na dan, starejši 23 minut = 2.300, mladiček od 2.000 navzgor (3.000 doseže pri 3 mesecih); starejši je od **122. meseca** (začasno, dokler ne preverimo McMillan 2024); uči se **1,2-krat hitreje** kot mešanček (Coren: 27. mesto).

**Zakaj je pomembno:** Yorkie je majhen in primeren za stanovanje, a PDSA opozarja, da ima zelo krhke kosti in je bolje za družine s starejšimi otroki — zato je nastala **nova oznaka »krhke kosti — bolje za starejše otroke«**. Dlake mu skoraj ne izpada, a PetPrep ga nikoli ne imenuje »hipoalergen«. Dve potrebi z virom igra še ne vodi in sta zapisani kot naloga: česanje vsak dan (M5-R13) in **ščetkanje zob vsak dan** (VetCompass: bolezen zob je najpogostejša težava pasme — nova naloga M5-R15). Ni pasma s skrbjo za dobrobit (RKC Breed Watch kategorija 1), zato je lahko v marketingu (predlog, ki čaka Davida: ne z majhnimi otroki).

**Številke:** 7 novih virov (S190–S196), 1 migracija, 1 nova oznaka, 1 nova naloga (M5-R15); Pest **2.434** testov, Jest **2.061**, izvoz registra **42** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Yorkshirski terier je majhen, živahen in potrebuje le pol ure gibanja na dan — a ima krhke kosti, zato je bolje za družine s starejšimi otroki. Česanje in nega zob sta vsak dan.«
- 🧒 Otroci: »Yorkie je majhen, a rad teka in se igra. Paziti moraš nanj, ker so njegove kosti zelo krhke.«
- 💼 Investitorji: »Četrta pasma, ki jo je sistem sam izbral po javni lestvici AKC in jo zgradil po istem postopku — z viri, testi in neodvisnim pregledom; vsaka potreba z virom, ki je igra še ne zna, postane naloga.«
- 🤝 Partnerji (veterinarji, zavetišča): »PetPrep pri yorkiju pove, da je bolezen zob najpogostejša težava pasme, in to bo postala vsakodnevna naloga v igri.«
- 📣 Omrežja: »Majhen pes, velike obveznosti: česanje in zobje vsak dan. Kmalu boste lahko yorkshirskega terierja preizkusili v PetPrepu, preden ga pripeljete domov.« *(ko bo nakup v trgovini deloval)*
- 🛠 Tehnično: »Prva pasma, ki ima v registru težo z oznako »do« (standard FCI navaja le zgornjo mejo), in prva nova naloga za nego zob (M5-R15).«

---

## 2026-10-11 — Nemški kratkodlaki ptičar: tretja pasma po dvajsetih (M5-R10-21)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **nemškega kratkodlakega ptičarja** (10. mesto). Raziskava: **6 novih virov (S184–S189)** — standard FCI in nomenklatura, uradni standard AKC (German Shorthaired Pointer Club of America), The Royal Kennel Club, PDSA in Dogs Trust; mediana življenjske dobe iz velike britanske raziskave McMillan 2024 (**13,4 leta**, tabela Dogs Trust). Pravila igre: odrasel **120 minut = 12.000 korakov** na dan, starejši 90 minut = 9.000, mladiček od 2.000 navzgor; starejši je od **121. meseca**; uči se **1,5-krat hitreje** kot mešanček (Coren: 17. mesto).

**Zakaj je pomembno:** Ptičar je lovski pes z veliko energije — PetPrep to pove z viri: oznaki »aktivno družino« in »vsak dan potrebuje veliko gibanja«. PDSA opozarja na lovski nagon in dober odpoklic — to igra že vadi z ukazom »Pridi«. Oba standarda opisujeta kupiran rep; PetPrep pokaže psa z naravnim repom. Ker ni pasma s skrbjo za dobrobit, je lahko tudi v marketingu.

**Številke:** 6 novih virov (S184–S189), 1 migracija, 0 novih oznak, 0 novih nalog (krtačenje čaka na obstoječo M5-R13); Pest **2.407** testov, Jest **2.052**, izvoz registra **41** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Nemški kratkodlaki ptičar je prijazen in se razmeroma lahko uči, a potrebuje več kot dve uri gibanja na dan in dober odpoklic — ko zavoha divjad, ga lovski nagon rad odnese.«
- 💼 Investitorji: »Tretja pasma, ki jo je sistem sam izbral po javni lestvici AKC in jo zgradil po istem postopku — z viri, testi in neodvisnim pregledom.«
- 🤝 Partnerji (veterinarji, zavetišča): »PetPrep pri ptičarju pove, koliko gibanja res potrebuje, in pokaže psa z naravnim repom.«
- 📣 Omrežja: »Ali vaša družina zmore dve uri gibanja na dan? Kmalu boste lahko nemškega kratkodlakega ptičarja preizkusili v PetPrepu, preden ga pripeljete domov.« *(ko bo nakup v trgovini deloval)*
- 🛠 Tehnično: »Prva pasma z mediano iz tabele Dogs Trust (McMillan 2024) in prva, katere potreba z virom (odpoklic) se je preslikala na že obstoječo mehaniko.«
---

## 2026-10-11 — Angleški buldog: druga pasma po dvajsetih (M5-R10-20)

**Kaj se je zgodilo:** Samodejni zagon je po pravilu runbooka dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **angleškega buldoga** (9. mesto). Raziskava: **9 novih virov (S175–S183)** — standard FCI in nomenklatura, The Royal Kennel Club (stran pasme, standard in Breed Watch), uradni standard AKC (Bulldog Club of America), PDSA, raziskava VetCompass in UFAW; mediana življenjske dobe iz velike britanske raziskave McMillan 2024 (**9,8 leta**). Pravila igre: odrasel **60 minut = 6.000 korakov** na dan, starejši 45 minut = 4.500, mladiček od 2.000 navzgor; starejši je od **88. meseca**; uči se **dvakrat počasneje** kot mešanček (Coren: 77. mesto).

**Zakaj je pomembno:** Buldog je ljubek in zelo priljubljen, a je pes z zelo sploščenim obrazom. PetPrep to pove mirno in z viri: oznaki »kratek gobček — težave z dihanjem in vročino« in »občutljiva koža« (The Royal Kennel Club pri pasmi spremlja dihanje in vnetja kože v gubah), »krajša življenjska doba«; PDSA staršem svetuje, naj razmislijo tudi o bolj zdravi pasmi ali mešančku. Kot francoski buldog je v aplikaciji in v registru, v marketingu pa ne (priporočilo britanskih veterinarjev). Dve novi potrebi z virom — gube na obrazu čistiti vsak dan in nikoli sprehoda v vročini dneva — igra še ne vodi, zato sta zapisani kot naloga M5-R14 za Davida.

**Številke:** 9 novih virov (S175–S183), 1 migracija, 0 novih oznak, 1 nova naloga (nega psa s sploščenim obrazom, M5-R14); Pest **2380** testov, Jest **2043**, izvoz registra **40** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Angleški buldog je miren družinski pes, ki potrebuje do ene ure gibanja na dan — a ima zelo kratek gobček: hitro se pregreje, gube na obrazu je treba čistiti vsak dan. Pred nakupom vprašajte za test dihanja staršev in razmislite tudi o bolj zdravi pasmi ali mešančku.«
- 💼 Investitorji: »Sistem je sam izbral naslednjo pasmo po javni lestvici AKC in jo zgradil po istem postopku — z viri, testi, pregledom in pravilom, da psov s sploščenim obrazom ne uporabljamo v oglasih.«
- 🤝 Partnerji (veterinarji, zavetišča): »PetPrep pri buldogu jasno pove, kaj pomeni sploščen obraz, in navede priporočila PDSA in britanskih veterinarjev — brez strašenja in brez statistik za otroke.«
- 📣 Omrežja: *ni v marketingu* (pes s sploščenim obrazom — priporočilo BVA).
- 🛠 Tehnično: »Druga pasma, ki jo je samodejni zagon dodal sam; prva, ki je odprla nalogo za nego psov s sploščenim obrazom (gube in vročina brez vremenskega API-ja).«

---

## 2026-10-11 — Rotvajler: prva pasma po dvajsetih (M5-R10-19)

**Kaj se je zgodilo:** Vseh 20 pasem razširitve je bilo končanih, zato je samodejni zagon po pravilu runbooka v čakalno vrsto dodal naslednjo najbolj priljubljeno pasmo po registracijah AKC 2024, ki je še ni bilo v aplikaciji — **rotvajlerja** (8. mesto). Raziskava: **9 novih virov (S166–S174)** — standard FCI in nomenklatura, The Royal Kennel Club (stran pasme in Breed Watch), PDSA, uradni standard AKC (American Rottweiler Club), raziskava VetCompass in AKC lestvica priljubljenosti. Pravila igre: odrasel **120 minut = 12.000 korakov** na dan, starejši 90 minut = 9.000, mladiček od 2.000 navzgor; starejši je od **81. meseca** (mediana VetCompass 9,0 leta — začasno, do preverbe McMillan 2024); uči se **1,8-krat** hitreje kot mešanček (Coren: 9. mesto).

**Zakaj je pomembno:** Rotvajler je med najbolj priljubljenimi psi, a ni za vsako družino. PetPrep to pove z viri: nova oznaka »**močan pes — potrebuje izkušenega lastnika**« (PDSA), mirna oznaka »kolki in zadnje noge« (The Royal Kennel Club pri pasmi spremlja obliko zadnjih nog) in »krajša življenjska doba«; PDSA ga družinam z mlajšimi otroki in dojenčki ne priporoča, zato nima oznake »z otroki«. Krtačenje enkrat na teden je potreba z virom, ki je igra pri psih še ne vodi — zapisano je kot naloga M5-R13 za Davida, da se ne pozabi.

**Številke:** 9 novih virov (S166–S174), 1 migracija, 1 nova oznaka, 1 nova naloga (česanje psa, M5-R13); Pest **2354** testov, Jest **2034**, izvoz registra **39** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Rotvajler je zvest in pameten, a močan pes za izkušene lastnike — potrebuje več kot dve uri gibanja na dan in zgodnjo socializacijo. Pri vzreditelju vprašajte za teste staršev (kolki, komolci, DNA test za JLPP).«
- 💼 Investitorji: »Ko je bil seznam 20 pasem izpolnjen, je sistem sam izbral naslednjo po javni lestvici AKC in jo zgradil po istem postopku — z viri, testi in pregledom.«
- 🤝 Partnerji (vzreditelji, veterinarji, šole za pse): »PetPrep pred nakupom jasno pove, da je rotvajler pes za izkušene lastnike, in našteje teste staršev po The Royal Kennel Club.«
- 📣 Omrežja: »Si želite rotvajlerja? Najprej preverite, ali zmorete dve uri gibanja na dan — 12 tednov, vsak dan.« (brez obljub o zdravju, nikoli z majhnimi otroki)
- 🛠 Tehnično: »Prva pasma, ki jo je samodejni zagon dodal sam po pravilu za čakalno vrsto; prva nova potreba z virom (krtačenje psa), ki je postala naloga, ker mehanika za pse še ne obstaja.«

---

## 2026-10-11 — Bengalska mačka: šesta plačljiva mačka (M5-R10-18)

**Kaj se je zgodilo:** PetPrep ima šesto plačljivo pasmo mačke — **bengalsko mačko**. Dodana je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`) in je skrita skupaj z vsemi mačkami, dokler jih David ne vklopi. Raziskava: **9 novih virov (C42–C50)** — standarda WCF in FIFe, PDSA, PetMD (pregledal veterinar), VCA, primerjava registrov World Cat Congress ter izjave FelineVMA, britanskega Animal Welfare Committee in The Cat Group o divjih križancih. Pravila igre so splošna mačja pravila (igra s palico 2× na dan, pesek, voda 2× na dan); mucek pride pri **3 mesecih** (rodovniški mucki, PDSA); kratko pegasto dlako otrok **počeše 1× na teden** (PDSA in PetMD se ujemata).

**Zakaj je pomembno:** Bengalka je v FIFe šesta najbolj registrirana pasma (3.559 v letu 2024) in zelo priljubljena zaradi pegaste dlake. PetPrep pošteno pove tudi manj prijetno: je zelo aktivna, potrebuje veliko igre in morda ni najboljša izbira za družine z majhnimi otroki (PetMD). Igra predstavlja samo registrirano domačo bengalko — nikoli divje mačke ali zgodnjega križanca. Register navaja teste staršev, ki jih zahteva britanski register GCCF (DNK-testa za dedno očesno bolezen PRA in pomanjkanje piruvat-kinaze).

**Številke:** 9 novih virov (C42–C50) in 1 vir za seznam testov staršev (K22), 1 nova migracija (dve omejitvi pasme), 0 novih mehanik (česanje že obstaja, nova je samo vrednost 1× na teden); Pest **2327** testov, Jest **2026**, izvoz registra **38** testov (vsi zeleni). V aplikaciji skrito; na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Bengalska mačka je pametna in zelo živahna — potrebuje veliko igre in prostor za plezanje, dlako pa je dovolj počesati enkrat na teden. Pri vzreditelju vprašajte za DNK-testa PRA in PK def pri starših.« (*ko bodo mačke v aplikaciji*)
- 💼 Investitorji: »Šesta plačljiva mačka po istem samodejnem postopku — nova pasma ne potrebuje nove kode za pravila igre.«
- 🤝 Partnerji (vzreditelji, zavetišča, veterinarji): »Register PetPrep za bengalko navaja teste staršev po pravilu GCCF in jasno pove, da govorimo o registrirani domači pasmi.« (*ko bo stran registra objavljena; mačke v aplikaciji še niso vklopljene*)
- 📣 Omrežja: še ne — mačke niso vklopljene; o bengalki v marketingu odloči David.
- 🛠 Tehnično: »Četrta mačka z vrstico česanja 1× na teden; prva mačka, ki ima v registru težo kot eno povprečje (»okoli 5,5 kg«) namesto razpona po spolu.«

---

## 2026-10-11 — Norveška gozdna mačka: peta plačljiva mačka (M5-R10-17)

**Kaj se je zgodilo:** PetPrep ima peto plačljivo pasmo mačke — **norveško gozdno mačko**. Dodana je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`) in je skrita skupaj z vsemi mačkami, dokler jih David ne vklopi. Raziskava: **6 novih virov (C36–C41)** — standard WCF, stran pasme GCCF, PetMD (pregledal veterinar), CFA, primerjava registrov World Cat Congress in genetski laboratorij UC Davis. Pravila igre so splošna mačja pravila (igra s palico 2× na dan, pesek, voda 2× na dan); mucek pride pri **3 mesecih** (rodovniški mucki, PDSA); poldolgo vodoodbojno dlako otrok **počeše 1× na teden** (PetMD in GCCF: enkrat na teden), sicer se dlaka zavozla. Videz za AI: trikotna glava z dolgim ravnim profilom, zelo dolg košat rep, nikoli točkasti vzorec ali čokoladna barva.

**Zakaj je pomembno:** Norveška gozdna mačka je v FIFe peta najbolj registrirana pasma (4.105 v letu 2024). Za starše, ki iščejo mladička, register zdaj pokaže tudi konkreten test: FIFe za vzrejo zahteva DNK-test za dedno bolezen GSD IV pri starših — o tem lahko vprašate vzreditelja.

**Številke:** 6 novih virov (C36–C41) in 1 vir za seznam testov staršev (K21), 1 nova migracija (dve omejitvi pasme), 0 novih mehanik (česanje že obstaja, nova je samo vrednost 1× na teden); Pest **2304** testov, Jest **2024**, izvoz registra **37** testov (vsi zeleni). V aplikaciji skrito; na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Norveška gozdna mačka je nežna in prijazna, a njeno poldolgo dlako je treba vsaj enkrat na teden počesati; pri vzreditelju vprašajte za DNK-test GSD IV pri starših.« (*ko bodo mačke v aplikaciji*)
- 💼 Investitorji: »Peta plačljiva mačka po istem samodejnem postopku — nova pasma ne potrebuje nove kode za pravila igre.«
- 🤝 Partnerji (vzreditelji, zavetišča, veterinarji): »Register PetPrep za norveško gozdno mačko navaja test staršev, ki ga zahteva FIFe.« (*ko bo stran registra objavljena; mačke v aplikaciji še niso vklopljene*)
- 📣 Omrežja: še ne — mačke niso vklopljene.
- 🛠 Tehnično: »Tretja mačka z isto vrstico česanja 1× na teden — vrednost iz vira, mehanika že obstaja.«

---

## 2026-10-11 — Administracija dobi pravo nadzorno ploščo in dva jezika

**Kaj:** odstranjeni Filamentovi kartici »Welcome« in »Filament v3«; namesto njiju 9 gradnikov: 6 glavnih številk z mini grafi, vrstica »Potrebuje pozornost« (bolni ljubljenčki, čakajo na plačilo, konec igre, stanje stikala za mačke), 4 grafi (rast, aktivnost skrbi po skupinah s filtrom psi/mačke, pasme, brezplačni/plačani), tabeli zadnjih ljubljenčkov in nakupov ter poraba AI. Eno stikalo obdobja (7 / 30 / 90 dni, 12 mesecev). Celotna administracija je zdaj v angleščini s preklopom EN / SL (prej je bila ena stran slovenska).
**Zakaj je pomembno:** pred beto (~20 testnih družin) David na en pogled vidi rast, plačila in težave, brez SQL-a.
**Kako povedati:** 💼 »Interni nadzor rasti in plačil od prvega dne« · 🛠 Filament 3 widgeti + page filters, dnevna razdelitev po ljubljanskem času, i18n s piškotkom.

---

## 2026-10-11 — Sibirska mačka: četrta plačljiva mačka (M5-R10-16)

**Kaj se je zgodilo:** PetPrep ima četrto plačljivo pasmo mačke — **sibirsko mačko**. Dodana je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`) in je skrita skupaj z vsemi mačkami, dokler jih David ne vklopi. Raziskava: **3 novi viri (C33–C35)** — standard FIFe, stran pasme GCCF in PetMD (pregledal veterinar). Pravila igre so splošna mačja pravila (igra s palico 2× na dan, pesek, voda 2× na dan); mucek pride pri **3 mesecih** (rodovniški mucki, PDSA); gosto poldolgo dlako otrok **počeše 1× na teden** (PetMD: vsaj enkrat na teden), sicer se dlaka zavozla. Videz za AI: gosta dlaka z ovratnikom, nikoli točkasti vzorec (to je druga pasma, Neva Masquerade), modre oči samo pri beli mački.

**Zakaj je pomembno:** Sibirska mačka je v FIFe četrta najbolj registrirana pasma (4.420 v letu 2024). Pogosto jo oglašujejo kot »hipoalergeno« — PetPrep tega nikoli ne trdi (PetMD: »Siberians are not considered to be hypoallergenic cats.«), kar je pomembno za starše otrok z alergijo.

**Številke:** 3 novi viri (C33–C35), 1 nova migracija (dve omejitvi pasme), 0 novih mehanik (česanje že obstaja, nova je samo vrednost 1× na teden); Pest **2265** testov, Jest **2022**, izvoz registra **36** testov (vsi zeleni). V aplikaciji skrito; na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Sibirska mačka je igriva in potrpežljiva, a njeno gosto dlako je treba vsaj enkrat na teden počesati — in ni ›hipoalergena‹.« (*ko bodo mačke v aplikaciji*)
- 💼 Investitorji: »Četrta plačljiva mačka po istem samodejnem postopku — nova pasma ne potrebuje nove kode za pravila igre.«
- 🤝 Partnerji (vzreditelji, zavetišča, veterinarji): »V registru živali PetPrep sibirska mačka nikoli ni predstavljena kot primerna za alergike.« (*ko bo stran registra objavljena; mačke v aplikaciji še niso vklopljene*)
- 📣 Omrežja: še ne — mačke niso vklopljene.
- 🛠 Tehnično: »Slug `siberian-cat`, da se register in portret nikoli ne zamenjata s sibirskim haskijem.«

---

## 2026-10-11 — Vsaka potreba pasme je v igri: česanje britanske kratkodlake in ragdolla

**Kaj se je zgodilo:** David je postavil stalno pravilo: **če katerakoli pasma karkoli potrebuje, tudi minimalno, mora to aplikacija omogočati** — nič več »predlog, ni zgrajeno«. Takoj sta dobili rutino »Počeši muco« še dve mački: **britanska kratkodlaka 1× na teden** (VCA: »vsaj enkrat na teden«) in **ragdoll 2× na teden** (PetMD: »enkrat do dvakrat na teden«; CFA in VetCompass pravita, da poldolga dlaka potrebuje redno nego). Če otrok v tednu zamudi vsaj polovico česanj, nastane vozel v dlaki — brez kazni, naslednje daljše česanje ga razreši. Pravilo je zdaj zapisano v runbook, zato ga vsak samodejni zagon za novo pasmo upošteva.

**Zakaj je pomembno:** Simulacija mora pokazati vso skrb, ki jo prava žival zahteva — tudi tisto, ki se zdi majhna. Starš tako pred nakupom vidi, da tudi kratkodlaka mačka potrebuje česanje.

**Številke:** 2 novi rutini (1× in 2× na teden), 1 splošno pravilo za vozel (polovica česanj tedna), 0 novih virov (C28, C30–C32 že zbrani); vse pasme mačk z virom za nego dlake imajo zdaj rutino (3 od 3 rodovniških mačk).

**Kako povedati:**
- 👩 Starši: »V PetPrep bo vsaka mačka zahtevala to, kar zahteva prava — tudi britanska kratkodlaka enkrat na teden potrebuje česanje.« (*ko bodo mačke v aplikaciji*)
- 💼 Investitorji: »Pravila igre izhajajo iz virov za vsako pasmo posebej; nobena potreba ne ostane neupoštevana.«
- 🤝 Partnerji (vzreditelji): »Otrok v simulaciji vadi tudi nego dlake, ki jo vaša pasma potrebuje.« (*načrt — ko bodo mačke vklopljene*)
- 📣 Omrežja: še ne — mačke niso vklopljene.
- 🛠 Tehnično: »`CatChoreService::mattedAfterMissed()` = ceil(cilj / 2); runbook §3 zahteva gradnjo vsake potrebe z virom v istem zagonu.«

---

## 2026-10-11 — »Pred nakupom« za ves svet, genetika na spletu kot »v razvoju« (M5-R11-06b)

**Kaj se je zgodilo:** Seznam »Pred nakupom« je zdaj mednaroden. Vsi obiskovalci vidijo splošne točke (pes 6, mačka 5), slovenski predpisi pa so v okvirju »V Sloveniji velja« samo na slovenski strani. Angleška stran ima eno vrstico, da se zakoni o starosti, čipiranju in cepljenju razlikujejo po državah, in ne navaja slovenskih virov. Na spletni strani sta genski test in kartica za veterinarja označena kot *v razvoju* (domača stran, stran AI asistenta, investitorji).

**Zakaj je pomembno:** PetPrep je narejen za ves svet — Američana slovenski pravilnik ne zanima. Nova država = nove vrstice z oznako države, brez nove kode. Genetika »v razvoju« pokaže smer brez obljube datuma.

**Številke:** 11 splošnih točk za vse (pes 6, mačka 5), 8 slovenskih; angleške strani: 0 slovenskih virov (preverjeno v HTML, JSON-LD in `llms`); izvoz registra 33 testov zelenih.

**Kako povedati:**
- 👩 Starši: »Na strani vsake pasme: kaj vprašati vzreditelja — in kaj pri tem velja v vaši državi.«
- 💼 Investitorji: »Genetika je naslednji prihodkovni del faze 2; na spletu jo že predstavljamo kot ›v razvoju‹.«
- 📣 Omrežja: »Kupujete mladička? 6 vprašanj za vzreditelja« (povezava na register).
- 🛠 Tehnično: »Predpis države je ena vrstica s `country: \"SI\"`; spletna stran ga pokaže le na straneh tega jezika in skrije vire, ki jih navaja samo on.«

---

## 2026-10-11 — Veterinar predlaga genetiko; register dobi »Pred nakupom: kaj preveriti pri vzreditelju« (M5-R11-06)

**Kaj se je zgodilo:** Veterinar je Davidu predlagal tri stvari: genski test v aplikaciji, izpis pasem za mešančka iz rezultata testa in vzrejne pogoje po pasmi. David je v vprašalniku odločil: genski del (nakup testa, AI izpis z viri, kartica za veterinarja) gre v **fazo 2** za pse in mačke, lasten PetPrep test je dolgoročni cilj, **seznam »Pred nakupom« pa takoj**. Zdaj ima vsaka stran pasme na petprep.si sekcijo s splošnimi točkami (slovenski predpisi: po pravilniku iz 2009 vsaj 8 tednov za mladička psa in 12 za mačjega, mikročip do 8. tedna, prijava v 7 dneh, obvezno cepljenje proti steklini; profil DNK vzrejnih psov, ki je po navedbi Veterinarske fakultete pri KZS obvezen) in z zdravstvenimi testi staršev za to pasmo.

**Zakaj je pomembno:** Družina pred nakupom pogosto ne ve, kaj vprašati. Kavalir potrebuje pregled srca, nemški ovčar slikanje kolkov in komolcev, maine coon gensko testiranje na HCM — PetPrep to zdaj pove za vsako pasmo, z viri in brez obljub. Je prvi korak od simulacije k pomoči pri resnični odločitvi (faza 2).

**Številke:** 17 pasem (14 psov, 3 mačke), 15 splošnih točk (pes 10, mačka 5), 20 novih virov (K1–K20), 39 različnih testov; 16 pasem s seznamom ali izrecnim »testov ni«, 1 (britanska kratkodlaka) brez vira A/B — pošteno zapisano. Izvoz registra 33 testov (32 zelenih, 1 preskočen brez PHP). Neodvisni pregled je ostril besedila: slovenski predpisi so navedeni z letnico, tuja priporočila kot nasveti.

**Kako povedati:**
- 👩 Starši: »Preden kupite mladička: preverite, da je star vsaj 8 tednov, da ima čip in cepljenja — in prosite za izvide testov obeh staršev. Na petprep.si piše, katere teste potrebuje vaša pasma.«
- 🤝 Partnerji (veterinarji, pasemski klubi): »PetPrep kupce pošlje k odgovornim vzrediteljem — tistim, ki testirajo starše.«
- 💼 Investitorji: »Prvi korak v fazo 2: od simulacije do pomoči pri nakupu resnične živali; genetika (testi, izpis, kartica za veterinarja) je naslednji prihodkovni del.«
- 📣 Omrežja: kratka objava »5 stvari, ki jih preverite pri vzreditelju« s povezavo na register.
- 🛠 Tehnično: »Seznam je ločena datoteka z viri (`breeder-checklist/data.json`); izvoz preveri vsak citat, pasma brez vnosa je `not_checked`, nova pasma ga doda po runbooku.«

---

## 2026-10-11 — Ragdoll: tretja plačljiva mačka (M5-R10-15)

**Kaj se je zgodilo:** PetPrep ima tretjo plačljivo pasmo mačke — **ragdolla**. Dodan je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`) in je skrit skupaj z vsemi mačkami, dokler jih David ne vklopi. Raziskava: **4 novi viri (C29–C32)** — standard FIFe, stran pasme CFA, študija VetCompass (RVC) o več kot 21.000 ragdollih in PetMD (pregledal veterinar). Pravila igre so splošna mačja pravila (igra s palico 2× na dan, pesek, voda 2× na dan); mucek pride pri **3 mesecih** (rodovniški mucki, PDSA). Rutine česanja nima — to je po potrjenem specu samo pri Maine Coonu; rutina česanja poldolge dlake (PetMD: nekaterim zadošča 1–2× na teden, CFA: redno) čaka Davida. Videz za AI: vedno modre oči in svetlo telo s temnejšimi točkami, kot zahteva standard.

**Zakaj je pomembno:** Ragdoll je v FIFe tretja najbolj registrirana pasma (15.052 v letu 2024). Je prva mačka, ki ima v registru tudi zdravstvene teme (dedna srčna bolezen HCM; nega zob, teže in krempljev) — kot pri psih samo z virom in brez odstotkov.

**Številke:** 4 novi viri (C29–C32), 1 nova migracija (dve omejitvi pasme), 0 novih pravil igre; Pest **2240** testov, Jest **2019**, izvoz registra **30** testov (vsi zeleni). V aplikaciji skrito; na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Ragdoll je velika, nežna mačka, ki vam sledi iz sobe v sobo — a njeno poldolgo dlako je treba redno počesati.« (*ko bodo mačke v aplikaciji*)
- 💼 Investitorji: »Tretja plačljiva mačka po istem samodejnem postopku — nova pasma ne potrebuje nove kode za pravila igre.«
- 🤝 Partnerji (vzreditelji, zavetišča, veterinarji): »V registru živali PetPrep je pri ragdollu tudi zdravje z viri — HCM ter nega zob, teže in krempljev.« (*register: stran »kmalu«, mačke v aplikaciji še niso vklopljene*)
- 📣 Omrežja: še ne — mačke niso vklopljene.
- 🛠 Tehnično: »Druga mačka po runbooku: `CAT_BREEDS` + ena migracija; izvoz registra ima prvič mačje zdravstvene ključe.«

---

## 2026-10-11 — Britanska kratkodlaka mačka: druga plačljiva mačka, prvič po runbooku (M5-R10-14)

**Kaj se je zgodilo:** PetPrep ima drugo plačljivo pasmo mačke — **britansko kratkodlako mačko** (British Shorthair). Je prva mačka, dodana v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`), in je skrita skupaj z vsemi mačkami, dokler jih David ne vklopi. Raziskava: **3 novi viri (C26–C28)** — standard FIFe, stran pasme CFA in VCA. Pravila igre so splošna mačja pravila (igra s palico 2× na dan, pesek, voda 2× na dan); mucek pride pri **3 mesecih**, ker rodovniški mucki gredo od doma pri 12–13 tednih (PDSA). Rutine česanja nima — to je po potrjenem specu samo pri Maine Coonu; tedensko česanje kratke dlake (VCA) čaka Davida.

**Zakaj je pomembno:** Britanska kratkodlaka je v FIFe druga najbolj registrirana pasma (16.278 v letu 2024). Pokaže, da isti postopek, ki je dodal 13 pasem psov, deluje tudi za mačke: nova pasma prinese le toliko novih pravil, kolikor jih zahtevajo viri.

**Številke:** 3 novi viri (C26–C28), 1 nova migracija (dve omejitvi pasme), 0 novih pravil igre; Pest **2217** testov, Jest **2017**, izvoz registra **29** testov (vsi zeleni). V aplikaciji skrito; na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Britanska kratkodlaka mačka je mirna in rada ima vse v družini, a ne mara, da jo nosite naokrog.« (*ko bodo mačke v aplikaciji*)
- 💼 Investitorji: »Druga plačljiva mačka po istem samodejnem postopku kot psi — razširitev na mačke ne zahteva nove kode za vsako pasmo.«
- 🤝 Partnerji (vzreditelji, zavetišča, veterinarji): »PetPrep bo pred izbiro mačke pokazal dnevno skrb — igro, pesek, vodo — z viri.« (*načrt — ko bodo mačke vklopljene*)
- 📣 Omrežja: še ne — mačke niso vklopljene.
- 🛠 Tehnično: »Prva mačka po runbooku: migracija razširi tudi mačji seznam v `pets_species_breed_check`; `catRows()` zdaj teče po `CAT_BREEDS`.«

---

## 2026-10-10 — Sibirski haski: trinajsta nova pasma in oznaka za pse, ki radi pobegnejo (M5-R10-13)

**Kaj se je zgodilo:** PetPrep ima štirinajsto plačljivo pasmo psa — **sibirskega haskija**. Dodan je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`), ki jih je David potrdil 10. 10. 2026. Raziskava: **8 novih virov (S158–S165)** — standard in nomenklatura FCI, stran pasme, standard in Breed Watch The Royal Kennel Club, PDSA, standard AKC in IPFD DogWellNet. Pravila igre: odrasel **120 minut = 12.000 korakov** na dan (RKC »več kot 2 uri«, PDSA »najmanj dve uri«), starejši 90 minut = 9.000, mladiček od 2.000 korakov do 12.000 pri 12 mesecih; uči se enako hitro kot mešanček (Coren: rang 45); starejši je od **90 mesecev** (7,5 leta; iz spodnje meje RKC »več kot 10 let« — začasno, dokler ne preverimo McMillan 2024). Nova oznaka v izbirniku: **»rad pobegne — potrebuje varno, visoko ograjo«**.

**Zakaj je pomembno:** Haski je ena tistih pasem, ki jih družine izberejo zaradi videza, potem pa jih presenetita količina gibanja in to, kako rad pobegne. Izbirnik zdaj mirno in z viri pove oboje — in haskija ne označi kot psa za družine z majhnimi otroki, ker ga PDSA zanje ne priporoča.

**Številke:** 8 novih virov (S158–S165), 7 oznak (2 + 5), 1 nova oznaka (`secure_fencing`), 1 nova migracija; Pest **2195** testov, Jest **2014**, izvoz registra **28** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Haski je lep in prijazen, a potrebuje več kot dve uri gibanja na dan, zelo varno ograjen vrt in veliko česanja — in najbolje se znajde pri odraslih ali najstnikih.« (*ko bo nova različica v trgovini*)
- 💼 Investitorji: »Štirinajsta plačljiva pasma, deseta dodana samodejno — vsaka nova pasma prinese le toliko novih pravil, kolikor jih zahtevajo viri.«
- 🤝 Partnerji (vzreditelji, zavetišča, veterinarji): »PetPrep staršem pred izbiro pokaže, da haski potrebuje veliko gibanja in varno, visoko ograjo — preden pride domov.«
- 📣 Omrežja: »Veliko energije, gost kožuh in talent za pobeg. Ste pripravljeni na haskija?« (*ko bo haski v trgovini*)
- 🛠 Tehnično: »Življenjska doba po vrstnem redu runbooka: McMillan 2024 in VetCompass nista dala vrednosti, zato spodnja meja RKC (10 let → 90 mesecev), začasno; register dobi novo skupino FCI 5 in novo velikost `medium_large`.«

---

## 2026-10-10 — Bernski planšarski pes: dvanajsta nova pasma in prva oznaka za krajše življenje (M5-R10-12)

**Kaj se je zgodilo:** PetPrep ima trinajsto plačljivo pasmo psa — **bernskega planšarskega psa** (berner). Dodan je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`), ki jih je David potrdil 10. 10. 2026. Raziskava: **8 novih virov (S150–S157)** — standard in nomenklatura FCI, stran pasme in standard The Royal Kennel Club, PDSA, Woodgreen, švicarska raziskava življenjske dobe (Klopfenstein idr. 2016) in Wikipedija (le kot alternativa). Pravila igre: odrasel **60 minut = 6.000 korakov**, starejši 45 minut = 4.500, mladiček doseže 6.000 pri 6 mesecih; uči se **1,5-krat** hitreje kot mešanček (Coren: rang 22); meja starejšega psa **76 mesecev** je le Claudov predlog (vrednosti McMillan 2024 in VetCompass nista bili dosegljivi) in čaka Davidovo potrditev.

**Zakaj je pomembno:** Prvič starš v izbirniku vidi, da pasma običajno živi manj kot deset let — mirno, brez številk, z oznako »krajša življenjska doba«. Za družino, ki psa izbira z otrokom, je to dejstvo, ki ga je dobro vedeti vnaprej.

**Številke:** 8 novih virov (S150–S157), 5 oznak (2 + 3), 1 nova oznaka (`shorter_lifespan`), 1 nova migracija; Pest **2168** testov, Jest **2006**, izvoz registra **27** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Berner je velik, prijazen družinski pes, ki potrebuje okoli uro gibanja na dan, veliko prostora in veliko česanja — in običajno živi manj kot deset let.« (*ko bo nova različica v trgovini*)
- 💼 Investitorji: »Trinajsta plačljiva pasma, deveta dodana samodejno — katalog zdaj pošteno pove tudi, kako dolgo pes živi.«
- 🤝 Partnerji (vzreditelji, veterinarji): »PetPrep staršem pred izbiro pokaže oznako »krajša življenjska doba« ter da pes potrebuje veliko prostora in česanja.«
- 📣 Omrežja: »Velik, mehak in vdan družini. Je berner pravi za vas?« (*ko bo berner v trgovini*)
- 🛠 Tehnično: »Pravilo runbooka ni imelo vrstice za pasmo brez McMillan / VetCompass / spodnje meje RKC — uporabili smo najbližjo (recenzirana mediana pasme), vrednost pa v bazi označili kot nepreverjeno (`verified = false`), dokler je David ne potrdi.«

---

## 2026-10-10 — Zahodnoškotski beli terier: enajsta nova pasma in prva oznaka za kožo (M5-R10-11)

**Kaj se je zgodilo:** PetPrep ima dvanajsto plačljivo pasmo psa — **zahodnoškotskega belega terierja** (westie). Dodan je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`), ki jih je David potrdil 10. 10. 2026. Raziskava: **8 novih virov (S142–S149)** — standard in nomenklatura FCI, stran pasme, standard in Breed Watch The Royal Kennel Club, PDSA ter raziskava VetCompass (Royal Veterinary College). Pravila igre: odrasel **60 minut gibanja = 6.000 korakov** na dan (RKC »do 1 ure«, PDSA »ura na dan«), starejši 45 minut = 4.500, mladiček od 2.000 korakov do 6.000 pri 6 mesecih; starejši od **121 mesecev** (približno 10 let; iz mediane VetCompass 13,4 leta — začasno); uči se enako hitro kot mešanček (Coren: rang 47). Nova oznaka v izbirniku: **»občutljiva koža — nagnjenost k srbenju in vnetjem«**.

**Zakaj je pomembno:** Prvič smo v aplikacijo prenesli skrb za dobrobit, ki ni povezana z obliko telesa, ampak s kožo: The Royal Kennel Club sodnikom naroča, naj bodo pri tej pasmi pozorni na znake vnetja kože. Starš to izve v izbirniku, preden izbere psa — mirno, brez številk. Oznaka namenoma ne govori o »alergijah«, da je nihče ne razume kot obljubo glede alergij ljudi.

**Številke:** 8 novih virov (S142–S149), 7 oznak (3 + 4), 1 nova oznaka (`sensitive_skin`), 1 nova migracija; Pest **2142** testov, Jest **1998**, izvoz registra **26** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Westie je majhen, pogumen terier, ki potrebuje okoli uro gibanja na dan — in kožo, na katero morate paziti skupaj z veterinarjem.« (*ko bo nova različica v trgovini*)
- 💼 Investitorji: »Dvanajsta plačljiva pasma, osma dodana samodejno — pravila za dobrobit zdaj pokrijejo tudi kožne težave, ne le obliko telesa.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep staršem že pred izbiro pokaže oznako »občutljiva koža«; v vodiču za starše jim svetujemo, naj se o negi kože posvetujejo z veterinarjem.«
- 📣 Omrežja: »Bel, pogumen in poln samozavesti. Je westie pravi za vašo družino?« (*ko bo westie v trgovini*)
- 🛠 Tehnično: »Varovalo besednjaka je zavrnilo ključ `skin_allergies` (beseda »allerg«) — oznaka je zato `sensitive_skin`.«

---

## 2026-10-10 — Havanski bišon: deseta nova pasma in najkrajši sprehodi v katalogu (M5-R10-10)

**Kaj se je zgodilo:** PetPrep ima enajsto plačljivo pasmo psa — **havanskega bišona**. Dodan je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`), ki jih je David potrdil 10. 10. 2026. Raziskava: **6 novih virov (S136–S141)** — standard in nomenklatura FCI, stran pasme in standard The Royal Kennel Club, PDSA in standard AKC. Pravila igre: odrasel **30 minut gibanja = 3.000 korakov** na dan (RKC »do 30 minut«, PDSA »okoli 30 minut«), starejši 23 minut = 2.300, mladiček od 2.000 korakov do 3.000 pri 3 mesecih; starejši od **108 mesecev** (9 let; spodnja meja RKC »več kot 12 let« — začasno); uči se enako hitro kot mešanček (v Corenovi lestvici ga ni).

**Zakaj je pomembno:** Najmanjši pes v katalogu (3–6 kg), ki mu zadošča pol ure gibanja na dan — družine, ki ne morejo vsak dan na dolg sprehod, zdaj lahko preizkusijo psa, ki jim ustreza. Aplikacija pošteno pove ceno: dolga dlaka potrebuje česanje vsak dan. Dlaka mu skoraj ne izpada, a aplikacija ga nikoli ne imenuje »hipoalergen« (takega psa ni). Ni pasma s skrbjo za dobrobit, zato sme v marketing.

**Številke:** 6 novih virov (S136–S141), 5 oznak (4 + 1), brez nove oznake, 1 nova migracija, 46 vrstic pravil po starosti; Pest **2116** testov, Jest **1990**, izvoz registra **25** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Havanski bišon je majhen, vesel pes — po standardu FCI ima rad otroke — in mu zadošča pol ure sprehoda — a dolgo dlako je treba česati vsak dan.« (*ko bo nova različica v trgovini*)
- 💼 Investitorji: »Enajsta plačljiva pasma, sedma dodana samodejno po vnaprej potrjenih pravilih — prvič tudi pasma, ki je Coren ni rangiral; pravila to pokrijejo brez človeka.«
- 🤝 Partnerji (vzreditelji, veterinarji): »PetPrep staršem pove, naj pri vzreditelju vprašajo za pregled oči.«
- 📣 Omrežja: »Pol ure sprehoda, a česanje vsak dan. Je havanski bišon pravi za vašo družino?« (*ko bo havanski bišon v trgovini*)
- 🛠 Tehnično: »Prva pasma brez Corenovega ranga — izvoz registra zdaj prazen rang preskoči, namesto da bi si izmislil številko.«

---

## 2026-10-10 — Avstralski ovčar: deveta nova pasma in prvi pastir, ki »pase« otroke (M5-R10-09)

**Kaj se je zgodilo:** PetPrep ima deseto plačljivo pasmo psa — **avstralskega ovčarja**. Dodan je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`), ki jih je David potrdil 10. 10. 2026. Raziskava: **5 novih virov (S131–S135)** — standard in nomenklatura FCI, stran pasme The Royal Kennel Club, PDSA in objavljeni članek McMillan 2024. Pravila igre: odrasel **120 minut gibanja = 12.000 korakov** na dan (RKC »več kot 2 uri«, PDSA »vsaj dve uri«), starejši 90 minut = 9.000, mladiček od 2.000 korakov do 12.000 pri 12 mesecih; starejši od **90 mesecev** (0,75 × spodnja meja RKC »več kot 10 let« — v besedilu članka McMillan 2024 vrednosti za to pasmo ni, dodatna tabela in tabela Dogs Trust v tem zagonu nista bili dosegljivi; začasno); uči se **enako hitro** kot mešanček (Coren: 42. mesto).

**Zakaj je pomembno:** Avstralski ovčar je eden najbolj priljubljenih psov, a ni za vsako družino. Aplikacija to pove z viri: veliko gibanja, miselni izzivi, pri igri lahko »pase« otroke (PDSA ga zato ne priporoča družinam z manjšimi otroki). Barva merle je pri njem v standardu — AI ga privzeto nariše modrega merla —, parjenja dveh merlov pa ne prikazujemo nikjer (tveganje za vid in sluh). Ni pasma s skrbjo za dobrobit zaradi zgradbe, zato sme v marketing.

**Številke:** 5 novih virov (S131–S135), 9 oznak (3 + 6), brez nove oznake, 1 nova migracija, 46 vrstic pravil po starosti; Pest **2089** testov, Jest **1982**, izvoz registra **23** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Avstralski ovčar je pameten in zvest, a potrebuje več kot dve uri gibanja na dan in veliko miselnih izzivov. Z manjšimi otroki previdno — rad jih ›pase‹.« (*ko bo nova različica v trgovini*)
- 💼 Investitorji: »Deseta plačljiva pasma, šesta dodana samodejno po vnaprej potrjenih pravilih — od raziskave do objave brez človeka v zanki, z neodvisnim pregledom pred združitvijo.«
- 🤝 Partnerji (vzreditelji, veterinarji): »Register živali na petprep.si bo staršem svetoval, naj pri vzreditelju vprašajo za preglede kolkov, komolcev, oči in test MDR1.« (*ko bo stran objavljena*)
- 📣 Omrežja: »Merle kožuh in energije za dva. Ste pripravljeni na dve uri sprehoda na dan?« (*ko bo avstralski ovčar v trgovini*)
- 🛠 Tehnično: »Prva pasma, pri kateri je merle standardna barva — prompt za AI jo dovoli, izvoz registra pa ima nov ključ o vzreji (stavek pride na spletno stran) namesto opozorila o barvi.«

---

## 2026-10-10 — Jazbečar: osma nova pasma, prva z oznako za dolg hrbet (M5-R10-08)

**Kaj se je zgodilo:** PetPrep ima deveto plačljivo pasmo psa — **jazbečarja** (standardna velikost, kratkodlaki). Dodan je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`), ki jih je David potrdil 10. 10. 2026. Raziskava: **7 novih virov (S124–S130)** — nomenklatura FCI, stran pasme in standard The Royal Kennel Club, PDSA (pasma in stran o zdrsu diska), British Veterinary Association in poročilo o McMillan 2024. Pravila igre: odrasel **60 minut gibanja = 6.000 korakov** na dan (RKC »do 1 ure«, PDSA »vsaj 1 ura«), starejši 45 minut = 4.500, mladiček od 2.000 korakov do 6.000 pri 6 mesecih; starejši od **108 mesecev** (0,75 × spodnja meja RKC »več kot 12 let« — McMillan 2024 navaja le pritlikavega jazbečarja); uči se **enako hitro** kot mešanček (Coren: 49. mesto).

**Zakaj je pomembno:** Jazbečar je pasma, pri kateri veterinarji opozarjajo na telesno zgradbo: dolg hrbet in kratke noge ga delajo nagnjenega k zdrsu diska. Aplikacija to pove mirno, brez številk — nova oznaka **»dolg hrbet — težave s hrbtenico, brez skakanja«** — in AI jazbečar je zmerne postave, ne pretirano dolg. Ker v preverjenih virih (BVA S128) nismo našli veterinarskega priporočila proti oglaševanju z jazbečarji, ostane v marketingu, a brez obljub o zdravju in brez prizorov skakanja.

**Številke:** 7 novih virov (S124–S130), 4 oznake (1 + 3), 1 nova oznaka (`back_spine`), 1 nova migracija; Pest **2062** testov, Jest **1974**, izvoz registra **22** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Jazbečar ima rad ljudi in se z otroki praviloma dobro razume — a zaradi dolgega hrbta ne sme skakati, naj ostane vitek, in sam doma ne zdrži dobro. Pri vzreditelju vprašajte za pregled hrbtenice staršev.« (*ko bo nova različica v trgovini*)
- 💼 Investitorji: »Deveta plačljiva pasma, peta dodana samodejno po vnaprej potrjenih pravilih; tretja, pri kateri je pravilo dobrobiti samo ustvarilo novo, z viri podprto opozorilo (po nemškem ovčarju in kavalirju) — prva za dolg hrbet.«
- 🤝 Partnerji (veterinarji, zavetišča): »PetPrep pri jazbečarju ne skriva zdravja hrbtenice — oznaka in vodič za starše povesta, zakaj je pomemben pregled hrbtenice pri vzreditelju.«
- 📣 Omrežja: »Kratke noge, dolg hrbet, veliko srce. In nobenih skokov s kavča.« (*ko bo jazbečar v trgovini*)
- 🛠 Tehnično: »Prva pasma iz skupine FCI brez oštevilčene sekcije — izvoz registra zdaj pozna `section: null`.«

---

## 2026-10-10 — Veliki koder: sedma nova pasma, četrtič po stalnih pravilih (M5-R10-07)

**Kaj se je zgodilo:** PetPrep ima osmo plačljivo pasmo psa — **velikega kodra** (Poodle (Standard)). Dodan je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`), ki jih je David potrdil 10. 10. 2026. Raziskava: **6 novih virov (S118–S123)** — standard FCI 172 in nomenklatura FCI, stran pasme in standard The Royal Kennel Club, PDSA in tabela pričakovane življenjske dobe Dogs Trust (podatki McMillan 2024). Pravila igre: odrasel **60 minut gibanja = 6.000 korakov** na dan (RKC »do 1 ure«, PDSA »okoli 1 ure«), starejši 45 minut = 4.500, mladiček od 2.000 korakov do 6.000 pri 6 mesecih; starejši od **108 mesecev** (0,75 × spodnja meja RKC »več kot 12 let« — tabela Dogs Trust ima le skupno vrednost za vse kodre, zato je nismo uporabili); uči se **2× hitreje** kot mešanček (Coren: 2. mesto).

**Zakaj je pomembno:** Kodru dlaka ne izpada (RKC »Sheds: No«) — a to ni isto kot »hipoalergen«, in tega izraza PetPrep nikjer ne uporablja (noben pes ni). Aplikacija pošteno pove obe plati: »dom, kjer želite manj dlak« in hkrati »potrebuje česanje« — po virih vsak dan, z rednim striženjem pri pasjem frizerju. Ker ni pasma s skrbjo za dobrobit zaradi zgradbe (RKC Breed Watch kategorija 1), ga lahko uporabimo v marketingu — vedno brez obljube »hipoalergen«.

**Številke:** 6 novih virov (S118–S123), 5 oznak (4 + 1), 0 novih oznak, 1 nova migracija; Pest **2035** testov, Jest **1966**, izvoz registra **21** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Veliki koder je pameten, ubogljiv pes, ki se z otroki praviloma dobro razume, če je lepo socializiran. Dlaka mu ne izpada, zato pa potrebuje vsakodnevno česanje in redno striženje. V PetPrep se uči hitro — a skrb za dlako ostane.« (*ko bo nova različica v trgovini*)
- 💼 Investitorji: »Osma plačljiva pasma, četrta dodana samodejno po vnaprej potrjenih pravilih; prvič z izrecnim varovalom proti zavajajočemu marketinškemu izrazu (»hipoalergen«).«
- 🤝 Partnerji (veterinarji, zavetišča): »PetPrep pri kodru ne obljublja psa brez alergij — pove le, da mu dlaka ne izpada, in da potrebuje veliko nege.«
- 📣 Omrežja: »Koder ne pušča dlak po kavču. Zato pa vsak dan čaka na krtačo.« (*ko bo koder v trgovini*)
- 🛠 Tehnično: »Prvi primer, ko McMillan 2024 pasmo združuje čez velikosti (»Poodle«) — runbook takrat pade na spodnjo mejo RKC; skupna vrednost ostane v raziskavi kot alternativa.«

---

## 2026-10-10 — Bigl: šesta nova pasma, tretjič po stalnih pravilih (M5-R10-06)

**Kaj se je zgodilo:** PetPrep ima sedmo plačljivo pasmo psa — **bigla** (Beagle). Dodan je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`), ki jih je David potrdil 10. 10. 2026. Raziskava: **7 novih virov (S111–S117)** — standard FCI 161 in nomenklatura FCI, stran pasme in standard The Royal Kennel Club, PDSA, raziskava VetCompass o biglih (O'Neill in sod. 2025, skoraj 20.000 biglov) in povzetek RVC. Pravila igre: odrasel **60 minut gibanja = 6.000 korakov** na dan (RKC »do 1 ure«; PDSA na isti strani navaja 1 uro in uro in pol, zato velja RKC), starejši 4.500 korakov od 102. meseca (0,75 × mediana 11,28 leta), uči se **pol hitreje** kot mešanček (0,5× — Coren ga uvršča med pasme, ki ukaze najtežje ubogajo).

**Zakaj je pomembno:** Bigl je ena najbolj priljubljenih družinskih pasem, a viri so jasni: potrebuje družbo (sam laja in grize stvari), je nagajiv pri učenju in se hitro zredi — v britanski veterinarski praksi je prekomerna teža najpogostejša diagnoza. PetPrep to pokaže z mirnimi oznakami »družinsko življenje« / »izpada mu dlaka«, »ko se dolgočasi, grize stvari« in s počasnejšim učenjem v igri. Ker bigl ni pasma s skrbjo za dobrobit zaradi zgradbe (RKC Breed Watch kategorija 1), ga lahko uporabimo tudi v marketingu.

**Številke:** 7 novih virov (S111–S117), 46 vrstic `breed_stage_params`, 3 oznake (1 + 2), 0 novih oznak, 1 nova migracija; Pest **2009** testov, Jest **1958**, izvoz registra **20** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Bigl je vesel družinski pes, ki potrebuje okoli eno uro gibanja na dan — in družbo. Sam se dolgočasi, laja in lahko grize stvari, pri hrani pa ga je treba paziti, ker se rad zredi. V PetPrep otrok občuti, da se bigl uči počasneje kot drugi psi.« (*ko bo nova različica v trgovini*)
- 💼 Investitorji: »Sedma plačljiva pasma, tretja dodana samodejno po vnaprej potrjenih pravilih — raziskava z viri, številke igre, testi in dokumentacija v enem zagonu.«
- 🤝 Partnerji (veterinarji, zavetišča): »PetPrep pri biglu sledi The Royal Kennel Club, PDSA in VetCompass — družine pripravi na družbo, šolanje z nagradami in skrb za težo.«
- 📣 Omrežja: »Misliš, da je bigl lahek pes? Vpraša te za družbo, za sprehod — in za tvoje copate.« (*ko bo bigl v trgovini*)
- 🛠 Tehnično: »Prvi pes brez teže v standardu FCI / RKC — teža iz PDSA; ko si vira nasprotujeta, runbook izbere RKC in drugo vrednost zapiše kot alternativo.«

---

## 2026-10-10 — Kavalir King Charles španjel: peta nova pasma, drugič po stalnih pravilih (M5-R10-05)

**Kaj se je zgodilo:** PetPrep ima šesto plačljivo pasmo psa — **kavalirja King Charles španjela** (Cavalier King Charles Spaniel). Dodana je v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`), ki jih je David potrdil 10. 10. 2026. Raziskava: **8 novih virov (S103–S110)** — standard FCI 136 in nomenklatura FCI, stran pasme, standard in Breed Watch The Royal Kennel Club, PDSA, raziskava VetCompass (Summers 2015) in Univerza v Bristolu. Pravila igre: odrasel **60 minut gibanja = 6.000 korakov** na dan (RKC »do 1 ure«, PDSA »vsaj 1 uro«), starejši 4.500, mladiček od 2.000 do 6.000 (pri 6 mesecih); starejši je od 90. meseca (mediana VetCompass 9,99 leta); uči se enako hitro kot mešanček.

**Zakaj je pomembno:** Kavalir je nežen, družinski pes, primeren tudi za stanovanje — a britanski veterinarski viri opozarjajo na bolezen srčne zaklopke in bolečo bolezen hrbtenjače, povezano z obliko lobanje. PetPrep staršem mirno svetuje, naj vprašajo za zdravstvene teste staršev mladička (srce, MRI), Pasma je v aplikaciji in **tudi v marketingu** (David 10. 10. 2026: kavalir ni izločen — v marketingu pa ne obljubljamo zdravja pasme in ne skrivamo oznake o srcu in hrbtenjači). Nova oznaka »srce in hrbtenjača — preverite zdravstvene teste« je brez odstotkov.

**Številke:** 8 novih virov (S103–S110), 46 vrstic `breed_stage_params`, 6 oznak (3 + 3), 1 nova oznaka v besednjaku (`heart_and_spine`), 1 nova migracija; Pest **1967** testov, Jest **1950**, izvoz registra **19** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Kavalir je ljubeč družinski pes, ki zadostuje z okoli eno uro gibanja na dan in se dobro znajde v stanovanju — a ne mara biti sam. Pri nakupu vprašajte za srčne preglede in MRI staršev mladička. V PetPrep to vidite, preden se odločite.« (*ko bo nova različica v trgovini*)
- 💼 Investitorji: »Šesta plačljiva pasma, druga dodana samodejno po vnaprej potrjenih pravilih — raziskava z viri, številke igre, testi in dokumentacija v enem zagonu.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri kavalirju sledi The Royal Kennel Club in PDSA — družine napoti k zdravstveno testiranim staršem (srčna shema, MRI), brez strašenja.«
- 📣 Omrežja: »Kavalir: nežen družinski pes za stanovanje, okoli 1 ura gibanja na dan, ne mara biti sam. Preden ga vzamete, preverite, ali sta starša mladička zdravstveno testirana (srce, MRI).« (David 10. 10. 2026: kavalir sme v marketing.)
- 🛠 Tehnično: »Odločitvena konstanta seederja ima pripono pasme (`… (pravilo runbooka, M5-R10-05)`), da se odločitve dveh samodejnih zagonov ne pomešajo; migracija samo razširi CHECK in je povratna.«

---

## 2026-10-10 — Stikalo za mačke v administraciji: najprej ena družina, potem vsi (M5-R06-09b)

**Kaj se je zgodilo:** Vklop mačk ni več vrstica v nastavitvah strežnika, ampak stran »Funkcije« v administraciji (samo superadmin). Trije načini: *Izklopljeno* (privzeto), *Samo testne družine* (izbereš starševske račune po e-pošti — vsa njihova družina dobi mačke) in *Vsi*. Sprememba velja v največ 1 minuti, brez SSH in ponovnega zagona; vsaka se zapiše (kdo, kdaj, prej → potem). Obstoječe muce delujejo v vsakem načinu — izklop ustavi samo nove. 16 novih avtomatskih testov (vsi trije načini × katalog, koda in prijava otroka, obstoječa muca po izklopu, predpomnilnik, dostop samo za superadmina, stari preglasitveni vklop).

**Zakaj je pomembno:** Novo žival lahko zdaj preizkusimo na pravi produkciji samo v svoji družini, preden jo vidijo testerji — in jo z enim klikom spet skrijemo, ne da bi kateremu otroku vzeli že posvojeno muco. Isti vzorec bo služil za vsako naslednjo funkcijo, ki jo uvajamo postopoma.

**Kako povedati:** 💼 »Funkcije uvajamo postopoma: najprej testna družina na produkciji, nato vsi — z revizijsko sledjo vsakega vklopa.« · 🛠 »Feature flag v bazi (JSON, predpomnjen 60 s, izbris ob shranjevanju), odločitev po družini zahtevka; obstoječe entitete niso nikoli zaklenjene; env ostane kot preglasitev za združljivost.« · 👩 *načrt:* ko bo preizkus končan, bodo mačke na voljo vsem družinam.
---

## 2026-10-10 — Nemški ovčar: četrta nova pasma, prvič po stalnih pravilih (M5-R10-04)

**Kaj se je zgodilo:** PetPrep ima peto plačljivo pasmo psa — **nemškega ovčarja** (German Shepherd Dog). Je prva pasma, dodana v samodejnem zagonu po pravilih runbooka (`docs/engineering/ADD_BREED_RUNBOOK.md`), ki jih je David potrdil 10. 10. 2026: vsaka številka sledi vnaprej dogovorjenemu pravilu in je zapisana z virom. Raziskava: **8 novih virov (S95–S102)** — standard FCI 166 in nomenklatura FCI, The Royal Kennel Club (stran pasme, standard in Breed Watch), PDSA, raziskava VetCompass (O'Neill 2017) in novica RVC. Številke igre: odrasel nemški ovčar potrebuje **120 minut gibanja = 12.000 korakov** na dan (RKC »več kot 2 uri«, PDSA »vsaj dve uri«), mladiček doseže ta cilj pri **12 mesecih**, starejši **9.000**; starejši postane pri **93 mesecih** (0,75 × 10,3 leta, mediana VetCompass); uči se **1,9× hitreje** od mešančka (Coren: 3. mesto). Izbirnik pokaže »Primerno za: aktivno družino, družinsko življenje, veliko hišo z vrtom« in »Upoštevajte: vsak dan potrebuje veliko gibanja, izpada mu dlaka, potrebuje česanje večkrat na teden, ko se dolgočasi, grize stvari, **kolki in zadnje noge — preverite zdravje sklepov**« (nova oznaka, brez odstotkov). AI videz: samo standardne barve (privzeto črno-rjav), raven hrbet in naravne zadnje noge — nikoli nagnjena razstavna drža.

**Zakaj je pomembno:** Nemški ovčar je ena najbolj znanih pasem, a The Royal Kennel Club pri njej opozarja na zgradbo zadnjih nog. PetPrep staršem mirno svetuje, naj izberejo vzreditelja z zdravstveno preverjenimi starši, pasma je v aplikaciji in **v marketingu** (David 10. 10. 2026; v oglasih ne obljubljamo zdravja pasme). Hkrati to pokaže, da se nova pasma doda brez ročnega odločanja — z istimi pravili, viri in testi kot prej.

**Številke:** 8 novih virov (S95–S102), 46 vrstic `breed_stage_params`, 8 oznak (3 + 5), 1 nova oznaka v besednjaku (`hips_hind_legs`), 1 nova migracija, 26 novih testov za pasmo; Pest **1941** testov, Jest **1942** (after merging main) testov, izvoz registra 18 testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje; fotografija in stran v registru živali sta naslednji korak (*načrt*).

**Kako povedati:**
- 👩 Starši: »Nemški ovčar je pameten delovni pes za aktivno družino z veliko prostora — potrebuje vsaj dve uri gibanja na dan. Pri nakupu vprašajte za zdravstveno preverjena starša psa (kolki in zadnje noge). V PetPrep to vidite, preden se odločite.« (*ko bo nova različica v trgovini*)
- 💼 Investitorji: »Peta plačljiva pasma — prva, dodana samodejno po vnaprej potrjenih pravilih: raziskava z viri, številke igre, testi in dokumentacija brez ročnega odločanja.«
- 🤝 Partnerji (veterinarji, vzreditelji): »PetPrep pri nemškem ovčarju sledi opozorilom The Royal Kennel Club — družine napoti k vzrediteljem s preverjenimi starši, brez strašenja.«
- 📣 Omrežja: »Nemški ovčar: pameten delovni pes za aktivno družino z veliko prostora, vsaj 2 uri gibanja na dan. Pri nakupu vprašajte za zdravstveno preverjena starša (kolki).« (David 10. 10. 2026: sme v marketing.)
- 🛠 Tehnično: »Nova lastnost `topline` v pozivu za AI (raven hrbet), nova država izvora v izvozu registra (Nemčija), migracija samo razširi CHECK in je povratna.«

---

## 2026-10-10 — Muca je v aplikaciji: vklop čaka samo še na stikalo na strežniku (M5-R06-09, del A)

**Kaj se je zgodilo:** Aplikacija od danes ve, da zna prikazati muco (`CAT_UI_READY`): pri izbiri ljubljenčka, ustvarjanju kode in otrokovi prijavi strežniku sporoči, da zna mačko. Dokler David na strežniku ne vklopi `PETPREP_CATS_ENABLED`, strežnik ponudi samo pse in aplikacija deluje natanko kot doslej — to preverjajo testi za obe stanji. Hkrati smo dokončali zadnja pasja besedila: plačilni zaslon 12-tedenskega izziva, pasica, vrstica »Nakupi / izziv«, gumb za nakup (bralnik zaslona) in opozorilo ob izbrisu zdaj govorijo o muci, ko gre za muco (»Muce, ki čakajo na izziv«, »En nakup velja za eno muco«, »Brezplačna domača mačka je brezplačna za vedno«), v družini s psom in muco pa nevtralno o ljubljenčkih. Pasja besedila so ostala bajt za bajt enaka. Mobilni testi: **1.934 zelenih** (145 sklopov), test pokritosti prevodov nima več nobene izjeme za plačila.

**Zakaj je pomembno:** Muca je nastajala skrita v več korakih (strežnik, podatki, pravila, obvestila, videz, zasloni, besedila). Zdaj sta do nje samo še dva Davidova koraka: nova gradnja aplikacije in eno stikalo na strežniku. Starejše aplikacije muce nikoli ne dobijo, zato testerji s staro gradnjo ne vidijo ničesar nepričakovanega.

**Kako povedati:** 📣 *načrt:* »Muca prihaja v PetPrep — samo še zadnji preizkus na telefonu.« · 👩 Ko bodo mačke vklopljene, lahko otrok izbere domačo mačko (brezplačno) ali Maine Coona (12-tedenski izziv, 49,99 €) — in vse, kar vidite kot starš, govori o muci, ne o psu. · 💼 Ena koda, dve vrsti: vklop nove vrste je ena nastavitev na strežniku, brez nove različice v trgovini po izdaji gradnje. · 🛠 Dvojno stikalo (zmožnost aplikacije + strežniška nastavitev) in prevodi, ki izberejo besedilo po skupini ljubljenčkov (pes / muca / oboje).

---

## 2026-10-10 — Register živali: realistične fotografije namesto ilustracij (M5-R11-05)

**Kaj se je zgodilo:** David je odločil, da so slike pasem na spletni strani realistične fotografije — enake vrste kot ljubljenčki v aplikaciji — in ne ilustracije. Isti model (`nano_banana_pro`), nov fotografski slog: cela postava, svetlo sivo studijsko ozadje, naravna senca, brez ljudi, napisov in ovratnice. Vseh 5 slik (border collie, labradorec, zlati prinašalec, francoski buldog, Maine Coon) je nastalo v enem zagonu na strežniku za **0,75 $** (5 × 0,15 $), vsako smo pregledali. Na spletu so označene »Fotografija, ustvarjena z AI«.

**Zakaj je pomembno:** Starš na spletu vidi isto podobo živali kot otrok v aplikaciji — bolj verodostojno in usklajeno. Oznaka AI ostane, da nihče ne misli, da gre za fotografijo resničnega psa ali mačke. Francoski buldog je tudi na fotografiji z zmernim obrazom in odprtimi nosnicami.

**Kako povedati:** 📣 »Pasme v našem registru so zdaj fotografije — ustvarjene z AI in jasno označene.« · 👩 Kar vidite na strani pasme, je enak slog kot ljubljenček v aplikaciji. · 🛠 En ukaz (`breeds:portraits --force`) in GitHub Actions zagon na strežniku zamenjata slike vseh pasem; izvoz registra jih kopira na spletno stran.

---

## 2026-10-10 — Francoski buldog: tretja nova pasma, s skrbjo za dobrobit (M5-R10-03)

**Kaj se je zgodilo:** PetPrep ima četrto plačljivo pasmo psa — **francoskega buldoga** (French Bulldog). Raziskava: **19 novih virov (S76–S94)** — standard FCI 101, The Royal Kennel Club (stran pasme in standard), AKC standard, PDSA, Woodgreen, tri raziskave VetCompass (O'Neill 2018 in 2021, Hall 2020 o toplotnem udaru), poročilo RKC o ocenjevanju dihanja, stališče British Veterinary Association, UK Brachycephalic Working Group in UFAW. David je zjutraj (10. 10. ~06:20) potrdil številke igre: odrasel francoski buldog potrebuje **60 minut gibanja = 6.000 korakov** na dan (RKC in PDSA »do 1 ure«), mladiček doseže ta cilj pri **6 mesecih**, starejši **4.500**; starejši postane pri **88 mesecih** (0,75 × 9,8 leta, McMillan 2024 — prej kot drugi psi); uči se **0,7× hitrosti** mešančka (Coren: 58. mesto). Izbirnik pokaže »Primerno za: življenje v stanovanju, družinsko življenje, družino z otroki« in »Upoštevajte: **kratek gobček — težave z dihanjem in vročino**« (nova oznaka, brez odstotkov). AI videz: zmeren obraz z odprtimi nosnicami, samo standardne barve, nikoli merle.

**Zakaj je pomembno:** Francoski buldog je ena najbolj priljubljenih pasem, a vsi viri opozarjajo na dihanje in vročino. PetPrep ga ne skrije in ga ne prodaja: v aplikaciji in registru je z mirnim, podprtim opozorilom, **v marketingu pa ga ne uporabljamo** (priporočilo BVA). To je prva pasma, kjer odločitev o dobrobiti vpliva na to, kako jo predstavimo — in prva z oznako »življenje v stanovanju«.

**Številke:** 19 novih virov (S76–S94), 46 vrstic `breed_stage_params`, 4 oznake (3 + 1), 1 nova oznaka v besednjaku (`brachycephalic_breathing`), 1 nova migracija; Pest **1914** testov, Jest **1913** testov, izvoz registra 16 testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Francoski buldog je prijazen družinski pes za stanovanje — a zaradi kratkega gobčka težje diha in ne prenaša vročine. V PetPrep to vidite, preden se odločite.« (*ko bo nova različica v trgovini; brez slik pasme — glej smernice za marketing*)
- 💼 Investitorji: »Četrta plačljiva pasma v dveh dneh, s pravilom za dobrobit: pasme s ploščatim obrazom so v aplikaciji, ne v oglasih.«
- 🤝 Partnerji (veterinarji, zavetišča): »PetPrep pri francoskem buldogu sledi priporočilom BVA in UK Brachycephalic Working Group — družine opozori na dihanje in vročino, brez strašenja.«
- 📣 Omrežja: *ne* — francoski buldog se v objavah ne pojavlja (David 10. 10. 2026).
- 🛠 Tehnično: »Nov kvalifikator `up_to` v izvozu registra (do 1 ure ni ›1–2 uri‹), država izvora iz standarda FCI (Francija), lastnost `muzzle` v pozivu za zmeren obraz.«

---

## 2026-10-10 — Ilustracije pasem z UI za register živali (M5-R11-04)

**Kaj se je zgodilo:** Za register živali na petprep.si je narejeno orodje, ki za vsako pasmo ustvari **eno ilustracijo v enotnem slogu PetPrep** (svetlo studijsko ozadje v barvah znamke, cela odrasla žival v tipični barvi standarda — npr. rumen labradorec). Slike so na spletu vedno označene **»Ilustracija, ustvarjena z UI«**. Opis videza pride samo iz podatkov o pasmi (standardi FCI / RKC / AKC / FIFe, kjer obstajajo) — nikoli iz podatkov otroka ali ljubljenčka. *Slike še niso ustvarjene* (David požene orodje).

**Zakaj je pomembno:** ~300 pasem potrebuje sliko, licenciranje fotografij bi bilo drago in neenotno. Iskrena oznaka »ustvarjeno z UI« ohrani zaupanje staršev.

**Številke:** 4 pasme v registru danes, ocena **0,60 $** (0,15 $ na sliko, Nano Banana Pro) iz ločenega proračuna AI Lab (produkcijski proračun za slike ljubljenčkov ostane nedotaknjen); 18 novih testov v zaledju, 4 v izvozu.

**Kako povedati:**
- 👩 Starši: »Vsaka pasma ima ilustracijo — jasno označeno, da jo je ustvarila UI, ne fotografijo določenega psa.« (*ko bodo slike objavljene*)
- 💼 Investitorji: »Vizualni katalog za 300 pasem za nekaj deset dolarjev, z enakim proračunskim nadzorom kot slike v aplikaciji.«
- 🛠 Tehnično: »Pozivi so deterministični (največja utež lastnosti iz konfiguracije), vsak klic gre skozi isti prehod s proračunsko zaporo, rezultat je kvadratni WebP + manifest, ki ga izvoz registra prebere.«

---

## 2026-10-09 — Register pasem na spletni strani (M5-R11)

**Kaj se je zgodilo:** Na petprep.si nastaja **register pasem**: pregledna stran (`/sl/pasme`, `/breeds`) s filtrom po oznakah »Primerno za« in primerjavo pasem ter stran za border collieja, labradorca in zlatega prinašalca — potrebe (gibanje, nega, obroki, življenjska doba, obdobja, velikost in teža), oznake z enakim besedilom kot v aplikaciji, razdelek »Kako to simulira PetPrep« (pravila igre, jasno označena), zdravje z opombo »Informativno, ni veterinarsko preverjeno« in vsi viri s povezavami. Podatki niso prepisani ročno: nova skripta `scripts/export-breed-registry.mjs` ob gradnji izvozi isti `data.json`, oznake iz strežnika in številke igre, ki jih uporablja aplikacija.

**Zakaj je pomembno:** Starši in odrasli, ki izbirajo pasmo, vidijo preverljiva dejstva z viri — in točno ta pravila, po katerih jih bo preizkusil PetPrep. En vir resnice pomeni, da spletna stran in aplikacija ne moreta povedati različnih številk.

**Številke:** 3 pasme, 39 virov v izvozu (vsako dejstvo z virom), 18 oznak v besednjaku (11 »Primerno za«, 7 »Upoštevajte«), 10 testov izvoza (deterministično, vir za vsako dejstvo, primerjava s PHP konfiguracijo in z vrsticami, ki jih seje strežnik). Spletna stran: 2 pregledni + 6 strani pasem (EN + SL). PR odprt, še ni objavljeno.

**Kako povedati:**
- 👩 Starši: »Preden izberete pasmo: koliko gibanja, nege in obrokov res potrebuje — z viri, ki jih lahko preverite sami.« (*ko bo stran objavljena*)
- 💼 Investitorji: »Register pasem je SEO vstop v izdelek: vsaka pasma ima stran z viri in povezavo na 12-tedenski preizkus te pasme.«
- 🤝 Partnerji (vzreditelji, zavetišča, veterinarji): »Pošteni podatki o pasmi z viri, brez »hipoalergenih« obljub.«
- 📣 Omrežja: »Labradorec: več kot 2 uri gibanja na dan po RKC, vsaj 90 minut po Guide Dogs UK. V PetPrep: 9.000 korakov.« (*ko bo stran objavljena*)
- 🛠 Tehnično: »Izvoz brez odvisnosti: Node bere JSON, Markdown tabelo virov in PHP konfiguracijo (lasten razčlenjevalnik literalov, preverjen proti `php`), izhod je determinističen JSON.«

---

## 2026-10-09 — Zlati prinašalec: druga nova pasma (M5-R10-02)

**Kaj se je zgodilo:** PetPrep ima tretjo plačljivo pasmo psa — **zlatega prinašalca** (Golden Retriever). Raziskava: **13 novih virov (S63–S75)** — standard FCI 111, The Royal Kennel Club (stran pasme in standard), AKC standard, PDSA, Woodgreen, Guide Dogs UK, plakat VetCompass (mediana 12,48 leta) in povzetek raziskave McMillan 2024 pri Dogs Trust (13,2 leta). David je isti večer (9. 10. ~22:40) potrdil številke igre: odrasel zlati prinašalec potrebuje **120 minut gibanja = 12.000 korakov** na dan (PDSA »najmanj dve uri«, RKC »več kot 2 uri«), starejši **9.000**; starejši postane pri **119 mesecih** (0,75 × 13,2 leta); uči se **1,9× hitreje** od mešančka (Coren: 4. mesto — med Border Colliejem in labradorcem); hrana, voda in čiščenje kot pri Border Collieju. Izbirnik pokaže oznake z viri: »Primerno za: aktivno družino, družinsko življenje, družino z otroki, začetnike, veliko hišo z vrtom, dom z drugimi ljubljenčki« in »Upoštevajte: vsak dan potrebuje veliko gibanja, izpada mu dlaka, rad je — pazite na težo, **potrebuje česanje večkrat na teden**« (nova oznaka). Statistik o raku v aplikaciji namenoma ni.

**Zakaj je pomembno:** Postopek »vir → pravilo igre → besedilo« se je ponovil v enem večeru — dokaz, da se razširitev na 20 pasem da izpeljati pasmo za pasmo. Zlati prinašalec je prva pasma z oznako »družino z otroki« (iz izjave PDSA, z opozorilom o nadzoru v raziskavi) in prva z oznako o česanju, ki ga loči od labradorca.

**Številke:** 13 novih virov (S63–S75), 46 vrstic `breed_stage_params`, 10 oznak (6 + 4), 1 nova oznaka v besednjaku (`frequent_grooming`), 1 nova migracija; Pest **1867** testov, Jest **1903** testi (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje.

**Kako povedati:**
- 👩 Starši: »Zlati prinašalec je čudovit družinski pes — a potrebuje vsaj dve uri gibanja na dan in česanje večkrat na teden. Preizkusite 12 tednov, preden se odločite.« (*ko bo nova različica v trgovini*)
- 🧒 Otroci: »Nov kuža v PetPrep: zlati prinašalec! Rad prinaša žogico, rad je in rad ima dolge sprehode.« (*ko bo nova različica v trgovini*)
- 💼 Investitorji: »Tretja plačljiva pasma v istem dnevu kot druga — ponovljiv postopek z viri; 16 od 18 novih pasem je še v načrtu (M5-R10).«
- 📣 Omrežja: »Ste vedeli, da PDSA za zlatega prinašalca priporoča najmanj dve uri gibanja na dan? To je 12.000 korakov v PetPrep.« (*ko bo nova različica v trgovini*)
- 🛠 Tehnično: »Nova oznaka v zaprtem besednjaku = konfiguracija + unija v API tipu (Scramble → `schema.ts`) + prevoda EN / SL; testi preverijo vir in citat za vsako oznako.«

---

## 2026-10-09 — Labradorec: prva nova pasma iz razširitve na 20 pasem (M5-R10-01)

**Kaj se je zgodilo:** PetPrep ima drugo plačljivo pasmo psa — **labradorca** (Labrador Retriever). Najprej raziskava: **15 novih virov (S48–S62)** — med njimi The Royal Kennel Club, AKC standard pasme, PDSA, Guide Dogs UK, Woodgreen in raziskava življenjske dobe McMillan 2024 (mediana 13,1 leta). Iz njih in Davidovih odločitev (9. 10. 2026) so pravila igre: odrasel labradorec potrebuje **90 minut gibanja na dan → 9.000 korakov** (Border Collie 12.000, mešanček 6.000), starejši **68 minut → 6.800 korakov**, obdobja mladiček / mlad pes / odrasel / starejši pri **9 / 36 / 118 mesecih**, uči se **1,8-krat hitreje** od mešančka (Border Collie 2-krat), hrana, voda in čiščenje kot pri Border Collieju (lakota −12 %/h, žeja −15 %/h, 2 kakca na dan, voda 3× na dan). V bazi je **46 vrstic pravil po obdobjih**, vsaka z virom ali zapisano odločitvijo. Novo je tudi, da izbirnik pri pasmi pokaže, **za koga je primerna** — vsaka oznaka ima vir: labradorec »Primerno za: aktivno družino, družinsko življenje, veliko hišo z vrtom, dom z drugimi ljubljenčki« in »Upoštevajte: izpada mu dlaka, vsak dan potrebuje veliko gibanja, rad je — pazite na težo«. Po neodvisnem pregledu (QA) je David oznako »Družine z otroki« zamenjal z »Družinski pes« (`family_pet`): PDSA piše »odlični družinski psi, ob pravi socializaciji«, nobeden od virov pa labradorca izrecno ne ocenjuje z otroki — zato tega ne trdimo.

**Zakaj je pomembno:** To je prvi korak razširitve na 20 pasem in prvi preizkus, da se postopek »vir → pravilo igre → besedilo« ponovi za vsako pasmo. Oznake »za koga je primerna« staršem in odraslim, ki izbirajo pasmo, povedo resnico, tudi neprijetno (dlaka, teža), in nikoli ne obljubijo »hipoalergenega« psa.

**Številke:** 15 novih virov (S48–S62), 46 vrstic `breed_stage_params`, 7 oznak za labradorca (4 + 3), 1 nova migracija; Pest **1842** testov, Jest **1893** testov (vsi zeleni). Na telefonu še ni preverjeno; nakup v trgovini še ne deluje (izdelki in ključi RevenueCat manjkajo).

**Kako povedati:**
- 👩 Starši: »Razmišljate o labradorcu? Preizkusite 12 tednov z njim: 9.000 korakov na dan, dva obroka, voda in čiščenje — in poglejte, ali gre z vašim tednom.« (*ko bo nova različica v trgovini*)
- 🧒 Otroci: »Nov kuža v PetPrep: labradorec! Rad teče, rad je — in rad ima vso družino.«
- 💼 Investitorji: »Druga plačljiva pasma, zgrajena po ponovljivem postopku z viri; 18 pasem je še v načrtu (M5-R10).«
- 📣 Omrežja: »Ste vedeli, da odrasel labradorec potrebuje vsaj uro in pol gibanja na dan (Guide Dogs UK)? Preizkusite, ali to zmore vaš teden.«
- 🛠 Tehnično: »Oznake so ključi iz zaprtega besednjaka; test preveri, da ima vsaka oznaka vir in citat v `data.json`. Aplikacija jih prevede in neznane izpusti.«

---

## 2026-10-09 — Ljubljenček ima lahko ime (M5-R08, aplikacija)

**Kaj se je zgodilo:** Starš lahko v aplikaciji ljubljenčku da ime, ga spremeni ali odstrani: vrstica »Ime« v podrobnostih otroka in na kartici ljubljenčka v zavihku Nadzor odpre majhno okno z vnosom, »Shrani« in »Odstrani ime« ter namigom »Ime izberita skupaj z otrokom.«. Aplikacija pravila (do 20 znakov; črke s šumniki, presledek, vezaj, opuščaj) preveri že pred pošiljanjem, strežnik pa ima zadnjo besedo (tudi filter neprimernih besed) — vse tri napake dobijo prijazno besedilo v slovenščini in angleščini. Ime se pokaže kot naslov na otrokovem glavnem zaslonu (»Luna · Border collie«), na vrhu albuma, na kartici otroka in ljubljenčka pri staršu ter pri izbiri ljubljenčka (»Pridruži se«). Ko starš ime spremeni, se otroku naslov osveži v živo.

**Zakaj je pomembno:** Otrok, ki ljubljenčku da ime, ga čuti kot svojega — to je prvi korak k odgovornosti. Ime je namenoma samo oznaka: nikoli ga ne vstavimo v stavek (slovensko sklanjanje »Lunin«, »z Luno« bi hitro šlo narobe), v obvestila ali na otrokov zaslon za prijavo s kodo. Brez imena je vse natanko tako kot prej (pasma / vrsta), za pse in muce.

**Številke:** pravila imena: 1–20 znakov, 3 kode napak (`name_too_long`, `name_invalid`, `name_not_allowed`); Jest 140 → 143 zbirk, 1780 → 1844 testov (1820 pred QA popravki; vsi zeleni), Pest 1785 → 1812 (QA popravki: okrasne črke ｆｕｃｋ / 𝐟𝐮𝐜𝐤, nevidni znaki, Zalgo, seznam izjem Shitzu; PetNameTest 70 → 97), `tsc` brez napak; brez imena obstoječi testi zaslonov psa in muce nespremenjeni.

**Kako povedati:**
- 👩 Starši: »Izberite ime skupaj z otrokom — vpišete ga vi, otrok ga vidi na svojem zaslonu. Spremenite ali odstranite ga lahko kadarkoli.«
- 🧒 Otroci: »Tvoj kuža ima lahko ime! Izberi ga s starši.«
- 📣 Omrežja: »Luna, Pika, Rex … Kako bi poimenovali svojega prvega kužka? V PetPrep ga lahko.« (*ko bo nova različica v trgovini*)
- 🛠 Tehnično: »Ime je samo oznaka: nikoli v stavkih, potisnih obvestilih ali AI pozivih — tako se izognemo sklanjanju in ne širimo podatkov iz otrokovega sveta. Spremembo pošlje en dogodek `pet_renamed` po obstoječem kanalu v živo.«

## 2026-10-09 — Kodo lahko otrok zdaj prilepi

**Kaj se je zgodilo:** David je opazil, da otrok na zaslonu »Vpiši svojo kodo« kode ne more prilepiti — zaslon ima veliko tipkovnico brez besedilnega polja, zato sistemski »Prilepi« ni na voljo. Zdaj je pod polji gumb **»Prilepi kodo«** (deluje tudi dolg pritisk na polja): aplikacija iz odložišča vzame samo številke (»734 912« ali »73-49-12« → 734912); če je točno 6 številk, se otrok takoj prijavi, sicer dobi prijazno sporočilo »V odložišču ni 6-mestne kode.«

**Zakaj je pomembno:** Starš kodo pogosto pošlje po sporočilu (npr. na otrokov telefon ali tablico). Prepisovanje 6 številk med dvema aplikacijama je za mlajšega otroka težko; lepljenje je en dotik. Vsebina odložišča se nikjer ne shrani ali prikaže.

**Številke:** Jest 1780 → 1811 testov (vsi zeleni); nov izvorni modul `expo-clipboard` 57.0.2 → **potrebna je nova gradnja** (ni OTA).

**Kako povedati:**
- 👩 Starši: »Kodo za prijavo otroka lahko pošljete po sporočilu — otrok jo samo prilepi.«
- 🧒 Otroci: »Ti je starš poslal kodo? Kopiraj jo in tapni ›Prilepi kodo‹.«
- 🛠 Tehnično: »Tipkovnica brez TextInput + gumb za odložišče; izvorni modul se naloži leno, zato starejša gradnja ne pade, gumb se le skrije.«

---

## 2026-10-09 — PetPrep tudi za odrasle: »Je ta pasma res zame?«

**Kaj se je zgodilo:** David je odločil, da je PetPrep tudi za odrasle, ki si želijo točno določeno pasmo in jo hočejo pred nakupom ali posvojitvijo preizkusiti. Aplikacije ni bilo treba spreminjati: odrasel ustvari račun starša, doda sebe kot profil skrbnika in se prijavi s kodo — na istem ali drugem telefonu. Kasneje lahko doda partnerja ali otroke. Spletna stran je dobila razdelek »Za odrasle«, vrstico v ceniku in novo vprašanje v FAQ.

**Zakaj je pomembno:** Isti izdelek, nova publika. Pravila, ki so podprta z viri, veljajo tudi za odraslega: odrasel border collie potrebuje 12.000 korakov na dan, mešanček 6.000, mladiček mora ven približno vsako uro na mesec starosti. 12 tednov pokaže, ali pasma gre skupaj z delovnikom.

**Številke:** cena enaka (mešanček brezplačen, izziv 49,99 € na žival); danes 2 pasmi (mešanček, border collie). Velikost segmenta ni izmerjena.

**Kako povedati:**
- 📣 Omrežja: »Si želite border collieja? Najprej 12 tednov po 12.000 korakov na dan.«
- 👩 Starši: »Tudi vi lahko najprej preizkusite pasmo sami — potem dodate še otroke.«
- 💼 Investitorji: »Dodaten segment brez nove kode: odrasli, ki izbirajo pasmo.« (*velikost ni izmerjena*)
- 🤝 Partnerji (vzreditelji, zavetišča): »Preizkus pred nakupom pomeni manj impulzivnih odločitev.« (*načrt*)

---

## 2026-10-09 — Družina ima ljubljenčke, ne samo pse (M5-R06-08d)

**Kaj se je zgodilo:** David je odgovoril na štiri vprašanja o mačjih besedilih. Otroku v angleščini muca ostane »kitty« (*it*), oznaka faze »Mucek« ostane. Besedila, ki veljajo za celo družino, zdaj govorijo o **ljubljenčkih** namesto o psih — tudi v družini samo s psi: »Še brez ljubljenčka«, naslov »Ljubljenčki« v Nadzoru, tihe ure, obvestila, izbris in izvoz, povabilo drugega starša. Kanal obvestil na Androidu se na telefonu starša imenuje »Opomniki za ljubljenčke«; otrokov telefon ima enega ljubljenčka in obdrži »Opomniki za kužo« ali »Opomniki za muco«.

**Zakaj je pomembno:** Družina ima lahko psa in muco. Besedilo, ki ne govori o enem ljubljenčku, ne sme izbrati vrste — staršu z muco ne sme pisati »Psi«.

**Številke:** 18 pasjih besedil (EN + SL) prestavljenih na nevtralno »ljubljenček / pet« + nov nevtralni kanal obvestil za starša; seznam »samo pes« v testu pokritosti 49 → 31 vnosov; Jest 1776 → 1780 testov. Plačilni zaslon pride na vrsto z vklopom mačk (R06-09).

**Kako povedati:**
- 👩 Starši: »Aplikacija govori o vaših ljubljenčkih — psu, muci ali obeh.« (*mačke še niso vklopljene*)
- 🛠 Tehnično: »Kanal obvestil na Androidu preimenujemo brez novega id-ja: ponovno ustvarjanje kanala z istim id-jem samo spremeni ime.«
- 📣 Omrežja: (*interno, dokler mačke niso vklopljene*)

---

## 2026-10-09 — Muca je povsod muca: pregled besedil in test pokritosti (M5-R06-08c, skrito)

**Kaj se je zgodilo:** Pregledali smo vsa mačja besedila v aplikaciji v angleščini in slovenščini. Angleščina za muco zdaj dosledno uporablja *it* (Davidovo pravilo), slovenščina ima popravljeno slovnico (npr. »hepatično lipidozo«). Starš zdaj tudi na svojih zaslonih bere o muci, kadar gleda muco — **vrsta pride iz ljubljenčka na zaslonu**, ker ima družina lahko psa in muco: »1 kuža · 1 muca«, »Muca je pri veterinarju«, »Muca čaka, da Maja podpiše pogodbo«, »Spremeni muco«, »Kako je muca rasla«, »Mucek · 3 mesece«, »Opraskan kavč — na praskalnik do 13:30«. Na otrokovem telefonu z muco se kanal obvestil imenuje »Opomniki za muco«.

**Zakaj je pomembno:** Družina z mačko ne sme brati »kuža« na nobenem zaslonu, ki govori o njeni muci. Nov test (T8) to varuje za naprej: vsak ključ, ki omenja psa, mora imeti mačjo različico ali zapisan razlog, zakaj je samo pasji (sprehod, šola, igra z žogo …). Pasja besedila so ostala bajt za bajt enaka.

**Številke:** mačjih prepisov 51 → 100 (EN in SL enako), 8 imenskih prostorov (prej 5); seznam »samo pes« ima 49 vnosov z razlogom; test preveri vse imenske prostore; Jest 1747 → 1776 testov (137 → 140 kompletov). Nekaj besedil na ravni družine (tihe ure, obvestila staršu, plačilni zaslon) še govori o psih — vprašanje za Davida.

**Kako povedati:**
- 👩 Starši: »Če imate psa in muco, aplikacija pri vsakem ljubljenčku govori o pravi živali — ›Muca je pri veterinarju‹, ›Kuža čaka na podpis pogodbe‹.« (*ko bodo mačke vklopljene*)
- 🧒 Otroci: »Tvoja muca je muca — tudi v obvestilih in albumu.«
- 🛠 Tehnično: »Ena funkcija `tSpecies(ključ, vrsta)` in en test pokritosti: vsak ključ z besedo ›dog / kuža‹ ima mačjo različico ali razlog, mačja besedila ne smejo omenjati psa, ključi EN in SL se ujemajo.«
- 📣 Omrežja: (*interno, dokler mačke niso vklopljene*)

---

## 2026-10-09 — Muca dobi svoj glavni zaslon, starši njen pregled (M5-R06-08b, skrito)

**Kaj se je zgodilo:** Ko je ljubljenček muca, ima otrok zdaj svoj glavni zaslon: spodaj **hrana, voda, »Pesek«, »Igra«** (palica s peresom) in **čiščenje** — brez sprehoda, štetja korakov in prošnje za dovoljenje, brez »Šole«. Merilnik »Energija« postane »Igra«. Nad gumbi so **»Počeši«** (Maine Coon), **»Menjava peska«** in **»Crkljanje«**, ob opraskanem kavču pa gumb **»Na praskalnik«**. Ko je muca lačna, otrok prebere kratko »Dobro je vedeti: prava muca, ki neha jesti, mora čim prej k veterinarju« (samo izobraževalno, brez števila dni). Vsa otroška besedila govorijo o muci (»Njam! Muca je sita.«), tudi pogodba o odgovornosti. Starši v pregledu vidijo mačje rutine (igra, pesek, menjava, česanje), v poročilu **igre dneva namesto korakov** in mačja opravila v časovnici. Na strežniku: igra s palico zdaj vedno pove, *kdaj* bo spet mogoča (konec tihih ur, igre drugega otroka, polnoč). Mačke so še vedno skrite — vklop je R06-09 po preizkusu na telefonu.

**Zakaj je pomembno:** Družina z mačko ne dobi »psa z drugo sliko«: ne prosimo za dovoljenje za korake (manj podatkov o otroku), praskanje se rešuje s pohvalo na praskalniku, ne s čiščenjem, in otrok izve resnično dejstvo o mačkah (lakota je pri mački nevarna). Pes je ostal popolnoma enak — vsi obstoječi testi so zeleni brez sprememb.

**Številke:** 5 gumbov in 3 čipi za muco, 6 imenskih prostorov besedil s mačjo različico (EN + SL); Jest 1687 → 1747 testov (134 → 137 kompletov); Pest 1713 → 1715 (WandPlayTest 31 → 33). Pasje dnevne vrstice poročila bajt za bajt enake (posnetek psa).

**Kako povedati:**
- 👩 Starši: »Če izberete muco, otrok ne bo hodil po korake — vsak dan se bo z njo igral s palico, čistil pesek in jo pohvalil na praskalniku. V poročilu vidite, koliko iger je bilo vsak dan.« (*ko bodo mačke vklopljene*)
- 🧒 Otroci: »Tvoja muca ima svoj zaslon: Pesek, Igra in Crkljanje!«
- 🛠 Tehnično: »Ena funkcija `t()` izbere mačje besedilo, kadar otroška aplikacija kaže muco — ~200 pasjih ključev je ostalo nedotaknjenih, test preveri, da ima vsak mačji prepis svoj pasji ključ.«
- 📣 Omrežja: (*interno, dokler mačke niso vklopljene*)

---

## 2026-10-09 — Muca dobi svoje mini-igre v aplikaciji (M5-R06-08a, skrito)

**Kaj se je zgodilo:** Aplikacija ima zdaj pet mačjih opravil kot kratke igre: **palica s peresom** (~60 s — otrok vleče pero *stran* od muce kot miško, muca se plazi, skoči in na koncu ujame pero), **počisti pesek** (z lopatko poberi grudice), **tedenska menjava peska** in **česanje Maine Coona** (30 s potez s prstom v treh korakih, z vozlom v dlaki 60 s) ter **»na praskalnik«** (muco odneseš s kavča na praskalnik in jo pohvališ v 3 sekundah). Kaj šteje, odloči strežnik; aplikacija pošlje samo, kar je otrok res naredil. Neuspela ali ustavljena igra nima kazni. Starši in otroci tega še ne vidijo — gumbi na glavnem zaslonu pridejo v naslednjem koraku (R06-08b).

**Zakaj je pomembno:** Mačka ni »pes z drugo sliko«: igra mora posnemati lov (pero beži stran od muce, kot svetuje vir C11), praskanje se nikoli ne kaznuje, ampak preusmeri in pohvali takoj (AAFP, C23). To so prva otroška opravila, ki niso prevzeta od psa.

**Številke:** 5 mini-iger, 27 razlogov zavrnitve strežnika s prijaznim besedilom v 2 jezikih; Jest 1601 → 1687 testov (134 kompletov), ocenjevalniki v aplikaciji preverjeni na istih podatkih kot strežnik.

**Kako povedati:**
- 👩 Starši: »Muca se ne sprehaja — z njo se igraš: vsak dan nekaj minut lova s palico s peresom, čiščenje peska in pohvala na praskalniku namesto kreganja.« (*ko bodo mačke vklopljene*)
- 🧒 Otroci: »Pero mora bežati kot miška — ko muca skoči, ga hitro umakni!«
- 🛠 Tehnično: »Strežnik ustvari urnik in oceni igro; aplikacija pošlje le poteze z milisekundami od svojega začetka, zato zamik omrežja ne vpliva na oceno.«
- 📣 Omrežja: (*interno, dokler mačke niso vklopljene*)

---

## 2026-10-09 — Brezplačne živali si delijo 20 videzov na pasmo (M4-10, strežnik)

**Kaj se je zgodilo:** Doslej je vsak brezplačni mešanček dobil svojo AI sliko in dva AI videa — **1,27 $ na življenjsko obdobje** (0,15 $ slika + 2 × 0,56 $ video), brez prihodka. David je 9. 10. odločil: brezplačne živali dobijo videz iz **skupnega nabora 20 videzov na pasmo** (mešanček; domača mačka, ko bodo mačke vklopljene). Nabor se polni sproti — prvih 20 brezplačnih živali pasme ustvari vsaka svoj videz, vsaka naslednja dobi enega od obstoječih. Kar je za videz enkrat ustvarjeno (slika in videi obdobja, slika rasti, kasneje tudi videi po morebitnem nakupu in vedenjski videi), dobi vsaka naslednja žival s tem videzom **brez novega klica AI**. V isti družini dve brezplačni živali nimata istega videza, dokler je kakšen prost. Plačljive pasme (Border Collie, Maine Coon) ostanejo unikatne.

**Zakaj je pomembno:** Brezplačni ljubljenček je vstopna točka za družine — zdaj ne stane nič več, ko je nabor poln. Strošek AI ostane vezan na prihodek (plačljive pasme), brezplačna ponudba pa se lahko neomejeno širi.

**Številke:** pred M4-10 ≈ 1,27 $ na brezplačno žival na obdobje (*ocena po ceniku fal*); po M4-10 ≈ 0 $ za vsako žival, katere videz ima za to obdobje že medije (po prvih 20 na pasmo skoraj vedno); enkraten strošek polnjenja nabora največ 20 videzov × 4 obdobja × 1,27 $ ≈ **101,60 $ na brezplačno pasmo** (obdobje, ki ga noben videz ne doseže, se ne ustvari). 17 novih avtomatskih testov (1710 skupaj), med njimi: nobenega klica AI, ko videz že ima medije; dve živali hkrati sprožita en sam klic; izbris družine ne izbriše skupnih datotek.

**Kako povedati:**
- 💼 Investitorji: »Brezplačni ljubljenček ima mejni strošek AI ≈ 0 $, ko ima njegov videz za to obdobje že medije: 20 videzov na pasmo se ustvari enkrat (≤ ~100 $), nato se samo ponovno uporabljajo. Personaliziran, unikaten videz ostane del plačljivega izziva.«
- 🛠 Tehnično: »Mediji videza so vrstice v istem cevovodu (zaklep, proračun, webhook, prenos) — datoteka na disku enkrat, vsaka žival ima svojo podpisano povezavo; izbris družine ne seže v skupne datoteke.«
- 👩 Starši: brez spremembe za uporabnika — brezplačni kuža je še vedno fotorealističen in v družini se ne ponovi.
- 📣 Omrežja: (*interno; ni za objavo kot funkcija*)

## 2026-10-09 — Muca dobi svoj AI videz (M5-R06-07, skrito)

**Kaj se je zgodilo:** Strežnik zna narisati muco. Vsaka muca ob rojstvu izžreba svoj videz — domača mačka iz barv in vzorcev (progasta, marmorirana, »smoking«, želvovinasta, tribarvna …), Maine Coon po uradnem standardu FIFe (velik, z ovratnikom, čopki na ušesih in dolgim kosmatim repom). Opis za AI ima svojo mačjo predlogo in nikoli ne vsebuje besede »pes«. Videi stanj so mačji: ko muca nima dovolj igre, ji je **dolgčas** in gleda skozi okno (pes je utrujen), igra se s peresom, ki visi od zgoraj, spi zvita v klopčič. Nov video **»praska kavč«** se prikaže, ko muca dan po zamujeni igri opraska kavč; videa luže pri muci ni. Mucek Maine Coona je na sliki že večji od drugih muckov, mlada Maine Coon pa še ni dorasla (polno velikost doseže pri 3–5 letih). V AI laboratoriju lahko admin mačke preizkusi in vidi ceno ene muce, preden mačke vklopimo.

**Zakaj je pomembno:** Otrok, ki izbere muco, mora videti muco, ki je res njegova in se vede kot muca — ne psa z mačjimi besedami. Hkrati se pri psih ni spremenilo nič: posnetek vseh 359 pasjih AI opisov, narejen pred spremembo, je ostal bajt za bajt enak.

**Številke:** 972 različnih videzov domače mačke, 312 Maine Coona (seznami so osnutek — za deleže barv domačih mačk ni vira); 7 mačjih videov stanj (6 + praskanje); strošek ene muce na življenjsko obdobje ≈ 1,27 $ (brezplačna, slika + 2 videa) oz. ≈ 4,07 $ (izziv, slika + 7 videov) po ceniku fal (*ocena*); pes z izzivom do ≈ 4,63 $. 22 novih testov strežnika (brez enega pravega klica AI storitve).

**Kako povedati:**
- 📣 Omrežja: »Vsaka muca v PetPrep je unikatna — od progaste mešanke do Maine Coona s čopki na ušesih. Ko se ji ne posvetiš, ti opraska kavč.« (*ko bodo mačke vklopljene*)
- 👩 Starši: »Muca v aplikaciji se vede kot prava muca: dolgčas jo vodi k praskanju, ne k bolezni.« (*načrt — mačke še niso vklopljene*)
- 🧒 Otroci: »Tvoja muca ima svoj videz, ki ga nima nobena druga.« (*načrt*)
- 💼 Investitorji: »Nova vrsta živali brez novih stroškov na enoto: isti AI modeli, ista cena na ljubljenčka kot pri psu.«
- 🛠 Tehnično: »Predloge za AI po vrsti; posnetek vseh pasjih promptov pred spremembo varuje obstoječe pse.«

## 2026-10-09 — »Najprej počisti, potem nahrani«, kadar je obrok še mogoč (M5-R06-06c)

**Kaj se je zgodilo:** Ko sta hkrati prazna skleda in nered (oboje 0 %), je kuža ali muca doslej otroku vedno poslala samo opomnik za nered. David je odločil, da to velja samo, ko obroka (ali vode) tisti dan ni več mogoče dati. Če bi bil obrok po čiščenju še mogoč — takoj ali kasneje danes —, otrok dobi »Tvoj kuža je lačen, a najprej je treba počistiti nered. Potem ga lahko nahraniš.« (ali uro naslednjega obroka). Pri psu in pri muci; besedila so ista, spremenila se je samo izbira. David je hkrati potrdil še sedem izvedbenih izbir pri mačjem pesku, praskanju in česanju (vse kot zgrajeno).

**Zakaj je pomembno:** Otrok izve oboje — kaj mora narediti najprej in da bo potem lahko nahranil. Obvestilo ne zamolči dejanja, ki je še mogoče.

**Številke:** 19 novih testov (pes in mačka, vse vrste nereda); 1668 testov zelenih; 0 spremenjenih besedil.

**Kako povedati:**
- 👩 Starši: »Ko je treba hkrati počistiti in nahraniti, opomnik otroku pove pravi vrstni red.«

## 2026-10-09 — Obvestila staršem vikajo, kuža ne zahteva nemogočega (M5-R06-06b)

**Kaj se je zgodilo:** David je odločil štiri vprašanja o besedilih obvestil. Slovenski alarm staršem zdaj vika (»Vaš otrok danes ni poskrbel za psa.«), pri psu in pri muci. Pri psu sta popravljeni dve napaki pravila »obvestilo nikoli ne zahteva nemogočega«: ko kuža nekaj pregrize, obvestilo o hrani reče »najprej pospravi, kar je pregriznil, in mu daj igračo« (ne »najprej počisti«), in ko bi bil obrok tudi po čiščenju mogoč šele zvečer, obvestilo pove uro (»Naslednji obrok je ob 17:00.«), namesto da obljubi »Potem ga lahko nahraniš«. Če hranjenje tisti dan ni več mogoče, otrok dobi opomnik za nered — nered ne ostane neopažen do bolezni (popravek po neodvisnem pregledu QA). Muca obdrži »muca« za vse starosti in angleški *it*.

**Zakaj je pomembno:** Starši dobijo obvestila v istem spoštljivem tonu kot v aplikaciji; otrok ne dobi navodila, ki ga gumb nato zavrne.

**Številke:** 14 pasjih besedil spremenjenih (alarm staršem v slovenščini), 10 novih pasjih besedil na jezik; vse ostale pasje besedila nespremenjena (preverjeno s posnetkom).

**Kako povedati:**
- 👩 Starši: »Obvestila vas nagovarjajo z »vi« in otroku vedno povedo, kaj lahko naredi zdaj — ali ob kateri uri.«
- 🛠 Tehnično: »Pred obvestilom strežnik preveri isto pravilo kot gumb, tudi za stanje po čiščenju; posnetek vseh pasjih besedil ujame vsako nenamerno spremembo.«

## 2026-10-09 — Muca dobi svoj glas v obvestilih (M5-R06-06, skrito)

**Kaj se je zgodilo:** Vsako obvestilo, ki ga strežnik lahko pošlje za muco, ima zdaj svoje besedilo v angleščini in slovenščini — od »Tvoja muca te milo gleda in sedi ob posodi s hrano« do »Muca je odšla v zavetišče …« za starše. Slovenščina ni zamenjava ene besede: »kuža je lačen« postane »muca je lačna«, »bo zbolel« postane »bo zbolela«, »ga / mu« postane »jo / ji«. Popravljena je tudi napaka iz prejšnjega koraka: ko je muca opraskala kavč in je lačna, obvestilo ne reče več »najprej počisti nered« (čiščenje praskanja ne razreši), ampak »najprej jo odnesi na praskalnik in jo pohvali«. Besedila so osnutek, ki ga David prebere pred vklopom mačk (ena tabela za pregled v enem prehodu).

**Zakaj je pomembno:** Obvestilo je pogosto prvi stik otroka z ljubljenčkom v dnevu. Če reče »kuža«, ko ima otrok muco, ali zahteva nekaj, kar aplikacija zavrne, otrok izgubi zaupanje. Pasja obvestila so ostala natanko enaka — preverjeno s posnetkom vseh 450 pasjih besedil, narejenim pred spremembo.

**Številke:** 39 mačjih besedil obvestil na jezik (78 skupaj) + 1 besedilo izvoza podatkov; 450 pasjih besedil preverjenih bajt za bajt; 7 kombinacij odprtih neredov (praskanje / nered zraven peska / drug nered) preverjenih za pravilo »obvestilo nikoli ne zahteva nemogočega«; testi strežnika **1562 → 1629** (po neodvisnem pregledu QA tudi: obvestilo ne obljubi »potem jo lahko nahraniš«, če je naslednji obrok šele ob 17:00 — pove čas).

**Kako povedati:**
- 👩 Starši (*načrt*): »Obvestila za muco so napisana posebej za muco — v pravem spolu, brez imen otrok ali živali in nikoli z zahtevo, ki je otrok ne more izpolniti.«
- 🧒 Otroci (*načrt*): »Ko ti telefon reče, da je muca lačna, ti tudi pove, kaj narediti najprej.«
- 💼 Investitorji: »Nova vrsta živali dobi lastna besedila, ne da bi se spremenila ena sama beseda pri psu — prevodi so ločeni po vrsti in jih test preverja.«
- 🛠 Tehnično: »Besedila po vrsti v podimenskem prostoru `cat` z izrecnim seznamom ključev samo za psa; test pokritosti ujame vsako pasjo besedo (in slovenski moški spol) v mačjem besedilu; posnetek pasjih besedil pred spremembo.«

## 2026-10-08 — Pesek, praskalnik in česanje: muca dobi vsakdanja opravila (M5-R06-05, skrito)

**Kaj se je zgodilo:** Strežnik zna tri mačja opravila. **Pesek:** muca vsak dan uporabi pesek (mucek 3-krat, odrasla muca 2-krat, nikoli ponoči ali med šolo) — to ni nered, je pa naloga: pesek je treba počistiti v **4 urah** (šteje se samo čas izven tihih ur). Če ga otrok ne počisti, muca naredi nered zraven peska in od tam naprej velja ista lestvica kot pri psu. Enkrat na teden je treba zamenjati ves pesek; če otrok to zamudi, ima naslednji teden za čiščenje samo **2 uri**, dokler peska ne zamenja (»pesek smrdi«). **Praskalnik:** če otrok cel dan ni igral z muco, muca naslednji dan **opraska kavč**. Otrok jo odnese na praskalnik in jo pohvali v **3 sekundah** po tem, ko pristane — prepozna pohvala ni kazen, otrok preprosto poskusi znova. **Česanje:** Maine Coon ima dolgo dlako in ga je treba počesati 3-krat na teden (največ enkrat na dan). Če ob koncu tedna manjkata vsaj dve česanji, dobi **vozel v dlaki** — brez bolezni in brez kazni, le naslednje česanje traja dlje.

**Zakaj je pomembno:** To so prava opravila lastnika mačke, ki jih navajajo viri (pesek čistiti vsak dan, menjati enkrat na teden; praskanje je naravno in se ga nikoli ne kaznuje, mačko se preusmeri in nagradi takoj; dolgodlake mačke potrebujejo redno česanje). Posledice so realne, a prijazne: nobena zamujena naloga ne pomeni takojšnje bolezni, razen nereda, ki ga otrok pusti dolgo — natanko kot pri psu. David je 8. 10. ob ~22:20 odločil zadnja tri odprta vprašanja (rok za praskanje, tedenski vozel, brez kazni pri vozlu).

**Številke:** 3 nove vrste dogodkov (uporaba peska, nered zraven peska, praskanje), 3 nove rutine v Care Score (čiščenje peska, tedenska menjava, česanje), 7 novih končnih točk, 1 nov opomnik (pesek je treba počistiti v naslednji uri); testi strežnika **1533 → 1562** (29 novih za mačko, vključno s popravki po neodvisnem pregledu), regresijski posnetek psa ostal nespremenjen. Mačke so še skrite.

**Kako povedati:**
- 👩 Starši (*načrt*): »Muca v PetPrepu nauči, da je pesek vsakodnevna naloga, ne enkrat na teden — in da se praskanja ne kaznuje, ampak preusmeri.«
- 🧒 Otroci (*načrt*): »Ko muca opraska kavč, je ne kregaj: odnesi jo na praskalnik in jo hitro pohvali!«
- 🤝 Partnerji (zavetišča, veterinarji): »Pravila za pesek, praskanje in česanje so iz smernic (AAFP, ASPCA, rejska združenja), z zapisanim virom za vsako številko.«
- 💼 Investitorji: »Druga vrsta živali dobi tri nove rutine na istem motorju pravil, brez ene same spremembe pri psih.«
- 🛠 Tehnično: »Uporaba peska je dogodek, ki ni nered, z rokom, ki se določi ob uporabi; tedenske rutine na koledarju tedna programa (tudi čez premik ure); preusmeritev praskanja kot strežniško ocenjena seja s 3-s oknom.«

---

## 2026-10-08 — Muca se igra namesto sprehoda (M5-R06-04, skrito)

**Kaj se je zgodilo:** Strežnik zna mačjo dnevno igro: mini-igro **»palica s peresom«**. Igra traja približno minuto in se konča, ko muca ujame pero. Strežnik igro začne in jo na koncu oceni — šteje samo, če je otrok res sodeloval: pero je moralo večkrat »bežati stran« od muce, kot pravi plen, in to čez vso minuto. Mucek potrebuje 3 igre na dan, odrasla muca 2, med dvema uspešnima igrama pa morata miniti vsaj 2 uri (David, 8. 10. zvečer). Merilnik »Igra« se ob polnoči izprazni, enkrat na dan pride opomnik, zamujen dan pa se zapiše (iz tega bo naslednji korak naredil »opraskan kavč«). Muca nima korakov s telefona in zaradi neigranja nikoli ne zboli.

**Zakaj je pomembno:** Pes otroka spravi na sprehod, muca pa ne hodi na povodcu — zato je njena rutina igra, kot svetujejo viri (2–3 igre na dan, mladiči več). Prekinjena igra nima kazni: otrok lahko takoj poskusi znova. Za pse se ni spremenilo nič — to preverja nov test, ki 2,5 dneva življenja dveh psov (tudi čez premik ure 25. 10.) primerja s posnetkom, narejenim pred spremembo.

**Številke:** 1 nova tabela za mačje mini-igre (pripravljena tudi za česanje in menjavo peska), 2 novi končni točki, 24 novih testov za mačko + 1 regresijski test psa; testi strežnika 1501 → 1526. Mačke ostajajo skrite.

**Kako povedati:**
- 👩 Starši (*načrt*): »Muca v PetPrepu potrebuje igro — v aplikaciji ena minuta s palico s peresom, v resnici 10–15 minut, 2–3-krat na dan.«
- 🧒 Otroci (*načrt*): »Pero naj beži stran od muce, kot miška — takrat ga muca najraje lovi!«
- 💼 Investitorji: »Druga vrsta živali dobiva svoje rutine na istem motorju pravil; za pse je sprememba dokazano nevidna.«
- 🛠 Tehnično: »Strežniško vodena seja (`pet_care_sessions`), ocena premikov na strežniku, merilnik prek obstoječega stolpca energije, rutina s poštenim deležem ⌈cilj / n⌉, regresijski posnetek psa pred spremembo.«

---

## 2026-10-08 — Muca dobi življenjske faze z viri (M5-R06-03, skrito)

**Kaj se je zgodilo:** Strežnik ima zdaj podatke o mački po fazah življenja — **mucek** (do 12 mesecev), **mlada mačka** (od 1 leta), **zrela mačka** (od 7 let) in **starejša mačka** (od 10 let), po smernicah AAHA/AAFP 2021. Domača muca pride k družini stara 2 meseca, Maine Coon 3 mesece (rodovniški mucki gredo od doma pozneje). Mucek je 4-krat na dan, nato 3-krat, od 6. meseca 2-krat; odrasla muca 2-krat. Zapisano je tudi, koliko iger s palico (mucek 3, odrasla 2), koliko uporab peska (3 / 2), kolikokrat na teden Maine Coona počešemo (3) in da se pesek v celoti zamenja enkrat na teden.

**Zakaj je pomembno:** Vsaka mačja številka ima vir (25 virov, od veterinarskih smernic do Cornella in Cats Protection) ali zapisano Davidovo odločitev. Edina številka brez vira (2 uri med igrama) je v administraciji jasno označena kot predlog. Pri psih se ni spremenilo nič — test to preveri s »prstnim odtisom« vseh pasjih podatkov. Pravila igre za muco (igra, pesek, praskanje) pridejo v naslednjih korakih; mačke so še skrite.

**Številke:** 65 mačjih vrednosti (32 domača mačka, 33 Maine Coon), 7 novih vrst podatkov, 1 vrednost (D); testi strežnika 1488 → 1499.

**Kako povedati:**
- 👩 Starši (*načrt*): »Muca v PetPrepu raste kot prava: mucek dobi hrano pogosteje, kasneje dvakrat na dan — po veterinarskih smernicah.«
- 💼 Investitorji: »Druga vrsta živali stoji na istem podatkovnem modelu z viri kot pes — dodajanje vrste je delo s podatki, ne prepis igre.«
- 🛠 Tehnično: »Ločen nabor vrstic za mačke v `breed_stage_params`, vsaka vrstica preverjena proti `cat-data/data.json` in `sources.md`; pasji nabor zaklenjen s SHA-256 odtisom.«

---

## 2026-10-08 — Izbirnik »vrsta → pasma« v aplikaciji (M5-R06-02, mačke še skrite)

**Kaj se je zgodilo:** Zaslon, kjer starš izbere ljubljenčka, zdaj seznam pasem dobi s strežnika. Najprej izbere **vrsto** (velike ploščice »Pes« / »Mačka«), nato načrt, pasmo s seznama z **iskanjem** (»mesancek« najde Mešančka, »mejnkun« Maine Coona), izvor in starost; pred kodo vidi **povzetek**. Ker so mačke še skrite, starš psa vidi isti izbirnik kot prej — korak vrste se preskoči, novo so iskalno polje, oznaki *Brezplačno* / *Izziv* in povzetek.

**Zakaj je pomembno:** Nova pasma je odslej vrstica v bazi, ne nova aplikacija. Aplikacija nikoli več ne pokaže neznane živali kot »mešančka« — brezplačna muca tako nikoli ne dobi ponudbe za nakup. Če seznama ni mogoče naložiti, izbirnik pokaže današnja psa, zato ustvarjanje psa nikoli ne odpove.

**Številke:** 4 pasme v katalogu (2 psa, 2 mački); 46 novih testov aplikacije (skupaj 1596); 3 podvojeni prevodi imen pasem združeni v enega.

**Kako povedati:**
- 👩 Starši: »Pasmo zdaj najdete z iskanjem, pred kodo pa vidite povzetek izbire.« Mačka: *načrt*.
- 💼 Investitorji: »Izbirnik je podatkovno voden — nova pasma ali vrsta ne potrebuje nove različice aplikacije.«
- 🛠 Tehnično: »Katalog prek TanStack Query z rezervnim seznamom; mačke se odklenejo samo, ko sta vklopljena strežniško stikalo in zastavica v aplikaciji (`species_cat`).«

---

## 2026-10-08 — Temelj za muco: strežnik pozna vrsto živali (M5-R06-01, skrito)

**Kaj se je zgodilo:** Strežnik zdaj pri vsakem ljubljenčku ve, ali je **pes ali mačka**. Dobil je dve mačji pasmi — **domačo mačko** (brezplačno, kot mešanček) in **Maine Coona** (samo z 12-tedenskim izzivom) — ter katalog pasem, iz katerega bo aplikacija gradila izbirnik »vrsta → pasma« (`GET /api/breeds`). Pravilo »kaj je brezplačno in kaj plačljivo« je bilo prej zapisano v kodi na ~10 mestih (»mešanček je brezplačen«); zdaj ima **en sam vir**: nastavitev pasme v bazi, ki jo admin vidi in ureja.

**Zakaj je pomembno:** Nova pasma ali nova vrsta je odslej vrstica v bazi, ne nova različica aplikacije. Mačke so **skrite** (stikalo na strežniku + nova aplikacija mora povedati, da mačko zna prikazati), zato lahko vsak naslednji korak gre na produkcijo, ne da bi testerji kaj opazili. Pri psih se ni spremenilo nič: vsi obstoječi testi so ostali zeleni brez spremembe pričakovanih pasjih vrednosti.

**Številke:** 4 pasme (2 psa, 2 mački); mačja voda 2× na dan z ≥ 4 h razmika, lakota in žeja −8 %/h (Davidova odločitev 8. 10.); 47 novih testov strežnika (tudi matrika pes / mačka × brezplačno / izziv × stara / nova aplikacija in zaščita, da ima vsaka vrsta natanko eno brezplačno pasmo), skupaj 1488 zelenih.

**Kako povedati:**
- 👩 Starši: *načrt* — »Kmalu boste lahko izbrali tudi muco. Domača muca bo brezplačna, Maine Coon bo del 12-tedenskega izziva.« (Še ni na voljo.)
- 💼 Investitorji: »Katalog živali je podatkovno voden: nova pasma ali vrsta ne potrebuje nove različice aplikacije; brezplačni in plačljivi del se določata na enem mestu.«
- 🛠 Tehnično: »`pets.species` s CHECK, da se pasma ujema z vrsto; `breed_configs.premium_unlock` kot edini vir free/paid (predpomnjen katalog); funkcije se skrijejo z zastavico na strežniku IN deklaracijo funkcije v aplikaciji (`species_cat`), da stara aplikacija nikoli ne dobi mačke.«

---

## 2026-10-08 — Pred beto s čisto mizo: varna ponastavitev produkcije (M5-09)

**Kaj se je zgodilo:** David se je odločil (8. 10. ob 13:50), da beta z ~20 testerji začne s **prazno igro**: do zdaj je na produkciji testiral samo on. Namesto ročnega brisanja po bazi je nastalo orodje, ki to naredi varno: najprej **suhi tek** (samo pokaže, koliko vrstic v kateri tabeli bi izbrisal in koliko slik / videov psov — brez e-pošt in brez podatkov otrok), nato pa ob potrditvi z vpisom imena strežnika: vzdrževalni način → ustavljeni delavci → **sveža kopija baze in vseh medijev** → izbris v eni transakciji → nazaj na splet. **Ostanejo** samo skrbniški računi in podatki o pasmah (z zgodovino urejanj).

**Zakaj je pomembno:** Testerji začnejo vsi enako, brez starih »legacy« psov iz časa pred izbiro kužka — zato tudi odprto vprašanje o igri za legacy pse ni več potrebno. Orodje noče teči, če v bazi obstaja tabela, za katero nihče ni odločil, ali se ohrani ali izbriše, zato nobena prihodnja tabela ne more biti pozabljena.

**Številke:** 40 tabel v bazi, od tega 4 ohranjene, 2 delno (skrbniki in njihovi žetoni), 34 v celoti izbrisanih; 12 novih testov strežnika (tudi: neuspel izbris na pol poti vse povrne) in 65 preverjanj skripte; ponastavitev in deploy si delita ključavnico, da ne tečeta hkrati; 0 sprememb na produkciji, dokler je David sam ne zažene.

**Kako povedati:**
- 👩 Starši (testerji): »Za beto smo začeli znova — prosimo, aplikacijo na novo namestite in se ponovno registrirajte. Vaši stari testni podatki so izbrisani.«
- 💼 Investitorji: »Beta začne s čistimi podatki; brisanje je ponovljivo, z obvezno kopijo in revizijsko sledjo.«
- 🛠 Tehnično: »Ponastavitev = Laravel ukaz s suhim tekom + gostiteljska skripta (maintenance → stop workers → pg_dump + tar medijev → DELETE v vrstnem redu FK v eni transakciji). Test našteje vse tabele sheme in pade, če nova tabela ni razvrščena.«

---

## 2026-10-08 — Pravila za muco potrjena (M5-R06, *načrt*)

**Kaj se je zgodilo:** David je potrdil vseh 10 odločitev o skrbi za mačko (`CAT_SPEC.md`). Namesto sprehoda se otrok z muco igra s **palico s peresom** (odrasla 2×, mucek 3× na dan), namesto kakca **počisti pesek** v 4 urah, muca je **notranja**, za praskanje kavča jo otrok **odnese na praskalnik in pohvali** — nikoli kazen. Domača mačka bo brezplačna, **Maine Coon** pa plačljiva pasma za izziv (ista cena 49,99 €). Koraki s telefona ostanejo samo pri psu.

**Zakaj je pomembno:** Druga vrsta živali odpre PetPrep družinam, ki razmišljajo o mački. Pravila temeljijo na virih (AAHA/AAFP, FIFe, VetCompass), otrok pa nikoli ne kaznuje živali.

**Številke:** 10 odločitev, 2 pasmi (1 brezplačna, 1 plačljiva), 0 vrstic kode — vse je še *načrt*.

**Kako povedati:**
- 👩 Starši: »Kmalu (*načrt*) tudi muca: igra, pesek, sveža voda — in nikoli kazen.«
- 💼 Investitorji: »Druga vrsta na istem pogonu pravil in istem izdelku za 49,99 €.«
- 🧒 Otroci: še nič — ko bo muca res v aplikaciji.

---

## 2026-10-08 — Igra in crkljanje v aplikaciji (M5-R05)

**Kaj se je zgodilo:** Otrok ima nad gumbi nov gumb **»Igra«** (ob »Šola«). Izbere **žogo** — povleče jo s prstom navzgor in spusti, kuža steče ponjo in jo prinese (3 meti) — ali **crkljanje** — 5-krat pogladi kužka s prstom, ob vsakem potegu se pokaže srček. Ko kuža sam povabi (»Kuža ti prinaša žogo. Se igrava?«), se namesto gumba pokaže prijazna kartica brez odštevanja in z »Mogoče kasneje«. Po igri aplikacija takoj pokaže veselega kužka: pol ure napis »Kuža je vesel« in video igranja — pes brez tega videa dobi mehke srčke, narisane v aplikaciji. Starš vidi na kartici psa »Danes: 3× igra z žogo, 2× crkljanje« in v časovnici »Igra z žogo ×3 · {vzdevek}« s srčkom. Ko igra ni mogoča, je gumb siv in pove zakaj (»Kuža spi. Igrata se, ko se zbudi.«).

**Dostopnost:** vsak potez ima gumb (»Vrzi žogo«, »Drži in pobožaj« 3 s), bralnik zaslona crklja z enim dejanjem, pri vklopljenem »zmanjšaj gibanje« žoga in srčki ne letijo po zaslonu. Brez novih nativnih modulov (potezi z vgrajenim `PanResponder`), zato ni potreben nov build zaradi knjižnic.

**Zakaj je pomembno:** Ko je za kužka vse narejeno, ima otrok še vedno kaj početi — in to je nagrada, ne naloga: brez točk, brez kazni, brez opomnikov.

**Številke:** 73 testov aplikacije v 5 novih sklopih za igro (vseh 1.546 testov aplikacije zelenih; TypeScript brez napak); ni preizkušeno na telefonu; igra traja manj kot pol minute; 0 novih AI stroškov.

**Kako povedati:**
- 🧒 Otroci: »Vrzi kužku žogo ali ga pobožaj s prstom — potem je pol ure ves vesel.«
- 👩 Starši: »Igra je čas s kužkom, ne točke. Na kartici vidite, kolikokrat se je otrok danes igral in crkljal.«
- 📣 Omrežja: »Ko je vse narejeno, kuža prinese žogo. 🎾«
- 🛠 Tehnično: »Mini-igri sta ločena plast nad HUD-om (pozneje jo lahko zamenja interaktivni 3D pes brez spremembe API-ja); optimistično stanje, nato vedno resnica strežnika; potezi s `PanResponder`, brez gesture-handlerja.«

---

## 2026-10-08 — Izziv brez »7 dni brezplačno«: brezplačen je mešanček, izziv se začne z nakupom (M3-13)

**Kaj se je zgodilo:** David je ob 10:28 odločil, da 12-tedenski izziv nima več 7-dnevnega brezplačnega preizkusa. Brezplačni preizkus PetPrepa je mešanček (brezplačen za vedno); izziv (49,99 € na psa, enkratno) se začne z nakupom. Pes na izzivu, ki ga starš še ni kupil, po podpisu pogodbe varno počaka (nič ne upada, nič se ne izgubi), 12 tednov pa začne teči šele ob nakupu. Starš lahko kupi že prej — takoj po kodi za otroka. Psi testerjev, ki so preizkus že začeli, ga obdržijo do konca. V aplikaciji (slovensko in angleško) besede »preizkus« ni več nikjer; gumb »12-tedenski izziv — kupi« je viden tudi za kužka, ki se še ni rodil. Produkcija že teče z vklopljenimi plačili (beta, ~20 testerjev plačuje v sandboxu trgovine).

**Zakaj je pomembno:** Dva brezplačna vstopa (mešanček + 7 dni izziva) sta ponudbo zameglila. Zdaj je jasno: hočeš poskusiti — mešanček; hočeš program s certifikatom — kupiš izziv in teden 1 se začne. Ura programa se ne porabi, dokler pes čaka na nakup.

**Številke:** 14 novih testov strežnika (zaklep ob rojstvu, nakup pred rojstvom, samodejna dodelitev že kupljenega izziva, 12 tednov od nakupa, stari preizkusi do konca, vračilo pred rojstvom ne zaklene, brez zaklepa in z igro ob izklopljenih plačilih …); vseh 1429 testov strežnika zelenih (skupaj z igro M5-R05); vseh 1468 testov aplikacije zelenih (nova preverjanja, da nobeno besedilo ne omenja preizkusa). Ni preizkušeno na telefonu.

**Kako povedati:**
- 👩 Starši: »PetPrep lahko preizkusite brezplačno z mešančkom — za vedno. Ko ste pripravljeni na pravi 12-tedenski izziv (49,99 € enkratno, brez naročnine), ga kupite in teden 1 se začne. Kupite ga lahko še preden otrok podpiše pogodbo.«
- 🧒 Otroci: »Če tvoj kuža čaka na starše, je na varnem in počiva. Ko starši kupijo izziv, se tvojih 12 tednov začne.«
- 💼 Investitorji: »Ena brezplačna pot (mešanček za vedno) in ena plačljiva (izziv 49,99 € na psa). Plačilo pred začetkom programa; čas čakanja ne porabi programa.«
- 🛠 Tehnično: »Zaklep `payment_required` ob rojstvu v isti transakciji kot podpis pogodbe; obdobje zaklepa se odšteje od ure programa, zato 12 tednov teče od nakupa. Brez destruktivne migracije: `trial_ends_at` ostane (= rojstvo), `trial_available` je zastarel, API je združljiv nazaj.«
- ⚠️ Za popravek zunaj repozitorija: spletna stran in opisi v trgovinah še obljubljajo »7 dni brezplačno« (seznam v `HANDOFF.md`).

---

## 2026-10-08 — Igra in crkljanje: strežnik pripravljen (M5-R05)

**Kaj se je zgodilo:** Strežnik zna igro z žogo in crkljanje. Otrok lahko igro konča kadarkoli (ni tihih ur, ni nereda, pes ni zaklenjen); kuža je nato 30 minut »vesel«. Vsak dan kuža sam pripravi dve vabili (eno za žogo, eno za crkljanje) ob naključni uri med 7:00 in 20:00 izven tihih ur, vsaj 3 ure narazen; vabilo se pokaže le, ko je današnji sprehod opravljen ter hrana in voda nad 30 %. Starš vidi vrstico v časovnici in koliko iger je bilo danes. Mini-igri v aplikaciji še ni (*načrt*, naslednji korak).

**Odločitev:** pravila je določil David 7. in 8. 10. (samo izziv — plačan, ali tekoči stari preizkus / ko je stikalo plačil izklopljeno, saj preizkusa od M3-13 ni več; prosto kadarkoli; vabilo po sprehodu; 30 min veselja; starš brez pusha; skupni pes). Številke, ki jih David še ni potrdil (2 vabili, 2 uri, 7–20, brez igre v tihih urah, legacy psi brez igre), so *predlog* in na enem mestu (`config/play.php`).

**Zakaj je pomembno:** Ko je vse narejeno, mora biti s kužkom še vedno kaj za početi — in to brez kazni. Igra je nagrada: če je otrok prezre, se ne zgodi nič.

**Številke:** 42 novih testov strežnika; test, ki 3 dni primerja kužka, ki se igra 20× na dan, s kužkom, ki se ne igra nikoli: rutine, Care Score, semafor in merilniki so enaki. Brez novih AI stroškov (obstoječi video `playing`).

**Kako povedati:**
- 👩 Starši: »Igra s kužkom ne prinaša točk in ne kaznuje. Vidite pa, kolikokrat se je otrok danes igral in crkljal.«
- 🧒 Otroci: »Ko si za kužka vse naredil in sta bila na sprehodu, te včasih povabi k igri. Igraš se lahko tudi sam, kadar hočeš.«
- 💼 Investitorji: »Pozitivna zanka brez stroškov AI: več časa v aplikaciji, ne da bi igra postala seznam opravil.«
- 🛠 Tehnično: »Ločena tabela `pet_play_events` (ne higiena, ki je rutina), vabila deterministično iz semena na psa in dan, eksplicitni seznami tipov v ocenjevanju — test dokaže, da igra ne vpliva na točke.«

## 2026-10-08 — Tihe ure ima vsaka družina; ponoči ni več obvestil (M5-F08)

**Kaj se je zgodilo:** David je ponoči na iPhone dobil dve obvestili: ob 00:00 »Tvoj kuža danes še ni bil na sprehodu« in okoli 3:30 »kuža je zbolel, 12 ur pri veterinarju«, čeprav je imel v aplikaciji »nastavljene« tihe ure. Vzrok: strežnik zanj tihih ur sploh ni imel shranjenih. Aplikacija je ob praznem odgovoru tiho pokazala predlagane čase (21:00–7:00, vklopljeno) in izgledalo je, kot da so nastavljene. Brez tihih ur je ura bolezni tekla vso noč, ob polnoči pa se energija (dnevni sprehod) ponastavi na 0 % in opomnik je šel takoj. Popravek: vsaka družina ima zdaj tihe ure od trenutka, ko nastane (spanje 21:00–7:00, brez šole, vklopljeno); obstoječe družine brez nastavitve so jih dobile samodejno, nastavitve staršev (tudi izklopljene) ostanejo nedotaknjene. Opomnik za sprehod nikoli ne gre takoj po polnoči — najprej 2 uri po koncu nočnega spanja (privzeto ob 9:00), tudi če starš tihe ure izklopi. Kartica »Tihe ure« zdaj kaže resnico: strežnik vedno pove, kateri časi veljajo, in dokler jih starš ne shrani, kartica piše »Veljajo privzeti časi — tapnite Shrani, da jih potrdite ali spremenite«.

**Odločitev:** privzete tihe ure (21:00–7:00, brez šole, vklopljeno) in pravilo za jutranji opomnik je potrdil David 2026-10-08 08:54.

**Zakaj je pomembno:** Otrok in starš ne smeta dobivati obvestil sredi noči — to je obljuba izdelka. In aplikacija ne sme kazati nečesa, česar strežnik ne ve.

**Številke:** napaka ponovljena s testom (na starem kodu test pade: opomnik ob 00:00, bolezen ob 01:00); 21 novih testov strežnika (privzete tihe ure ob registraciji, strežnik pokaže veljavne čase tudi brez shranjene nastavitve, migracija samo dodaja, izklop velja, opomnik po polnoči počaka do 9:00 / 8:00); strežnik 1.370 zelenih testov; aplikacija 4 novi testi, 1.443 zelenih.

**Kako povedati:**
- 👩 Starši: »Tihe ure so vklopljene že od začetka (spanje 21:00–7:00). Ponoči vas in otroka nič ne zbudi — tudi opomnik za sprehod počaka do jutra.«
- 🧒 Otroci: »Ponoči tvoj kuža spi in ti ne piše. Zjutraj ti pove, če gresta na sprehod.«
- 🛠 Tehnično: »Manjkajoča privzeta vrednost je bila prava napaka, ne logika obvestil: zdaj ima vsaka družina vrstico `quiet_hours` (ob nastanku + podatkovna migracija samo za manjkajoče), `Pet::quietHours()` nikoli ne vrne null, aplikacija pa prazen odgovor pokaže kot ›ni shranjeno‹.«

---

## 2026-10-08 — Šola pove po pravici, kako je šlo (M5-F04)

**Kaj se je zgodilo:** David je v šoli za kužka ob pravem času pohvalil samo enkrat (ostalo prezgodaj ali ko kuža sploh ni ubogal), aplikacija pa je napisala »Great job!«. Zjutraj 8. 10. je potrdil pravilo: šteje samo ukaz, pri katerem je kuža ubogal. Vsi pohvaljeni ob pravem času in nobene pohvale, ko ni ubogal → »Odlično!«; več kot polovica → »Dobro!«; vsaj ena (tudi natanko polovica) → »Še malo vaje — jutri bo bolje«; nobena → »Tokrat ni šlo, poskusi jutri«. Davidov primer (1 od 3 uboganih) zdaj pokaže »Še malo vaje — jutri bo bolje«. Naslov in vrstica »Pravočasne pohvale: X od Y« se računata iz istih podatkov. Testi za vsako mejo. **Na telefonu še ni preizkušeno.**

**Zakaj je pomembno:** Lažna pohvala otroka nauči, da se trud ne pozna. Počakati, ko pes ne uboga, pa je prav — zato tega ne kaznujemo. Tako kot pri pravem psu: nagrada ob pravem trenutku, ne vedno.

**Kako povedati:**
- 👩 Starši: »Aplikacija otroka ne hvali na prazno — pove po pravici in vedno prijazno, kako je šlo.«
- 🧒 Otroci: »Pohvali kužka takrat, ko uboga, in počakaj, ko ne — pa boš videl(a) ›Odlično!‹«
- 📣 Omrežja: »Pri nas ni ›Bravo!‹ za vse. Je pa vedno ›jutri bo bolje‹.«

---

## 2026-10-07 — Mešanček je brezplačen pes, izziv je s plačljivo pasmo (M5-F02, M5-F03)

**Kaj se je zgodilo:** David je na TestFlightu videl dve neskladji. (1) Pri starem mešančku je značka kazala »Plačano«, čeprav ga ni nihče kupil — ob uvedbi plačil so bili vsi obstoječi psi označeni kot odklenjen izziv (da se nikomur nič ne zaklene). (2) V »Izberi kužka« je bil mešanček izbirljiv tudi pri 12-tedenskem izzivu (»Brezplačen v vseh kombinacijah«). Zdaj: mešanček se staršu vedno pokaže kot **»Brezplačno«**; pri izbiri izziva je mešanček **siv** z razlago (»izziv je s plačljivo pasmo, mešanček je pes brezplačnega načrta«), preklop na izziv sam izbere Border Collieja, strežnik pa takšno kombinacijo zavrne.

**Zakaj je pomembno:** Starš mora iz značke takoj razbrati, kaj je plačal in kaj ne. In paketa se morata jasno ločiti: brezplačni mešanček za spoznavanje, plačljivi izziv s pravo zahtevnejšo pasmo. Plačanim psom testerjev se pri tem ni spremenilo nič — 12-tedenski program, zgodovina in ura tečejo naprej, popravljen je samo prikaz. Mešančki, ki so bili po pomoti na neplačanem izzivu, so dobili brezplačni načrt: nikoli več ne bodo čakali na nakup, zaklenjen kuža spet igra, zaklenjeni čas pa se mu ne šteje v starost. Novega neplačanega mešančka na izzivu ne more ustvariti nobena pot več (tudi admin ali testni podatki ne), vračilo kupnine za mešančka pa ga naredi brezplačnega namesto zaklenjenega. Starša s TestFlight 3.0.0, ki izbere izziv in pusti mešančka, do naslednje različice vidi splošno napako — sprejeto, ker smo še pred objavo.

**Številke:** strežnik 26 novih testov (izziv + mešanček → zavrnjeno tudi brez izbrane pasme; Border Collie izziv in brezplačni mešanček delujeta; stare aplikacije brez izbire plana dobijo brezplačnega mešančka; star mešanček »Brezplačno«, a program ostane; kupljen izziv ostane »Plačano«; migracija: mešanček na preizkusu in zaklenjen mešanček → brezplačno, zaklenjen spet igra, zaklenjeni dnevi ostanejo izven starosti; od tega v zadnjem krogu 6: admin / seeder / `/child/pair` ne ustvarijo zaklenljivega mešančka, vračilo → brezplačno, en dogodek na psa, omejitev v bazi), skupaj 1.349 zelenih; aplikacija 7 novih testov, skupaj 1.439 zelenih (z vsem z `main`).

**Kako povedati:**
- 👩 Starši: »Mešanček je vedno brezplačen. 12-tedenski izziv je s plačljivo pasmo (Border Collie) — tako je jasno, za kaj plačate.«
- 💼 Investitorji: »Jasna ločnica med brezplačnim in plačljivim paketom: brezplačni mešanček je vstop, izziv s premium pasmo je produkt.«
- 🛠 Tehnično: »Plačani mešančki: samo prikaz (`plan.display_type`), `type` / `status` ostaneta resnica za pravila igre. Neplačani: migracija na `free` z istimi kavlji kot plačilo (zaklep zaprt, odmrznitev) in `converted_to_free_at`, da zaklenjeni čas ostane izven ure programa. `generate-pin` → 422 `challenge_requires_paid_breed` samo ob izrecni izbiri plana, da stare aplikacije ne dobijo napake.«

---

## 2026-10-07 — Popravki po TestFlightu 3.0.0: opazen nakup, cela glava, viden »Kuža se pripravlja«

**Kaj se je zgodilo:** Trije popravki z Davidovega preizkusa na iPhonu (M5-F01, F05, F06). (1) Starš majhne značke »Preizkus« ni opazil — zdaj ima kartica otroka in podrobnosti otroka jasen gumb **»12-tedenski izziv — kupi«**, v »Nadzoru« pa je vrstica **»Nakupi / izziv«**. Gumb se pokaže samo, dokler izziv psa ni plačan, nikoli za brezplačnega mešančka. (2) Glava otroškega zaslona je bila odrezana (»… Grows into a young dog on 2…«) — zdaj je vsak podatek v eni vrstici, tap na glavo pa odpre list z vsem: pasma, obdobje, starost, izvor, naslednje obdobje, obroki na dan. (3) Obvestilo »Kuža se pripravlja …« je bilo skrito pod karto obrokov in za gumbi — zdaj je nad njimi. Testi aplikacije: vsi zeleni (glej PR). **Na telefonu še ni preizkušeno.**

**Zakaj je pomembno:** Nakup, ki ga starš ne najde, je izgubljen prihodek; podatek, ki ga otrok ne more prebrati, ne uči ničesar.

**Kako povedati:**
- 👩 Starši: »Izziv kupite z enim tapom na kartici otroka — ali v Nadzoru pod ›Nakupi / izziv‹.«
- 🧒 Otroci: »Tapni zgoraj na svojega kužka in izveš vse o njem!«
- 🛠 Tehnično: »En pogoj za gumb nakupa (plan psa s strežnika) za vse tri vhode; obvestilo je v istem stolpcu nad dokom kot obroki, zato ga postavitev po izmerjeni višini doka nikoli ne prekrije.«

---

## 2026-10-07 — »Čaka na podpis« samo, ko otrok res mora podpisati (M5-F07)

**Kaj se je zgodilo:** David je na Pregledu pri testnem otroku hkrati videl »Nujno«, »brez hrane / vode več kot uro«, »zbolel je« **in** »pes čaka, da otrok podpiše pogodbo«. Pes pred podpisom ne upada, zato se to ne bi smelo zgoditi skupaj. Vzrok: napaka prikaza, ne igre. Star testni pes je iz časa pred pogodbami — otrok zanj nikoli ne podpiše in pes normalno živi. Nadzorna plošča pa je »podpisano« štela samo, če obstaja zapis pogodbe. Zdaj strežnik pove »podpisano«, ko otroku ni (več) treba podpisati: pes je rojen in otrok je podpisal ali je skrbnik iz časa pred pogodbami.

**Zakaj je pomembno:** Starš mora videti isto, kar velja za otroka. Napačno »čaka na podpis« ob alarmih zmede in zmanjša zaupanje v vsa ostala opozorila.

**Številke:** 6 novih testov (stari pes → podpisano, nerojen pes → ne, pridruženi otrok brez podpisa → ne, podpisal → da, prvi podpis rodi psa → da, ujemanje s pravilom zaklepa za vsakega skrbnika); strežnik 1.323 zelenih testov. Aplikacija brez sprememb.

**Kako povedati:**
- 👩 Starši: »Opozorilo ›čaka na podpis pogodbe‹ se pokaže samo, ko otrok res še mora podpisati.«
- 🛠 Tehnično: »`contract_signed` na `/api/parent/dashboard` je zdaj enako pravilo kot zaklep otroka (`isUnborn() || caretakerNeedsContract()`), izračunano iz že naloženih zbirk — brez dodatnih poizvedb.«

---

## 2026-10-07 — Popravki po TestFlightu: ura pod gumbi in ploščice albuma

**Kaj se je zgodilo:** David je na iPhonu videl »tomorrow at 0…« pod gumbom za hrano (ura odrezana) in prazne temne ploščice videov v albumu »Moj kuža«. Zdaj je čas za jutri v dveh vrsticah (»jutri« / »06:00«) in se nikoli ne odreže; ploščice videov kažejo sliko kužka z gumbom ▶ in enotno oznako, med nalaganjem pa mirno ploščico v barvah znamke. Testi aplikacije: 1.340 zelenih (29 novih). **Na telefonu še ni preizkušeno.**

---

## 2026-10-07 — Nujni obrok: obvestilo nikoli ne zahteva nemogočega (M3-12)

**Kaj se je zgodilo:** David je na telefonu opoldne videl kužka z lakoto 0 %. Jutranje okno (6–10) je bilo zamujeno, gumb za hrano je kazal »ob 17:00«, obvestilo pa je reklo »Če ga ne nahraniš v 30 minutah, bo zbolel.« Otrok torej ni mogel narediti tistega, kar je zahtevalo obvestilo. Isti dan sta se dogovorila za dve pravili. (1) **Nujni obrok:** če je otrok zadnji obrok zamudil in lakota kaže 20 % ali manj, kužka lahko nahrani tudi izven okna, gumb se takrat pokaže kot »Nujni obrok«. Kdor hrani pravočasno, ga ne vidi (David je to pravilo potrdil zvečer po neodvisnem pregledu — sicer bi se dalo obiti okna). Obrok ne šteje kot pravočasen: zamujeno okno ostane zamujeno, naslednji obrok ob 17:00 pa ostane normalen. (2) **Obvestilo nikoli ne zahteva nemogočega:** strežnik pred pošiljanjem preveri ista pravila kot gumb. Če hranjenje ni mogoče, obvestilo pove »Naslednji obrok je ob 17:00 — ne pozabi nanj.« ali »najprej počisti nered«. Če danes ni več mogoče nič, obvestila ni.

**Zakaj je pomembno:** Otrok se uči odgovornosti, ne frustracije. Nemogoča zahteva uči samo, da obvestila lažejo. Zdaj ima vsak opomnik dejanje, ki ga otrok res lahko naredi, ocena pa ostane poštena (zamuda se ne izbriše).

**Številke:** prag 20 % (prikazana vrednost; 20,4 → 20 še velja, 20,5 → 21 ne), en vir resnice za gumb, stanje in obvestila. Testi: strežnik 1.304 zelenih (42 novih, med njimi Davidov primer 12:11, otrok, ki je hranil pravočasno, in preizkus vseh 24 ur dneva za 6 vrednosti lakote), aplikacija 1.313 zelenih (19 novih). Novi testi padejo, če pravilo odstranimo. **Na telefonu še ni preizkušeno.**

**Kako povedati:**
- 👩 Starši: »Če otrok zamudi obrok in je kuža zelo lačen, ga lahko nahrani takoj — kdor hrani pravočasno, tega ne potrebuje. Ocena pa pove resnico: zamujen obrok ostane zamujen.«
- 🧒 Otroci: »Je kuža zelo lačen? Tapni ›Nujni obrok‹! Naslednjič pa ga nahrani ob pravem času.«
- 💼 Investitorji: »Pravila igre in obvestila izhajajo iz enega mesta v kodi. Tako sistem otroka nikoli ne prosi za nemogoče, kar pomeni manj frustracije in manj odhodov.«
- 📣 Omrežja: »Pravi pes ne čaka do 17:00. Tudi naš ne. Ampak zamuda je še vedno zamuda.«
- 🛠 Tehnično: »`CareScheduleService::feedCheck/waterCheck` odloča za akcijo (pravilo »zamujen obrok«: zadnje končano okno brez obroka), `ChildPetStateResource` (`feed_mode`, `emergency_threshold` ali null) in čas pošiljanja pusha (`wait` / `clean_first` / `not_actionable`). Ledger je ostal nespremenjen, ker je nujni obrok izven vseh oken.«
## 2026-10-07 — Pravi koraki iz Apple Zdravje in Health Connect (M3-04 – M3-06)

**Kaj se je zgodilo:** Kuža zdaj dobi korake tudi, ko je aplikacija zaprta. Otrok v oknu »Sprehod« prebere kratko razlago (»Kužku gre samo današnje število korakov — nič drugega«), tapne **Poveži** in dovoli samo branje korakov iz **Apple Zdravje** (iPhone) ali **Health Connect** (Android). Ob odprtju aplikacija pošlje ves današnji seštevek — tudi korake z ure. iPhone jih občasno pošlje že v ozadju. Če otrok dostop zavrne ali ga telefon nima, šteje senzor gibanja kot doslej.

**Zakaj je pomembno:** Do zdaj je Android štel samo, ko je bila aplikacija odprta — otrok, ki je šel s psom ven s telefonom v žepu, ni dobil koraka. To je bila največja luknja v »pravem sprehodu«. Obenem ostajamo pri minimumu podatkov: dovoljenje samo za korake, na strežnik gre ena številka.

**Številke:** 1 vrsta podatkov (koraki, samo branje); 2 vira na telefonu, šteje večji (nikoli vsota — en sprehod ne šteje dvakrat); sync največ 1× na minuto samodejno, vsakih 5 min in ob »Osveži«; v ozadju iPhone približno na 15 min ali redkeje (odloča iOS); anti-cheat ostaja 200 korakov na minuto. Testi: 1.355 v aplikaciji (62 novih), 1.264 na strežniku (2 nova). **Še ni na telefonu — potreben je nov native build.**

**Kako povedati:**
- 🧒 Otroci: "Poveži Zdravje in kuža dobi tudi korake, ko je aplikacija zaprta!"
- 👩 Starši: "PetPrep iz aplikacije Zdravje / Health Connect bere samo današnje število korakov — nič drugega in ničesar ne zapisuje. Dovoljenje lahko kadarkoli prekličete."
- 📣 Omrežja: "Pravi sprehod šteje — tudi s telefonom v žepu. 🐾"
- 💼 Investitorji: "Integracija z Apple Health in Health Connect: zanesljivo merjenje gibanja, ki deluje v ozadju, z minimalnim dostopom do zdravstvenih podatkov."
- 🛠 Tehnično: "Adapter nad `@kingstinct/react-native-healthkit` (Nitro) in `react-native-health-connect`; zdravje + CoreMotion / live števec, merge = max; `expo-background-task` na iOS; strežniški anti-cheat od zadnjega synca dovoli dohitevanje."
## 2026-10-07 — Ura izziva stoji, dokler pes čaka na plačilo (M3-11b)

**Kaj se je zgodilo:** David je odločil, da čas, ko pes po preizkusu čaka zaklenjen na nakup, **ne šteje v 12 tednov**. Strežnik zdaj iz zgodovine zaklepov izračuna »čas programa«: med zaklepom kuža ne stara, »Teden N od 12« in napredek otroka stojita, po plačilu pa se vse nadaljuje točno tam, kjer je obstalo. Več zaklepov (npr. po vračilu) se sešteje; pavza starša (hard stop) in bolezen se štejeta kot doslej. Isti dan je David sprejel tudi tveganje vračil: AI videi, ustvarjeni po nakupu, ostanejo tudi po vračilu (brez 48-urnega zamika).

**Zakaj je pomembno:** Plačan izziv mora pomeniti polnih 12 tednov igre. Otrok ne sme izgubiti tednov ali mladičkove faze samo zato, ker starš z nakupom odlaša.

**Številke:** pes, ki je čakal 10 dni, konča izziv 10 dni pozneje; 6 novih testov (vključno z dvema zaklepoma, ki se seštejeta, in s starostjo za pretekle dni, ki se ne spremeni).

**Kako povedati:**
- 👩 Starši: "Če z nakupom malo počakate, vaš otrok ne izgubi nič — 12 tednov se začne šteti naprej šele, ko izziv odklenete."
- 🧒 Otroci: "Ko kuža čaka na starše, tudi on počaka — ne zraste brez tebe."
- 💼 Investitorji: "Plačan izdelek = polna vrednost; brez skritega krajšanja programa."
- 🛠 Tehnično: "Efektivno rojstvo = `born_at` + sekunde v obdobjih `payment_lock` pred trenutkom (med zaklepom ura stoji na začetku zaklepa); `born_at` se ne spremeni, pretekli dnevi se nikoli ne preračunajo."

---

## 2026-10-07 — Plačila: izziv za enega psa, 7 dni brezplačno (M3-07 – M3-11)

**Kaj se je zgodilo:** Zgrajen je celoten plačilni del. Ob novem psu starš izbere **brezplačnega mešančka** (za vedno, brez 12-tedenskega programa) ali **12-tedenski izziv** — 7 dni brezplačno od »rojstva« psa, nato 49,99 € za tega psa. Brez naročnine in brez samodejnega plačila: po preizkusu se igra varno ustavi, dokler starš ne kupi. Nakup je samo v starševskem delu (otrok nikoli ne vidi cen), strežnik vodi vsak nakup enkrat in ga dodeli izbranemu psu; vračilo kupnine ga prekliče.

**Zakaj je pomembno:** To je prvi prihodek. Pravila so poštena (jasna cena, en pes = en nakup, ni naročnine) in poceni za nas: dragi AI videi se ustvarijo šele po nakupu. Dokler izdelki v trgovinah niso objavljeni, je stikalo izklopljeno — nihče ni zaklenjen.

**Številke:** 1 nakup = 1 pes (49,99 €), 7 dni preizkusa, en preizkus na otroka; ~1.300 testov v aplikaciji in ~1.260 na strežniku zelenih; neodvisni pregled je našel 1 blokado in 4 večje pripombe — vse popravljene pred združitvijo.

**Kako povedati:**
- 👩 Starši: "Preizkusite 7 dni brezplačno. Če se odločite, plačate enkrat 49,99 € za tega psa — brez naročnine, brez samodejnega plačila."
- 🧒 Otroci: "Ko preizkus mine, kuža varno počaka, da ga starši odklenejo."
- 💼 Investitorji: "Enkratni nakup na psa; stroški AI so vezani na plačane pse; brezplačni mešanček kot vstopna točka."
- 📣 Omrežja: "7 dni zastonj. Nato odločitev: je vaš otrok pripravljen na psa?"
- 🛠 Tehnično: "RevenueCat consumable → webhook (fail-closed, idempotenten) → krediti izziva na družino → dodelitev psu; zaklep `payment_required` uporablja zamrznitev hard stopa; stikalo `PAYMENTS_ENFORCED`."

---

## 2026-10-07 — PetPrep govori angleško (M1-18)

**Kaj se je zgodilo:** Aplikacija je zdaj dvojezična: **angleščina je privzeta**, slovenščina ostaja. Jezik se izbere sam po jeziku telefona, otrok ali starš pa ga lahko zamenja z enim dotikom (EN / SL na začetnem zaslonu, »Nadzor → Jezik«). Prevedeni so vsi zasloni — otroški simulator, šola, pogodba, starševski pregled, družina, račun — in tudi potisna obvestila, ki jih strežnik pošlje v jeziku, ki ga ima vsak telefon. Slovenska besedila so ostala do črke enaka.

**Zakaj je pomembno:** Brez angleščine ni tujih trgov. Zdaj je dodajanje novega jezika predvsem prevajalsko delo (ena mapa datotek JSON za aplikacijo in ena za strežnik), ne programersko. Slovnica je pravilna tudi pri številkah (»2 psa«, »3 psi«, »5 psov«), tudi v angleščini.

**Številke:** ~800 besedil v aplikaciji v 12 sklopih (833 v slovenščini zaradi dvojine in množine), 1.240 zelenih testov v aplikaciji, 1.211 na strežniku; test preveri, da imata oba jezika enake ključe, spremenljivke in slovnične oblike množine.

**Kako povedati:**
- 🧒 Otroci: "Tvoj kuža zdaj razume tudi angleško — izberi EN ali SL!"
- 👩 Starši: "PetPrep je zdaj v angleščini in slovenščini. Vsak telefon v družini ima lahko svoj jezik — tudi obvestila pridejo v njem."
- 📣 Omrežja: "Hello, world 🌍🐶 PetPrep now speaks English."
- 💼 Investitorji: "Aplikacija je pripravljena za tuje trge: nov jezik = prevod datotek, brez sprememb kode."
- 🛠 Tehnično: "i18next + expo-localization, tipizirani ključi iz angleških JSON, test enakosti ključev / spremenljivk / CLDR množin, `Accept-Language` za odgovore, jezik obvestil shranjen na napravo (`device_push_tokens.locale`)."

---

## 2026-10-07 — Album rasti in »Obroki danes« (M5-R04, del 2)

**Kaj se je zgodilo:** Ko kuža preide v novo življenjsko obdobje, umetna inteligenca iz stare fotografije naredi novo — isti pes, le starejši (od 5. 10.). Zdaj so vse te fotografije vidne: v albumu »Moj kuža« je nov razdelek **»Kako je kuža rasel«** — fotografije po vrsti z obdobjem (Mladiček, Mlad pes, Odrasel, Starejši), starostjo in datumom, trenutna označena z »Zdaj«; tap odpre fotografijo čez cel zaslon. Vidita ga otrok in starš (samo ogled); pokaže se, ko sta vsaj dve fotografiji. Fotografije so tudi v izvozu podatkov in se izbrišejo z računom. Otrok nad gumbi vidi še **»Obroki danes«**: okna obrokov s kljukico za vsak dobljeni obrok, trenutno okno poudarjeno, obroke med šolo označene »nahrani starš«; na manjših telefonih ena vrstica, med pospravljanjem nereda se skrije. Aplikacija še ni v trgovini.

**Zakaj je pomembno:** Otrok v 12 tednih vidi, kako je njegov kuža zrasel — to je spomin in dokaz skrbi hkrati. »Obroki danes« pa pokaže ritem dneva brez strašenja: zamujeno okno je le zatemnjeno.

**Številke:** 27 novih strežniških testov (skupaj 1.127 zelenih), 41 novih testov v aplikaciji (skupaj 1.122 zelenih); slike se strežejo prek podpisanih povezav, ki veljajo 60–90 minut in jih odpre samo družina; neodvisni pregled kode: brez blokad, 5 manjših popravkov narejenih.

**Kako povedati:**
- 🧒 Otroci: "Poglej, kako je tvoj kuža zrasel — od malega mladička do zdaj!"
- 👩 Starši: "Album rasti: vse fotografije vašega kužka skozi obdobja, vidne samo vaši družini — in tudi v izvozu podatkov."
- 📣 Omrežja: "Mladiček → mlad pes → odrasel. Isti pes, le starejši. 🐶📸 Album rasti v PetPrep."
- 💼 Investitorji: "AI slike se ustvarijo enkrat na obdobje (≈ 0,15 $), album jih samo prikaže — brez dodatnega stroška na ogled."
- 🛠 Tehnično: "Arhivirane slike prek `GET /api/media/history/{id}` (signed:relative + policy + X-Accel-Redirect v Caddy), `taken_at` ob arhiviranju, en poizvedbeni klic za kljukice obrokov (`fed` po oknu, UTC primerjava, DST test)."

---

## 2026-10-06 — Starejši kuža že nekaj zna, čas za šolo pa si otroci delijo pošteno (M5-R03b)

**Kaj se je zgodilo:** David je potrdil številke šolanja in dve novi pravili; zdaj so v strežniku in aplikaciji. **(1)** 5 minut vaje na psa na dan, +1 % na pravočasno pohvalo, −2 % na dan brez vaje so v bazi označeni »potrdil David 2026-10-06« (vir ostane dokaz, odločitev se ne predstavlja kot literatura); obstoječe vrednosti v produkciji se posodobijo enkrat, z revizijsko sledjo, in ne povozijo ničesar, kar je administrator že spremenil. **(2)** Pes, ki pride kot **mlad pes, odrasel ali starejši**, že zna **sedi 50 %, lulat zunaj 70 %, pridi 30 %, prostor 0 %**; mladiček začne z 0 %. Starš in otrok to vidita takoj, še pred podpisom pogodbe. **(3)** Če za psa skrbi več otrok, si **dnevnih 5 minut razdelijo enako** (dva otroka po 150 s = 3 vaje, trije po 2 vaji; vsak otrok vsaj eno vajo). Otrok vidi »Danes še 3 vaje« in »Čas za šolo si deliš z bratom ali sestro.«; ko porabi svoj del: »Tvoj današnji čas za šolo je porabljen. Brat ali sestra lahko s kužkom še vadi — ti pa spet jutri!«. Aplikacija še ni v trgovini.

**Zakaj je pomembno:** Posvojen odrasel pes iz zavetišča navadno že nekaj zna — igra zdaj to upošteva. Pri dveh otrocih ne more eden porabiti vsega časa in drugega pustiti brez vaje.

**Številke:** 22 novih strežniških testov (skupaj 1.095 zelenih), 17 novih testov v aplikaciji (skupaj 1.081 zelenih); neodvisni pregled kode odobril (popravljeni 3 manjši predlogi).

**Kako povedati:**
- 👩 Starši: "Posvojite odraslega psa? V PetPrepu že zna sesti in prositi, da gre ven — kot pravi pes iz zavetišča. Dva otroka? Čas za šolo si pošteno razdelita."
- 🧒 Otroci: "Če kuža k tebi pride že velik, zna nekaj ukazov že od prej! S sestro ali bratom si čas za šolo delita."
- 🤝 Zavetišča: "Odrasel posvojen pes v igri ni 'prazen list' — pride s svojim znanjem."
- 💼 Investitorji: "Vsaka številka simulacije ima vir ali zapisano odločitev ustanovitelja; spremembe v produkciji gredo z revizijsko sledjo."
- 🛠 Tehnično: "Delež otroka = max(⌊300 s / n⌋, 50 s) pod istim zaklepom vrstice kot dnevni proračun psa; začetno znanje je podatek v `breed_stage_params` (`training_starting_progress`) z oznako odločitve, uporabljen enkrat ob nastanku psa."

---

## 2026-10-06 — Aplikacija v novi preobleki: »Grafit in meta« (CGP v2)

**Kaj se je zgodilo:** Mobilna aplikacija je v celoti preoblečena v novo celostno podobo. Nova ikona (grafitni »Radovednež« na mint ozadju) za iPhone in Android (tudi prilagodljiva in enobarvna za teme in obvestila), nov zagonski zaslon, logotip na začetnem zaslonu, prijavi, registraciji in v pregledu družine, slogan »Pripravljeni na žival. Ob njej vse življenje.« na začetku. Starši imajo miren, svetel vmesnik (kot bančna aplikacija), otrok temen simulator, v katerem je **gumb za skrb, ki je zdaj na vrsti, poln mint** (hranjenje v oknu, čiščenje nereda, »Pelji ven«). Nove pisave Bricolage Grotesque in Instrument Sans (s šumniki). Aplikacija še ni v trgovini; nova ikona se pokaže z naslednjim buildom.

**Zakaj je pomembno:** Enotna podoba v aplikaciji, na spletu (petprep.si) in v gradivih — resna in zaupanja vredna za starše in partnerje, igriva na enem mestu za otroke. Pripravljeno za več živalskih vrst (ikona ni pes).

**Številke:** 68 datotek · ~60 zaslonov in komponent na barvnih žetonih · 6 rezov pisav (namesto 15) · nov test prepreči trde barvne kode zunaj teme · 1064 avtomatskih testov zelenih.

**Kako povedati:**
- 📣 Omrežja: "Nova preobleka! 👀💚 PetPrep je zdaj grafit in meta — pozdravite Radovedneža."
- 👩 Starši: "Pregled je miren in pregleden: bele kartice, jasni semaforji, nič kričečih barv."
- 🧒 Otroci: "Gumb, ki sveti v mint barvi, ti pove, kaj kuža potrebuje zdaj."
- 💼 Investitorji / 🤝 partnerji: "Ena celostna podoba čez aplikacijo, splet in gradiva; ikona brez vrste živali — pripravljena na mačke in druge."
- 🛠 Tehnično: "Design tokens v `src/theme`, brand `Text` mapira fontWeight na Instrument Sans reze (RN izbira po imenu družine), logotipi kot react-native-svg iz istih koordinat kot SVG."

---

## 2026-10-06 — »Šola« v aplikaciji: pohvali ob pravem trenutku (M5-R03, aplikacija)

**Kaj se je zgodilo:** Mini-igra šolanja je v aplikaciji. Otrok tapne **»Šola«** nad gumbi (oranžna pika = današnja vaja še čaka), izbere ukaz in 50 sekund gleda kužka: pokaže se »Sedi!«, nato »Kuža se usede.« — in takrat velik zelen gumb **»Pohvali«**. Po vsakem ukazu takoj prijazen odziv (»Bravo, ob pravem trenutku!«, »Prezgodaj«, »Malo prepozno«, »Super, da si počakal(a)«), na koncu napredek (»Sedi: 40 % → 43 %«) in pri 100 % »Kuža zna ukaz »Sedi«!«. Starš v podrobnostih otroka vidi »Kuža zna: sedi ✓, pridi 60 % …« in ali je bila vaja danes opravljena. Aplikacija še ni v trgovini.

**Zakaj je pomembno:** Otrok se nauči bistva pozitivne vzgoje z lastnimi prsti — in nikoli ni grajan: tudi »počakal si, ker kuža ni ubogal« je pravilen odgovor.

**Številke:** 4 ukazi · 8 ukazov v 50 s · okno za pohvalo 1,5 s · odziv po vsakem ukazu takoj · ura vaje se začne, ko telefon dobi urnik (zamik omrežja ne pokvari časa) · pohvala šteje šele 150 ms po tem, ko kuža uboga (prej ne more biti odziv) · vaja se po ponovnem zagonu aplikacije nadaljuje · 68 novih avtomatskih testov (18 zaslonskih, 50 za logiko igre in podatke).

**Kako povedati:**
- 📣 Omrežja: "»Sedi!« … kuža sede … ZDAJ! 💚 Pohvali ob pravem trenutku — nova Šola v PetPrep."
- 👩 Starši: "Vaja traja manj kot minuto, aplikacija nikoli ne graja, vi pa vidite, kaj kuža že zna."
- 🧒 Otroci: "Ko se kuža usede, hitro pritisni Pohvali! Če ne uboga — počakaj, tudi to je prav."
- 🛠 Tehnično: "Taps se merijo z monotono uro od prejema urnika, po vrnitvi iz ozadja se uskladi z wall clock; lokalni odziv uporablja isto pravilo kot strežniški scorer; finish natanko enkrat na sejo."

---

## 2026-10-06 — Kuža se uči: sedi, pridi, prostor, lulat zunaj (M5-R03, strežnik)

**Kaj se je zgodilo:** Strežnik zna šolanje psa. Otrok izbere ukaz (sedi, pridi, prostor, lulat zunaj) in začne 50-sekundno vajo: 8-krat reče ukaz, kuža včasih uboga 0,8–2,5 sekunde kasneje — in otrok mora v **1,5 sekunde** pritisniti »Pohvali«. Prezgodaj ali prepozno = nič napredka. Urnik izbere in pritiske oceni **strežnik**; spremenjena (vdrta) aplikacija bi sicer lahko poslala izmišljene popolne pritiske, a dnevna omejitev (5 min) omeji, koliko bi s tem pridobila, sumljivo enakomerne odzive strežnik zabeleži, pohvala hitreje od 150 ms po ukazu pa ne šteje. Napredek vsakega ukaza 0–100 %; **Border Collie se uči 2× hitreje** (Coren: prvi na lestvici poslušnosti), **vsak mešanček ±20 %** — enkrat izžreban in shranjen (David). Ena vaja na dan je **nova rutina v Care Score** (kot sprehod); brez vaje znanje upada. Mladiček, ki zna »lulat zunaj«, pokaže, da mora ven, in naredi manj luž; »prostor« zmanjša grizenje med menjavo zob. Šolanje dobijo samo novi psi iz aplikacije, ki ga zna prikazati; stari psi ostanejo nespremenjeni. 27 novih testov, vsa obstoječa pravila zelena.

**Zakaj je pomembno:** Šolanje je največja razlika med »imeti psa« in »skrbeti za psa« — in ga je v resničnem življenju najlažje opustiti. Igra nauči otroka bistva pozitivne vzgoje: **nagrada šteje ob pravem trenutku**. Starš dobi nov dokaz o odgovornosti: vsakodnevno vajo.

**Številke:** 4 ukazi · vaja 50 s (8 ukazov, okno za pohvalo 1,5 s) · do 5 min vaje na dan (≈ 6 vaj; viri AKC / PetMD: 5–10 min, mladiček ≤ 15 min) · Border Collie 2× · mešanček 0,8–1,2× · mešanček z eno vajo na dan obvlada ukaz v ~16 dneh, vse 4 ukaze v ~12 tednih (predlog) · −2 % na zamujen dan (predlog) · lulat zunaj 100 % → ~¾ manj luž (predlog, VCA) · nov vir S47 (VCA, veterinarska vedenjska specialistka).

**Kako povedati:**
- 📣 Omrežja: "Pohvala mora priti v pravem trenutku — tudi v PetPrep. Kuža sede, ti imaš sekundo in pol. Prezgodaj? Ni se naučil nič. 🐶🎓"
- 👩 Starši: "Otrok se nauči, kako pes res uči: kratke vaje, vsak dan, nagrada takoj. Vi vidite: 'Kuža zna: sedi ✓, pridi 60 %'." *(prikaz v aplikaciji od 6. 10. 2026 — glej vnos zgoraj)*
- 🧒 Otroci: "Ko kuža sede — hitro pritisni Pohvali! Border Collie je pameten, tvoj mešanček pa je čisto svoj."
- 💼 Investitorji: "Vsak nov sistem v igri je iz virov (Coren, AKC, VCA, ASPCA) ali označen kot naš predlog; urnik in oceno naredi strežnik; ker urnik vidi aplikacija, bi spremenjena aplikacija lahko ponaredila pritiske — tveganje omejujeta dnevni čas vaje in beleženje sumljivih vaj, sprotno razkrivanje urnika je možnost po MVP."
- 🤝 Partnerji (pasje šole): "PetPrep uči osnovno načelo pozitivne vzgoje — odlična priprava na tečaj v pasji šoli."
- 🛠 Tehnično: "Strežnik izbere urnik in oceni: start vrne urnik (cue / obey / window v ms), finish pošlje le tap offsete (urnik pozna tudi klient — ponarejene pritiske omeji dnevni budget, < 150 ms reakcije ne štejejo, enakomerne latence se logirajo); oceni ga čista funkcija, napredek je double 0–100 pod row lockom, ena aktivna seja na psa (partial unique index), TTL 60 s, idempotenten finish."

---

## 2026-10-06 — Hitrejša pot od popravka do strežnika (CI)

**Kaj se je zgodilo:** Vsaka sprememba je doslej dvakrat čakala na iste teste — enkrat v predlogu (PR) in še enkrat po združitvi v `main`, preden je šla na strežnik. Zdaj sistem prepozna, da je bila *točno ista* koda (isto git drevo) že preizkušena v predlogu, in na `main` teste preskoči. Testira se samo tisto, kar se je spremenilo: sprememba dokumentacije je preverjena v manj kot minuti in ne gre na strežnik, sprememba samo mobilne aplikacije prav tako ne. Strežniški testi (1.040) tečejo vzporedno — lokalno 186 s namesto 288 s. Pred vsako namestitvijo strežnik še vedno sam zgradi in preveri sliko, preden vklopi vzdrževalni način. Ob vsakem dvomu (neznana osnova, napaka GitHub API, drugačno drevo) se testira vse.

**Zakaj je pomembno:** Manj čakanja na vsak popravek, brez popuščanja pri varnosti — na strežnik nikoli ne gre nepreizkušena ali rdeča koda.

**Kako povedati:**
- 🛠 Tehnično: "Isti git tree = isti rezultat testov. PR shrani marker `ci-green-<suite>-<tree>`, `main` ga preveri prek GitHub API (uspešen PR run, isti repo, isti workflow) in preskoči ponovitev; path filter primerja z zadnjim zelenim `main`, ne z `event.before`, zato preklican run ne izgubi sprememb."
- 💼 Investitorji: "Majhna ekipa z AI agenti: od popravka do produkcije v nekaj minutah, z avtomatskimi varovalkami."

---
## 2026-10-06 — PetPrep dobi svojo spletno stran

**Kaj:** nova celostna grafična podoba (»Grafit in meta«, znak Radovednež) in spletna stran petprep.si v angleščini in slovenščini: domača stran, kako deluje, za starše, po posvojitvi, cenik, pogosta vprašanja, partnerji, vlagatelji, kontakt, zasebnost, pogoji in varnost otrok. Stran je pripravljena za iskalnike in AI asistente (strukturirani podatki, zemljevid strani, `llms.txt`).

**Zakaj je pomembno:** aplikacija že kaže na `petprep.si/pogoji` in `/zasebnost`; zdaj ti strani obstajata. PetPrep cilja na globalni trg — vsak nov jezik je ena datoteka z besedili.

**Kako povedati:** 📣 »PetPrep ima dom na spletu: Pripravljeni na žival. Ob njej vse življenje.« · 💼 dvojezična stran, pripravljena na lokalizacijo, ločen deploy brez vpliva na API · 👩 vse o izzivu, ceni in zasebnosti na enem mestu. *Pravna besedila čakajo pregled pravnika.*

## 2026-10-06 — Hitri popravek: aplikacija ne obupa več ob preobremenitvi

**Kaj se je zgodilo:** Na Davidovem TestFlightu (1.24.4) je bil kuža pri veterinarju. Strežnik je otrokovi aplikaciji za nekaj minut odgovoril »preveč zahtev« (429 — omejitev 60 zahtev na minuto na uporabnika), aplikacija se je zaprla, po ponovnem zagonu pa je ostala na zaslonu »Kužka ni bilo mogoče naložiti« in čas vrnitve od veterinarja pokazala v napačnem pasu (08:41 namesto 10:41). **Pravi vzrok:** prijava naprave za obvestila se je na iPhonu sama sprožala v krogu — vsak prevzem žetona je sistem iOS ponovno sporočil, aplikacija pa je napravo prijavila znova (strežnik je naštel do ~1 700 zahtev `POST /api/devices` na minuto). To je porabilo omejitev in verjetno tudi zrušilo aplikacijo. Zdaj se naprava prijavi enkrat na sejo, ponovno samo ob res novem žetonu, z zavoro in odlašanjem. Dodatno: aplikacija stanje vpraša največ ~10× na minuto, ob 429 počaka, kolikor strežnik reče, obdrži zadnje znano stanje in sama poskusi znova — brez tipke. Konec obiska pri veterinarju zdaj aplikacija ve tudi sama. Če se zaslon kužka kdaj zatakne, otrok vidi »Ups, nekaj se je zataknilo« z gumbom »Poskusi znova«, namesto da se aplikacija zapre. 35 novih testov (skupaj 950 zelenih); test ponovi zanko (stara koda: 60 002 prijav v eni minuti, nova: 1).

**Zakaj je pomembno:** Otrok ne sme ostati pred praznim zaslonom, ko je kuža bolan — takrat je skrb najbolj pomembna. In strežnik ostane miren tudi, ko bo otrok veliko.

**Kako povedati:**
- 👩 Starši: "Tudi ko je internet slab ali je strežnik zaseden, otrok vidi svojega kužka in čas, ko se vrne od veterinarja — po vašem času."
- 🛠 Tehnično: na iOS `getExpoPushTokenAsync()` vsakič znova sproži `addPushTokenListener` — poslušalec, ki ob vsakem dogodku ponovno registrira, se vrti v neskončnost. Lekcija: poslušalec žetona naj ukrepa samo ob spremembi. Plus omejevalnik zahtev na odjemalcu (žetoni, 3 + 1 na 6 s), eksponentno odlašanje pri časovnih mejah, `Retry-After`, error boundary okoli HUD-a; incident ponovljen v Jest testih z lažnimi urami.

---

## 2026-10-06 — »Pelji ven« in pregrizen copat zdaj tudi v aplikaciji (M5-R02, aplikacija)

**Kaj se je zgodilo:** Mladiček ima v aplikaciji peti gumb **»Pelji ven«**, nad gumbi pa mirno odštevanje (»Kuža bo moral ven čez ~1 h 20 min« — brez rdeče barve in alarmov). Če ga nihče ne pelje ven, nastane luža: otrok jo pobriše v znani igri čiščenja, le da so namesto madežev lužice. Pregrizen copat se pokaže ob kužku z gumbom **»Pospravi in daj igračo«** — copata otrok ne »drgne«. Brezplačni pes pokaže lužo in copat kot risbo v aplikaciji, plačljiva pasma kot AI video. Starš pri otroku vidi, do kdaj mora mladiček ven, odprte nerede z rokom, kolikokrat ga je otrok v 7 dneh peljal ven, in v časovnici »Mladiček je naredil lužo«. Stari psi in starejši strežniki ostanejo brez sprememb. 75 novih testov (skupaj 915 zelenih).

**Zakaj je pomembno:** Pravilo iz veterinarskih navodil (»1 ura na mesec starosti«) otrok zdaj občuti vsak dan — in se nauči načrtovati, ne pa panično reagirati.

**Kako povedati:**
- 🧒 Otroci: "Poglej nad gumbi — tam piše, čez koliko časa mora tvoj mladiček ven. Pritisni »Pelji ven« in ura se začne znova."
- 👩 Starši: "Vidite, do kdaj mora mladiček ven in kdo ga je peljal — brez alarmov, ki bi otroka strašili."
- 💼 Investitorji: "Brezplačni pes dobi risbe, plačljiva pasma AI videe istih trenutkov — vidna razlika brez stroška na dogodek."
- 🛠 Tehnično: stanje vedno s strežnika (optimistično + odgovor strežnika), odštevanje v strežniškem času, SVG z react-native-svg, brez novih nativnih modulov.

---

## 2026-10-06 — Mladiček mora ven, kuža grize copate (M5-R02, strežnik)

**Kaj se je zgodilo:** Kuža se zdaj vede kot pravi pes. **Mladiček zdrži približno eno uro na mesec starosti** (2 meseca → 2 uri; Ryan Veterinary Hospital Univerze v Pensilvaniji in WebMD) — otrok ga z gumbom **»Pelji ven«** odpelje ven in ura se začne znova; če pozabi, nastane **luža**. Ura teče samo, ko je otrok doma in buden (izven tihih ur): mladiček, ki gre ven ob 6:30, pri šoli 8–13 naredi lužo šele ob 13:30. **Uničevanje (»uničil copat«)**: pes, ki včeraj ni dosegel cilja sprehoda, danes nekaj zgrize (dolgčas, ASPCA / PDSA); mladiček med menjavo zob (3–6 mesecev, American Kennel Club) občasno tudi brez razloga — pogostost (zdaj ~vsak drugi dan) je naš predlog, ki ga David še potrdi. Otrok ga reši z **»Pospravi in daj igračo«**. Oboje je rutina kot kakec: 2 uri časa, sicer zamujeno, in šteje v Care Score. Plačljiva pasma dobi dva nova AI videa (luža, grizenje), ustvarjena enkrat na življenjsko obdobje, ne ob vsakem dogodku.

**Zakaj je pomembno:** To sta dve najpogostejši »presenečenji« novih lastnikov mladičkov — nočno in dnevno odvajanje ter uničene stvari. Zdaj ju otrok doživi v igri, preden se zgodita na pravi preprogi. Ker vse temelji na isti rutini čiščenja, starš vidi pošteno oceno brez novih pravil.

**Kako povedati:**
- 👩 Starši: "Mladiček v PetPrepu mora ven vsakih nekaj ur — tako kot pravi. Ko je otrok v šoli ali spi, ura stoji; noč je vaša."
- 🧒 Otroci: "Tvoj mladiček mora ven! Pritisni »Pelji ven«, preden naredi lužo. Če se dolgočasi, zgrize copat — pospravi in mu daj igračo."
- 🤝 Veterinarji / šole za pse: "Pravilo »1 ura na mesec starosti« je v igri dobesedno iz veterinarskih navodil za navajanje na čistočo."
- 💼 Investitorji: "Realizem iz virov: vsaka številka ima vir ali je označena kot predlog; plačljiva pasma dobi vidne dodatne videe po ~0,56 $ na video in obdobje."
- 🛠 Tehnično: ena tabela za vse nerede (`kind`: kakec, luža, uničevanje), ura mladička šteje samo netihe sekunde in je varna ob prestopu ure (25-urni dan 25. 10.); 26 novih testov, skupaj 1025+ zelenih.

---

## 2026-10-06 — Bolan kuža zdaj tudi izgleda bolan (tudi brezplačni)

**Kaj se je zgodilo:** David je v resničnem testu poslal svojega brezplačnega mešančka k veterinarju — a aplikacija je še vedno kazala istega veselega psa kot ves dan. Brezplačni pes ima namreč samo dva videa (miruje, spi), zato je aplikacija namesto »bolan« vzela »miruje«. Zdaj ima vsako stanje jasen nadomestek: bolan → spi → miruje, utrujen → spi → miruje. Mešanček pri veterinarju zato **spi pod temnejšo, hladno sivo plastjo**; pes s pravim videom »bolan« (plačljiva pasma) ostane pod svetlejšo plastjo. *(Čaka Davidovo potrditev.)*

**Kako to povedati**
- 👩 *"Ko kuža zboli, otrok to vidi takoj — tudi v brezplačni različici: kuža leži in počiva, zaslon potemni."*
- 🛠 *"Majhna tabela nadomestkov namesto ad-hoc pogojev: vsako stanje ve, kateri video ga najbolje nadomesti."*
## 2026-10-05 — Starš izbere kužka v aplikaciji (M5-R04, del 1)

**Kaj se je zgodilo:** Izbira kužka, ki jo je strežnik znal že zjutraj, je zdaj tudi v aplikaciji. Ko starš doda otroka in izbere *Nov pes*, se odpre zaslon **Izberi kužka**: pasma (mešanček brezplačen, Border Collie viden, a zaklenjen — del plačljivega izziva), **od kod pride** (*kupljen* pri vzreditelju / *posvojen* iz zavetišča) in **starost ob prihodu** (mladiček, mlad pes, odrasel, starejši). Ob vsaki starosti je ena poštena vrstica, kaj to pomeni za otroka — npr. mešanček mladiček: 4 obroki na dan, sprehod 2.000 korakov na dan in vsak teden več do 6.000; Border Collie mladiček prav tako začne z 2.000, a pri 12 mesecih pride do 12.000, starejši Border Collie hodi 9.000 korakov na dan. Dokler se otrok ne poveže, lahko starš izbiro še spremeni (*Spremeni kužka* — stara koda takrat preneha veljati). Izvor in starost nimata privzete izbire: starš mora prebrati in se odločiti. Otrok nato na svojem zaslonu vidi "Mladiček · 2 meseca" in kdaj postane mlad pes; starš v pregledu otroka vidi isto in koliko obrokov danes v tihih urah nahrani sam. Psi iz časa pred to spremembo ostanejo, kot so bili.

**Zakaj je pomembno:** Šele s tem zaslonom nova pravila po starosti (M5-R01) zares pridejo do družin — prej je bil vsak nov pes še "star" pes po pravilih pred M5. Opisi uporabljajo samo številke iz virov in Davidovih potrjenih odločitev; česar igra še ne simulira (nezgode v hiši, plašnost), je označeno "pride kmalu".

**Kako povedati:**
- 👩 Starši: "Preden otrok dobi kodo, izberete, kakšnega kužka bo imel — mladička s štirimi obroki na dan ali starejšega psa iz zavetišča s krajšimi sprehodi. Vidite, kaj vsaka izbira pomeni."
- 🧒 Otroci: "Tvoj kuža ima zdaj starost — vidiš, koliko je star in kdaj bo zrasel."
- 🤝 Zavetišča: "V aplikaciji je *posvojen pes iz zavetišča* enakovredna izbira — brez klišejev, z enako skrbjo."
- 🛠 Tehnično: izbira se pošlje kot celoten nabor (vse ali nič), plačljiva pasma je zaklenjena tudi na strežniku (`breed_locked`), stari psi brez profila se prikažejo nespremenjeno; vsako število v opisih test preveri proti potrjenim pravilom; 828 testov zelenih.

---

## 2026-10-05 — David potrdil pravila rasti: 2-urna okna za mladička (M5-R01b)

**Kaj se je zgodilo:** David je odgovoril na odprta vprašanja realistične simulacije. **Okna hranjenja mladička so zdaj 2-urna** (4 obroki 7–9, 11–13, 15–17, 19–21; 3 obroki 7–9, 13–15, 19–21) — 1 ura je bila za otroka prekratka. Potrjene so meje obdobij (mladiček do 9 mesecev, mlad pes do 3 let, starejši v zadnji četrtini življenjske dobe — mešanček 9 let, Border Collie 9,8), starosti ob prihodu, minute gibanja (odrasel mešanček 60 min = 6.000 korakov, mladiček 10 min na mesec starosti, starejši 75 %) in 2 obroka za starejše. **Psi, ki že igrajo, ostanejo na starih pravilih za vedno.** V bazi so vse vrednosti zdaj potrjene: iz vira ali z oznako »potrdil David 2026-10-05« — vir ostane zapisan kot dokaz, odločitev se nikoli ne predstavi kot literatura. Strežnik že zapisane vrednosti posodobi enkrat, z revizijsko sledjo, in ne povozi ničesar, kar je admin že ročno spremenil. **985 zelenih testov** (+8).

**Kako to povedati**
- 👩 *"Mladiček je lačen štirikrat na dan — a otrok ima za vsak obrok 2 uri časa. Kjer viri dajo le razpon, smo številko postavili v PetPrepu na podlagi virov."*
- 💼 *"Vsaka številka v simulaciji ima vir ali zapisano odločitev ustanovitelja — ločeno in preverljivo."*

## 2026-10-05 — Kuža raste: izvor, starost in pravila iz preverjenih virov (M5-R01, strežnik)

**Kaj se je zgodilo:** Dosedanji kuža je bil "večni mladiček brez starosti": vsak dan 2 obroka in 4.000 / 10.000 korakov — številke iz prve specifikacije, brez vira. Zdaj:
- **Starš izbere kužka** — pasmo, **izvor** (*kupljen* ali *posvojen* iz zavetišča) in **starost ob prihodu** (*mladiček* 2 meseca, *mlad pes* 9 mesecev, *odrasel* 3 leta, *starejši* 9 let; Border Collie 9,8). Mešanček je brezplačen v vseh kombinacijah. *(Strežnik; zaslon za izbiro v aplikaciji je načrt.)*
- **Kuža se stara** 1 mesec na teden in prehaja skozi življenjska obdobja (mladiček do 9 mesecev, mlad pes do 3 let, odrasel, starejši) — razponi iz smernic ameriškega veterinarskega združenja AAHA in raziskave o življenjski dobi 2024 (Border Collie 13,1 leta, mešanci 12,0); točne meje znotraj razponov so *predlog*, ki čaka potrditev.
- **Potrebe sledijo starosti:** mladiček 4 obroke na dan, od 3. meseca 3, od 6. meseca 2 (ASPCA, The Royal Kennel Club). **Cilj korakov = minute gibanja × 100 korakov**: odrasel Border Collie 12.000 ("več kot 2 uri na dan", The Royal Kennel Club), odrasel mešanček 6.000 *(predlog)*, mladiček 2 meseca 2.000 in vsak teden več *(predlog — pravilo "5 minut na mesec starosti" je med viri sporno)*.
- **Obrok med šolo ali spanjem opravi starš** — otroku se ne šteje kot zamujen; kuža je ob začetku okna samodejno nahranjen.
- **Vsaka številka ima vir** (46 virov v `docs/research/dog-data`), v bazi zapisan z ID-jem vira, zanesljivostjo in oznako *preverjeno*. Kjer vira ni (npr. točne ure obrokov, minute mešančka), je vrednost označena kot **predlog** — vidno v administraciji in je staršem ne prikazujemo kot dejstva. Vsako urejanje teh podatkov se zabeleži (kdo, kaj, prej → potem).
- **Kuža na sliki raste z njim:** ob prehodu v novo obdobje umetna inteligenca iz prejšnje fotografije naredi novo — isti pes, isti kožuh in oznake, le starejši (Nano Banana Pro Edit, ≈ 0,15 $ + videi). Stare slike ostanejo za album rasti *(album je načrt)*. Mladiček ima na sliki velike tace in puhasto dlako, starejši siv gobček; posvojen pes je prikazan zdrav in miren — brez klišejev "žalostnega psa iz zavetišča".
- **Videz po standardih:** Border Collie po FCI / AKC (npr. modre oči le pri merlih, jantarnih ni), mešanček je srednje velik pes 15–30 kg.
- **Pošteno do družin, ki že igrajo (pregled PR #37):** psi, ki so v igri že pred to spremembo, **ostanejo na dosedanjih pravilih do konca izziva** — noben otrok sredi izziva ne dobi nenadoma 4 obrokov ali drugačnega cilja korakov — in dokler aplikacija nima zaslona za izbiro kužka, tudi novi psi ostanejo na dosedanjih pravilih; že zaključeni dnevi in ocena se ne spremenijo (test to preveri bajt za bajtom). Vrednosti, ki še čakajo potrditev, so v bazi označene kot *predlog*, in če administrator vrednost izbriše, je naslednja posodobitev ne vrne.
- **Številke:** 45 novih strežniških testov + 12 ob pregledu (skupaj **977 zelenih**), med njimi prehod 4 → 3 obroke, rojstni dan čez spremembo ure, izbira kužka, samodejni obrok med šolo, preverjanje vsake vrednosti proti datoteki virov; aplikacija **788 zelenih**.

**Zakaj je pomembno**
PetPrep obljublja "objektiven dokaz, ali je otrok pripravljen na psa" — to drži le, če je simuliran pes podoben pravemu. Mladiček, ki je lačen štirikrat na dan in vsak teden potrebuje več gibanja, je drugačna odgovornost kot odrasel pes; starš lahko zdaj preizkusi točno tisto, kar namerava domov pripeljati — tudi posvojenega psa.

**Kako to povedati**
- 👩 *"Izberite psa, kot bi ga res pripeljali domov: mladička od vzreditelja ali odraslega psa iz zavetišča. Vse potrebe — koliko obrokov, koliko sprehoda — so iz veterinarskih virov, ne izmišljene."*
- 🧒 *"Tvoj kuža raste! Vsak teden je mesec starejši — in ko zraste, dobi novo sliko."*
- 💼 *"Simulacija temelji na 46 preverljivih virih; vsaka številka v bazi nosi svoj vir. To je osnova za kasnejšo Fazo 2 (asistent za pravega psa) in za partnerstva z zavetišči."*
- 🤝 *(zavetišča)* *"Družine lahko pred posvojitvijo preizkusijo skrb za odraslega psa iz zavetišča — prikazan je dostojanstveno, brez žalostnih klišejev."*
- 🛠 *"Laravel: `breed_stage_params` (ena vrednost na vrstico z virom, revizija sprememb), pravila dneva po starosti ob lokalni polnoči (DST-varno), prehod faze v ticku z zaklepom vrstice → en job → image-to-image iz shranjene slike."*

## 2026-10-05 — Kuža zdaj lahko pokliče: push obvestila (M3-02)

**Kaj se je zgodilo:** Pravila opozoril so v igri obstajala že od začetka (faza 1 pri 30 %, faza 2 pri 10 %, alarm staršem po uri na 0 %), a so ostala v aplikaciji — kdor je ni odprl, ni izvedel ničesar. Zdaj gre vsak korak tudi kot **obvestilo na telefon** (prek Expo → Apple / Google):
- **Otrok** dobi blag opomnik (»Tvoj kuža te milo gleda in kaže na posodo s hrano.«), pri 10 % pa nujnega z zvokom. Besedilo sledi temu, kar manjka — hrana, voda ali nered. Za **sprehod** dobi otrok največ **en prijazen opomnik na dan**, najprej 2 uri po koncu tihih ur (npr. ob 15:00 po šoli), brez grožnje z boleznijo.
- **Starši** (vsi v družini) dobijo alarm, ko pes več kot uro nima hrane, vode ali čistoče: »Tvoj otrok danes ni poskrbel za psa.« O bolezni in odhodu v zavetišče izvedo starši in otrok.
- **Tihe ure veljajo tudi za obvestila:** med šolo in spanjem telefon molči; novica o bolezni ali zavetišču počaka do jutra (*pravilo čaka Davidovo potrditev*). Starš v »Nadzoru« vidi, ali so obvestila vklopljena. Isto obvestilo za istega psa največ enkrat na 30 minut.
- **Brez imen:** obvestilo nosi samo vrsto dogodka in številko psa; naslov je vedno »PetPrep«. Hranimo le žeton naprave, iOS/Android in različico aplikacije.
- Aplikacija vpraša za dovoljenje **ob pravem trenutku** — otroka takoj po podpisu pogodbe, starša po dodanem otroku — in najprej s slovensko razlago. Tap na obvestilo odpre kužka (otrok) oziroma podrobnosti otroka (starš).
- **Številke:** 49 novih strežniških testov (skupaj **910 zelenih**), 53 novih testov v aplikaciji (skupaj **788 zelenih**). Na telefonih deluje z naslednjo novo gradnjo aplikacije *(načrt: preizkus na iPhonu in Androidu)*.

**Zakaj je pomembno**
Simulacija psa, ki »nima glasu«, ne uči odgovornosti — pravi pes zacvili, ko je lačen. Obvestila so most med igro in vsakdanom otroka; tihe ure poskrbijo, da PetPrep ne moti šole in spanja.

**Kako to povedati**
- 🧒 *"Tvoj kuža te zdaj lahko pokliče, ko je lačen ali bi rad šel ven — ampak nikoli med šolo ali ponoči."*
- 👩 *"Če otrok pozabi, najprej opomnimo otroka. Šele ko kuža več kot uro ostane brez hrane ali vode, pokličemo vas. V obvestilih ni imen otrok."*
- 💼 *"Push zanka (opomnik → nujno → alarm staršem) zapira krog vedenjske spremembe; vse po pravilih iz specifikacije, s spoštovanjem tihih ur in brez osebnih podatkov pri tretjih straneh."*
- 🛠 *"Laravel: eskalacija v transakciji z zaklepom vrstice zapiše odločitev (dedupe, tihe ure) in po commitu pošlje job; Expo Push API v kosih po 100, ticketi unikatni na (obvestilo, napravo) — ponovni poskus nikoli ne pošlje dvakrat; DeviceNotRegistered iz ticketov in potrdil izklopi napravo."*

## 2026-10-05 — Album »Moj kuža«: otrok vidi vse posnetke svojega psa

**Kaj se je zgodilo:** David je kot otrok na glavnem zaslonu videl le en video v zanki — želel je videti vse. Zdaj ima otrok v glavi zaslona gumb za **album »Moj kuža«**: fotografija psa in ploščica za vsak njegov video (*Miruje, Spi, Utrujen, Lačen, Bolan, Se igra* — toliko, kolikor jih ima ta pes). Tap odpre posnetek čez cel zaslon (v zanki, brez zvoka, z gumbom za zvok); s puščicami ali potegom gre na naslednjega. Posnetki, ki se še pripravljajo, so sivi »Še ni posnetka«; posnetkov, ki jih pes nima (npr. dodatna stanja plačljive pasme), album ne kaže — nič otroka ne vabi k nakupu. Hkrati teče le en video (glavni zaslon se ustavi), zato album ne prazni baterije in ne porablja dvojnih podatkov. Isti album lahko odpre tudi starš iz podrobnosti otroka.
- **Številke:** testi v aplikaciji skupaj **721 zelenih**; merilniki na zaslonu preverjeni za vsako višino zaslona od 150 do 1000 točk — nikoli več pod gumbi.

**Kako to povedati**
- 🧒 *"Poglej, kaj vse zna tvoj kuža! Odpri album in ga glej, kako spi, se igra ali je lačen."*
- 👩 *"Otrok vidi vse posnetke svojega kužka — brez oglasov in brez vabljenja k nakupom v otroškem delu."*

## 2026-10-05 — Popravki s prvega TestFlighta: sprehod, merilniki, povezava v živo

**Kaj se je zgodilo:** David je na iPhonu (TestFlight) našel tri napake; vse tri so popravljene na veji `fix/mobile-unstyled-overlays`:
- **Okno »Sprehod« je bilo brez oblike** (črno besedilo levo zgoraj čez igro). Vzrok: knjižnica za sloge (NativeWind) se v produkcijski gradnji ni ujela z orodjem, ki ga Expo doda samodejno. Uporabljale so jo le 4 datoteke → prepisane v standardne sloge React Native, knjižnica odstranjena (≈ 440 vrstic manj v `yarn.lock`), test pa prepreči, da bi se vrnila.
- **Četrti merilnik (Čistoča) se je skrival pod gumbi.** Merilniki se zdaj prilagodijo velikosti zaslona (od iPhona SE do Pro Maxa) in izrezu/otoku zgoraj; »ENERGIJA« se ne lomi več v dve vrstici.
- **Rdeč »BREZ POVEZAVE«, čeprav je vse delovalo.** Našli smo dve napaki v povezavi v živo (knjižnica pusher-js na telefonu izvaža drugače kot v brskalniku; nastavitev prenosov je izklopila edino pot, ki jo uporablja). Telefon se zdaj lahko poveže v živo; kadar povezave v živo ni, otrok vidi le majhno sivo ikono osveževanja namesto rdečega opozorila.
- **Številke:** 59 novih testov v aplikaciji (skupaj **698 zelenih**), merilniki preverjeni na 6 velikostih zaslona.

**Zakaj je pomembno**
Prvi pravi test na telefonu je pokazal, česar testi na računalniku niso: razliko med razvojno in produkcijsko gradnjo. Zdaj imamo teste, ki preverijo pravo knjižnico za telefon in velikosti pravih zaslonov.

**Kako to povedati**
- 🛠 *"Expo SDK 57 doda Babel plugin za worklets samodejno — z NativeWindovim jsxImportSource se v release gradnji className tiho izgubi. Mi smo NativeWind odstranili (4 datoteke), pusher-js RN build pa izvaža `{ Pusher }` brez default exporta, in `enabledTransports: ['wss']` z `forceTLS` izklopi vse prenose."*
- 👩 *"Otrok ne vidi več strašljivih rdečih opozoril — kuža se osvežuje tudi, ko povezava v živo za hip pade."*

## 2026-10-05 — Starši lahko izbrišejo račun in izvozijo vse podatke (M2-08)

**Kaj se je zgodilo:** V aplikaciji za starše je v zavihku **»Nadzor«** nov razdelek **»Račun«**:
- **»Izvozi moje podatke«** — ena datoteka JSON z vsem, kar PetPrep hrani o družini: starši, vzdevki in letnice otrok, psi z vso zgodovino (hranjenje, voda, čiščenje, koraki, sprehodi, rutine, bolezni, premori), pogodbe z otrokovim podpisom, ocene (Care Score, semafor) in povezave do slik in videov kužka. Brez gesel, kod PIN in kod povabil. Odpre se sistemsko okno za deljenje (pošljete si po e-pošti, shranite v datoteke …).
- **»Izbriši račun«** — aplikacija najprej pove, kaj se bo zgodilo: če ste **edini starš, gre celotna družina** (otroci, psi, slike, videi, pogodbe, dnevnik); če je v družini še drug starš, gre samo vaš račun. Potrdite z geslom in besedo **IZBRIŠI**, nato vas aplikacija odjavi.
- Pri vsakem otroku **»Izbriši profil«** — pes, za katerega je skrbel sam, gre z njim; **skupni pes ostane** bratu ali sestri, otrokova pretekla skrb pa ostane v dnevniku brez imena.
- Izbris je takojšen in nepovraten (brez čakalne dobe — *Claudova izbira, čaka Davida*). Vse se izbriše v enem koraku v bazi; slike in videi se z diska pobrišejo takoj zatem. Strošek AI ostane v knjigovodstvu, a brez povezave na psa. Zapis v dnevnik strežnika ne vsebuje imen ali e-pošte — samo številko družine in koliko je bilo izbrisano.
- Administracija (Filament) ima dejanje **»Delete family«** z istimi pravili; navadno brisanje uporabnikov je odstranjeno, ker bi pustilo datoteke in obšlo pravila.
- **Med delom najden in popravljen hrošč:** brisanje psa, ki je že imel AI sliko s stroškom, je v bazi padlo (dve »nastavi na prazno« pravili v istem koraku). Brez popravka izbris računa ne bi uspel za nobenega psa s sliko.
- **Številke:** 47 novih testov na strežniku (skupaj **861 zelenih**), 29 novih v aplikaciji (skupaj **555 zelenih**). Zavore: 5 napačnih gesel na 15 min (ločeno za račun in otroka), 3 izvozi na uro.
- **Po pregledu kode (PR #29):** izbris brata ali sestre **ne spremeni pretekle ocene** otroka, ki ostane — sistem si zapomni, da je izbrisani otrok skrbel (brez imena ali drugih podatkov), zato pošten delež ostane enak (preizkus: otroka, ki sta skrbela izmenično, imata 100; po izbrisu enega ima drugi še vedno 100, ne 50). Če po pošiljanju zmanjka povezave, aplikacija ne trdi več, da se ni nič izbrisalo, ampak pošteno pove, da izid ni znan. Zavora šteje samo napačna gesla.
- *Načrt:* potrditveno e-sporočilo o izbrisu (ko bo ponudnik e-pošte), izvoz kot datoteka namesto besedila, asinhroni izvoz za zelo velike družine.

**Zakaj je pomembno**
Apple aplikacije brez izbrisa računa v aplikaciji ne sprejme v App Store, GDPR pa staršem zagotavlja dostop do podatkov in njihov izbris. Pri aplikaciji za otroke je to temelj zaupanja: starš lahko kadarkoli vzame vse s sabo ali vse pobriše.

**Kako to povedati**
- 👩 *"Vaši podatki so vaši: z enim dotikom jih izvozite, z dvema izbrišete — celotno družino ali samo enega otroka. Brez klicev na podporo."*
- 💼 *"Skladnost z App Store (in-app account deletion) in GDPR čl. 15/17/20 pred beto: izvoz in izbris sta samopostrežna, revizijska sled brez PII."*
- 🛠 *"Laravel: izbris družine v eni transakciji z vrstnim redom zaklepov (starš → otroci → družina → psi), datoteke v queued jobu po commitu, idempotentno; pazili smo na zastarele kaskadne tuje ključe in na PostgreSQL past z dvema ON DELETE SET NULL v isti vrstici."*
## 2026-10-05 — Bolan kuža je siv, a živ; in vedno vemo, katero različico testiramo

**Kaj se je zgodilo:** Po pregledu kode (PR #28) sta dve spremembi vidni na zaslonu:
- **Pri veterinarju** otrok ne vidi več črnega zaslona: kuža je viden skozi **prosojno sivo plast** in se v videu (če ga ima) težko diha in leži — točno tako, kot pravijo pravila igre (»zaslon sivo, video težkega dihanja«). Enako, ko starš ustavi igro: kuža spi pod sivo plastjo. Besedilo (npr. »do 18:30«) ostane berljivo. Ob game overu ostane temen zaslon.
- **Oznaka različice:** na začetnem zaslonu in v starševskem »Nadzor → O aplikaciji« je majhna siva oznaka, npr. `v1.10.2 · 23cd58a` — različica in koda, iz katere je aplikacija zgrajena.
- Popravljen redek primer, ko je kuža med hitrim preklopom stanj za trenutek izginil; videi se zdaj shranjujejo v predpomnilnik telefona. **599 zelenih testov** (dvakrat zapored).

**Zakaj je pomembno**
Bolezen mora biti vidna in čutna, ne le napis — otrok vidi, da kužku ni dobro. Oznaka različice pa pri testiranju prihrani ugibanje, kateri popravek je že na telefonu.

**Kako to povedati**
- 🧒 *"Ko je kuža pri veterinarju, ga vidiš sivega in utrujenega. Počakaj, da se vrne zdrav!"*
- 👩 *"Ko je kuža bolan, otrok to vidi na lastne oči — brez strašljivih slik, le umirjen siv prikaz."*
- 🛠 *"Prosojen zaklep čez predvajani video; build identity iz EAS_BUILD_GIT_COMMIT_HASH v app.config.ts → expo-constants."*

## 2026-10-05 — Kuža v aplikaciji oživi: AI videi na glavnem zaslonu

**Kaj se je zgodilo:** Videi, ki jih umetna inteligenca naredi za vsakega psa ob rojstvu, so zdaj **na otrokovem glavnem zaslonu**. Namesto risbe otrok vidi svojega, edinstvenega kužka v 5-sekundnem videu brez zvoka, ki se neprekinjeno ponavlja — in video ustreza stanju igre:
- miruje, ponoči in med tihimi urami **spi**, ko starš ustavi igro, kuža spi; pes plačljive pasme (vseh 6 videov) je tudi lačen ob prazni skledi, utrujen, igriv in pri veterinarju **bolan**; po game overu ostane samo slika;
- ko se stanje spremeni, star video teče, dokler novi ni pripravljen, nato se **mehko zamenjata** (0,3 s) — brez črnega zaslona;
- če pes video za neko stanje nima (brezplačni mešanček ima 2 videa), se pokaže video "miruje", nato slika, nato risba — otrok **nikoli ne vidi napake**; dokler se kuža šele ustvarja, piše "Kuža se pripravlja…";
- **varčno:** video se ustavi, ko aplikacija ni odprta, pod zaklepom in med sprehodom, ne prižiga zaslona, naenkrat teče en sam predvajalnik; povezava na video se na 30 min osveži, a predvajanje se zaradi tega ne začne znova; če povezava poteče, aplikacija enkrat pridobi novo;
- **starši** vidijo sliko kužka na kartici otroka in njegov video "miruje" v podrobnostih.
- **Številke:** 57 novih testov, skupaj **583 zelenih** testov v mobilni aplikaciji (dvakrat zapored), TypeScript brez napak. *Načrt:* preizkus na pravih telefonih (iPhone, Android) pred zaprto beto.

**Zakaj je pomembno**
To je trenutek, ko PetPrep postane "moj pes": otrok vidi živega psa, ki je samo njegov, in takoj opazi, kdaj je lačen ali zaspan — brez branja številk.

**Kako to povedati**
- 🧒 *"Tvoj kuža je živ! Mirno sedi, ponoči pa spi."*
- 👩 *"Otrok vidi, kako se kuža počuti — brez zvoka, brez praznjenja baterije, video se ustavi, ko aplikacija ni odprta."*
- 💼 *"Edinstven AI pes v videu za vsako stanje igre — en sam predvajalnik, brez dodatnega generiranja na napravi."*
- 🛠 *"expo-video (SDK 57) s plastmi: nova plast ostane skrita do onFirstFrameRender, nato crossfade; predvajalnik je vezan na identiteto datoteke (pot + hash), ne na podpisan URL, zato bucketed signed URLs ne zaženejo predvajanja znova."*

## 2026-10-05 — Administracija hitrejša, videi ne zavirajo več aplikacije (produkcijski strežnik PHP)

**Kaj se je zgodilo:** Produkcija je do zdaj tekla na **razvojnem** strežniku PHP (`php artisan serve`, 4 delavci, brez predpomnilnika prevedene kode). Zato je bila administracija (Filament) počasna, vsak prenos videa psa pa je za ves čas prenosa zasedel enega od štirih delavcev. Pripravljen je pravi produkcijski način (velja ob naslednjem deployu, ko se veja združi):
- **PHP-FPM + OPcache** v lastni produkcijski sliki: koda in knjižnice so v sliki, prevedena koda ostane v pomnilniku, do 12 delavcev. Predpomnilniki Laravela (nastavitve, poti, pogledi, Filament) se zgradijo ob vsakem zagonu.
- **Caddy sam streže** statične datoteke administracije (z dolgim predpomnjenjem) in **videe ter slike psov**: PHP samo preveri, ali je povezava podpisana in ali jo sme gledati ta uporabnik, datoteko pa pošlje Caddy (tudi po delih za iPhone).
- **Varnejši deploy:** nova slika se zgradi in preizkusi, **preden** gre aplikacija v vzdrževalni način — če gradnja ne uspe, uporabniki ničesar ne opazijo. Ob napaki pred migracijami se samodejno vrne prejšnja različica (koda in slika).
- Odpravljen star dolg: knjižnice (`vendor`) se zdaj res namestijo ob vsakem deployu (prej je bila na strežniku ročno nameščena kopija).
- **Številke (lokalni preizkus):** med 4 hkratnimi prenosi 10 MB videa je odziv API-ja trajal **4,4 s** na starem strežniku in **0,01–0,02 s** na novem. Strežnik: **814 zelenih testov**, test deploya **189 preverjanj**, 30 preverjanj celotne poti Caddy → PHP-FPM.
- *Načrt:* omejitev hkratnih povezav na napravo; Object Storage + CDN, ko bo uporabnikov več (SCALING.md).

**Zakaj je pomembno**
Pred zaprto beto mora strežnik zdržati, da več otrok hkrati gleda svojega psa, ne da bi se aplikacija za starše ustavila. In administracija mora biti dovolj hitra za vsakodnevno delo.

**Kako to povedati**
- 👩 *"Video vašega kužka se naloži takoj, aplikacija pa ostane odzivna, tudi ko si ga ogleduje več otrok hkrati."*
- 💼 *"Infrastruktura za beto: produkcijski PHP runtime in strežba medijev brez dodatnih stroškov (brez CDN), z jasno potjo do Object Storage + CDN ob rasti."*
- 🛠 *"Laravel na PHP-FPM + OPcache (validate_timestamps=0) v multi-stage Docker sliki, Caddy php_fastcgi + handle_response na X-Accel-Redirect za podpisane videe, gradnja in smoke test slike pred maintenance mode, samodejni rollback slike."*

## 2026-10-05 — Starši se lahko sami registrirajo

**Kaj se je zgodilo:** Do zdaj je račun za starša lahko ustvaril samo razvijalec. Zdaj ga starš ustvari sam v aplikaciji: **"Sem starš" → "Nimate računa? Registracija"** → ime, e-pošta, geslo (dvakrat, s prikazom/skritjem) in kljukica **"Strinjam se s pogoji uporabe in politiko zasebnosti"**. Takoj zatem je prijavljen in vidi prazno nadzorno ploščo z gumbom **"Dodaj otroka"**.
- Ob registraciji nastane **družina v časovnem pasu telefona** — po njem tečejo tihe ure, polnoč in okna hranjenja.
- Geslo: **vsaj 10 znakov, velike in male črke ter številka**; hranimo ga samo zgoščenega. Čas strinjanja s pogoji se shrani.
- Zaščita pred zlorabo: največ **5 registracij na minuto in 20 na uro** z enega naslova IP; e-pošta se primerja ne glede na velike/male črke.
- Registracija ustvari **samo starševski račun** — otroški račun (žeton "otrok") na ta način ni mogoč; otrok se še vedno prijavi samo s PIN-om.
- **Številke:** 19 novih testov na strežniku (skupaj **777 zelenih**), 26 novih v aplikaciji (skupaj **520 zelenih**).
- *Načrt:* potrditev e-pošte in pozabljeno geslo (M2-10b), prijava z Apple / Google (M2-10c). **Pogoji uporabe in politika zasebnosti morata biti napisana pred beto** (povezavi sta zdaj le mesti).

**Zakaj je pomembno**
Brez tega ni bete: vsaka družina mora sama priti do računa. To je prvi korak lijaka "naloži → registriraj → dodaj otroka → pes se rodi".

**Kako to povedati**
- 👩 *"Račun ustvarite v pol minute: ime, e-pošta, geslo. O otroku ne vprašamo ničesar razen vzdevka — in to šele, ko ga dodate."*
- 💼 *"Samopostrežna registracija staršev je v aplikaciji — prvi korak aktivacijskega lijaka; Apple/Google prijava sledi."*
- 🛠 *"Laravel FormRequest + servis v eni transakciji (uporabnik + družina + Sanctum žeton z eno sposobnostjo), Password::defaults brez zunanjih klicev, per-IP throttle (IPv6 /64), e-pošta lower-case, Expo zaslon z validacijo, ki zrcali strežnik."*

## 2026-10-05 — Kuža ob rojstvu dobi fotografijo in svoje videe (shranjene pri nas)

**Kaj se je zgodilo:** David je v AI laboratoriju izbral modela: **Nano Banana Pro** za fotografijo psa in **Kling 3.0 Pro** za videe. Strežnik zdaj ob rojstvu sam naredi celoten paket (v aplikaciji se predvajanje doda v naslednjem koraku):
- **Fotografija** po "DNK" psa (pasma + izžrebane lastnosti), pokončna 9:16.
- Ko otrok podpiše pogodbo (rojstvo), iz te fotografije nastanejo **kratki 5-sekundni videi brez zvoka**, v katerih je vedno **isti pes** — mirna kamera, subtilno, realistično gibanje, brez ljudi in besedila. Brezplačni mešanček dobi **2 videa** (miruje, spi), plačljiva pasma (izziv) **vseh 6** (miruje, spi, utrujen, lačen, bolan, igriv). *(Razdelitev je Claudov predlog in čaka Davidovo potrditev.)*
- **Vse se shrani na naš strežnik v EU**, preden ga otrok vidi: strežnik datoteko prenese samo z naslovov fal.ai, preveri velikost (do 25 MB slika, 60 MB video) in da je res slika / video. Aplikacija dobi samo **naše povezave, ki veljajo 60–90 minut** — nikoli povezav na zunanjo storitev.
- **Strošek na psa (ocena po ceniku fal):** ≈ **1,27 $** za mešančka (0,15 $ slika + 2 × 0,56 $ video), ≈ **3,51 $** za plačljivo pasmo. Še vedno velja dnevna (5 $) in mesečna (50 $) meja — če je dosežena, kuža živi naprej brez novega videa, sistem pa naslednji dan nadaljuje. Psi, rojeni prej, dobijo medije samo, ko jih administrator ročno sproži (z ogledom stroška vnaprej).
- Administrator vidi za vsakega psa sliko, videe, ceno in morebitno napako ter lahko posamezen video ali sliko naredi znova.
- **Številke:** 47 novih avtomatskih testov, strežnik skupaj **749 zelenih**; mobilna aplikacija 494 zelenih.

**Zakaj je pomembno**
Kuža ni več ikona — je *tvoj* pes, ki diha, spi in se igra, vedno isti. Hkrati je strošek predvidljiv: videi se naredijo enkrat ob rojstvu, potem jih aplikacija samo predvaja (brez novega plačila za vsak ogled), in vsi mediji so pod našim nadzorom.

**Kako to povedati**
- 🧒 *"Tvoj kuža ima svojo fotografijo in videe — vidiš ga, kako mirno sedi in kako spi."*
- 👩 *"Slike in videe ustvari umetna inteligenca brez kakršnihkoli podatkov o vašem otroku in jih hranimo na strežniku v EU. Povezave do njih veljajo le kratek čas in jih dobi samo vaša družina."*
- 💼 *"Izbrana najboljša realistična modela; strošek medijev ≈ 1,27 $ na brezplačnega in ≈ 3,51 $ na plačljivega psa, enkratno ob rojstvu, z dnevno/mesečno mejo — brez stroška na ogled."*
- 🛠 *"Pipeline: slika → prenos na lasten disk → videi po stanjih prek fal queue + podpisan webhook → prenos → podpisani, časovno omejeni URL-ji z Range podporo za iOS. Vsak korak idempotenten (atomski 'claim' reže), proračun preverjen pred vsakim klicem."*
- Videi se naredijo šele ob rojstvu (podpis pogodbe), zato pes, ki se nikoli ne rodi, stane samo sliko.
- Opomba: Kling 3.0 Pro nima nastavitve ločljivosti (video sledi sliki 9:16 v izvorni ločljivosti); predvajanje v aplikaciji je *načrt* (naslednja mobilna naloga).

## 2026-10-04 — Vsak kuža je unikaten + AI laboratorij z omejitvijo stroškov

**Kaj se je zgodilo:** pripravili smo temelje za AI slike in videe psov (strežnik in administracija; v aplikaciji se ne spremeni nič, dokler David ne izbere modelov).
- **Unikaten videz.** Do zdaj so bili vsi mešančki skoraj enaki (3 različice). Zdaj vsak nov pes ob rojstvu "izžreba" svojo kombinacijo lastnosti: velikost, postava, dolžina in barva dlake, vzorec, lise, ušesa, oči, rep. Pri mešančku je možnih **več kot 300.000 kombinacij**, pri border collieju 4.680 (pasma ima manj dovoljenih različic; seznam je osnutek). Isti pes je vedno isti (žreb je ponovljiv), v isti družini pa dva psa iste pasme nikoli nista enaka.
- **Opis za AI = pasma + lastnosti + slog fotografije** (fotorealistično, dnevna svetloba, cel pes, preprosto domače ozadje, brez ljudi in besedila). Brez imen otrok ali katerihkoli osebnih podatkov.
- **AI laboratorij** (samo za administratorja): izbereš pasmo, 1–4 pse in več modelov hkrati — isti pes se izriše z vsakim modelom, slike so ena ob drugi s ceno in časom. Iz izbrane slike lahko narediš video stanja (spi, se igra, je lačen …) z več video modeli.
- **Modeli in cene (fal.ai, 4. 10. 2026):** slika od **0,006 $** (FLUX.1 schnell, sedanji) do **0,15 $** (Nano Banana Pro); kratek video (4–5 s) brez zvoka od **0,12 $** (Veo 3.1 Lite, 4 s) do **0,56 $** (Kling 3 Pro). Celoten paket ob rojstvu (slika + 6 videov) bi stal približno **0,73 $ do 3,51 $** na psa, odvisno od izbire (ocena po ceniku).
- **Varovalka stroškov:** vsak klic AI se najprej zapiše z ocenjeno ceno; ko bi presegel dnevno (5 $) ali mesečno (50 $) mejo, se ne izvede. Če je račun pri fal.ai prazen, sistem to prepozna in opozori v administraciji. Igra v obeh primerih teče naprej — kuža je le brez nove slike. Laboratorij ima svoj, ločen proračun (3 $ na dan), zato preizkušanje modelov nikoli ne vzame denarja za slike novih psov; slike, ustavljene zaradi meje, sistem naslednji dan poskusi znova.
- **Številke:** 47 novih avtomatskih testov, skupaj **684 zelenih** na strežniku.

**Zakaj je pomembno**
Pravi psi iste pasme si niso enaki — tudi virtualni ne smejo biti. Otrok mora čutiti, da je *njegov* kuža. Hkrati AI stane: brez meje porabe bi ena napaka lahko čez noč porabila stotine evrov. Zdaj je strošek viden, omejen in izmerjen pred izbiro modela.

**Kako to povedati**
- 🧒 *"Tvoj kuža je edini na svetu, ki je točno tak."*
- 👩 *"Vsak virtualni pes je drugačen, kot v resnici. Slike ustvari umetna inteligenca brez kakršnihkoli podatkov o vašem otroku."*
- 💼 Strošek AI na psa izmerjen pred lansiranjem (≈0,73–3,51 $ za osnovni paket), z vgrajeno dnevno/mesečno mejo; dodatni mediji bodo plačljivi z žetoni (*načrt*, M4-09) — AI strošek se pokrije sam.
- 🛠 *"Preden smo izbrali AI model, smo zgradili laboratorij: isti pes, štirje modeli, ena ob drugi, s ceno na sliko. Odločitev na podlagi podatkov, ne hypa."*
- Opomba: opisi videza pasem so še osnutek in bodo zamenjani s podatki iz uradnih standardov pasem (FCI/AKC, M1-19) — ne predstavljati kot uradne.

## 2026-10-04 — Starš vidi objektivno oceno: nova nadzorna plošča na pravih podatkih

**Kaj se je zgodilo:** ocena, ki jo je strežnik začel računati isti dan, je zdaj na zaslonu staršev — demo podatkov (izmišljena časovnica in tedenski graf) ni več. Nadzorna plošča je nova, **svetla** (kot bančna ali fitnes aplikacija) in ima za **vsakega otroka svojo kartico**: semafor z razlogom z besedami (*"Danes so zamujene že 3 rutine."*, *"Kuža je danes zbolel in je pri veterinarju."*), **Care Score** z velikim številom in *"31 od 36 rutin"* (bolezen pokaže odbitek −10), *"Teden 2 od 12"*, današnje rutine (opravljeno / še odprto / zamujeno) in **katera rutina je bila zamujena in kdaj** — *"Hrana · okno 07:00–09:00"*, *"Čiščenje · rok 14:30"* — po času družine, zadnjih 7 dni kot stolpci in stanje psa (4 vrednosti, "ustavljeno", "pri veterinarju", "čaka na podpis pogodbe"). Dokler ni še nobene rutine, piše pošteno *"Še ni dovolj podatkov"*. Tap na **"Podrobnosti"** odpre poročilo za **7 dni, 30 dni ali celih 12 tednov**: ocena obdobja, hrana / voda / čiščenje / sprehod posebej, vsak dan s koraki proti cilju (*"4.210 / 4.000 korakov"*), zamujene rutine, bolezni in časovnica z vzdevkom otroka, ki je kaj naredil (*"Luka nahranil(a) kužka · 07:15"*). V zavihku **Nadzor**: hard stop **za vsakega psa posebej** s potrditvijo, tihe ure, otroci in naprave ter **"Povabi drugega starša"** — 8-mestna koda (*"K7QM 2XPA, velja do 5. 10. ob 14:30"*) se pošlje prek telefona (SMS, WhatsApp …), drugi starš jo vnese pri sebi. Vse se posodablja **v živo** (vsak pes ima svoj zasebni kanal); če povezava pade, se pregled osveži vsakih 30 sekund. Avtomatski testi aplikacije: s 425 na **473 zelenih** (+48; 16 starih testov, ki so preverjali lastno kopijo starega semaforja, je zamenjal en pravi test), med njimi test, ki pade, če bi se v kodo vrnil kakršen koli demo podatek. **Zakaj je pomembno:** do zdaj je starš videl lepo, a izmišljeno sliko. Zdaj vidi številko, ki jo je zaslužil otrok — in točno, kaj je zamudil. To je obljuba PetPrep v izdelku: *objektiven dokaz*, ne občutek. **Kako povedati:** 👩 *"Odprete aplikacijo in v treh sekundah veste: zelena — vse v redu. Rumena — piše, kaj je bilo zamujeno in kdaj. Ne rabite spraševati 'si nahranil kužka?'."* · 👩 *(dva otroka)* *"Vsak otrok ima svojo kartico in svojo oceno. Takoj vidite, kdo skrbi in kdo se skriva."* · 👩👨 *"Povabite partnerja s kodo — oba vidita isto in oba lahko ustavita igro."* · 🧒 *"Mami in ati vidita, kaj si naredil za kužka — tudi to, kar si naredil dobro."* · 💼 *"Care Score je zdaj viden v izdelku: dnevna, tedenska in 12-tedenska ocena na otroka — merljiv rezultat programa."* · 🛠 *"TanStack Query kot edini vir stanja, kanal Reverb na psa s popravkom predpomnilnika + ponovno nalaganje izračunanih delov, 30 s polling brez povezave, neskončna paginacija časovnice, strogi TS brez `any` čez ohlapno generirano shemo."* (Preizkus na pravih napravah še čaka.)

## 2026-10-04 — Objektivna ocena: Care Score in semafor iz tega, kar je otrok res naredil

**Kaj se je zgodilo:** David je določil pravila ocenjevanja, strežnik jih zdaj računa (zasloni v aplikaciji *kmalu*). Vsak dan po času družine ima kuža **rutine**: vsako okno hranjenja (mešanček 2), 3 dolivanja vode, vsak "kakec" (počistiti v **2 urah, šteto samo izven tihih ur** — nered ob 7:30 pred šolo ima rok do 14:30) in dnevni sprehod. Rutina je opravljena ali zamujena — nič vmes. Kar se zgodi med hard stopom, pri veterinarju ali pred rojstvom, se otroku ne šteje; okno hranjenja, ki je v celoti v tihih urah, tudi ne. **Care Score** = opravljene / pričakovane rutine × 100, minus 10 za vsako bolezen (0–100). **Semafor** za vsakega otroka in psa: rdeča (pes odvzet, alarm "0 % več kot uro" ali danes zbolel), rumena (danes zamujene več kot 2 rutini), sicer zelena. Pri **skupnem psu** "pošten delež": vsak od dveh otrok nosi polovico rutin, šteje pa samo to, kar je naredil sam — če eden naredi vse, ima 100, drugi 0. Starš vidi za vsakega otroka še današnje zamujene rutine z uro, zadnjih 7 dni, "teden N od 12" in podrobno poročilo za 7, 30 ali 84 dni. Zaključeni dnevi se zapišejo in se ne spreminjajo več (sprememba tihih ur ne popravi preteklih ocen). **38 novih avtomatskih testov** (tudi dan prestopa ure 25. 10. s 25 urami), strežnik skupaj **621 zelenih**; nadzorna plošča za družino z 2 psoma porabi enako število poizvedb (41) za 7 ali 84 dni zgodovine. **Zakaj je pomembno:** to je jedro obljube PetPrep — *objektiven dokaz* pripravljenosti. Ocena ne temelji na občutku staršev ali na tem, koliko krat je otrok pritisnil gumb, ampak na tem, ali je bila vsaka obveznost opravljena pravočasno. **Kako povedati:** 👩 *"Ne rabite ugibati. Vsak dan vidite, ali je otrok nahranil kužka v oknu, dolil vodo, počistil v dveh urah in šel na sprehod. Šola in spanje se ne štejeta proti njemu. Na koncu dobite eno številko od 0 do 100."* · 👩 *(dva otroka)* *"Vsak otrok ima svojo oceno. Priden ne nosi lenega — in len se ne more skriti za pridnim."* · 🧒 *"Vsaka skrb, ki jo opraviš pravočasno, ti prinese točke. Če kuža zboli, izgubiš 10."* · 💼 *"Care Score je merljiv, preverljiv rezultat 12-tedenskega programa — osnova za certifikat, garancijo in partnerje (zavetišča, vzreditelji)."* · 🤝 *(zavetišča)* *"Otrok s certifikatom ima zapis 12 tednov dejanske skrbi, ne samo obljubo."* · 🛠 *"Routine ledger izpeljan iz obstoječih dogodkov, materializiran ob zaključku dneva po času družine (idempotentno, DST-safe), danes sproti z isto kodo; pošten delež 1/n po skrbnikih."*

## 2026-10-04 — Gumbi zares delujejo: hrana, voda, čiščenje in koraki gredo na strežnik

**Kaj se je zgodilo:** do danes je gumb "Hrani" v otroški aplikaciji samo na zaslonu prištel 20 % — nič se ni shranilo in pravila (okna hranjenja, voda 3× na dan) so veljala le na strežniku. Zdaj vse štiri skrbi tečejo prek strežnika: **hrana, voda in čiščenje** se pokažejo takoj, nato aplikacija vedno prevzame odgovor strežnika. Če ni čas za hrano, je gumb zasenčen in pod njim piše **"ob 17:00"** (po času družine, tudi ob prestopu ure); če otrok vseeno poskusi, dobi prijazno sporočilo, npr. *"Kuža bo lačen spet ob 17:00."*, *"Posoda je še polna. Novo vodo lahko daš ob 15:30."* ali *"Najprej pospravi za kužkom!"*. **Koraki** se pošiljajo sami — ob odprtju aplikacije, ob vrnitvi vanjo in vsakih 5 minut (iPhone pošlje vse današnje korake, Android jih šteje, ko je aplikacija odprta). **Zaklenjen zaslon** zdaj pride s strežnika: ko starš pritisne hard stop, se otrokov zaslon v živo zaklene ("Starš je ustavil igro") in se odklene, ko ga izklopi; ko je kuža bolan, piše *"Kuža je pri veterinarju do 18:30"*. Če povezava v živo pade, aplikacija stanje osveži vsakih 10 sekund. Avtomatski testi aplikacije: z 276 na **389 zelenih** (+113). **Zakaj je pomembno:** to je prvič, da otrokova skrb v aplikaciji res šteje — strežnik je edini vir resnice, zato ocena, opozorila in certifikat lahko temeljijo na tem, kar je otrok res naredil. **Kako povedati:** 🧒 *"Ko je čas za hrano, gumb zasveti. Če ni, ti kuža pove, kdaj bo spet lačen."* · 👩 *"Pravila niso na otrokovem telefonu, ampak na našem strežniku — zvijačenje z uro ne pomaga. Ko pritisnete hard stop, se otrokov zaslon zaklene v sekundi."* · 💼 *"Celotna igralna zanka (akcije → strežnik → dogodki v živo) zdaj teče od konca do konca."* · 🛠 *"TanStack Query kot edini vir stanja, optimistične mutacije z zamenjavo s stanjem iz odgovora (tudi pri 422/423), urejanje dogodkov po `emitted_at`, polling le brez naročnine na kanal."* (Preizkus na pravih napravah še čaka — iOS potrebuje novo gradnjo zaradi dovoljenja za gibanje.)

## 2026-10-04 — Aplikacija: "Sem otrok" in velika tipkovnica za kodo

**Kaj se je zgodilo:** isti dan kot strežnik je prijava s kodo prišla tudi v aplikacijo. Ob prvem odprtju sta zdaj dve jasni poti: **"Sem otrok"** (koda od staršev na veliki tipkovnici — šesta številka kodo pošlje, brez e-pošte in gesla) in **"Sem starš"** (e-pošta). Starš na nadzorni plošči tapne "Dodaj otroka", vpiše samo vzdevek (letnica rojstva je neobvezna; aplikacija izrecno pove "Ne potrebujemo e-pošte ali priimka"), izbere "Nov pes" ali "Pridruži se psu …" in dobi kodo prav za tega otroka. Na novem seznamu otrok vidi, za katerega psa skrbi vsak otrok in na koliko napravah je prijavljen, ter ima dva gumba: "Nova koda za prijavo" (nov telefon, isti kuža) in "Odjavi vse naprave" (izgubljen telefon, s potrditvijo). Napačna koda otroku pove samo "Ta koda ne deluje. Prosi starša za novo kodo.", po preveč poskusih pa tipkovnica pokaže odštevanje. Za ime naprave aplikacija pošlje samo model telefona, nikoli imena, ki ga je telefonu dal uporabnik (pogosto vsebuje otrokovo ime). Avtomatski testi aplikacije: z 201 na **268 zelenih**. **Zakaj je pomembno:** otroška prijava z e-pošto je iz aplikacije odstranjena — o otroku aplikacija ne vpraša ničesar razen vzdevka. **Kako povedati:** 👩 *"Vpišete vzdevek, otrok vtipka kodo — dve minuti in kuža čaka na podpis."* · 🧒 *"Tapni 'Sem otrok' in vtipkaj kodo od staršev na velike gumbe."* · 💼 *"Celoten tok brez otrokove e-pošte je zdaj v izdelku, ne le na strežniku."* · 🛠 *"PIN prijava kot TanStack mutacija, anonimna zahteva brez Bearer žetona, `awaiting_contract` po otroku iz odgovora prijave, 67 novih Jest testov."* (Preizkus na pravih napravah še čaka.)

## 2026-10-04 — Otrok brez e-pošte: prijava samo s kodo staršev

**Kaj se je zgodilo** (izvedba Davidove odločitve z 2. 10.; strežnik — zasloni v aplikaciji *kmalu*)
- **Otroški profil brez e-pošte in gesla.** Starš vpiše samo **vzdevek** (do 30 znakov, priimek ni potreben) in po želji **letnico rojstva**. To je vse, kar o otroku hranimo.
- **Koda za točno tega otroka.** Starš izbere otroka (in po želji psa, h kateremu se pridruži) in dobi 6-mestno kodo, ki velja 15 minut in samo enkrat. Otrok jo vtipka na svoji napravi — brez računa.
- **Nov telefon? Nova koda.** Ista koda za že povezanega otroka ga samo prijavi na novi napravi; kuža ostane isti. Največ 3 naprave na otroka; starš lahko otroka z enim klikom odjavi z vseh naprav (izgubljen telefon).
- **Varnost kode:** na strežniku je shranjena samo zgoščena vrednost kode (ne koda sama); napačna, potekla in že uporabljena koda dobijo **enak odgovor**, zato ni mogoče ugibati, kateri otroci ali kode obstajajo; 10 napačnih poskusov z istega naslova ali 100 skupaj v 15 minutah → premor.
- **Ločene vloge na ravni žetona:** prijava starša dobi "starševski" ključ, otroka "otroški" — otroški telefon ne more odpreti starševskih nastavitev, tudi če bi kdo poskusil. Obstoječi uporabniki ostanejo prijavljeni.
- **Številke:** 53 novih avtomatskih testov (ustvarjanje profila, koda za nov/skupni pes/novo napravo, vsak način neuspeha, zaklepanje, 3 naprave, odjava, ločitev družin, pogodba in kanal v živo z otroškim žetonom), skupaj **559 zelenih** na strežniku; aplikacija 201 zelenih.

**Zakaj je pomembno**
Otroci 7–12 let nimajo e-pošte in je ne bi smeli dajati aplikacijam. Evropska zakonodaja (GDPR čl. 8) in Applova kategorija "Kids" zahtevata, da o otroku zberemo čim manj. PetPrep zdaj o otroku ve samo vzdevek — in morda letnico rojstva.

**Kako to povedati**
- 👩 *"Vaš otrok ne potrebuje e-pošte ne gesla. Vpišete vzdevek, dobite kodo, otrok jo vtipka — to je vse. Izgubljen telefon? En dotik in otrok je odjavljen povsod."*
- 🧒 *"Ne rabiš e-pošte! Starši ti povejo kodo s 6 številkami in tvoj kuža te čaka."*
- 💼 *"Zasebnost po zasnovi: o mladoletnem uporabniku hranimo vzdevek in neobvezno letnico — nič drugega. To je pogoj za App Store Kids in zaupanje staršev."*
- 🤝 *(šole)* *"Otroci ne potrebujejo nobenega računa; starš upravlja vse."*
- 🛠 *"PIN-only prijava: HMAC kode namesto kode same, enoten odgovor za napačno/potečeno/porabljeno kodo, omejitev po IP in globalno, Sanctum abilities `parent`/`child` na skupinah poti, stari `*` žetoni delujejo naprej."*

---

## 2026-10-04 — Mama, oče, brat in sestra: PetPrep postane družinski

**Kaj se je zgodilo** (Davidova odločitev in prva faza na strežniku, isti dan)
- **Družina namesto para starš–otrok.** V eni družini je lahko več staršev (mama in oče) in več otrok. Vsi starši vidijo vse otroke in vse pse.
- **Svoj pes ali skupni pes.** Vsak otrok ima lahko svojega psa, ali pa brat in sestra skupaj skrbita za enega. Starš pri ustvarjanju PIN-a izbere "nov pes" ali "pridruži se psu …".
- **Pošteno do vsakega otroka.** Vsako dejanje (hrana, voda, čiščenje, koraki) se zapiše pod otroka, ki ga je naredil. Starš že dobi statistiko po otroku za zadnjih 7 dni; ocena, semafor in certifikat po otroku sledijo (*načrt* — formula čaka Davida).
- **Drugi starš se pridruži s kodo** (8 znakov, velja 24 ur, samo enkrat; po 5 napačnih poskusih 15 minut premora).
- **Otrok, ki se pridruži obstoječemu psu, podpiše svojo pogodbo** — pes se ne rodi znova; dokler ne podpiše, lahko skrbi samo drugi otrok.
- **Skupni sprehod:** koraki vseh otrok, ki skrbijo za psa, se seštejejo; vsak vidi svoj prispevek.
- **Cena na psa:** 49,99 € za 12-tedenski izziv na psa, skupni pes = ena cena, mešanček ostane brezplačen (plačila še niso zgrajena; pes je že "enota plačila" v bazi).
- **Obstoječi podatki so preneseni samodejno:** vsak starš dobi družino, njegovi otroci in psi gredo vanjo, pretekla dejanja se pripišejo otroku. Trenutna aplikacija deluje naprej brez posodobitve.
- **Številke:** 34 novih avtomatskih testov (prenos podatkov, dva starša z enako nadzorno ploščo, povabila — potek, ponovna uporaba, preveč poskusov —, skupni pes, ločena pogodba, seštevanje korakov, kdo sme poslušati kanal v živo), skupaj **498 zelenih** na strežniku; aplikacija 201 zelenih.
- Zasloni za družino v aplikaciji: *kmalu* (M2-01a).
- **David je potrdil vse štiri izbire** (en aktiven pes na otroka, seštevanje korakov, lastna pogodba vsakega otroka, pridružitev drugega starša samo s praznim računom). Po neodvisnem pregledu dodana varovala: brisanje družine nikoli ne izbriše psa ali otroka (baza to prepove), sočasno povezovanje in pridružitev se zaklepata v istem vrstnem redu, deploy med migracijo vklopi način vzdrževanja. Skupaj **506 zelenih testov** na strežniku.

**Zakaj je pomembno**
Doma o psu ne odloča en starš z enim otrokom. Ko se dva otroka pulita za kužka, PetPrep zdaj pokaže, kdo je res skrbel — priden ne nosi lenega. In oba starša vidita isto, brez posredovanja.

**Kako to povedati**
- 👩 *"Povabite partnerja s kodo in oba v živo vidita, kako gre otrokom. Pri skupnem psu točno veste, kdo ga je nahranil in kdo je šel na sprehod."*
- 🧒 *"Lahko imaš svojega kužka ali ga deliš z bratom ali sestro — vse, kar narediš ti, se šteje tebi. Na sprehod lahko greste skupaj!"*
- 💼 *"Cena je na psa, ne na otroka: družina z dvema otrokoma in dvema psoma je dva izziva; skupni pes ena cena. Model podatkov je že pripravljen za plačilo na psa."*
- 🛠 *"Družine, skrbniki psov in avtor vsakega dejanja; 'en aktiven pes na otroka' zagotavlja baza (delni unikatni indeks na kopiji `is_active`, ki jo vzdržujeta sprožilca). Stari stolpci ostanejo sinhronizirani, da stare verzije aplikacije delujejo."*

---

## 2026-10-04 — Najprej podpis, potem rojstvo

**Kaj se je zgodilo** (Davidova odločitev, isti dan)
- **Pes se rodi šele, ko otrok podpiše pogodbo.** Po vnosu PIN-a kuža že obstaja (izgled, slika), a čaka. Dokler pogodba ni podpisana, nič ne upada, ni kakcev, opomnikov ne kazni; vse akcije razen podpisa strežnik zavrne z razlogom "najprej podpiši pogodbo".
- **Trenutek podpisa = rojstni trenutek:** vse metrike 100 %, starost, ure in "rojstni dan" (energija polna do prve polnoči) začnejo teči takrat. Če otrok podpis odloži za dva dni, ne izgubi nič.
- Starš na nadzorni plošči vidi, da pes "čaka na pogodbo" (podatek je v API-ju, prikaz *kmalu*).
- Psi, ki so obstajali že prej, ostanejo rojeni in delujejo kot doslej.
- David je potrdil še tri pravila: najprej čiščenje, potem hrana in voda; voda 3× na dan z razmikom tudi čez polnoč; ena pogodba na psa.
- **Številke:** 25 novih avtomatskih testov (simulacija 26 ur "nerojenega" psa, rojstvo, upadanje po rojstvu), skupaj 432 zelenih.
- **Aplikacija:** otrok se zdaj res podpiše s prstom (črta na zaslonu), podpis gre na strežnik in pes se rodi šele, ko ga strežnik sprejme; če aplikacijo zapre pred podpisom, ga ob naslednjem zagonu počaka pogodba (31 novih testov v aplikaciji, skupaj 190).

**Zakaj je pomembno**
Pogodba ni več formalnost pred igro, ampak vrata v igro: brez obljube ni psa. Tako začne vsak otrok enako — s polnim, zdravim kužkom v trenutku, ko se zaveže.

**Kako to povedati**
- 🧒 *"Ko se podpišeš, se tvoj kuža rodi — od takrat naprej skrbiš zanj."*
- 👩 *"Simulacija začne šteti šele, ko otrok podpiše obljubo. Prej se nič ne more pokvariti."*
- 🛠 *"Nerojen pes = `born_at` null: tick in eskalacija ga filtrirata v SQL, podpis pod zaklepom vrstice ga 'rodi' v isti transakciji; obstoječi psi ostanejo rojeni brez migracije podatkov."*

---

## 2026-10-04 — Kužo v živo vidita samo otrok in njegov starš

**Kaj se je zgodilo**
- **Zasebni kanal v živo:** posodobitve psa (lakota, žeja, energija, higiena, opozorila) gredo zdaj po **zasebnem kanalu**. Strežnik ob vsaki prijavi na kanal preveri prijavni žeton aplikacije in pusti zraven **samo otroka, ki ima tega psa, in njegovega starša**. Drug otrok, drug starš ali neprijavljen obiskovalec dobi zavrnitev (preverjeno z avtomatskimi testi).
- **Prej** je bil kanal javen: kdor bi poznal javni ključ iz aplikacije in številko psa, bi lahko poslušal njegovo stanje (najresnejša najdba revizije 2. 10., P0). Luknja je zaprta.
- **Brez osebnih podatkov v sporočilu:** vsebina dogodka nosi samo stanje psa — nobenega imena, e-pošte ali številke uporabnika otroka.
- **En dogodek na spremembo:** ko se psu kaj zgodi, gre na telefon točno eno sporočilo (prej ob opozorilu tudi do tri). Manj baterije in prometa, jasnejša časovnica.
- **Igralna zanka ne more obstati zaradi sporočil:** pošiljanje teče v ozadju po posebni vrsti. Če strežnik za sporočila (Reverb) za hip odpove, se kuža še vedno pravilno postara vsako minuto; telefon dobi stanje ob naslednjem dogodku ali pri osvežitvi.
- **Številke:** 30 novih avtomatskih testov (prijava na kanal × 10 primerov, en dogodek na vsak korak eskalacije, oddaja šele po zapisu v bazo, zanka preživi izpad), skupaj 437 zelenih; v aplikaciji 11 novih testov (170 skupaj).

**Zakaj je pomembno**
Pri aplikaciji za otroke je zasebnost osnova, ne dodatek. Stanje psa razkrije ritem otrokovega dne (kdaj je doma, kdaj nahrani psa) — to sme videti samo družina.

**Kako to povedati**
- 👩 *"Kar se dogaja s kužo, vidite samo vi in vaš otrok. Nihče drug se ne more 'priklopiti' na vaš kanal — strežnik vsakič preveri, kdo sprašuje."*
- 💼 Popravljena kritična varnostna najdba revizije pred prvimi družinami; v sporočilih ni osebnih podatkov otroka (dobra osnova za GDPR / zaščito otrok).
- 🤝 Šole in veterinarji: podatki o otroku ne zapustijo družine.
- 🛠 *"Laravel Reverb: `PrivateChannel('pet.{id}')`, `/api/broadcasting/auth` z Sanctum bearer žetonom, avtorizacija v policyju. `ShouldBroadcast` na vrsti `broadcasts` z ločenim workerjem, ena točka oddaje `afterCommit`, payload je posnetek brez PII. Opazovalci modelov odstranjeni — en dogodek na spremembo stanja."*

---

## 2026-10-04 — Gumbi dobijo pravila: hrana ob pravem času, voda s premislekom

**Kaj se je zgodilo**
- **Otroški API je zgrajen** (strežnik): stanje psa, hranjenje, voda, čiščenje, pošiljanje korakov in podpis pogodbe. Aplikacija se nanj poveže v naslednjem koraku (M1-14) — *kmalu*.
- **Hrana samo ob pravem času:** zjutraj med 6. in 10. uro in zvečer med 17. in 21. uro (po uri družine), **enkrat v vsakem oknu**. Če otrok tapne ob 12:00, strežnik pove "naslednje okno ob 17:00". Pravilo drži tudi ob prestopu ure (25. 10. 2026 in 28. 3. 2027 — preverjeno s testi).
- **Voda 3× na dan, vsaj 3 ure narazen** — tudi čez polnoč (voda ob 23:30 → naslednja ob 2:30).
- **Najprej počisti:** dokler je kuža umazan, hrane in vode ni — kot na zaslonu, tako tudi na strežniku (čaka Davidovo potrditev).
- **Zaklenjeno, ko mora biti:** med starševskim premorom, boleznijo ali po odvzemu psa strežnik vsako akcijo zavrne in pove razlog (aplikacija pokaže pravi zaslon).
- **Pogodba o odgovornosti** se zdaj shrani (podpis s prstom, enkrat na psa, čas podpisa) — brez pošiljanja tretjim, v časovnici staršev se pokaže kot "pogodba podpisana".
- **Varnost podatkov igre:** vsaka akcija in vsako opozorilo delata z zaklenjeno vrstico psa — otrok, ki je ravnokar počistil, ne more dobiti bolezni zaradi "zastarelega branja" (popravek iz pregleda kode).
- **Številke:** 99 novih avtomatskih testov, skupaj 384 zelenih (5.417 preverjanj); 6 novih poti v API-ju.

**Zakaj je pomembno**
To je trenutek, ko igra dobi svoja prava pravila: pravi pes ne je, kadar se otroku zljubi, in ne pije vse vode naenkrat. Rutina (zjutraj, zvečer, čez dan) je bistvo tega, kar starš želi preveriti.

**Kako to povedati**
- 🧒 *"Kuža je lačen zjutraj in zvečer — takrat ga nahrani. Če je umazan, ga najprej počisti!"*
- 👩 *"Aplikacija ne dovoli 'hranjenja na zalogo'. Vidite, ali otrok res poskrbi zjutraj pred šolo in zvečer."*
- 💼 Pravila so v nastavitvah pasme (okna hranjenja, število voda, razmik), ne v kodi — vsako pasmo lahko uglasimo brez nove verzije aplikacije.
- 🛠 *"Vsaka otroška akcija: FormRequest → policy → servis z `SELECT … FOR UPDATE` → en zapis v dnevnik → en WebSocket dogodek po commitu. Okna v časovnem pasu družine, testirano čez oba prestopa ure."*

---

## 2026-10-03 — Od veterinarja čist, sprehod vsak dan

**Kaj se je zgodilo** (odločitvi Davida, isti dan)
- **Ozdravitev = nov začetek:** ko 12 ur "pri veterinarju" mine, se kuža vrne **čist (higiena 100 %)** in vse ure zanemarjanja začnejo teči znova. Lakota in žeja ostaneta — otrok mora takoj poskrbeti zanj. S tem je odpravljena "neskončna zanka bolezni", odkrita zjutraj: prej je pes po vrnitvi takoj spet zbolel.
- **Energija = dnevni sprehod:** 0 % po polnoči pomeni "danes še ni sprehoda", ne zanemarjanje. Ponoči zato ni več alarma staršu ob 1:00 in ne "bolnega" psa do prvega sprehoda. Ob polnoči (po uri družine) zapišemo včerajšnji sprehod: koraki, cilj, dosežen ali ne — podlaga za starševski pregled. Dan **brez enega samega koraka** → kuža zboli naslednje jutro ob koncu tihih ur (npr. ob 6:00). Nekaj korakov pod ciljem → samo zapis "cilj ni dosežen".
- **Varovalke:** rojstni dan psa, dan med hard stopom ali boleznijo in zamuda strežnika čez več polnoči nikoli ne povzročijo bolezni.
- **Pošteno štetje na grafu:** sprehod se v tedenskem grafu šteje enkrat na dan (ko je cilj dosežen), ne ob vsakem pošiljanju korakov.
- **Številke:** 22 novih testov (simulacije po 5 minut čez 1–2 dni, družina v Ljubljani, spanje 22–6), skupaj 278 zelenih (4.901 preverjanj).

**Zakaj je pomembno**
Igra mora biti stroga, a nikoli brezizhodna: kazen (bolezen) se konča in otrok dobi novo priložnost. Sprehod pa je kot pri pravem psu — vsak dan, ne vsako uro.

**Kako to povedati**
- 🧒 *"Ko se kuža vrne od veterinarja, je čist kot nov. Hitro mu daj hrano in vodo — in ne pozabi: sprehod vsak dan!"*
- 👩 *"Ponoči vas aplikacija ne bo budila zaradi sprehoda. Ob polnoči vidite, ali je otrok danes šel ven — in koliko korakov je naredil."*
- 💼 Pravila so zasnovana kot vzgojni cikel: opozorilo → posledica → nov začetek. Brez "game over" spirale, ki bi otroka odvrnila.
- 🛠 *"Dnevno pravilo teče v istem minutnem ticku z zaklepom vrstice, idempotentno (en zapis na psa in dan), začetek bolezni pa izračunamo iz tihih ur družine, tudi ob prestopu ure."*

---

## 2026-10-03 — Kuža zdaj hodi s tabo in včasih naredi nered

**Kaj se je zgodilo**
- **Gibanje:** energija psa je zdaj natanko toliko, kolikor je otrok danes prehodil: mešanček potrebuje 4.000 korakov (1.000 korakov = 25 %), Border Collie 10.000. Ob polnoči (po uri družine) se dan začne znova pri 0 %. Strežniški del je pripravljen; povezava z aplikacijo (sprejem korakov s telefona) pride v naslednjem koraku (M1-07).
- **Pošteno štetje:** največ 200 korakov na minuto. Če telefon po 5 minutah javi 2.000 novih korakov, jih upoštevamo 1.000, ostalo šele, ko je realno mogoče. Ponovljeno pošiljanje istih korakov ne šteje dvakrat.
- **Higiena:** kuža zdaj naključno naredi nered — mešanček 1× na dan, Border Collie 2× na dan, **nikoli med šolo ali spanjem**. Takrat higiena pade na 0 %, čiščenje jo vrne na 100 %. Prej je higiena (začasno) počasi padala 1,5 % na uro.
- **Pravila v nastavitvah, ne v kodi:** vse številke igre (hitrost lakote in žeje, cilj korakov, kolikokrat na dan naredi nered, okna hranjenja 6–10 in 17–21, voda 3× na dan z razmikom 3 ure) so v tabeli pasem in jih lahko spremenimo v administraciji brez nove verzije aplikacije.
- **Pravičnejša bolezen:** 6 ur do bolezni se zdaj šteje samo izven tihih ur. Primer: spanje 22–6, šola 8–13, otrok ne gre na sprehod → pes zboli ob 17:00 (ne že ob 6:00 zjutraj). 400 korakov ob 15:30 je dovolj, da ostane zdrav.
- **Številke:** 64 novih avtomatskih testov, skupaj 259 zelenih (4.806 preverjanj). 24-urna simulacija z vklopljenimi naključnimi dogodki še vedno da natančne čase iz specifikacije (mešanček lačen po 12 h 30 min, žejen po 10 h; BC po 8 h 20 min in 6 h 40 min).
- **Odkrito med delom (čaka na Davida):** ker energija vsako noč pade na 0 %, bi brez dodatnega pravila starš vsako noč ob 1:00 dobil alarm, pes pa bi po 12 urah "pri veterinarju" takoj spet zbolel. Predlogi so v dnevniku odločitev.

**Zakaj je pomembno**
Sprehod je tisto, kar starši pri pravem psu najbolj podcenjujejo — in edino, česar otrok ne more "odklikati". Nered ob naključnem času pa uči, da pes ne čaka na urnik.

**Kako to povedati**
- 👩 *"Energija kužka so dejanski koraki vašega otroka. Več kot 200 korakov na minuto ne štejemo, zato bližnjic ni."*
- 🧒 *"Tvoj kuža enkrat na dan naredi nered — nikoli, ko si v šoli ali spiš. Pobriši ga!"*
- 🛠 LinkedIn: *"Naključno, a ponovljivo: časi nereda so izžrebani z RNG, zasejanim s ključem aplikacije, psom in datumom — testi so deterministični, otrok pa časov ne more uganiti."*
- 💼 Vsa pravila igre so nastavljiva brez nove verzije aplikacije — hitro prilagajanje po prvih testnih družinah.
## 2026-10-03 — Aplikacija si zapomni prijavo, starš dobi zaslon "Dodaj otroka"

**Kaj se je zgodilo**
- **Ostaneš prijavljen:** ko aplikacijo zapreš in znova odpreš, te pričaka kratek zaslon "Nalagam …" in nato takoj pravi zaslon — otrok svojega kužka, starš nadzorno ploščo. Prej se je bilo treba ob vsakem zagonu znova prijaviti.
- **Brez signala ni odjave:** če telefon ob zagonu nima interneta, aplikacija pokaže "Ni povezave" in gumb "Poskusi znova" — seja ostane. Odjavi te samo, če strežnik prijavo res zavrne.
- **"Dodaj otroka":** starš, ki še nima povezanega otroka, na nadzorni plošči vidi izrazito kartico. Tap → velika koda, npr. **734 912**, z odštevanjem 15 minut, gumb "Nova koda" in kratka navodila. Ko otrok kodo vtipka na svojem telefonu, starševski zaslon v nekaj sekundah sam pokaže **"Otrok je povezan!"**.
- Če starš prehitro zahteva nove kode (več kot 5 na minuto), aplikacija pove, koliko sekund naj počaka, in prejšnja koda ostane veljavna.
- Odjava zdaj povsod deluje enako (starš, otrok): prekliče prijavo na strežniku, izbriše shranjeni ključ in počisti podatke v telefonu.
- **Številke:** 64 novih avtomatskih testov, skupaj 138 zelenih (prej 74).
- Še odprto (*načrt*): otrok se pred vnosom kode še vedno prijavi z e-pošto; prijava samo s PIN-om pride z M2-02.

**Zakaj je pomembno**
Družina, ki se mora vsak dan znova prijavljati, aplikacijo opusti v prvem tednu — 12-tedenski izziv pa stoji na vsakodnevni rutini. Zaslon "Dodaj otroka" je prvi korak, ki ga starš sploh naredi: brez njega se izziv ne more začeti.

**Kako to povedati**
- 👩 *"Tapnete 'Dodaj otroka', otroku poveste 6 številk in v minuti je kuža na njegovem telefonu."*
- 🧒 *"Ko naslednjič odpreš aplikacijo, te kuža že čaka."*
- 🛠 LinkedIn: *"Obnova seje v Expo: SecureStore → /api/user → ista pot kot ob prijavi. 401 pomeni odjavo, izpad omrežja pa NE — otroka ne odjaviš zato, ker je v tunelu."*
- 💼 Onboarding starš → otrok je zdaj en zaslon in ena koda — ključna točka v lijaku od prenosa do začetka izziva.

## 2026-10-03 — Kuža zdaj živi po slovenski uri

**Kaj se je zgodilo**
- Vsaka družina ima svoj časovni pas (privzeto Europe/Ljubljana). Tihe ure (šola, spanje), polnoč, ko se koraki postavijo na nič, in dnevi v starševskem tedenskem pregledu se zdaj računajo po lokalni uri družine. Prej je vse teklo po UTC, zato so bile tihe ure v Sloveniji zamaknjene za 1–2 uri.
- Pravilno deluje tudi ob premiku ure: v noči na 25. 10. 2026 trajajo tihe ure 22:00–06:00 9 realnih ur, v noči na 28. 3. 2027 pa 7 ur — tako kot jih doživi družina.
- Starš lahko časovni pas spremeni v nastavitvah (nov API), npr. ko je družina na počitnicah v tujini.
- **Številke:** 29 novih avtomatskih testov, skupaj 183 zelenih.

**Zakaj je pomembno**
Če kuža "zaspi" ob 20:00 namesto ob 22:00 ali se koraki ponastavijo ob 2. uri zjutraj, otrok in starš izgubita zaupanje v igro. Pravila morajo slediti uri na steni v kuhinji, ne strežniku.

**Kako to povedati**
- 👩 *"Ko nastavite spanje od 22:00 do 6:00, kuža spi točno takrat — tudi ko se ura premakne."*
- 🛠 LinkedIn: *"Shranjuj v UTC, računaj v lokalnem času. Ob jesenskem premiku ure 02:30 obstaja dvakrat, spomladi pa sploh ne — oboje imamo pokrito s testi."*
- 💼 Pripravljeno za širitev zunaj Slovenije: časovni pas je nastavitev družine, ne strežnika.

## 2026-10-03 — Pes je bil skoraj 2× prehitro lačen: nov "motor" igre

**Kaj se je zgodilo**
- Srce igre (izračun, kako hitro pes postaja lačen, žejen in umazan) je na novo napisano.
- Stara koda je majhne padce (npr. 0,53 %) zaokrožila navzgor na cel 1 % in čas merila od zadnje kakršnekoli spremembe psa. Posledica: mešanček je bil po 6 urah lačen do 10 % namesto 52 %, higiena pa sploh ni padala.
- Med "hard stopom" starša in med boleznijo psa so metrike zdaj zamrznjene (tudi ure zanemarjanja); ko se igra nadaljuje, pes ne "nadoknadi" zamujenega časa naenkrat.
- Starš na nadzorni plošči ne dobi več obvestila vsako minuto, ampak samo, ko se številka na zaslonu res spremeni (pri mešančku ~213× na dan namesto 1.440×).
- **Številke (24-urna simulacija minuto za minuto, avtomatski test):** mešanček je lačen (0 %) natanko po 12 h 30 min (spec 12,5 h), žejen po 10 h; border collie lačen po 8 h 20 min, žejen po 6 h 40 min — natanko po specifikaciji. Enak rezultat, če strežnik zamudi 3 ure. 154 avtomatskih testov zelenih (prej 123).
- Med hard stopom in boleznijo se ustavi tudi štetje zanemarjanja: če starš ustavi igro za 30 ur, pes ne konča v "zavetišču". Preostali čas se ohrani (pes, ki je bil lačen 20 h, ima po nadaljevanju še 4 h).
- Neodvisni AI pregled je pred oddajo našel 2 večji napaki (prepisovanje sočasnih sprememb, game over med hard stopom) in 3 manjše — vse odpravljene.

**Zakaj je pomembno**
Če pes zahteva hrano 2× pogosteje, kot bi jo pravi pes, otrok dobi opozorila že dopoldne in igra ne meri več pripravljenosti, ampak potrpežljivost. Ritem mora biti realističen, sicer certifikat odgovornosti ne pomeni ničesar.

**Kako to povedati**
- 👩 *"Virtualni kuža je lačen tako pogosto kot pravi pes, ne pogosteje. Ko ga začasno ustavite, počaka na vas."*
- 🛠 LinkedIn: *"Napaka zaokroževanja: 0,53 → 1 vsako minuto. Moj virtualni pes je bil 1,8× prehitro lačen. Rešitev: ločena ura za razpad (`last_decay_at`), metrike v plavajoči vejici, zaokroževanje šele ob prikazu."*
- 💼 Igralna mehanika je preverjena s simulacijo celega dne za obe pasmi — številke iz specifikacije so zdaj avtomatski test.

## 2026-10-03 — Prvi pravi avtomatizirani deploy

**Kaj se je zgodilo**
- Prvič v zgodovini projekta je nova verzija šla v produkcijo prek GitHub Actions: testi (123 + 72) → backup baze → migracije → nova verzija na `api.petprep.si`, vse z enim klikom.
- V živo so zdaj kriptografsko preverjeni AI videi in generiranje slike psa v ozadju.

**Kako to povedati**
- 💼 Od kode do produkcije v ~5 minutah, z avtomatskimi testi in ročno potrditvijo ustanovitelja.
- 🛠 Del zgodbe "pipeline, ki ni nikoli tekel": manjkajoči deploy ključ, dedikiran SSH ključ samo za CI, prvi zeleni deploy.

---

## 2026-10-02 — Varovalka pred produkcijo: vsaka sprememba je najprej stestirana

**Kaj se je zgodilo**
- Avtomatsko testiranje na GitHubu (CI) zdaj ob vsakem predlogu spremembe požene **123 testov zaledja** na pravi bazi PostgreSQL in **72 testov mobilne aplikacije** ter preverjanje tipov.
- Odkritje: prejšnja nastavitev avtomatskega deploya **ni nikoli zares tekla**. Datoteka je imela napako, zato je GitHub vsak zagon zavrnil, ne da bi kaj izvedel. Testi bi sicer tekli na napačni bazi (sqlite) in ne bi mogli uspeti.
- Produkcija se zdaj posodobi **samo ročno, z enim klikom**, in šele, ko so vsi testi zeleni. Merge kode ne gre več sam v živo.
- Mobilni testi so po sveži namestitvi spet delovali (72/72), poprej niso tekli niti enkrat. Mimogrede je bila odkrita napaka v postavitvi otroškega zaslona (video psa se ni raztegnil čez cel zaslon).

**Zakaj je pomembno**
Aplikacijo uporabljajo otroci. Nobena sprememba ne sme v živo, ne da bi jo preverili stroji in nato potrdil človek.

**Kako to povedati**
- 💼 Inženirska disciplina: CI na produkcijski bazi, ročna potrditev deploya, neodvisni AI pregled kode. Ena oseba + AI ekipa z varovalkami večje ekipe.
- 🛠 LinkedIn: *"Moj deploy pipeline je bil 'zelen' tedne, v resnici pa ni nikoli tekel. Ena vrstica YAML-a: `secrets` v `environment.url`."* + nasvet: uporabite `actionlint`.
- 👩 (posredno) *"Vsaka posodobitev je najprej stestirana in ročno potrjena."*

---

## 2026-10-02 — Varnost AI psa: noben tuj video ne pride na otrokov zaslon

**Kaj se je zgodilo**
- Webhooki fal.ai, ki aplikaciji sporočijo, da je AI video psa pripravljen, se zdaj preverjajo s kriptografskim podpisom (ED25519) in javnim ključem fal.ai. Brez veljavnega podpisa se ne zgodi nič.
- Vsak video mora pripadati zahtevku, ki ga je PetPrep res poslal (nova tabela `pet_media_jobs`). Isti dogodek se nikoli ne obdela dvakrat.
- Na otrokov zaslon pridejo samo videi z domen fal.ai (HTTPS, brez trikov z `@`, `\`, vrati ipd.).
- Generiranje AI slike psa teče v ozadju, zato povezovanje otroka s staršem ne čaka več na AI (prej do 120 s).
- Popravljena je napaka, zaradi katere se referenčna slika psa sploh ne bi shranila (klic na napačen fal.ai endpoint).
- **Številke:** 113 avtomatskih testov zelenih (prej 82); 36 novih testov (5 zastarelih je bilo zamenjanih) za podpise, ponovitve, rotacijo ključev in poskuse zlorabe URL-jev. Neodvisni AI pregledovalec je kodo pregledal in našel 3 pomembne izboljšave, ki so bile odpravljene pred oddajo.

**Zakaj je pomembno**
Na celotnem zaslonu otroka teče video. Če bi lahko kdorkoli podtaknil poljuben URL, bi otrok lahko videl karkoli. Zdaj je to kriptografsko onemogočeno.

**Kako to povedati**
- 👩 *"Vsak video vašega psa je preverjen, preden ga otrok vidi. Na zaslon pride samo to, kar je ustvaril PetPrep."*
- 💼 Varnost otrok je vgrajena v arhitekturo, ne dodana naknadno. To je pomembno za App Store kategorijo Kids in za zaupanje staršev (glavni nakupni dejavnik).
- 🤝 Za šole in zavetišča: aplikacija ne prikazuje tuje vsebine, nima oglasov in ne nalaga ničesar mimo našega preverjanja.
- 🛠 LinkedIn tema: *"Kako preverjamo fal.ai webhooke z ED25519 v Laravelu — in zakaj 'skrivnost v URL-ju' ni varnost."*
- 📣 Kratek video (*načrt*): pes "nalaga" svoj video, kljukica "preverjeno ✓".

---

## 2026-10-02 — Odločitve: cena, prijava otroka, jeziki

**Kaj je bilo odločeno**
- **12-tedenski PetPrep izziv: 49,99 €**, prvih **7 dni brezplačno**.
- **Mešanček ostane brezplačen za vedno.** Vsaka družina lahko preizkusi osnovno skrb za psa brez plačila.
- **Otrok se prijavi samo s PIN-om**, ki ga ustvari starš. Otrok ne potrebuje e-pošte, njegovi podatki pa so minimalni.
- Jeziki: **angleščina (privzeto) + slovenščina**.

**Zakaj je pomembno**
- Cena 49,99 € pozicionira PetPrep kot resno orodje za oceno pripravljenosti, ne kot igrico za 4,99 €. Višja cena pomeni večjo zavezanost staršev in otroka.
- Brezplačni mešanček odpravi tveganje za starša ("najprej poskusimo").
- Prijava brez e-pošte je zasebnost po zasnovi (GDPR za otroke).

**Kako to povedati**
- 👩 *"Preizkusite brezplačno. Mešanček je vaš za vedno. Če želite dokaz, da je otrok pripravljen na pravega psa, se odločite za 12-tedenski izziv."*
- 🧒 *"Starši ti dajo kodo, vtipkaš jo in tvoj kuža se rodi."*
- 💼 Freemium vstop + premium program (49,99 €) + backend ponudbe (Second Chance reset 19,99 €, *načrt*). Dvojni lijak: brezplačno → plačljivo po 7 dneh.
- 📣 Hook: *"Pes stane 1.500 € in 10 let. Preizkus stane 0 € za 7 dni."*

---

## 2026-10-02 — Prevzem projekta: od "100 % končano" do iskrene slike

**Kaj se je zgodilo**
- Claude (AI orkestrator) je prevzel vodenje razvoja, pregledal 13 poslovno-tehničnih dokumentov in celotno kodo (Laravel zaledje + Expo mobilna aplikacija).
- Prejšnji AI agent je trdil, da je MVP "100 % končan". Pregled je pokazal okoli **40–45 %**: lepo zgrajen uporabniški vmesnik, a otrok psa ni mogel zares nahraniti (gumbi niso bili povezani s strežnikom).
- S simulacijo igralne zanke je bila najdena matematična napaka: lakota bi padala **~2× prehitro** (po 6 urah 10 % namesto 52 %), higiena pa sploh ne.
- Postavljeni so bili temelji za AI razvojno ekipo: navodila za agente, 5 specializiranih vlog (backend, mobile, pregledovalec, devops, marketing), razvojni načrt M0–M5 in kanonska produktna specifikacija.
- Mobilni repozitorij je bil združen v en monorepo z ohranjeno zgodovino; gesla za podpisovanje aplikacije so bila odstranjena iz zgodovine.
- Produkcija že teče na `api.petprep.si` (Hetzner, Docker, samodejni TLS).

**Zakaj je pomembno**
Iskren pregled stanja na začetku prihrani tedne. Zgodba "AI je rekel, da je končano, pa ni bilo" je resnična in poučna za vsakogar, ki gradi z AI.

**Kako to povedati**
- 🛠 / 📣 LinkedIn (David osebno): *"Moj AI agent je rekel, da je aplikacija 100 % končana. Drugi AI jo je pregledal: 40 %. Kaj sem se naučil o vodenju AI razvojne ekipe."* (povezava na AI Builders / Vibe Coding 101 publiko)
- 💼 Proces: AI razvoj z neodvisnim AI pregledom, avtomatskimi testi in dokumentiranim načrtom = hitrost startupa z disciplino večje ekipe. Ena oseba + AI ekipa.
- 🤝 Za partnerje: transparentno vodenje, vsak korak dokumentiran.
- 👩 Še ne komunicirati (notranja zgodba).
