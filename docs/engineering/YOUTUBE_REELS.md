# Reeli → YouTube Shorts (samodejna objava)

> Odločitev David, 5. 12. 2026: »dej to morma narest da bo avtoamtsko na youtube objavljalo reelse«; izbral **»javno vsak dan ob 17:00«**.
> Koda: `scripts/youtube-reels.mjs` (testi `scripts/tests/youtube-reels.test.mjs`), workflow `.github/workflows/youtube-reels.yml`, zapis objav `brand/marketing/youtube-uploads.json`.

## 1. Kako deluje

1. Agent (ali David) odloži končni reel na Google Drive v **PetPrep → CGP → videji → promo** (id `1MtYyanYgEvA_27BoHsnsIh2sX9HU5DDI`, `MEDIA_DRIVE.md`):
   - `YYYY-MM-DD_reel-<slug>_vN.mp4` (9:16, do 3 min — Shorts),
   - `YYYY-MM-DD_reel-<slug>_vN.md` z istim imenom in razdelkom **`## YouTube Shorts`**:
     ```
     ## YouTube Shorts
     Naslov: Puppies don't stay puppies 🐶 Suki grew up in 4 weeks | PetPrep #shorts
     Opis:
     <več vrstic, s privzetim zaključkom iz MEDIA_DRIVE.md>
     Nastavitve: Not made for kids, Altered content = Yes, kategorija Pets & Animals, jezik English.
     Sličica: 5
     ```
     `Naslov:` je lahko tudi v naslednji vrstici; opis se konča pri `Nastavitve:` ali naslednjem `##`. `Sličica:` (tudi `Thumbnail:`, neobvezno) = sekunda videa za naslovnico. Drugi razdelki (TikTok, Instagram, Opombe) se ne berejo.
2. GitHub Actions **YouTube reels** teče vsak dan ob 15:07 in 16:07 UTC; skripta spusti naprej le zagon **od 17:00 po ljubljanskem času** in samo, če ta dan še ni šel gor noben reel (en reel na dan; GitHub lahko zagon zamakne).
3. Skripta izbere **najstarejši** reel z datumom ≥ `YT_SINCE` (privzeto `2026-12-04`), ki ima `.md`, in ga naloži. Pri več verzijah istega sluga šteje samo najvišji `vN`. Slug, ki je že v `youtube-uploads.json`, se ne nalaga nikoli več (nova verzija že objavljenega reela = nov slug). Če je na kanalu že video z enakim naslovom, se reel samo zapiše, ne naloži (varovalka, če se zapis ne bi shranil).
4. Nastavitve videa: naslov in opis iz `.md`, hashtagi iz naslova/opisa → oznake (brez `#shorts`), **Not made for kids** (razen če `.md` izrecno pravi `Made for kids = Yes`), **Altered content = Yes** (`containsSyntheticMedia`; `Altered content = No` v `.md` ga izklopi), kategorija iz `.md` ali privzeto **Comedy** (MEDIA_DRIVE.md), jezik EN, vidnost iz spremenljivke `YT_PRIVACY`.
5. **Pred nalaganjem** (ffmpeg v workflowu, David 5. 12. 2026: »cover slika … se komaj vidi … prvi frame črn«):
   - **temen začetek se odreže:** skripta izmeri svetlost prvih 3 s; če se reel začne s črnim / temnim okvirjem (pojemanje iz črne), ga odreže do prvega svetlega okvirja (≥ 60 % najsvetlejšega, vsaj 25) in znova kodira (H.264 CRF 18, zvok nespremenjen). Reel, ki se začne svetlo, ostane bajt za bajtom enak.
   - **naslovnica:** iz `.md` `Sličica: <s>` ali samodejno — med okvirji (vsake 0,5 s, brez prvih 0,5 s in zadnjih 3 s odjavne slike) izbere najdaljši niz najsvetlejših in najbolj barvitih okvirjev in vzame njegovo sredino (umirjen okvir, ne prehod). Po nalaganju jo nastavi s `thumbnails.set`. Če YouTube sličice ne sprejme (npr. kanal brez potrditve s telefonom), je v povzetku ⚠️, video pa ostane objavljen.
   - **seznam predvajanja:** vsak objavljen reel (ne `test`) doda na seznam **»PetPrep Reels«** (ime v spremenljivki `YT_PLAYLIST`; seznam mora obstajati na kanalu). Potrebuje obseg `youtube` (§4 korak 5); brez njega je v povzetku ⚠️ in reel je vseeno objavljen.
6. Po uspešni objavi workflow v `main` zapiše vrstico v `brand/marketing/youtube-uploads.json` (commit `[skip ci]`) in v povzetek zagona napiše povezavo `youtube.com/shorts/<id>`.

**Kar se NE zgodi samodejno:** reeli pred `YT_SINCE`, videi brez `.md` (povzetek zagona jih našteje kot ⚠️), videi zunaj mape promo (npr. app-demo videi so na Drive samo kot `.md` — mp4 je v iCloud `_videi-za-odobritev`; za objavo ga je treba dati v promo), ustvarjanje seznama predvajanja (»PetPrep Reels« ustvari David v Studiu), glasba. Opomba: v Shorts viru in na mobilni aplikaciji YouTube lahko še vedno pokaže svoj okvir — po meri nastavljena sličica se zanesljivo vidi na kanalu, v iskanju in na seznamu.

> ⚠️ **Zvok:** reeli iz VIDEO_PIPELINE so brez zvoka (»glasbo dodaj ob objavi«). Samodejna objava naloži datoteko, kot je. Če želiš glasbo, mora biti že v mp4 (YouTube Audio Library ali izvirna glasba — ne TikTok izvoz zaradi Content ID).

## 2. Ročni zagoni

Actions → **YouTube reels** → *Run workflow*:
- `dry_run` (privzeto vklopljeno): prebere Drive in kanal, pokaže, kaj bi naložil, ne naloži ničesar.
- `privacy`: za ta zagon namesto `YT_PRIVACY`.
- `only`: točno ime mp4 (prezre `YT_SINCE`, nikoli ne naloži že objavljenega sluga).
- `fix` (z `only`): ID že objavljenega videa (npr. `W3z_eNWrd2I`) — iz mp4 v `only` izbere naslovnico, jo nastavi in doda video na seznam »PetPrep Reels«; ničesar ne naloži. Z `dry_run` samo pokaže, katero sekundo bi izbral.
- `test` (z `only`): objava z naslovom »[TEST] …« (zasebna, razen če je izbran `privacy`), ki se **ne zapiše** — pravi reel gre pozneje normalno; po obdelavi skripta znova prebere vidnost in opozori, če je YouTube video zaklenil. Testni video po pregledu izbriši v YouTube Studiu (skripta nikoli ne briše).

Izklop: Actions → YouTube reels → *Disable workflow* ali spremenljivka `YT_ENABLED` ≠ `true`.

## 3. Revizija YouTube API — ni potrebna (preverjeno 5. 12. 2026)

Starejša pravila YouTuba so videe iz nerevidiranih Google Cloud projektov zaklenila kot zasebne. David je 5. 12. oddal obrazec za revizijo; YouTube API Services je odgovoril, da za javne objave revizija ni več potrebna in da je nalaganje v ločenem vedru (1 enota na nalaganje, 100 na dan). Preverjeno: testni »[TEST]« video, naložen kot **unlisted**, je po obdelavi ostal unlisted (zagon 47526867812). Zahtevo za revizijo David umakne z odgovorom »Withdraw«.
- Vklop: `YT_PRIVACY = public`, `YT_ENABLED = true`.
- Če bi YouTube kdaj vrnil drugo vidnost, kot je zahtevana, povzetek zagona to označi z ⚠️ — takrat preveri YouTube Studio (»Locked as private« = omejitev kanala, pritožba v Studiu) in obrazec https://support.google.com/youtube/contact/yt_api_form.

## 4. Enkratna nastavitev (David)

1. **Google Cloud projekt:** [console.cloud.google.com](https://console.cloud.google.com) (prijavljen z Google računom, ki ima kanal @petprep-si) → zgoraj izbirnik projekta → **New project** → ime `PetPrep YouTube` → *Create*.
2. **API-ja:** *APIs & Services → Library* → poišči **YouTube Data API v3** → *Enable*; nato **Google Drive API** → *Enable*.
3. **Zaslon soglasja:** *Google Auth Platform* (ali *APIs & Services → OAuth consent screen*) → *Get started* → App name `PetPrep Reels`, support email = tvoj → Audience **External** → kontakt = tvoj e-naslov → *Create*. Nato **Audience → Publish app → Confirm** (status *In production*). Brez tega žetoni po 7 dneh nehajo delovati. Preverjanja aplikacije (verification) ne oddajaj.
4. **OAuth odjemalec:** *Clients → Create client* → Application type **Web application**, ime `PetPrep reels` → *Authorized redirect URIs* → **Add URI** → `https://developers.google.com/oauthplayground` → *Create*. Kopiraj **Client ID** in **Client secret**.
5. **Žeton za kanal:** odpri [OAuth 2.0 Playground](https://developers.google.com/oauthplayground) → zobnik desno zgoraj → obkljukaj **Use your own OAuth credentials** → prilepi Client ID in secret (Access type: *Offline*). Levo v polje *Input your own scopes* prilepi
   `https://www.googleapis.com/auth/youtube`
   (od 5. 12. 2026; prej `youtube.upload youtube.readonly` — ta ne dovoli dodajanja na seznam predvajanja. `youtube` pokrije nalaganje, branje, sličice in sezname; z njim žeton tehnično lahko tudi briše videe, skripta tega ne počne nikoli.)
   → **Authorize APIs** → izberi svoj račun; če vpraša za kanal, izberi **PetPrep (@petprep-si)** → »Google hasn't verified this app« → *Advanced* → *Go to PetPrep Reels (unsafe)* → *Continue / Allow* → **Exchange authorization code for tokens** → kopiraj **Refresh token**.
6. **Žeton za Drive:** v Playgroundu levo klikni *Step 1* znova, v polje prilepi `https://www.googleapis.com/auth/drive.readonly` → *Authorize APIs* → izberi **svoj osebni račun** (lastnik mape PetPrep na Drive, ne kanala) → *Allow* → *Exchange…* → kopiraj **Refresh token**. (Če je kanal na istem računu kot Drive, je to vseeno ločen žeton — tako je najbolj jasno.)
7. **GitHub:** `DataVallis/pet-prep` → *Settings → Secrets and variables → Actions*.
   - Zavihek **Secrets** → *New repository secret* (4×): `YT_CLIENT_ID`, `YT_CLIENT_SECRET`, `YT_REFRESH_TOKEN` (iz koraka 5), `YT_DRIVE_REFRESH_TOKEN` (iz koraka 6).
   - Zavihek **Variables** → *New repository variable*: `YT_PRIVACY` = `private`. (`YT_ENABLED` še ne nastavi.)
   - Sporoči Claudu → zažene *dry run* in en `test` (zaseben »[TEST]« video) ter preveri, da je vse prav.
8. **Revizija:** ni potrebna (§3).
9. **Vklop:** *Variables* → `YT_PRIVACY` = `public` in nova spremenljivka `YT_ENABLED` = `true`. Od naslednjega zagona ob 17:00 gre gor en reel na dan. Testne »[TEST]« videe izbriši v YouTube Studiu.

Žeton za kanal preklican / geslo spremenjeno → zagon pade z `invalid_grant`: ponovi korak 5 (ali 6) in zamenjaj secret.
