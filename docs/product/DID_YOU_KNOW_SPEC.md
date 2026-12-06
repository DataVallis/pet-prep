# M5-R09 — »Ali si vedel?« in vodnik po pasmi (specifikacija)

> **Stanje:** specifikacija Claude (UI/UX), 9. 10. 2026; Davidove odločitve v §0 (9. 10. ~18:30). Pripravljena za gradnjo po fazah (§8).
> Vizualni osnutek zaslonov: Design artefakt »PetPrep – Ali si vedel?« (https://claude.ai/artifact/GUN5K41zxL36VCkTNUmdDJ), CGP v2 »Grafit in meta«.
> Zanimivosti na osnutkih so **resnične**, iz `docs/research/dog-data/sources.md` (S1 FCI, S4 AKC, S5 Royal Kennel Club, S7 PDSA, S15 Dogs Trust).

## 0. Odločitve (David, 9. 10. 2026 ~18:30)
1. **Pogostost okna pri otroku: 2-krat na teden** (samo od sebe), ob »mirnem trenutku« (§3.2). Ostale zanimivosti otrok najde sam v »Moja pasma« (oznaka »Novo«).
2. **Zbirka »8 od 40«: da, brez zaklepanja** — vse je vedno berljivo.
3. **Starš vidi samo pasme svoje družine** (ne vseh podprtih pasem).
4. **Zdravje: brez veterinarskega pregleda.** Zdravstvene zanimivosti (samo starš) imajo vir kot vse ostale in jasno opombo »Informativno, ni veterinarsko preverjeno. Za zdravje vašega ljubljenčka vprašajte veterinarja.« Ne »pijanec plota« — vir in citat sta obvezna, veterinar pa ni.
5. **Mešanček in domača mačka:** brez tega (David). Splošne »pasje / mačje« zanimivosti brez pasme — morda kasneje (*načrt*, ne v M5-R09).

## 1. Namen
- Otrok med skrbjo izve resnične stvari o **svoji** pasmi — in razume, **zakaj** se ljubljenček v igri obnaša tako (»Border collie potrebuje 2+ uri gibanja → zato je tvoj cilj 12.000 korakov«). To je jedro: zanimivost razloži pravilo igre.
- Starš dobi zaupanja vreden vodnik po pasmi z viri — tudi kot pomoč pri odločitvi za pravo žival (Faza 2).
- Brez novih stroškov AI: slika je že obstoječa slika ljubljenčka (AI mediji, M4).

## 2. Kdo in kaj
| | Otrok (temni simulator) | Starš (svetli pregled) |
|---|---|---|
| Okno »Ali si vedel? / Ali ste vedeli?« | Spodnji list (bottom sheet) čez glavni zaslon, **2-krat na teden** | **Ni okna.** Mirna kartica na zavihku Pregled; »Naslednja« pokaže drugo |
| Baza znanja | Vrstica »Ali si vedel?« v oknu Nastavitve (zobnik) → zaslon **Moja pasma** | Kartica → **Vodnik po pasmi**; tudi vrstica »O pasmi« v podrobnostih otroka |
| Vsebina | Kratko, otroški ton, brez zdravstvenih tveganj | Vse kategorije + **Zdravje** (z opombo »ni veterinarsko preverjeno«), vir pri vsaki zanimivosti, preklop »Kar bere otrok« |
| Pasme | Samo pasma njegovega ljubljenčka | Samo pasme ljubljenčkov družine |

**Samo pasemske živali** (danes border collie, maine coon). Mešanček in domača mačka: ni gumba, ni okna, ni kartice — nič praznega.

## 3. Otrok
### 3.1 Vstopa (osnutek »Otrok · vstopa na glavnem zaslonu«)
1. **Vrstica »Ali si vedel?«** (ikona knjige) v oknu **Nastavitve** (zobnik v zgornji vrstici), za »Kako skrbim«. Drobna malinasta pika = neprebrana zanimivost — na vrstici **in** na zobniku v zgornji vrstici (edini malinast poudarek na zaslonu, po CGP); bralnik zaslona pri zobniku reče »Nastavitve, nove zanimivosti o tvoji pasmi«. **David 28. 11. 2026:** gumb knjiga ni več v zgornji vrstici (stiskal je ime in razpoloženje ljubljenčka).
2. **Čip »Nekaj novega o tvoji pasmi«** nad vrstico gumbov skrbi na dan, ko je okno na vrsti, pa se še ni odprlo samo (trenutek ni bil miren). Dotik odpre list. Čip izgine po branju ali ob polnoči (družinski čas); okno se prestavi na naslednji dan.
   **David 13. 10. 2026 (možnost A):** dotik čipa **šteje kot okno tega dne** — aplikacija zabeleži `shown` (če strežnik zavrne, se zanimivost vseeno odpre, ker jo je otrok sam želel), zato čip in samodejno okno skupaj ostaneta **največ 2-krat na teden**. Čip je viden **samo**, ko strežnik pravi, da je danes dan okna in ga še ni bilo (`may_auto_show` in ne `shown_today`); sicer ne. Okno, ki ga strežnik zabeleži, a se zaradi spremembe trenutka (igra, zaklep) ne odpre, porabi eno tedensko okno — ta dan ostane dosegljivo prek čipa.
   **Prebrano:** zanimivost šteje kot prebrana, ko se okno pokaže (David 13. 10. 2026).

### 3.2 Kdaj se okno odpre samo (»miren trenutek«)
**2-krat na teden** (David): v vsakem tednu izziva dva dneva »na vrsti«, vsaj 2 dni narazen (npr. 2. in 5. dan tedna od rojstva ljubljenčka). Na tak dan veljajo vsi pogoji hkrati:
- ta teden se še ni pokazalo 2-krat, ljubljenček je **pasemski** in ima **sliko**;
- otrok je pravkar **uspešno opravil skrb** (nahranil, napojil, počistil, sprehod/igra končana) — zanimivost je nagrada, ne prekinitev;
- vse metrike ≥ 50 %, ni odprtega nereda, ni zaklepa (plačilo, bolezen, hard stop), ni mini-igre / šolanja / prekrivnega okna, niso tihe ure;
- ne prvi dan izziva (otrok se uči osnov) in ne v prvih 10 s po odprtju aplikacije.
Če pogoji niso izpolnjeni do konca dneva, ostane le čip (§3.1) — nič se ne izgubi.

### 3.3 Kartica (osnutek »Otrok · kartica«)
Spodnji list, zaobljen 30 px, zatemnjeno ozadje (video ljubljenčka še vedno slutiš zadaj):
- **okrogla slika lastnega ljubljenčka** z metinim obročem (trenutna življenjska faza),
- oznaka **»ALI SI VEDEL?«** (eyebrow, meta) + »Pasma · kategorija«,
- **dejstvo** kot naslov (Bricolage 28 px, ≤ 120 znakov),
- **»zakaj je to pomembno zate«** (18 px, ≤ 140 znakov) — povezava s pravilom igre, kadar obstaja,
- vir v eni vrstici (»Vir: The Royal Kennel Club«) — tudi otrok vidi, da ni izmišljeno,
- napredek »8 / 40« s tanko metino črto (zbirka brez zaklepanja),
- **»Super!«** (meta, glavni) in **»Več o moji pasmi«** (obroba) → zaslon Moja pasma.
Zapre se s potegom navzdol ali »Super!«. Brez zvoka, brez konfetov (miren vmesnik, CGP). Dostopnost: `role=dialog`, naslov kot oznaka, VoiceOver prebere dejstvo in vir.

### 3.4 Moja pasma (osnutek »Otrok · Moja pasma«)
- glava: slika ljubljenčka, eyebrow »Ovčarski pes · Velika Britanija«, ime pasme (h1);
- **3 hitra dejstva** v ploščicah (»2+ h gibanja na dan«, »13 let običajno živi«, »53 cm visok samec«) — vsako z virom ob dotiku. **David 13. 10. 2026: zdaj brez ploščic;** dodamo jih kasneje kot posebna polja z virom in citatom, skupaj z manjkajočimi viri (ROADMAP M5-R09);
- **iskanje** (»Išči med zanimivostmi«) + čipi kategorij (Vse, Gibanje, Značaj, Telo, Izvor, Nega …);
- napredek »Prebral si 8 od 40«;
- seznam kartic; neprebrane z oznako **»Novo«**. Dotik odpre isto kartico kot §3.3.
Vse zanimivosti so berljive takoj (brez zaklepanja); »Novo« samo vodi pozornost.

## 4. Starš
### 4.1 Kartica na Pregledu (osnutek »Starš · kartica na pregledu«)
- Bela kartica pod karticami otrok: slika ljubljenčka, **»ALI STE VEDELI?«** (mint-text), pasma · kategorija, dejstvo (16 px), vir, gumba **»Vodnik po pasmi«** (grafit) in **»Naslednja«**.
- Starš je ne more zamuditi, a ga nikoli ne prekine (brez okna, brez potisnih obvestil).
- Več pasemskih ljubljenčkov v družini: kartice se izmenjujejo po dnevih.

### 4.2 Vodnik po pasmi (osnutek »Starš · vodnik po pasmi«)
- glava: slika, »FCI št. 297 · skupina 1«, ime pasme, »Luna (Maja) · 40 preverjenih zanimivosti«;
- preklop **»Za starše« / »Kar bere otrok«** (starš vidi, kaj je otrok že prebral — pogovor za mizo);
- kategorije, tudi **Zdravje** in **Družina** (samo starš); pri vsaki zanimivosti o zdravju opomba »Informativno, ni veterinarsko preverjeno. Za zdravje vašega ljubljenčka vprašajte veterinarja.«;
- vsaka kartica ima **vir** (ime ustanove; dotik odpre povezavo);
- spodaj: »Vsaka zanimivost ima preverjen vir. Ste našli napako? Sporočite nam.« (e-pošta podpori).
- Vstop tudi iz podrobnosti otroka (vrstica »O pasmi«). Nov zavihek ni potreben (spodnja vrstica ostane Pregled / Nadzor).

## 5. Vsebina — kdo napiše in kdo preveri
**Pravilo: nič brez vira. Kar ni preverjeno, se ne prikaže.**
1. **Zbiranje (Claude, raziskovalni agent):** samo iz virov razreda A/B v `docs/research/*/sources.md` (FCI, kinološke zveze, veterinarske ustanove, recenzirane raziskave) — za vsako zanimivost **dobesedni citat**, URL, ID vira, zanesljivost. Nove pasme dobijo najprej svoj `sources.md`.
2. **Pisanje (Claude):** EN + SL, dve ravni (otrok / starš), kategorija, povezava s pravilom igre, kadar obstaja. Brez pretiravanja, brez »najboljši / vedno / nikoli«, številke iz vira.
3. **Neodvisno preverjanje (drugi AI agent, ki besedila ni napisal):** vsako zanimivost primerja s citatom; vse, kar citat ne pokrije, zavrne.
4. **Odobritev (David):** v administraciji (Filament) stanje `osnutek → preverjeno → odobreno`; v aplikaciji samo `odobreno`. Brez veterinarskega pregleda (David 9. 10.); zdravstvene zanimivosti nosijo opombo »ni veterinarsko preverjeno«.
5. **Obseg:** ~40 zanimivosti na pasmo (12 tednov × ~3 na teden), ~20 % s povezavo na pravilo igre. Nove zanimivosti se dodajo v administraciji, **brez nove gradnje aplikacije**.
6. **Osnovne zanimivosti za vsako pasmo (M5-R09e, David 27. 11. 2026: »za vse pasme rabimo facts … na strani mamo za vsako pasmo polno podatkov«):** `scripts/generate-breed-facts.mjs` iz podatkov registra pasem (isti, kot jih kaže petprep.si) in njihovih dobesednih citatov sestavi 1–9 zanimivosti na pasmo po stalnih stavkih EN + SL: gibanje na dan, nega dlake, velikost, država izvora, dolžina dlake, višina, teža, življenjska doba, konec rasti. Zanimivost nastane **samo, če citat sam pove vse, kar pove stavek** (vsaka številka z enoto, beseda kategorije); drugače je ni. Namesto drugega AI agenta (točka 3) te stavke preveri skripta in njen test — velja samo za te šablonske stavke. Brez zdravja, brez Corenove lestvice (vir Wikipedija), brez median; življenjska doba do 10 let je samo za starša. Bogatejše zanimivosti (značaj, zgodovina, šolanje) ostanejo ročno delo po točkah 1–4 in se dodajajo pasmo za pasmo. **Te osnovne zanimivosti se odobrijo same ob uvozu (M5-R09f, David 27. 11. 2026 »ja«)** — podatki so že javno na petprep.si; ročno napisane zanimivosti David še naprej odobri v administraciji (točka 4). Osnovna zanimivost, ki jo David v administraciji vrne v osnutek, ostane osnutek, dokler se njeno besedilo ne spremeni.
Kategorije: Izvor, Telo, Značaj, Gibanje, Prehrana, Nega, Šolanje, Družina (starš), Zdravje (starš).

## 6. Zasebnost in otrok
- Nobenih osebnih podatkov v vsebini; stanje »prebrano« je vezano na otrokov profil, brez analitičnega SDK.
- Ime ljubljenčka (M5-R08) samo kot oznaka, nikoli v stavku zanimivosti.
- Brez povezav ven za otroka (vir je besedilo, povezava samo pri staršu).

## 7. Technical design (English, draft)
- **Data:** `breed_facts` (id, breed, category, audience `child|parent`, `title_{en,sl}`, `why_{en,sl}` nullable, `source_id`, `source_name`, `source_url`, `quote`, `game_rule_key` nullable, `sort`, `status` draft|verified|approved, `verified_by`, `approved_by`, timestamps). `breed_fact_reads` (user_id, fact_id, read_at; unique). `breed_fact_shows` (user_id, pet_id, program_week, local_date) for "max two auto-shows per program week, ≥ 2 days apart" across devices.
- **API:** `GET /api/breeds/{breed}/facts` (approved only; child gets `audience=child`; parent gets both + sources); `POST /api/breed-facts/{fact}/read`; `GET /api/child/fact-of-the-day` → next unread approved fact (order: `sort`, life-stage relevance, game-rule facts tied to recent actions first) + `may_auto_show` (server-side cap: 2 per program week, ≥ 2 family-local days apart). Breeds without approved facts (mutt, domestic cat) → 404 / empty → app hides every entry.
- **Admin:** Filament `BreedFactResource` with the status workflow, source fields required before `verified`, preview of child and parent card.
- **App:** `modules/breedFacts/` (calm-moment rule as a pure function, tested with fake timers), `FactSheet` (child bottom sheet), `BreedGuideScreen` (child dark / parent light), parent `FactCard` on the dashboard; image = the pet's current stage image from `PetMediaView` sources (no new AI calls). i18n EN + SL; facts come localized from the API.
- **Tests:** Pest (approved-only, audience filter, weekly cap of 2 + 2-day gap, mutt/cat empty, read idempotent, parent sees only the family's breeds, health facts carry the not-vet-reviewed flag); Jest (calm-moment conditions incl. lock / mess / quiet hours / overlays, chip vs sheet, no entry for mutts).

## 8. Faze
1. **R09a vsebina:** 40 + 40 zanimivosti (border collie, maine coon), preverjanje, Davidova odobritev.
2. **R09b strežnik + administracija.**
3. **R09c otrok** (okno, čip, Moja pasma).
4. **R09d starš** (kartica, vodnik; samo pasme družine) — *zgrajeno 2026-12-06 (app only; »Naslednja« označi prikazano zanimivost kot prebrano za starša; glava vodnika brez »FCI št. · skupina«, ker API tega podatka z virom nima).*
