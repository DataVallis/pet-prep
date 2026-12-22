# Okrevanje po bolezni — lekcija, naloga veterinarja, rehabilitacija (M6-V)

> **Odločil David, 8. 12. 2026** (pogovor po tem, ko je Suki zbolela in je ocena 70 postala nedosegljiva: »Pa zdaj ni šans da dosežem 70 … zakaj bi se še trudil?«).
> David: »lekcija – kviz že med tem ko je pri vet … 3 točke, če je vse pravilno … veterinarjeva naloga 3 točke, rehabilitacija 3 točke. In to je to. 1 točko zmeraj zgubi, 9 pa jih lahko dobi nazaj, če ustreza vsem pogojem.«
> »Mora biti kot tisto ko so kakci, luža, ko počistiš … v takem stilu, brez generacije novih videjev.«
> »Preveč lahko tudi ne sme bit, da bojo vrgli psa k vet, ker ne bojo skrbeli, pol bojo pa kviz rešli pa bo all good.«
> Podrobnosti, ki jih David ni določil, so označene *(Claude)*.

## 1. Pravilo točk

- Bolezen še vedno stane **−10** (PRODUCT_SPEC §11.2).
- Vsaka bolezen ima svoje **okrevanje** s tremi deli, vsak vrne največ **3 točke**:
  1. **Lekcija pri veterinarju** (kviz) — 3 točke, samo če so **vsi** odgovori pravilni.
  2. **Naloga veterinarja** — 3 točke, če je izpolnjena v vseh 3 dneh okrevanja.
  3. **Rehabilitacija** (zdravilo zjutraj in zvečer) — 3 točke, če je dano **vseh 6** odmerkov pravočasno.
- Najmanjša kazen bolezni je torej **−1**, največja −10. Delnih točk znotraj dela ni (vse ali nič) *(Claude — tako ni »skoraj« in preprosto razloži otroku)*.
- Ocena otroka (§11.2): namesto `−10 × bolezni` velja `− Σ (10 − vrnjene točke te bolezni za tega otroka)`. Lekcija je **otrokova** (vsak otrok skupnega ljubljenčka reši svojo); naloga in rehabilitacija sta **skupni** in veljata vsem otrokom, ki so takrat skrbeli za ljubljenčka *(Claude — skrb je skupna, znanje osebno)*. Ocena ljubljenčka (brez otroka) šteje lekcijo, če jo je opravil kateri koli otrok.
- Certifikat (§11.3) uporablja isto oceno. Zapiše se ob koncu izziva; okrevanje, ki takrat še teče, šteje s točkami, ki so takrat že vrnjene *(Claude)*.

## 2. Zakaj zanemarjanje »s kvizom« ne obrne *(David: ne sme biti prelahko)*

- Kviz sam vrne le **3 od 10**. Ostalih 6 vrne samo **dejanska skrb v naslednjih 3 dneh**.
- Vsaka bolezen stane vsaj 1 točko, tudi ob popolnem okrevanju; tri bolezni = vsaj −3.
- **Nova bolezen med okrevanjem** prekine nalogo in rehabilitacijo prejšnje bolezni (0 točk za oba dela).
- Lekcija: največ **3 poskusi**, med poskusi vsaj **1 ura**, vsak poskus nova naključna vprašanja in premešani odgovori; strežnik oceni, pravilni odgovori se pokažejo šele po koncu poskusa. Rešuje samo otrok na svojem profilu.
- Lekcija je na voljo od začetka bolezni do **24 ur po vrnitvi od veterinarja**, nato poteče.

## 3. Lekcija pri veterinarju

- Otrok jo odpre na zaslonu »Tvoj kuža je pri veterinarju« (gumb »Lekcija pri veterinarju«). To je čas, ko sicer ne more ničesar.
- **5 vprašanj** z izbiro (3 ali 4 odgovori): **3 o vzroku bolezni** (packa / sprehod), **2 o splošni skrbi** za to vrsto (pes / mačka). Po vsakem poskusu kratka razlaga za vsako vprašanje (»Kaj sem se naučil«).
- Vprašanja so v zbirki na strežniku (`config/vet_lessons.php`), v jezikih aplikacije (SL, EN), vsako z virom. Za začetek: pes — packa 10, sprehod 10, splošno 10; mačka — packa / pesek 10, splošno 10.
- Brez AI medijev: kartice z besedilom in ikono.

## 4. Dnevi okrevanja

- Dan vrnitve od veterinarja kuža **počiva**. **Okrevanje traja naslednje 3 lokalne dni** ljubljenčka (časovni pas ljubljenčka) *(Claude — jasno »3 dni« in ni polovičnih dni)*.
- Hard stop ali zaklep do plačila med okrevanjem: odmerki in naloge v tem času so **opravičeni** (štejejo kot opravljeni). Game over konča okrevanje brez točk za ta dva dela.

## 5. Naloga veterinarja (3 točke)

Glede na vzrok bolezni:
- **Packa (higiena):** v 3 dneh okrevanja je **vsak nered** (kakec, luža, grizenje, praskanje, nered ob pesku) počiščen **v 1 uri** izven tihih ur. Če ni nobenega nereda, je naloga opravljena.
- **Sprehod:** v **vsakem** od 3 dni okrevanja pes doseže svoj dnevni cilj korakov.
- Otrok vidi nalogo kot kartico na zaslonu (»Naloga veterinarja: vsak kakec počisti v 1 uri · 2. dan od 3«).

## 6. Rehabilitacija — zdravilo (3 točke)

- V vsakem dnevu okrevanja **2 odmerka**: **zjutraj** v 2 urah po koncu nočnih tihih ur in **zvečer** v 2 urah pred začetkom nočnih tihih ur (brez tihih ur: 07:00–09:00 in 19:00–21:00) *(Claude)*. Odmerek se lahko da tudi med šolskimi tihimi urami, če je okno odprto.
- Ko je okno odprto, aplikacija pokaže **oznako »Čas za zdravilo«** na zaslonu (kot packa); otrok tapne in da zdravilo s prstom na risbi živali (brez novih videov, kot packe). Tap na obvestilo »Čas je za zdravilo« odpre okrevanje.
- **Dajanje je zares interaktivno (M6-V04, David 22. 12. 2026: »to sploh ni interaktivno«):** otrok zdravilo povleče na pravo mesto, drgne in iztiska; napačen poskus da samo namig. Po oddanem odmerku ostane »bravo« na zaslonu, dokler otrok ne pritisne »Nazaj«, obvestilo pa izgine s telefona. »Lažje kretnje« in bralnik zaslona dobijo gumbe.
- **Različna zdravila, kot jih res predpisujejo veterinarji** (David 8. 12. 2026: »naj bojo različne … ampule proti bolham, tablete … v tekoči obliki pa mu moraš špricnit v usta«). Vsak odmerek ima svojo obliko; razpored določi strežnik glede na vzrok in vrsto:
  - **Tableta** — kuža jo lahko **izpljune** (David: »ko veš da je težko dat tablete psom«). Če jo otrok da »golo«, jo kuža izpljune z verjetnostjo 1/2 in otrok poskusi znova; **zvijača: skrij jo v priboljšek** (povleci tableto v priboljšek, nato priboljšek v gobček) — takrat jo vedno pogoltne. Pri muci enako (pasta / žepek za tablete).
  - **Tekoče zdravilo z brizgo** — povleci konico v lice (za podočnik), nato **počasi** stiskaj (drži 2,5 s); spustiš prej → kuža izpljune, poskusi znova.
  - **Ampula proti bolham in klopom (spot-on)** — podrgni in razmakni dlako **med lopaticama** (glava / rep → namig), prinesi ampulo in jo drži, da se iztisne; samo enkrat v okrevanju (v resnici enkrat na mesec).
  - **Kapljice za uho** — povleci stekleničko k ušesu, nato **masiraj uho** (drgni s prstom).
  - **Kapljice za oko** — pripelji kapalko **od zgoraj**; od spredaj ali spodaj se žival umakne.
  - Razpored *(Claude)*: packa (pes) — tableta, tekočina, ampula, tableta, tekočina, tableta; sprehod (pes) — tableta, kapljice za uho, tekočina, kapljice za oko, tableta, tekočina; mačka — tableta, tekočina, ampula, kapljice za oko, tekočina, tableta.
  - Viri za način dajanja: VCA Animal Hospitals (»Giving Your Dog Pills«, »Administering Liquid Medication to Dogs«, »Applying Ear Medication«, »Administering Eye Medication«), navodila proizvajalcev spot-on pripravkov. To so poenostavitve za igro, ne navodila za zdravljenje.
- Ob odprtju okna en push otrokom (ne v tihih urah).
- **Zdravilo nikoli ne zaklene osnovne skrbi** (PRODUCT_SPEC §10.1: hrana, voda, čiščenje, sprehod).

## 7. Starš

- Na pregledu pri bolezni: »Okrevanje: lekcija ✓ · naloga 2/3 dni · zdravilo 4/6 → −10 + 6 = −4«.
- Ocena v poročilu in na certifikatu že upošteva vrnjene točke.

## 8. Odločeno pozneje

- (zaprto) **Pretekle bolezni:** okrevanje velja **samo za nove bolezni** od uvedbe naprej; pretekle ostanejo −10 (David, kartica 8. 12. 2026).

## 9. Technical design (English)

- `pet_recoveries` (one per illness): `pet_id`, `illness_started_at` (= `pet_status_periods.started_at`, unique with `pet_id`), `cause` (`hygiene` | `walk`), `returned_at`, `days_from` / `days_to` (local dates), `task_status` / `rehab_status` (`pending` | `active` | `passed` | `failed`), `ended_reason`.
- `pet_recovery_lessons` (one per child and recovery): `attempts`, `last_attempt_at`, `current` (question ids + shuffled options, server-only), `passed_at`.
- `pet_recovery_doses`: `recovery_id`, `slot` (1–6), `form` (`tablet` | `liquid` | `spot_on` | `ear_drops` | `eye_drops`), `opens_at`, `closes_at`, `given_at`, `given_by`, `excused`. The give interaction (spit-out, slow squeeze, …) runs in the app; the server records the dose and checks the form.
- Created in `EscalationService::triggerIllnessState` (cause known there); doses planned at recovery (`Pet::recoverFromIllnessIfDue` → decay tick); task / rehab judged by the decay tick after the last recovery day.
- Endpoints (child): `POST /api/child/pet/recovery/lesson/start`, `POST /api/child/pet/recovery/lesson/answer`, `POST /api/child/pet/recovery/dose`. The child pet state carries `recovery` (lesson availability, task progress, the open dose).
- `CareScoreService` replaces `ILLNESS_PENALTY × illnesses` with the per-illness net penalty.
