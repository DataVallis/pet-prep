# Prenos iOS aplikacije PetPrep na drug Apple Developer račun

> Stanje: načrt 26. 11. 2026 (Claude, klepet brez repozitorija); 7. 12. 2026 v repozitoriju, A4 / C3 kot ukaza `apple:transfer-prepare` / `apple:transfer-complete`. Iz: Data Vallis d.o.o. (Team ID `4345XU4MU8`) → račun »David Tacer s.p.« (Team ID **`48KD9937DT`**, David 8. 12. 2026).
> **Stanje 21. 12. 2026: prenos SPREJET** — aplikacija je na ekipi `48KD9937DT` (ascAppId `6818167116`). Narejeno v EAS isti dan: C1 push ključ `N3TSZSUQY7`, C4 certifikat (velja do 21. 12. 2027) + profil `2V6T734K2T`, ključ App Store Connect API za oddajo `7Q89DN4BLN` (issuer `9815e2a3-539d-4d7a-ace3-9b335a8511d6`). C3 narejen (ključ `2Z676BNQ7L`, `Migrated: 1`). C2 narejen (RevenueCat ključa `5TW9343XCK` in `Q6A599MRNS`), App Privacy (E) objavljen.
> **Stanje 22. 12. 2026: 4.2.1 (gradnja 46) ODOBRENA** — oddana v pregled 21. 12. ob 22:54, odobritev sporočil David 22. 12. zjutraj; izdaja samodejna po odobritvi. David je gradnjo iz TestFlighta preizkusil na telefonu (»vse je ok, dela app«), push z novim ključem prihaja, iOS OTA na 4.2.1 deluje (`015c20a3`). Odprto: D, Android gradnja 4.2.2 (4.2.1 se izpusti), starostna ocena (dve novi Applovi vprašanji, rok 15. 1. 2027).
> David 7. 12.: prenos zdaj, aplikacija še ni javna; status trgovca (DSA) novega računa je še »In Review« (sprejeto). Ostane na s.p.; RevenueCat isti projekt, samo novi ključi. Gradnja 4.1.9 **po** prenosu, z novo ekipo.
> David 26. 11.: aplikacija je bila že izdana v App Store, zato je pravi prenos (App Transfer) mogoč.
> Bundle ID, Apple ID aplikacije, ocene, izdelki za nakup in Expo / EAS projekt ostanejo isti. Zamenja se Apple ekipa (Team ID) in z njo vsi ključi.

## Kaj se zgodi uporabnikom

- Aplikacija ostane v App Store, posodobitve tečejo naprej.
- **Push:** žetoni naprav ostanejo veljavni; pošiljanje deluje šele z APNs ključem nove ekipe (korak C1). Nova gradnja za to ni potrebna.
- **OTA (EAS Update):** deluje naprej na obstoječo gradnjo — vezan je na Expo projekt, ne na Apple ekipo.
- **Dvojna obvestila (najdeno in popravljeno 22. 12. 2026):** z novim keychainom dobi telefon tudi nov Expo žeton, stari pa še dostavlja, zato je vsako obvestilo prišlo dvakrat (staro v prejšnjem jeziku). Strežnik ob prvi prijavi iz 4.2.1 staro prijavo istega uporabnika izklopi (`PushDeviceService::retireInstallsBeforeTransfer`). Pozabljen je tudi izbrani jezik aplikacije — izbere se znova v nastavitvah.
- **Enkratna ponovna prijava:** po prvi novi gradnji, podpisani z novo ekipo, aplikacija ne more več brati starega keychaina (SecureStore). Starši se prijavijo znova, otroci enkrat vnesejo PIN. OTA tega ne sproži, samo nova gradnja iz trgovine.
- **Prijava z Apple:** Apple ID uporabnika (`sub`) je vezan na ekipo. Brez selitve (A4 + C3) bi starši z Apple prijavo po prenosu veljali za nove uporabnike.

## A. Priprava (pred prenosom)

1. **Novi račun (s.p.) pripravljen** — App Store Connect → *Business*: sprejeti najnovejši pogodbi (Free + Paid Apps), vpisana banka in davčni obrazci, status »Active«. Potrjen status trgovca (DSA) za EU. Zapiši **Team ID** novega računa (developer.apple.com → Membership) in Apple ID nosilca računa.
2. **Stari račun (Data Vallis):** sprejete najnovejše pogodbe; nobena verzija ni v *Waiting for Review / In Review / Pending Developer Release / Pending Apple Release / Processing*; izdelki za nakup so *Approved*, *Ready to Submit*, *Developer Removed from Sale* ali *Rejected* (izdelkov »Želje« ne oddajaj v pregled pred prenosom).
3. **Varnostna kopija:** posnetki zaslona vseh zavihkov v App Store Connect (opis, App Privacy, starostna ocena, cene, izdelki, podatki za pregled), prodajna poročila do dneva prenosa, številka Apple ID aplikacije (= `ascAppId`) in SKU.
4. **Prijava z Apple — prenosni identifikatorji (PRED prenosom, B1 šele, ko je to zeleno):** na strežniku, s ključem STARE ekipe (trenutni `APPLE_TEAM_ID` / `APPLE_KEY_ID` / `APPLE_SIGN_IN_PRIVATE_KEY` v `/opt/petprep/.env`):
   ```bash
   ssh -i ~/.ssh/petprep_deploy_key deploy@138.199.172.97
   docker compose -f /opt/petprep/repo/backend/compose.production.yaml exec app php artisan apple:transfer-prepare --target-team=48KD9937DT --dry-run
   docker compose -f /opt/petprep/repo/backend/compose.production.yaml exec app php artisan apple:transfer-prepare --target-team=48KD9937DT
   ```
   `--dry-run` samo prešteje. Ukaz za vsak zapis `user_social_accounts` s ponudnikom `apple` pri Applu pridobi `transfer_sub` za novo ekipo in ga shrani (`transfer_sub`, `transfer_team_id`); izpiše samo števila. Uspeh = »All Apple identities are ready for the transfer.« (ali »No parent uses Sign in with Apple« — potem A4 ni potreben). Ponovni zagon je varen (preskoči že pridobljene). Če javi `invalid_client`: na strežniku ni ključa stare ekipe — preveri `APPLE_SIGN_IN_PRIVATE_KEY` (base64 `.p8`) in `APPLE_KEY_ID`. Kdor se z Apple na novo registrira med A4 in B1, nima identifikatorja: tik pred B1 ukaz zaženi še enkrat. Services ID za prijavo na petprep.si/redeem pusti povezan z aplikacijo — prenese se z njo (Apple: Services ID-jev ni treba razdružiti).
5. **RevenueCat:** v nastavitvah iOS aplikacije preveri, da je vpisan *app-specific shared secret* (rezerva med prenosom). Ničesar ne briši.
6. **TestFlight:** odstrani vse gradnje in vse testerje ter izprazni polja *Test Information* v vseh jezikih (Apple to zahteva pred prenosom). Testerje si prej zapiši (9).
7. **Apple ID-ja:** ugotovi, s katerim Apple ID-jem si *Account Holder* starega in novega računa — prenos lahko sproži in sprejme samo Account Holder.

## B. Prenos

1. **Stari račun** → App Store Connect → *Apps* → PetPrep → *App Information* → čisto spodaj **Transfer App** → *Done* (preveri pogoje) → vpiši Apple ID nosilca in Team ID novega računa → sprejmi pogoje → **Request Transfer**.
2. **Novi račun** → App Store Connect → *Business* → razdelek **App Transfers** → *Review* → izpolni zahtevane podatke (kontakt za pregled, URL podpore, politika zasebnosti …) → **Accept**. Rok je 60 dni; do sprejema ima aplikacija dodatno oznako *Pending App Transfer*.
3. Počakaj na e-pošto, da je prenos končan, in preveri, da je aplikacija z vsemi izdelki v novem računu.

## C. Takoj po prenosu (isti dan, v tem vrstnem redu)

1. **Push (najprej):** v mapi `mobile/` zaženi `eas credentials` → *iOS* → profil *production* → prijavi se z Apple ID-jem s.p. in izberi novo ekipo → **Push Notifications: Manage your Apple Push Notifications Key** → *Set up a new push key*. Nato na expo.dev → projekt → *Credentials* → iOS preveri, da je aplikaciji dodeljen ključ nove ekipe, in odstrani dodelitev starega ključa (Data Vallis). Preizkus: push na svoj telefon (expo.dev/notifications ali dogodek v aplikaciji) — mora priti brez nove gradnje.
2. **RevenueCat:** App Store Connect (novi račun) → *Users and Access → Integrations* → ustvari **In-App Purchase key** in **App Store Connect API key** → vpiši oba v RevenueCat pri isti iOS aplikaciji (SDK ključ v aplikaciji ostane). Preveri *shared secret* in URL za App Store Server Notifications. Naredi testni nakup v sandboxu.
3. **Prijava z Apple:** developer.apple.com (nova ekipa) → *Keys* → nov ključ s *Sign in with Apple* (primarni App ID `com.datavallis.petprep`) → prenesi `.p8`. Na strežniku v `/opt/petprep/.env` zamenjaj `APPLE_SIGN_IN_PRIVATE_KEY` (base64 celotne `.p8` v eni vrstici: `base64 -i AuthKey_XXXX.p8 | tr -d '\n'`), `APPLE_KEY_ID` in `APPLE_TEAM_ID` (nova ekipa) → `docker compose -f /opt/petprep/repo/backend/compose.production.yaml up -d --force-recreate --no-deps app reverb queue queue-broadcasts scheduler` → nato `docker compose -f /opt/petprep/repo/backend/compose.production.yaml exec app php artisan apple:transfer-complete --dry-run` in isto brez `--dry-run`. Ukaz zamenja `transfer_sub` za nov `sub` nove ekipe (stari ostane v `legacy_subject`), zavrne zagon, dokler strežnik podpisuje s staro ekipo, in mora steči **v 60 dneh** po prenosu. Kdor se prijavi prej, se poveže sam (Applov žeton nosi `transfer_sub`). Preizkusi: prijava z Apple v aplikaciji, prijava na petprep.si/redeem, izbris računa z Apple. Znova registriraj domeno in pošiljatelja za Apple »Hide My Email« naslove.
4. **Podpisovanje v EAS:** `eas credentials` → *iOS* → *production* → nova ekipa → EAS naj ustvari nov **Distribution Certificate** in **Provisioning Profile**. Isto za profil *preview / development*, če ju uporabljaš.
5. **Stari Team ID v repozitorijih (preverjeno 21. 12. 2026):** `app.json` nima `ios.appleTeamId`, `eas.json` → `submit.production` je prazen, `apple-app-site-association` na petprep.si ne obstaja (aplikacija nima *associated domains*), GitHub workflowi ekipe ne uporabljajo. Zamenjani sta samo privzeti vrednosti `team_id` / `key_id` v `backend/config/services.php` (nova ekipa, Key ID `2Z676BNQ7L`, + `.env.example`, `docs/PRODUCTION_ENV.md`); na strežniku veljajo vrednosti v `/opt/petprep/.env`. **`appleTeamId` / `ascAppId` NE dodajaj v `app.json` / `eas.json` mimo nove gradnje:** `eas.json` in `ios` del `app.json` štejeta v fingerprint, zato bi živa različica 4.2.0 (iOS in / ali Android) nehala dobivati OTA. Oddaja uporablja ključ iz EAS; `eas submit` za aplikacijo vpraša ali jo najde po bundle ID.
6. **Nova gradnja:** številka različice mora biti višja od 4.2.0 (ta je že v trgovini, zato App Store Connect nove gradnje 4.2.0 ne sprejme); določi jo David. Sprememba `version` spremeni runtime — združi jo tik pred gradnjo, ker OTA od takrat dosežejo samo novo gradnjo (isto velja za Android, dokler nima svoje). `eas build -p ios --profile production` → `eas submit -p ios` → TestFlight (interno) → preizkusi: push, nakup, prijava z Apple in Google, koraki (HealthKit), OTA. Nato oddaj v pregled. V opombe za testerje / »What's New« napiši, da je potrebna enkratna ponovna prijava.
7. **TestFlight:** znova ustvari skupine in povabi testerje.

## D. Čiščenje

1. ~~`node scripts/record-app-release.mjs` po novi gradnji~~ ✅ zapis je naredil OTA 22. 12. (4.2.1).
2. Stari račun: prekliči stari APNs ključ in ključ za prijavo z Apple (šele ko vse deluje na novih), ustvari nov *shared secret*, če ga je kdo zunaj imel.
3. expo.dev → *Credentials*: izbriši nabor poverilnic stare ekipe za ta bundle ID.
4. Posodobi `HANDOFF.md`, `ROADMAP.md` (Key ID / Team ID), `PRODUCTION_ENV.md`, pravne strani in opise, kjer je naveden prodajalec.

## E. App Privacy (objavljeno 21. 12. 2026)

Prej je pisalo »Data Not Collected«, kar ni držalo. Odgovori po Applovih definicijah (»collect« = podatek gre z naprave in ga hranimo), politiki zasebnosti in kodi; David potrdil 21. 12. 2026. Ob novi vrsti podatkov v aplikaciji tabelo in App Store Connect dopolni. **Sledenje (tracking): povsod Ne.**

| Vrsta | Kaj pri nas | Namen | Povezano z uporabnikom |
|---|---|---|---|
| Name | ime starša, vzdevek otroka | App Functionality | Da |
| Email Address | e-pošta starša; obvestilo o novi funkciji, če ga starš vklopi | App Functionality, Developer's Advertising or Marketing | Da |
| Health | koraki / potiski vozička iz Apple Health (HealthKit) | App Functionality | Da |
| Fitness | koraki iz senzorja gibanja | App Functionality | Da |
| Purchase History | nakupi prek RevenueCat | App Functionality, Analytics | Da |
| User ID | ID računa (tudi v RevenueCat) | App Functionality | Da |
| Device ID | žeton za potisna obvestila | App Functionality | Da |
| Gameplay Content | skrb za ljubljenčka, ocene, igre | App Functionality | Da |
| Other User Content | podpis pogodbe s prstom, zapisi o pravem ljubljenčku | App Functionality | Da |
| Product Interaction | odpiranje pregleda za starše | Analytics | Da |
| Crash Data, Other Diagnostic Data | poročila o napakah (stikalo je vklopljeno: poročila prihajajo) | App Functionality | **Ne** |
| Other Data Types | leto rojstva otroka, »Kje ste izvedeli za PetPrep?« | App Functionality, Analytics | Da |

Ne označi: Location (GPS ni, časovni pas ni lokacija), Contacts, Photos or Videos, Audio Data, Browsing / Search History, Advertising Data, Payment Info (kartico obdela Apple).

## Opomba

Vsak naslednji prenos (npr. s s.p. na PetPrep d.o.o.) ponovi korake C1–C6 in znova odjavi vse uporabnike. Če bo račun PetPrep d.o.o. pripravljen v nekaj tednih, je ceneje prenesti enkrat, naravnost tja.
