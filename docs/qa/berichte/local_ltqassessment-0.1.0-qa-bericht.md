# QA-Bericht local_ltqassessment 0.1.0

- Release: `local_ltqassessment` 0.1.0 (Version 2026120800, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 10, Schritt 3b (Lernen und Lehren, Must), kein Release · Datum: 2026-12-02
- Umfang: `moodle/local/ltqassessment` (neu), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `local/ltqassessment`, alle mit `local/ltqconsole`, PostgreSQL zusätzlich mit `theme/ltq`), Phase 5 Dokument 07 (eigene Zeile mit Speicherorten), Phase 7, Register offener Punkte, Screenshots `design/screenshots/assessment-*.png`; Stories US-E06-003 (Rastervorlagen), US-E06-005 (Selbsttest), US-E06-008 (anonyme Prüfungsabgabe), US-E06-015 (Notenschema-Assistent); abgegrenzt R2: US-E06-006, US-E06-013
- Testumgebung: Moodle 5.3.1 (Build 20261112), PHP 8.3.6, PostgreSQL 17.12, PHPUnit 11.5.56, Behat ohne JavaScript (kein lokaler WebDriver), phpcs mit Standard moodle-extra, Abgleich der PHPDoc-Zeilen mit den Signaturen über ein Hilfsskript (der PHPDoc-Prüfer der CI ist lokal nicht verfügbar), Playwright mit Chromium und axe-core aus `lib/behat/axe` mit den Tags von `behat_accessibility`; Entwicklungs-Site mit Boost und `theme_ltq` (Nutzer-Theme), Hell und Dunkel, 1280 und 320 Pixel; Kern-Quellen der Zweige 5.1 bis 5.3 aus dem Kern-Repository
- Verantwortlich: Entwicklung (Erstlauf Runde 1), zwei unabhängige Reviews (Security, Datenschutz und Leistung mit Nachstellung in PHPUnit-Proben; Funktion, Testqualität, Barrierefreiheit und Doku mit Playwright), Entwicklung (Reparatur und Nachtest Runde 2), CI-Matrix (Runde 3, PR 12), Produktleitung (Freigabe, Risikoakzeptanz)

## 1 Zusammenfassung

Freigabe: Merge erfolgt (PR 12, CI-Lauf grün, OP-7.A01 erledigt); Inkrement, kein Release; Alpha erst nach Risikoakzeptanz OP-7.A02 und erledigtem OP-7.F04 (wie bei `local_ltqplatform`, OP-7.L03) · Runde 3 (CI): ohne neuen Befund, 67 von 67 CI-Prüfungen grün im ersten Lauf in PR 12 (Commit 9439b24) · Offene Befunde: kritisch 0, hoch 0, mittel 1 (QA-A0.1.0-005, Abweichung von US-E06-005 AK1, Risikoakzeptanz ausstehend), niedrig 0 · Runde 1: 16 Befunde zu diesem Plugin aus zwei Reviews (Security 6, Funktion 8 und 2 gemeinsame), nach Zusammenführen der Duplikate (S-005 mit F-006) 15 (1 hoch, 4 mittel, 10 niedrig) · Runde 2: 14 behoben, 1 mit dokumentierter AK-Abweichung offen

Die wichtigsten Reparaturen:

- **Gewicht 0 bleibt beim Anwenden eines Schemas (QA-A0.1.0-003, hoch).** `applier::apply()` setzte bei allen Positionen die Gewichtsüberschreibung zurück; ein Selbsttest zählte danach wieder (Kurssumme 50 wurde 60 von 110). Positionen mit Gewicht 0 sind jetzt im Bewertungsbuch-Modell als ausgeschlossen markiert, behalten in ihrer neuen Kategorie das Gewicht 0 (Natürlich: Überschreibung 0; gewichteter Mittelwert: Gewicht 0), zählen weder für die Punkte einer Kategorie noch in der Vorschau und tragen in Schritt 2 den Zusatz „Gewicht 0, zählt nicht für die Endnote“. Regressionstest für Summe der Punkte und gewichtete Kategorien (Selbsttest in einer Kategorie und ohne Kategorie): Kurssumme bleibt 50.
- **Rechte des Kerns bei Presets (QA-A0.1.0-001, -002, mittel).** Rastervorlage und Bewertungsmethode nur mit `moodle/grade:managegradingforms`, Gewicht 0 im Bewertungsbuch nur mit `moodle/grade:manage`, wie im Kern; der Hinweis nach „Preset anwenden“ nennt, was ohne Recht nicht übernommen wird. Auch ein von Hand mitgesendetes verstecktes Feld setzt ohne Recht nichts.
- **Rücknahme der Notenbuchstaben (QA-A0.1.0-004, mittel).** Ohne `moodle/grade:manageletters` setzt die Rücknahme Aufbau und Gewichte zurück, die Notenbuchstaben bleiben; die Bestätigung sagt das.
- **Speicherort der Rücknahme (QA-A0.1.0-008).** Der Stand liegt als Datei im Kurskontext (File API) statt in `config_plugins`, damit der Konfigurations-Cache nicht mit der Zahl der Kurse wächst; der Kern entfernt die Datei mit dem Kurs und mit dem Plugin.

Kennzahlen Runde 1 zu Runde 2: PHPUnit `local_ltqassessment` 32 zu 38 Tests (251 zu 314 Assertions); Regression aller Plugins der Suite grün (Abschnitt 2.3). Behat ohne JavaScript beider Plugins 16 Szenarien, 308 Schritte; Dry-Run 24 Szenarien, 421 Schritte, 0 undefiniert. phpcs moodle-extra 0 Fehler, 0 Warnungen; Abgleich aller 337 Funktionen beider Plugins (354 `@param`-Zeilen) mit den Signaturen 0 Abweichungen. axe: 102 Läufe beider Plugins in Boost und `theme_ltq` Hell und Dunkel, 1280 und 320 Pixel, 0 Verstöße, kein waagerechtes Scrollen.

## 2 Ergebnisse je Testart (Q-REL-00)

Stand Runde 3. Kennzahlen der Runde 1 in Klammern; Runde 3 ist der CI-Lauf von PR 12.

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | Notenbuchstaben (auch knapp unter einer Grenze), Prüfregeln mit Kategorienamen, unverändertes Bewertungsbuch bei Fehlern, gewichtete Kategorien gegen die Berechnung des Kerns, Rechenweg, betroffene Teilnehmende, Gewicht 0 beim Anwenden, Rücknahme mit und ohne `manageletters`, Speicherort der Stände (20 Kurse, Löschen des Kurses), bestanden/nicht bestanden, Presets (Speichern, Formular, Anwenden, Rastervorlage, Gewicht 0, Rechte des Kerns), Ereignisse, Privacy, Lebenszyklus | grün | 38 Tests, 314 Assertions (32, 251) | `vendor/bin/phpunit --testsuite local_ltqassessment_testsuite` |
| Integration | Web Service `local_ltqassessment_apply_gradescheme` (Vorschau, Schreiben, Rechte, fremde Positionen, Flag), Regression aller Plugins der Suite | grün | siehe Abschnitt 2.3 | `--testsuite` je Plugin |
| End-to-End | Behat ohne JavaScript (`presets.feature`, `gradescheme.feature`); mit JavaScript nur in der CI (`accessibility.feature`); Playwright auf der Entwicklungs-Site; Deinstallation und Installation | grün (ohne JavaScript lokal, mit JavaScript in CI PR 12, Matrix 5.1 bis 5.3) | beide Plugins 16 Szenarien, 308 Schritte (16, 308); Dry-Run 24 Szenarien, 421 Schritte, 0 undefiniert | `vendor/bin/behat --tags="@local_ltqfeedback,@local_ltqassessment&&~@javascript"`, `--dry-run` |
| Statische Prüfung | phpcs moodle-extra; Abgleich `@param` mit Signatur; Sprachdateien; Suche nach Gedankenstrichen und Namen von Assistenzsystemen; `docs/tools/check_all.py` | grün | phpcs 0/0; 0 Abweichungen; 152 Schlüssel je Sprache (148), sortiert, gleich; 0 Treffer | Hilfsskripte |
| Statische Prüfung (CI) | moodle-plugin-ci in allen Einträgen der Matrix (Moodle 5.1 bis 5.3, PostgreSQL mit `theme_ltq` und `local_ltqconsole`, MariaDB mit `local_ltqconsole`), je sechs Einträge für beide Plugins | grün | 67 von 67 CI-Prüfungen grün im ersten Lauf in PR 12 (Commit 9439b24) | `.github/workflows/moodle-ci.yml` |
| Performance | Abfragen von Bewertungsbuch und Vorschau bei 5 und 30 Positionen, Presets im Formular | grün | unverändert zu Runde 1 (Leistungstest in der Suite grün); Stand zum Rückgängigmachen nicht mehr im Konfigurations-Cache | `LOCAL_LTQASSESSMENT_PERF=1` |
| Sicherheit und Barrierefreiheit | Nachstellungen des Reviews als Tests (Raster ohne `managegradingforms`, Gewicht 0 ohne `grade:manage`, Rücknahme ohne `manageletters`); `sesskey` für „Neu beginnen“; Beschriftung der Gewichte maskiert; axe | grün | axe 84 Läufe für dieses Plugin, 0 Verstöße | `design/screenshots/assessment-*.png` |

### 2.1 Playwright auf der Entwicklungs-Site (Runde 2)

Testdaten: ein Kurs mit fünf manuellen Positionen (10, 15, 50, 30, 20 Punkte) mit Noten einer lernenden Person und einem Selbsttest mit Gewicht 0; Lehrperson mit Bearbeitungsrecht. Theme über das Nutzer-Theme, Farbmodus über die Nutzerpräferenz, Kursindex und Blockleiste geschlossen, User Tours vor jedem axe-Lauf geschlossen, axe erst ohne laufende CSS-Animation. Je Theme-Variante (Boost hell, `theme_ltq` Hell und Dunkel) und Breite (1280, 320 Pixel):

| Fall | erwartet | Ergebnis |
|---|---|---|
| Schritt 1 bis 4 (Bereich und ganze Seite), Fehlerzustand „Summe 90 %“, fehlende Bestätigung | 0 Verstöße, kein waagerechtes Scrollen | 0 Verstöße, 0 Pixel |
| Schritt 2 mit Selbsttest | Zusatz „weight 0, does not count for the final grade“ | angezeigt (Screenshot `assessment-gradescheme-step2-*`) |
| Gespeichert, Bestätigung der Rücknahme mit neuem Text, nach der Rücknahme | 0 Verstöße | 0 Verstöße (Screenshot `assessment-revert-*`) |
| Abschnitt „Bewertungs-Preset“ vor und nach „Preset anwenden“ | 0 Verstöße | 0 Verstöße (Screenshot `assessment-preset-*`) |

Zusammen 14 Läufe je Variante und Breite, 84 Läufe, 0 Verstöße.

### 2.2 Deinstallation und Installation (Entwicklungs-Site)

Gemeinsam mit `local_ltqfeedback`: Deinstallation über `admin/cli/uninstall_plugins.php` ohne Fehler; danach keine Einträge in `config_plugins`, keine Dateien der Komponente, keine Flags, keine geteilten Rastervorlagen der Installation. Frische Installation über `admin/cli/upgrade.php` in 0,29 Sekunden: drei geteilte Rastervorlagen („Term paper“, „Presentation“, „Project“ in der Standardsprache der Website) und fünf Presets. Nach dem Löschen des Testkurses keine Datei der Komponente mehr (Stand zum Rückgängigmachen mit dem Kurskontext entfernt). Ausgangszustand (7 Kurse, Theme Boost, `allowuserthemes` 0) wiederhergestellt.

### 2.3 Regression

| Suite | Ergebnis |
|---|---|
| `local_ltqfeedback` | 54 Tests, 246 Assertions, grün |
| `local_ltqassessment` | 38 Tests, 314 Assertions, grün |
| `local_ltqconsole` | 81/447, grün |
| `local_ltqcontent` | 98/943, grün |
| `local_ltqplatform` | 98/511, grün |
| `tool_ltqmetrics` | 48/553 (1 übersprungen), grün |
| `tool_ltqpresets` | 93/1.002, grün |
| `theme_ltq` | 139/2.172, grün |
| `local_ltqbuilder` | 210/1.349, grün |
| `block_ltqnext` | 67/249, grün |
| `block_ltqgrading` | 37/185, grün |

Hinweis: In einem gemeinsamen Lauf aller elf Suiten in einem Prozess (963 Tests) schlug `local_ltqbuilder\form\media_form_test::test_upload_needs_the_edit_lock` mit einem Fehler im Kern (`filelib.php`, Entwurfsbereich ohne Formular-Kontext) fehl; einzeln ist die Suite grün. Die Ursache liegt in der Reihenfolge der Tests über Suiten hinweg, nicht in Inkrement 10 (keine Datei von `local_ltqbuilder` geändert); die CI führt die Suiten je Plugin getrennt aus.

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht durchlaufen, weil Inkrement und kein Release-Kandidat.

## 4 Befunde

Runde 1: Erstlauf der Entwicklung ohne eigenen Befund. Zwei unabhängige Reviews: Security, Datenschutz und Leistung (S) mit 6 Befunden (QA-A0.1.0-S-001 bis -S-006), Funktion, Testqualität, Barrierefreiheit und Doku (F) mit 8 Befunden (QA-A0.1.0-F-001 bis -F-008) und zwei gemeinsamen (QA-F0.1.0-F-001, -F-002). Zusammengeführt: S-005 und F-006 (Größe der Stände in der Konfiguration). Gemeinsame Befunde stehen in beiden Berichten (in `local_ltqfeedback` als QA-F0.1.0-006 und -007).

| ID | Herkunft | Testart | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|---|
| QA-A0.1.0-001 | S-001 | Sicherheit | mittel | `presets/form_integration.php`, US-E06-003 | Preset aktiviert die Rubrik und kopiert die Vorlage ohne `moodle/grade:managegradingforms` | behoben | Prüfung in `post_actions()`, Hinweis über `missing_capabilities()`; `presets_test::test_post_actions_need_core_capabilities` | grün |
| QA-A0.1.0-002 | S-002 | Sicherheit | mittel | `presets/form_integration.php`, US-E06-005 | Gewicht 0 im Bewertungsbuch ohne `moodle/grade:manage` | behoben | Prüfung im Kurskontext, Hinweis im Formular; derselbe Test | grün |
| QA-A0.1.0-003 | F-001 | Fachliche Richtigkeit | hoch | `gradescheme/applier.php`, US-E06-005 AK1, US-E06-015 | Anwenden eines Schemas setzt das Gewicht 0 von Selbsttests zurück, die Endnoten aller ändern sich ohne Hinweis in der Vorschau | behoben | `gradebook::has_weight_zero()`, Feld `excluded`, `applier::set_weight_zero()` beim Anwenden, `scheme::category_max()` und `preview::affected()` ohne ausgeschlossene Positionen, Zusatz in Schritt 2; `gradescheme_test::test_weight_zero_is_kept` | grün |
| QA-A0.1.0-004 | S-003 | Zugriffskontrolle | mittel | `gradescheme.php`, `applier::revert()` | Rücknahme schreibt Notenbuchstaben ohne `moodle/grade:manageletters` | behoben | `revert($courseid, $letters)`, `letters_differ()`, Hinweis `revertnoletters` in der Bestätigung; `gradescheme_test::test_revert_without_manageletters` | grün |
| QA-A0.1.0-005 | F-002 | Abnahmekriterien | mittel | US-E06-005 AK1 (Must) | Eintrag „Selbsttest“ in der Aktivitätsauswahl fehlt, umgesetzt als Preset im Testformular; Abweichung ohne Risikoakzeptanz und ohne Register | offen (dokumentiert) | Register OP-7.A02, README und Zeile von Inkrement 10 | Risikoakzeptanz ausstehend |
| QA-A0.1.0-006 | F-003 | Testqualität | niedrig | `tests/behat/gradescheme.feature` | Prüfung für Lernende in `region-main` ohne Aussagekraft | behoben | `"Set up grade scheme" "link" should not exist in the ".secondary-navigation" "css_element"` für Lernende und Flag aus | Behat grün |
| QA-A0.1.0-007 | S-004 | Datenverlust | niedrig | `applier::revert()` | Rücknahme überschreibt spätere Änderungen auf „Bewertungsbuch einrichten“ und „Notenbuchstaben“ ohne Warnung | behoben (Hinweis) | Bestätigungstext nennt das Überschreiben, README Abgrenzungen | Playwright: Text sichtbar |
| QA-A0.1.0-008 | S-005, F-006 | Leistung | niedrig | `gradescheme/snapshot.php` | Stände je Kurs in `config_plugins` werden mit jeder `get_config()` in den Konfigurations-Cache geladen und wachsen mit der Zahl der Kurse | behoben | Datei im Kurskontext (File API, Bereich `snapshot`, ohne Nutzerkennung), 07 und README angepasst; `gradescheme_test::test_snapshot_storage` (20 Kurse, keine Schlüssel in der Konfiguration, Rücknahme und Löschen des Kurses) | grün |
| QA-A0.1.0-009 | S-006 | CSRF | niedrig | `gradescheme.php` | „Neu beginnen“ per GET ohne `sesskey` | behoben | `require_sesskey()` für `action=restart` (kein Link in der Oberfläche) | phpcs, Behat grün |
| QA-A0.1.0-010 | F-004 | Fachliche Richtigkeit | niedrig | `gradescheme/letters.php`, `preview.php` | Buchstabe und „bestanden“ mit gerundetem Vergleich, der Kern vergleicht ungerundet | behoben | Vergleich wie `grade_format_gradevalue_letter()` (begrenzt auf 0 bis 100, ohne Rundung); `gradescheme_test::test_letter_just_below_boundary` | grün |
| QA-A0.1.0-011 | F-005 | Verständlichkeit | niedrig | `preview.php`, US-E06-015 AK2 | Rechenweg mit auf 2 Stellen gerundeten Faktoren | behoben | `format_float(..., -1)`; `gradescheme_test::test_calculation_text_factors`, Behat und README angepasst („0.4 × 92 %“) | grün |
| QA-A0.1.0-012 | F-008 | Ausgaben escapen | niedrig | `form/step_weights_form.php` | Beschriftung des Gewichts mit Kategorienamen ohne `s()` | behoben | `s(get_string('weightlabel', ...))` | phpcs, axe grün |
| QA-A0.1.0-013 | F-007 | Mehrsprachigkeit | niedrig | `letters.php`, `db/install.php` | „bestanden“/„nicht bestanden“, Namen der Presets und Rastervorlagen in der Sprache der handelnden Person | behoben | `site_language::call()` mit `force_current_language()` beim Schreiben der Buchstaben und bei der Installation | Installation: englische Namen auf englischer Website |
| QA-A0.1.0-014 | QA-F0.1.0-F-001 (gemeinsam) | Doku | niedrig | Register, Screens 04 und 06 | Geplante Abweichungen nur im README (Dialog und `aria-invalid` aus Screen 06, Link aus Screen 04, P0 zu P1) | behoben | Register OP-7.A03 und OP-7.F03, 05 und 07 angepasst (siehe QA-F0.1.0-005, -006) | entfällt |
| QA-A0.1.0-015 | QA-F0.1.0-F-002 (gemeinsam) | Doku | niedrig | Register, Berichte Inkrement 9 | Prüfung mit Screenreader von Hand aus OP-7.N01 und OP-7.G01 ohne Nachweis als erledigt markiert | behoben | Register und Block-Berichte berichtigt, Prüfung nach OP-7.F04 verschoben (auch für dieses Plugin) | entfällt |

## 5 Runden

- Runde 1 (2026-12-02): Erstlauf der Entwicklung, danach zwei unabhängige Reviews mit 15 Befunden zu diesem Plugin.
- Runde 2 (2026-12-02): Reparatur aller Befunde außer der AK-Abweichung QA-A0.1.0-005, mit Regressionstests für alle Befunde der Stufen hoch und mittel; Nachtest: PHPUnit beider Plugins und Regression, Behat ohne JavaScript, Dry-Run, phpcs, Abgleich der PHPDoc-Zeilen, axe per Playwright in drei Theme-Varianten und zwei Breiten, Screenshots, Deinstallation und frische Installation auf der Entwicklungs-Site, `docs/tools/check_all.py`, Suche nach Gedankenstrichen und Namen von Assistenzsystemen in allen neuen und geänderten Dateien (0 Treffer). Kern-APIs der Reparatur (`moodle/grade:managegradingforms`, `moodle/grade:manage`, `moodle/grade:manageletters`, `force_current_language()`, File API, `grade_category::get_default_aggregation_coefficient_values()` als Beleg für Gewicht 1 unter gewichtetem Mittelwert) in 5.1, 5.2 und 5.3 nachgesehen.
- Runde 3 (CI, 2026-12-02, PR 12): alle Prüfungen der Matrix einschließlich der JavaScript-Szenarien in `accessibility.feature` grün: 67 von 67 CI-Prüfungen im ersten Lauf in PR 12 (Commit 9439b24); ohne neuen Befund. OP-7.A01 erledigt.

## 6 Risikoakzeptanzen

QA-A0.1.0-005 (US-E06-005 AK1, Eintrag „Selbsttest“ in der Aktivitätsauswahl): Abweichung der Stufe mittel ohne Datenrisiko. Begründung: Einträge der Aktivitätsauswahl kann nur ein Aktivitätsmodul liefern; ein eigenes Modul widerspräche dem Prinzip „Preset ist eine Aktivitätsvorlage, kein neues Modul“. Ersatz: Preset „Selbsttest“ im Formular des Tests (ein Auswahlfeld und eine Schaltfläche mehr). Entscheidung der Produktleitung ausstehend (OP-7.A02), Frist: vor Freigabe der Vorabversion.

## 7 Freigabe

Keine Freigabe: Inkrement 10, kein Release. Der CI-Lauf ist grün (Runde 3: 67 von 67 CI-Prüfungen grün im ersten Lauf in PR 12, Commit 9439b24, ohne neuen Befund, OP-7.A01 erledigt), der Merge ist erfolgt (PR 12). Die Vorabversion (Alpha) ist aus QA-Sicht erst mit der Risikoakzeptanz der Produktleitung zu QA-A0.1.0-005 (OP-7.A02) und nach der Prüfung mit Screenreader (OP-7.F04) möglich, wie bei `local_ltqplatform` (OP-7.L03).

Offene Punkte:

- OP-7.A01: erledigt (CI-Lauf mit den JavaScript-Szenarien und der Matrix 5.1 bis 5.3 grün in PR 12, 67 von 67 Prüfungen im ersten Lauf, Commit 9439b24, ohne neuen Befund).
- OP-7.A02: Risikoakzeptanz Selbsttest in der Aktivitätsauswahl (QA-A0.1.0-005).
- OP-7.A03: Abweichungen von Screen 06 (Dialog, `aria-invalid`).
- OP-7.F04: Prüfung mit Screenreader von Hand (gemeinsam mit Inkrement 9 und `local_ltqfeedback`).
