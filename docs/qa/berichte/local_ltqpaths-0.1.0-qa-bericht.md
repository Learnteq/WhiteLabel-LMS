# QA-Bericht local_ltqpaths 0.1.0

- Release: `local_ltqpaths` 0.1.0 (Version 2026122303, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 26 (Must, R1.5), kein Release · Datum: 2026-12-22
- Umfang: `moodle/local/ltqpaths` (neu), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `local/ltqpaths`), Phase 7, Register offener Punkte; Story US-E07-004 (Lernpfad-Assistent)
- Testumgebung: keine. Auf dem Entwicklungsrechner gibt es weder eine Moodle-Installation noch eine Datenbank; die CI startet seit dem 2026-12-21 nicht (`startup_failure` ohne Jobs). Verfügbar war nur PHP 8.4.28 auf der Kommandozeile.
- Verantwortlich: Entwicklung (Runde 1). Reviews, CI-Matrix und Produktleitung stehen aus.

## 1 Zusammenfassung

Freigabe: nein. Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0. Diese Zahlen sagen nichts über die Qualität aus, weil bisher kein Test gelaufen ist. Ausgeführt ist nur die Syntaxprüfung aller PHP-Dateien, der Abgleich der Sprachschlüssel und actionlint für den Workflow. PHPUnit, Behat, axe, phpcs, PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, Leistung und Sicherheitsprüfung sind **nicht gelaufen**. Der Merge ist erst nach grüner CI und den beiden Reviews möglich (OP-7.N26-CI, OP-7.N26-01).

Am Quelltext des Kerns in den Zweigen MOODLE_501_STABLE und MOODLE_503_STABLE gelesen, nicht ausgeführt:

- public/availability/classes/tree.php: `get_root_json()` (Aufbau der gespeicherten Voraussetzung mit `op`, `c`, `showc`).
- public/availability/condition/completion/classes/condition.php: `get_json()`, Bedeutung von `COMPLETION_COMPLETE` (auch „bestanden“ erfüllt die Bedingung). Der Assistent nennt die verlangte Aktivität mit ihrer Kennung, nicht mit `OPTION_PREVIOUS`.
- public/availability/classes/info.php: `get_full_information()` (liefert bei ungültiger Voraussetzung `false`; die Seite zeigt dann nichts) und `format_info()`.
- public/lib/classes/event/course_module_updated.php: `create_from_cm()`.
- public/lib/modinfolib.php und public/course/classes/modinfo.php, cm_info.php, section_info.php: `rebuild_course_cache()` erhöht nur die Revision; ein Kursobjekt mit alter Revision liefert die alte Struktur. Der Assistent liest die Struktur deshalb über die Kurs-Kennung. `get_listed_section_info_all()`, `get_sequence_cm_infos()` und `get_delegated_section_info()` für die Reihenfolge mit Unterabschnitten; die alten Klassennamen `cm_info` und `section_info` stellt der Kern als Alias bereit.
- public/lib/setup.php lädt `completionlib.php` nicht; `sequencer.php` bindet die Bibliothek selbst ein.

Nicht am Quelltext gelesen und damit Annahmen: Zweig MOODLE_502_STABLE insgesamt; dass der Generator für Aktivitäten das Feld `availability` übernimmt; dass der Generator von `mod_subsection` in PHPUnit den delegierten Abschnitt anlegt wie im Test erwartet; der Wortlaut „Not available unless“ auf der Kursseite für Teilnehmende; die Schritte des Dialogs „Add restriction...“ in Behat; die Einordnung des Eintrags der Kursnavigation im Menü „Mehr“.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | PHPUnit `sequencer_test`, `access_test`, `apply_sequence_test`, `lifecycle_test` (22 Testmethoden) | nicht gelaufen | keine | keine Testumgebung, OP-7.N26-CI |
| Integration | CI-Matrix: Moodle 5.1 bis 5.3 mit PostgreSQL (mit `theme_ltq` und `local_ltqconsole`) und MariaDB (mit `local_ltqconsole`) | nicht gelaufen | keine | CI startet nicht |
| End-to-End | Behat `paths.feature` (5 Szenarien, eines mit JavaScript), `accessibility.feature` (1 Szenario mit JavaScript und axe) | nicht gelaufen | keine | OP-7.N26-CI |
| Performance | kein Leistungstest. Die Seite liest die Kursstruktur aus dem Cache des Kerns; das Setzen schreibt je geänderter Aktivität ein Feld und ein Ereignis und baut den Cache des Kurses einmal neu | nicht gelaufen | keine | OP-7.N26-03 |
| Sicherheit | Durchsicht des eigenen Codes durch die Entwicklung (kein unabhängiges Review), siehe Abschnitt 2.1 | nur Durchsicht | keine | OP-7.N26-01 |
| Statisch | `php -l` für alle 22 PHP-Dateien; Sprachschlüssel Englisch und Deutsch gleich und sortiert (26); alle Schlüssel aus Vorlage und Code vorhanden; Zeilenlänge höchstens 132 Zeichen außerhalb der Sprachdateien; actionlint für den Workflow | grün | 22 Dateien, 0 Fehler | lokal, PHP 8.4.28 |

### 2.1 Durchsicht Sicherheit und Datenschutz (Entwicklung, ohne Ausführung)

- Seite und Web Service prüfen Anmeldung im Kurs, Feature-Schlüssel, `local/ltqpaths:manage` und `moodle/course:manageactivities`.
- Schreiben auf der Seite nur über ein Formular des Kerns mit `sesskey`; der Web Service ist als `write` erklärt.
- Geschrieben wird nur das Feld `availability` von Aktivitäten des geprüften Kurses (Bedingung auf `course` im Schreibzugriff), mit einem vom Kern erzeugten JSON aus ganzzahligen Kennungen.
- Namen der Aktivitäten laufen durch `format_string()`; die Darstellung der geltenden Voraussetzung kommt aus dem Kern.
- Das Plugin speichert keine Daten und entfernt keine Voraussetzung, außer nach ausdrücklicher Auswahl „ersetzen“.

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft. Inkremente sind Vorabversionen; die Release-Tore laufen erst für den Release-Kandidaten (Phase 7).

## 4 Befunde

Keine aus Tests. Es ist kein Test gelaufen. Bei der Durchsicht vor dem ersten Commit korrigiert (ohne Nachtest): Struktur wurde nach dem Schreiben mit veralteter Cache-Revision gelesen; `completionlib.php` fehlte auf dem Weg über den Web Service; Unterabschnitte wurden als Schritt gezählt.

## 5 Runden

- Runde 1 (2026-12-22): Entwicklung ohne Testlauf. Ausgeführt: `php -l`, Abgleich der Sprachschlüssel, actionlint, Abgleich der genannten Kern-Schnittstellen mit dem Quelltext der Zweige 5.1 und 5.3. Nicht ausgeführt: alles Übrige (Abschnitt 2).

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe: Inkrement 26, kein Release. Der Branch ist nicht gemergt. Bedingungen für den Merge: grüner CI-Lauf der sechs Einträge (OP-7.N26-CI), zwei unabhängige Reviews mit Reparatur und Nachtest (OP-7.N26-01).

### Nicht getestet

- alle PHPUnit-Tests und alle Behat-Szenarien des Plugins, auf allen Zweigen und Datenbanken
- phpcs (moodle-extra), PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung
- Installation und Deinstallation auf einer Site
- der Pfad aus Sicht einer teilnehmenden Person im Browser
- Kurse mit Unterabschnitten, mit verborgenen Aktivitäten als Voraussetzung und mit behaltenen Voraussetzungen, die mit dem Pfad einen Kreis bilden
- Kursformate außer dem Standardformat
- große Kurse (Laufzeit des Setzens)
- die Seite mit Boost und mit `theme_ltq`, hell und dunkel, bei 1280 und 320 Pixeln; Screenshots fehlen
- Screenreader und Tastatur von Hand
- Zweig 5.2 (auch nicht am Quelltext gelesen)

### Offene Punkte

- OP-7.N26-CI: CI-Lauf für `local_ltqpaths` 0.1.0.
- OP-7.N26-01: zwei unabhängige Reviews.
- OP-7.N26-02: fachliche Entscheidungen und bekannte Grenzen.
- OP-7.N26-03: Nachweise von Hand.
