# QA-Bericht tool_ltqapidocs 0.1.0

- Release: `tool_ltqapidocs` 0.1.0 (Version 2026121200, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503], Abhängigkeit `local_ltqconsole` 2026113001) · Art: Nachtrag zu Inkrement 14 (14b), Schritt 3b (Must, Integration), kein Release · Datum: 2026-12-02 · Nachtrag: CI-Runden 1 und 2 von PR 17 (Merge, Commit b88d0b2)
- Umfang: `moodle/admin/tool/ltqapidocs` (neu), `moodle/admin/tool/ltqexport/db/services.php` (Deklaration `ltqfeature`), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `admin/tool/ltqapidocs`, alle mit `local/ltqconsole`, PostgreSQL zusätzlich mit `theme/ltq`; der Eintrag MOODLE_503_STABLE mit PostgreSQL installiert alle Plugins der Suite mit Web Services), Phase 7, Register offener Punkte; Story US-E17-011
- Testumgebung: Moodle 5.3.1 (Build 20261112), PHP 8.3.6, PostgreSQL 17, PHPUnit 11.5, Behat ohne JavaScript (kein lokaler WebDriver), phpcs moodle-extra, Abgleich der PHPDoc-Zeilen mit den Signaturen über ein Hilfsskript, Stylelint mit der Kern-Konfiguration, Playwright mit Chromium und axe-core 4.13.0 (Kern 5.3) und 4.10.3 (Kern 5.1) mit den Tags aus `behat_accessibility`, Entwicklungs-Site auf `localhost:8053` mit allen Plugins der Suite
- Verantwortlich: Entwicklung (Runde 1, Reparatur und Nachtest Runde 2), zwei unabhängige Reviews (Review A: Sicherheit, Datenschutz und Leistung; Review B: Funktion, Testqualität, Barrierefreiheit und Doku), CI-Matrix (OP-7.D01, OP-7.D02), Produktleitung (Freigabe, Risikoakzeptanz)

## 1 Zusammenfassung

Freigabe: nein (Inkrement, kein Release). Merge erfolgt: PR 17, 100 von 100 CI-Prüfungen grün nach 2 CI-Runden, Commit b88d0b2, einschließlich des Integrationslaufs (OP-7.D01 und OP-7.D02 erledigt). Alpha erst nach Risikoakzeptanz der offenen Abweichungen von Abnahmekriterien OP-7.D04 (`local_ltqexam`, AK4), OP-7.D05 (Protokoll abgelehnter Aufrufe, AK2) und OP-7.D07 (`local_ltqcontent`, AK4) und nach dem Usability-Test (OP-7.D09) · Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0 (alle 6 behoben, davon 1 aus den CI-Runden)

- Runde 1 (Entwicklung): Erstlauf ohne offene Befunde; Kennzahlen laut Reviews: PHPUnit 27 Tests, 1405 Assertions; Behat ohne JavaScript 3 Szenarien, 34 Schritte; Dry-Run 6 Szenarien, 68 Schritte; `cli/openapi.php --check --json` Exit 0, 38 Funktionen, 0 undokumentiert, 23 Hinweise; `@redocly/cli` 1.34.3 gültig.
- Runde 2 (Reviews und Reparatur): 4 Befunde zu diesem Plugin (Review A 1, Review B 3) und der gemeinsame Befund zur Bereichseinschränkung in Behat (Review B, QA-X0.1.0-F-010), zusammen QA-D0.1.0-001 bis -005: 2 mittel, 3 niedrig. Alle behoben, jeweils mit Regressionstest bzw. Nachtest.
- CI-Runden 1 und 2 (PR 17, Nachtrag): 1 Befund (QA-D0.1.0-006), behoben. Runde 2 (Commit b88d0b2): 100 von 100 Prüfungen grün.

Kennzahlen Runde 2: PHPUnit `tool_ltqapidocs` 28 Tests, 1423 Assertions; Regression aller Suiten einzeln grün (Abschnitt 2.3); Behat ohne JavaScript 3 Szenarien, 34 Schritte; Dry-Run 6 Szenarien, 68 Schritte, 0 undefiniert; Feldschritte auf `region-main` eingeschränkt; phpcs 0/0; 108 Funktionen mit 95 `@param`-Zeilen gegen die Signaturen, 0 Abweichungen; Stylelint ohne Befund; `cli/openapi.php --check --json`: Exit 0, 38 Funktionen in 14 Komponenten, 0 undokumentiert, 30 Hinweise (22 Strukturbeschreibungen, 8 mehrdeutige Feature-Schlüssel); Playwright 36 axe-Läufe ohne Verstöße; 0 Gedankenstriche und 0 Namen von Assistenzsystemen; `docs/tools/check_all.py` grün.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | Struktur OpenAPI 3.1 mit auflösbaren Verweisen, Erweiterungen und ihre Quellen, mehrdeutige Feature-Schlüssel ohne Raten, Zusage von `featuredisabled` nur bei Deklaration, veraltete Funktionen, JSON Schema, Prüfung auf fehlende Beschreibungen, Determinismus, Suche, 0 undokumentierte Funktionen der installierten Suite, Kommandozeile mit `--include-custom-services`, Web Service, AK2 mit Token und eingeschränktem Dienst (eigener Dienst nicht im weitergegebenen Dokument), Seite mit Escaping, Installation, Privacy | grün | 28 Tests, 1423 Assertions | `vendor/bin/phpunit --testsuite tool_ltqapidocs_testsuite` |
| Integration | Regression aller Suiten einzeln; Katalog über alle installierten Plugins der Suite | grün | `local_ltqconsole` 81, `tool_ltqpresets` 93, `local_ltqtemplates` 44, `local_ltqsso` 46, `local_ltqa11y` 47, `local_ltqplatform` 98 Tests; 38 Funktionen, 0 undokumentiert | `--testsuite` je Plugin; `cli/openapi.php --check --json` |
| End-to-End | Behat ohne JavaScript (`apidocs.feature`): Navigation, Suche, leere Suche, Download, Feature-Schlüssel aus, Rechte; mit JavaScript nur in der CI (`accessibility.feature`, OP-7.D01) | grün | 3 Szenarien, 34 Schritte; Dry-Run 6 Szenarien, 68 Schritte, 0 undefiniert | Behat-Lauf mit `@tool_ltqapidocs&&~@javascript` |
| Sicherheit und Datenschutz | Informationspreisgabe im weitergegebenen Dokument (Review A), Rechte, `validate_context`, Feature-Schlüssel, `null_provider` | grün nach Reparatur | Download mit `x-ltq-services` = [] auf der Entwicklungs-Site (nur von der Administration angelegte Dienste vorhanden) | Abschnitt 2.1 |
| Barrierefreiheit | axe auf Übersicht, Suche und leerer Suche aus Sicht einer Managerin; 320 Pixel ohne waagerechtes Scrollen | grün | 36 Läufe, 0 Verstöße | Abschnitt 2.1 |
| Statische Prüfung | phpcs moodle-extra; `@param` und `@return` gegen die Signaturen; Sprachdateien (en und de, sortiert, gleiche Schlüssel); Mustache-Beispielkontext; Stylelint; Gedankenstriche und Namen von Assistenzsystemen | grün | phpcs 0/0; 108 Funktionen, 95 Parameter, 0 Abweichungen; 0 Treffer | Hilfsskript |
| Statische Prüfung (CI) | moodle-plugin-ci in sechs Einträgen, davon ein Integrationslauf mit allen Plugins der Suite | grün (PR 17, 100 von 100 nach 2 Runden, b88d0b2) | Matrix geprüft: Pfad `admin/tool/ltqapidocs`, alle mit `local/ltqconsole`, PostgreSQL mit `theme/ltq`, MOODLE_503_STABLE mit PostgreSQL zusätzlich mit 13 Plugins der Suite (alle mit Web Services und `tool_ltqmetrics`) | OP-7.D01, OP-7.D02 |

### 2.1 Playwright auf der Entwicklungs-Site (Runde 2)

Testkonto mit der Rolle Manager im System. Je Variante (Boost, `theme_ltq` hell, `theme_ltq` dunkel) und Breite (1280 und 320 Pixel): Übersicht, Suche nach „openapi“, leere Suche; axe 4.13.0 und 4.10.3 je Seite: 36 Läufe, 0 Verstöße, 0 Pixel waagerechtes Scrollen, keine Fehler in der Browser-Konsole. Download aus der Seite: `ltq-openapi.json`, OpenAPI 3.1.0, 38 Pfade, SHA-256 gleich der Ausgabe der Kommandozeile; `x-ltq-services` ohne Einträge (die Website hat nur von der Administration angelegte Dienste); ohne `x-ltq-feature` die vier Funktionen von `local_ltqconsole` (kein Schlüssel) und die acht Funktionen mit mehrdeutigem Schlüssel (OP-7.D08). Suche per Tastatur („export“): 2 Funktionen.

Screenshots: `design/screenshots/apidocs-*.png` (Boost, `theme_ltq` hell und dunkel, je 1280 und 320 Pixel, 6 Dateien).

### 2.2 Deinstallation und Installation (Entwicklungs-Site)

`admin/cli/uninstall_plugins.php --plugins=tool_ltqexport,tool_ltqapidocs --run`: danach 0 Einstellungen, 0 Rechte, 0 externe Funktionen der beiden Plugins. Frische Installation mit `admin/cli/upgrade.php --non-interactive`: Version 2026121200. Ausgangszustand danach wiederhergestellt (Theme Boost, Testkonto gelöscht, Caches geleert).

### 2.3 Regression

Jede Suite einzeln: `local_ltqconsole` 81 Tests, `tool_ltqpresets` 93, `local_ltqtemplates` 44, `local_ltqsso` 46, `local_ltqa11y` 47, `local_ltqplatform` 98; alle grün.

### 2.4 AK4: Verhalten bei ausgeschaltetem Feature-Schlüssel (Bestandsaufnahme)

| Komponente | Funktionen | Dokumentierter Schlüssel (`x-ltq-feature`) | Geprüfter Schlüssel und Verhalten bei „aus“ |
|---|---|---|---|
| `block_ltqgrading`, `block_ltqnext`, `local_ltqa11y`, `local_ltqfeedback`, `local_ltqsso`, `local_ltqtemplates` | 10 | Schlüssel der Komponente | derselbe Schlüssel, `featuredisabled` (einige erst nach dem Laden des Datensatzes, siehe OP-7.D07) |
| `local_ltqbuilder` | 12 | `local_ltqbuilder` | derselbe Schlüssel, `featuredisabled`; mit unbekannter Seite zuerst `invalidpage` |
| `tool_ltqexport`, `tool_ltqapidocs` | 3 | deklariert (`ltqfeature`) | derselbe Schlüssel, `featuredisabled` (Test) |
| `local_ltqconsole` | 4 | keiner | Steuerkonsole selbst, kein Schlüssel |
| `local_ltqexam` | 1 | `local_ltqexam` | `extend_session` meldet `notexammode` statt `featuredisabled` (OP-7.D04) |
| `local_ltqcontent` | 5 | `null` (Schlüssel `contentapi` und `metadata`, Hinweis `ambiguousfeature`) | `set_metadata` prüft `local_ltqcontent:metadata`; `save_fieldprofile` prüft keinen Schlüssel (OP-7.D07, OP-7.D08) |
| `local_ltqplatform` | 2 | `null` (drei Schlüssel, Hinweis) | `get_limit_status` prüft `local_ltqplatform:limits` (OP-7.D08) |
| `local_ltqassessment` | 1 | `null` (zwei Schlüssel, Hinweis) | Schlüssel nicht deklariert (OP-7.D08) |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht anwendbar (Inkrement, kein Release-Kandidat).

## 4 Befunde

| ID | Herkunft | Testart | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|---|
| QA-D0.1.0-001 | Review B (QA-D0.1.0-F-001) | Fachliche Richtigkeit (OpenAPI) | mittel | `classes/local/compat.php`, `catalogue.php`, US-E17-011 | `x-ltq-feature` nahm ohne Deklaration den ersten Schlüssel der Komponente; bei mehreren Schlüsseln falsch (`local_ltqplatform_get_limit_status`, `local_ltqcontent_set_metadata`, `save_fieldprofile`) | behoben (Deklaration in den Plugins offen, OP-7.D08) | `compat::component_features()` liefert alle Schlüssel; `component_feature()` nur bei genau einem; sonst `null` und Hinweis `ambiguousfeature` (en und de); `tool_ltqexport` deklariert `ltqfeature`; AK4-Tabelle mit dokumentiertem und geprüftem Schlüssel (Abschnitt 2.4). PHPUnit `openapi_test::test_ambiguous_feature`, `test_extensions` | PHPUnit; `cli/openapi.php --check`: 8 Hinweise `ambiguousfeature` |
| QA-D0.1.0-002 | Review B (QA-D0.1.0-F-002) | Abnahmekriterium AK1, CI | mittel | `.github/workflows/moodle-ci.yml`, README | AK1 („0 undokumentierte Funktionen“ für jedes Plugin der Suite in der CI) wurde von der CI nicht erzwungen; README behauptete einen Schritt `--check`, den es nicht gab | behoben (OP-7.D02 erledigt) | Eintrag MOODLE_503_STABLE mit PostgreSQL installiert alle Plugins der Suite mit Web Services (und `tool_ltqmetrics`) als Zusatz-Plugins; `documentation_test` prüft dort die ganze Suite (Zahl der Einträge bleibt sechs); README berichtigt; OpenAPI-Validator in der Pipeline offen | `documentation_test` lokal mit allen Plugins grün; CI-Runde 2 grün (OP-7.D02 erledigt) |
| QA-D0.1.0-003 | Review B (QA-D0.1.0-F-003) | Doku, AK4 | niedrig | `classes/local/openapi.php` | Die Beschreibung jeder Operation mit `x-ltq-feature` sagte `featuredisabled` zu, auch für Funktionen, die anders antworten | behoben | Zusage nur, wenn die Funktion ihren Schlüssel deklariert (`featuredeclared`); sonst „Feature key of the component … does not declare how it behaves“; `info.description` angepasst. PHPUnit `test_ambiguous_feature` | PHPUnit |
| QA-D0.1.0-004 | Review A (QA-D0.1.0-S-001) | Informationspreisgabe | niedrig | `classes/local/catalogue.php`, `cli`, README | Das weitergegebene Dokument nannte in `x-ltq-services` auch von der Administration angelegte und deaktivierte Dienste | behoben | Download, Web Service und Kommandozeile nennen nur aktivierte eingebaute Dienste (mit Komponente); die Seite und `--include-custom-services` zeigen alle; README Abschnitt zur Weitergabe. PHPUnit `service_restriction_test`, `openapi_command_test::test_output_and_component` | PHPUnit; Playwright: `x-ltq-services` leer |
| QA-D0.1.0-005 | Review B (QA-X0.1.0-F-010, gemeinsamer Befund) | Behat-Bereichseinschränkung | niedrig | `tests/behat/*` | Eigener Schritt prüfte den Text der ganzen Seite; Feldschritte nicht auf `region-main` eingeschränkt | behoben | Schritt sucht nur in `#region-main` bzw. `.errorbox`; Feldschritte mit `in the "region-main" "region"` | Behat ohne JavaScript und Dry-Run grün |
| QA-D0.1.0-006 | CI-Runde 1 (Commit 6dccf20) | Unit (PHPUnit) | mittel | `tests/local/openapi_test.php` (`test_extensions`), US-E17-011 | Der Test setzte ein installiertes `tool_ltqexport` voraus und schlug in 5 der 6 Einträge fehl, in denen nur `tool_ltqapidocs` mit `local_ltqconsole` (und auf PostgreSQL `theme_ltq`) installiert ist; Behat war dort 6 von 6 grün | behoben (b88d0b2) | Der Teil mit `tool_ltqexport` läuft nur, wenn das Plugin installiert ist; der Eintrag 5.3 PostgreSQL installiert alle Suite-Plugins und prüft ihn dort | CI-Runde 2: 100 von 100 grün |

## 5 Runden

- Runde 1 (2026-12-02): Erstlauf der Entwicklung (PHPUnit, Behat ohne JavaScript, Dry-Run, phpcs, PHPDoc-Abgleich, Stylelint, OpenAPI-Validator, axe per Playwright, Deinstallation und Installation), ohne offene Befunde.
- Runde 2 (2026-12-02): zwei unabhängige Reviews, zusammengeführt zu QA-D0.1.0-001 bis -005 (2 mittel, 3 niedrig), alle behoben. Nachtest vollständig: PHPUnit des Plugins (28 Tests) nach Neuaufbau der PHPUnit-Umgebung und jede Regressions-Suite einzeln, Behat ohne JavaScript und Dry-Run nach Neuaufbau der Behat-Umgebung, phpcs, PHPDoc-Abgleich, Stylelint, Kommandozeile mit `--check`, axe per Playwright in drei Theme-Varianten, zwei Breiten und zwei axe-Versionen, Deinstallation und frische Installation, `docs/tools/check_all.py`.
- CI-Runden 1 und 2 (2026-12-03, PR 17, Nachtrag): Runde 1 (Commit 6dccf20): `openapi_test::test_extensions` setzte ein installiertes `tool_ltqexport` voraus und schlug in 5 der 6 Einträge fehl (dort ist nur dieses Plugin installiert), Behat dort 6 von 6 grün (QA-D0.1.0-006); Fix: der Teil läuft nur bei installiertem `tool_ltqexport` (der Eintrag 5.3 PostgreSQL installiert alle Suite-Plugins). Runde 2 (Commit b88d0b2): 100 von 100 Prüfungen grün, einschließlich des Integrationslaufs; OP-7.D01 und OP-7.D02 erledigt.

## 6 Risikoakzeptanzen

Keine offenen Befunde der Stufe mittel. Offene Abweichungen von Abnahmekriterien zur Entscheidung der Produktleitung (Frist: vor der Alpha-Vorabversion):

- US-E17-011 AK2 („abgelehnt und protokolliert“): Der Kern lehnt Funktionen außerhalb des Dienstes ab, protokolliert die Ablehnung aber nur im Fehlerprotokoll des Servers (OP-7.D05).
- US-E17-011 AK4 („Modul deaktiviert“): `local_ltqexam_extend_session` antwortet mit `notexammode` (OP-7.D04); `local_ltqcontent_save_fieldprofile` prüft keinen Schlüssel (OP-7.D07). Korrektur in den jeweiligen Plugins oder Risikoakzeptanz.
- US-E17-011 AK1 über die ganze Suite: mit CI-Runde 2 von PR 17 nachgewiesen (OP-7.D02 erledigt); Hinweise ohne Fehlerstufe (OP-7.D03, OP-7.D08).
- US-E17-011 AK3 (Vertrag je Funktion): Signaturdateien nicht enthalten (OP-7.D06).
- Usability-Kriterien: offener Punkt für den Usability-Test (OP-7.D09).

## 7 Freigabe

Keine Freigabe: Nachtrag zu Inkrement 14, kein Release. Reviews, Reparatur und CI-Runden sind abgeschlossen; Merge erfolgt (PR 17, 100 von 100 CI-Prüfungen nach 2 CI-Runden, Commit b88d0b2, einschließlich Integrationslauf; OP-7.D01 und OP-7.D02 erledigt). Die Vorabversion (Alpha) ist aus QA-Sicht erst nach den Risikoakzeptanzen in Abschnitt 6 (OP-7.D04, OP-7.D05, OP-7.D07; im selben PR für `tool_ltqexport` OP-7.X08 und OP-7.X09) und den Nutzertests (OP-7.D09, OP-7.X07) möglich.

Offene Punkte: OP-7.D01 bis OP-7.D09 im [Register offener Punkte](../../offene-punkte/README.md).
