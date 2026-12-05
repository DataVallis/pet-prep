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
     ```
     `Naslov:` je lahko tudi v naslednji vrstici; opis se konča pri `Nastavitve:` ali naslednjem `##`. Drugi razdelki (TikTok, Instagram, Opombe) se ne berejo.
2. GitHub Actions **YouTube reels** teče vsak dan ob 15:07 in 16:07 UTC; skripta spusti naprej le zagon **od 17:00 po ljubljanskem času** in samo, če ta dan še ni šel gor noben reel (en reel na dan; GitHub lahko zagon zamakne).
3. Skripta izbere **najstarejši** reel z datumom ≥ `YT_SINCE` (privzeto `2026-12-04`), ki ima `.md`, in ga naloži. Pri več verzijah istega sluga šteje samo najvišji `vN`. Slug, ki je že v `youtube-uploads.json`, se ne nalaga nikoli več (nova verzija že objavljenega reela = nov slug). Če je na kanalu že video z enakim naslovom, se reel samo zapiše, ne naloži (varovalka, če se zapis ne bi shranil).
4. Nastavitve videa: naslov in opis iz `.md`, hashtagi iz naslova/opisa → oznake (brez `#shorts`), **Not made for kids** (razen če `.md` izrecno pravi `Made for kids = Yes`), **Altered content = Yes** (`containsSyntheticMedia`; `Altered content = No` v `.md` ga izklopi), kategorija iz `.md` ali privzeto **Comedy** (MEDIA_DRIVE.md), jezik EN, vidnost iz spremenljivke `YT_PRIVACY`.
5. Po uspešni objavi workflow v `main` zapiše vrstico v `brand/marketing/youtube-uploads.json` (commit `[skip ci]`) in v povzetek zagona napiše povezavo `youtube.com/shorts/<id>`.

**Kar se NE zgodi samodejno:** reeli pred `YT_SINCE`, videi brez `.md` (povzetek zagona jih našteje kot ⚠️), videi zunaj mape promo (npr. app-demo videi so na Drive samo kot `.md` — mp4 je v iCloud `_videi-za-odobritev`; za objavo ga je treba dati v promo), seznami predvajanja, sličice (YouTube Shorts izbere okvir sam), glasba.

> ⚠️ **Zvok:** reeli iz VIDEO_PIPELINE so brez zvoka (»glasbo dodaj ob objavi«). Samodejna objava naloži datoteko, kot je. Če želiš glasbo, mora biti že v mp4 (YouTube Audio Library ali izvirna glasba — ne TikTok izvoz zaradi Content ID).

## 2. Ročni zagoni

Actions → **YouTube reels** → *Run workflow*:
- `dry_run` (privzeto vklopljeno): prebere Drive in kanal, pokaže, kaj bi naložil, ne naloži ničesar.
- `privacy`: za ta zagon namesto `YT_PRIVACY`.
- `only`: točno ime mp4 (prezre `YT_SINCE`, nikoli ne naloži že objavljenega sluga).
- `test` (z `only`): objava z naslovom »[TEST] …« (zasebna, razen če je izbran `privacy`), ki se **ne zapiše** — pravi reel gre pozneje normalno; po obdelavi skripta znova prebere vidnost in opozori, če je YouTube video zaklenil. Testni video po pregledu izbriši v YouTube Studiu (žeton nima pravice za brisanje).

Izklop: Actions → YouTube reels → *Disable workflow* ali spremenljivka `YT_ENABLED` ≠ `true`.

## 3. Revizija YouTube API (pomembno)

YouTube vsak video, naložen prek API-ja iz **nerevidiranega** Google Cloud projekta (ustvarjenega po 28. 7. 2020), zaklene kot **zasebnega** — za vedno, tudi po poznejši odobritvi. Zato:
- do odobritve revizije je `YT_ENABLED` izklopljen, naložen je samo en testni video (`test`),
- revizijo odda David (§4 korak 8); ko je odobrena: `YT_PRIVACY = public`, `YT_ENABLED = true`.
- Kvota: nalaganje je svoje vedro (privzeto 100 nalaganj na dan na projekt) — en reel na dan je daleč pod mejo.

## 4. Enkratna nastavitev (David)

1. **Google Cloud projekt:** [console.cloud.google.com](https://console.cloud.google.com) (prijavljen z Google računom, ki ima kanal @petprep-si) → zgoraj izbirnik projekta → **New project** → ime `PetPrep YouTube` → *Create*.
2. **API-ja:** *APIs & Services → Library* → poišči **YouTube Data API v3** → *Enable*; nato **Google Drive API** → *Enable*.
3. **Zaslon soglasja:** *Google Auth Platform* (ali *APIs & Services → OAuth consent screen*) → *Get started* → App name `PetPrep Reels`, support email = tvoj → Audience **External** → kontakt = tvoj e-naslov → *Create*. Nato **Audience → Publish app → Confirm** (status *In production*). Brez tega žetoni po 7 dneh nehajo delovati. Preverjanja aplikacije (verification) ne oddajaj.
4. **OAuth odjemalec:** *Clients → Create client* → Application type **Web application**, ime `PetPrep reels` → *Authorized redirect URIs* → **Add URI** → `https://developers.google.com/oauthplayground` → *Create*. Kopiraj **Client ID** in **Client secret**.
5. **Žeton za kanal:** odpri [OAuth 2.0 Playground](https://developers.google.com/oauthplayground) → zobnik desno zgoraj → obkljukaj **Use your own OAuth credentials** → prilepi Client ID in secret (Access type: *Offline*). Levo v polje *Input your own scopes* prilepi
   `https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.readonly`
   → **Authorize APIs** → izberi svoj račun; če vpraša za kanal, izberi **PetPrep (@petprep-si)** → »Google hasn't verified this app« → *Advanced* → *Go to PetPrep Reels (unsafe)* → *Continue / Allow* → **Exchange authorization code for tokens** → kopiraj **Refresh token**.
6. **Žeton za Drive:** v Playgroundu levo klikni *Step 1* znova, v polje prilepi `https://www.googleapis.com/auth/drive.readonly` → *Authorize APIs* → izberi **svoj osebni račun** (lastnik mape PetPrep na Drive, ne kanala) → *Allow* → *Exchange…* → kopiraj **Refresh token**. (Če je kanal na istem računu kot Drive, je to vseeno ločen žeton — tako je najbolj jasno.)
7. **GitHub:** `DataVallis/pet-prep` → *Settings → Secrets and variables → Actions*.
   - Zavihek **Secrets** → *New repository secret* (4×): `YT_CLIENT_ID`, `YT_CLIENT_SECRET`, `YT_REFRESH_TOKEN` (iz koraka 5), `YT_DRIVE_REFRESH_TOKEN` (iz koraka 6).
   - Zavihek **Variables** → *New repository variable*: `YT_PRIVACY` = `private`. (`YT_ENABLED` še ne nastavi.)
   - Sporoči Claudu → zažene *dry run* in en `test` (zaseben »[TEST]« video) ter preveri, da je vse prav.
8. **Revizija:** odpri [YouTube API Services – Audit and Quota Extension Form](https://support.google.com/youtube/contact/yt_api_form) → vrsta zahteve *audit* (revizija za odklep javnih objav). Izpolni: podjetje PetPrep d.o.o., Google Cloud *Project number* (Cloud Console → domača stran projekta), opis uporabe: *»Internal tool, single user: a GitHub Actions script uploads our own finished short videos to our own channel @petprep-si once a day (videos.insert, youtube.readonly to avoid duplicates). No other users, no user data stored, no public UI.«* Priloži posnetek zaslona povzetka zagona, če ga zahtevajo. Odgovor pride po e-pošti (lahko nekaj tednov) — vprašanja preusmeri Claudu.
9. **Po odobritvi:** *Variables* → `YT_PRIVACY` = `public` in nova spremenljivka `YT_ENABLED` = `true`. Od naslednjega dne ob 17:00 gre gor en reel na dan. Testni »[TEST]« video izbriši v YouTube Studiu.

Žeton za kanal preklican / geslo spremenjeno → zagon pade z `invalid_grant`: ponovi korak 5 (ali 6) in zamenjaj secret.
