#!/usr/bin/env python3
"""Bricht ab, wenn Semgrep Befunde meldet, die nicht in semgrep-ausnahmen.tsv begründet sind.

Aufruf: semgrep-filter.py semgrep.json ausnahmen.tsv
Format der Ausnahmen: Regel<TAB>Pfad<TAB>Begründung. Pfad darf Muster wie * enthalten.
"""
import fnmatch
import json
import sys


def main(report_path, exceptions_path):
    exceptions = []
    with open(exceptions_path, encoding="utf-8") as handle:
        for line in handle:
            line = line.rstrip("\r\n")
            if not line or line.startswith("#"):
                continue
            parts = line.split("\t")
            if len(parts) != 3 or not all(part.strip() for part in parts):
                sys.exit(f"Ausnahme ohne Regel, Pfad und Begründung: {line}")
            exceptions.append((parts[0], parts[1]))

    with open(report_path, encoding="utf-8") as handle:
        results = json.load(handle)["results"]

    open_findings = [
        r for r in results
        if not any(r["check_id"] == rule and fnmatch.fnmatchcase(r["path"], path)
                   for rule, path in exceptions)
    ]
    for r in open_findings:
        print(f"{r['path']}:{r['start']['line']} {r['check_id']}")
    print(f"Semgrep: {len(results)} Befunde, {len(results) - len(open_findings)} begründet, "
          f"{len(open_findings)} offen")
    return 1 if open_findings else 0


if __name__ == "__main__":
    sys.exit(main(*sys.argv[1:3]))
