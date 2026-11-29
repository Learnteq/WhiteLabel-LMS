# SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
# SPDX-License-Identifier: GPL-3.0-or-later
"""Erzeugt Entscheidungsmatrix, MVP-Liste und Eigenentwicklungs-Backlog aus data/kategorie-*.json."""
import csv
import json
import sys
from collections import Counter, defaultdict
from pathlib import Path

BASE = Path(__file__).resolve().parent.parent
DATA = BASE / "data"
STORIES = BASE.parent / "phase-1" / "stories.csv"
known = {r["ID"] for r in csv.DictReader(open(STORIES, encoding="utf-8"))} if STORIES.exists() else set()

errors, rows, cats = [], [], []
for f in sorted(DATA.glob("kategorie-*.json")):
    try:
        d = json.loads(f.read_text(encoding="utf-8"))
    except Exception as e:  # noqa: BLE001
        errors.append(f"{f.name}: ungültiges JSON ({e})")
        continue
    cats.append((f.stem.removeprefix("kategorie-"), d))
    for b in d.get("bewertungen", []):
        b["_kat"] = f.stem.removeprefix("kategorie-")
        b["_katname"] = d.get("kategorie", "")
        rows.append(b)
        if b.get("entscheidung") not in ("A", "B", "C", "D"):
            errors.append(f"{b.get('komponente')}: Entscheidung '{b.get('entscheidung')}'")
        for s in b.get("story_ids") or []:
            if known and s not in known:
                errors.append(f"{b.get('komponente')}: unbekannte Story {s}")
        if b.get("entscheidung") == "B" and b.get("kostenpflichtig"):
            errors.append(f"{b.get('komponente')}: B trotz kostenpflichtig")
        if b.get("entscheidung") == "B" and b.get("gpl_kompatibel") is False:
            errors.append(f"{b.get('komponente')}: B trotz nicht GPL-kompatibel")
        if b.get("entscheidung") == "B" and str(b.get("privacy_api", "")).lower().startswith("fehlt"):
            errors.append(f"{b.get('komponente')}: B ohne Privacy Provider")
    if "\u2013" in f.read_text() or "\u2014" in f.read_text():
        errors.append(f"{f.name}: verbotenes Zeichen")

seen = defaultdict(list)
for r in rows:
    seen[r.get("komponente")].append(r)
for k, lst in seen.items():
    if len(lst) > 1 and len({x.get("entscheidung") for x in lst}) > 1:
        errors.append(f"{k}: widersprüchlich in {', '.join(x['_kat'] for x in lst)}")


def g(x, *path, default=""):
    for p in path:
        x = x.get(p) if isinstance(x, dict) else None
        if x is None:
            return default
    return x


def inst(r):
    v = g(r, "installationen", "wert", default=None)
    q = g(r, "installationen", "quelle")
    if v in (None, "", "nicht verifiziert"):
        return "n. v."
    return f"{v} ([Q]({q}))" if str(q).startswith("http") else f"{v} ({q})"


def cell(s):
    return str(s).replace("|", "/").replace("\n", " ")


def stories(r):
    return ", ".join((r.get("story_ids") or [])[:4]) + (" …" if len(r.get("story_ids") or []) > 4 else "")


primary = [r for r in rows if not r.get("doppelbewertung")]
plugins = [r for r in primary if not str(r.get("komponente", "")).startswith(("neu:", "core_"))]
neu = [r for r in primary if str(r.get("komponente", "")).startswith("neu:")]
kern = [r for r in primary if str(r.get("komponente", "")).startswith("core_")]
dist = Counter(r.get("entscheidung") for r in plugins)

L = ["# Phase 2: Entscheidungsmatrix Plugins (generiert)", "",
     "Erzeugt durch `tools/build_matrix.py` aus `data/kategorie-*.json`. Stand der Quelldaten: 2026-11-14.", "",
     "Legende: **A** Core reicht · **B** Drittplugin bündeln · **C** nachbauen/eigenentwickeln · **D** weglassen. ",
     "Installationen: Sekundärquellen mit Link; n. v. = nicht verifiziert (moodle.org-Statistik aus der Arbeitsumgebung gesperrt).", "",
     f"Bewertete Drittplugins (ohne Doppelbewertungen): **{len(plugins)}** (A {dist['A']}, B {dist['B']}, C {dist['C']}, D {dist['D']}); Kern-Sammeleinträge: **{len(kern)}**; Eigenentwicklungen ohne Vorlage: **{len(neu)}**. Doppelbewertungen sind in den Tabellen mit (Doppel) markiert.", ""]
for key, d in cats:
    L += [f"## {d.get('kategorie', key)}", "", f"**Kernabdeckung Moodle 5.3:** {cell(d.get('kern_abdeckung', ''))}", "",
          "| Komponente | Name | Ent. | 5.x | Pflege | Privacy | Lizenz | Installationen | MVP | Stories | Begründung |",
          "|---|---|---|---|---|---|---|---|---|---|---|"]
    for r in d.get("bewertungen", []):
        L.append("| " + " | ".join(cell(x) for x in [
            f"`{r.get('komponente')}`" + (" (Doppel)" if r.get("doppelbewertung") else ""), r.get("name", ""), r.get("entscheidung", ""), ",".join(r.get("versionen_5x") or []) or "-",
            g(r, "pflege", "bewertung"), r.get("privacy_api", ""), r.get("lizenz", ""), inst(r), "ja" if r.get("mvp") else "",
            stories(r), r.get("begruendung", "")]) + " |")
    if d.get("offene_punkte"):
        L += ["", "Offene Punkte: " + "; ".join(cell(x) for x in d["offene_punkte"])]
    L.append("")
(BASE / "01-entscheidungsmatrix.md").write_text("\n".join(L) + "\n", encoding="utf-8")

M = ["# Phase 2: MVP-Plugin-Liste (generiert)", "", "Alle Einträge mit `mvp: true` und Entscheidung A, B oder C.", ""]
for e, title in (("B", "Gebündelte Drittplugins (B)"), ("A", "Kernfunktionen, konfiguriert (A)"), ("C", "Eigenentwicklungen im MVP (C)")):
    sel = [r for r in primary if r.get("mvp") and r.get("entscheidung") == e]
    M += [f"## {title}: {len(sel)}", "", "| Komponente | Name | Kategorie | Feature-Flag | Stories | Upstream/Maintainer |", "|---|---|---|---|---|---|"]
    M += ["| " + " | ".join(cell(x) for x in [f"`{r.get('komponente')}`", r.get("name", ""), r["_kat"], r.get("feature_flag_ebene", ""), stories(r), r.get("upstream_option", "")]) + " |" for r in sel]
    M.append("")
(BASE / "02-mvp-liste.md").write_text("\n".join(M) + "\n", encoding="utf-8")

cs = sorted([r for r in primary if r.get("entscheidung") == "C"], key=lambda r: (not r.get("mvp"), -(r.get("aufwand_pt") or 0)))
tot = sum(r.get("aufwand_pt") or 0 for r in cs)
mvp_pt = sum(r.get("aufwand_pt") or 0 for r in cs if r.get("mvp"))
B = ["# Phase 2: Backlog Eigenentwicklungen (generiert)", "",
     f"Einträge: **{len(cs)}** · Aufwand gesamt (Schätzung): **{tot:g} PT** · davon MVP: **{mvp_pt:g} PT**", "",
     "Aufwände sind Schätzungen der Analysten (Personentage, ohne QA-Overhead von ca. 30 %, ohne Design). Verbindliche Planung in Phase 5.", "",
     "| Komponente | Name | Kategorie | MVP | PT | Risiko | Mehrwert | Lizenzfolgen | Upstream statt Eigenbau? | Stories |", "|---|---|---|---|---|---|---|---|---|---|"]
B += ["| " + " | ".join(cell(x) for x in [f"`{r.get('komponente')}`", r.get("name", ""), r["_kat"], "ja" if r.get("mvp") else "", r.get("aufwand_pt") if r.get("aufwand_pt") is not None else "n. b.", r.get("risiko", ""), r.get("mehrwert", ""), r.get("lizenzfolgen", ""), r.get("upstream_option", ""), stories(r)]) + " |" for r in cs]
(BASE / "03-eigenentwicklungs-backlog.md").write_text("\n".join(B) + "\n", encoding="utf-8")

with open(DATA / "entscheidungsmatrix.csv", "w", newline="", encoding="utf-8") as fh:
    w = csv.writer(fh)
    w.writerow(["Komponente", "Name", "Kategorie", "Entscheidung", "MVP", "5x", "Kostenpflichtig", "Lizenz", "Privacy", "Pflege", "Installationen", "Quelle Installationen", "PT", "Risiko", "Mehrwert", "Stories"])
    for r in rows:
        w.writerow([r.get("komponente"), r.get("name"), r["_kat"], r.get("entscheidung"), r.get("mvp"), ",".join(r.get("versionen_5x") or []), r.get("kostenpflichtig"), r.get("lizenz"), r.get("privacy_api"), g(r, "pflege", "bewertung"), g(r, "installationen", "wert"), g(r, "installationen", "quelle"), r.get("aufwand_pt"), r.get("risiko"), r.get("mehrwert"), ";".join(r.get("story_ids") or [])])

print(f"{len(kern)} Kern, {len(plugins)} Plugins (A {dist['A']}, B {dist['B']}, C {dist['C']}, D {dist['D']}), {len(neu)} neue Eigenentwicklungen, C gesamt {tot:g} PT (MVP {mvp_pt:g} PT), {len(errors)} Fehler")
for e in errors:
    print(" -", e)
sys.exit(1 if errors else 0)
