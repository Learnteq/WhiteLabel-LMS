# SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
# SPDX-License-Identifier: GPL-3.0-or-later
"""Prüft Dokumentation und Werkzeuge auf verbotene Zeichen und unzulässige Verweise.

Regeln:
- keine Halbgeviert- oder Geviertstriche
- keine Verweise auf Werkzeuge oder Assistenzsysteme, mit denen Inhalte erstellt wurden
- keine lokalen Arbeitspfade
Fachliche Moodle-Komponentennamen (z. B. aiprovider_*) sind zulässig.
"""
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SKIP_DIRS = {".cache", ".git", "__pycache__"}
SKIP_FILES = {"plugin-verzeichnis.tsv", "kern-plugins-moodle-5.3.1.txt", "lint_docs.py"}
CHARS = {"–": "Halbgeviertstrich", "—": "Geviertstrich"}
TERMS = re.compile(
    r"chatgpt|co-authored-by|generated with|erstellt mit (ki|künstlicher)|"
    r"mit hilfe von ki erstellt|ki-generiert(e|er|es)? (dokument|bericht|analyse)|sub-?agent|scratchpad|/tmp/|/home/user|/root/",
    re.I,
)

errors = 0
for f in sorted(ROOT.rglob("*")):
    if not f.is_file() or SKIP_DIRS & set(f.parts) or f.name in SKIP_FILES or f.suffix not in {".md", ".json", ".csv", ".py", ".txt", ".yml", ".yaml"}:
        continue
    for n, line in enumerate(f.read_text(encoding="utf-8", errors="ignore").splitlines(), 1):
        for ch, name in CHARS.items():
            if ch in line:
                print(f"{f.relative_to(ROOT)}:{n}: {name}")
                errors += 1
        m = TERMS.search(line)
        if m:
            print(f"{f.relative_to(ROOT)}:{n}: unzulässiger Verweis '{m.group(0)}'")
            errors += 1
print(f"{errors} Befunde")
sys.exit(1 if errors else 0)
