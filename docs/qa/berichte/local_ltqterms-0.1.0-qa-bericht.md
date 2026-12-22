# QA-Bericht local_ltqterms 0.1.0

- Release: `local_ltqterms` 0.1.0 (Version 2026122302, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 25, Schritt 3c (Should, R1.5), kein Release · Datum: 2026-12-22
- Umfang: `moodle/local/ltqterms` (neu), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `local/ltqterms`), Phase 7, Register offener Punkte; Story US-E15-006 (Terminologie und Texte anpassen). Nicht im Umfang: US-E15-005 (E-Mail-Vorlagen) und Export im Preset (OP-7.N25-02).
- Testumgebung: keine. Auf dem Entwicklungsrechner gibt es weder eine Moodle-Installation noch eine Datenbank; die CI startet seit dem 2026-12-21 nicht (`startup_failure` ohne Jobs). Verfügbar war nur PHP 8.4.28 auf der Kommandozeile.
- Verantwortlich: Entwicklung (Runde 1). Reviews, CI-Matrix und Produktleitung stehen aus.

## 1 Zusammenfassung

Freigabe: nein. Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 1 (Abschnitt 4; die Reparaturen der übrigen sechs sind nicht nachgetestet). Diese Zahlen sagen wenig über die Qualität aus, weil bisher kein Test gelaufen ist. Ausgeführt ist nur die Syntaxprüfung aller PHP-Dateien, das Einlesen von `install.xml` als XML, der Abgleich der Sprachschlüssel und actionlint für den Workflow. PHPUnit, Behat, axe, phpcs, PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, Leistung und Sicherheitsprüfung sind **nicht gelaufen**. Der Merge ist erst nach grüner CI und den beiden Reviews möglich (OP-7.N25-CI, OP-7.N25-01).

Am Quelltext des Kerns in den Zweigen MOODLE_501_STABLE und MOODLE_503_STABLE gelesen, nicht ausgeführt:

- public/admin/tool/customlang/locallib.php: `checkout()` liest das lokale Sprachpaket in die Arbeitskopie ein, `checkin()` löscht das lokale Sprachpaket der Sprache und schreibt es aus der Arbeitskopie neu, `dump_strings()` legt das Dateiformat fest. Das Plugin schreibt dasselbe Format und führt vorhandene Zeilen der Arbeitskopie mit. Unterschied der Zweige nur in der Fortschrittsanzeige.
- public/admin/tool/customlang/db/install.xml (in beiden Zweigen gleich): Tabellen `tool_customlang` und `tool_customlang_components`.
- public/lib/classes/string_manager_standard.php (5.1): Dateinamen im lokalen Sprachpaket (`moodle.php` für den Kern, Name des Subsystems, Name der Aktivität, sonst Typ und Name) und Reihenfolge beim Laden.
- public/lang/en/moodle.php: die acht Zeichenketten des Satzes „Corporate“ gibt es in 5.1 und 5.3; public/lang/en/enrol.php und error.php: die in Tests und Fehlermeldung genutzten Zeichenketten.
- public/admin/settings/top.php und language.php: Kategorie `language` der Website-Administration.

Nicht am Quelltext gelesen und damit Annahmen: Zweig MOODLE_502_STABLE insgesamt; das Zurücksetzen von Datenverzeichnis und Caches des String-Managers zwischen PHPUnit-Tests und Behat-Szenarien; `get_language_dependencies()` für eine nicht installierte Sprache; die Seite `/admin/category.php` in Behat.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | PHPUnit `localpack_test`, `sets_test`, `terminology_test`, `access_test`, `lifecycle_test` (26 Testmethoden) | nicht gelaufen | keine | keine Testumgebung, OP-7.N25-CI |
| Integration | CI-Matrix: Moodle 5.1 bis 5.3 mit PostgreSQL (mit `theme_ltq` und `local_ltqconsole`) und MariaDB (mit `local_ltqconsole`) | nicht gelaufen | keine | CI startet nicht |
| End-to-End | Behat `terminology.feature` (2 Szenarien ohne JavaScript), `accessibility.feature` (1 Szenario mit JavaScript und axe) | nicht gelaufen | keine | OP-7.N25-CI |
| Performance | kein Leistungstest. Aktivieren und Entfernen lesen und schreiben je Sprache und Komponente eine Datei; die Seite durchsucht je Aufruf die Zeichenketten der Komponenten des Satzes nach den Suchwörtern (für `core` einige Tausend je Sprache); nicht gemessen | nicht gelaufen | keine | OP-7.N25-04 |
| Sicherheit | Durchsicht des eigenen Codes durch die Entwicklung (kein unabhängiges Review), siehe Abschnitt 2.1 | nur Durchsicht | keine | OP-7.N25-01 |
| Statisch | `php -l` für alle 23 PHP-Dateien; `install.xml` als XML lesbar; Sprachschlüssel Englisch und Deutsch gleich und sortiert (39); alle Schlüssel aus Vorlage und Code vorhanden; Zeilenlänge höchstens 132 Zeichen außerhalb der Sprachdateien; actionlint 1.7.12 für den Workflow | grün | 23 Dateien, 0 Fehler | lokal, PHP 8.4.28 |

### 2.1 Durchsicht Sicherheit und Datenschutz (Entwicklung, ohne Ausführung)

- Die Seite verlangt Anmeldung, das Recht der Administrationsseite (`local/ltqterms:manage`) und den Feature-Schlüssel; jede Aktion verlangt `sesskey` und läuft per POST.
- Das Plugin schreibt PHP-Dateien in das Datenverzeichnis, wie die Sprachanpassung des Kerns. Die Texte kommen ausschließlich aus dem Quelltext des Plugins (`sets.php`) und aus vorhandenen Dateien des lokalen Sprachpakets, nie aus einer Eingabe der Seite; sie werden mit `var_export()` geschrieben. Sprache, Komponente und Zeichenkette werden mit `PARAM_SAFEDIR`, `PARAM_COMPONENT` und `PARAM_STRINGID` geprüft, ungültige Namen verworfen (Tests `test_invalid_names_are_refused`, `test_invalid_identifier_is_skipped`).
- Der Name des Satzes aus der Anfrage wird gegen die Liste der Sätze geprüft.
- Ausgaben über die Vorlage mit Maskierung; nur die Knöpfe des Kerns sind fertiges HTML.
- Keine personenbezogenen Daten in der Tabelle; das Ereignis nennt Satz und Aktion.
- Offen für das Review: gleichzeitige Schreibzugriffe (zwei Administratoren, offene Arbeitskopie der Sprachanpassung), mehrere Webknoten mit OPcache.

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft. Inkremente sind Vorabversionen; die Release-Tore laufen erst für den Release-Kandidaten (Phase 7).

## 4 Befunde

Aus dem unabhängigen Review gegen den Quelltext des Kerns (Runde 2, ohne Ausführung). Es ist weiterhin kein Test gelaufen.

| Nr. | Schwere | Befund | Reparatur | Nachtest |
|---|---|---|---|---|
| QA-TM0.1.0-001 | hoch | Eindeutiger Index über `lang`, `componentname`, `stringid` (375 Zeichen, 1125 Bytes) überschreitet die Grenze des Kerns von 999 Bytes für zusammengesetzte Indizes; das Plugin ließe sich auf keiner Datenbank installieren | Index über `lang`, `componentname`, nicht eindeutig; Doppelte verhindert `apply()` durch vorheriges Entfernen | neuer Test `test_index_fits_the_limit_of_the_core`; nicht gelaufen |
| QA-TM0.1.0-002 | mittel | `aria-label` der Tabelle mit `{{#str}}` und einem Text mit Anführungszeichen ergibt fehlerhaftes HTML | `{{#cleanstr}}` im Attribut | Mustache-Lint; nicht gelaufen |
| QA-TM0.1.0-003 | mittel | `test_new_strings` ruft `get_string()` für eine im Kern veraltete Zeichenkette auf und löst eine Entwicklermeldung aus | Vergleich mit `load_component_strings()` | derselbe Test; nicht gelaufen |
| QA-TM0.1.0-004 | niedrig | Ungespeicherte Änderungen in der Arbeitskopie der Sprachanpassung des Kerns (`modified = 1`) wurden überschrieben | solche Zeilen bleiben unberührt | neuer Test `test_unsaved_edit_in_the_working_copy_stays`; nicht gelaufen |
| QA-TM0.1.0-005 | niedrig | Behat-Schritt für die Fenstergröße in einer Form, die es in 5.1 nicht gibt | `I change viewport size to` | Behat; nicht gelaufen |
| QA-TM0.1.0-006 | niedrig | `localpack::write()` lässt vorhandene lokale Zeichenketten mit ungültiger Kennung weg; mit dem heutigen Satz (nur `core`) nicht auslösbar | repariert: vorhandene Einträge bleiben erhalten, die Kennung wird maskiert geschrieben | `test_existing_string_with_invalid_identifier_is_kept`, nicht gelaufen; lokal mit Ersatzfunktionen des Kerns vor der Reparatur verloren, danach erhalten | behoben, Nachtest in der CI offen |
| QA-TM0.1.0-007 | niedrig, Verdacht | `settings.php` fragt den Feature-Schlüssel beim Aufbau des Admin-Baums ab; bei vorhandenem, aber noch nicht installiertem `local_ltqconsole` könnte das fehlschlagen | nicht repariert, im CI-Lauf zu beobachten (OP-7.N25-CI) | keiner |

## 5 Runden

- Runde 1 (2026-12-22): Entwicklung ohne Testlauf. Ausgeführt: `php -l`, XML-Prüfung, Abgleich der Sprachschlüssel, actionlint, Abgleich der genannten Kern-Schnittstellen mit dem Quelltext der Zweige 5.1 und 5.3. Nicht ausgeführt: alles Übrige (Abschnitt 2).
- Runde 2 (2026-12-22): ein unabhängiges Review gegen den Quelltext des Kerns, ohne Ausführung; sieben Befunde (1 hoch, 2 mittel, 4 niedrig), fünf repariert, zwei niedrige offen (Abschnitt 4). Nachtest nicht gelaufen. Das zweite Review steht aus.

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe: Inkrement 25, kein Release. Der Branch ist nicht gemergt. Bedingungen für den Merge: grüner CI-Lauf der sechs Einträge (OP-7.N25-CI), zwei unabhängige Reviews mit Reparatur und Nachtest (OP-7.N25-01).

### Nicht getestet

- alle PHPUnit-Tests und alle Behat-Szenarien des Plugins, auf allen Zweigen und Datenbanken
- phpcs (moodle-extra), PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, Prüfung von `install.xml` durch den Kern
- Installation, Aktualisierung und Deinstallation auf einer Site
- Deutsch mit installiertem Sprachpaket
- Aktualisierung von Moodle mit aktivem Satz (AK2) auf einer Site
- Zusammenspiel mit einer offenen Sitzung der Sprachanpassung im Browser
- mehrere Webknoten, OPcache
- die Seite mit Boost und mit `theme_ltq`, hell und dunkel, bei 1280 und 320 Pixeln; Screenshots fehlen
- Screenreader und Tastatur von Hand
- Zweig 5.2 (auch nicht am Quelltext gelesen)

### Offene Punkte

- OP-7.N25-CI: CI-Lauf für `local_ltqterms` 0.1.0.
- OP-7.N25-01: zwei unabhängige Reviews.
- OP-7.N25-02: E-Mail-Vorlagen (US-E15-005) und Export im Preset.
- OP-7.N25-03: fachliche Entscheidungen (Umfang des Satzes, Datenmodell, Weg über das lokale Sprachpaket).
- OP-7.N25-04: Nachweise von Hand.

## Nachtrag 2026-12-22: zweites Review (Funktion, Testqualität, Barrierefreiheit)

Statisch gegen den Code und den Moodle-Kern, ohne Ausführung; nicht jede Datei gelesen (Sprachdateien und Doku weitgehend ausgenommen).

- **Mittel, behoben:** Neue Zeichenketten wurden nur in `core` gesucht (US-E15-006 AK2). Jetzt auch in kursnahen Komponenten, nicht in allen Plugins. Nicht nachgetestet.
