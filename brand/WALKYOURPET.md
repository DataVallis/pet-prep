# #walkyourpet — znamčna fraza in hashtag

> **Status:** potrjeno, David 26. 10. 2026: »To moramo resno uporabljat.«
> **Lastnik:** David · izvaja Claude / `growth-marketer`. Ta dokument je obvezno branje pred vsako objavo PetPrep na omrežjih.

## Od kod
26. 10. 2026 je imel Davidov otrok na obisku prijateljico. Odločali so se, ali gredo ven, in prijateljica je rekla napol v svojem jeziku, napol v angleščini: **»Lahko bi šli walk your pet«** 😁. Fraze nismo izmislili mi, ampak jo je izrekel otrok, ki aplikacijo pozna. Prav to je njena vrednost.

## Zakaj deluje
- **Glagol, ne slogan.** Pove, kaj narediš (greš ven), ne kaj aplikacija je.
- **Točno opiše igro.** Pri psu so sprehodi v PetPrep resnični koraki otroka (Apple Zdravje / Health Connect). Fraza pripelje otroka **ven, ne pred zaslon**, kar je naše pozicioniranje (David 18. 10. 2026: nikoli otrok, prilepljen na telefon).
- **Mednarodna.** Otroci jo uporabljajo v angleščini tudi sredi stavka v svojem jeziku. Ne potrebuje prevoda, zato je primerna za globalni trg in vse lokalizacije.
- **Kratka in kot hashtag berljiva:** `#walkyourpet` (vedno z malimi črkami).

## Pravila uporabe
1. **`#walkyourpet` je na vsaki objavi PetPrep** (Instagram, TikTok, Facebook, Reels, Stories, Shorts). Šteje v omejitev **največ 5 hashtagov** (David 9. 10. 2026), zato je vedno prvi ali drugi.
2. **Odjava in CTA:** kjer je prostor za zadnjo vrstico, uporabi **»Walk your pet.«** (npr. konec opisa, končna kartica, story). Ne prevajaj je, tudi v SL besedilih ostane angleška.
3. **Samo resnične zgodbe.** Ko fraza nastopa kot otrokov citat, mora biti citat resničen. Brez imen in obrazov otrok, razen z izrecnim soglasjem staršev, in nikoli imena tujih otrok. Na resničnih posnetkih pogovorov je majhna opomba (»Real conversation. Real kids.«).
4. **Dejstva:** »walk« pomeni korake **samo pri psu**. Pri mački koraki ne štejejo (igra s palico, `CAT_SPEC.md` Q1), zato fraze ne uporabljaj kot obljube za mačko. V mačji vsebini jo uporabi samo kot hashtag znamke ali šaljivo (npr. Curio ob mački, ki ne gre nikamor).
5. **Vizualno:** v naslovu in na končni kartici je fraza lahko v meti (`#7FE0B4` na grafitu); pisave in barve po `brand/README.md`.
6. **Ne kot zahtevo ali pritisk na otroka** (ne »Walk your pet or else …«). Ton je povabilo in veselje, kot ga je izrekel otrok.

## Spletna stran gibanja (David 30. 10. 2026)
- **petprep.si/walkyourpet** in **/sl/walkyourpet** (slug se ne prevaja), povezava v nogi pod »Podjetje«. Repo `pet-prep-website`, PR #128 (+ #129 popravki slovenščine).
- Vsebina: kako se je začelo (kartica #1 kot naslovna slika), kaj pomeni v aplikaciji (pasji sprehod = pravi koraki, brez GPS, HUD), »Pridružite se gibanju« (pojdi ven → fotografiraj trenutek brez obrazov in imen → objavi s #walkyourpet in označi @petprep.si; aplikacija ni potrebna), »Varno deljenje« (objavljajo starši, brez obrazov/imen otrok, ponovna objava samo z dovoljenjem, citati vedno resnični, brez pritiska), temno povabilo in pogosta vprašanja.
- Odločitev: stran gre v živo že z eno zgodbo; nima praznega »zidu«. Nove resnične trenutke dodajamo sproti (samo s soglasjem staršev).
- Aplikacije še ni v trgovinah, zato povabilo ni »prenesi in hodi«, ampak »pojdi ven s svojim ljubljenčkom zdaj« + zgodnji dostop.
- Zagonska kampanja (teden 1): `brand/marketing/WALKYOURPET_LAUNCH.md`, grafike v `brand/marketing/walkyourpet-launch/`.

## Galerija z Instagrama — odobreno, še ni zgrajeno (David 15. 11. 2026)
- **Odločitev:** objave, ki imajo #walkyourpet in označijo @petprep.si, se samodejno zberejo, na /walkyourpet pa se prikažejo **šele, ko jih David odobri** (moderirana vrsta, nič se ne objavi samo).
- **Načrt:** backend periodično (npr. vsako uro) prebere objave, v katerih je označen @petprep.si (Instagram Graph API, `/{ig-user-id}/tags`), in jih z oznako #walkyourpet doda v vrsto v adminu (Filament): predogled, avtor, povezava, gumba *Odobri* / *Zavrni*. Spletna stran prikaže samo odobrene, kot vgradnjo Instagram objave (avtor ostane lastnik, brez kopiranja datotek k nam).
- **Pravila:** pred odobritvijo preveri »Varno deljenje« zgoraj (brez obrazov in imen otrok); zavrnjena ali na Instagramu izbrisana objava izgine s strani; avtor lahko kadar koli zahteva odstranitev.
- **Pogoji (David):** @petprep.si mora biti profesionalni (Business/Creator) račun, povezan s Facebook stranjo; Meta aplikacija z dovoljenji `instagram_basic` in dostopom do vgradenj (oEmbed), za katere Meta morda zahteva pregled aplikacije. Točne zahteve preverimo ob gradnji.

## Formati (zaloga idej)
| # | Status | Format | Ideja |
|---|---|---|---|
| 1 | narejen 2026-10-26 | Story | »Overheard at the founder's house«, citat »Lahko bi šli walk your pet«, naslov »#walkyourpet is a thing now.« Datoteka: `brand/marketing/walkyourpet-story-01.png` |
| 2 | ideja | Reel ≤ 7 s | Curio spi, nekdo šepne »walk your pet?«, oči se odprejo (nadgradnja epizode 2 v `brand/mascot/STORIES.md`) |
| 3 | ideja | Ponavljajoča serija | Kratki posnetki otrok **od zadaj ali brez obraza** (noge, čevlji, vrata se odprejo) z napisom »#walkyourpet, day N«; samo s soglasjem staršev |
| 4 | ideja | UGC / izziv | Starši pošljejo posnetek »gremo ven zaradi ljubljenčka«; deljenje pod `#walkyourpet` (pogoji in soglasja pred zagonom) |
| 5 | ideja | Končna kartica | Vse PetPrep promo videe zaključi z »Walk your pet.« + @petprep.si + trgovini |
| 6 | ideja | Aplikacija (*načrt*, ni zgrajeno) | Fraza v aplikaciji (npr. opomnik za sprehod pri psu) šele po Davidovi odločitvi in prevodih; do takrat je samo marketinška |
| 7 | narejeno 2026-10-30 | Spletna stran + zagon | petprep.si/walkyourpet, carousel, story z nalepko Add Yours, končna kartica (`brand/marketing/walkyourpet-launch/`) |

## Pred večjo kampanjo
- Preveri, kdo hashtag `#walkyourpet` že uporablja (Instagram, TikTok) in kakšna je vsebina pod njim.
- Domena: walkyourpet.com je zasedena (naprodaj), David je ne kupi (30. 10. 2026). Če bo kratek naslov potreben, je predlog `walkyour.pet` (ali `.app` / `.org`) kot preusmeritev na petprep.si/walkyourpet. Blagovno znamko »walk your pet« šele, ko je jasno, da se je fraza prijela.

## Dnevnik objav
| Datum | Kanal | Format | Rezultat |
|---|---|---|---|
| 2026-10-26 | Instagram Story | #1 | (dopolni po objavi) |
| 2026-12-06 | LinkedIn (David) + Instagram Story | »Overheard at the founder's house · Part 2«: otrok se ob 8h obuva, »Na sprehod. S psom.« — psa nimamo, PetPrep pes je na telefonu, sprehod so pravi koraki. Grafika v slogu kartice #1 (`brand/marketing/overheard/02-walk-with-the-dog-*.png`, skripta `render-02-…js`). Prvi poskus (AI slika + miren reel) je David zavrnil kot dolgočasen | odobril David 2026-12-06 (dopolni po objavi) |
