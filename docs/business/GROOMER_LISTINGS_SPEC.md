# Pasji frizerji pri pasmah — plačljiv vpis za partnerje (specifikacija)

> **Stanje 13. 12. 2026:** pilot razdelka **zgrajen** (M6-P01, pet-prep-website #807): »Nega dlake« na straneh 37 pasem s podatkom `professional_grooming` (vseh 15 jezikov), seznam salonov `src/content/groomers.ts` v repozitoriju spletne strani je **prazen**, dokler ni podpisan prvi ustanovni partner. Gradnjo je sprožil David 13. 12. 2026 (»naredi vse kar mamo v planu«). Kako je zgrajeno: §13.
> **Stanje 10. 12. 2026:** *načrt*, nič ni zgrajeno. Ideja: David 10. 12. 2026 (»Pasji frizerji pod pasme, reklama … da nam plačajo«). Smer specifikacije in ponudbe potrdil David isti dan (kartica »Napiši spec + ponudbo«); zasnovo razdelka »Nega dlake« s kraji brez polja za vnos je potrdil z »ok« (10. 12. 2026), s tem pa privzel tudi priporočene odgovore v §12. Cene in številke spodaj so **predlogi in predpostavke**, ne izmerjeni podatki — vsako točko, označeno z **[D]**, potrdi David pred gradnjo.
> Ponudba za frizerje: [`GROOMER_OFFER.md`](GROOMER_OFFER.md). Širši okvir: [`BUSINESS_MODEL.md`](BUSINESS_MODEL.md) §3a, [`REVENUE_MODELS.md`](REVENUE_MODELS.md) §4, [`../audiences/PARTNERS.md`](../audiences/PARTNERS.md).

## 1. Zakaj

- Pasje frizerje (salone za nego psov) zanima natanko ta trenutek: družina izbira pasmo, ki bo potrebovala redno striženje, trimanje ali izčesavanje. Ena nova redna stranka salonu prinese več obiskov na leto.
- Za PetPrep je to prvi ponavljajoči se prihodek od partnerjev, ki ne potrebuje nobene spremembe otroške aplikacije, in zametek mreže partnerjev za Fazo 2 (»Moj pravi ljubljenček«).
- Pričakovan obseg je majhen (§8) — vrednost je predvsem mreža in preverba, ali lokalni partnerji sploh plačujejo.

## 2. Kje se vpis pokaže

| Mesto | Kdaj | Opomba |
|---|---|---|
| **Spletna stran petprep.si — stran pasme** (`/[locale]/[slug]/[species]/[breed]`, npr. `/sl/pasme/psi/…`) | Prva in edina faza pilota | Razdelek »Nega dlake« z nasveti; saloni v njem samo, ko obstajajo (§5). Besedila okvirčka v **vseh 15 jezikih** spletne strani (pravilo »vsi jeziki«); vpisani saloni so v pilotu samo slovenski. |
| Starševski del aplikacije, **»Moj pravi ljubljenček«** (Faza 2) | Šele ko Faza 2 obstaja **[D]** | Samo staršu, samo za pravega psa pasme, ki frizerja potrebuje. |
| **Otroški del aplikacije** | **Nikoli** | Javno obljubljamo »brez oglasov« (aplikacija, spletna stran, trgovini). Tega se ne spreminja. |
| Certifikat / partnerski priročnik ob certifikatu | Ne | Priročnik je za korake *pred* nakupom psa (BUSINESS_MODEL §3a); frizer pride na vrsto, ko pes že je doma. |

## 3. Pri katerih pasmah

Okvirček se pokaže **samo pri pasmah, ki frizerja res potrebujejo**. Danes `docs/research/dog-data/data.json` pozna oznaki `frequent_grooming` (česanje večkrat na teden) in `low_shedding` (manj dlak), ki sta preširoki — `frequent_grooming` ima npr. tudi rotvajler ali doberman, ki frizerja ne rabita.

Predlog **[D]:** nov podatek pri pasmi `professional_grooming` z virom (kot vse oznake), ena od vrednosti:

| Vrednost | Pomen | Primeri pasem (iz obstoječih virov, preveriti pri vnosu) |
|---|---|---|
| `clip` | redno striženje pri frizerju | veliki koder, havanski bišon, malteški bišon, bichon frise, shih tzu, yorkshirski terier, lhasa apso, coton de tuléar, portugalski vodni pes, lagotto, mehkodlaki pšenični terier, angleški in ameriški koker španjel |
| `hand_strip` | trimanje (ročno puljenje dlake) | pritlikavi in srednji šnavcer, zahodnoškotski beli terier, škotski terier, cairn terier, border terier, airedale terier, žimasti foksterier |
| `deshed` | sezonsko izčesavanje podlanke (frizer je koristen, ni nujen) | sibirski haski, aljaški malamut, samojed, šetlandski ovčar, škotski ovčar (collie), bernski planšar, novofundlandec, zlati prinašalec, avstralski ovčar |
| `none` | frizer ni potreben | npr. rotvajler, doberman, bigl, boksar |

- `clip` in `hand_strip` → razdelek »Nega dlake« z rotacijo salonov. `deshed` → **[D]** predlog: razdelek z blažjim besedilom (»izčesavanje v času menjave dlake«). `none` → okvirčka ni.
- Vrednost mora biti podprta z virom iz `data.json` (RKC »Grooming«, PDSA »professional groomer« ipd.), sicer `none`. Vnos za obstoječe pasme je ena enkratna raziskovalna naloga; nove pasme ga dobijo v nočnem dodajanju pasem (ADD_BREED_RUNBOOK).
- Mačke: ne v pilotu.

## 4. Kaj vpis salona kaže in česa nikoli

**Kaže:** ime salona, kraj, storitve (striženje / trimanje / kopanje / izčesavanje), ali sprejema to pasmo, telefon in povezavo do spletne strani ali rezervacije. Največ en kratek stavek opisa. Oznaka **»Partner · oglasno sporočilo«** (označevanje oglasov po slovenskih predpisih o varstvu potrošnikov in medijih — pred zagonom preveri pravnik **[D]**).

**Nikoli:** popusti, namenjeni otrokom; slike psov s kupiranimi ušesi ali repom; besede »hipoalergen«; obljube o zdravju; striženje, ki škoduje dobrobiti (npr. britje dvojne dlake haskija — pri `deshed` pasmah salon tega ne ponuja v našem okvirčku). Vsebino vsakega vpisa pred objavo pregleda PetPrep (ročno, v pilotu David ali Claude).

**Pogoji za salon (predlog):** registrirana dejavnost (s.p. ali d.o.o.), naslov v Sloveniji, strinjanje s pravili dobrobiti zgoraj. Brez preverjanja kakovosti storitev — okvirček ne pravi »priporočamo«, ampak »partner«.

## 5. Kdaj in kje se salon prikaže — kot del vsebine o negi, ne kot oglas s poljem

David 10. 12. 2026: »bi saloni kar stalno gor bili?« in »čudno, če ne bomo imeli salona v regiji, pa bo input za vnos … mora biti naravno«. Zato okvirček **ni oglas**, ampak razdelek **»Nega dlake«**, ki je koristen tudi brez enega samega salona.

**Razdelek »Nega dlake« (vedno, pri pasmah s §3 `clip` / `hand_strip` / `deshed`):**
- kaj pasma potrebuje: striženje, trimanje ali izčesavanje podlanke;
- kako pogosto k frizerju (iz virov v `data.json`, npr. »striženje vsakih 6–8 tednov«);
- kaj lahko naredite doma (česanje, kako pogosto) — povezava z izzivom, kjer otrok že česa psa;
- okvirna cena obiska **samo, ko jo imamo iz cenikov vsaj treh partnerskih salonov** (»okvirno 35–55 € po cenikih salonov v Sloveniji«); dokler je nimamo, vrstice ni — nikoli izmišljena številka.

**Saloni v istem razdelku, samo ko obstajajo — brez praznega polja:**
- Pod nasveti vrstica **»Frizerji, ki negujejo to pasmo:«** in gumbi **samo za kraje, kjer imamo vsaj en salon** (npr. »Ljubljana (4) · Maribor (2) · Celje (1)«). Obiskovalec tapne svoj kraj → pokažejo se do 3 saloni (§7) in povezava »Vsi v kraju (N)«.
- **Če za to pasmo v Sloveniji ni nobenega salona, vrstice ni.** Razdelek je takrat samo nasvet, nič praznega ali čudnega.
- Na dnu razdelka neopazna povezava **»Ste pasji frizer? Pridružite se.«** (na ponudbo / kontakt) — vedno, tudi brez salonov.
- Ko je kraj enkrat izbran, se zapomni (localStorage) in naslednjič so saloni tega kraja prikazani takoj; zraven »Drug kraj«.
- Ni polja za vnos naslova ali poštne številke. Šele ko bo krajev z vsaj enim salonom več kot ~12, dobi vrstica gumbov iskalnik krajev — še vedno samo med kraji, kjer saloni so.

**Kje na strani:** razdelek »Nega dlake« pod oznakami »potrebuje česanje …«, ne na vrhu strani in ne kot pasica. Salon nikoli ne stoji pri pasmi, ki frizerja ne rabi (rotvajler, bigl …).

## 6. Prava publika brez sledenja (»da ne kažemo koroškega salona nekomu iz Ljubljane«)

- **Obiskovalec sam izbere kraj** iz gumbov (§5). Ker so gumbi kraji, kjer saloni so, ne more dobiti salona z drugega konca države, ne da bi to sam izbral.
- **Kraj salona = kraj njegovega naslova**; kraj na gumbu je mesto ali večji kraj (npr. »Ljubljana« zajame tudi Ljubljana-Šentvid, Polje …). Salon v manjšem kraju se pridruži najbližjemu večjemu kraju, če je od njega oddaljen manj kot 20 km (npr. Domžale → »Ljubljana in okolica«) **[D]**; sicer dobi svoj gumb.
- Neobvezno, kasneje: gumb »Najbližji meni« (brskalnik vpraša za lokacijo, v brskalniku izbere najbližji kraj z gumbom; lokacija ne gre na strežnik).
- **Ne uporabljamo:** lokacije po IP (mobilni operaterji velik del prometa peljejo prek Ljubljane, zato je napačna, in je osebni podatek), časovnega pasu ali jezika (za vso Slovenijo enaka), piškotkov za sledenje.

## 7. Razvrščanje in rotacija konkurenčnih salonov

Ko ima kraj več salonov, velja (vsa pravila so javna v ponudbi, da so saloni enako obravnavani):

| Mesto v razdelku | Kdo | Kako se izbere |
|---|---|---|
| 1. mesto (oznaka »Izpostavljen«) | samo salon s paketom **Izpostavljen** | ob vsakem prikazu **naključno** med izpostavljenimi v izbranem kraju; **največ 2 izpostavljena na kraj** (če je mesto zasedeno, je naslednji na čakalnem seznamu) |
| 2. in 3. mesto | vsi ostali plačniki (tudi izpostavljeni, ki niso na 1. mestu) | ob vsakem prikazu **naključno**, z enako verjetnostjo za vsakega |
| »Vsi v kraju (N)« | vsi plačniki v kraju | po abecedi |

- **Pošteno:** naključje na vsak prikaz pomeni, da ima vsak salon v istem paketu v mesecu enak delež prikazov (mesečno poročilo to pokaže, §9). Nobeden ni »vedno prvi«.
- **Gneča:** če ima kraj več kot 12 plačnikov, delež posameznega pade pod četrtino. Zato pred nakupom salonu povemo, koliko salonov je že v njegovem kraju, in **na kraj sprejmemo največ 12 plačnikov** (nato čakalni seznam) **[D]**.
- Kraja brez salona ni med gumbi (§5), zato praznega stanja ni.

## 8. Model plačila in cena (SI trg) **[D]**

| Paket | Cena (predlog, brez DDV) | Kaj dobi |
|---|---|---|
| **Vpis** | 19 € / mesec | Rotacija na 2.–3. mestu in v seznamu »Vsi« pri vseh ustreznih pasmah, v svojem kraju |
| **Izpostavljen** | 39 € / mesec | Dodatno rotacija na 1. mestu z oznako, največ 2 na kraj |
| Letno plačilo | 10 × mesečna cena | Dva meseca gratis |
| **Ustanovni partner** | prvih 10 salonov: 3 mesece brezplačno | Nato redna cena; lahko odpove kadar koli |

- **Brez vezave**, mesečna odpoved. Brez provizije na stranko (ne moremo meriti, kdo je prišel iz PetPrepa, in ne želimo sledenja).
- **Upravičenost cene (predpostavka, preveri v prvih klicih):** striženje manjšega psa v Sloveniji je po oceni nekje 30–60 €, redna stranka pride 4- do 8-krat na leto → ena nova redna stranka na leto pokrije letni vpis.
- **Obseg (predpostavka):** 30 salonov × ~25 € povprečno ≈ 750 € / mesec. Majhno; glavna vrednost je mreža partnerjev za Fazo 2.
- **Plačilo začne veljati šele, ko strani pasem dobijo merljiv obisk** **[D]** (predlog: ≥ 500 ogledov strani pasem s potrebo po frizerju na mesec v SL). Do takrat so vsi vpisi brezplačni, saloni pa dobivajo mesečno poročilo.
- Račune izdaja podjetje, ki ga določi David **[D]** (predlog koordinatorja: PetPrep d.o.o.); plačilo s Stripe naročnino ali po računu (TRR).

## 9. Merjenje za poročilo salonu

- Strežnik šteje **samo agregate** na vpis: prikazi salona in kliki na telefon / povezavo, po mesecih. Brez piškotkov, brez IP v bazi, brez osebnih podatkov obiskovalca.
- Salon dobi mesečno poročilo (e-pošta ali PDF): prikazi (ločeno 1. mesto / 2.–3. mesto / seznam »Vsi«), kliki, pasme, pri katerih je bil prikazan, in koliko plačnikov je v njegovem kraju.

## 10. Tehnična smer (ko David odobri gradnjo)

- **Backend:** tabela partnerjev (salon, naslov, kraj na gumbu, paket, storitve, pasme ali vrste dlake, stanje *osnutek / objavljen / ustavljen*, od–do), Filament stran »Partnerji – frizerji« v `/admin`, javni končni API za spletno stran (vhod: pasma → seznam krajev s številom salonov; pasma + kraj → objavljeni vpisi, izbor in naključje po §7 na strežniku), števec prikazov in klikov (agregat po dnevu). FormRequest, Policy, Pest testi.
- **Spletna stran:** razdelek »Nega dlake« na strani pasme (nasveti + gumbi krajev, ki se pokažejo samo, ko saloni obstajajo, + povezava »Ste pasji frizer?«), besedila v vseh 15 jezikih, oznaka »Partner · oglasno sporočilo«.
- **Podatki o pasmah:** `professional_grooming` v `data.json` in konfiguraciji pasem.
- Pilot lahko začne brez backenda: ročno urejen seznam v repozitoriju spletne strani (≤ 30 vpisov), štetje pa šele z backendom.
- Roadmap: nov sklop po potrditvi (predlog oznake **M6-P01…**); do takrat backlog.

## 11. Prodaja — prvi koraki

1. **Seznam salonov:** 150–200 salonov iz zemljevidov in poslovnih imenikov, najprej Ljubljana, Maribor, Celje, Koper, Kranj, Novo mesto. Seznam s kontakti ostane v zasebnih projektnih datotekah ali v preglednici »PetPrep – partnerski kontakti«, **nikoli v repozitoriju**.
2. **Ponudba:** enostranska [`GROOMER_OFFER.md`](GROOMER_OFFER.md) + posnetek zaslona strani pasme z razdelkom »Nega dlake« (narejen, ko razdelek obstaja; prej skica).
3. **Prvi stik:** klic ali obisk 20 salonov v Ljubljani in Mariboru; cilj 10 ustanovnih partnerjev v enem mesecu.
4. **Merilo uspeha pilota:** ≥ 10 ustanovnih partnerjev in ≥ 5, ki po treh mesecih plačajo. Če jih plača manj kot 3, ideja gre v arhiv.

## 12. Odločitve (David »ok«, 10. 12. 2026)

1. Cene **19 / 39 €** na mesec (brez DDV); prag obiska pred plačilom ostane predlog (≥ 500 ogledov / mesec) do prvih podatkov.
2. Razdelek s saloni dobijo tudi `deshed` pasme (sezonsko izčesavanje).
3. **Samo spletna stran** — ne v aplikaciji (tudi ne v »Moj pravi ljubljenček«, dokler David ne reče drugače).
4. Račune izdaja **PetPrep d.o.o.**
5. Pilot z **ročnim vnosom do 10 salonov** (brez `/admin`); backend šele, ko bo salonov več.
6. Še odprto: ali se salon iz manjšega kraja pridruži bližnjemu večjemu kraju (< 20 km) in največ 12 plačnikov na kraj (§6, §7) — predlog ostane, dokler ga David ne spremeni.

**Gradnja se ne začne brez Davidove izrecne zahteve.**

## 13. Kako je pilot zgrajen (13. 12. 2026, M6-P01)

- **Podatek pri pasmi:** `professional_grooming` v `docs/research/dog-data/data.json` (vir, citat, zaupanje), izvožen v register pasem kot izjava (`group: grooming`). Vrednost `{ kind, every }`: `kind` = `clip` (striženje), `hand_strip` (trimanje), `clip_or_strip`, `deshed` (izčesavanje podlanke), `groom` (vir pravi samo »profesionalna nega«); `every` = razpon v tednih ali mesecih ali `null`, ko vir ne da številke (»every few months« → `null`, nič ugibanja). Vrednosti `none` ni: pasma brez podatka frizerja ne potrebuje. Za zdaj 37 pasem; nove pasme ga dobijo, ko vir to pove (ADD_BREED_RUNBOOK).
- **Razdelek »Nega dlake«** (spletna stran, pod oznakami »primeren za / premislite«): levo »Pri frizerju« (kaj in kako pogosto, z viri), desno »Doma« (obstoječi podatek o česanju). Podatek o frizerju je samo tu, ne še enkrat v kartici »Nega«; je tudi v samodejnih vprašanjih o negi. Cene obiska ni (§5 — ni treh cenikov).
- **Saloni:** ročni seznam `src/content/groomers.ts` (največ 10, test to preveri): ime, kraj na gumbu, storitve (`clip`, `hand_strip`, `bath`, `deshed`), paket `listing` / `featured`, telefon, spletna stran, izjeme pasem, od–do. Salon se pokaže pri pasmi, katere `kind` ustreza njegovim storitvam (`groom` = katerakoli). Gumbi samo za kraje s saloni (največ salonov najprej), do 3 hkrati, 1. mesto naključno med prvima dvema izpostavljenima v kraju (po datumu začetka), 2.–3. mesto naključno med ostalimi, »Vsi v kraju (N)« po abecedi, »Drug kraj«; izbrani kraj ostane v `localStorage` naprave. Vsak vpis ima oznako »Partner · oglasno sporočilo«, povezava na stran salona `rel="sponsored"`. Brez polja za naslov, brez lokacije, brez štetja (štetje pride z backendom).
- **Jeziki:** besedila v vseh 15 jezikih; gumbi salonov samo na slovenski in angleški strani (vsi pilotni saloni so v Sloveniji), drugi jeziki kažejo nasvet in »Ste pasji frizer? Pridružite se.« (→ stran za partnerje).
- **Dodajanje salona:** David pošlje podatke podpisanega salona (ime, naslov, storitve, paket, telefon, splet, od kdaj); Claude doda vrstico v `groomers.ts` v PR na spletni strani. Na strani se pokaže z naslednjim dnevnim deployem.

