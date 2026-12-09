# PetPrep — dokumentacija

| Kje | Kaj | Jezik |
|---|---|---|
| `product/PRODUCT_SPEC.md` | **Kanonska** produktna specifikacija in pravila igre | SL |
| `business/BUSINESS_MODEL.md` | Ponudba, cene, lijak, unit economics, GTM, odprte poslovne odločitve | SL |
| `business/REVENUE_MODELS.md` | Modeli prihodka — ideje in smer (naročnina za pravega ljubljenčka, zavarovalnice, prodaja prek spletne strani); vse *načrt* (David 11. 11. 2026) | SL |
| `business/WEBSITE_SALES_SPEC.md` | Prodaja prek petprep.si: darilni bon za izziv, natisljivi komplet »Obljuba o ljubljenčku«, stran za partnerje (M6-S01 … S03, *načrt*, David 11. 11. 2026) | SL |
| `business/VALIDATION_PLAN.md` | 8-tedenski načrt validacije: 100 plačljivih družin, hipoteze s pragovi, kaj je zamrznjeno, odločitve V1–V4 (David 10. 11. 2026); mejniki prihodka 6 / 60 / 150 prodaj na mesec (§8, 22. 11. 2026) | SL |
| `business/STARTUP_CREDITS.md` | Startup krediti za AI / cloud: fal.ai Startup Program (prijava oddana 22. 11. 2026), NVIDIA, Microsoft, Anthropic; ideja vnaprejšnjega generiranja skupnih videzov | SL |
| `business/SUSTAINABILITY.md` | Trajnostni vpliv za razpise: trije stebri (okoljski, družbeni, ekonomski), kaj lahko pošteno trdimo in česa ne, predlogi T1–T5 (meritev odločitve po izzivu, okoljski odtis ljubljenčka, zavetišča); *predlog*, neodločeno (26. 11. 2026) | SL |
| `business/ACQUISITION_TEST.md` | Testni zagon pridobivanja strank pred izidom (David 28. 11. 2026): 150 €, Slovenija, Meta, 3 kreative, UTM, pragovi, kdo naredi kaj | SL |
| `business/ACCELERATORS.md` | Pospeševalniki in investitorji: YC (v teku), 500 Global Eurasia (najboljše ujemanje), Antler, Techstars; kaj za zdaj ne (22. 11. 2026) | SL |
| `business/HABIT_AND_MARKETPLACE_LESSONS.md` | Poslovni in marketinški model dveh uspešnih podjetij (aplikacija navade, tržnica za ljubljenčke), 15 predlogov za PetPrep (Claudovi, neodločeno), pot do IPO, simulacije lijaka in naročnine (22. 11. 2026) | SL |
| `business/DIGITAL_TWIN.md` | Digitalni dvojček poslovanja (ideja za razpise, David 26. 11. 2026): definicije in stopnje model / senca / dvojček, kaj že imamo, prakse, predlog korakov D1–D5; *ideja*, obseg neodločen (dopolnjeno 27. 11. 2026) | SL |
| `product/THREEJS_OPPORTUNITIES.md` | Three.js: kje se splača (petprep.si) in kje ne (aplikacija, ljubljenček); prototip »Koliko dela je z labradorcem?« v `prototypes/real-cost/` (David 15. 11. 2026) | SL |
| `product/BREED_QUIZ_SPEC.md` | Kviz »Katera pasma je za vas?« in podstran »Pred nakupom psa« s karticami mini orodij (M6-S06, načrt; David 16. 11. 2026) | SL |
| `engineering/ARCHITECTURE.md` | Arhitektura *kot je zgrajena* (tabele, API, game loop, real-time) | EN |
| `engineering/AUDIT-2026-10-02.md` | Analiza stanja ob prevzemu: kaj dela, kaj ne, kaj manjka | SL |
| `engineering/ROADMAP.md` | Milestoni M0–M5 s taski (ID-ji za veje in commite) | SL |
| `engineering/DEPLOYMENT.md` | Hetzner runbook | EN |
| `decisions/` | ADR-ji od 012 naprej (001–011 so v root `README.md`) | EN |
| `product/DECISIONS.md` | **Dnevnik odločitev** (kdo, kaj, zakaj) + odprta vprašanja | SL |
| `engineering/DIAGRAMS.md` | Diagrami (Mermaid): sistem, pairing, game loop, eskalacija, podatki, pipeline | EN |
| `audiences/` | Viri za starše, otroke, investitorje, partnerje (→ vodiči, 2-pagerji, decki) | SL/EN |
| `journey/BUILD_LOG.md` | **Dnevnik razvoja** — surovina za objave, investitorje, partnerje, starše in otroke | SL |
| `source/` | Izvorni docx dokumenti pretvorjeni v Markdown (zgodovinski) | SL |

Stanje projekta iz dneva v dan: root `HANDOFF.md`. Navodila za AI agente: root `CLAUDE.md`.

**Pravilo:** produktna pravila → najprej `PRODUCT_SPEC.md`, nato koda. Sprememba API / sheme → posodobi `ARCHITECTURE.md`. Zaključen task → `ROADMAP.md` + `HANDOFF.md`.
