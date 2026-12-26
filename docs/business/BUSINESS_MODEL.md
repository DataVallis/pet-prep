# PetPrep — Poslovni model, monetizacija in go-to-market

> Kanonski povzetek poslovnih dokumentov (`docs/source/`: MAIN dokumentacija, Grand Slam Offer, Upsales, Go To Market, Tranzicija). Številke v §5 so **predpostavke iz dokumentov, ne izmerjeni podatki**.

## 1. Pozicioniranje

Ne prodajamo "igrice", ampak **orodje za oceno zrelosti in zavarovalno polico proti slabi odločitvi o živali**. Kategorija: starševski nadzor + ocena pripravljenosti. Sporočilo staršem: "Ne kupujte otroku psa, dokler ne opravi tega preizkusa." Sporočilo investitorjem: "risk-reversal platforma za pet industrijo".

## 1a. Segmenti

| Segment | Kdo | Vprašanje, na katerega odgovori PetPrep | Od kdaj |
|---|---|---|---|
| Družine (glavni) | Starši otrok ~7–12 (do 16), ki jih otrok prosi za žival | »Je otrok res pripravljen?« | od začetka |
| Odrasli, ki izbirajo pasmo (dodatni) | Odrasel, ki si želi točno določeno pasmo in jo hoče preizkusiti pred nakupom ali posvojitvijo | »Je ta pasma res zame — za moje delo in življenje?« | David, 9. 10. 2026 |

Odrasli uporabljajo isti izdelek brez spremembe aplikacije: račun starša → doda sebe kot profil skrbnika → prijava s kodo (isti ali drug telefon); kasneje lahko doda partnerja ali otroke. **Ista cena** (mešanček brezplačen, izziv 49,99 € na žival). Danes sta na voljo mešanček in border collie. Velikost segmenta in konverzija **nista izmerjeni**; kanali za ta segment (npr. skupine ljubiteljev pasem, vzreditelji) so *načrt*.

## 2. Ponudba (Grand Slam Offer)

**Cena: 49,99 € na psa** — 12-tedenski PetPrep izziv; dostop za vse starše in vse otroke, ki skrbijo za tega psa (skupni pes = ena cena). Drugi pes v družini = nov izziv. Mešanček brezplačen (David, 4. 10. 2026).

| Element | Opis |
|---|---|
| Core | 12-tedenska simulacija z dvojnim profilom |
| Bonus 1 | "Real Cost of a Dog" kalkulator |
| Bonus 2 | "Breed Matchmaker" — 12-tedenske metrike otroka → primerna pasma |
| Bonus 3 | Fizična plastificirana "Licenca za hišnega ljubljenčka" po pošti ob uspehu |
| Garancija | "Real-World Relief": če otrok dobi certifikat, kupite psa, po 6 mesecih pa vse delo opravljate vi → vračilo 49,99 € + 100 € za varuško psa |
| Early win | 7. dan "Puppy Promoter" značka staršu |
| Urgentnost | kohorte ("naslednji virtualni legel se rodi v ponedeljek, 500 družin") |
| Alternativa | 9,99 €/mes z minimalno vezavo 3 mesece |

## 3. Backend monetizacija

> Ponavljajočega se prihodka danes ni. Smer in ideje zanj (naročnina za pravega ljubljenčka, zavarovalnice, spletna stran): [`REVENUE_MODELS.md`](REVENUE_MODELS.md) (David 11. 11. 2026, *načrt*).

- **Second Chance reset** 19,99 € (ob game overu) / **Breed Downgrade** brezplačno.
- **»Želje« — nakupi stvari za ljubljenčka (odločeno 26. 10. 2026, zgrajeno 27. 10. 2026, `docs/product/SHOP_SPEC.md`):** otrok prosi iz kataloga brez cen, kupi samo starš. Postelja / skledi / igrača 5,99 € (dve igrači na vrsto), priboljški 2,99 € za 10, paket »Dobrodošlica« 15,99 €. **Samo videz** — ne vpliva na upad potreb, Care Score ali certifikat (S1); **veterinarja in zdravil ni** (S2, nikoli »plačaj, da rešiš psa«). Tudi v brezplačni verziji. Nadomešča prejšnji načrt (veterinar 1,99–2,99 €, priboljški 0,99 €, igrače 1,49 € s počasnejšim upadom). Nakup deluje, ko so izdelki v trgovinah (M6-W02); AI vsebine stvari M6-W03 (strežnik zgrajen 3. 11. 2026, čaka pregled): 3 dizajni na stvar, kataloške slike enkrat 3,60 $, vsebina ≈ 0,49 $ na dizajn in skupni videz + obdobje, naslednji kupci 0 $.
- **Odklep pasem** je del 12-tedenskega izziva (49,99 €), ne ločen nakup.
- **B2B affiliate** (razširjeno v **partnerski priročnik ob certifikatu**, §3a): ob certifikatu QR kupon partnerja (Mr. Pet, Zootic) — npr. 20 % na starter kit; PetPrep dobi CPA provizijo.
- **Žetoni za AI medije (David, 4. 10. 2026, *načrt*):** osnovni nabor slike + videov ob rojstvu je vključen; za dodatne slike/videe starš kupi paket žetonov (npr. x videov, y slik). Cena paketa mora pokriti strošek modela z maržo (orientacijsko na fal.ai: slika ~0,03–0,05 $, video ~0,05–0,40 $ na sekundo glede na model — preveriti ob izbiri modela).
- **Faza 2:** AI asistent 5,99 €/mes (klepet) ali 10,99 €/mes (še 10 minut klicev), dodatnih 10 minut 4,99 € (David 25. 12. 2026; pri polni porabi ostane 53 / 52 / 50 % cene po DDV, 15 % provizije in oceni stroškov, davek od dobička ni odštet; 15 % pri Applu velja samo s Small Business Program), affiliate trgovina, zavarovanja (lead gen), **veterinarji (AI prvi stik → preusmeritev na partnerskega veterinarja: lead-i, telemedicina, provizija ali članarina ambulante)**, booking provizije. Podrobno: `docs/product/PHASE2_SPEC.md`.

## 3a. Poglavja in partnerski priročnik ob certifikatu (smer, David 5. 12. 2026)

> **Status:** dogovorjena smer, **ni še specifikacije za gradnjo**, cene niso dokončne. Predlagani odgovor na odprto točko **B8** (§7): prihodek na družino je danes en nakup 49,99 € (≈ 38 $ neto po DDV in proviziji trgovine, ocena), staranje po koncu izziva pa sproža nove sete AI medijev brez dodatnega prihodka. Ločeno od **Faze 2** (naročnina za pravega ljubljenčka, [`PHASE2_SPEC.md`](../product/PHASE2_SPEC.md)) in od [`REVENUE_MODELS.md`](REVENUE_MODELS.md).

### Poglavja (*načrt*)

Izziv postane zgodba v poglavjih; vsako poglavje je samostojen enkraten nakup za istega ljubljenčka, ima svoj konec in svoj certifikat.

| Poglavje | Vsebina | Cena (orientacijsko) |
|---|---|---|
| **1 — Mladiček** | Današnji 12-tedenski izziv (nespremenjen). | 49,99 € |
| **2 — »Najstnik«** (8 tednov) | Nov izziv s svojim koncem in **novim certifikatom**: puberteta, trma, šolanje, prvo dopustovanje z varstvom (kdo skrbi za psa, ko družina odpotuje), obisk pri veterinarju. | ~19,99 €, enkratno |
| **3 — »Starost«** (6 tednov) | Pes se postara, skrb se prilagodi; konec je vedno »mirna starost« — brez bolezni in slovesa (David 25. 12. 2026). | predlog 14,99 €; paket 2 + 3 29,99 € |

**Podrobna specifikacija (osnutek, 5. 12. 2026): [`CHAPTERS_SPEC.md`](../product/CHAPTERS_SPEC.md)** — pravila, certifikati, mediji, varovala in odprta vprašanja O1–O7 s priporočili.

**Previdnost (David: »treba je biti previden«):**
- **Poglavje 2 — kastracije ni** (David 5. 12. 2026, O2: v igri ni mladičkov, zato nima pomena); obisk pri veterinarju je cepljenje in pregled.
- **Poglavje 3 — mirna starost:** David je 25. 12. 2026 odločil, da poglavje 3 nima bolezni ne slovesa; pes živi naprej. Zato strokovni pregled vsebine ni več pogoj za objavo. Pravila igre za konec izziva (PRODUCT_SPEC) ostanejo ločena.

**Povezava z AI mediji:** mediji se že danes ustvarjajo lenobno, enkrat na pasmo + barvo + življenjsko fazo, ko jo prvi ljubljenček doseže (B8). Plačano poglavje financira medije svoje faze in svojih novih prizorov (dopust, veterinar, skrb za starejšega psa …). Po koncu poglavja se ljubljenček ne stara v novo fazo, dokler ni kupljeno naslednje poglavje (David 5. 12. 2026, O1); otrok lahko staršu pošlje željo (CHAPTERS_SPEC §2a).

**Pred gradnjo:** specifikacija poglavja 2 (pravila, certifikat, mediji, cena, obnašanje pri brezplačnem mešančku), Davidove odločitve o občutljivih temah; za poglavje 3 strokovni pregled ni več potreben (brez bolezni in slovesa, David 25. 12. 2026). Velja splošno pravilo medijev (PRODUCT_SPEC §10.1).

### Poglavja in Faza 2 skupaj (*načrt*, David 5. 12. 2026: »toppp ja«)

V aplikaciji sta **dva ločena dela**, ne preklop:
- **Virtualni ljubljenček (poglavja)** — igra za otroka; poglavja so enkratni nakupi, eno za drugim.
- **Moj pravi ljubljenček (Faza 2)** — orodje za družino s pravo živaljo (opomniki za cepljenja in hrano, dnevnik, nasveti, partnerji); naročnina.

**Ob certifikatu** aplikacija vpraša, kaj bo družina naredila:
- »Dobili smo pravega psa« → odpre se Faza 2; virtualni ljubljenček ostane kot spomin.
- »Še ne« / »še nismo pripravljeni« → ponudi se poglavje 2, da otrok vadi naprej.

**Na koncu zgodbe** (zgrajeno 26. 12. 2026, za stikalom, izklopljeno) zaslon »Vajina zgodba« ponudi štiri poti: pravi ljubljenček, še vadimo, zaenkrat je dovolj, zaključimo zgodbo — [`CHAPTERS_SPEC.md`](../product/CHAPTERS_SPEC.md) §4a.

**Fazo 2 se da kupiti samostojno, kadarkoli** (David 5. 12. 2026), tudi brez 12-tedenskega izziva — torej tudi za družine, ki psa že imajo.

Družina ima lahko **oboje hkrati** (npr. pravi pes, mlajši bratec še vadi z virtualnim) — dva zavihka. Naročnina na Fazo 2 lahko vključuje popust na poglavja ali eno brezplačno; **poglavja Faze 2 ne vključujejo** (igra za otroka in orodje za starše sta različni stvari za različne ljudi).

### Partnerski priročnik ob certifikatu (*načrt*)

Ob certifikatu družina dobi **priročnik »Kaj zdaj?«** s partnerji za korake **pred nakupom** pravega psa — vir prihodka iz napotitev (provizija / CPA / plačana uvrstitev; model po partnerju):
- posvojitev iz zavetišča,
- preverjeni vzreditelji,
- prijava v šolo za mladičke,
- »začetni paket« (oprema za prihod psa).

**Zavarovanje in hrana sodita v Fazo 2** (ko družina že ima psa), ne v priročnik. Priročnik nadomesti in razširi dosedanjo idejo »B2B affiliate — QR kupon ob certifikatu« (§3). Otrokovi osebni podatki partnerjem ne gredo nikoli; napotitev naredi starš. Partnerji še niso izbrani; stiki v preglednici »PetPrep – partnerski kontakti« ([`REVENUE_MODELS.md`](REVENUE_MODELS.md) §4).

## 4. Lijak (funnel)

1. **Oglas** (Meta: "Pet adoption" + starši otrok 7–12; TikTok / Shorts z AI videi) → hook: "Ne kupujte otroku psa, dokler ne podpiše te pogodbe."
2. **Lead magnet "Pet Promise Reality Check"** — brezplačno spletno orodje: otrok izbere pasmo, odgovarja na ostra vprašanja ("Boš vstal ob 6:00, ko sneži?") → "Real World Burden Score" → PDF pogodba ("14 ur dela na teden, 1.200 € na leto. Podpiši.") → email.
3. **Handoff** na zahvalni strani: "Mislite, da bo zdržal dlje kot 2 tedna? Preizkusite ga v 12-tedenskem simulatorju."
4. **Mom-influencerji** (UGC, plačilo po uspešnosti: 1 € / lead, 20 % od prodaje) po skripti Before & After.
5. **Gverilski marketing** v FB skupinah, **#PetPrepChallenge** (deljenje zelenega semaforja), **waitlist** "prvih 500 družin".

## 5. Enotna ekonomika (predpostavke iz dokumentov)

| Postavka | Vrednost |
|---|---|
| CPA lead (lead magnet) | 1,50 € |
| Lead → nakup | 10 % |
| CAC | 15,00 € |
| Cena core | 49,99 € |
| Backend (15 % × 19,99 € + »Želje«) | +3,00 € *(predpostavka; »Želje« še brez meritev)* |
| AOV | 52,99 € |
| ROAS (front-end) | ~3,5× |

**Kar v izračunu manjka (dopolniti pred pitch deckom):**
- Provizija App Store / Google Play (15 % small business program, sicer 30 %) **ali** spletna prodaja (Stripe ~1,5–3 %).
- DDV (SI 22 %) — 49,99 € s DDV = 40,97 € neto.
- Strošek AI medijev na psa (fal.ai), strežnik, push, RevenueCat (od določenega prometa 1 %).
- Refundacije in garancija (100 € izplačila).
- Realni benchmark: 10 % lead→sale je optimistično za 49,99 € (hladen promet); validirati na waitlisti.

### 5a. Projekcija prihodka na družino s poglavji in priročnikom (predpostavke, 5. 12. 2026)

> Samo scenarij za odločanje, nič izmerjenega. Neto = cena brez DDV (SI 22 %) in brez provizije trgovine (15 %). Faza 2 ni vključena (naročnina, ki jo lahko kupi tudi družina brez izziva — R1 v [`REVENUE_MODELS.md`](REVENUE_MODELS.md)). Mediji poglavij so skupni na pasmo + barvo + fazo, zato je strošek na dodatno družino ≈ 0 (CHAPTERS_SPEC §5).

| Na 100 družin, ki kupijo poglavje 1 | Danes | Previdno | Optimistično |
|---|---|---|---|
| Poglavje 1 (49,99 € → 34,83 € neto) | 3.483 € | 3.483 € | 3.483 € |
| Poglavje 2 (19,99 € → 13,93 € neto) — delež kupcev | — | 20 % → 279 € | 40 % → 557 € |
| Poglavje 3 (14,99 € → 10,44 € neto) — delež kupcev | — | 10 % → 104 € | 20 % → 209 € |
| Priročnik ob certifikatu (napotitev; povpr. 20 € provizije) — delež družin | — | 10 % → 200 € | 20 % → 400 € |
| **Neto na družino** | **34,83 €** | **40,66 € (+17 %)** | **46,49 € (+33 %)** |

Kaj potrdi ali ovrže predpostavke: delež staršev, ki ob certifikatu izbere »Še ne« (vprašanje ob certifikatu to izmeri), konverzija ponudbe poglavja 2 in prve pogodbe s partnerji priročnika. Največji vzvod ostaja Faza 2 (ponavljajoč se prihodek, tudi za družine brez izziva). 5-letna simulacija s tremi scenariji (vključuje Fazo 2, želje, partnerje in stroške): [`REVENUE_SIMULATION_5Y.md`](REVENUE_SIMULATION_5Y.md).

## 6. KPI-ji za MVP

- CPA (cilj < 1,50 € za lead), konverzija na plačilo, **D1 / D7 retencija otrok**, delež dni z vsemi rutinami, delež staršev, ki odprejo dashboard ≥ 3× / teden, game-over rate (to je *feature* — visok osip potrjuje tezo, a starš mora to doživeti kot vrednost).

## 7. Odločitve

### Sprejete (David, 2. 10. 2026)

| # | Odločitev |
|---|---|
| B1 | **Kanonski model: 12-tedenski PetPrep izziv za 49,99 €** ~~s 7-dnevnim brezplačnim preizkusom~~ — *preizkus odstranjen 8. 10. 2026 (M3-13, glej P11).* |
| B1a | **Mešanček ostane vedno brezplačen** (free tier za vedno). Plačljiv izziv je nadgradnja, ne edini način uporabe. *Predlog za zamenjavo (David 7. 12. 2026, osnutek — še ne velja): 7-dnevni preizkus namesto brezplačnega mešančka, [`TRIAL_SPEC.md`](../product/TRIAL_SPEC.md).* |
| ~~B3~~ | ~~Preizkus traja 7 dni in sovpada s "Puppy Promoter" momentom → paywall na 7. dan.~~ **Nadomeščeno z P11 (8. 10. 2026):** paywall je pred začetkom izziva; Puppy Promoter značka (7. dan) ostane del plačanega izziva. |
| L1 | Jezik aplikacije: **angleščina (privzeto) + slovenščina**; ostali jeziki kasneje. |

### Sprejete (David, 7. 10. 2026 — podrobno [`PAYMENTS_SPEC.md`](../product/PAYMENTS_SPEC.md))

| # | Odločitev |
|---|---|
| P1 | **Nakup = en 12-tedenski izziv za enega psa**, vsak nov izziv (nov otrok ali nov pes) znova 49,99 €. V trgovinah **consumable** `petprep_challenge_12w` (RevenueCat); strežnik vodi, kateremu psu pripada. **B7 rešen.** |
| ~~P2~~ | ~~7-dnevni brezplačni preizkus se začne **ob rojstvu psa** (podpis pogodbe), samo za pse na izzivu.~~ **Nadomeščeno z P11.** |
| P3 | Brez nakupa se igra **ustavi** (pes čaka zaklenjen kot pri hard stopu, napredek ostane), dokler starš ne kupi — od P11 že ob rojstvu. |
| P4 | **Razmejitev spodaj potrjena**: mešanček brezplačen za vedno (peskovnik brez 12-tedenskega programa); izziv = program, Border Collie, certifikat, celotna zgodovina, personaliziran AI pes. |

### Sprejete (David, 8. 10. 2026, 10:28 — M3-13)

| # | Odločitev |
|---|---|
| P11 | **7-dnevnega brezplačnega preizkusa izziva ni več.** Brezplačni mešanček je brezplačni preizkus PetPrepa; **12-tedenski izziv se začne z nakupom** (49,99 € na psa, enkratno, brez naročnine). Pes na izzivu čaka zaklenjen od rojstva (podpis pogodbe), dokler starš ne kupi; kupi lahko tudi prej. 12 tednov začne teči ob nakupu. V produkciji velja od 8. 10. 2026 (beta, ~20 testerjev plačuje v sandboxu). **Posledica za trženje:** spletna stran, opisi v trgovinah in vsi materiali, ki obljubljajo »7 dni brezplačno«, se morajo popraviti (seznam v `HANDOFF.md`). |

### Sprejete (David, 10. 11. 2026 — U1–U5 zgrajeno in pri uporabnikih od 11. 11. 2026; podrobno [`FREE_PET_UPGRADE_SPEC.md`](../product/FREE_PET_UPGRADE_SPEC.md))

| # | Odločitev |
|---|---|
| U1–U3 | **Nadgradnja brezplačnega ljubljenčka v izziv** *(zgrajeno 11. 11. 2026, PR 1 / ROADMAP M6-U01 — pri uporabnikih od 11. 11. 2026)*: starš lahko mešančka ali domačo mačko, za katerega otrok že skrbi, nadgradi v 12-tedenski izziv **z istim ljubljenčkom** (ime, videz, starost, naučeni ukazi ostanejo). **49,99 €, isti izdelek** `petprep_challenge_12w` — v trgovinah ni novega izdelka. 12 tednov teče od nakupa; dnevi pred nakupom ne štejejo v oceno in certifikat — razen če starš ob nakupu izbere »Obdrži dosedanjo oceno« (U7, M6-U03, 15. 11. 2026: starš izbere, ali se ocena skrbi obdrži ali začne na novo). |
| U4–U5 | *(zgrajeno 11. 11. 2026, PR 2 / ROADMAP M6-U02 — pri uporabnikih od 11. 11. 2026)* Izbira »mešanček + izziv« že ob ustvarjanju (samo nove aplikacije; nadomesti pravilo M5-F03 »izziv samo s plačljivo pasmo«; ista cena 49,99 €, ob rojstvu čaka na nakup) in en opomnik staršu 7. dan, ko je otrok skrbel vsaj 5 od prvih 7 dni. Učinek na konverzijo še ni izmerjen. |

### Razmejitev brezplačno / plačljivo (potrdil David 7. 10. 2026, P4)

| | Mešanček (free, za vedno — brezplačni preizkus) | 12-tedenski izziv (49,99 €, začne se z nakupom) |
|---|---|---|
| Simulacija psa, 4 metrike, akcije, koraki | ✓ | ✓ |
| Eskalacija, bolezen, game over, hard stop, tihe ure | ✓ | ✓ |
| Starševska nadzorna plošča (živo) | ✓ (zgodovina 7 dni) | ✓ (celotna zgodovina, tedenska poročila) |
| AI video psa | statični nabor videov | personaliziran AI pes (Pet DNA) |
| Border Collie (zahtevna pasma) | – | ✓ |
| 12-tedenski program s starostjo in ciljem | – (neomejen "peskovnik") | ✓ |
| Puppy Promoter značka (7. dan), Certifikat odgovornosti (12. teden) | – | ✓ |
| Bonusi (Real Cost kalkulator, Breed Matchmaker, fizična licenca) | kalkulator kot lead magnet na webu | ✓ |
| Breed Downgrade reset | ✓ | ✓ |
| Second Chance reset (19,99 €) | – | po MVP |

> **Nadgradnja istega ljubljenčka (David 10. 11. 2026; zgrajeno in pri uporabnikih od 11. 11. 2026):** brezplačni mešanček ali domača mačka lahko preide iz levega stolpca v desnega **z istim ljubljenčkom** — 49,99 €, isti izdelek, 12 tednov od nakupa ([`FREE_PET_UPGRADE_SPEC.md`](../product/FREE_PET_UPGRADE_SPEC.md), PR 1 / M6-U01). **Zakaj je to pomembno:** otrok se na brezplačnega ljubljenčka naveže (ime, videz, naučeni ukazi, stvari iz »Želja«), zato je nadgradnja naravna točka konverzije — do 11. 11. 2026 je moral starš za izziv začeti z drugo, pasemsko živaljo, in brezplačni ljubljenček je bil slepa ulica. Konverzija nadgradnje še ni izmerjena; stran »Lijak« jo bo štela ločeno od nakupov z novim ljubljenčkom (VALIDATION_PLAN §4.1). Funkcija je od 11. 11. 2026 v aplikaciji uporabnikov; spletna stran in opisi v trgovinah se zdaj lahko posodobijo (spec §7).

Tehnično (RevenueCat, **odločeno 7. 10. 2026, P1**): produkt **consumable** `petprep_challenge_12w` (49,99 €) — vsak nakup postane »kredit izziva« družine na strežniku, ki se dodeli enemu psu (`challenge_credits`, M3-11). Brezplačnega preizkusa izziva od 8. 10. 2026 ni (P11; prej strežniški `pets.trial_ends_at` = rojstvo + 7 dni, zdaj = rojstvo). Naročnina ni izbrana.

### Še odprte

| # | Vprašanje | Priporočilo orkestratorja |
|---|---|---|
| B2 | IAP v aplikaciji vs. spletni checkout | Oboje: web checkout (lead magnet → Stripe → aktivacijska koda) za oglase; IAP v aplikaciji za organske prenose |
| B4 | Prvi trg | Slovenija + Hrvaška za validacijo (nizek CPM), nato DE / AT / UK |
| B5 | Garancija 100 € | Obdržati v copyju, pogoje pravno preveriti |
| B6 | Mr. Pet partnerstvo | Pogovor po prvih 50 certifikatih |
| B8 | **Prihodek na družino in strošek AI po koncu izziva** *(odprto za debato, David 5. 12. 2026: »zaenkrat naj ostane tako kot je«)*. (1) Ljubljenček po 84 dneh živi in se stara naprej, zato sčasoma doseže naslednje življenjske faze; vsak set medijev (≈ 18–20 $ na fazo pri psu: 11 slik + 93 s Kling 3.0 Pro po 0,14 $/s, fal cena 5. 12. 2026) se naredi enkrat na pasmo + barvo + fazo, ko ga prvi ljubljenček doseže → zgornja meja ≈ 75–80 $ na pasmo + barvo za vse 4 faze, ne glede na število kupcev. (2) David: zaslužek na družino je verjetno premajhen (100 družin ≈ 5.000 € bruto pri 49,99 €). | Ne spreminjati zdaj. **Predlagani odgovor (David 5. 12. 2026): poglavja + partnerski priročnik ob certifikatu, §3a** (smer; spec `CHAPTERS_SPEC.md`; **jedro poglavja 2 na strežniku zgrajeno 6. 12. 2026, M6-C01** — staranje se po koncu poglavja ustavi, aplikacija še ne). Ob ponovni debati pretehtati še: ustavitev staranja / novih faz po koncu izziva, plačljivo nadaljevanje po 12 tednih (naročnina ali paket), višjo ceno izziva, več želja (Želje) in Fazo 2 (§12 PRODUCT_SPEC). |
| B9 | **Enkratni paket »Vse v enem«, 99 €** (David 26. 12. 2026: »meni to ustreza ja«). Ta potrditev velja za **prvo različico**: vsa tri poglavja in 12 mesecev »Moj pravi ljubljenček« s klepetom, en ljubljenček, brez klicev, enkraten nakup brez samodejnega podaljšanja. Ocena: 99 € → ≈ 69 € po DDV 22 % in 15 % provizije. | **Novejši predlog, David nanj še ni odgovoril:** tri poglavja + **6 mesecev** »Moj pravi ljubljenček«, ki začnejo teči šele, ko družina dobi pravega ljubljenčka. Razlog: poglavja skupaj trajajo 26 tednov in posamično (49,99 € + paket 29,99 €) stanejo 79,98 €, zato bi družina brez pravega ljubljenčka pri prvi različici plačala več za nekaj, česar ne uporablja. Ne graditi pred odgovorom. |
| B10 | **Višje mesečno plačilo** (Davidova zamisel 26. 12. 2026: okoli 30–50 € na mesec) | Samo ideja. Predlog: 19,99 € na mesec brez vezave kot poznejši preizkus. **Pogoj (David 26. 12. 2026): vsak način plačila mora delovati povsod po svetu, v App Store in Google Play.** Zato obroki z 12-mesečno vezavo odpadejo (Google jih ponuja samo v Braziliji, Franciji, Italiji in Španiji). |
| B11 | **Drugi ljubljenček ali izziv za brata oziroma sestro za 29,99 €** namesto 49,99 € | Samo ideja, David je še ni potrdil. Predlog: odločitev, ko prve družine končajo izziv (konec marca 2027) in vidimo, koliko jih želi naprej. |
| ~~B7~~ | ~~Non-consumable + strežniški trial vs. naročnina z IAP trialom~~ | **Rešeno 7. 10. 2026 (P1):** consumable na psa + strežniški trial (trial odstranjen 8. 10. 2026, P11) |

## 8. Prihodnji materiali (orkestrator lahko pripravi)

- Pitch deck (investitorji / pospeševalniki), one-pager.
- Landing page + waitlist, lead magnet (spletno orodje + PDF pogodba).
- Oglasne kreative in copy (Meta, TikTok), skripte za influencerje.
- Finančni model (Sheets) s scenariji.
- Politika zasebnosti in pogoji (osnutek za pravnika).
