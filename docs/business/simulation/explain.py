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
 "free": "Na vsako družino, ki plača izziv, pride toliko družin, ki ostanejo pri brezplačnem mešančku.",
 "fw_share": "Tudi brezplačne družine lahko kupijo želje. Koliko od 100 jih.",
 "fw_bask": "Koliko taka brezplačna družina zapravi za želje.",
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
 ("Kako brati to preglednico", "h1"),
 ("To je računski model: iz predpostavk (koliko družin pride, koliko jih kupi kaj) izračuna denar po mesecih za 5 let (2027–2031). Nič od tega ni izmerjeno — je »kaj, če«.", ""),
 ("", ""),
 ("1. Zavihki", "h2"),
 ("Predpostavke — vse vhodne številke. Rumene celice lahko spremeniš; vse ostalo se samo preračuna. Ob vsaki vrstici je razlaga »Kaj to pomeni«.", ""),
 ("Povzetek — rezultat po letih za vse tri scenarije + grafa. Tu gledaš, ko kaj spremeniš.", ""),
 ("Primer_družine — ena izmišljena družina (Novakovi), nakup za nakupom. Najlažje za razlago drugim.", ""),
 ("Naključne_družine — 30 naključnih poti družin, da se vidi, kako različne so (nekdo samo izziv, nekdo vse).", ""),
 ("Model_Previdno / Model_Osnovno / Model_Optimisticno — računanje mesec za mesecem (60 vrstic). Tega ni treba brati; komentarji v glavi stolpcev povedo, kaj je kje.", ""),
 ("", ""),
 ("2. Trije scenariji", "h2"),
 ("Previdno — malo družin, nizki deleži nakupov, dragi oglasi. »Kaj, če gre počasi.«", ""),
 ("Osnovno — naša najboljša ocena. S to številko se pogovarjaš.", ""),
 ("Optimistično — hitra rast, veliko organskih kupcev, poceni oglasi. »Kaj, če zelo dobro uspe.«", ""),
 ("Scenariji se razlikujejo SAMO po številkah v stolpcih C, D, E zavihka Predpostavke. Cene so v vseh treh enake.", ""),
 ("", ""),
 ("3. Kako teče denar (ena družina)", "h2"),
 ("Družina kupi izziv (49,99 €) → morda kupi želje → če otrok zdrži 12 tednov, dobi certifikat → ponudba za poglavje 2 / paket 2+3 → nekateri dobijo pravo žival → naročnina Moj pravi ljubljenček 3,99 €/mesec, dokler ne odpovejo.", ""),
 ("Poleg tega pridejo družine, ki žival že imajo, in se naročijo na Moj pravi ljubljenček brez izziva.", ""),
 ("", ""),
 ("4. Bruto, neto, prispevek — razlika", "h2"),
 ("Bruto = kar plača kupec (49,99 €).", ""),
 ("Neto = kar dobimo mi: 49,99 € − DDV (≈ 8,33 €) − 15 % Apple/Google (≈ 6,25 €) ≈ 35,41 €.", ""),
 ("Prispevek = neto − stroški (AI, strežnik, orodja, oglasi). Plače in davki od dobička NISO odšteti.", ""),
 ("", ""),
 ("5. Tri številke, ki najbolj premaknejo rezultat", "h2"),
 ("a) Novi kupci izziva na leto (Predpostavke, »Rast«) — vse ostalo raste iz njih.", ""),
 ("b) CAC — koliko stanejo oglasi za eno družino. Če je CAC višji od ~35 € (neto izziva), izziv sam izgublja denar.", ""),
 ("c) Moj pravi ljubljenček — samostojni naročniki in mesečni odpad. Naročnina se nabira iz meseca v mesec, zato v 5. letu prinese največ.", ""),
 ("", ""),
 ("6. Kako to razložiš v enem stavku", "h2"),
 ("»Če pridobimo 47 tisoč družin v petih letih po 15 € oglasov na družino in jih desetina kasneje dobi pravega psa, pride približno 3,4 mio € neto; od tega je tretjina mesečna naročnina, ki raste tudi po koncu izziva.«", ""),
 ("", ""),
 ("7. Preizkusi sam", "h2"),
 ("V Predpostavke zamenjaj CAC v Osnovno (stolpec D) s 15 na 30 € in poglej, kako pade vrstica PRISPEVEK v Povzetku. Potem vrni nazaj.", ""),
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
    G.column_dimensions["A"].width = 130
    for i, (t, kind) in enumerate(GUIDE, 1):
        c = G.cell(i, 1, t); c.alignment = Alignment(wrap_text=True, vertical="top")
        if kind == "h1": c.font = Font(bold=True, size=15)
        elif kind == "h2": c.font = Font(bold=True, size=12, color="1B64BE")
    wb.active = 0
