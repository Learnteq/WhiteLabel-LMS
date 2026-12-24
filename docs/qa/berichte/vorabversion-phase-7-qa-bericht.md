# QA-Bericht Vorabversion Phase 7 (Zwischenstand)

- Release: Vorabversion, noch ohne Tag · Art: Major · Datum: 2026-12-24
- Umfang: 28 Plugins, [Versionen](../../phase-7/release-notes-vorabversion.md), Commit `2995bde` (Plugin-Stand von `main`)
- Testumgebung: GitHub Actions, Moodle 5.1 bis 5.3, PostgreSQL 17 und MariaDB 11.4; keine Staging-Instanz
- Verantwortlich: noch zu benennen (QA, Security, Produktleitung)

## 1 Zusammenfassung

Freigabe: **nein**. Die automatischen Prüfungen sind grün, aber Performance-Test, DAST, manuelle QA und Entscheidungen fehlen.

## 2 Ergebnisse je Testart

| Testart | Umfang | Ergebnis | Protokoll |
|---|---|---|---|
| Unit und Integration | PHPUnit je Plugin, volle Matrix, Installation, Upgrade, Deinstallation | grün | Lauf 51667523552 (190 Jobs bestanden) |
| End-to-End | Behat mit axe, volle Matrix | grün | derselbe Lauf |
| Performance | k6, Lighthouse, Lasttests | **nicht gelaufen** | `STAGING_URL` fehlt |
| Sicherheit | Gitleaks, Semgrep, Trivy | grün, Ausnahmen begründet in `.github/semgrep-ausnahmen.tsv` | derselbe Lauf |
| Sicherheit | DAST (ZAP), CodeQL, Penetrationstest | **nicht gelaufen** | `STAGING_URL`, `ENABLE_CODEQL` fehlen |
| Manuell | QA-Checkliste, Screenreader, Usability | **nicht gelaufen** | |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Noch nicht bewertet. Die Bewertung folgt nach Paket 2 des [Plans](../../phase-7/release-plan.md).

## 4 Befunde beim Zusammenführen

| Befund | Testart | Status | Nachtest |
|---|---|---|---|
| Theme meldete zwei Feature-Schlüssel doppelt an, Installation der Tests scheiterte | Integration | behoben | Gesamtlauf grün |
| Deinstallationsprüfung lief wegen falscher Pfade nicht | Integration | behoben | Gesamtlauf grün |
| Zwei Templates mit Bootstrap-4-Klassen | End-to-End | behoben | Gesamtlauf grün |
| Fehler in Tests (Passwortregeln, Abschnittsvorgabe, Anmeldeseite, drei Behat-Szenarien) und Codestil | alle | behoben | Gesamtlauf grün |
| Leeres Autocomplete des Kerns (axe `aria-required-children`, critical), OP-7.T14 | Barrierefreiheit | offen, vom Auftraggeber für den Merge akzeptiert | Kernfehler |

Die Befunde der einzelnen Komponenten stehen in deren Berichten in diesem Ordner.

## 5 Runden

- Runde 1 (2026-12-24): Standardstufe auf dem Sammelzweig, Befunde behoben
- Runde 2 (2026-12-24): Gesamtlauf, vier Fehler im Theme-Test behoben
- Runde 3 (2026-12-24): Gesamtlauf grün

## 6 Risikoakzeptanzen

OP-7.T14, Kurssuche im Einschreibeassistenten: Auftraggeber, 2026-12-24, für den Merge. Für die Freigabe eines Releases noch nicht erteilt.

## 7 Freigabe

Nicht erteilt.
