# SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
# SPDX-License-Identifier: GPL-3.0-or-later
"""Gesamtprüfung der Dokumentation.

Führt aus:
1. Story-Validator (phase-1/tools/build_index.py)
2. Plugin-Matrix (phase-2/tools/build_matrix.py)
3. Doku-Linter (tools/lint_docs.py)
4. Linkprüfung relativer Markdown-Links
5. ADR-Register (jede ADR-Datei in adr/README.md, Status identisch)
6. Abdeckung der Anforderungen R-xx-nn durch Stories je Release
   (Bericht: anforderungen-abdeckung.md, generiert)

Aufruf: python3 -I tools/check_all.py   (Exit-Code 0 = alles grün)
"""
import csv
import re
import subprocess
import sys
from collections import defaultdict
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SKIP = {".cache", ".git", "__pycache__"}
results = []


def run(name, args):
    r = subprocess.run([sys.executable, "-I", *args], cwd=ROOT, capture_output=True, text=True)
    last = (r.stdout.strip().splitlines() or [""])[-1]
    first = (r.stdout.strip().splitlines() or [""])[0]
    results.append((name, r.returncode == 0, first if r.returncode == 0 else r.stdout.strip()[-1500:]))
    for p in ROOT.rglob("__pycache__"):
        subprocess.run(["rm", "-rf", str(p)])
    return last


run("Stories", ["phase-1/tools/build_index.py"])
run("Plugin-Matrix", ["phase-2/tools/build_matrix.py"])
run("Doku-Linter", ["tools/lint_docs.py"])

# Linkprüfung
LINK = re.compile(r"\[[^\]]*\]\(([^)\s#]+)(#[^)]*)?\)")
broken = []
for f in ROOT.rglob("*.md"):
    if SKIP & set(f.parts):
        continue
    in_code = False
    for n, line in enumerate(f.read_text(encoding="utf-8").splitlines(), 1):
        if line.strip().startswith("```"):
            in_code = not in_code
        if in_code:
            continue
        for m in LINK.finditer(line):
            tgt = m.group(1)
            if re.match(r"^[a-z]+:", tgt):
                continue
            if not (f.parent / tgt).resolve().exists():
                broken.append(f"{f.relative_to(ROOT)}:{n}: {tgt}")
results.append(("Links", not broken, f"{len(broken)} defekte Links" + ("\n  " + "\n  ".join(broken[:30]) if broken else "")))

# ADR-Register
adr_dir = ROOT / "adr"
reg = (adr_dir / "README.md").read_text(encoding="utf-8")
adr_err = []
for f in sorted(adr_dir.glob("[0-9][0-9][0-9][0-9]-*.md")):
    num = f.name[:4]
    row = next((l for l in reg.splitlines() if f"[{num}]" in l), None)
    if not row:
        adr_err.append(f"ADR-{num} fehlt im Register")
        continue
    m = re.search(r"Status:\s*\**\s*([a-zäöü]+)", f.read_text(encoding="utf-8"), re.I)
    st = m.group(1).lower() if m else "?"
    if st not in row.lower():
        adr_err.append(f"ADR-{num}: Status '{st}' nicht im Register")
results.append(("ADR-Register", not adr_err, f"{len(adr_err)} Abweichungen" + ("\n  " + "\n  ".join(adr_err) if adr_err else "")))

# Abdeckung der Anforderungen
req_text = (ROOT / "anforderungen-checkliste.md").read_text(encoding="utf-8")
reqs = re.findall(r"^- (R-[A-Z0-9]+-\d{2}) (.+)$", req_text, re.M)
stories = list(csv.DictReader(open(ROOT / "phase-1" / "stories.csv", encoding="utf-8")))
hint = {}
for f in (ROOT / "phase-1").glob("stories-*.md"):
    for blk in re.split(r"^### ", f.read_text(encoding="utf-8"), flags=re.M)[1:]:
        sid = blk.split(":", 1)[0].strip()
        hint[sid] = set(re.findall(r"R-[A-Z0-9]+-\d{2}", blk))
cov = defaultdict(lambda: defaultdict(list))
for s in stories:
    if s["Priorität"] == "Won't":
        continue
    for r in hint.get(s["ID"], ()):
        cov[r][s["Release"]].append(s["ID"])
REL = ["MVP", "R1.5", "R2", "R3"]
# Bewusst erst nach dem MVP: KI-Paket (ADR-0003), Managed/On-Premise und Learnteq-Schnittstellen (R2)
PLANNED_LATER = re.compile(r"^R-KI-|^R-PROD-0[38]$")
out = ["# Abdeckung der Anforderungen durch Stories (generiert)", "",
       "Erzeugt durch `tools/check_all.py` aus `anforderungen-checkliste.md` und den Story-Dateien. Nicht von Hand bearbeiten.", "",
       "Zählung: Stories (ohne Won't), deren Hinweise die Anforderungs-ID nennen.", "",
       "| ID | Anforderung | MVP | R1.5 | R2 | R3 | Status |", "|---|---|---|---|---|---|---|"]
uncovered, no_mvp = [], []
for rid, text in reqs:
    c = cov.get(rid, {})
    counts = [len(c.get(r, [])) for r in REL]
    if sum(counts) == 0:
        status = "nicht abgedeckt"
        uncovered.append(rid)
    elif counts[0] == 0 and PLANNED_LATER.match(rid):
        status = "nach MVP (geplant)"
    elif counts[0] == 0:
        status = "erst nach MVP"
        no_mvp.append(rid)
    else:
        status = "abgedeckt"
    out.append(f"| {rid} | {text.strip()} | " + " | ".join(str(x) for x in counts) + f" | {status} |")
out += ["", f"Nicht abgedeckt: {', '.join(uncovered) or 'keine'}", "", f"Erst nach dem MVP abgedeckt: {', '.join(no_mvp) or 'keine'}", ""]
(ROOT / "anforderungen-abdeckung.md").write_text("\n".join(out), encoding="utf-8")
results.append(("Anforderungsabdeckung", not uncovered and not no_mvp, f"{len(reqs)} Anforderungen, {len(uncovered)} nicht abgedeckt, {len(no_mvp)} ungeplant erst nach MVP"))

ok = True
for name, good, msg in results:
    ok &= good
    print(f"[{'OK ' if good else 'FEHLER'}] {name}: {msg}")
sys.exit(0 if ok else 1)
