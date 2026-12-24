# QA-Bericht tool_ltqmetrics 0.2.0

- Release: `tool_ltqmetrics` 0.2.0 (Version 2026122300, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 32 (Must, MVP), kein Release · Datum: 2026-12-22
- Umfang: `moodle/admin/tool/ltqmetrics` (Sammler `coreai`, US-E19-014 AK5), Phase 7, Register offener Punkte. Der CI-Workflow ist unverändert.
- Testumgebung: keine Moodle-Installation und keine Datenbank auf dem Entwicklungsrechner; die CI startet seit dem 2026-12-21 nicht (`startup_failure` ohne Jobs). Verfügbar: PHP 8.4.28 auf der Kommandozeile und der Quelltext von Moodle 5.1 und 5.3 (flache Klone).
- Verantwortlich: Entwicklung (Runde 1 und 2) und ein unabhängiges Review (Runde 2). Zweites Review und CI-Matrix stehen aus.

## 1 Zusammenfassung

Freigabe: nein. Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0. **PHPUnit und Behat sind nicht gelaufen**, auch die bestehenden Tests des Plugins nicht erneut. Der Sammler hat nie gegen eine Datenbank gearbeitet.

Stand von US-E19-014: Umgesetzt ist nur AK5, und davon nur der Teil des Plugins (die Metrik). Die Meldung selbst entsteht im Monitoring der Plattform; die Regel im README ist ein Beispiel und nirgends eingerichtet. AK1 bis AK4 sind nicht Teil dieses Inkrements (OP-7.N32-01).

Tatsächlich ausgeführt:

- **Syntax:** `php -l` für die neuen und geänderten PHP-Dateien, ohne Fehler.
- **Zeilenlänge:** höchstens 132 Zeichen.

Am Quelltext des Kerns gelesen (5.1 und 5.3), nicht ausgeführt:

- Tabelle `ai_providers` mit dem Feld `enabled` (Standard 1) in `lib/db/install.xml`.
- `\core\plugininfo\aiplacement::is_plugin_enabled()` liest `get_config('aiplacement_<name>', 'enabled')` und vergleicht mit 1; `get_config()` liefert in `config.php` erzwungene Werte vor der Datenbank.

Annahmen, die weder gelesen noch ausgeführt sind: Zweig 5.2; dass eine frische PHPUnit-Site keine Provider-Instanz und kein eingeschaltetes Placement hat (so in OP-1.05 am Quelltext belegt, hier nicht erneut geprüft); Verhalten des Tests beim Setzen von `$CFG->forced_plugin_settings`.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | PHPUnit neu: `collectors_test::test_coreai`; bestehende Tests des Plugins | nicht gelaufen | keine | keine Testumgebung, OP-7.N32-CI |
| Integration | CI-Matrix: Moodle 5.1 bis 5.3 mit PostgreSQL und MariaDB | nicht gelaufen | keine | CI startet nicht |
| End-to-End | keine neuen Szenarien; die Diagnose-Seite listet Sammler aus der Registrierung | nicht gelaufen | keine | OP-7.N32-CI |
| Performance | zwei zusätzliche Abfragen je 60 Sekunden (eine Zählung über `ai_providers`, Konfiguration je Placement aus dem Cache); nicht gemessen | nicht gelaufen | keine | |
| Sicherheit | Durchsicht durch die Entwicklung: der Sammler liest weder Namen noch Konfiguration (API-Schlüssel) der Instanzen; Labels sind `state` und der Komponentenname | nur Durchsicht | keine | OP-7.N32-02 |
| Statisch | `php -l`; Zeilenlänge | grün | 0 Fehler | lokal |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft. Inkremente sind Vorabversionen.

## 4 Befunde

Quelle: unabhängiges Review am Code und am Quelltext des Kerns 5.1 und 5.3, ohne Ausführung.

| Nr. | Schwere | Befund | Reparatur | Test | Stand |
|---|---|---|---|---|---|
| QA-M0.2.0-001 | mittel | Die drei neuen Metriknamen waren nicht reserviert: `test_real_output_is_valid` wäre fehlgeschlagen, und ein beitragendes Plugin hätte beim Ausfall des Sammlers eine gleichnamige Reihe liefern können | Namen in `BUILTIN_NAMES` | `test_real_output_is_valid`; nicht gelaufen | behoben, Nachtest in der CI offen |
| QA-M0.2.0-002 | mittel | `test_plugins` erwartete noch Release 0.1.0 | Erwartung auf 0.2.0 | der Test selbst; nicht gelaufen | behoben, Nachtest in der CI offen |
| QA-M0.2.0-003 | niedrig | Die Alarmregel bleibt bei einer Instanz ohne diese Reihen (älter als 0.2.0) stumm | Voraussetzung bei der Regel genannt | keiner (nur Doku) | behoben |
| QA-M0.2.0-004 | niedrig | README: Stand und Überschrift noch 0.1.0, 5.2 ungeprüft nicht genannt, Verhalten über 50 Komponenten falsch beschrieben | Text berichtigt | keiner (nur Doku) | behoben |

## 5 Runden

- Runde 1 (2026-12-22): Entwicklung ohne Testlauf in Moodle.
- Runde 2 (2026-12-22): unabhängiges Review ohne Ausführung, vier Befunde, alle behoben; danach nur `php -l`.

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe: Inkrement 32, kein Release. Der Branch ist nicht gemergt. Bedingungen für den Merge: grüner CI-Lauf (OP-7.N32-CI), ein zweites unabhängiges Review (OP-7.N32-02).

### Nicht getestet

- alle neuen und bestehenden PHPUnit-Tests und Behat-Szenarien des Plugins, auf allen Zweigen und Datenbanken
- phpcs, PHPDoc-Prüfung, Plugin-Validierung
- die Ausgabe des Endpunkts und der CLI (`--check`) mit den neuen Reihen
- die Alarmregel in einem Prometheus
- Zweig 5.2

### Offene Punkte

- OP-7.N32-CI: CI-Lauf.
- OP-7.N32-01: Einrichtung der Meldung beim Plattformbetrieb; AK1 bis AK4 von US-E19-014.
- OP-7.N32-02: zweites unabhängiges Review.
