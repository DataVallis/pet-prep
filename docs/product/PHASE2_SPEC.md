# PetPrep Faza 2 »Moj pravi ljubljenček« — pravi ljubljenček po izzivu

> **Status:** *načrt* — David, 4. 10. 2026. **Jedro za gradnjo (§6) je od 13. 12. 2026 zgrajeno za stikalom v /admin (privzeto izključeno, M6-P02)** — ni še na voljo uporabnikom. Klepet z AI asistentom (§7) je od 25. 12. 2026 v gradnji, tudi za stikalom. Ni v MVP (CLAUDE.md Scope guard: vision veterinar, GPS). Ta dokument je vir za roadmap Faze 2, investitorske materiale in partnerske pogovore.
> **Poslovni cilj:** LTV uporabnika iz začetnih 3 mesecev (izziv) na 10–15 let (življenjska doba psa).

## 1. Tranzicija: iz igre v resnično življenje
> **Posodobljena smer (David 5. 12. 2026, *načrt*):** Faza 2 ne zamenja igre, ampak je **ločen del aplikacije »Moj pravi ljubljenček«** ob »Virtualnem ljubljenčku« (poglavja). Ob certifikatu »Dobili smo pravega psa« odpre Fazo 2, virtualni ljubljenček ostane kot spomin (ali igra naprej za mlajšega otroka — dva zavihka); »Še ne« ponudi poglavje 2. **Fazo 2 se da kupiti tudi samostojno, kadarkoli, brez izziva** (družine, ki psa že imajo). Podrobno: [`BUSINESS_MODEL.md`](../business/BUSINESS_MODEL.md) §3a. Spodnji opis preklopa UI velja samo za pravi pes, ne izbriše virtualnega.
- Starš na nadzorni plošči klikne **»Dobili smo …«** (David 5. 12. 2026: ne »Kupili«) → UI se spremeni: izginejo virtualni "health bari" in časovni pospešek, aplikacija preide v realni čas.
- **Prenos zgodovine:** asistent pozna družinske navade iz izziva (ritem šole/službe, običajni koraki). Primer pozdrava: *"Čestitke za prihod pravega Maxa! Glede na vaše treninge vem, da ste zjutraj zelo aktivni. Naj vam pomagam pri vzgoji pravega psa."*

## 2. Ključne funkcije
| Funkcija | Opis |
|---|---|
| **IoT integracija** | API povezava s priljubljenimi GPS/activity trackerji (npr. Tractive) ali lastna white-label PetPrep ovratnica. |
| **Opozarjanje na anomalije** | AI bere podatke ovratnice. Primer: *"Max je danes pretekel samo 2 km, 50 % manj od povprečja, hkrati je dobil večji obrok. Priporočam dodaten večerni sprehod."* |
| **AI veterinarski triage (vision + chat)** | Slika izpuščaja, rane, blata → analiza glede na pasmo in starost → priporočilo (opazuj / naroči se pri veterinarju). |
| **Rast in prehrana** | Tedenski vnos teže → graf rasti, predlog prehoda puppy → adult hrana. |

### 2a. AI prvi stik → pravi veterinar (David, 4. 10. 2026)
- Lastnik najprej postavi vprašanje **AI asistentu** (chat, slika). AI odgovori na splošna vprašanja in oceni nujnost.
- Ko je potreben strokovnjak, AI uporabnika **preusmeri k partnerskemu veterinarju** — klic, video ali chat v aplikaciji ali naročilo na pregled. Ob nujnih znakih takoj: "Pokliči veterinarja / dežurno ambulanto zdaj".
- Veterinar ob prevzemu (s soglasjem lastnika) dobi povzetek pogovora, pasmo, starost, težo in podatke ovratnice, da ne sprašuje znova.
- **Za veterinarje:** kanal kvalificiranih potencialnih strank (lead-i) iz njihove okolice; plačan posvet na daljavo.
- **Model** (kot pri zavarovanjih): provizija na posredovan lead / opravljen posvet ali mesečna članarina partnerske ambulante; možnost "priporočena ambulanta" na območju.

### 2b. Genetika (David, 11. 10. 2026 — po povratni informaciji veterinarja; *načrt*)

- **Nakup genskega testa** v starševskem delu, za pse in mačke. Najprej **affiliate** (mednarodni test, npr. Embark ali Wisdom Panel — preveriti dostavo v Slovenijo) in **prek veterinarjev**; dolgoročno **lasten PetPrep test** po vzoru GenePlanet: naročilo v aplikaciji → komplet po pošti → bris ustne sluznice doma → PetPrep vzorec preda partnerskemu laboratoriju → izid v aplikacijo in po e-pošti. Zaenkrat samo načrt, brez stikov z laboratoriji. Pred stiki preveriti: veleprodajna cena, znamka PetPrep na kompletu in poročilu, API za izide, velikost baze pasem, podpora za mačke, potrditev vzorca pri veterinarju za uradne izide.
- **Nalaganje izida (PDF / fotografija) in AI izpis:** pasme v %, kaj je za te pasme značilno, katere bolezni so pri njih pogostejše — vse z viri; **neposredne genske najdbe** (npr. MDR1) ločeno od **pasemskih nagnjenosti**; vedno opomba »ni diagnoza«. Genski test **ne pokaže alergij** — tega ne obljubljamo.
- **Kartica za veterinarja** (PDF / QR) s sestavo pasem in genskimi najdbami.
- **Pilot z veterinarjem**, ki je dal povratno informacijo: priporočilna koda, dostop do kartice, pregled vsebin.
- Že zgrajeno (11. 10. 2026, M5-R11-06): seznam »Pred nakupom: kaj preveriti pri vzreditelju« na strani vsake pasme v registru.
- Ne zdaj: vzrejni modul za vzreditelje (pravila, pregledi, roki po pasmi).

### 2c. Dnevna skrb za pravo žival — ideje iz pregleda konkurence (David, 25. 11. 2026; *načrt*)

**Odločitev:** Fazo 2 gradimo **sami**, brez partnerstva s pasjimi aplikacijami za lastnike (pregledana slovenska aplikacija za lastnike: profil in zdravstveni karton, dnevna skrb, skupnost, tržnica varuhov/sprehajalcev/hotelov, posvojitve »kmalu«). **Zakaj:** partnerstvo bi prineslo kvečjemu enkratno provizijo za napotitev, lastna Faza 2 pa **ponavljajoče se prihodke** (naročnina skozi življenje psa — poslovni cilj zgoraj). Pregledana aplikacija je usmerjena v Slovenijo, PetPrep je v 15 jezikih in cilja svetovni trg; družino imamo že po 12-tednem izzivu (plačilni odnos, certifikat, podatki o navadah).

Funkcije, ki jih uporabniki pri aplikaciji za pravo žival pričakujejo (osnova za naročnino):

| Funkcija | Opis (PetPrep različica) |
|---|---|
| **Profil in zdravstveni karton** | Pasma, starost, teža, alergije, prehrana, veterinar; opomniki za cepljenja, zaščito pred zajedavci, zdravila in preglede. Nadgradi obstoječe pravilo zajedavcev / veterinarja iz simulacije na resnične datume. |
| **Spremljanje teže** | Vnos teže, graf (npr. zadnjih 30 dni), opozorilo ob odstopanju; poveže se z »Rast in prehrana« (§2). |
| **Beleženje sprehodov** | Sprehod s trajanjem, koraki, fotografijo in opombo; primerjava s prejšnjim tednom. Nadaljuje logiko korakov iz izziva (Apple Zdravje / Health Connect). |
| **Dnevne naloge po vrsti** | Pes: sprehodi, šolanje; mačka: igra, pesek; kasneje druge vrste. Časovniki in hiter vnos. |
| **Tedenski cilji, nizi dni in značke** | Nadaljevanje dosežkov iz izziva; **opomnik, preden se niz prekine** (nežen opomnik, nikoli kazen). |
| **Več skrbnikov** | Starš, partner in otroci vidijo in delijo naloge — že obstoječi družinski model (ADR-012). |
| **Kartice za deljenje** | Slika sprehoda ali dosežka za družbena omrežja; deli **starš**, brez otrokovega obraza ali imena (#walkyourpet). |

**Naša prednost (pozicioniranje):** aplikacije za lastnike so narejene za odrasle (skupnost pregledane aplikacije samo 18+). PetPrep **otroka obdrži vključenega**: naloge iz simulacije se prenesejo na pravo žival, otrok jih odkljuka, starš vidi, ali jih res opravlja. To je naravno nadaljevanje certifikata odgovornosti.

**Ne prevzamemo:** tržnice storitev (varuhi, hoteli, sprehajalci), javne skupnosti z objavami (otroci), rezervacij mladičev z aro — vsaj ne v prvi različici Faze 2.

**Ideje za spletno stran petprep.si** iz istega pregleda (ločeno od Faze 2): sekcija »Kaj je novega« v zadnji verziji, vrtiljak pravih posnetkov aplikacije, ločeni poti »Šola / partner« in »Vzreditelj«, seznam čakanja za trgovino, ki še ni na voljo, števec »X družin se pripravlja na to pasmo« na strani pasme (iz anonimnih števcev kviza).

## 3. Monetizacija
- **Naročnina za pravo žival** (David, 11. 11. in 25. 11. 2026): glavni vir ponavljajočih se prihodkov — dnevna skrb, zdravstveni karton, sprehodi, cilji in več skrbnikov (§2c); brez partnerstva z drugimi aplikacijami za lastnike.
- **AI naročnina (SaaS):** osnovni tracker podatki brezplačni; AI asistent **5,99 €/mes** ali s klici **10,99 €/mes** (odločitev 25. 12. 2026, §7 A1; prvotna zamisel je bila 3,99 €).
- **In-app affiliate trgovina:** priporočila ob prehodu faz (npr. večja ovratnica) s povezavami do partnerjev (npr. Mr. Pet, 10 % popust, provizija).
- **Zavarovanja (lead gen):** ponudbe partnerskih zavarovalnic glede na pasmo (npr. predispozicije Border Collieja za težave s kolki).
- **Veterinarji (lead gen + telemedicina):** AI prvi stik → preusmeritev k partnerskemu veterinarju (klic/chat/naročilo); provizija na lead ali posvet, ali članarina ambulante (glej 2a).
- **Booking veterinarjev in pasjih šol:** provizija za posredovanje.

## 4. Tehnična nadgradnja (Laravel + PostgreSQL + React Native)
- **LLM integracija** za pogovornega asistenta (ponudnik in model izberemo ob gradnji).
- **RAG z vektorsko bazo** — prednostno **pgvector v obstoječem PostgreSQL** (brez novega ponudnika), baza znanja iz preverjenih veterinarskih priročnikov in navodil za trening, da AI ne halucinira.

## 5. Opombe za izvedbo (Claude, 4. 10. 2026 — odprto za Davida)
- **Veterinarski triage je medicinski nasvet:** jasne omejitve odgovornosti, vedno pot do pravega veterinarja, nikoli diagnoza; preveriti EU AI Act / predpise za aplikacije, ki dajejo zdravstvene nasvete za živali, in zavarovanje odgovornosti.
- **Viri znanja:** isto načelo kot pri pasmah (M1-19) — samo preverljivi, citirani viri, licence za uporabo priročnikov.
- **Zasebnost:** Faza 2 obdeluje podatke odraslih lastnikov in lokacijo psa (GPS); otrokovi podatki iz izziva se prenesejo samo z izrecnim soglasjem starša; brez otrokove osebnih podatkov pri tretjih ponudnikih (LLM, IoT).
- **Veterinarji:** AI ni nadomestek veterinarja — jasno označeno; nujni primeri gredo mimo AI direktno k veterinarju; deljenje povzetka samo s soglasjem; preveriti pravila veterinarske zbornice glede telemedicine in plačil za napotitve (provizije za napotitev so lahko omejene).
- **Partnerji (affiliate, zavarovalnice):** razkritje provizij uporabniku; brez deljenja podatkov brez soglasja.
- **Najprej validacija:** pred gradnjo meriti, koliko družin po izzivu res kupi psa (ključna metrika za investitorje in za upravičenost Faze 2).

## 6. Jedro za gradnjo — prva različica (osnutek Claude 13. 12. 2026, David lahko spremeni)

> **Zakaj ta razdelek:** David 13. 12. 2026: »naredi vse kar mamo v planu, brez podvprašanj«. Faza 2 do zdaj ni imela specifikacije za gradnjo, zato je tu **najmanjša uporabna prva različica** iz §2c (funkcije brez LLM, IoT in tretjih ponudnikov; AI asistent je od 25. 12. 2026 v §7). Vse je **za stikalom v /admin** (privzeto izključeno); nič ni vidno uporabnikom, dokler ga David ne vklopi. Privzete izbire spodaj so Claudove; David jih lahko spremeni.

**P1 Vstop.** Starš v aplikaciji vidi vrstico »Moj pravi ljubljenček«, ko je stikalo za njegovo družino vključeno. Gumb »Dobili smo …« odpre obrazec za pravega ljubljenčka. Ob certifikatu (M6-C06, ločen del) vodi isti gumb sem. Lažna vrata (validacijski signali) ostanejo za družine brez stikala.

**P2 Profil.** Vrsta (pes / muca), ime (≤ 40), pasma (iz kataloga ali prosto besedilo), datum rojstva, spol (neobvezno), datum prihoda (privzeto danes), povezava na virtualnega ljubljenčka, s katerim je družina vadila (neobvezno). **Do 5 pravih ljubljenčkov na družino.** Starš ga lahko izbriše z vsem zapisanim (ni mogoče razveljaviti).

**P3 Dnevne naloge.** Nov ljubljenček dobi privzete naloge po vrsti — pes: jutranji sprehod, zajtrk, sveža voda, večerni sprehod, večerja; muca: zajtrk, voda, pesek, igra, večerja. Starš doda svojo nalogo (≤ 60 znakov) ali odstrani obstoječo; **največ 12**. **Otrok in starš nalogo odkljukata za današnji dan** (dan družine, polnoč v časovnem pasu družine); enkrat na dan. Otrok lahko vzame nazaj samo svojo kljukico, starš katerokoli. Starš vidi, kdo je nalogo opravil — tako vidi, ali otrok res skrbi (naša prednost iz §2c).

**P4 Niz dni.** Število zaporednih dni, ko so bile opravljene **vse** naloge; današnji dan šteje, ko je dokončan. Samo spodbuda — nikoli kazen, nobenih točk, nobenega »game overa«.

**P4a Opomniki na telefon (M6-P04, privzete izbire Claude 20. 12. 2026 — David lahko spremeni).** Samo **staršem** (nikoli otroku), čas družine: **zdravje** — od 08.00 do 20.00 na dan, ko je opomnik na vrsti (`naslednjič` = danes), **eno sporočilo na ljubljenčka na dan** (en opomnik pove vrsto, nikoli starševega naslova; več opomnikov → število); **niz** — od 19.00 do 21.00, ko niz traja vsaj 2 dni in današnje naloge še niso vse odkljukane, en nežen opomnik na dan (nikoli kazen). Zamujeno okno se ne nadoknadi. Stikalo »Opomniki na telefon« pri vsakem ljubljenčku (privzeto vključeno). Tap odpre »Moj pravi ljubljenček«.

**P5 Zdravje.** Opomniki: cepljenje, zajedavci, pregled pri veterinarju, zdravilo, nega, drugo (z naslovom). Datum naslednjič, ponavljanje (1–730 dni ali enkratno), opomba. **»Opravljeno«** zapiše vnos v zdravstveni dnevnik in premakne naslednji datum za ponavljanje od dneva opravljanja (enkratni opomnik se zaključi). Stanje: zamujeno / danes / v 7 dneh / kasneje. **Do 30 opomnikov.** Brez diagnoz in nasvetov — samo zapiski družine.

**P6 Teža in sprehodi.** Teža v kg (shrani se v gramih), datum, opomba; zadnjih 30 meritev. Sprehod z minutami (1–600) in opombo; vsota tega in prejšnjega tedna (pon–ned). Datumi od 1. 1. 2000 do danes. Opozorilo ob odstopanju teže **ni** v prvi različici (rabi norme po pasmi in starosti — kasneje).

**P7 Dostop in plačilo.** Stikalo `real_pet` v /admin → Funkcije: izključeno / testne družine / vsi. Dokler naročnina ni v trgovinah, je del **brezplačen predogled** (`access: preview`). **Zgrajeno 20. 12. 2026 (M6-P05), za drugim stikalom »Zahtevaj naročnino« (privzeto izključeno):** ko je vključeno, lahko podatke dodajajo in spreminjajo samo družine z aktivno naročnino (`subscribed`); brez nje ali po izteku je vse **samo za branje** (podatki ostanejo, izbris ljubljenčka vedno dela, opomniki se ustavijo, otrok vidi »odkljukavanje je ustavljeno«, nikoli besede o nakupu). Izdelka sta narejena 26. 12. 2026 v obeh trgovinah in RevenueCat: `petprep_real_pet_monthly` (asistent, 5,99 €) in `petprep_real_pet_calls_monthly` (asistent + 10 minut klicev, 10,99 €), oba mesečna (letne ni — David 25. 12.); prodaja še ni vključena. Naročnina (lažna vrata so merila 2,99 / 5,99 € na mesec, D3) — izdelke v trgovinah naredi David; kaj se zgodi s podatki, ko naročnina poteče (predlog: ostanejo, samo za branje), odloči David pred prodajo.

**P8 Zasebnost.** Podatki pripadajo družini: v izvozu podatkov (`real_pets`) in se izbrišejo z družino. Brez tretjih ponudnikov, brez fotografij v prvi različici (otrokov obraz), otrok v svojem delu vidi samo naloge (brez zdravja, teže in imen drugih).

**P9 Ni v prvi različici (naslednji koraki):** ~~push opomniki staršem za zdravje in nežen opomnik pred prekinitvijo niza~~ (zgrajeno 20. 12. 2026, M6-P04 → P4a), tedenski cilji in značke, kartice za deljenje, prenos navad iz izziva (§1; vrsta in pasma ob »Dobili smo …« se že prenesejo — M6-P06, 20. 12. 2026), ~~AI asistent~~ (→ §7, klepet na strežniku zgrajen 25. 12. 2026), ovratnice, veterinarski triage, genetika, partnerji (zavarovanja, hrana).

Tehnično: `docs/engineering/ARCHITECTURE.md` §2 (*»Moj pravi ljubljenček« — real pets*) in §3 (`/api/parent/real-pets…`, `/api/child/real-pets…`).

## 7. AI asistent in telefonska receptorka (David 25. 12. 2026)

> David: »začnimo urejat … ta AI asistent bo tudi našo receptorko imel … da lahko uporabniki pokličejo pa se AI oglasi«. Pravila spodaj so Claudova izvedba; David jih lahko spremeni.

**A1 Naročnini (odločil David 25. 12. 2026).** **5,99 €** na mesec: »Moj pravi ljubljenček« s klepetom in opomniki. **10,99 €** na mesec: isto in 10 minut klicev, ko pokliče starš. Dodatnih 10 minut 4,99 €, ne potečejo. Pravilo: po DDV, proviziji trgovine in stroških mora ostati polovica cene tudi pri polni porabi. Klicev AI na mobilne telefone za zdaj ni (predragi), namesto njih obvestilo v aplikaciji. *Naročnini sta v trgovinah narejeni (26. 12. 2026, prodaja izključena); izdelek za dodatnih 10 minut in telefon še ne.*

**A2 Klepet (M6-A01 strežnik, M6-A02 aplikacija; zgrajeno, izklopljeno).** Samo za starše, za vsakega ljubljenčka svoj. Odgovor ima oceno nujnosti: **takoj · danes · v nekaj dneh · opazuj doma · ni zdravstvena težava**. Brez diagnoze, brez zdravil in odmerkov; ob dvomu višja stopnja. Odgovor z odmerkom ali z nasvetom, naj žival dobi zdravilo za ljudi, se zamenja z »o tem odloči veterinar«.

**A3 Nujni znaki.** Težko dihanje, krči, nezavest, zastrupitev, zaužit predmet, napihnjen trebuh, ne more urinirati, huda poškodba, močna krvavitev, vročinski udar in barva dlesni: fiksno pravilo jih prepozna **pred AI** in takoj napoti k veterinarju (z imenom in telefonom, ki ju je starš vpisal). Ne šteje v porabo in dela tudi, ko AI ne. Starš lahko pove, da ni nujno, in dobi odgovor AI. AI pri naslednjem vprašanju ve za opozorilo. **Če je žival ugriznila človeka**, isto pravilo najprej napoti k zdravniku (v sili 112) in svetuje, naj žival in otroka ločijo; brez oznake nujnosti za veterinarja.

**A4 Privolitev in podatki.** Pred prvim vprašanjem vsak starš posebej privoli, da gredo podatki o živali in vprašanje ponudniku AI; privolitev lahko kadarkoli prekliče; ob novem besedilu jo da znova. Sami ne dodamo imen ljudi, stikov, podatkov o otroku ali veterinarju. **Kar starš napiše v vprašanje, naslov ali opombo, pa se pošlje**, brez e-naslovov in telefonskih številk; besedilo privolitve (v aplikaciji, vedno v celoti vidno) ga zato prosi, naj ne piše imen, in našteje ponudnike (fal, OpenRouter, Google). Če strežnik zahteva novejše besedilo, kot ga ima aplikacija, vprašati ni mogoče, dokler je starš ne posodobi. Klepet vidijo in lahko izbrišejo vsi starši v družini. Pri nas so sporočila šifrirana, izbrišejo se po 90 dneh ali takoj na zahtevo, so v izvozu podatkov. Ponudniku fal naročimo, naj zahtevka ne hrani; hramba pri OpenRouterju in Googlu še ni preverjena.

**A5 Omejitve.** 100 vprašanj na družino na mesec (mesec družine), eno naenkrat. Neuspel odgovor se ne šteje, razen če je bil klic AI že plačan (sicer bi ena družina lahko porabila skupno mejo). Izbris klepeta porabe ne ponastavi. Skupna meja za vse družine 2 $ na dan in 20 $ na mesec.

**A7 Baza znanja (M6-A03b, 26. 12. 2026).** K vprašanju strežnik doda največ štiri vnose iz naše baze o hrani (`docs/research/care`, objavljeni in preverjeni vnosi za psa in muco) in največ tri kratka dejstva o vsakdanji negi (obroki, voda, spanje, gibanje, igra, čistoča, zobje, šolanje; viri iz `dog-data` / `cat-data`). Najde jih po besedah v slovenščini, angleščini in nemščini, brez AI. Asistent se vnosa drži in nikoli ne sme zveneti varneje od njega; o živilu brez vnosa pove, da preverjenega podatka nimamo. Ponudniku gredo samo splošna dejstva, zato privolitev ostane ista. ✅ Preizkus s pravim modelom (26. 12. 2026, David odobril do 1 $, porabljeno 0,07 $): 10 izmišljenih vprašanj v sl / en / de, vsi odgovori so se držali baze, tudi »nimamo preverjenih podatkov« za živilo brez vnosa; povprečno 0,007 $ na odgovor, največ 0,0087 $ (ocenil Claude, ne veterinar). Popravek po preizkusu: vprašanja o učenju čistoče (»Koliko časa zdrži, da ne lula?«) ne sprožijo več stalnega opozorila »ne more urinirati«.

**A8 Minute klicev (M6-A05, 26. 12. 2026; strežnik zgrajen, telefona še ni).** Štejemo v sekundah. **V paketu 10,99 € je 10 minut na plačano obdobje naročnine** (ne na koledarski mesec: nakup 31. v mesecu sicer prinese 20 minut za eno plačilo); neporabljene minute obdobja se ne prenesejo. **Dokupljenih 10 minut (4,99 €) ne poteče nikoli** in jih je mogoče porabiti tudi brez naročnine *(privzeta izbira Claude; pravilo »ne potečejo« je Davidovo)*. Klic porabi najprej minute iz paketa, nato dokupljene; pogovor, ki se začne pred koncem obdobja, gre v staro obdobje. Naenkrat en klic na družino, najdlje 10 minut ali kolikor je še minut. Če klic traja dlje, družini tega ne štejemo. Brezplačni preizkus naročnine minut ne da. Vračilo denarja vzame, kar je od tistega nakupa ostalo. Shranimo samo dolžino klica, brez telefonske številke in posnetka.

**A6 Pred vklopom za uporabnike:** ✅ preizkus odgovorov s pravim modelom (25. 12. 2026: 30 izmišljenih vprašanj v sl / en / de, vsa z ustrezno ali višjo stopnjo nujnosti, brez odmerkov in zdravil za ljudi; povprečno 0,005 $ na odgovor, največ 0,0085 $; ocenil Claude, ne veterinar). Še manjka: pregled zaslona na telefonu (posebej tipkovnica na Androidu), dopolnjena politika zasebnosti in preverjena hramba pri OpenRouterju in Googlu, višja skupna meja (20 $ zadošča za približno 950 vprašanj, manj kot 10 družin s polno porabo: proračun vsako vprašanje šteje po rezervaciji 0,021 $, dejanski strošek je približno štirikrat nižji), pravni pregled (meja do veterinarske dejavnosti).
