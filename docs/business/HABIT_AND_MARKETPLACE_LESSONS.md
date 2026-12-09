# PetPrep – kaj se naučimo od dveh uspešnih podjetij (aplikacija navade in tržnica za ljubljenčke)

> Raziskava 22. 11. 2026 (David je vprašal o poti do IPO). Številke so iz javnih virov (četrtletna poročila in borzni dokumenti obeh podjetij, tehnološki mediji). Imen podjetij namenoma ne navajamo (David 9. 12. 2026): A = učna aplikacija z zanko navade, B = tržnica varuhov in sprehajalcev psov. **Vsi predlogi so Claudovi – David o njih še ni odločil.** Povezano: REVENUE_MODELS.md (R1–R5), VALIDATION_PLAN.md, ACHIEVEMENTS_SPEC.md, CURIO_SERIES.md.

## 0. Ali lahko PetPrep pride do IPO (kratek odgovor)

Možno, a malo verjetno – kot pri skoraj vsakem startupu. Pogostejši izhod je prevzem (B: prevzem s strani sklada zasebnega kapitala, 2,3 mrd $). Za borzo bi potrebovali: prihodke v razredu ~100 M$ na leto, ki rastejo; **ponavljajoč se prihodek** (ne enkratni izziv); velik trg (ZDA + Evropa); dokazano ekonomiko enote; ekipo in več krogov kapitala (običajno 8–12 let). Pred tem trije dokazi: (1) družine plačajo izziv, (2) otroci ga dokončajo, (3) starši ostanejo po izzivu. Tretji odloča.

## 1. Podjetje A – model

**Posel**
- Freemium: brezplačna aplikacija je vrh lijaka, plača majhen del. FY2025: ~9 % uporabnikov plačuje in prinese 84 % prihodkov (naročnine 873 M$).
- Q3 2026: 64,9 M dnevno aktivnih (+29 %), 13,1 M naročnikov (+14 %), prihodki 309 M$; napoved 2026 ~1,22 mrd $.
- Paketi: Super, Super Family (do 6 računov – premik k družinskemu paketu dviguje prihodek). Max (AI) ukinjajo kot ločen paket; AI Video Call gre v Super, ker je strošek klica padel s ~0,30 $ na pod 0,01 $.
- Druge linije: oglasi (brezplačni uporabniki), lasten jezikovni test (certifikat), nakupi v aplikaciji.

**Marketing**
- ~80 % uporabnikov pride organsko (od ust do ust). Prodaja in marketing Q3 2026: 42,2 M$ (~14 % prihodkov).
- Trije sloji: (1) brezplačen produkt, (2) zanka navade – nizi (streaks), obvestilo »rešitev niza«, lestvice, nizi s prijatelji; DAU/MAU 41 %, (3) maskota na TikToku – zabava pred prodajo, kulturni »stunti«.
- Sistem stalnih A/B testov (»Green Machine«) je glavni vir rasti DAU. Partnerstva z otroškimi igrami pripeljejo nove uporabnike.

## 2. Podjetje B – model

**Posel**
- Dvostranska tržnica (lastniki ↔ varuhi/sprehajalci). Zasluži provizijo od vsake rezervacije: take rate 23,6 % (Q3 2023); lastnik plača pribitek, varuh odtegljaj.
- Prihodek je ponavljajoč, ker imajo pravi lastniki ponavljajoče potrebe (dopust, služba). Sezonskost: vrh poleti in nov.–dec.
- Q3 2023: prihodki 66,2 M$ (+30 %), bruto promet nad 1 mrd $ letno. Na borzo 2021 (SPAC); **februarja 2024 ga je za ~2,3 mrd $ kupil sklad zasebnega kapitala** (~8,7× letni prihodki) – ni več na borzi. To je realna oblika izhoda za »pet« podjetje.
- Dodatno: napotitve na zavarovanja in izdelke, plačljiva orodja za ponudnike.

**Marketing**
- 43 % novih lastnikov prek priporočil (50 % v največjih mestih); lasten blog ~7 M obiskovalcev mesečno (SEO); plačano oglaševanje samo dopolnjuje.
- Zaupanje je produkt: garancija za rezervacije, sprejmejo ~15 % prijavljenih varuhov, 97 % ocen je 5 zvezdic, poročila s fotografijami  spodbujajo ponovne rezervacije.
- Rast mesto za mestom (lokalna gostota), algoritem ujemanja namesto dragega oglaševanja. Nadomestili so »sivi trg« prijateljev in družine.

## 3. Glavna ugotovitev

A dokazuje, da **navada prinese prihodek** (najprej zadrževanje, potem monetizacija). B dokazuje, da je **ponavljajoč prihodek pri pravih živalih**, ne pri enkratnem dogodku. PetPrep ima oboje v zaporedju: simulator = faza A (pridobivanje + navada), pravi ljubljenček (R1 + partnerji) = faza B (ponavljajoč prihodek). Most med njima je trenutek posvojitve.

## 4. Predlogi za PetPrep (po prioriteti)

**A. Zdaj (pred / ob objavi)**
1. **Ena glavna metrika: dnevno aktivne družine in zadrževanje 7. / 30. dan** – pred vsako monetizacijsko odločitvijo (A je plačal bonuse za DAU, ne za prihodek).
2. **Niz skrbi (»care streak«)** za otroka + **družinski niz**; obvestilo »rešitev niza« gre staršu, ne otroku ponoči (tihe ure že imamo). Brez kaznovalnega pritiska – otroški produkt. Preveri prekrivanje z ACHIEVEMENTS_SPEC.
3. **Brezplačni ljubljenček kot vrh lijaka** (že imamo) + nadgradnja istega ljubljenčka (zgrajeno) – meriti konverzijo po dnevih; testirati trenutek ponudbe (dan 3 / 7 / 14).
4. **Curio kot maskota z značajem**: lik z značajem na TikTok/Shorts, zabava pred prodajo; tedenski ritem, odziv na trende. Brez plačanega dosega, dokler organsko ne deluje.
5. **Deljivi trenutki za starše**: tedensko poročilo (kot foto poročila pri B), mejniki niza, certifikat – vsak s sliko za deljenje in povezavo.
6. **SEO kot blog podjetja B**: register pasem + strani stroškov v 15 jezikih so naš blog; dodati vsebine z namenom nakupa (»ali smo pripravljeni na psa«, primerjave pasem).

**B. Po prvih plačljivih družinah**
7. **R1 kot družinski paket** (ena cena za gospodinjstvo, več otrok / živali) – družinski paket pri A dviguje prihodek na naročnika.
8. **Zaupanje kot produkt**: vidno »pregledal veterinar«, viri, varnost otrok; **garancija vračila denarja** za izziv (znižuje tveganje nakupa pri 49,99 €).
9. **Most ob posvojitvi**: ob certifikatu ponudba R1 + partnerji (zavarovanje, veterinar, hrana) – trenutek z najvišjo vrednostjo; meriti delež družin, ki preidejo.
10. **Sezonski koledar**: darilni bon pred božičem, »sezona mladičkov« spomladi, poletne počitnice (B ima enake vrhove).
11. **Preprost sistem testov**: en A/B test na teden (cena, trenutek ponudbe, besedilo), odločanje po podatkih.

**C. Kasneje (po dokazu zadrževanja)**
12. **Certifikat kot priznana listina** (kot jezikovni test pri A): zavetišča, vzreditelji, zavarovalnice ga priznajo ali zahtevajo → B2B prihodek in kanal.
13. **Tržnica storitev** (model B): iz imenika veterinarjev / šol / varuhov v plačljive izpostavljene vpise, nato rezervacije s provizijo – mesto za mestom (najprej Maribor / Slovenija).
14. **Partnerstva z otroškimi znamkami / igrami** za doseg (kot A z znanimi igrami).
15. **Unikatni AI ljubljenčki kot premium**, ko AI stroški padejo (A: 30× cenejši klic v ~2 letih).

## 5. Česa ne kopirati
- Oglasi v aplikaciji (A jih ima) – otroška aplikacija ostane brez (odločeno).
- Agresiven pritisk nizov / »krivda« – pri otrocih škodi zaupanju staršev.
- Mesečna naročnina za simulator (R2 – David: ne).

## 6. Simulacije (22. 11. 2026)

**Vse številke so predpostavke, ne meritve.** Osnova: izziv 49,99 € bruto → ~35 € po DDV in proviziji trgovine; naročnina R1 4,99 €/mes (predlog) → ~3,50 € neto; strošek pridobitve ene brezplačne družine 1,50 € (predpostavka iz načrta).

### 6.1 Lijak: 1.000 družin namesti brezplačnega ljubljenčka (strošek oglasov 1.500 €)

| Scenarij | Kupi izziv | Prodaj | Prihodek | Po oglasih |
|---|---|---|---|---|
| Slab | 2 % | 20 | 700 € | −800 € |
| Srednji | 5 % | 50 | 1.750 € | +250 € |
| Dober | 9 % | 90 | 3.150 € | +1.650 € |

Meja med izgubo in dobičkom: ~4,3 % (43 prodaj). A: ~9 % plačnikov.

### 6.2 Enkratni nakup proti naročnini: 1.000 izzivov na mesec, 3 leta

- Samo izziv: 35.000 € na mesec, ves čas enako.
- Izziv + R1 (30 % družin po izzivu se naroči, 4 % naročnikov na mesec odneha): po 1 letu ~2.900 naročnikov → ~45.000 € na mesec; po 3 letih ~5.800 naročnikov → ~55.000 € na mesec (dolgoročna meja 7.500 naročnikov).

### 6.3 Koliko je treba za velikost

| Letni prihodek | Samo izzivi (na leto) | Samo naročniki (hkrati) |
|---|---|---|
| 1 M€ | ~29.000 | ~24.000 |
| 10 M€ | ~290.000 | ~240.000 |
| 100 M€ | ~2,9 M | ~2,4 M |

### 6.4 Štiri številke, ki jih moramo izmeriti (cilji so Claudov predlog)

> Kanonski pragovi so v `VALIDATION_PLAN.md` §3 (H1–H7) in mejniki prihodka v §8; spodnje številke so poenostavitev za razlago. A/B testov zaradi premalo uporabnikov za zdaj ne delamo (VALIDATION_PLAN V3).

1. Aktivne družine po 7 dneh: ≥ 30 %.
2. Delež, ki kupi izziv: ≥ 5 %.
3. Delež, ki izziv dokonča: ≥ 50 %.
4. Delež, ki po izzivu dobi pravo žival in bi plačeval R1: ≥ 20 %.

Vrstni red dela: meritve → niz skrbi + tedensko poročilo za starša → test trenutka nadgradnje (dan 3 / 7 / 14) → pristajalna stran za R1 (REVENUE_MODELS §7).
