# SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
# SPDX-License-Identifier: GPL-3.0-or-later
"""Parst Story-Dateien, validiert Pflichtfelder und erzeugt Index (Markdown) und CSV."""
import csv
import re
import sys
from collections import Counter, defaultdict
from pathlib import Path

BASE = Path(__file__).resolve().parent.parent
FILES = sorted(BASE.glob("stories-*.md"))
HEAD = re.compile(r"^### (US-E(\d{2})-(\d{3})): (.+)$")
FIELD = re.compile(r"^- \*\*(.+?):\*\*\s*(.*)$")
PRIOS = {"Must", "Should", "Could", "Won't"}
RELS = {"MVP", "R1.5", "R2", "R3", "n/a"}
COMPS = {"Theme", "Plugin", "KI-Paket", "SaaS"}

stories, errors, warnings = [], [], []
for f in FILES:
    text = f.read_text(encoding="utf-8")
    for ch in ("\u2013", "\u2014"):
        if ch in text:
            errors.append(f"{f.name}: verbotenes Zeichen U+{ord(ch):04X}")
    cur = None
    for line in text.splitlines():
        m = HEAD.match(line)
        if m:
            cur = {"id": m[1], "epic": "E" + m[2], "titel": m[4].strip(), "datei": f.name, "ak": 0}
            stories.append(cur)
            continue
        if cur is None:
            continue
        if re.match(r"^\s+- AK\d+", line):
            cur["ak"] += 1
            continue
        fm = FIELD.match(line)
        if fm:
            key, val = fm[1], fm[2]
            if key == "Priorität":
                parts = [p.strip() for p in line.split("|")]
                for p in parts:
                    pm = re.search(r"\*\*(Priorität|Release|Komponente):\*\*\s*(.+)", p)
                    if pm:
                        cur[pm[1]] = pm[2].strip()
            else:
                cur[key] = val.strip()

ids = Counter(s["id"] for s in stories)
for i, n in ids.items():
    if n > 1:
        errors.append(f"doppelte ID {i}")
for s in stories:
    for k in ("Persona", "Story", "Priorität", "Release", "Komponente"):
        if not s.get(k):
            errors.append(f"{s['id']}: Feld {k} fehlt")
    if s.get("Priorität") and s["Priorität"] not in PRIOS:
        errors.append(f"{s['id']}: Priorität '{s['Priorität']}'")
    if s.get("Release") and s["Release"] not in RELS:
        errors.append(f"{s['id']}: Release '{s['Release']}'")
    if s.get("Komponente") and not set(re.split(r"\s*,\s*", s["Komponente"])) <= COMPS:
        errors.append(f"{s['id']}: Komponente '{s['Komponente']}'")
    if s["ak"] < 2 and s.get("Priorität") != "Won't":
        errors.append(f"{s['id']}: nur {s['ak']} AK")
    if s.get("Komponente") == "KI-Paket" and s["epic"] not in ("E25", "E26", "E27"):
        errors.append(f"{s['id']}: KI-Paket außerhalb E25 bis E27")
    if s.get("Komponente") == "KI-Paket" and s.get("Release") in ("MVP", "R1.5"):
        errors.append(f"{s['id']}: KI-Paket im MVP (ADR-0003)")
    if s["epic"] not in ("E22", "E26", "E27", "E29") and s.get("Komponente") != "KI-Paket" and re.search(r"\bKI\b", s.get("Story", "")):
        errors.append(f"{s['id']}: KI-Bezug außerhalb KI-Epics")

known = set(ids)
for f in FILES:
    for n, line in enumerate(f.read_text(encoding="utf-8").splitlines(), 1):
        if line.startswith("### "):
            continue
        for ref in re.findall(r"US-E\d{2}-\d{3}", line):
            if ref not in known:
                errors.append(f"{f.name}:{n}: Verweis auf unbekannte Story {ref}")
for s in stories:
    if s.get("Priorität") != "Won't" and not re.search(r"R-[A-Z0-9]+-\d{2}", s.get("Hinweise", "")):
        warnings.append(s["id"])

with open(BASE / "stories.csv", "w", newline="", encoding="utf-8") as fh:
    w = csv.writer(fh)
    w.writerow(["ID", "Epic", "Titel", "Persona", "Priorität", "Release", "Komponente", "Modul", "AK", "Datei"])
    for s in stories:
        w.writerow([s["id"], s["epic"], s["titel"], s.get("Persona", ""), s.get("Priorität", ""),
                    s.get("Release", ""), s.get("Komponente", ""), s.get("Modul") or s.get("Modul (vorläufig)", ""), s["ak"], s["datei"]])

by_epic = defaultdict(list)
for s in stories:
    by_epic[s["epic"]].append(s)
out = ["# Phase 1: Story-Index (generiert)", "",
       "Erzeugt durch `tools/build_index.py`. Nicht von Hand bearbeiten.", "",
       f"Stories gesamt: **{len(stories)}**", ""]
prio = Counter(s.get("Priorität") for s in stories)
rel = Counter(s.get("Release") for s in stories)
comp = Counter(s.get("Komponente") for s in stories)
out += ["| Must | Should | Could | Won't | MVP | R1.5 | R2 | R3 |", "|---|---|---|---|---|---|---|---|",
        f"| {prio['Must']} | {prio['Should']} | {prio['Could']} | {prio[chr(87)+'on'+chr(39)+'t']} | {rel['MVP']} | {rel['R1.5']} | {rel['R2']} | {rel['R3']} |", "",
        "Komponenten: " + ", ".join(f"{k} {v}" for k, v in sorted(comp.items())), "",
        "## Story Map: Epic x Release", "", "| Epic | MVP | R1.5 | R2 | R3 | Won't | gesamt |", "|---|---|---|---|---|---|---|"]
for e in sorted(by_epic):
    c = Counter(s.get("Release") for s in by_epic[e])
    wn = sum(1 for s in by_epic[e] if s.get("Priorität") == "Won't")
    out.append(f"| {e} | {c['MVP']} | {c['R1.5']} | {c['R2']} | {c['R3']} | {wn} | {len(by_epic[e])} |")
out += ["", "## Alle Stories", "", "| ID | Titel | Persona | MoSCoW | Release | Komponente |", "|---|---|---|---|---|---|"]
for s in stories:
    out.append(f"| {s['id']} | {s['titel']} | {s.get('Persona','')} | {s.get('Priorität','')} | {s.get('Release','')} | {s.get('Komponente','')} |")
(BASE / "03-story-index.md").write_text("\n".join(out) + "\n", encoding="utf-8")

print(f"{len(stories)} Stories, {len(errors)} Fehler, {len(warnings)} ohne Anforderungsbezug")
for e in errors:
    print(" -", e)
sys.exit(1 if errors else 0)
