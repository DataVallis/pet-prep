import random
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment
from openpyxl.chart import BarChart, LineChart, Reference
from openpyxl.utils import get_column_letter as L

wb = Workbook()
A = wb.active; A.title = "Predpostavke"
H = Font(bold=True); INP = PatternFill("solid", fgColor="FFF4CC"); HEAD = PatternFill("solid", fgColor="2F3437")
WH = Font(bold=True, color="FFFFFF")
SC = {"Previdno": "C", "Osnovno": "D", "Optimistično": "E"}
A["A1"] = "PetPrep — 5-letna simulacija prihodkov (VSE SO PREDPOSTAVKE, nič ni izmerjeno) · 5. 12. 2026, preizkus 7 dni 8. 12. 2026"; A["A1"].font = Font(bold=True, size=13)
A["A2"] = "Rumene celice lahko spremeniš — vsi zavihki Model_* in Povzetek se preračunajo. Začetek simulacije: januar 2027 (mesec 1)."
A.append([])
A.append(["Ključ", "Predpostavka", "Previdno", "Osnovno", "Optimistično", "Opomba / vir"])
for c in A[4]: c.font = WH; c.fill = HEAD
R = {}
def row(key, label, vals, note="", fmt=None):
    if not isinstance(vals, (list, tuple)): vals = [vals]*3
    A.append([key, label, *vals, note]); r = A.max_row; R[key] = r
    for col in "CDE":
        A[f"{col}{r}"].fill = INP
        if fmt: A[f"{col}{r}"].number_format = fmt
def sec(t):
    A.append([]); A.append(["", t]); A.cell(A.max_row, 2).font = H
E = '#,##0.00 "€"'; P = '0.0%'; N = '#,##0'
sec("Cene (bruto, z DDV)")
row("p_ch1", "Poglavje 1 — 12-tedenski izziv", 49.99, "velja (BUSINESS_MODEL P1)", E)
row("p_ch2", "Poglavje 2 »Najstnik«", 19.99, "predlog CHAPTERS_SPEC §6 (O3 odprto)", E)
row("p_ch3", "Poglavje 3 »Starost«", 14.99, "predlog CHAPTERS_SPEC §6", E)
row("p_bun", "Paket poglavij 2 + 3", 29.99, "predlog CHAPTERS_SPEC §6", E)
row("p_p2", "Moj pravi ljubljenček (Faza 2) — na mesec", 3.99, "predlog PHASE2_SPEC; v aplikaciji se meri 2,99 / 5,99", E)
sec("Odbitki")
row("vat", "Povprečni DDV (mešanica trgov)", 0.20, "SI 22 %, DE 19 %, AT 20 % …", P)
row("fee", "Provizija trgovine (Apple / Google)", 0.15, "program za mala podjetja", P)
sec("Rast — novi kupci poglavja 1 na leto")
for y, v in enumerate([[300,800,2000],[1000,3000,8000],[2200,7500,20000],[3600,14000,40000],[5000,22000,65000]], 1):
    row(f"ch1_y{y}", f"Leto {y} ({2026+y})", v, "predpostavka o rasti (oglasi + organsko, 15 jezikov)" if y==1 else "", N)
sec("Sezonskost (faktor na mesec, vsota 12)")
for m, (nm, v) in enumerate(zip(["jan","feb","mar","apr","maj","jun","jul","avg","sep","okt","nov","dec"],[1.0,.9,.9,.9,.9,.8,.8,.9,1.0,1.0,1.3,1.6]),1):
    row(f"s{m}", nm, v, "december = darila" if m==12 else "", '0.00')
sec("Pot družine po poglavju 1")
row("compl", "Delež, ki dobi certifikat (konča 12 tednov)", [.55,.65,.75], "", P)
row("rep", "Kupi še en izziv (2./3. otrok ali žival)", [.08,.12,.18], "", P)
row("rep_lag", "… po koliko mesecih", 4, "", N)
row("ch_launch", "Poglavji 2 in 3 na voljo od meseca", [10,7,5], "še ni zgrajeno", N)
row("ch2", "Kupi poglavje 2 (od tistih s certifikatom)", [.15,.25,.40], "BUSINESS_MODEL §5a: 20–40 %", P)
row("bun", "… od teh vzame paket 2 + 3", [.30,.35,.40], "", P)
row("ch3", "Kupi poglavje 3 po koncu poglavja 2 (brez paketa)", [.30,.40,.50], "", P)
sec("Moj pravi ljubljenček (Faza 2, naročnina)")
row("p2_launch", "Na voljo od meseca", [13,10,7], "še ni zgrajeno", N)
for y, v in enumerate([[0,600,2000],[400,2000,6000],[1200,6000,18000],[2500,12000,40000],[4000,20000,70000]], 1):
    row(f"p2_y{y}", f"Samostojni novi naročniki — letni tempo, leto {y}", v, "družine, ki žival že imajo (brez izziva); šteje samo od meseca zagona" if y==1 else "", N)
row("p2_conv", "Družine izziva, ki dobijo žival in se naročijo", [.05,.10,.18], "", P)
row("p2_lag", "… po koliko mesecih od nakupa izziva", 4, "", N)
row("churn", "Mesečni odpad naročnikov", [.08,.06,.045], "", P)
sec("Želje (priboljški, postelje, sklede, paket)")
row("w_share", "Plačljive družine, ki kupijo vsaj eno željo", [.25,.35,.50], "cene 2,99 / 5,99 / 15,99 € (SHOP_SPEC S6, S12)", P)
row("w_bask", "… povprečna bruto vsota na tako družino", [8,10,14], "", E)
row("trial_conv", "Preizkus 7 dni → nakup izziva (delež preizkusov)", [.25,.35,.50], "TRIAL_SPEC (7. 12. 2026): brez brezplačnega mešančka, preizkus brez kartice", P)
row("fw_share", "Družine po preizkusu brez nakupa, ki med preizkusom kupijo željo", [.02,.03,.05], "", P)
row("fw_bask", "… povprečna bruto vsota", [5,6,8], "", E)
row("c_trial", "AI in strežnik na preizkus brez nakupa (7 dni, enkratno)", 0.40, "kuža nato spi; neaktiven račun se po 12 mesecih izbriše (T10)", E)
sec("Partnerji (neto, B2B)")
row("ref", "Napotitev ob certifikatu (zavetišče, vzreditelj, šola)", [.05,.10,.20], "delež družin s certifikatom", P)
row("ref_eur", "… provizija na napotitev", [15,20,25], "BUSINESS_MODEL §5a: povpr. 20 €", E)
row("p2_part", "Partnerski prihodek na naročnika na mesec (zavarovanje, hrana, vet)", [.10,.30,.60], "", E)
sec("Stroški")
row("looks", "Število videzov (pasma + barva), ki jih kupci izbirajo", 300, "", N)
row("c_look1", "AI mediji: prvi kupec novega videza (2 obdobji), $", 40, "ai-media-cost: 18–20 $ na obdobje", '#,##0 "$"')
row("c_look2", "AI mediji: novi prizori poglavja 2 na videz, $", 8, "CHAPTERS_SPEC §5", '#,##0 "$"')
row("c_look3", "AI mediji: obdobje »starejši« + prizori poglavja 3, $", 28, "CHAPTERS_SPEC §5", '#,##0 "$"')
row("fx", "Tečaj € za 1 $", 0.92, "", '0.00')
row("c_fam", "AI na družino izziva (preverjanja, šola, želje)", 0.50, "", E)
row("c_wish", "AI na nakup želje (povprečje, mediji so skupni)", 0.20, "", E)
row("c_p2", "AI na naročnika Faze 2 na mesec (AI pomočnik)", 0.25, "", E)
row("c_infra", "Strežnik in shramba — fiksno na mesec", 60, "Hetzner + Object Storage", E)
row("c_infra_v", "… plus na aktivno družino na mesec", 0.005, "", '0.000 "€"')
row("c_tools", "Orodja in računi (Claude, GitHub, Apple, domene) na mesec", 300, "predpostavka", E)
row("cac1", "Marketing: strošek na novega kupca izziva (CAC)", [20,15,10], "test pridobivanja (H7) to še izmeri", E)
row("cac2", "Marketing: strošek na samostojnega naročnika Faze 2", [12,9,6], "", E)
A.append([]); A.append(["", "Plače, davek od dobička in pravni stroški niso vključeni."])
A.column_dimensions["A"].width = 10; A.column_dimensions["B"].width = 62
for c in "CDE": A.column_dimensions[c].width = 14
A.column_dimensions["F"].width = 55
A.column_dimensions["A"].hidden = True

def ref(key, col, absolute=True): return f"Predpostavke!${col}${R[key]}"

COLS = ["Mesec","Datum","Leto","Novi P1","Ponovni P1","P1 skupaj","Kum. P1","P2 posam.","Paket 2+3","P3 posam.","Napotitve",
        "P2 nov samost.","P2 nov iz izziva","P2 aktivni","Želje bruto plačljivi","Želje bruto brezpl.","Kupci želja",
        "Bruto P1","Bruto poglavja 2-3","Bruto želje","Bruto Faza 2","Bruto skupaj",
        "Neto P1","Neto poglavja 2-3","Neto želje","Neto Faza 2","Neto partnerji","NETO SKUPAJ",
        "Pokriti videzi P1","Pokriti videzi P2","Pokriti videzi P3","Strošek AI mediji","Strošek AI tekoči","Strošek infra+orodja","Strošek marketing","STROŠKI SKUPAJ",
        "PRISPEVEK","Kumulativno"]
CI = {n: L(i+1) for i, n in enumerate(COLS)}
SUMCOLS = ["Novi P1","Ponovni P1","P2 posam.","Paket 2+3","P3 posam.","P2 nov samost.","P2 nov iz izziva","Bruto skupaj",
           "Neto P1","Neto poglavja 2-3","Neto želje","Neto Faza 2","Neto partnerji","NETO SKUPAJ","Strošek AI mediji","Strošek AI tekoči",
           "Strošek infra+orodja","Strošek marketing","STROŠKI SKUPAJ","PRISPEVEK"]
import datetime
for sname, sc in SC.items():
    ws = wb.create_sheet(f"Model_{sname.replace('č','c')}")
    ws.append(COLS)
    for c in ws[1]: c.font = WH; c.fill = HEAD; c.alignment = Alignment(wrap_text=True)
    g = lambda k: ref(k, sc)
    for m in range(1, 61):
        r = m + 1; c = lambda n, rr=r: f"{CI[n]}{rr}"
        rng = lambda n: f"${CI[n]}$2:${CI[n]}$61"
        lag = lambda n, k: f"IF($A{r}>{k},INDEX({rng(n)},$A{r}-{k}),0)"
        season = f"INDEX(Predpostavke!${sc}${R['s1']}:${sc}${R['s12']},MOD($A{r}-1,12)+1)"
        f = {}
        f["Mesec"] = m
        f["Datum"] = datetime.date(2027 + (m-1)//12, (m-1)%12+1, 1)
        f["Leto"] = f"=INT(($A{r}-1)/12)+1"
        f["Novi P1"] = f"=INDEX(Predpostavke!${sc}${R['ch1_y1']}:${sc}${R['ch1_y5']},C{r})/12*{season}"
        f["Ponovni P1"] = f"={lag('Novi P1', g('rep_lag'))}*{g('rep')}"
        f["P1 skupaj"] = f"={c('Novi P1')}+{c('Ponovni P1')}"
        f["Kum. P1"] = f"={c('P1 skupaj')}" + (f"+{CI['Kum. P1']}{r-1}" if m > 1 else "")
        base3 = f"IF($A{r}>={g('ch_launch')},{lag('P1 skupaj',3)}*{g('compl')}*{g('ch2')},0)"
        f["P2 posam."] = f"={base3}*(1-{g('bun')})"
        f["Paket 2+3"] = f"={base3}*{g('bun')}"
        f["P3 posam."] = f"={lag('P2 posam.',2)}*{g('ch3')}"
        f["Napotitve"] = f"={lag('P1 skupaj',3)}*{g('compl')}*{g('ref')}"
        f["P2 nov samost."] = f"=IF($A{r}>={g('p2_launch')},INDEX(Predpostavke!${sc}${R['p2_y1']}:${sc}${R['p2_y5']},C{r})/12*{season},0)"
        f["P2 nov iz izziva"] = f"=IF($A{r}>={g('p2_launch')},{lag('P1 skupaj', g('p2_lag'))}*{g('p2_conv')},0)"
        f["P2 aktivni"] = f"={c('P2 nov samost.')}+{c('P2 nov iz izziva')}" + (f"+{CI['P2 aktivni']}{r-1}*(1-{g('churn')})" if m > 1 else "")
        f["Želje bruto plačljivi"] = f"={c('P1 skupaj')}*{g('w_share')}*{g('w_bask')}"
        f["Želje bruto brezpl."] = f"={c('Novi P1')}*((1-{g('trial_conv')})/{g('trial_conv')})*{g('fw_share')}*{g('fw_bask')}"
        f["Kupci želja"] = f"={c('P1 skupaj')}*{g('w_share')}+{c('Novi P1')}*((1-{g('trial_conv')})/{g('trial_conv')})*{g('fw_share')}"
        f["Bruto P1"] = f"={c('P1 skupaj')}*{g('p_ch1')}"
        f["Bruto poglavja 2-3"] = f"={c('P2 posam.')}*{g('p_ch2')}+{c('Paket 2+3')}*{g('p_bun')}+{c('P3 posam.')}*{g('p_ch3')}"
        f["Bruto želje"] = f"={c('Želje bruto plačljivi')}+{c('Želje bruto brezpl.')}"
        f["Bruto Faza 2"] = f"={c('P2 aktivni')}*{g('p_p2')}"
        f["Bruto skupaj"] = f"={c('Bruto P1')}+{c('Bruto poglavja 2-3')}+{c('Bruto želje')}+{c('Bruto Faza 2')}"
        net = f"/(1+{g('vat')})*(1-{g('fee')})"
        for a, b in [("Neto P1","Bruto P1"),("Neto poglavja 2-3","Bruto poglavja 2-3"),("Neto želje","Bruto želje"),("Neto Faza 2","Bruto Faza 2")]:
            f[a] = f"={c(b)}{net}"
        f["Neto partnerji"] = f"={c('Napotitve')}*{g('ref_eur')}+{c('P2 aktivni')}*{g('p2_part')}"
        f["NETO SKUPAJ"] = "=" + "+".join(c(n) for n in ["Neto P1","Neto poglavja 2-3","Neto želje","Neto Faza 2","Neto partnerji"])
        K = g('looks')
        cum2 = f"SUM(${CI['P2 posam.']}$2:{c('P2 posam.')})+SUM(${CI['Paket 2+3']}$2:{c('Paket 2+3')})"
        cum3 = f"SUM(${CI['P3 posam.']}$2:{c('P3 posam.')})+SUM(${CI['Paket 2+3']}$2:{c('Paket 2+3')})"
        f["Pokriti videzi P1"] = f"={K}*(1-(1-1/{K})^MIN({c('Kum. P1')}/{g('trial_conv')},20000))"
        f["Pokriti videzi P2"] = f"={K}*(1-(1-1/{K})^MIN({cum2},20000))"
        f["Pokriti videzi P3"] = f"={K}*(1-(1-1/{K})^MIN({cum3},20000))"
        d = lambda n: f"({c(n)}" + (f"-{CI[n]}{r-1})" if m > 1 else ")")
        f["Strošek AI mediji"] = f"=({d('Pokriti videzi P1')}*{g('c_look1')}+{d('Pokriti videzi P2')}*{g('c_look2')}+{d('Pokriti videzi P3')}*{g('c_look3')})*{g('fx')}"
        f["Strošek AI tekoči"] = f"={c('P1 skupaj')}*{g('c_fam')}+{c('Novi P1')}*((1-{g('trial_conv')})/{g('trial_conv')})*{g('c_trial')}+{c('Kupci želja')}*{g('c_wish')}+{c('P2 aktivni')}*{g('c_p2')}"
        f["Strošek infra+orodja"] = f"={g('c_infra')}+{g('c_tools')}+({c('Kum. P1')}+{c('P2 aktivni')})*{g('c_infra_v')}"
        f["Strošek marketing"] = f"={c('Novi P1')}*{g('cac1')}+{c('P2 nov samost.')}*{g('cac2')}"
        f["STROŠKI SKUPAJ"] = "=" + "+".join(c(n) for n in ["Strošek AI mediji","Strošek AI tekoči","Strošek infra+orodja","Strošek marketing"])
        f["PRISPEVEK"] = f"={c('NETO SKUPAJ')}-{c('STROŠKI SKUPAJ')}"
        f["Kumulativno"] = f"={c('PRISPEVEK')}" + (f"+{CI['Kumulativno']}{r-1}" if m > 1 else "")
        for n in COLS:
            cell = ws[c(n)]; cell.value = f[n]
            if n == "Datum": cell.number_format = "mmm yyyy"
            elif n.startswith(("Bruto","Neto","NETO","Strošek","STROŠKI","PRISPEVEK","Kumul","Želje")): cell.number_format = '#,##0 "€"'
            elif n not in ("Mesec","Leto"): cell.number_format = '#,##0'
    ws.freeze_panes = "D2"
    for i in range(1, len(COLS)+1): ws.column_dimensions[L(i)].width = 12
    ws.row_dimensions[1].height = 45

# Povzetek
S = wb.create_sheet("Povzetek", 0)
S["A1"] = "Povzetek po letih (neto = brez DDV in provizije trgovine) — vse so predpostavke"; S["A1"].font = Font(bold=True, size=13)
metrics = [("Novi kupci poglavja 1", ["Novi P1"]), ("Ponovni izzivi (2./3. otrok)", ["Ponovni P1"]),
           ("Kupci poglavij 2/3 in paketov", ["P2 posam.","Paket 2+3","P3 posam."]),
           ("Novi naročniki Moj pravi ljubljenček", ["P2 nov samost.","P2 nov iz izziva"]),
           ("Aktivni naročniki ob koncu leta", None),
           ("Bruto prihodek", ["Bruto skupaj"]),
           ("Neto: poglavje 1", ["Neto P1"]), ("Neto: poglavji 2-3", ["Neto poglavja 2-3"]), ("Neto: želje", ["Neto želje"]),
           ("Neto: Moj pravi ljubljenček", ["Neto Faza 2"]), ("Neto: partnerji", ["Neto partnerji"]),
           ("NETO PRIHODEK", ["NETO SKUPAJ"]),
           ("Stroški: AI mediji", ["Strošek AI mediji"]), ("Stroški: AI tekoči", ["Strošek AI tekoči"]),
           ("Stroški: strežnik + orodja", ["Strošek infra+orodja"]), ("Stroški: marketing", ["Strošek marketing"]),
           ("STROŠKI SKUPAJ", ["STROŠKI SKUPAJ"]), ("PRISPEVEK (pred plačami in davki)", ["PRISPEVEK"])]
row_i = 3; chart_rows = {}
for sname in SC:
    sh = f"Model_{sname.replace('č','c')}"
    S.cell(row_i, 1, f"Scenarij: {sname}").font = Font(bold=True, size=12); row_i += 1
    hdr = ["", "2027", "2028", "2029", "2030", "2031", "5 let skupaj"]
    for j, h in enumerate(hdr, 1):
        cc = S.cell(row_i, j, h); cc.font = WH; cc.fill = HEAD
    row_i += 1
    for label, cols in metrics:
        S.cell(row_i, 1, label)
        if label.isupper() or label.startswith("PRISPEVEK"): S.cell(row_i, 1).font = H
        for y in range(1, 6):
            if cols is None:
                fml = f"='{sh}'!{CI['P2 aktivni']}{y*12+1}"
            else:
                fml = "=" + "+".join(f"SUMIFS('{sh}'!{CI[col]}2:{CI[col]}61,'{sh}'!C2:C61,{y})" for col in cols)
            cc = S.cell(row_i, y+1, fml)
            cc.number_format = '#,##0' if label.startswith(("Novi","Ponovni","Kupci","Aktivni")) else '#,##0 "€"'
        if cols is not None:
            cc = S.cell(row_i, 7, f"=SUM(B{row_i}:F{row_i})"); cc.number_format = S.cell(row_i, 2).number_format; cc.font = H
        if label == "NETO PRIHODEK": chart_rows[sname] = row_i
        if label == "Neto: poglavje 1": chart_rows[sname+"_streams"] = row_i
        row_i += 1
    row_i += 1
S.column_dimensions["A"].width = 40
for c in "BCDEFG": S.column_dimensions[c].width = 15
# chart table
row_i += 1; S.cell(row_i, 1, "Neto prihodek po letih (za graf)").font = H; t0 = row_i; row_i += 1
S.cell(row_i, 1, "Leto")
for j, sname in enumerate(SC, 2): S.cell(row_i, j, sname)
for y in range(1, 6):
    S.cell(row_i+y, 1, str(2026+y))
    for j, sname in enumerate(SC, 2):
        S.cell(row_i+y, j, f"={L(y+1)}{chart_rows[sname]}").number_format = '#,##0 "€"'
ch = BarChart(); ch.title = "Neto prihodek na leto po scenarijih"; ch.y_axis.title = "€"; ch.height = 9; ch.width = 18
ch.add_data(Reference(S, min_col=2, max_col=4, min_row=row_i, max_row=row_i+5), titles_from_data=True)
ch.set_categories(Reference(S, min_col=1, min_row=row_i+1, max_row=row_i+5))
S.add_chart(ch, "I3")
# stacked streams base
sb = chart_rows["Osnovno_streams"]
st = BarChart(); st.type = "col"; st.grouping = "stacked"; st.overlap = 100; st.title = "Osnovni scenarij: neto po virih"; st.height = 9; st.width = 18
st.add_data(Reference(S, min_col=1, max_col=6, min_row=sb, max_row=sb+4), from_rows=True, titles_from_data=True)
st.set_categories(Reference(S, min_col=2, max_col=6, min_row=chart_rows["Osnovno"]-12, max_row=chart_rows["Osnovno"]-12))
S.add_chart(st, "I22")

# Primer družine
F = wb.create_sheet("Primer_družine", 1)
F["A1"] = "Primer ene družine (izmišljena, ilustrativna): Novakovi, dva otroka — cene iz zavihka Predpostavke (Osnovno)"; F["A1"].font = Font(bold=True, size=12)
F.append(["Mesec", "Kaj se zgodi", "Kos", "Cena bruto", "Bruto", "Neto PetPrep"])
for c in F[2]: c.font = WH; c.fill = HEAD
D = lambda k: f"Predpostavke!$D${R[k]}"
NET = f"/(1+{D('vat')})*(1-{D('fee')})"
ev = [("jan 2027","Hči (9 let) začne 7-dnevni brezplačni preizkus (brez kartice)",1,"0"),
      ("jan 2027","Starša kupita 12-tedenski izziv (isti kuža, preizkus šteje kot 1. teden)",1,D('p_ch1')),
      ("feb 2027","Paket »Dobrodošlica« (postelja, skledi, igrača)",1,"15.99"),
      ("mar–apr 2027","Priboljški (10 kosov) — trikrat",3,"2.99"),
      ("maj 2027","Certifikat ✓ → paket poglavij 2 + 3",1,D('p_bun')),
      ("maj 2027","Napotitev na zavetišče iz priročnika (plača partner)",1,"PART"),
      ("sep 2027","Mlajši sin (7 let) — svoj 12-tedenski izziv",1,D('p_ch1')),
      ("okt 2027","Sinova želja: posteljica",1,"5.99"),
      ("jan 2028","Posvojijo pravega psa → Moj pravi ljubljenček (mesečno)",30,D('p_p2')),
      ("jul 2030","Odpovejo naročnino (otroka sta navajena, pes je del družine)",0,"0")]
for i, (mo, txt, q, pr) in enumerate(ev, 3):
    if pr == "PART":
        F.append([mo, txt, q, None, 0, f"=C{i}*{D('ref_eur')}"])
    else:
        F.append([mo, txt, q, f"={pr}", f"=C{i}*D{i}", f"=E{i}{NET}"])
    for col in "DEF": F[f"{col}{i}"].number_format = '#,##0.00 "€"'
last = F.max_row
F.append(["", "SKUPAJ v 5 letih", "", "", f"=SUM(E3:E{last})", f"=SUM(F3:F{last})"])
for col in "EF": F[f"{col}{last+1}"].number_format = '#,##0.00 "€"'; F[f"{col}{last+1}"].font = H
F.append([]); F.append(["", "Za primerjavo: družina, ki kupi samo izziv", "", "", f"={D('p_ch1')}", f"={D('p_ch1')}{NET}"])
for col in "EF": F[f"{col}{F.max_row}"].number_format = '#,##0.00 "€"'
F.column_dimensions["A"].width = 14; F.column_dimensions["B"].width = 62
for c in "CDEF": F.column_dimensions[c].width = 14

# Naključne družine
Z = wb.create_sheet("Naključne_družine", 2)
Z["A1"] = "30 naključnih družin (osnovni scenarij, seme 2027) — fiksen izpis za ilustracijo, ne preračuna se ob spremembi predpostavk"; Z["A1"].font = Font(bold=True, size=12)
Z.append(["#", "Pot", "Bruto 5 let", "Neto PetPrep 5 let"])
for c in Z[2]: c.font = WH; c.fill = HEAD
rnd = random.Random(2027); nf = (1/1.2)*0.85
tot_g = tot_n = 0
for i in range(1, 31):
    g = 0.0; part = 0.0; steps = []
    if rnd.random() < 0.18:  # standalone Phase 2
        months = 0
        while months < 48 and rnd.random() > 0.06: months += 1
        months = max(months, 1)
        steps.append(f"samo Moj pravi ljubljenček ({months} mes.)"); g += months*3.99; part += months*0.30
    else:
        steps.append("12-tedenski izziv"); g += 49.99
        if rnd.random() < 0.35:
            b = rnd.choice([2.99, 5.99, 8.98, 15.99, 21.98]); g += b; steps.append(f"želje {b:.2f} €".replace('.', ','))
        cert = rnd.random() < 0.65
        if cert:
            steps.append("certifikat")
            if rnd.random() < 0.10: part += 20; steps.append("napotitev partnerju")
            if rnd.random() < 0.25:
                if rnd.random() < 0.35: g += 29.99; steps.append("paket 2+3")
                else:
                    g += 19.99; steps.append("poglavje 2")
                    if rnd.random() < 0.40: g += 14.99; steps.append("poglavje 3")
        else:
            steps.append("brez certifikata")
        if rnd.random() < 0.12: g += 49.99; steps.append("izziv za 2. otroka")
        if rnd.random() < 0.10:
            months = 0
            while months < 44 and rnd.random() > 0.06: months += 1
            months = max(months, 1)
            steps.append(f"pravi pes → Moj pravi ljubljenček ({months} mes.)"); g += months*3.99; part += months*0.30
    n = g*nf + part
    tot_g += g; tot_n += n
    Z.append([i, " → ".join(steps), round(g, 2), round(n, 2)])
    for col in "CD": Z[f"{col}{Z.max_row}"].number_format = '#,##0.00 "€"'
Z.append(["", "POVPREČJE na družino", round(tot_g/30, 2), round(tot_n/30, 2)])
for col in "CD": Z[f"{col}{Z.max_row}"].number_format = '#,##0.00 "€"'; Z[f"{col}{Z.max_row}"].font = H
Z.column_dimensions["B"].width = 95; Z.column_dimensions["C"].width = 14; Z.column_dimensions["D"].width = 18

import explain; explain.apply(wb, R)
wb.save("/home/user/sim/PetPrep_simulacija_prihodkov_5_let.xlsx")
print("saved", R['p_ch1'])
