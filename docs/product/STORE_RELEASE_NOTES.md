# Store release notes (»What's New« / »Kaj je novega«)

One section per store version, newest first. Paste into **App Store Connect → the version → What's New in This Version** (per localization, max 4000 characters) and **Google Play Console → Production → Create new release → Release notes** (per language, max **500** characters). The store listings have two languages, the same as the app (`mobile/src/i18n/language.ts`): **English (en-US, default)** and **Slovenian (sl)** — store listing texts: claude.ai Project `petprep/APP_STORE_LISTING.md`, `petprep/GOOGLE_PLAY_LISTING.md`.

Rules: facts only (no planned features), no child personal data, iOS and Android notes differ only where a change is platform-specific (Health Connect = Android). Character counts are checked with a script (Unicode code points, as both consoles count).

## 4.1.9 — security + parent check store build (prepared 2026-12-06, not yet submitted)

**Why a store build:** PR #1772 (security audit 2026-11-25) made store builds HTTPS-only (iOS `NSAllowsArbitraryLoads: false`; Android cleartext only in development builds via `withCleartextForDev` in `app.config.ts`). That is a native change → both native fingerprints change → **no OTA reaches the 4.1.8 store builds** until 4.1.9 is installed. Everything merged after #1772 that touches `mobile/` (e.g. #1781 dog cuddle sound, the Health Connect parent check) reaches phones only with this build or OTA on top of it.

**Delta against 4.1.8** (OTA 4.1.8 @ `77c9c6e6`, 2026-12-02; the only `mobile/` commit since is #1772, plus the PRs listed in the checklist in `docs/engineering/DEPLOYMENT.md` »Next store release«).

### App Store — English (U.S.) · 339/4000

```
What's new in 4.1.9
• Safer connection: PetPrep now talks to our servers only over encrypted HTTPS.
• For parents only: opening the Certificate of Responsibility PDF from your child's screen now asks for a quick parent check first.
• Dogs now pant happily when they are cuddled. Purring stays with the cats.
• Small fixes and improvements.
```

### App Store — Slovenščina · 321/4000

```
Novo v 4.1.9
• Varnejša povezava: PetPrep se s strežnikom povezuje samo prek šifrirane povezave HTTPS.
• Samo za starše: odpiranje PDF certifikata odgovornosti na otrokovem zaslonu zdaj najprej zahteva kratko preverjanje starša.
• Psi ob crkljanju zdaj veselo sopihajo. Predejo samo muce.
• Manjši popravki in izboljšave.
```

### Google Play — en-US · 350/500

```
What's new in 4.1.9
• Safer connection: PetPrep now talks to our servers only over encrypted HTTPS.
• For parents only: opening the Certificate PDF or installing Health Connect from your child's screen now asks for a quick parent check first.
• Dogs now pant happily when they are cuddled. Purring stays with the cats.
• Small fixes and improvements.
```

### Google Play — sl · 331/500

```
Novo v 4.1.9
• Varnejša povezava: PetPrep se s strežnikom povezuje samo prek šifrirane povezave HTTPS.
• Samo za starše: odpiranje PDF certifikata ali namestitev Health Connect na otrokovem zaslonu zdaj najprej zahteva preverjanje starša.
• Psi ob crkljanju zdaj veselo sopihajo. Predejo samo muce.
• Manjši popravki in izboljšave.
```

Google Play format (paste as one block into the release notes field):

```
<en-US>
…English text above…
</en-US>
<sl>
…Slovenian text above…
</sl>
```

**Conditional lines — remove before pasting if the PR is not in the build:** the dog line needs #1781 merged before the build; the Health Connect half of the Android parent line needs the Health Connect parent-check PR merged before the build (without it: »opening the Certificate PDF from your child's screen …« / »odpiranje PDF certifikata na otrokovem zaslonu …«).
