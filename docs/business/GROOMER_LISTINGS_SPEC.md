# Pasji frizerji pri pasmah — plačljiv vpis za partnerje (specifikacija)

> **Stanje 10. 12. 2026:** *načrt*, nič ni zgrajeno. Ideja: David 10. 12. 2026 (»Pasji frizerji pod pasme, reklama … da nam plačajo«). Smer specifikacije in ponudbe potrdil David isti dan (kartica »Napiši spec + ponudbo«). Cene in številke spodaj so **predlogi in predpostavke**, ne izmerjeni podatki — vsako točko, označeno z **[D]**, potrdi David pred gradnjo.
> Ponudba za frizerje: [`GROOMER_OFFER.md`](GROOMER_OFFER.md). Širši okvir: [`BUSINESS_MODEL.md`](BUSINESS_MODEL.md) §3a, [`REVENUE_MODELS.md`](REVENUE_MODELS.md) §4, [`../audiences/PARTNERS.md`](../audiences/PARTNERS.md).

## 1. Zakaj

- Pasje frizerje (salone za nego psov) zanima natanko ta trenutek: družina izbira pasmo, ki bo potrebovala redno striženje, trimanje ali izčesavanje. Ena nova redna stranka salonu prinese več obiskov na leto.
- Za PetPrep je to prvi ponavljajoči se prihodek od partnerjev, ki ne potrebuje nobene spremembe otroške aplikacije, in zametek mreže partnerjev za Fazo 2 (»Moj pravi ljubljenček«).
- Pričakovan obseg je majhen (§5) — vrednost je predvsem mreža in preverba, ali lokalni partnerji sploh plačujejo.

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

## 5. Model plačila in cena (SI trg) **[D]**

| Paket | Cena (predlog, brez DDV) | Kaj dobi |
|---|---|---|
| **Vpis** | 19 € / mesec | Prikaz pri vseh ustreznih pasmah v svoji regiji, v naključnem vrstnem redu z drugimi vpisi |
| **Izpostavljen** | 39 € / mesec | Na vrhu okvirčka, največ 3 na regijo |
| Letno plačilo | 10 × mesečna cena | Dva meseca gratis |
| **Ustanovni partner** | prvih 10 salonov: 3 mesece brezplačno | Nato redna cena; lahko odpove kadar koli |

- **Brez vezave**, mesečna odpoved. Brez provizije na stranko (ne moremo meriti, kdo je prišel iz PetPrepa, in ne želimo sledenja).
- **Upravičenost cene (predpostavka, preveri v prvih klicih):** striženje manjšega psa v Sloveniji je po oceni nekje 30–60 €, redna stranka pride 4- do 8-krat na leto → ena nova redna stranka na leto pokrije letni vpis.
- **Obseg (predpostavka):** 30 salonov × ~25 € povprečno ≈ 750 € / mesec. Majhno; glavna vrednost je mreža partnerjev za Fazo 2.
- **Plačilo začne veljati šele, ko strani pasem dobijo merljiv obisk** **[D]** (predlog: ≥ 500 ogledov strani pasem s potrebo po frizerju na mesec v SL). Do takrat so vsi vpisi brezplačni, saloni pa dobivajo mesečno poročilo.
- Račune izdaja podjetje, ki ga določi David **[D]**; plačilo s Stripe naročnino ali po računu (TRR).

## 6. Lokalno ciljanje (brez sledenja)

- Obiskovalec **sam izbere kraj ali poštno številko** v okvirčku; izbira se zapomni v brskalniku (localStorage, ne piškotek za sledenje). Brez lokacije po IP, brez GPS, brez oglaševalskih omrežij.
- Kraj se preslika v eno od **12 statističnih regij Slovenije**; salon se vpiše v svojo regijo (za dodatno regijo **[D]** +50 % cene).
- Brez izbire kraja okvirček pokaže povabilo »Izberite kraj« in nič salonov (ne naključnih iz vse države).

## 7. Merjenje za poročilo salonu

- Strežnik šteje **samo agregate** na vpis: prikazi okvirčka in kliki na telefon / povezavo, po mesecih. Brez piškotkov, brez IP v bazi, brez osebnih podatkov obiskovalca.
- Salon dobi mesečno poročilo (e-pošta ali PDF): prikazi, kliki, pasme, pri katerih je bil prikazan.

## 8. Tehnična smer (ko David odobri gradnjo)

- **Backend:** tabela partnerjev (salon, regija, paket, storitve, pasme ali vrste dlake, stanje *osnutek / objavljen / ustavljen*, od–do), Filament stran »Partnerji – frizerji« v `/admin`, javni končni API za spletno stran (samo objavljeni vpisi, po regiji in pasmi), števec prikazov in klikov (agregat po dnevu). FormRequest, Policy, Pest testi.
- **Spletna stran:** okvirček na strani pasme, izbira kraja, besedila v vseh 15 jezikih, oznaka »Partner · oglasno sporočilo«.
- **Podatki o pasmah:** `professional_grooming` v `data.json` in konfiguraciji pasem.
- Pilot lahko začne brez backenda: ročno urejen seznam v repozitoriju spletne strani (≤ 30 vpisov), štetje pa šele z backendom.
- Roadmap: nov sklop po potrditvi (predlog oznake **M6-P01…**); do takrat backlog.

## 9. Prodaja — prvi koraki

1. **Seznam salonov:** 150–200 salonov iz zemljevidov in poslovnih imenikov, najprej Ljubljana, Maribor, Celje, Koper, Kranj, Novo mesto. Seznam s kontakti ostane v zasebnih projektnih datotekah ali v preglednici »PetPrep – partnerski kontakti«, **nikoli v repozitoriju**.
2. **Ponudba:** enostranska [`GROOMER_OFFER.md`](GROOMER_OFFER.md) + posnetek zaslona strani pasme z okvirčkom (narejen, ko okvirček obstaja; prej skica).
3. **Prvi stik:** klic ali obisk 20 salonov v Ljubljani in Mariboru; cilj 10 ustanovnih partnerjev v enem mesecu.
4. **Merilo uspeha pilota:** ≥ 10 ustanovnih partnerjev in ≥ 5, ki po treh mesecih plačajo. Če jih plača manj kot 3, ideja gre v arhiv.

## 10. Odprta vprašanja za Davida

1. Cene 19 / 39 € in prag obiska pred plačilom (§5).
2. Ali `deshed` pasme dobijo okvirček (§3).
3. Ali vpis v aplikaciji »Moj pravi ljubljenček« sploh želi (§2), ali ostane samo spletna stran.
4. Kdo izdaja račune (§5).
5. Ali začnemo z ročnim seznamom na spletni strani (brez backenda) ali takoj z `/admin` (§8).
