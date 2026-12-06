# Store release notes (»What's New« / »Kaj je novega«)

One section per store version, newest first. Paste into **App Store Connect → the version → What's New in This Version** (per localization, max 4000 characters) and **Google Play Console → Production → Create new release → Release notes** (per language, max **500** characters). Notes are written in **all 15 PetPrep languages** (the website's `locales`: en, sl, de, fr, es, it, pt, nl, pl, cs, hr, sv, da, fi, nb — David 2026-12-06). **Today the store listings exist only in English (en-US, default) and Slovenian (sl)**, the same as the app UI (`mobile/src/i18n/language.ts`); App Store Connect and Play accept What's New only for a localization the listing already has. The other 13 are ready for when those listing localizations are added (that also needs a translated name, description and screenshots — store listing texts: claude.ai Project `petprep/APP_STORE_LISTING.md`, `petprep/GOOGLE_PLAY_LISTING.md`). Translations other than EN / SL are Claude's, not yet read by a native speaker.

Rules: facts only (no planned features), no child personal data, iOS and Android notes differ only where a change is platform-specific (Health Connect = Android). Character counts are checked with a script (Unicode code points, as both consoles count).

## 4.1.9 — security + parent check store build (prepared 2026-12-06, not yet submitted)

**Why a store build:** PR #1772 (security audit 2026-11-25) made store builds HTTPS-only (iOS `NSAllowsArbitraryLoads: false`; Android cleartext only in development builds via `withCleartextForDev` in `app.config.ts`). That is a native change → both native fingerprints change → **no OTA reaches the 4.1.8 store builds** until 4.1.9 is installed. Everything merged after #1772 that touches `mobile/` (e.g. #1781 dog cuddle sound, the Health Connect parent check) reaches phones only with this build or OTA on top of it.

**Delta against 4.1.8** (OTA 4.1.8 @ `77c9c6e6`, 2026-12-02; the only `mobile/` commit since is #1772, plus the PRs listed in the checklist in `docs/engineering/DEPLOYMENT.md` »Next store release«).

### App Store — What's New (per localization, max 4000)

**English** — App Store Connect: en-US · 339/4000

```
What's new in 4.1.9
• Safer connection: PetPrep now talks to our servers only over encrypted HTTPS.
• For parents only: opening the Certificate of Responsibility PDF from your child's screen now asks for a quick parent check first.
• Dogs now pant happily when they are cuddled. Purring stays with the cats.
• Small fixes and improvements.
```

**Slovenščina** — App Store Connect: Slovenian · 321/4000

```
Novo v 4.1.9
• Varnejša povezava: PetPrep se s strežnikom povezuje samo prek šifrirane povezave HTTPS.
• Samo za starše: odpiranje PDF certifikata odgovornosti na otrokovem zaslonu zdaj najprej zahteva kratko preverjanje starša.
• Psi ob crkljanju zdaj veselo sopihajo. Predejo samo muce.
• Manjši popravki in izboljšave.
```

**Deutsch** — App Store Connect: German (de-DE) · 399/4000

```
Neu in 4.1.9
• Sicherere Verbindung: PetPrep kommuniziert mit unseren Servern jetzt nur noch über verschlüsseltes HTTPS.
• Nur für Eltern: Das PDF des Verantwortungszertifikats öffnet sich auf dem Bildschirm Ihres Kindes jetzt erst nach einer kurzen Elternabfrage.
• Hunde hecheln jetzt fröhlich, wenn sie gekuschelt werden. Schnurren bleibt den Katzen.
• Kleine Fehlerbehebungen und Verbesserungen.
```

**Français** — App Store Connect: French (fr-FR) · 428/4000

```
Nouveautés de la version 4.1.9
• Connexion plus sûre : PetPrep communique désormais avec nos serveurs uniquement via HTTPS chiffré.
• Réservé aux parents : ouvrir le PDF du certificat de responsabilité depuis l'écran de votre enfant demande désormais une rapide vérification parentale.
• Les chiens halètent maintenant de joie quand on les câline. Le ronronnement reste réservé aux chats.
• Petites corrections et améliorations.
```

**Español** — App Store Connect: Spanish (es-ES) · 393/4000

```
Novedades de la 4.1.9
• Conexión más segura: PetPrep ahora se comunica con nuestros servidores solo mediante HTTPS cifrado.
• Solo para padres: abrir el PDF del certificado de responsabilidad desde la pantalla de tu hijo ahora pide antes una breve comprobación parental.
• Los perros ahora jadean contentos cuando les das mimos. El ronroneo es cosa de gatos.
• Pequeñas correcciones y mejoras.
```

**Italiano** — App Store Connect: Italian (it / it-IT) · 391/4000

```
Novità della 4.1.9
• Connessione più sicura: PetPrep ora comunica con i nostri server solo tramite HTTPS crittografato.
• Solo per i genitori: aprire il PDF del certificato di responsabilità dallo schermo di tuo figlio ora richiede prima una breve verifica del genitore.
• Ora i cani ansimano felici quando ricevono le coccole. Le fusa restano ai gatti.
• Piccole correzioni e miglioramenti.
```

**Português** — App Store Connect: Portuguese (pt-PT) · 376/4000

```
Novidades da 4.1.9
• Ligação mais segura: a PetPrep comunica agora com os nossos servidores apenas por HTTPS encriptado.
• Só para pais: abrir o PDF do certificado de responsabilidade no ecrã do seu filho pede agora primeiro uma breve verificação parental.
• Os cães agora arfam de alegria quando recebem mimos. O ronronar fica para os gatos.
• Pequenas correções e melhorias.
```

**Nederlands** — App Store Connect: Dutch (nl-NL) · 381/4000

```
Nieuw in 4.1.9
• Veiligere verbinding: PetPrep communiceert nu alleen via versleutelde HTTPS met onze servers.
• Alleen voor ouders: de pdf van het verantwoordelijkheidscertificaat openen op het scherm van je kind vraagt nu eerst om een korte oudercontrole.
• Honden hijgen nu vrolijk als ze geknuffeld worden. Spinnen laten we aan de katten.
• Kleine verbeteringen en oplossingen.
```

**Polski** — App Store Connect: Polish (pl / pl-PL) · 374/4000

```
Nowości w 4.1.9
• Bezpieczniejsze połączenie: PetPrep łączy się teraz z naszymi serwerami wyłącznie przez szyfrowany HTTPS.
• Tylko dla rodziców: otwarcie pliku PDF z certyfikatem odpowiedzialności na ekranie dziecka wymaga teraz najpierw krótkiej weryfikacji rodzica.
• Psy teraz radośnie dyszą, gdy się je przytula. Mruczenie zostaje kotom.
• Drobne poprawki i ulepszenia.
```

**Čeština** — App Store Connect: Czech (cs / cs-CZ) · 326/4000

```
Novinky ve verzi 4.1.9
• Bezpečnější připojení: PetPrep teď komunikuje s našimi servery pouze přes šifrované HTTPS.
• Jen pro rodiče: otevření PDF certifikátu odpovědnosti na obrazovce dítěte teď nejdřív vyžaduje krátké ověření rodiče.
• Psi teď při mazlení spokojeně funí. Předení zůstává kočkám.
• Drobné opravy a vylepšení.
```

**Hrvatski** — App Store Connect: Croatian (hr) · 344/4000

```
Novo u verziji 4.1.9
• Sigurnija veza: PetPrep sada s našim poslužiteljima komunicira samo putem šifriranog HTTPS-a.
• Samo za roditelje: otvaranje PDF-a certifikata odgovornosti na djetetovu zaslonu sada najprije traži kratku roditeljsku provjeru.
• Psi sada veselo dahću kad ih mazite. Predenje ostaje mačkama.
• Sitni popravci i poboljšanja.
```

**Svenska** — App Store Connect: Swedish (sv / sv-SE) · 345/4000

```
Nytt i 4.1.9
• Säkrare anslutning: PetPrep kommunicerar nu med våra servrar endast via krypterad HTTPS.
• Bara för föräldrar: att öppna PDF:en med ansvarscertifikatet på barnets skärm kräver nu först en snabb föräldrakontroll.
• Hundar flämtar nu glatt när man gosar med dem. Spinnandet lämnar vi åt katterna.
• Små rättningar och förbättringar.
```

**Dansk** — App Store Connect: Danish (da / da-DK) · 341/4000

```
Nyt i 4.1.9
• Mere sikker forbindelse: PetPrep kommunikerer nu kun med vores servere via krypteret HTTPS.
• Kun for forældre: Når ansvarscertifikatets PDF åbnes på dit barns skærm, kræves der nu først et hurtigt forældretjek.
• Hunde peser nu glade, når de bliver kælet for. Spinden overlader vi til kattene.
• Små rettelser og forbedringer.
```

**Suomi** — App Store Connect: Finnish (fi / fi-FI) · 358/4000

```
Uutta versiossa 4.1.9
• Turvallisempi yhteys: PetPrep viestii nyt palvelimiemme kanssa vain salatun HTTPS-yhteyden kautta.
• Vain vanhemmille: vastuutodistuksen PDF:n avaaminen lapsen näytöllä vaatii nyt ensin lyhyen vanhemman tarkistuksen.
• Koirat läähättävät nyt iloisesti, kun niitä rapsutetaan. Kehräys jää kissoille.
• Pieniä korjauksia ja parannuksia.
```

**Norsk bokmål** — App Store Connect: Norwegian (no) · 331/4000

```
Nytt i 4.1.9
• Tryggere tilkobling: PetPrep kommuniserer nå bare med serverne våre via kryptert HTTPS.
• Bare for foreldre: Å åpne PDF-en med ansvarsbeviset på barnets skjerm krever nå først en rask foreldresjekk.
• Hunder peser nå fornøyd når de blir kost med. Maling overlater vi til kattene.
• Små feilrettinger og forbedringer.
```

### Google Play — Release notes (per language, max 500)

Paste the whole block below into *Release notes*; if Play complains about a language the listing does not have, delete that language's `<…>` block.

```
<en-US>
What's new in 4.1.9
• Safer connection: PetPrep now talks to our servers only over encrypted HTTPS.
• For parents only: opening the Certificate PDF or installing Health Connect from your child's screen now asks for a quick parent check first.
• Dogs now pant happily when they are cuddled. Purring stays with the cats.
• Small fixes and improvements.
</en-US>
<sl>
Novo v 4.1.9
• Varnejša povezava: PetPrep se s strežnikom povezuje samo prek šifrirane povezave HTTPS.
• Samo za starše: odpiranje PDF certifikata ali namestitev Health Connect na otrokovem zaslonu zdaj najprej zahteva preverjanje starša.
• Psi ob crkljanju zdaj veselo sopihajo. Predejo samo muce.
• Manjši popravki in izboljšave.
</sl>
<de-DE>
Neu in 4.1.9
• Sicherere Verbindung: PetPrep kommuniziert mit unseren Servern jetzt nur noch über verschlüsseltes HTTPS.
• Nur für Eltern: Zertifikats-PDF öffnen oder Health Connect installieren geht auf dem Bildschirm Ihres Kindes jetzt erst nach einer kurzen Elternabfrage.
• Hunde hecheln jetzt fröhlich, wenn sie gekuschelt werden. Schnurren bleibt den Katzen.
• Kleine Fehlerbehebungen und Verbesserungen.
</de-DE>
<fr-FR>
Nouveautés de la version 4.1.9
• Connexion plus sûre : PetPrep communique désormais avec nos serveurs uniquement via HTTPS chiffré.
• Réservé aux parents : ouvrir le PDF du certificat ou installer Health Connect depuis l'écran de votre enfant demande désormais une rapide vérification parentale.
• Les chiens halètent maintenant de joie quand on les câline. Le ronronnement reste réservé aux chats.
• Petites corrections et améliorations.
</fr-FR>
<es-ES>
Novedades de la 4.1.9
• Conexión más segura: PetPrep ahora se comunica con nuestros servidores solo mediante HTTPS cifrado.
• Solo para padres: abrir el PDF del certificado o instalar Health Connect desde la pantalla de tu hijo ahora pide antes una breve comprobación parental.
• Los perros ahora jadean contentos cuando les das mimos. El ronroneo es cosa de gatos.
• Pequeñas correcciones y mejoras.
</es-ES>
<it-IT>
Novità della 4.1.9
• Connessione più sicura: PetPrep ora comunica con i nostri server solo tramite HTTPS crittografato.
• Solo per i genitori: aprire il PDF del certificato o installare Health Connect dallo schermo di tuo figlio ora richiede prima una breve verifica del genitore.
• Ora i cani ansimano felici quando ricevono le coccole. Le fusa restano ai gatti.
• Piccole correzioni e miglioramenti.
</it-IT>
<pt-PT>
Novidades da 4.1.9
• Ligação mais segura: a PetPrep comunica agora com os nossos servidores apenas por HTTPS encriptado.
• Só para pais: abrir o PDF do certificado ou instalar o Health Connect no ecrã do seu filho pede agora primeiro uma breve verificação parental.
• Os cães agora arfam de alegria quando recebem mimos. O ronronar fica para os gatos.
• Pequenas correções e melhorias.
</pt-PT>
<nl-NL>
Nieuw in 4.1.9
• Veiligere verbinding: PetPrep communiceert nu alleen via versleutelde HTTPS met onze servers.
• Alleen voor ouders: de certificaat-pdf openen of Health Connect installeren op het scherm van je kind vraagt nu eerst om een korte oudercontrole.
• Honden hijgen nu vrolijk als ze geknuffeld worden. Spinnen laten we aan de katten.
• Kleine verbeteringen en oplossingen.
</nl-NL>
<pl-PL>
Nowości w 4.1.9
• Bezpieczniejsze połączenie: PetPrep łączy się teraz z naszymi serwerami wyłącznie przez szyfrowany HTTPS.
• Tylko dla rodziców: otwarcie PDF certyfikatu lub instalacja Health Connect na ekranie dziecka wymaga teraz najpierw krótkiej weryfikacji rodzica.
• Psy teraz radośnie dyszą, gdy się je przytula. Mruczenie zostaje kotom.
• Drobne poprawki i ulepszenia.
</pl-PL>
<cs-CZ>
Novinky ve verzi 4.1.9
• Bezpečnější připojení: PetPrep teď komunikuje s našimi servery pouze přes šifrované HTTPS.
• Jen pro rodiče: otevření PDF certifikátu nebo instalace Health Connect na obrazovce dítěte teď nejdřív vyžaduje krátké ověření rodiče.
• Psi teď při mazlení spokojeně funí. Předení zůstává kočkám.
• Drobné opravy a vylepšení.
</cs-CZ>
<hr>
Novo u verziji 4.1.9
• Sigurnija veza: PetPrep sada s našim poslužiteljima komunicira samo putem šifriranog HTTPS-a.
• Samo za roditelje: otvaranje PDF-a certifikata ili instalacija Health Connecta na djetetovu zaslonu sada najprije traži kratku roditeljsku provjeru.
• Psi sada veselo dahću kad ih mazite. Predenje ostaje mačkama.
• Sitni popravci i poboljšanja.
</hr>
<sv-SE>
Nytt i 4.1.9
• Säkrare anslutning: PetPrep kommunicerar nu med våra servrar endast via krypterad HTTPS.
• Bara för föräldrar: att öppna certifikat-PDF:en eller installera Health Connect på barnets skärm kräver nu först en snabb föräldrakontroll.
• Hundar flämtar nu glatt när man gosar med dem. Spinnandet lämnar vi åt katterna.
• Små rättningar och förbättringar.
</sv-SE>
<da-DK>
Nyt i 4.1.9
• Mere sikker forbindelse: PetPrep kommunikerer nu kun med vores servere via krypteret HTTPS.
• Kun for forældre: Når certifikatets PDF åbnes eller Health Connect installeres på dit barns skærm, kræves der nu først et hurtigt forældretjek.
• Hunde peser nu glade, når de bliver kælet for. Spinden overlader vi til kattene.
• Små rettelser og forbedringer.
</da-DK>
<fi-FI>
Uutta versiossa 4.1.9
• Turvallisempi yhteys: PetPrep viestii nyt palvelimiemme kanssa vain salatun HTTPS-yhteyden kautta.
• Vain vanhemmille: todistuksen PDF:n avaaminen tai Health Connectin asentaminen lapsen näytöllä vaatii nyt ensin lyhyen vanhemman tarkistuksen.
• Koirat läähättävät nyt iloisesti, kun niitä rapsutetaan. Kehräys jää kissoille.
• Pieniä korjauksia ja parannuksia.
</fi-FI>
<no-NO>
Nytt i 4.1.9
• Tryggere tilkobling: PetPrep kommuniserer nå bare med serverne våre via kryptert HTTPS.
• Bare for foreldre: Å åpne bevis-PDF-en eller installere Health Connect på barnets skjerm krever nå først en rask foreldresjekk.
• Hunder peser nå fornøyd når de blir kost med. Maling overlater vi til kattene.
• Små feilrettinger og forbedringer.
</no-NO>
```

Character counts (limit 500): en-US 350, sl 331, de-DE 410, fr-FR 438, es-ES 400, it-IT 401, pt-PT 385, nl-NL 382, pl-PL 377, cs-CZ 343, hr 363, sv-SE 364, da-DK 367, fi-FI 385, no-NO 350.

**Conditional lines — remove before pasting if the PR is not in the build:** the dog line needs #1781 merged before the build; the Health Connect half of the Android parent line needs #1784 (parent check before Google Play for Health Connect) merged before the build — without it use the iOS parent line in that language.
