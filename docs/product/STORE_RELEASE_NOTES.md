# Store release notes (»What's New« / »Kaj je novega«)

One section per store version, newest first. Paste into **App Store Connect → the version → What's New in This Version** (per localization, max 4000 characters) and **Google Play Console → Production → Create new release → Release notes** (per language, max **500** characters). Notes are written in **all 15 PetPrep languages** (the website's `locales`: en, sl, de, fr, es, it, pt, nl, pl, cs, hr, sv, da, fi, nb — David 2026-12-06). **Store listings exist in English (en-US, default), Slovenian (sl) and German (de-DE)** — German in Google Play since 2026-12-22 (in Google's review), in the App Store with version 4.2.2 (texts: claude.ai Project file `german-app/STORE_LISTING_DE.md`); the app UI speaks en / sl / de since 2026-12-13 (`mobile/src/i18n/language.ts`); App Store Connect and Play accept What's New only for a localization the listing already has. The other 12 are ready for when those listing localizations are added (that also needs a translated name, description and screenshots — store listing texts: claude.ai Project `petprep/APP_STORE_LISTING.md`, `petprep/GOOGLE_PLAY_LISTING.md`). Translations other than EN / SL are Claude's, not yet read by a native speaker.

Rules: facts only (no planned features), no child personal data, iOS and Android notes differ only where a change is platform-specific (Health Connect = Android). Character counts are checked with a script (Unicode code points, as both consoles count).

## 4.2.2 — corrected App Store description + German listing, both stores (iOS build 47 submitted 2026-12-22; Android: David uploads it)

**Why a store build:** Apple locks the description of a released version, and the live one still promised »A mixed-breed dog and a domestic cat are free forever« and a choice of age on arrival (both gone since the 7-day trial). The new version carries the corrected EN / SL texts and the first German listing. No native code changed. The version is part of both native fingerprints, so after this merge no OTA reaches 4.2.1; **Android skips 4.2.1 and ships 4.2.2**, so both platforms share one version again.

**Both stores:** the same notes (Android 4.2.0 has not had the medicine game yet; iOS got it by OTA on 2026-12-22).

**English** — en-US

```
What's new in 4.2.2
• Medicine is now given by hand: a small game for each kind of medicine when your pet is getting better after an illness.
• Small fixes and improvements.
```

**Slovenščina** — sl

```
Novo v 4.2.2
• Zdravilo zdaj daste ljubljenčku z roko: kratka igra za vsako vrsto zdravila, ko okreva po bolezni.
• Manjši popravki in izboljšave.
```

**Deutsch** — de-DE

```
Neu in 4.2.2
• Medizin wird jetzt von Hand gegeben: ein kleines Spiel für jede Art von Medizin, wenn sich das Haustier von einer Krankheit erholt.
• Kleine Fehlerbehebungen und Verbesserungen.
```

**Français** — fr-FR

```
Nouveautés de la version 4.2.2
• Le médicament se donne maintenant à la main : un petit jeu pour chaque type de médicament, quand l'animal se remet d'une maladie.
• Petites corrections et améliorations.
```

**Español** — es-ES

```
Novedades de la versión 4.2.2
• Ahora la medicina se da a mano: un pequeño juego para cada tipo de medicina cuando la mascota se recupera de una enfermedad.
• Pequeñas correcciones y mejoras.
```

**Italiano** — it

```
Novità della versione 4.2.2
• Ora la medicina si dà a mano: un piccolo gioco per ogni tipo di medicina, quando l'animale si riprende da una malattia.
• Piccole correzioni e miglioramenti.
```

**Português** — pt-PT

```
Novidades da versão 4.2.2
• O medicamento agora é dado à mão: um pequeno jogo para cada tipo de medicamento, quando o animal recupera de uma doença.
• Pequenas correções e melhorias.
```

**Nederlands** — nl-NL

```
Nieuw in 4.2.2
• Medicijnen geef je nu met de hand: een klein spel voor elk soort medicijn als het huisdier herstelt van een ziekte.
• Kleine verbeteringen en bugfixes.
```

**Polski** — pl

```
Co nowego w wersji 4.2.2
• Lek podaje się teraz ręcznie: krótka gra dla każdego rodzaju leku, gdy zwierzak wraca do zdrowia po chorobie.
• Drobne poprawki i ulepszenia.
```

**Čeština** — cs

```
Novinky ve verzi 4.2.2
• Lék se teď podává ručně: krátká hra pro každý druh léku, když se mazlíček zotavuje z nemoci.
• Drobné opravy a vylepšení.
```

**Hrvatski** — hr

```
Novo u verziji 4.2.2
• Lijek se sada daje rukom: kratka igra za svaku vrstu lijeka dok se ljubimac oporavlja od bolesti.
• Manji ispravci i poboljšanja.
```

**Svenska** — sv

```
Nytt i 4.2.2
• Medicinen ges nu för hand: ett litet spel för varje sorts medicin när husdjuret återhämtar sig från en sjukdom.
• Små korrigeringar och förbättringar.
```

**Dansk** — da

```
Nyt i 4.2.2
• Medicinen gives nu i hånden: et lille spil for hver slags medicin, når kæledyret kommer sig efter sygdom.
• Små rettelser og forbedringer.
```

**Suomi** — fi

```
Uutta versiossa 4.2.2
• Lääke annetaan nyt käsin: pieni peli jokaiselle lääkkeelle, kun lemmikki toipuu sairaudesta.
• Pieniä korjauksia ja parannuksia.
```

**Norsk** — nb

```
Nytt i 4.2.2
• Medisinen gis nå for hånd: et lite spill for hver type medisin når kjæledyret blir friskt etter sykdom.
• Små rettelser og forbedringer.
```

## 4.2.1 — first iOS build after the transfer to the s.p. account (iOS build 46 approved 2026-12-22; Android: skipped, goes straight to 4.2.2)

**Why a store build:** the iOS app moved to team `48KD9937DT` (`docs/engineering/IOS_APP_TRANSFER.md` C6). The new signing team cannot read the old keychain, so everybody on iOS signs in once more. The version change also changes both native fingerprints: after the merge the live 4.2.0 gets no OTA, on Android until a 4.2.1 Android build ships.

**Google Play:** use the last bullet only (no new sign-in on Android).

### App Store — What's New

**English** — en-US

```
What's new in 4.2.1
• Please sign in again once after this update: parents with their usual sign-in, children with a new 6-digit code from a parent.
• Your pets, scores and purchases stay as they are.
• Small fixes and improvements.
```

**Slovenščina** — sl

```
Novo v 4.2.1
• Po tej posodobitvi se enkrat znova prijavite: starši kot običajno, otroci z novo 6-mestno kodo, ki jo ustvari starš.
• Ljubljenčki, ocene in nakupi ostanejo, kot so.
• Manjši popravki in izboljšave.
```

**Deutsch** — de-DE

```
Neu in 4.2.1
• Bitte melden Sie sich nach diesem Update einmal neu an: Eltern wie gewohnt, Kinder mit einem neuen 6-stelligen Code von einem Elternteil.
• Haustiere, Punktestände und Käufe bleiben erhalten.
• Kleine Fehlerbehebungen und Verbesserungen.
```

**Français** — fr-FR

```
Nouveautés de la version 4.2.1
• Après cette mise à jour, reconnectez-vous une fois : les parents comme d'habitude, les enfants avec un nouveau code à 6 chiffres créé par un parent.
• Vos animaux, scores et achats sont conservés.
• Petites corrections et améliorations.
```

**Español** — es-ES

```
Novedades de la versión 4.2.1
• Tras esta actualización, vuelve a iniciar sesión una vez: los padres como siempre y los niños con un nuevo código de 6 dígitos creado por uno de los padres.
• Tus mascotas, puntuaciones y compras se mantienen.
• Pequeñas correcciones y mejoras.
```

**Italiano** — it

```
Novità della versione 4.2.1
• Dopo questo aggiornamento accedi di nuovo una volta: i genitori come al solito, i bambini con un nuovo codice a 6 cifre creato da un genitore.
• Animali, punteggi e acquisti restano invariati.
• Piccole correzioni e miglioramenti.
```

**Português** — pt-PT

```
Novidades da versão 4.2.1
• Depois desta atualização, inicie sessão novamente uma vez: os pais como habitualmente, as crianças com um novo código de 6 dígitos criado por um dos pais.
• Os animais, as pontuações e as compras mantêm-se.
• Pequenas correções e melhorias.
```

**Nederlands** — nl-NL

```
Nieuw in 4.2.1
• Log na deze update één keer opnieuw in: ouders zoals gewoonlijk, kinderen met een nieuwe 6-cijferige code van een ouder.
• Je huisdieren, scores en aankopen blijven behouden.
• Kleine verbeteringen en oplossingen.
```

**Polski** — pl

```
Co nowego w wersji 4.2.1
• Po tej aktualizacji zaloguj się raz ponownie: rodzice jak zwykle, dzieci nowym 6-cyfrowym kodem utworzonym przez rodzica.
• Zwierzaki, wyniki i zakupy pozostają bez zmian.
• Drobne poprawki i ulepszenia.
```

**Čeština** — cs

```
Novinky ve verzi 4.2.1
• Po této aktualizaci se jednou znovu přihlaste: rodiče jako obvykle, děti novým 6místným kódem od rodiče.
• Mazlíčci, skóre i nákupy zůstávají zachovány.
• Drobné opravy a vylepšení.
```

**Hrvatski** — hr

```
Novo u verziji 4.2.1
• Nakon ovog ažuriranja jednom se ponovno prijavite: roditelji kao i obično, djeca novim 6-znamenkastim kodom koji izradi roditelj.
• Ljubimci, rezultati i kupnje ostaju isti.
• Manji ispravci i poboljšanja.
```

**Svenska** — sv

```
Nytt i 4.2.1
• Logga in en gång till efter uppdateringen: föräldrar som vanligt, barn med en ny 6-siffrig kod från en förälder.
• Husdjur, poäng och köp finns kvar.
• Små rättningar och förbättringar.
```

**Dansk** — da

```
Nyt i 4.2.1
• Log ind igen én gang efter opdateringen: forældre som normalt, børn med en ny 6-cifret kode fra en forælder.
• Kæledyr, point og køb bevares.
• Små rettelser og forbedringer.
```

**Suomi** — fi

```
Uutta versiossa 4.2.1
• Kirjaudu kerran uudelleen tämän päivityksen jälkeen: vanhemmat tavalliseen tapaan, lapset vanhemman luomalla uudella 6-numeroisella koodilla.
• Lemmikit, pisteet ja ostokset säilyvät.
• Pieniä korjauksia ja parannuksia.
```

**Norsk bokmål** — no

```
Nytt i 4.2.1
• Logg inn på nytt én gang etter oppdateringen: foreldre som vanlig, barn med en ny 6-sifret kode fra en forelder.
• Kjæledyr, poeng og kjøp beholdes.
• Små rettelser og forbedringer.
```

## 4.1.9 — security + parent check + 7-day trial store build (prepared 2026-12-06, trial lines added 2026-12-08, not yet submitted)

**Why a store build:** PR #1772 (security audit 2026-11-25) made store builds HTTPS-only (iOS `NSAllowsArbitraryLoads: false`; Android cleartext only in development builds via `withCleartextForDev` in `app.config.ts`). That is a native change → both native fingerprints change → **no OTA reaches the 4.1.8 store builds** until 4.1.9 is installed. Everything merged after #1772 that touches `mobile/` (e.g. #1781 dog cuddle sound, the Health Connect parent check) reaches phones only with this build or OTA on top of it.

**Delta against 4.1.8** (OTA 4.1.8 @ `77c9c6e6`, 2026-12-02; the only `mobile/` commit since is #1772, plus the PRs listed in the checklist in `docs/engineering/DEPLOYMENT.md` »Next store release«).

### App Store — What's New (per localization, max 4000)

**English** — App Store Connect: en-US · 550/4000

```
What's new in 4.1.9
• New families: your first pet gets the full challenge free for 7 days, no card. Then it sleeps until you buy the challenge, and carries on. Existing free pets stay free.
• Mixed breed: you now choose its look.
• Safer connection: PetPrep now talks to our servers only over encrypted HTTPS.
• For parents only: opening the Certificate of Responsibility PDF from your child's screen now asks for a quick parent check first.
• Dogs now pant happily when they are cuddled. Purring stays with the cats.
• Small fixes and improvements.
```

**Slovenščina** — App Store Connect: Slovenian · 548/4000

```
Novo v 4.1.9
• Nove družine: prvi ljubljenček ima 7 dni brezplačnega izziva, brez kartice. Potem zaspi, dokler izziva ne kupite, in se nadaljuje. Obstoječi brezplačni ljubljenčki ostanejo brezplačni.
• Mešanček: zdaj izberete njegov videz.
• Varnejša povezava: PetPrep se s strežnikom povezuje samo prek šifrirane povezave HTTPS.
• Samo za starše: odpiranje PDF certifikata odgovornosti na otrokovem zaslonu zdaj najprej zahteva kratko preverjanje starša.
• Psi ob crkljanju zdaj veselo sopihajo. Predejo samo muce.
• Manjši popravki in izboljšave.
```

**Deutsch** — App Store Connect: German (de-DE) · 654/4000

```
Neu in 4.1.9
• Neue Familien: Das erste Haustier hat die volle Challenge 7 Tage gratis, ohne Karte. Danach schläft es, bis Sie die Challenge kaufen, und macht dann weiter. Bestehende kostenlose Haustiere bleiben kostenlos.
• Mischling: Sie wählen jetzt sein Aussehen.
• Sicherere Verbindung: PetPrep kommuniziert mit unseren Servern jetzt nur noch über verschlüsseltes HTTPS.
• Nur für Eltern: Das PDF des Verantwortungszertifikats öffnet sich auf dem Bildschirm Ihres Kindes jetzt erst nach einer kurzen Elternabfrage.
• Hunde hecheln jetzt fröhlich, wenn sie gekuschelt werden. Schnurren bleibt den Katzen.
• Kleine Fehlerbehebungen und Verbesserungen.
```

**Français** — App Store Connect: French (fr-FR) · 699/4000

```
Nouveautés de la version 4.1.9
• Nouvelles familles : le premier animal profite du défi complet gratuitement pendant 7 jours, sans carte. Ensuite il dort jusqu'à l'achat du défi, puis continue. Les animaux gratuits existants restent gratuits.
• Chien croisé : vous choisissez maintenant son apparence.
• Connexion plus sûre : PetPrep communique désormais avec nos serveurs uniquement via HTTPS chiffré.
• Réservé aux parents : ouvrir le PDF du certificat de responsabilité depuis l'écran de votre enfant demande désormais une rapide vérification parentale.
• Les chiens halètent maintenant de joie quand on les câline. Le ronronnement reste réservé aux chats.
• Petites corrections et améliorations.
```

**Español** — App Store Connect: Spanish (es-ES) · 641/4000

```
Novedades de la 4.1.9
• Familias nuevas: la primera mascota tiene el reto completo gratis durante 7 días, sin tarjeta. Después duerme hasta que compres el reto y luego continúa. Las mascotas gratuitas existentes siguen siendo gratis.
• Mestizo: ahora eliges su aspecto.
• Conexión más segura: PetPrep ahora se comunica con nuestros servidores solo mediante HTTPS cifrado.
• Solo para padres: abrir el PDF del certificado de responsabilidad desde la pantalla de tu hijo ahora pide antes una breve comprobación parental.
• Los perros ahora jadean contentos cuando les das mimos. El ronroneo es cosa de gatos.
• Pequeñas correcciones y mejoras.
```

**Italiano** — App Store Connect: Italian (it / it-IT) · 624/4000

```
Novità della 4.1.9
• Nuove famiglie: il primo animale ha la sfida completa gratis per 7 giorni, senza carta. Poi dorme finché non acquisti la sfida e poi continua. Gli animali gratuiti esistenti restano gratuiti.
• Meticcio: ora scegli il suo aspetto.
• Connessione più sicura: PetPrep ora comunica con i nostri server solo tramite HTTPS crittografato.
• Solo per i genitori: aprire il PDF del certificato di responsabilità dallo schermo di tuo figlio ora richiede prima una breve verifica del genitore.
• Ora i cani ansimano felici quando ricevono le coccole. Le fusa restano ai gatti.
• Piccole correzioni e miglioramenti.
```

**Português** — App Store Connect: Portuguese (pt-PT) · 609/4000

```
Novidades da 4.1.9
• Novas famílias: o primeiro animal tem o desafio completo grátis durante 7 dias, sem cartão. Depois dorme até comprar o desafio e continua. Os animais gratuitos existentes continuam gratuitos.
• Rafeiro: agora escolhe o seu aspeto.
• Ligação mais segura: a PetPrep comunica agora com os nossos servidores apenas por HTTPS encriptado.
• Só para pais: abrir o PDF do certificado de responsabilidade no ecrã do seu filho pede agora primeiro uma breve verificação parental.
• Os cães agora arfam de alegria quando recebem mimos. O ronronar fica para os gatos.
• Pequenas correções e melhorias.
```

**Nederlands** — App Store Connect: Dutch (nl-NL) · 632/4000

```
Nieuw in 4.1.9
• Nieuwe gezinnen: het eerste huisdier krijgt de volledige uitdaging 7 dagen gratis, zonder kaart. Daarna slaapt het tot je de uitdaging koopt en gaat dan verder. Bestaande gratis huisdieren blijven gratis.
• Kruising: je kiest nu zelf het uiterlijk.
• Veiligere verbinding: PetPrep communiceert nu alleen via versleutelde HTTPS met onze servers.
• Alleen voor ouders: de pdf van het verantwoordelijkheidscertificaat openen op het scherm van je kind vraagt nu eerst om een korte oudercontrole.
• Honden hijgen nu vrolijk als ze geknuffeld worden. Spinnen laten we aan de katten.
• Kleine verbeteringen en oplossingen.
```

**Polski** — App Store Connect: Polish (pl / pl-PL) · 617/4000

```
Nowości w 4.1.9
• Nowe rodziny: pierwszy zwierzak ma pełne wyzwanie za darmo przez 7 dni, bez karty. Potem śpi, dopóki nie kupisz wyzwania, i gra toczy się dalej. Dotychczasowe darmowe zwierzaki pozostają darmowe.
• Kundelek: teraz sam wybierasz jego wygląd.
• Bezpieczniejsze połączenie: PetPrep łączy się teraz z naszymi serwerami wyłącznie przez szyfrowany HTTPS.
• Tylko dla rodziców: otwarcie pliku PDF z certyfikatem odpowiedzialności na ekranie dziecka wymaga teraz najpierw krótkiej weryfikacji rodzica.
• Psy teraz radośnie dyszą, gdy się je przytula. Mruczenie zostaje kotom.
• Drobne poprawki i ulepszenia.
```

**Čeština** — App Store Connect: Czech (cs / cs-CZ) · 534/4000

```
Novinky ve verzi 4.1.9
• Nové rodiny: první mazlíček má celou výzvu 7 dní zdarma, bez karty. Pak spí, dokud výzvu nekoupíte, a pak pokračuje. Stávající bezplatní mazlíčci zůstávají zdarma.
• Kříženec: nyní si vyberete jeho vzhled.
• Bezpečnější připojení: PetPrep teď komunikuje s našimi servery pouze přes šifrované HTTPS.
• Jen pro rodiče: otevření PDF certifikátu odpovědnosti na obrazovce dítěte teď nejdřív vyžaduje krátké ověření rodiče.
• Psi teď při mazlení spokojeně funí. Předení zůstává kočkám.
• Drobné opravy a vylepšení.
```

**Hrvatski** — App Store Connect: Croatian (hr) · 567/4000

```
Novo u verziji 4.1.9
• Nove obitelji: prvi ljubimac ima cijeli izazov besplatno 7 dana, bez kartice. Zatim spava dok ne kupite izazov, a onda nastavlja. Postojeći besplatni ljubimci ostaju besplatni.
• Mješanac: sada sami birate njegov izgled.
• Sigurnija veza: PetPrep sada s našim poslužiteljima komunicira samo putem šifriranog HTTPS-a.
• Samo za roditelje: otvaranje PDF-a certifikata odgovornosti na djetetovu zaslonu sada najprije traži kratku roditeljsku provjeru.
• Psi sada veselo dahću kad ih mazite. Predenje ostaje mačkama.
• Sitni popravci i poboljšanja.
```

**Svenska** — App Store Connect: Swedish (sv / sv-SE) · 583/4000

```
Nytt i 4.1.9
• Nya familjer: det första husdjuret får hela utmaningen gratis i 7 dagar, utan kort. Sedan sover det tills ni köper utmaningen och fortsätter därefter. Befintliga gratis husdjur förblir gratis.
• Blandras: nu väljer ni själva utseendet.
• Säkrare anslutning: PetPrep kommunicerar nu med våra servrar endast via krypterad HTTPS.
• Bara för föräldrar: att öppna PDF:en med ansvarscertifikatet på barnets skärm kräver nu först en snabb föräldrakontroll.
• Hundar flämtar nu glatt när man gosar med dem. Spinnandet lämnar vi åt katterna.
• Små rättningar och förbättringar.
```

**Dansk** — App Store Connect: Danish (da / da-DK) · 576/4000

```
Nyt i 4.1.9
• Nye familier: det første kæledyr får hele udfordringen gratis i 7 dage, uden kort. Derefter sover det, til I køber udfordringen, og fortsætter så. Eksisterende gratis kæledyr forbliver gratis.
• Blanding: nu vælger I selv udseendet.
• Mere sikker forbindelse: PetPrep kommunikerer nu kun med vores servere via krypteret HTTPS.
• Kun for forældre: Når ansvarscertifikatets PDF åbnes på dit barns skærm, kræves der nu først et hurtigt forældretjek.
• Hunde peser nu glade, når de bliver kælet for. Spinden overlader vi til kattene.
• Små rettelser og forbedringer.
```

**Suomi** — App Store Connect: Finnish (fi / fi-FI) · 606/4000

```
Uutta versiossa 4.1.9
• Uudet perheet: ensimmäinen lemmikki saa koko haasteen ilmaiseksi 7 päiväksi ilman korttia. Sen jälkeen se nukkuu, kunnes ostatte haasteen, ja jatkaa sitten. Nykyiset ilmaiset lemmikit pysyvät ilmaisina.
• Sekarotuinen: valitset nyt sen ulkonäön.
• Turvallisempi yhteys: PetPrep viestii nyt palvelimiemme kanssa vain salatun HTTPS-yhteyden kautta.
• Vain vanhemmille: vastuutodistuksen PDF:n avaaminen lapsen näytöllä vaatii nyt ensin lyhyen vanhemman tarkistuksen.
• Koirat läähättävät nyt iloisesti, kun niitä rapsutetaan. Kehräys jää kissoille.
• Pieniä korjauksia ja parannuksia.
```

**Norsk bokmål** — App Store Connect: Norwegian (no) · 580/4000

```
Nytt i 4.1.9
• Nye familier: det første kjæledyret får hele utfordringen gratis i 7 dager, uten kort. Deretter sover det til dere kjøper utfordringen, og fortsetter så. Eksisterende gratis kjæledyr forblir gratis.
• Blandingshund: nå velger dere selv utseendet.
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
• New families: the first pet is free for 7 days, no card.
• Safer connection: PetPrep now talks to our servers only over encrypted HTTPS.
• For parents only: opening the Certificate PDF or installing Health Connect from your child's screen now asks for a quick parent check first.
• Dogs now pant happily when they are cuddled. Purring stays with the cats.
• Small fixes and improvements.
</en-US>
<sl>
Novo v 4.1.9
• Nove družine: prvi ljubljenček je 7 dni brezplačen, brez kartice.
• Varnejša povezava: PetPrep se s strežnikom povezuje samo prek šifrirane povezave HTTPS.
• Samo za starše: odpiranje PDF certifikata ali namestitev Health Connect na otrokovem zaslonu zdaj najprej zahteva preverjanje starša.
• Psi ob crkljanju zdaj veselo sopihajo. Predejo samo muce.
• Manjši popravki in izboljšave.
</sl>
<de-DE>
Neu in 4.1.9
• Neue Familien: Das erste Haustier ist 7 Tage gratis, ohne Karte.
• Sicherere Verbindung: PetPrep kommuniziert mit unseren Servern jetzt nur noch über verschlüsseltes HTTPS.
• Nur für Eltern: Zertifikats-PDF öffnen oder Health Connect installieren geht auf dem Bildschirm Ihres Kindes jetzt erst nach einer kurzen Elternabfrage.
• Hunde hecheln jetzt fröhlich, wenn sie gekuschelt werden. Schnurren bleibt den Katzen.
• Kleine Fehlerbehebungen und Verbesserungen.
</de-DE>
<fr-FR>
Nouveautés de la version 4.1.9
• Nouvelles familles : le premier animal est gratuit 7 jours, sans carte.
• Connexion plus sûre : PetPrep communique désormais avec nos serveurs uniquement via HTTPS chiffré.
• Réservé aux parents : ouvrir le PDF du certificat ou installer Health Connect depuis l'écran de votre enfant demande désormais une rapide vérification parentale.
• Les chiens halètent maintenant de joie quand on les câline. Le ronronnement reste réservé aux chats.
</fr-FR>
<es-ES>
Novedades de la 4.1.9
• Familias nuevas: la primera mascota es gratis 7 días, sin tarjeta.
• Conexión más segura: PetPrep ahora se comunica con nuestros servidores solo mediante HTTPS cifrado.
• Solo para padres: abrir el PDF del certificado o instalar Health Connect desde la pantalla de tu hijo ahora pide antes una breve comprobación parental.
• Los perros ahora jadean contentos cuando les das mimos. El ronroneo es cosa de gatos.
• Pequeñas correcciones y mejoras.
</es-ES>
<it-IT>
Novità della 4.1.9
• Nuove famiglie: il primo animale è gratis per 7 giorni, senza carta.
• Connessione più sicura: PetPrep ora comunica con i nostri server solo tramite HTTPS crittografato.
• Solo per i genitori: aprire il PDF del certificato o installare Health Connect dallo schermo di tuo figlio ora richiede prima una breve verifica del genitore.
• Ora i cani ansimano felici quando ricevono le coccole. Le fusa restano ai gatti.
• Piccole correzioni e miglioramenti.
</it-IT>
<pt-PT>
Novidades da 4.1.9
• Novas famílias: o primeiro animal é grátis durante 7 dias, sem cartão.
• Ligação mais segura: a PetPrep comunica agora com os nossos servidores apenas por HTTPS encriptado.
• Só para pais: abrir o PDF do certificado ou instalar o Health Connect no ecrã do seu filho pede agora primeiro uma breve verificação parental.
• Os cães agora arfam de alegria quando recebem mimos. O ronronar fica para os gatos.
• Pequenas correções e melhorias.
</pt-PT>
<nl-NL>
Nieuw in 4.1.9
• Nieuwe gezinnen: het eerste huisdier is 7 dagen gratis, zonder kaart.
• Veiligere verbinding: PetPrep communiceert nu alleen via versleutelde HTTPS met onze servers.
• Alleen voor ouders: de certificaat-pdf openen of Health Connect installeren op het scherm van je kind vraagt nu eerst om een korte oudercontrole.
• Honden hijgen nu vrolijk als ze geknuffeld worden. Spinnen laten we aan de katten.
• Kleine verbeteringen en oplossingen.
</nl-NL>
<pl-PL>
Nowości w 4.1.9
• Nowe rodziny: pierwszy zwierzak przez 7 dni za darmo, bez karty.
• Bezpieczniejsze połączenie: PetPrep łączy się teraz z naszymi serwerami wyłącznie przez szyfrowany HTTPS.
• Tylko dla rodziców: otwarcie PDF certyfikatu lub instalacja Health Connect na ekranie dziecka wymaga teraz najpierw krótkiej weryfikacji rodzica.
• Psy teraz radośnie dyszą, gdy się je przytula. Mruczenie zostaje kotom.
• Drobne poprawki i ulepszenia.
</pl-PL>
<cs-CZ>
Novinky ve verzi 4.1.9
• Nové rodiny: první mazlíček je 7 dní zdarma, bez karty.
• Bezpečnější připojení: PetPrep teď komunikuje s našimi servery pouze přes šifrované HTTPS.
• Jen pro rodiče: otevření PDF certifikátu nebo instalace Health Connect na obrazovce dítěte teď nejdřív vyžaduje krátké ověření rodiče.
• Psi teď při mazlení spokojeně funí. Předení zůstává kočkám.
• Drobné opravy a vylepšení.
</cs-CZ>
<hr>
Novo u verziji 4.1.9
• Nove obitelji: prvi ljubimac je 7 dana besplatan, bez kartice.
• Sigurnija veza: PetPrep sada s našim poslužiteljima komunicira samo putem šifriranog HTTPS-a.
• Samo za roditelje: otvaranje PDF-a certifikata ili instalacija Health Connecta na djetetovu zaslonu sada najprije traži kratku roditeljsku provjeru.
• Psi sada veselo dahću kad ih mazite. Predenje ostaje mačkama.
• Sitni popravci i poboljšanja.
</hr>
<sv-SE>
Nytt i 4.1.9
• Nya familjer: det första husdjuret är gratis i 7 dagar, utan kort.
• Säkrare anslutning: PetPrep kommunicerar nu med våra servrar endast via krypterad HTTPS.
• Bara för föräldrar: att öppna certifikat-PDF:en eller installera Health Connect på barnets skärm kräver nu först en snabb föräldrakontroll.
• Hundar flämtar nu glatt när man gosar med dem. Spinnandet lämnar vi åt katterna.
• Små rättningar och förbättringar.
</sv-SE>
<da-DK>
Nyt i 4.1.9
• Nye familier: det første kæledyr er gratis i 7 dage, uden kort.
• Mere sikker forbindelse: PetPrep kommunikerer nu kun med vores servere via krypteret HTTPS.
• Kun for forældre: Når certifikatets PDF åbnes eller Health Connect installeres på dit barns skærm, kræves der nu først et hurtigt forældretjek.
• Hunde peser nu glade, når de bliver kælet for. Spinden overlader vi til kattene.
• Små rettelser og forbedringer.
</da-DK>
<fi-FI>
Uutta versiossa 4.1.9
• Uudet perheet: ensimmäinen lemmikki on 7 päivää ilmainen, ilman korttia.
• Turvallisempi yhteys: PetPrep viestii nyt palvelimiemme kanssa vain salatun HTTPS-yhteyden kautta.
• Vain vanhemmille: todistuksen PDF:n avaaminen tai Health Connectin asentaminen lapsen näytöllä vaatii nyt ensin lyhyen vanhemman tarkistuksen.
• Koirat läähättävät nyt iloisesti, kun niitä rapsutetaan. Kehräys jää kissoille.
• Pieniä korjauksia ja parannuksia.
</fi-FI>
<no-NO>
Nytt i 4.1.9
• Nye familier: det første kjæledyret er gratis i 7 dager, uten kort.
• Tryggere tilkobling: PetPrep kommuniserer nå bare med serverne våre via kryptert HTTPS.
• Bare for foreldre: Å åpne bevis-PDF-en eller installere Health Connect på barnets skjerm krever nå først en rask foreldresjekk.
• Hunder peser nå fornøyd når de blir kost med. Maling overlater vi til kattene.
• Små feilrettinger og forbedringer.
</no-NO>
```

Character counts (limit 500): en-US 409, sl 399, de-DE 477, fr-FR 472, es-ES 469, it-IT 472, pt-PT 458, nl-NL 454, pl-PL 444, cs-CZ 401, hr 428, sv-SE 433, da-DK 433, fi-FI 460, no-NO 420. Where the trial line would pass 500, »Small fixes and improvements« is left out.

**Conditional lines — remove before pasting if the PR is not in the build:** the dog line needs #1781 merged before the build; the Health Connect half of the Android parent line needs #1784 (parent check before Google Play for Health Connect) merged before the build — without it use the iOS parent line in that language.
