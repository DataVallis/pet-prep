# Simulacija prihodkov PetPrep za 5 let (2027–2031)

> *Opomba 25. 12. 2026: simulacija računa s 3,99 € na mesec za Fazo 2; odločeni ceni sta 5,99 € in 10,99 € (PHASE2_SPEC §7). Številke še niso preračunane.*

> **Samo simulacija na predpostavkah — nič ni izmerjeno.** Narejeno 5. 12. 2026 na Davidovo prošnjo, **8. 12. 2026 preračunano za 7-dnevni brezplačni preizkus namesto brezplačnega mešančka** (TRIAL_SPEC; David: »ja«). Cene poglavij 2/3 in Faze 2 so predlogi (CHAPTERS_SPEC §6 O3, PHASE2_SPEC), poglavja in Faza 2 še niso zgrajena. Neto = brez DDV (povprečno 20 %) in provizije trgovine (15 %). Plače, davek od dobička in pravni stroški niso vključeni.

Datoteke: preglednica [`simulation/PetPrep_simulacija_prihodkov_5_let.xlsx`](simulation/PetPrep_simulacija_prihodkov_5_let.xlsx) (zavihek **Predpostavke** — rumene celice se lahko spremenijo, vse ostalo se preračuna), graf [`simulation/PetPrep_simulacija_graf.png`](simulation/PetPrep_simulacija_graf.png), generator [`simulation/build_simulation.py`](simulation/build_simulation.py) (razlage: `simulation/explain.py`). Zavihek **Kako brati** razloži preglednico preprosto (zgodba v treh stavkih, zgradba, en mesec korak za korakom, besednjak, kaj ni vključeno, vprašanja investitorjev); vsaka predpostavka ima stolpec »Kaj to pomeni« in komentar, vrstice Povzetka in glave stolpcev modela imajo komentarje.

![Graf](simulation/PetPrep_simulacija_graf.png)

## Rezultat (neto prihodek, €)

| Scenarij | 2027 | 2028 | 2029 | 2030 | 2031 | 5 let | Prispevek 5 let* |
|---|---|---|---|---|---|---|---|
| Previdno | 12 k | 47 k | 114 k | 206 k | 311 k | **0,69 mio** | 0,27 mio |
| Osnovno | 36 k | 174 k | 487 k | 1,00 mio | 1,68 mio | **3,38 mio** | 2,10 mio |
| Optimistično | 116 k | 591 k | 1,67 mio | 3,69 mio | 6,65 mio | **12,72 mio** | 9,97 mio |

\* neto prihodek − AI mediji − tekoči AI − strežnik in orodja − marketing (CAC), pred plačami in davki.

**Osnovni scenarij, 5 let:** 47.300 novih kupcev izziva, 4.600 ponovnih izzivov (2./3. otrok), 8.800 nakupov poglavij 2/3, 44.400 novih naročnikov »Moj pravi ljubljenček«, 22.600 aktivnih ob koncu 2031. Viri neto: poglavje 1 1,84 mio (54 %), Moj pravi ljubljenček 1,09 mio (32 %), partnerji 0,17 mio, želje 0,14 mio, poglavji 2–3 0,14 mio. Leta 2031 je Moj pravi ljubljenček že 36 % letnega neto prihodka.

## Glavne predpostavke (osnovno; previdno / optimistično v preglednici)

- Novi kupci izziva na leto: 800 → 3.000 → 7.500 → 14.000 → 22.000 (previdno 300 → 5.000, optimistično 2.000 → 65.000); sezonskost, december ×1,6.
- 65 % družin dobi certifikat; 25 % od njih kupi poglavje 2 (35 % od teh paket 2 + 3), 40 % nato še poglavje 3; 12 % kupi še en izziv.
- Moj pravi ljubljenček 3,99 €/mes od 10. meseca; samostojni naročniki (brez izziva) 2.000 → 20.000 na leto; 10 % družin izziva dobi pravo žival in se naroči; mesečni odpad 6 %.
- Želje: 35 % plačljivih družin, povprečno 10 € bruto; družine po preizkusu brez nakupa: 35 % preizkusov kupi izziv (previdno 25 %, optimistično 50 %), torej ~1,9 preizkusa brez nakupa na kupca; od teh 3 % med preizkusom kupi željo (6 €).
- Partnerji: 10 % napotitev ob certifikatu × 20 €, 0,30 € na naročnika na mesec.
- Stroški: AI mediji 40 $ na prvega kupca novega videza (300 videzov; naslednji kupci 0 $), poglavje 2 +8 $, poglavje 3 +28 $ na videz; 0,50 € AI na družino; 0,40 € na preizkus brez nakupa (7 dni, potem kuža spi); strežnik 60 € + orodja 300 € na mesec; marketing 15 € na kupca izziva, 9 € na samostojnega naročnika.

## Primer ene družine (zavihek »Primer_družine«)

Novakovi: 7-dnevni brezplačni preizkus → izziv 49,99 € → paket »Dobrodošlica« 15,99 € → 3× priboljški → certifikat in paket poglavij 2+3 29,99 € → izziv za mlajšega sina 49,99 € → posteljica → pravi pes in Moj pravi ljubljenček 30 mesecev. **Skupaj 280,62 € bruto, ≈ 219 € neto PetPrep v 5 letih** (z 20 € provizije zavetišča) — proti ≈ 35 € neto pri družini, ki kupi samo izziv. Zavihek »Naključne_družine«: 30 naključnih poti (osnovne verjetnosti), povprečno 74,57 € bruto / 57,56 € neto na družino.

## Kaj se je spremenilo s preizkusom (8. 12. 2026)

- Ni več brezplačnih družin za vedno: želje brezplačnih družin (prej 3 na kupca × 5 % × 7 €) so zamenjale želje med 7-dnevnim preizkusom, strežnik za brezplačne družine je odpadel, dodan je strošek preizkusa brez nakupa (0,40 €).
- Preizkus lahko izbere katerikoli videz s polnim naborom medijev (T3, T4), zato se AI mediji za 300 videzov porabijo prej (videz pokrije tudi preizkus brez nakupa); skupni znesek ostane ~21 k €.
- **Število kupcev izziva na leto je ostalo enaka predpostavka** (800 → 22.000). Ali preizkus prinese več ali manj kupcev kot brezplačni mešanček, bo pokazal šele test pridobivanja (H7); delež preizkus → nakup (35 %) je predpostavka.
- Rezultat: osnovno 3,38 mio € neto (prej 3,40), previdno 0,69 (enako), optimistično 12,72 (prej 12,95). Družinske številke (≈ 75 € povprečna, ≈ 280 € aktivna družina bruto) se ne spremenijo.

## Kaj iz tega sledi

1. Največji vzvod je **Moj pravi ljubljenček** (ponavljajoč se prihodek, tudi brez izziva) in **število novih družin** — poglavja 2/3 in želje dodajo ~10 %.
2. Največji strošek je **marketing (CAC)**; AI mediji so skupni in po ~300 videzih skoraj nič (≈ 21 k € v 5 letih).
3. Najprej izmeriti: CAC in konverzijo (test pridobivanja H7), delež certifikatov, odziv na ponudbo poglavja 2, povpraševanje po Mojem pravem ljubljenčku (vprašanje v aplikaciji že meri 2,99 / 5,99 €).
