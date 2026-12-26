# Poglavja — poglavje 2 »Najstnik« in poglavje 3 »Starost« (osnutek specifikacije)

> **Status:** *načrt*. Smer potrdil David 5. 12. 2026 (»to mi je pa zelo všeč, poglavja … odlična ideja«; »razdelaj zdaj poglavja 2 in 3«). To je **osnutek za gradnjo**: pravila v §2–§4 so Claudov predlog na podlagi obstoječih pravil igre; David je 5. 12. 2026 odgovoril na vsa vprašanja O1–O7 (§8) — pravila spodaj so po njegovih odgovorih. **Gradnja se je začela 6. 12. 2026** (ROADMAP M6-C): M6-C01 (strežnik — nakup in začetek poglavja 2, staranje se ustavi po poglavju, potrdilo za poglavje 2, stikalo v administraciji, privzeto izklopljeno) je narejen; **M6-C02 (7. 12.):** najstniški ukazi »K nogi«, »Pusti«, »Počakaj« in trma (§3.1) narejeni; **M6-C06 (13. 12.):** zaslon v aplikaciji (vprašanje ob koncu izziva, ponudba, nakup, začetek, certifikat »Najstnik«) narejen; **M6-C03 (13. 12.):** otrokova želja za naslednje poglavje (§2a) narejena; **M6-C05 (25. 12.):** obisk pri veterinarju (§3.4) narejen; **M6-C04 (25. 12.):** ocena »priprava na dopust« (§3.3) narejena — posnetek snidenja ni (nov prizor). **M6-C07a (20. 12., David: »razvijaj naprej«):** jedro poglavja 3 je zgrajeno za **lastnim stikalom »Poglavje 3«** (privzeto izklopljeno) — nakup in začetek po poglavju 2, časovni preskok (§4.1), 6 tednov, certifikat (§4.5), otrokova želja za poglavje 3. **David 25. 12. 2026: poglavje 3 se vedno konča z »Mirno starostjo« — brez bolezni in brez slovesa** (»»mirno starostjo«. ja«). Izbira konca iz M6-C07a je zato odstranjena (25. 12.). Skrb za starejšega psa (§4.2) in paket 2 + 3 še nista. Poglavje 2 je ponujeno samo psu, ki je prišel kot mladiček (glej §9.6, potrdil David 7. 12.). Poslovni okvir: [`BUSINESS_MODEL.md`](../business/BUSINESS_MODEL.md) §3a (odgovor na B8). Faza 2 (»Moj pravi ljubljenček«): [`PHASE2_SPEC.md`](PHASE2_SPEC.md).

## 1. Zamisel

Izziv postane **zgodba istega ljubljenčka v poglavjih**. Vsako poglavje je samostojen **enkraten nakup** (ne naročnina), ima svoj cilj, svoj konec in **svoj certifikat**. Otrok, ki še ni pripravljen na pravo žival (ali družina, ki še čaka), vadi naprej z istim ljubljenčkom, ki ga že pozna.

| | Poglavje 1 — Mladiček | Poglavje 2 — Najstnik | Poglavje 3 — Starost |
|---|---|---|---|
| Kaj otrok vadi | vsakodnevna skrb, obroki, čiščenje, sprehodi, prvi ukazi | potrpežljivost s trmastim psom, doslednost pri šolanju, načrtovanje (dopust), obisk pri veterinarju | skrb za starejšo žival, prilagoditve, bolezen, slovo (izbirno) |
| Trajanje (predlog) | 12 tednov (84 dni) — **nespremenjeno** | **8 tednov** (56 dni) | **6 tednov** (42 dni) |
| Starost psa | 2 → 14 mesecev | 14 → 22 mesecev (nadaljuje) | časovni preskok v fazo »starejši« (§4.1) |
| Certifikat | Certifikat odgovornosti | Certifikat »Najstnik« | Certifikat »Skrb za starejšega ljubljenčka« |
| Cena (predlog, §6) | 49,99 € (velja) | 19,99 € | 14,99 € |

**Mačke:** poglavja 2 in 3 najprej samo za pse; za muce posebej po specifikaciji muc (CAT_SPEC), ker se puberteta, dopust in starost pri mački razlikujejo.

## 2. Skupna pravila za vsa nadaljnja poglavja

1. **Isti ljubljenček.** Poglavje se kupi za ljubljenčka, ki je **končal prejšnje poglavje** (84 / 56 dni minilo, ne game over). Ni pomembno, ali je dobil certifikat ali poročilo (Care Score < 70) — otrok, ki ni dosegel praga, lahko vadi naprej. Ime, videz, starost in naučeni ukazi ostanejo.
2. **Kdo kupi:** samo starš, v starševski aplikaciji (App Store / Google Play, consumable kot izziv). Otrok cen nikoli ne vidi. Skupni ljubljenček = en nakup za vse otroke, ki zanj skrbijo (kot poglavje 1).
3. **Ponudba poglavja 2 pride ob certifikatu** z vprašanjem staršu (BUSINESS_MODEL §3a): »Dobili smo pravega psa« → Faza 2, virtualni ostane kot spomin; »Še ne« / »Še nismo pripravljeni« → ponudba poglavja 2. Brez ponavljajočega se pritiska: ena kartica na pregledu in eno obvestilo staršu, nikoli otroku, nikoli v tihih urah (kot opomnik nadgradnje, M6-U02). Zaključek zgodbe s štirimi potmi: §4a (*načrt*).
4. **Osnovna skrb je enaka kot v poglavju 1** in je nikoli ne zaklenemo zaradi manjkajočih medijev (CLAUDE.md, PRODUCT_SPEC §10.1). Nove posebnosti poglavja (dopust, veterinar, naloge starosti) so dodatne naloge s svojimi pravili.
5. **Care Score** poglavja se šteje od začetka poglavja (kot pri nadgradnji brezplačnega ljubljenčka) z istim pragom 70 za certifikat; prejšnja poglavja ostanejo v zgodovini, ločeno označena.
6. **Med poglavji (O1, David 5. 12. 2026):** ljubljenček po koncu poglavja živi naprej z osnovno skrbjo, a se **ne stara v novo življenjsko fazo**, dokler starš ne kupi naslednjega poglavja (odgovor na B8: ni novih medijev brez prihodka). Prikazana starost obstane; kar je kupljeno, ostane. Otrok lahko staršu pošlje željo za naslednje poglavje — §2a.
7. **Game over** v poglavju 2 ali 3 deluje kot v poglavju 1 (ljubljenček v zavetišče, ni certifikata). Pri poglavju 3 game over **nikoli ne prikaže smrti** (§4.4).
8. **Zasebnost:** nobenih novih podatkov o otroku; certifikat ima samo ime, ki ga vpiše starš (CERTIFICATE_SPEC §1).

## 2a. Želja za naslednje poglavje (O1, David 5. 12. 2026: »trigger, ko vsake tolko časa otroka opomni, pa da pošlje željo staršu«)

Uporabi obstoječi mehanizem **Želje** (SHOP_SPEC: otrok prosi, kupi samo starš, otrok cen nikoli ne vidi), ne nov sistem.

- **Kdaj otrok vidi opomnik:** kartica v otrokovi aplikaciji (ne push otroku), prvič **7 dni po koncu poglavja**, nato največ **enkrat na 30 dni**. Besedilo brez pritiska in brez krivde, npr. »Tvoj kuža je pripravljen na novo dogodivščino. Želiš staršem povedati?« — nikoli »kuža je žalosten, ker …«, nikoli odštevanje ali »samo še danes«.
- **Otrok:** »Pošlji željo« (ena tapka) ali »Ne zdaj« (kartica izgine do naslednjega termina). Odprta želja za poglavje je ena na ljubljenčka in **ne šteje** v omejitev treh odprtih želja za stvari.
- **Starš:** dobi eno obvestilo »{otrok} si želi naslednje poglavje z {ljubljenček}« (nikoli v tihih urah; *izvedba M6-C03:* naslov je ime ljubljenčka, besedilo »Vaš otrok si želi naslednje poglavje »Najstnik«.« — brez otrokovega imena, kot vsa obvestila PetPrep) in kartico na pregledu z opisom poglavja in ceno; »Kupi« ali »Ne zdaj«. »Ne zdaj« ustavi opomnike otroku za 30 dni.
- **Starš ima nadzor:** stikalo v Nadzoru »Opomniki za nova poglavja« (privzeto vklopljeno, izklop ustavi vse kartice otroku in obvestila staršu). Po **trikrat** »Ne zdaj« od starša se opomniki ustavijo same; starš jih lahko spet vklopi.
- Brez opomnikov med game overom, v zavetišču, pri brezplačnem ljubljenčku brez kupljenega poglavja 1 in ko je zadnje poglavje (3) končano.
- Merimo: delež poslanih želja, delež nakupov iz želje, delež izklopljenih opomnikov (če jih izklopi več kot ~20 % staršev, je pritisk prevelik — znižamo pogostost).

## 3. Poglavje 2 — »Najstnik« (8 tednov)

**Cilj za otroka:** »Kuža ni več mladiček. Zdaj te preizkuša — ostani miren in dosleden.«

### 3.1 Puberteta in trma
- V tem obdobju pes (≈ 6–18 mesecev; vir za pravila se doda iz `docs/research/dog-data` pred gradnjo) **pogosteje ne uboga ukaza, ki ga že zna**: pri vaji v šoli se poveča verjetnost, da pes ukaza ne izvede (»trmasti dan«), naučen ukaz pa se ne »pozabi« — ostane naučen (`learned_at`).
- **Doslednost se nagradi:** če otrok vadi vsaj N dni v tednu (predlog 4), pes do konca tedna spet uboga skoraj kot prej. Trma nikoli ne vpliva na potrebe, bolezen ali game over — samo na šolo in razpoloženje.
- Več vedenjskih dogodkov (grizenje, vlečenje na sprehodu) v mejah obstoječih vedenjskih dogodkov (PRODUCT_SPEC M5-R02), z istim urnikom in čiščenjem.

### 3.2 Šolanje
- Nov sklop ukazov za najstnika (predlog: »k nogi«, »pusti«, »počakaj pri vratih«) — vsak z virom (pasja šola / kinološka zveza) in s svojim posnetkom (velja pravilo medijev: ukaz brez posnetka »se še pripravlja«).
- **Mejnik poglavja:** pes zna vse ukaze najstniškega sklopa → pogoj za certifikat poglavja 2 (poleg Care Score ≥ 70). *O4, potrdil David 5. 12. 2026.*

### 3.3 Prvi dopust z varstvom
> David 23. 12. 2026: varstvo med dopustom gre v načrt za januar tudi za 12-tedenski izziv (ROADMAP M6-N03); osnovni mehanizem je zgrajen (`HolidayCareService`, PRODUCT_SPEC §14.3) in velja v vsakem poglavju; za poglavje 2 ostanejo odprti kakovost priprave, posnetek snidenja in ocena na certifikatu (M6-C04).

- Enkrat v poglavju (starš izbere teden, privzeto 5. teden) družina »gre na dopust«: otrok **pred odhodom** pripravi varstvo — izbere, kdo bo skrbel (sosed, babica, pasji hotel, varuška), pripravi hrano za vse dni, napiše navodila (izbira s seznama, brez prostega besedila zaradi zasebnosti) in odda »torbo« (posoda, povodec, igrača).
- **Med dopustom** (predlog 3 dni) otrok ne skrbi neposredno; potrebe skrbi varuh. Kakovost priprave določa, kako gladko gre: dobra priprava → pes je ob vrnitvi vesel; slaba priprava → pes je ob vrnitvi zmeden / nemiren, nikoli bolan ali v game overu.
- Ob vrnitvi: posnetek ponovnega snidenja (nov medij, §5).
- Dnevi dopusta se v Care Score štejejo po pripravi (ena ocena »priprava na dopust«), ne po dnevnih rutinah.
- *Izvedba M6-C04 (25. 12. 2026):* mehanizem je dopust iz M6-N03 (stikalo »Varstvo med dopustom«). Dnevi dopusta so dnevi hard stopa, zato Care Score ne spremenijo; ocena »priprava na dopust« je ločena vrstica na starševi kartici **»Naloge poglavja 2«** (podrobnosti otroka): *še ni napovedan* (s predlogom »priporočamo 5. teden«, samo če je stikalo za družino vklopljeno), *napovedan, varstvo še ni pripravljeno*, *otrok je pripravil varstvo*, *minil brez priprave*. Šteje zadnji dopust, ki se začne v poglavju 2. Ob vrnitvi otrok že zdaj dobi različno sporočilo glede na pripravo (M6-N03). **Ni zgrajeno:** posnetek snidenja (nov prizor = nov strošek na pasmo + barvo) in kartica na PDF-certifikatu.

### 3.4 Obisk pri veterinarju
- **Privzeto:** obisk za **cepljenje in redni pregled** (obnovitveno cepljenje, tehtanje, pregled zob in ušes). Otrok pripravi psa (povodec, knjižica, priboljšek za pogum), izbere pravi termin (ne takoj po obroku) in po obisku psa pomiri. Brez igel na posnetku, brez bolečine.
- *Izvedba M6-C05 (25. 12. 2026, David: »uredi kar manjka«):* en obisk v poglavju 2, odpre se **22. dan poglavja (4. teden)** in ga otrok lahko opravi do konca poglavja. Koraki: (1) **torba** — izbere s seznama šestih stvari (povodec, žoga, potni list s cepljenji, odeja, priboljšek za pogum, skleda za hrano), prav so povodec, potni list in priboljšek; (2) **pravi čas** — strežnik obisk zavrne še **60 minut po zadnjem obroku** (»Kuža je pravkar jedel … pojdita čez N minut«); (3) **štirje koraki pri veterinarju** (čakalnica, tehtnica, ušesa in zobje, cepljenje) in **doma po obisku** — vsak s tremi odgovori, en je pravi (mirno ob sebi na povodcu; s priboljškom na tehtnico; miren glas in nežno božanje; ob njem in priboljšek po cepljenju; mir, voda in počitek). Šteje **prvi** odgovor: 1 točka za pravo torbo + 1 na korak (največ 6) → **3 zvezdice** (6), **2** (4–5), **1** (≤ 3). Napačen odgovor samo nauči (aplikacija pokaže pravega in zakaj). Obisk ne vpliva na potrebe, bolezen, Care Score ali game over; ne čaka na medije (nima svojega posnetka — prikazan je ljubljenček kot sicer). Starš v podrobnostih otroka vidi, od kdaj ga otrok lahko opravi, in zvezdice. Viri ravnanja: smernice za pregled brez stresa (Fear Free, AAHA/AAFP Feline & Canine Handling Guidelines). Samo psi.
- **Kastracije / sterilizacije v igri ni** (O2, David 5. 12. 2026: »zakaj bi sploh meli kastracijo, sej nima pomena, ker ne moreš met mladičkov v vsakem primeru«). V simulaciji mladičkov ni, zato tema nima vloge; poglavje 2 je ne omenja.

### 3.5 Certifikat »Najstnik«
- Care Score poglavja ≥ 70 **in** mejnik iz §3.2 (O4 potrjen). Naslov: »Certifikat — PetPrep poglavje 2: Najstnik«, kartice: Care Score, ljubljenček, trajanje (8 tednov), »priprava na dopust« (ocena). Isti tok ustvarjanja kot CERTIFICATE_SPEC. *Izvedba:* PDF ima zdaj kartice Care Score, ljubljenček, trajanje; »priprava na dopust« in zvezdice obiska pri veterinarju starš vidi na kartici »Naloge poglavja 2« (M6-C04 / M6-C05), na PDF še ne.

## 4. Poglavje 3 — »Starost« (6 tednov)

**Cilj za otroka:** »Tvoj ljubljenček je postal star. Potrebuje drugačno skrb — in tvojo nežnost.«

Poglavje 3 je čustveno najmočnejše, zato je mirno: **David 25. 12. 2026: poglavje 3 se vedno konča z »Mirno starostjo« — brez bolezni in brez slovesa** (»»mirno starostjo«. ja«). Pes se postara, skrb se prilagodi, poglavje se konča s certifikatom in pes živi naprej. Brez bolezni in slovesa strokovni pregled pred objavo ni več pogoj (§7).

### 4.1 Časovni preskok
- Ob začetku poglavja 3 aplikacija pokaže kratek prehod »Minilo je nekaj let …« in ljubljenček preskoči na starost faze **starejši** po pasmi (npr. mešanček 108 mesecev, PRODUCT_SPEC §4). Prave tedne preskoka ne štejemo nikamor.
- Nova referenčna slika istega psa v fazi starejši (image-to-image iz zadnje slike, kot pri prehodu faz danes), nato posnetki stanj faze.
- *Izvedba M6-C07a (20. 12. 2026):* pes skoči na prvi mesec faze »starejši« po pasmi (nikoli mlajši, kot je); nova starost velja že ves dan nakupa, dnevi pred nakupom obdržijo staro starost; mediji faze starejši se postavijo v vrsto ob nakupu. Pasma brez podatkov o fazi starejši poglavja 3 ne dobi (`no_stage_data`).
- *Izvedba M6-C07d (26. 12. 2026):* otrok prvih 7 dni poglavja 3 na svojem zaslonu vidi kartico »Minilo je nekaj let …« (enkrat na napravo, gumb »Razumem«). Brez lastnega posnetka — prikaže se nova podoba psa, ko je pripravljena.

### 4.2 Skrb za starejšega psa
- Spremenjene potrebe iz virov za fazo starejši (že v pravilih pasem: obroki, gibanje — krajši, pogostejši sprehodi, nižji cilj korakov).
- Nove naloge: mehkejša postelja / rampa (**brezplačno, del poglavja** — O6, David 5. 12. 2026; ne v Željah), pogostejši odhod ven, mirna igra, pregled pri veterinarju vsakih 14 dni (namesto enkrat).
- *Izvedba M6-C07b (26. 12. 2026):* trije pregledi (od 1., 15. in 29. dne poglavja; zamujen pregled se ne nadomesti), vsak 1–3 zvezdice; koraki za starejšega psa: čakalnica (sedi ob meni), tehtnica (nežno dvigni — ne skakanje), sklepi (mirno govori, medtem ko veterinar preveri tačke), ušesa in zobje, doma (mehka postelja, ne dolgo tekanje ali stopnice). Vir: AAHA Senior Care Guidelines (pregled starejšega psa vsaj dvakrat na leto = v igri vsakih 14 dni). Brez bolezni in zdravil. Vidna rampa / postelja kot predmet čaka na slike predmetov (strošek, David).

### 4.3 Bolezen — *odpade (David 25. 12. 2026)*
Poglavje 3 nima bolezni. Spodnji osnutek ostaja samo kot zapis prvotne zamisli in se ne gradi.
- ~~**Scenarij, ne kazen.** Ena bolezen starosti, ki se razvije neodvisno od otrokove skrbi (predlog: artritis ali bolezen ledvic — z virom). Otrok se nauči opaziti znake (počasnejša hoja, manj apetita), obvestiti starša, peljati psa k veterinarju, dajati zdravila ob pravi uri (naloga z oknom kot obrok) in prilagoditi sprehode.
- Dobra skrb **upočasni** potek in izboljša počutje psa; slaba skrb ga ne povzroči in ne pospeši do smrti (game over v poglavju 3 zaradi zanemarjanja = pes gre »k drugi družini, ki bo zanj skrbela«, kot danes zavetišče — nikoli smrt).
- Ločeno od obstoječe »bolezni« zaradi zanemarjanja (PRODUCT_SPEC — zaklep); ta ostane, kot je.~~
- Game over v poglavju 3 zaradi zanemarjanja ostane kot v drugih poglavjih (pes gre »k drugi družini«, nikoli smrt).

### 4.4 Konec poglavja — vedno »Mirna starost« (David 25. 12. 2026)
Poglavje 3 se konča samo na en način: **»Mirna starost«** — pes je star, a pomirjen; poglavje se konča s certifikatom in pes živi naprej. Brez bolezni, brez smrti. Starš konca ne izbira (kartica izbire konca iz M6-C07a je odstranjena 25. 12.). Kako gre družina naprej, izbere na zaslonu »Vajina zgodba« (§4a).

Prvotni osnutek druge možnosti (»Slovo«) se **ne gradi**; ostaja samo kot zapis:
- ~~**B — »Slovo«:** pes v zadnjem tednu postaja šibkejši; veterinar se z družino pogovori; zadnji dan otrok preživi s psom (miren posnetek ob postelji, brez trpljenja, brez posega); nato **spominska stran** (fotografije iz vseh poglavij, ime, kaj se je otrok naučil). Varovala:
  - slovo nikoli ne pride kot presenečenje: otrok tri dni prej dobi nežno napoved (»Tvoj kuža je zelo star. Veterinar pravi, da mu ostaja malo časa.«), starš obvestilo z nasveti za pogovor;
  - **nikoli krivda:** besedilo izrecno pove, da ni nihče kriv; slovo ni posledica otrokove skrbi in se zgodi samo pri izbiri B;
  - brez push obvestila otroku na dan slovesa; starš lahko slovo prestavi ali preklopi na A do zadnjega dne;
  - spominska stran in posnetki ostanejo; otrok si lahko pozneje izbere novega ljubljenčka (nov izziv, nov nakup — kot po game overu, a z drugačnim besedilom).~~
- Smrt **nikoli** — v nobenem poglavju.

### 4.5 Certifikat »Skrb za starejšega ljubljenčka«
- Care Score poglavja ≥ 70. Kartice: Care Score, ljubljenček, trajanje (6 tednov).

## 4a. Zaključek zgodbe — zaslon »Vajina zgodba« (M6-C08, zgrajeno 26. 12. 2026, izklopljeno)

> **David 26. 12. 2026:** zaslon gre v načrt (»ja daj to v načrt ja«), z dodano četrto možnostjo (»da zaključijo«). Pomen četrte je isti dan potrdil: »ostane spomin.. nič ga ne vračamo... starš se z otrokom pogovori in ga dajo v spomin in konec«, slike in videi ostanejo na ogled. Vse, kar je spodaj označeno s *(predlog)*, David še ni potrdil, zgrajeno pa je tako, kot piše. Zaslon je zgrajen za stikalom »Zaključni zaslon »Vajina zgodba««, privzeto izklopljeno; na telefonu še ni preverjen.

**Zakaj:** poglavje ima certifikat, po njem pa nalog preprosto zmanjka. Družina mora začutiti, da je nekaj dokončala, starš pa jasno izbrati, kako naprej.

### 4a.1 Kdaj in komu
- **Po zadnjem poglavju** (danes poglavje 3) se staršu odpre sam, enkrat, ko imajo vsi otroci certifikat ali poročilo; pozneje ostane dosegljiv v podrobnostih otroka.
- *(predlog)* **Po poglavju 1 ali 2** se ne odpre sam. Tam ostane obstoječa kartica (§2.3, M6-C06), v podrobnostih otroka pa je še »Zaključi zgodbo«. To velja tudi za muce in pse, ki poglavij 2 in 3 nimajo.
- Sredi poglavja in po game overu ga ni.
- Zgodbo vidita starš in otrok, **pot izbere samo starš**. Pri skupnem ljubljenčku velja ena izbira za vse otroke; zaslon to staršu pove pred potrditvijo.

### 4a.2 Kaj pokaže
- Slike istega ljubljenčka skozi obdobja, ki jih je dosegel (album rasti, M5-R04), certifikati vseh končanih poglavij, število sprehodov in skupni čas.
- Samo podatki in slike, ki jih že imamo: **brez novih AI slik in videov**, brez novih podatkov o otroku. Manjkajoča slika se izpusti in ne ustavi zaslona.
- Poglavje brez certifikata otroku ni prikazano kot neuspeh; ocene ne vidi (kot danes, CERTIFICATE_SPEC).

### 4a.3 Štiri poti

| Pot | Kaj se zgodi | Ljubljenček |
|---|---|---|
| **1. Dobili smo pravega ljubljenčka** | Odpre se »Moj pravi ljubljenček« (PHASE2_SPEC), če je družini na voljo; vrsta in pasma sta predizpolnjeni (M6-P06). | Ostane kot spomin, otrok ga lahko obišče. Opomniki se ustavijo. |
| **2. Še vadimo** | Nov izziv z drugim ljubljenčkom ali za brata oziroma sestro; po poglavju 1 ali 2 tudi naslednje poglavje, če je na voljo. | Ostane, kot je. |
| **3. Zaenkrat je dovolj** | Nič novega. | Ostane na otrokovem zaslonu, otrok se lahko še igra in zanj skrbi. Opomniki se ustavijo. |
| **4. Zaključimo zgodbo** | Zaslon staršu predlaga, naj se najprej pogovori z otrokom. Po dodatni potrditvi gre ljubljenček med »Spomine«. | Ni več na otrokovem glavnem zaslonu in zanj ni treba skrbeti. **Slike, videi, certifikati in zgodba ostanejo na ogled** staršu in otroku. **Odločitev je dokončna: ljubljenčka ni mogoče vrniti v igro.** |

Razlika med 3 in 4: pri 3 je ljubljenček še vedno tu, pri 4 je zgodba dokončno zaprta in ostane spomin.

### 4a.4 Pravila
1. **Nikoli slovo.** Četrta pot ne pomeni smrti, bolezni ali oddaje (David 25. 12. 2026: samo »mirna starost«). Besedila ne uporabljajo »slovo«, »adijo«, »počiva« ali »odšel je«. Primer za otroka: »Zgodba je zaključena. Bravo! Slike in videe svojega kužka najdeš med Spomini.«
2. **Nobena pot ničesar ne izbriše**, tudi četrta ne: shranjene slike in videi ostanejo. Izbris ljubljenčka ostane ločen, kot danes.
3. **Po koncu izziva ali poglavja ljubljenček ne more zboleti ali pristati v zavetišču** (David 26. 12. 2026: »takoj popravi ja«) — zgrajeno (M6-C09), velja ne glede na izbrano pot in tudi brez tega zaslona; pravila v PRODUCT_SPEC §7. Pot 4 potrebe ustavi v celoti.
4. Poti 1, 2 in 3 lahko starš pozneje spremeni v podrobnostih otroka. **Pot 4 je dokončna**, kar zaslon jasno pove pred potrditvijo. Izbira poti ustavi tudi želje za naslednje poglavje (§2a).
5. Že plačano, a nezačeto poglavje (paket 2 + 3) ob zaključku ne propade, vendar ga s tem ljubljenčkom ni več mogoče začeti; zaslon na to pred potrditvijo opozori.
6. Starš ne dobi ponavljajočih se ponudb, otrok cen in izbire ne vidi.
7. Vsa besedila v vseh jezikih aplikacije, tudi v različici za enega starša ali več otrok (naslov »Vajina zgodba« predpostavlja otroka in ljubljenčka).

### 4a.5 Gradnja
Zgrajeno 26. 12. 2026 (M6-C08a–c), za lastnim stikalom `story_closing`, privzeto izklopljeno. Podrobnosti gradnje:
- **Pot 2, drugi ljubljenček:** otrok ima lahko naenkrat samo enega aktivnega ljubljenčka. Naslednje poglavje in izziv za brata ali sestro gresta takoj; drug ljubljenček za istega otroka šele, ko se sedanja zgodba zaključi (pot 4). Zaslon to pove.
- **Opomniki pri poteh 1 in 3:** ustavijo se potisna obvestila, ki od koga zahtevajo dejanje, in lokalni opomniki za obroke; novice (certifikat, rojstni dan) še pridejo. Če na skupnem ljubljenčku kateremu otroku izziv še teče ali se začne novo poglavje, opomniki spet delujejo.
- **Vračilo poglavja:** zgodbo je mogoče zaključiti, vrnjeno poglavje v njej ni prikazano, zaslon se ne odpre sam.
- **Izklop stikala:** po poteh 1 in 3 se opomniki spet vklopijo, ker starš izbire takrat ne more spremeniti.
- **Pot 4 in stikalo:** že zaključene zgodbe in »Spomini« ostanejo vidni tudi, če se stikalo izklopi. Vrnitev ljubljenčka zavrne tudi baza.
- **Otrok v »Spominih«** nima zaklenjenega zaslona, ampak vidi slike, videe in svoj certifikat (PDF odpre starš); ko starš začne novega ljubljenčka, se vrne običajen zaslon, »Spomini« ostanejo v nastavitvah.
- **Sprehodi** so dnevi z doseženim ciljem hoje; pri muci so to končane igre s peresom.

 Novega izdelka v trgovinah ne potrebuje. Cena za drugega ljubljenčka (29,99 €) je samo ideja in ni del te naloge (BUSINESS_MODEL §7, B11).

## 5. Mediji in strošek

- Mediji ostanejo **lenobni in skupni**: en set na pasmo + barvo + fazo (in na nov prizor), ustvarjen, ko ga prvi kupec poglavja potrebuje; **čakajo v vrsti od nakupa** (pravilo medijev), ne ob prvi uporabi.
- **Poglavje 2:** faza »mlad pes« je že narejena med poglavjem 1 (pes jo doseže pri 9 mesecih, ≈ 7. teden). Novi prizori: ponovno snidenje po dopustu, odhod k veterinarju / v čakalnici, »trmasti« ukaz (pes se obrne stran), novi ukazi. *Izvedba:* zgrajeni so samo posnetki novih ukazov (M6-C02); obisk pri veterinarju (M6-C05) nima svojega posnetka (ozadje »ambulanta« bi zahtevalo novo začetno sliko na pasmo + barvo), zato ne stane nič in nikoli ne čaka. Ocena ≈ 3–5 posnetkov Kling na pasmo + barvo ≈ 5–8 $ (po 0,14 $/s, `ai-media-cost`).
- **Poglavje 3:** set faze »starejši« (≈ 18–20 $ na pasmo + barvo, B8) + prizori nove skrbi (mehka postelja / rampa, mirna igra) ≈ 2–4 posnetki ≈ 3–6 $ (bolezni in slovesa ni — David 25. 12. 2026).
- **Readiness:** vsak nov prizor dobi vrstico v ARCHITECTURE *Feature readiness*; naloga s posnetkom brez posnetka je onemogočena (»… se še pripravlja«), osnovna skrb nikoli.
- Prvi kupec pasme + barve »plača« set; vsak naslednji je skoraj čisti dobiček. Pri 19,99 € (≈ 13,9 € neto) poglavje 2 pokrije svoj set že ob prvem nakupu.

## 6. Cene (O3 — potrdil David 5. 12. 2026 za začetek)

| | Cena | Neto (SI: −22 % DDV, −15 % trgovina) | Zakaj |
|---|---|---|---|
| Poglavje 2 | **19,99 €** | ≈ 13,93 € | David je predlagal ~19,99 €; krajše in cenejše od poglavja 1 |
| Poglavje 3 | **14,99 €** | ≈ 10,44 € | krajše; nižja cena, da tema slovesa ne deluje kot zaslužek na žalosti |
| Paket 2 + 3 | 29,99 € (namesto 34,98 €) | ≈ 20,90 € | kupljeno ob certifikatu poglavja 1 (*M6-C07e, 26. 12. 2026:* izdelek `petprep_chapters_2_3` = kredit za poglavje 2 in 3; ponudi se ob poglavju 2, ko je stikalo »Poglavje 3« vklopljeno; poglavje 3 se potem začne brez novega nakupa; vračilo prekliče obe poglavji) |
| Naročniki Faze 2 | popust 30 % ali eno poglavje brezplačno | — | BUSINESS_MODEL §3a: Faza 2 lahko vključi popust, poglavja Faze 2 ne vključujejo |

## 7. Varnost otroka in pregled vsebine

**David 25. 12. 2026:** poglavje 3 nima bolezni ne slovesa, zato **strokovni pregled pred objavo ni več pogoj**. Spodnji pregled je veljal za prvotni osnutek z boleznijo in slovesom; ostaja kot zapis, če bi se kdaj vrnili k tej zamisli. Pravila skrbi za starejšega psa (§4.2) imajo vire kot vsa druga pravila pasem.

- ~~**Strokovni pregled** besedil in posnetkov poglavja 3, zapisan v DECISIONS:~~
  - **otroški psiholog** z izkušnjami z žalovanjem otrok (npr. izgube hišnega ljubljenčka) — ali so bolezen, napoved slovesa in spominska stran primerni za starost 8+, kako naj jih povedo starši;
  - **veterinar** (idealno z izkušnjami v paliativni oskrbi starejših živali) — strokovna pravilnost bolezni starosti, zdravljenja in slovesa;
  - po želji **razvojni / šolski pedagog** — besedila za otroke in vodič za starše.
- **Javni opis** (spletna stran, trgovine, gradiva) **ne omenja bolezni ne slovesa** (David 5. 12. 2026; od 25. 12. ju v poglavju 3 sploh ni); poglavje 3 se opisuje kot skrb za ljubljenčka v starosti.
- Vsa besedila v vseh jezikih aplikacije, naravni prevodi; občutljiva besedila pregleda človek za vsak jezik pred objavo.
- Za starše (po želji): kratek vodič »Kako se z otrokom pogovoriti o starosti ljubljenčka« (na petprep.si, vseh 15 jezikov).
- ~~Starostna priporočila za konec B~~ — odpade, konca B ni.
- Nič od tega v trgovinskih opisih ne sme zveneti kot zabava na račun smrti.

## 8. Odločitve O1–O7 (David, 5. 12. 2026)

| # | Vprašanje | Priporočilo | Odločitev |
|---|---|---|---|
| O1 | Ali se ljubljenček po koncu poglavja stara naprej v novo fazo, če naslednje poglavje ni kupljeno? (B8) | **Ne** — po koncu poglavja se staranje ustavi na trenutni fazi; nova faza pride z naslednjim poglavjem. Odpravi strošek medijev brez prihodka in je pošteno (kar je kupljeno, ostane). | **Da** + želja / opomnik za naslednje poglavje (§2a) |
| O2 | Kastracija v poglavju 2: izbirna (starš vklopi), privzeto izključena, samo kot pogovor? | **Da**, točno tako; privzeto je obisk za cepljenje in pregled. | **Kastracije sploh ni** (v igri ni mladičkov) |
| O3 | Cene: 19,99 € / 14,99 € / paket 29,99 €? | **Da** za začetek; preveri v testu pridobivanja (H7). | **Da** |
| O4 | Certifikat poglavja 2 zahteva tudi mejnik »zna vse najstniške ukaze«? | **Da** — certifikat pove, da se je otrok res naučil nekaj novega. | **Da** |
| O5 | Poglavje 3 — konec »Slovo« samo kot izbira starša, privzeto »Mirna starost«? | **Da** — nikoli presenečenje, nikoli privzeto. | **Da** (5. 12.); **25. 12. zamenjano:** samo »Mirna starost«, brez slovesa in bolezni |
| O6 | Rampa / mehka postelja v poglavju 3: brezplačno v poglavju ali iz Želja? | **Brezplačno v poglavju** — kar je potrebno za skrb, se ne prodaja posebej (Želje so samo videz). | **Brezplačno** |
| O7 | Trajanje 8 in 6 tednov? | **Da**; krajše od poglavja 1, da je nadaljevanje lahka odločitev. | **Da** |

## 9. Pred gradnjo (definicija pripravljenosti)

1. ~~David odgovori na O1–O7~~ — odgovoril 5. 12. 2026 (§8, DECISIONS).
2. Viri za puberteto, najstniške ukaze, skrb za starejšega psa → `docs/research/dog-data`, pravila pasem.
3. ~~Strokovni pregled (§7)~~ — ni več pogoj (David 25. 12. 2026: poglavje 3 brez bolezni in slovesa).
4. API pogodba (backend + mobile hkrati), ROADMAP naloge, FEATURES vrstice.
5. Spletna stran: cene poglavij 2 (19,99 €), 3 (14,99 €) in paketa 2 + 3 (29,99 €) so od 26. 12. 2026 na strani cen z oznako *prihaja* in opombo, da še niso v prodaji (M6-S25). Ko gredo v prodajo, se oznaka in opomba odstranita.
6. **Pes, ki ni prišel kot mladiček** (neodvisni pregled 5. 12. 2026): poglavje 2 govori o najstniku, zato ga strežnik (M6-C01) ponudi samo psu, čigar starost ob prihodu spada v obdobje »mladiček« (`next.status = not_puppy` sicer). **Potrdil David 7. 12. 2026** (»samo mladiček … ja«; novi ljubljenčki itak začnejo kot mladiček — TRIAL_SPEC).
