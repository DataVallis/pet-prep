# Pasji frizerji pri pasmah — plačljiv vpis za partnerje (specifikacija)

> **Stanje 10. 12. 2026:** *načrt*, nič ni zgrajeno. Ideja: David 10. 12. 2026 (»Pasji frizerji pod pasme, reklama … da nam plačajo«). Smer specifikacije in ponudbe potrdil David isti dan (kartica »Napiši spec + ponudbo«). Cene in številke spodaj so **predlogi in predpostavke**, ne izmerjeni podatki — vsako točko, označeno z **[D]**, potrdi David pred gradnjo.
> Ponudba za frizerje: [`GROOMER_OFFER.md`](GROOMER_OFFER.md). Širši okvir: [`BUSINESS_MODEL.md`](BUSINESS_MODEL.md) §3a, [`REVENUE_MODELS.md`](REVENUE_MODELS.md) §4, [`../audiences/PARTNERS.md`](../audiences/PARTNERS.md).

## 1. Zakaj

- Pasje frizerje (salone za nego psov) zanima natanko ta trenutek: družina izbira pasmo, ki bo potrebovala redno striženje, trimanje ali izčesavanje. Ena nova redna stranka salonu prinese več obiskov na leto.
- Za PetPrep je to prvi ponavljajoči se prihodek od partnerjev, ki ne potrebuje nobene spremembe otroške aplikacije, in zametek mreže partnerjev za Fazo 2 (»Moj pravi ljubljenček«).
- Pričakovan obseg je majhen (§8) — vrednost je predvsem mreža in preverba, ali lokalni partnerji sploh plačujejo.

## 2. Kje se vpis pokaže

| Mesto | Kdaj | Opomba |
|---|---|---|
| **Spletna stran petprep.si — stran pasme** (`/[locale]/[slug]/[species]/[breed]`, npr. `/sl/pasme/psi/…`) | Prva in edina faza pilota | Okvirček »Pasji frizerji v vaši bližini« pod oznakami o negi dlake. Besedila okvirčka v **vseh 15 jezikih** spletne strani (pravilo »vsi jeziki«); vpisani saloni so v pilotu samo slovenski. |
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

- `clip` in `hand_strip` → okvirček se pokaže. `deshed` → **[D]** predlog: pokaže se z blažjim besedilom (»izčesavanje v času menjave dlake«). `none` → okvirčka ni.
- Vrednost mora biti podprta z virom iz `data.json` (RKC »Grooming«, PDSA »professional groomer« ipd.), sicer `none`. Vnos za obstoječe pasme je ena enkratna raziskovalna naloga; nove pasme ga dobijo v nočnem dodajanju pasem (ADD_BREED_RUNBOOK).
- Mačke: ne v pilotu.

## 4. Kaj okvirček kaže in česa nikoli

**Kaže:** ime salona, kraj, storitve (striženje / trimanje / kopanje / izčesavanje), ali sprejema to pasmo, telefon in povezavo do spletne strani ali rezervacije. Največ en kratek stavek opisa. Oznaka **»Partner · oglasno sporočilo«** (označevanje oglasov po slovenskih predpisih o varstvu potrošnikov in medijih — pred zagonom preveri pravnik **[D]**).

**Nikoli:** popusti, namenjeni otrokom; slike psov s kupiranimi ušesi ali repom; besede »hipoalergen«; obljube o zdravju; striženje, ki škoduje dobrobiti (npr. britje dvojne dlake haskija — pri `deshed` pasmah salon tega ne ponuja v našem okvirčku). Vsebino vsakega vpisa pred objavo pregleda PetPrep (ročno, v pilotu David ali Claude).

**Pogoji za salon (predlog):** registrirana dejavnost (s.p. ali d.o.o.), naslov v Sloveniji, strinjanje s pravili dobrobiti zgoraj. Brez preverjanja kakovosti storitev — okvirček ne pravi »priporočamo«, ampak »partner«.

## 5. Kdaj in kje točno se salon prikaže (David 10. 12. 2026: »bi saloni kar stalno gor bili?«)

**Ne stalno.** Salon se prikaže samo, ko so izpolnjeni vsi trije pogoji:
1. obiskovalec je na **strani pasme, ki frizerja potrebuje** (§3) — ne na domači strani, ne v ceniku, ne pri rotvajlerju;
2. obiskovalec je **sam povedal, kje živi** (§6) — brez tega okvirček kaže samo polje »Vpišite kraj ali poštno številko«, nobenega salona;
3. salon **pokriva ta kraj** (njegov krog storitev, §6).

**Kje na strani:** v razdelku o negi dlake (pod oznakami »potrebuje česanje …«), ne na vrhu strani in ne kot pasica. Na enkrat največ **3 saloni**, pod njimi povezava »Vsi frizerji v bližini (N)«, ki odpre celoten seznam za ta kraj — tako noben plačnik ni nikoli povsem skrit.

## 6. Prava publika brez sledenja (»da ne kažemo koroškega salona nekomu iz Ljubljane«)

**Ciljanje po razdalji, ne po regiji.** Regije so pregrobe (Osrednjeslovenska sega od Ljubljane do Litije in Vrhnike), čas, pas in jezik pa so za vso Slovenijo enaki, zato nič ne povedo.

- **Obiskovalec:** vpiše **kraj ali poštno številko** (samodokončanje iz javnega seznama slovenskih poštnih številk z okvirnimi koordinatami središča). Neobvezen gumb **»Uporabi mojo lokacijo«**: brskalnik vpraša za dovoljenje, lokacija se **v brskalniku** zaokroži na najbližjo poštno številko in samo ta gre na strežnik — natančne lokacije nikoli ne pošljemo ne shranimo.
- Izbira se zapomni v brskalniku (localStorage), da je naslednjič ni treba vpisovati; gumb »Spremeni kraj«. Ni piškotka za sledenje, ni prijave.
- **Salon:** ob vpisu dobi **krog storitev okoli svojega naslova** — privzeto **20 km** (v Ljubljani in Mariboru 15 km, ker je salonov več). Prikaže se samo obiskovalcem, katerih poštna številka je v tem krogu. Koroški salon (npr. Slovenj Gradec) je od Ljubljane ~80 km → Ljubljančan ga nikoli ne vidi.
- **Zakaj ne lokacija po IP:** mobilni operaterji v Sloveniji velik del prometa peljejo prek Ljubljane, zato IP pogosto kaže napačno mesto; obenem je obdelava osebnega podatka, ki je ne rabimo.

## 7. Razvrščanje in rotacija konkurenčnih salonov

Ko krog pokriva več salonov, velja (vsa pravila so javna v ponudbi, da so saloni enako obravnavani):

| Mesto v okvirčku | Kdo | Kako se izbere |
|---|---|---|
| 1. mesto (oznaka »Izpostavljen«) | samo salon s paketom **Izpostavljen** | ob vsakem prikazu **naključno** med izpostavljenimi, ki pokrivajo kraj; **največ 2 izpostavljena na krog** (če je mesto zasedeno, je naslednji na čakalnem seznamu) |
| 2. in 3. mesto | vsi ostali plačniki (tudi izpostavljeni, ki niso na 1. mestu) | ob vsakem prikazu **naključno**, z enako verjetnostjo za vsakega |
| »Vsi frizerji v bližini (N)« | vsi plačniki v krogu | razvrščeni **po razdalji** od izbranega kraja |

- **Pošteno:** naključje na vsak prikaz pomeni, da ima vsak salon v istem paketu v mesecu enak delež prikazov (mesečno poročilo to pokaže, §9). Nobeden ni »vedno prvi«.
- **Gneča:** če krog pokriva več kot 12 plačnikov, delež posameznega pade pod četrtino. Zato pred nakupom salonu povemo, koliko salonov je že v njegovem krogu, in **na krog sprejmemo največ 12 plačnikov** (nato čakalni seznam) **[D]**.
- Razdalja vpliva samo na seznam »Vsi«; v okvirčku ne, sicer bi salon v središču mesta vedno premagal tistega na robu.
- Če v krogu ni nobenega salona: »V vaši bližini še nimamo frizerja« — brez salonov iz drugih krajev.

## 8. Model plačila in cena (SI trg) **[D]**

| Paket | Cena (predlog, brez DDV) | Kaj dobi |
|---|---|---|
| **Vpis** | 19 € / mesec | Rotacija na 2.–3. mestu in v seznamu »Vsi« pri vseh ustreznih pasmah, za kraje v svojem krogu |
| **Izpostavljen** | 39 € / mesec | Dodatno rotacija na 1. mestu z oznako, največ 2 na krog |
| Letno plačilo | 10 × mesečna cena | Dva meseca gratis |
| **Ustanovni partner** | prvih 10 salonov: 3 mesece brezplačno | Nato redna cena; lahko odpove kadar koli |

- **Brez vezave**, mesečna odpoved. Brez provizije na stranko (ne moremo meriti, kdo je prišel iz PetPrepa, in ne želimo sledenja).
- **Upravičenost cene (predpostavka, preveri v prvih klicih):** striženje manjšega psa v Sloveniji je po oceni nekje 30–60 €, redna stranka pride 4- do 8-krat na leto → ena nova redna stranka na leto pokrije letni vpis.
- **Obseg (predpostavka):** 30 salonov × ~25 € povprečno ≈ 750 € / mesec. Majhno; glavna vrednost je mreža partnerjev za Fazo 2.
- **Plačilo začne veljati šele, ko strani pasem dobijo merljiv obisk** **[D]** (predlog: ≥ 500 ogledov strani pasem s potrebo po frizerju na mesec v SL). Do takrat so vsi vpisi brezplačni, saloni pa dobivajo mesečno poročilo.
- Račune izdaja podjetje, ki ga določi David **[D]** (predlog koordinatorja: PetPrep d.o.o.); plačilo s Stripe naročnino ali po računu (TRR).

## 9. Merjenje za poročilo salonu

- Strežnik šteje **samo agregate** na vpis: prikazi okvirčka in kliki na telefon / povezavo, po mesecih. Brez piškotkov, brez IP v bazi, brez osebnih podatkov obiskovalca.
- Salon dobi mesečno poročilo (e-pošta ali PDF): prikazi (ločeno 1. mesto / 2.–3. mesto / seznam »Vsi«), kliki, pasme, pri katerih je bil prikazan, in koliko plačnikov je v njegovem krogu.

## 10. Tehnična smer (ko David odobri gradnjo)

- **Backend:** tabela partnerjev (salon, naslov s koordinatami, polmer kroga, paket, storitve, pasme ali vrste dlake, stanje *osnutek / objavljen / ustavljen*, od–do), Filament stran »Partnerji – frizerji« v `/admin`, javni končni API za spletno stran (vhod: poštna številka + pasma; izhod: objavljeni vpisi, katerih krog pokriva to poštno številko; izbor in naključje po §7 na strežniku), seznam poštnih številk s koordinatami, števec prikazov in klikov (agregat po dnevu). FormRequest, Policy, Pest testi.
- **Spletna stran:** okvirček v razdelku o negi dlake na strani pasme, izbira kraja ali poštne številke (samodokončanje) in neobvezen gumb »Uporabi mojo lokacijo« (zaokroženje v brskalniku), besedila v vseh 15 jezikih, oznaka »Partner · oglasno sporočilo«.
- **Podatki o pasmah:** `professional_grooming` v `data.json` in konfiguraciji pasem.
- Pilot lahko začne brez backenda: ročno urejen seznam v repozitoriju spletne strani (≤ 30 vpisov), štetje pa šele z backendom.
- Roadmap: nov sklop po potrditvi (predlog oznake **M6-P01…**); do takrat backlog.

## 11. Prodaja — prvi koraki

1. **Seznam salonov:** 150–200 salonov iz zemljevidov in poslovnih imenikov, najprej Ljubljana, Maribor, Celje, Koper, Kranj, Novo mesto. Seznam s kontakti ostane v zasebnih projektnih datotekah ali v preglednici »PetPrep – partnerski kontakti«, **nikoli v repozitoriju**.
2. **Ponudba:** enostranska [`GROOMER_OFFER.md`](GROOMER_OFFER.md) + posnetek zaslona strani pasme z okvirčkom (narejen, ko okvirček obstaja; prej skica).
3. **Prvi stik:** klic ali obisk 20 salonov v Ljubljani in Mariboru; cilj 10 ustanovnih partnerjev v enem mesecu.
4. **Merilo uspeha pilota:** ≥ 10 ustanovnih partnerjev in ≥ 5, ki po treh mesecih plačajo. Če jih plača manj kot 3, ideja gre v arhiv.

## 12. Odprta vprašanja za Davida

1. Cene 19 / 39 € in prag obiska pred plačilom (§8).
2. Ali `deshed` pasme dobijo okvirček (§3).
3. Ali vpis v aplikaciji »Moj pravi ljubljenček« sploh želi (§2), ali ostane samo spletna stran.
4. Kdo izdaja račune (§8).
5. Ali začnemo z ročnim seznamom na spletni strani (brez backenda) ali takoj z `/admin` (§10).
6. Polmer kroga 20 km (15 km v Ljubljani in Mariboru) in največ 12 plačnikov na krog (§6, §7).
