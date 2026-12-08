# Plain-language explanations (Slovenian) added on top of build.py's workbook
from openpyxl.comments import Comment
from openpyxl.styles import Font, Alignment, PatternFill

EXPLAIN = {
 "p_ch1": "Koliko starš plača za 12-tedenski izziv (z DDV). To je naš glavni izdelek.",
 "p_ch2": "Nadaljevanje istega ljubljenčka: pes postane »najstnik«. Cena je predlog, ni še potrjena.",
 "p_ch3": "Tretje poglavje: pes v starosti. Cena je predlog.",
 "p_bun": "Če starš ob certifikatu kupi obe poglavji skupaj, plača manj kot posebej (29,99 namesto 34,98 €).",
 "p_p2": "Mesečna naročnina za družine, ki že imajo pravo žival (naloge, opomniki, AI pomočnik). Plačujejo vsak mesec, dokler ne odpovejo.",
 "vat": "Del cene, ki ni naš, ampak gre državi. Pri 49,99 € je ~8,33 € DDV.",
 "fee": "Apple in Google vzameta 15 % od cene brez DDV. Kar ostane, je NETO (naš denar).",
 "rep": "Primer: družina ima dva otroka in kupi izziv še za mlajšega.",
 "rep_lag": "Koliko mesecev po prvem nakupu pride drugi nakup.",
 "compl": "Ne vsak otrok zdrži 12 tednov. Samo tisti s certifikatom dobijo ponudbo za poglavje 2.",
 "ch_launch": "Poglavij še ni. Mesec 7 = julij 2027. Prej ni prodaje poglavij.",
 "ch2": "Od 100 družin s certifikatom jih toliko kupi nadaljevanje.",
 "bun": "Od tistih, ki kupijo poglavje 2, jih toliko vzame raje paket 2+3.",
 "ch3": "Od tistih, ki so kupili samo poglavje 2, jih toliko po koncu kupi še poglavje 3.",
 "p2_launch": "Mesec, ko je Moj pravi ljubljenček v aplikaciji. Mesec 10 = oktober 2027.",
 "p2_conv": "Družine, ki so naredile izziv in potem res dobile psa ali mačko, ter se naročijo.",
 "p2_lag": "Koliko mesecev po izzivu družina dobi pravo žival.",
 "churn": "Vsak mesec toliko naročnikov odpove. 6 % na mesec pomeni, da povprečen naročnik ostane ~16 mesecev (1 / 0,06).",
 "w_share": "Želje = stvari za virtualnega ljubljenčka (postelja, sklede, priboljški). Koliko od 100 plačljivih družin kupi vsaj eno.",
 "w_bask": "Koliko taka družina v povprečju zapravi za želje (bruto).",
 "trial_conv": "Od 100 družin, ki začnejo brezplačni 7-dnevni preizkus, jih toliko kupi izziv. Iz tega sledi, koliko preizkusov brez nakupa pride na enega kupca.",
 "fw_share": "Družine, ki izziva ne kupijo, lahko med preizkusom kupijo željo. Koliko od 100 jih.",
 "fw_bask": "Koliko taka družina zapravi za želje.",
 "c_trial": "Kaj nas stane en preizkus, po katerem družina ne kupi (AI in strežnik 7 dni). Kuža potem spi in nič več ne stane.",
 "ref": "Ob certifikatu starš dobi priročnik (zavetišče, vzreditelj, pasja šola). Če se odloči za partnerja, partner plača nam.",
 "ref_eur": "Koliko nam partner plača za eno napotitev.",
 "p2_part": "Prihodek od partnerjev (zavarovanje, hrana, veterinar) na naročnika na mesec.",
 "looks": "Videz = pasma + barva. AI posnetke za videz plačamo samo enkrat, ob prvem kupcu; vsi naslednji kupci istega videza so brez stroška.",
 "c_look1": "Koliko stane fal.ai, ko prvi kupec izbere videz, ki ga še nihče ni imel.",
 "c_look2": "Dodatni posnetki za poglavje 2, enkrat na videz.",
 "c_look3": "Dodatni posnetki za poglavje 3 (starejši pes), enkrat na videz.",
 "fx": "fal.ai zaračuna v dolarjih, mi računamo v evrih.",
 "c_fam": "Majhni AI stroški na vsako družino (preverjanje posnetkov, šola).",
 "c_wish": "AI strošek na nakup želje (večina je že narejena in skupna).",
 "c_p2": "Strošek AI pomočnika (chat) na naročnika na mesec.",
 "c_infra": "Strežnik Hetzner in shramba posnetkov.",
 "c_infra_v": "Ko je družin več, rabimo več strežnika.",
 "c_tools": "Naročnine na orodja, ki jih rabimo za delo (ocena).",
 "cac1": "CAC = koliko denarja za oglase porabimo, da dobimo ENO družino, ki kupi izziv. Najpomembnejša številka za dobiček.",
 "cac2": "Isto za naročnike Mojega pravega ljubljenčka, ki pridejo brez izziva.",
}
for y in range(1, 6):
    EXPLAIN[f"ch1_y{y}"] = "Koliko NOVIH družin v tem letu kupi 12-tedenski izziv. To je glavni vzvod: vse ostalo raste iz teh družin."
    EXPLAIN[f"p2_y{y}"] = "Koliko družin, ki psa ali mačko že imajo (in niso delale izziva), se v tem letu naroči na Moj pravi ljubljenček."
for m in range(1, 13):
    EXPLAIN[f"s{m}"] = "Nekateri meseci prodajo več (december = darila), poletje manj. Letno število se razdeli po mesecih s temi faktorji."

SUMMARY = {
 "Novi kupci poglavja 1": "Nove družine, ki to leto prvič kupijo 12-tedenski izziv.",
 "Ponovni izzivi (2./3. otrok)": "Družine, ki kupijo še en izziv (drugi otrok ali druga žival).",
 "Kupci poglavij 2/3 in paketov": "Vsi nakupi poglavja 2, poglavja 3 in paketa 2+3 skupaj.",
 "Novi naročniki Moj pravi ljubljenček": "Nove naročnine v letu (samostojne + družine po izzivu).",
 "Aktivni naročniki ob koncu leta": "Koliko jih na 31. 12. še plačuje (po odpovedih).",
 "Bruto prihodek": "Kar kupci plačajo skupaj, z DDV in provizijo trgovine. Ni naš denar v celoti.",
 "NETO PRIHODEK": "Kar dejansko pride na naš račun: brez DDV in brez 15 % Apple/Google.",
 "STROŠKI SKUPAJ": "AI posnetki, tekoči AI, strežnik in orodja ter oglasi. Brez plač.",
 "PRISPEVEK (pred plačami in davki)": "NETO PRIHODEK minus STROŠKI. Iz tega se plačajo plače, davki in rast. Ni čisti dobiček.",
}

GUIDE = [
[
"KAKO BRATI TO SIMULACIJO — preprosto razloženo",
""
],
[
"Najprej to",
"Vse številke so PREDPOSTAVKE, nič ni izmerjeno (aplikacija še nima pravih plačil). Simulacija ne napoveduje prihodnosti — odgovori na vprašanje »če se zgodi TO, koliko ostane nam?«. Ko imamo prve prave številke, jih vpišemo in vse se preračuna."
],
[
"",
""
],
[
"1. ZGODBA V TREH STAVKIH",
"(to lahko poveš na glas investitorju)"
],
[
"Prvi nakup",
"Družina kupi 12-tedenski izziv (49,99 €). Del družin, ki pride do certifikata, kupi nadaljevanje istega ljubljenčka (poglavji 2 »Najstnik« in 3 »Starost«) in nekaj želj v aplikaciji (priboljški, postelja …)."
],
[
"Ponavljajoči prihodek",
"Ko družina dobi pravega psa ali mačko, naroči »Moj pravi ljubljenček« (3,99 €/mesec). Naročijo ga lahko tudi družine, ki žival že imajo, brez izziva — to je največji vir rasti."
],
[
"Rezultat",
"Osnovni scenarij: 3,38 mio € neto prihodka v 5 letih (previdno 0,69, optimistično 12,72). Največji strošek so oglasi; AI slike in videi so skupni za vse in po ~300 videzih skoraj ne stanejo več."
],
[
"",
""
],
[
"2. KAKO JE ZGRAJENA",
"Štiri plasti, od zgoraj navzdol:"
],
[
"Predpostavke",
"Edini zavihek, kjer kaj spreminjaš (rumene celice). Stolpec C = previdno, D = osnovno, E = optimistično. Stolpec G »Kaj to pomeni« razloži vsako vrstico. Vse ostalo so formule."
],
[
"Model_Previdno / Osnovno / Optimisticno",
"Ista tabela trikrat: ena vrstica = en mesec (jan 2027 do dec 2031, 60 vrstic). Levo kupci, na sredini prihodek, desno stroški. Komentar na naslovih stolpcev pove, kaj pomenijo (miška čez naslov)."
],
[
"Povzetek",
"Seštevek modelov po letih in za 5 let. To so številke za deck. Komentar na vsaki vrstici razloži, kako nastane."
],
[
"Primer_družine, Naključne_družine",
"Ilustracija na eni izmišljeni družini (Novakovi) in na 30 naključnih družinah — da vidiš, kaj se skriva za povprečji."
],
[
"",
""
],
[
"3. KAJ SE ZGODI V ENEM MESECU",
"(ena vrstica zavihka Model_Osnovno)"
],
[
"a) Novi kupci",
"Letni cilj (npr. 3.000 v 2028) ÷ 12 × sezonski faktor. December ×1,6 (darila), poletje ×0,8. Kupci pridejo iz 7-dnevnega brezplačnega preizkusa (brez kartice): na 35 % preizkusov, ki kupijo, pride ~1,9 preizkusa brez nakupa (strošek 0,40 € vsak, kuža potem spi)."
],
[
"b) Certifikat",
"Tri mesece po nakupu (12 tednov) jih 65 % pride do certifikata."
],
[
"c) Po certifikatu",
"25 % kupi poglavje 2 (od teh 35 % kar paket 2+3). Od tistih, ki kupijo samo poglavje 2, jih 40 % čez dva meseca kupi še poglavje 3. 10 % gre prek priročnika k partnerju (zavetišče, šola) — partner nam plača 20 €."
],
[
"d) Še en otrok",
"12 % družin po 4 mesecih kupi še en izziv (mlajši otrok)."
],
[
"e) Moj pravi ljubljenček",
"10 % družin izziva po 4 mesecih dobi pravo žival in se naroči. Zraven pridejo samostojni naročniki (brez izziva). Vsak mesec 6 % naročnikov odneha."
],
[
"f) Iz bruto v neto",
"Cena z DDV ÷ 1,20 (DDV) × 0,85 (15 % Apple/Google). Od 49,99 € nam ostane ≈ 35,41 €."
],
[
"g) Stroški",
"AI mediji (samo ko prvič kdo izbere nov videz), sprotni AI, strežnik + orodja, oglasi (15 € za vsakega novega kupca izziva)."
],
[
"h) Prispevek",
"Neto prihodek − ti stroški. »Kumulativno« = seštevek od začetka."
],
[
"",
""
],
[
"4. BESEDNJAK",
""
],
[
"Bruto",
"Kar plača družina, z DDV."
],
[
"Neto",
"Kar dejansko pride na naš račun: brez DDV in brez provizije trgovine."
],
[
"Prispevek",
"Neto minus neposredni stroški. NI dobiček — plače, davek od dobička, računovodstvo in pravni stroški niso odšteti."
],
[
"CAC",
"Customer Acquisition Cost — koliko nas stanejo oglasi za enega novega kupca. Tu 15 €; najmanj preverjena številka, izmeri jo test pridobivanja (H7)."
],
[
"Odpad (churn)",
"Delež naročnikov, ki vsak mesec odneha. 6 % na mesec ≈ povprečni naročnik ostane ~16 mesecev."
],
[
"Videz",
"Pasma + barva (npr. črno-beli border collie). Slike in videe za videz naredimo enkrat in jih uporabijo vsi kupci tega videza."
],
[
"Scenarij",
"Isti model z drugimi predpostavkami. Previdno = počasna rast in slabše navade, optimistično = hitra rast."
],
[
"",
""
],
[
"5. KAJ NI V SIMULACIJI",
"Plače, davek od dobička, pravni in računovodski stroški, investicija; spletna prodaja (Stripe) je računana kot da gre prek trgovine (malo bolj previdno); poglavji 2–3 in Moj pravi ljubljenček še nista zgrajena."
],
[
"",
""
],
[
"6. KAJ INVESTITOR NAJVERJETNEJE VPRAŠA",
""
],
[
"»Od kod 800 kupcev v prvem letu?«",
"Predpostavka: ~67 na mesec v 15 jezikih, oglasi + organsko. Prvi test pridobivanja (H7) to preveri; cilj iz VALIDATION_PLAN je 100 plačljivih družin v 8 tednih."
],
[
"»Kaj, če je CAC dvakrat višji?«",
"Vpiši 30 € v Predpostavke!D (cac1) — vidiš, koliko pade prispevek. Pri 15 € in ~35 € neto za izziv se prvi nakup povrne takoj; vse naprej je dodatni zaslužek."
],
[
"»Zakaj naročnina?«",
"Izziv je enkraten nakup. Moj pravi ljubljenček prinese ponavljajoč prihodek in raste tudi brez izziva — leta 2031 je že ~36 % letnega neto prihodka."
],
[
"»Koliko stane AI?«",
"AI mediji ≈ 21 k € v 5 letih skupaj (enkrat na videz), sprotni AI ~0,50 € na družino. AI ni glavni strošek, oglasi so."
],
[
"»Kaj najprej izmerite?«",
"CAC in konverzijo, delež certifikatov, koliko jih kupi poglavje 2, povpraševanje po Mojem pravem ljubljenčku (vprašanje v aplikaciji že meri 2,99 / 5,99 €)."
],
[
"",
""
],
[
"7. KAKO SE IGRAŠ",
"V zavihku Predpostavke spremeni rumeno celico (npr. ceno ali delež) → Povzetek in graf se preračunata sama. Če kaj pokvariš: Datoteka → Zgodovina različic."
]
]

def apply(wb, R):
    A = wb["Predpostavke"]
    A["G4"] = "Kaj to pomeni (preprosto)"; A["G4"].font = Font(bold=True, color="FFFFFF"); A["G4"].fill = PatternFill("solid", fgColor="2F3437")
    A.column_dimensions["G"].width = 80
    for k, r in R.items():
        t = EXPLAIN.get(k)
        if t:
            A[f"G{r}"] = t; A[f"G{r}"].alignment = Alignment(wrap_text=True, vertical="top")
            A[f"B{r}"].comment = Comment(t, "PetPrep", width=320, height=110)
    for col, t in zip("CDE", ["Previdno: počasna rast, nizki deleži, dragi oglasi.", "Osnovno: naša najboljša ocena.", "Optimistično: hitra rast, visoki deleži, poceni oglasi."]):
        A[f"{col}4"].comment = Comment(t, "PetPrep", width=260, height=70)
    S = wb["Povzetek"]
    S["A2"] = "Neto = kar pride na naš račun (brez DDV in 15 % Apple/Google). Prispevek = neto minus stroški, pred plačami in davki. Razlaga: zavihek »Kako brati«; komentar (rdeč trikotnik) na vsaki vrstici."
    S["A2"].font = Font(italic=True, color="555555")
    for row in S.iter_rows(min_col=1, max_col=1):
        c = row[0]
        if isinstance(c.value, str):
            t = SUMMARY.get(c.value) or ("Neto prihodek iz tega vira (brez DDV in provizije)." if c.value.startswith("Neto:") else None) \
                or ("Strošek v letu. Marketing = novi kupci × CAC; AI mediji = enkrat na nov videz." if c.value.startswith("Stroški:") else None)
            if t: c.comment = Comment(t, "PetPrep", width=300, height=90)
    COLX = {
     "Novi P1": "Nove družine ta mesec, ki kupijo izziv (letno število × sezonski faktor / 12).",
     "Ponovni P1": "Drugi izziv iste družine (2. otrok), nekaj mesecev po prvem.",
     "Kum. P1": "Vse družine z izzivom od začetka do tega meseca.",
     "P2 posam.": "Nakupi poglavja 2 (brez paketa) — 3 mesece po izzivu, samo tisti s certifikatom.",
     "Paket 2+3": "Nakupi paketa 2+3.",
     "P3 posam.": "Nakupi poglavja 3 po koncu poglavja 2.",
     "Napotitve": "Družine, ki ob certifikatu gredo k partnerju (zavetišče, vzreditelj, šola).",
     "P2 aktivni": "Naročniki Moj pravi ljubljenček, ki ta mesec plačujejo (prejšnji mesec − odpovedi + novi).",
     "NETO SKUPAJ": "Vsi viri neto ta mesec.",
     "Pokriti videzi P1": "Koliko različnih videzov (pasma + barva) ima že narejene AI posnetke. Ko so vsi, novih stroškov ni več.",
     "STROŠKI SKUPAJ": "Vsi stroški ta mesec.", "PRISPEVEK": "Neto − stroški ta mesec.", "Kumulativno": "Seštevek prispevka od začetka.",
    }
    for ws in wb:
        if ws.title.startswith("Model_"):
            for c in ws[1]:
                if c.value in COLX: c.comment = Comment(COLX[c.value], "PetPrep", width=280, height=90)
    G = wb.create_sheet("Kako brati", 0)
    G.column_dimensions["A"].width = 38; G.column_dimensions["B"].width = 110
    for i, (a, b) in enumerate(GUIDE, 1):
        ca = G.cell(i, 1, a); cb = G.cell(i, 2, b)
        for c in (ca, cb): c.alignment = Alignment(wrap_text=True, vertical="top")
        if i == 1: ca.font = Font(bold=True, size=15)
        elif a[:2] in ("1.","2.","3.","4.","5.","6.","7."): ca.font = Font(bold=True, size=12, color="1B64BE")
        else: ca.font = Font(bold=True)
    wb.active = 0
