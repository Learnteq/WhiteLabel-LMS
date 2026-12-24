# [PRODUKTNAME]: Projektdokumentation

White-Label-LMS der Learnteq UG auf unverändertem Moodle 5.1 bis 5.3 LTS. Docs-as-Code nach ADR-0001.

## Einstieg
- [Zusammenfassung und aktueller Stand](00-zusammenfassung.md)
- [Register offener Punkte und Entscheidungen](offene-punkte/README.md)
- [Architecture Decision Records](adr/README.md)
- [Anforderungs-Checkliste](anforderungen-checkliste.md) und [Abdeckung durch Stories](anforderungen-abdeckung.md) (generiert)

## Phasen
| Phase | Ergebnis |
|---|---|
| 1 User Stories | [Ergebnis](phase-1/04-ergebnis-phase-1.md), [Personas](phase-1/01-personas.md), [Epics und Schema](phase-1/02-epics-und-schema.md), [Story-Index](phase-1/03-story-index.md) |
| 2 Plugin-Analyse | [Ergebnis](phase-2/04-ergebnis-phase-2.md), [Entscheidungsmatrix](phase-2/01-entscheidungsmatrix.md), [MVP-Liste](phase-2/02-mvp-liste.md), [Eigenentwicklungen](phase-2/03-eigenentwicklungs-backlog.md) |
| 3 Pain Points | [Ergebnis](phase-3/02-ergebnis-phase-3.md), [Top 30](phase-3/01-pain-points-top30.md) |
| 4 Wettbewerb | [Ergebnis](phase-4/02-ergebnis-phase-4.md), [Vergleich und Gap-Matrix](phase-4/01-wettbewerbsvergleich.md) |
| 5 Architektur | [Ergebnis](phase-5/10-ergebnis-phase-5.md), [Übersicht](phase-5/00-architektur-uebersicht.md), [Aufwand und Releaseplan](phase-5/08-aufwand-und-releaseplan.md) |

## Qualitätssicherung
- Kernseiten für Tests: [qa/referenzseiten.md](qa/referenzseiten.md)
- Entwickler: [Erweiterungspunkte](entwickler/erweiterungspunkte.md), Vertragsprüfung `php tools/check_extension_points.php`
- QA-Prozess je Release: [qa/qa-prozess.md](qa/qa-prozess.md), Vorlage QA-Bericht: [qa/qa-bericht-vorlage.md](qa/qa-bericht-vorlage.md), Berichte: `qa/berichte/`
- Gesamtprüfung: `python3 -I tools/check_all.py` (Stories, Plugin-Matrix, Linter, Links, ADR-Register, Anforderungsabdeckung)
- Einzelwerkzeuge: `phase-1/tools/build_index.py`, `phase-2/tools/build_matrix.py`, `phase-2/tools/plugin_evidence.py`, `tools/lint_docs.py`

## Arbeitsregeln (Auftraggeber, 2026-11-23)
- **Fehlerbehebung und Anpassung an neue Moodle-Versionen:** Minimalprinzip. Nur die tatsächlich betroffenen Stellen ändern, funktionierende Inhalte, Code und Architektur bleiben unverändert, jede Änderung hat einen konkreten Grund.
- **Neuentwicklung:** Konzepte, Design und neuer Code werden vollständig ausgearbeitet; das Minimalprinzip gilt hier nicht.
- **Ressourcen sparen:** Aufwand für Recherche, Prüfung und Abstimmung dem Nutzen anpassen; keine doppelten Prüfläufe bei kleinen Änderungen.
- **Vor jeder Produktion:** immer Unit-, Integrations-, End-to-End-, Performance- und Sicherheitstests (Tor Q-REL-00, ADR-0027), auch bei Hotfixes.
- **Je Major-Release:** Tests bauen und ausführen, QA-Bericht erstellen, Befunde reparieren und patchen, nachtesten (ADR-0028, `qa/qa-prozess.md`).
