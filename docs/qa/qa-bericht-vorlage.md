# QA-Bericht [PRODUKTNAME] <Version>

- Release: <Version> · Art: Major | Minor | Patch | Hotfix · Datum: <JJJJ-MM-TT>
- Umfang: Komponenten und Versionen laut `ltq-distribution` (Commit bzw. Tag)
- Testumgebung: Moodle-Zweige, PHP, Datenbanken, Staging-Instanz
- Verantwortlich: QA-Engineer, Security-Berater, Produktleitung (Freigabe)

## 1 Zusammenfassung
Freigabe: ja | nein | ja mit Risikoakzeptanz · Offene Befunde: kritisch 0, hoch 0, mittel n, niedrig n

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | | grün/rot | Tests, Fehler, Abdeckung geänderter Zeilen | |
| Integration | | | Matrix-Kombinationen, API-Vertragstests | |
| End-to-End | | | Szenarien, Kernabläufe Staging | |
| Performance | | | p95, Fehlerrate, verlorene Antworten, Lighthouse | |
| Sicherheit | | | SAST, Scans, DAST, Review, ggf. Pentest | |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

| Tor | Ergebnis | Bemerkung |
|---|---|---|

## 4 Befunde

| ID | Testart | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|

## 5 Runden
- Runde 1 (<Datum>): Erstlauf
- Runde 2 (<Datum>): Nachtest nach Patches <Liste>

## 6 Risikoakzeptanzen
Nur bei Befunden der Stufe mittel, mit Begründung, Frist und Unterschrift der Produktleitung.

## 7 Freigabe
Datum, Freigebende Person, Verweis auf Freigabebericht.
