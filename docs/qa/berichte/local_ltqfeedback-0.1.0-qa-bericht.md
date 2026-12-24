# QA-Bericht local_ltqfeedback 0.1.0

- Release: `local_ltqfeedback` 0.1.0 (Version 2026120800, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 10, Schritt 3b (Lernen und Lehren, Must), kein Release · Datum: 2026-12-02
- Umfang: `moodle/local/ltqfeedback` (neu), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `local/ltqfeedback`, alle mit `local/ltqconsole`, PostgreSQL zusätzlich mit `theme/ltq`), Phase 5 Dokumente 05 und 07 (Muster P1), Phase 7, Register offener Punkte, Screenshots `design/screenshots/feedback-*.png`; Stories US-E06-007 („Mein Feedback“ an einem Ort) und US-E04-011 (Moodle-App)
- Testumgebung: Moodle 5.3.1 (Build 20261112), PHP 8.3.6, PostgreSQL 17.12, PHPUnit 11.5.56, Behat ohne JavaScript (kein lokaler WebDriver), phpcs mit Standard moodle-extra, Abgleich der PHPDoc-Zeilen mit den Signaturen über ein Hilfsskript (der PHPDoc-Prüfer der CI ist lokal nicht verfügbar), Playwright mit Chromium und axe-core aus `lib/behat/axe` mit den Tags von `behat_accessibility`; Entwicklungs-Site mit Boost und `theme_ltq` (Nutzer-Theme), Hell und Dunkel, 1280 und 320 Pixel; Kern-Quellen der Zweige 5.1 bis 5.3 aus dem Kern-Repository
- Verantwortlich: Entwicklung (Erstlauf Runde 1), zwei unabhängige Reviews (Security, Datenschutz und Leistung mit Nachstellung in PHPUnit-Proben; Funktion, Testqualität, Barrierefreiheit und Doku mit Playwright), Entwicklung (Reparatur und Nachtest Runde 2), CI-Matrix (Runde 3, PR 12), Produktleitung (Freigabe, Risikoakzeptanz)

## 1 Zusammenfassung

Freigabe: Merge erfolgt (PR 12, CI-Lauf grün, OP-7.F01 erledigt); Inkrement, kein Release; Alpha erst nach Risikoakzeptanz OP-7.A02 und erledigtem OP-7.F04 · Runde 3 (CI): ohne neuen Befund, 67 von 67 CI-Prüfungen grün im ersten Lauf in PR 12 (Commit 9439b24) · Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 1 (QA-F0.1.0-004, zurückgestellt als OP-7.F02) · Runde 1: 7 Befunde zu diesem Plugin aus zwei Reviews (Security 5, davon einer gemeinsam; Funktion 2 gemeinsame), nach Zusammenführen der Duplikate 7 (1 hoch, 2 mittel, 4 niedrig) · Runde 2: 6 behoben, 1 begründet zurückgestellt

Die wichtigsten Reparaturen:

- **Verborgene Notenkategorien (QA-F0.1.0-001, hoch).** Der Kern gibt das Verbergen einer Kategorie nicht an Notenpositionen von Tests (Modul steuert die Sichtbarkeit selbst) und nicht an später hineingelegte Positionen weiter. Der Finder liest jetzt die Kategorien aller Kurse in einer Abfrage und blendet eine Note aus, sobald eine Kategorie auf ihrem Pfad verborgen ist, auch während „verborgen bis“; nach dem Datum gilt es als Zeitpunkt des Eintrags. Regressionstest mit Test und Aufgabe in einer verborgenen Kategorie, einer nachträglich hineingelegten manuellen Position, einer Unterkategorie, „verborgen bis“ in Zukunft und Vergangenheit und der Gegenprobe nach dem Einblenden.
- **Abfragen je Kurs (QA-F0.1.0-002, mittel).** Die Kontexte der Kurse kommen jetzt mit der Kursliste (`context_helper::preload_from_record()`); der Leistungstest misst wie eine neue Anfrage (Request-Caches, geladene Kontexte und Rechte geleert). Ergebnis: 10 Abfragen bei 5 Kursen, 50 bei 50 Kursen statt 104 (Messung des Reviews). Die verbleibende Abfrage je Kurs mit Noten von Aktivitäten stammt aus `get_fast_modinfo()` des Kerns (`context_helper::preload_course()`) und ist im README offen genannt; der Test prüft ein Budget von 15 Abfragen plus höchstens eine je Kurs.
- **Recht für den Nutzerbericht (QA-F0.1.0-003, mittel).** Manuelle Notenpositionen erscheinen nur mit `gradereport/user:view` im Kurs; Noten von Aktivitäten bleiben, weil die Aktivität sie selbst zeigt. Regressionstest mit verbotenem Recht.

Kennzahlen Runde 1 zu Runde 2: PHPUnit `local_ltqfeedback` 51 zu 54 Tests (229 zu 246 Assertions); Regression aller Plugins der Suite grün (Abschnitt 2). Behat ohne JavaScript beider Plugins 16 Szenarien, 308 Schritte; Dry-Run 24 Szenarien, 421 Schritte, 0 undefiniert. phpcs moodle-extra 0 Fehler, 0 Warnungen; Abgleich aller 337 Funktionen beider Plugins (354 `@param`-Zeilen) mit den Signaturen 0 Abweichungen. axe: 102 Läufe beider Plugins in Boost und `theme_ltq` Hell und Dunkel, 1280 und 320 Pixel, 0 Verstöße, kein waagerechtes Scrollen.

## 2 Ergebnisse je Testart (Q-REL-00)

Stand Runde 3. Kennzahlen der Runde 1 in Klammern; Runde 3 ist der CI-Lauf von PR 12.

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | Quellen (Bewertungsbuch, `mod_assign`), Kursregeln, Sichtbarkeit und Voraussetzungen, verborgene und gesperrte Noten, verborgene Notenkategorien, Recht für den Nutzerbericht, Bewertungsworkflow, anonyme Bewertung, Tests mit Überprüfungsoptionen, Feedback-Kommentare und -Dateien, Notenanzeige, Filter, Paginierung, Neu-Markierung, Ausgabe, App, Privacy, Lebenszyklus | grün | 54 Tests, 246 Assertions (51, 229) | `vendor/bin/phpunit --testsuite local_ltqfeedback_testsuite` |
| Integration | Web Service `local_ltqfeedback_get_my_feedback` (eigene Daten, Filter, Paginierung 50/500, fremde Kurse, Gäste, Flag), Regression aller Plugins der Suite | grün | siehe Abschnitt 2.3 | `--testsuite` je Plugin |
| End-to-End | Behat ohne JavaScript (`my_feedback.feature`); mit JavaScript nur in der CI (`accessibility.feature`); Playwright auf der Entwicklungs-Site; Deinstallation und Installation | grün (ohne JavaScript lokal, mit JavaScript in CI PR 12, Matrix 5.1 bis 5.3) | beide Plugins 16 Szenarien, 308 Schritte (16, 308); Dry-Run 24 Szenarien, 421 Schritte, 0 undefiniert | `vendor/bin/behat --tags="@local_ltqfeedback,@local_ltqassessment&&~@javascript"`, `--dry-run` |
| Statische Prüfung | phpcs moodle-extra; Abgleich `@param` mit Signatur; Sprachdateien; Suche nach Gedankenstrichen und unzulässigen Verweisen; `docs/tools/check_all.py` | grün | phpcs 0/0; 0 Abweichungen; 40 Schlüssel je Sprache, sortiert, gleich; 0 Treffer | Hilfsskripte |
| Statische Prüfung (CI) | moodle-plugin-ci in allen Einträgen der Matrix (Moodle 5.1 bis 5.3, PostgreSQL mit `theme_ltq` und `local_ltqconsole`, MariaDB mit `local_ltqconsole`), je sechs Einträge für beide Plugins | grün | 67 von 67 CI-Prüfungen grün im ersten Lauf in PR 12 (Commit 9439b24) | `.github/workflows/moodle-ci.yml` |
| Performance | Abfragen einer neuen Anfrage bei 5 und 50 Kursen (50 und 500 Bewertungen) | grün | erste Seite 10 zu 50 Abfragen (20 zu 114 ms), Ermittlung 9 zu 49; Runde 1 in einer neuen Anfrage laut Review 19 zu 104 | `LOCAL_LTQFEEDBACK_PERF=1` |
| Sicherheit und Barrierefreiheit | Nachstellungen des Reviews als Tests (verborgene Kategorie mit Test, Aufgabe und nachträglicher Position; verbotenes `gradereport/user:view`); axe; keine Namen anderer Lernender | grün | axe 18 Läufe für diese Seite (je Theme-Variante 6: Liste mit Bereich und ganzer Seite, Filter-Leerzustand, 1280 und 320 Pixel), 0 Verstöße | `design/screenshots/feedback-*.png` |

### 2.1 Playwright auf der Entwicklungs-Site (Runde 2)

Testdaten: eine lernende Person in vier Kursen mit drei Aufgaben mit Feedback-Kommentar, drei manuellen Positionen mit Feedback und fünf Positionen ohne Feedback; letzter Besuch vor zwei Tagen. Theme über das Nutzer-Theme, Farbmodus über die Nutzerpräferenz, Blockleiste und Kursindex geschlossen, User Tours vor jedem axe-Lauf geschlossen, axe erst ohne laufende CSS-Animation.

| Fall | erwartet | Ergebnis |
|---|---|---|
| Liste in Boost hell und `theme_ltq` Hell und Dunkel, 1280 und 320 Pixel (Bereich und ganze Seite) | 0 Verstöße, kein waagerechtes Scrollen | 12 Läufe, 0 Verstöße, 0 Pixel |
| Leerzustand mit Filter | 0 Verstöße | 6 Läufe, 0 Verstöße |

### 2.2 Deinstallation und Installation (Entwicklungs-Site)

Gemeinsam mit `local_ltqassessment`: Deinstallation über `admin/cli/uninstall_plugins.php` ohne Fehler; danach keine Einträge in `config_plugins`, keine Dateien der Komponente, keine Präferenzen `local_ltqfeedback%`, keine Flags der Steuerkonsole. Frische Installation über `admin/cli/upgrade.php` in 0,05 Sekunden. Testdaten danach gelöscht, Ausgangszustand (7 Kurse, Theme Boost, `allowuserthemes` 0) wiederhergestellt.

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

Runde 1: Erstlauf der Entwicklung ohne eigenen Befund. Zwei unabhängige Reviews: Security, Datenschutz und Leistung (S) mit 5 Befunden (QA-F0.1.0-S-001 bis -S-005, davon S-005 gemeinsam), Funktion, Testqualität, Barrierefreiheit und Doku (F) mit zwei gemeinsamen Befunden (QA-F0.1.0-F-001, -F-002). Zusammengeführt: S-005 und der Teil „P0 zu P1“ von F-001. Gemeinsame Befunde stehen in beiden Berichten (in `local_ltqassessment` als QA-A0.1.0-014 und -015).

| ID | Herkunft | Testart | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|---|
| QA-F0.1.0-001 | S-001 | Sicherheit/Datenschutz | hoch | `classes/local/finder.php`, US-E06-007 AK3 | Noten in verborgenen Notenkategorien erscheinen, weil der Kern das Verbergen nicht an Tests, Aufgaben mit eigener Sichtbarkeitssteuerung und später hineingelegte Positionen weitergibt | behoben | `load_categories()` (eine Abfrage), `category_hidden()` über den Pfad, Zeit „verborgen bis“ als Sortierzeit; `finder_test::test_hidden_categories`, `test_category_hidden` | grün |
| QA-F0.1.0-002 | S-002 | Leistung | mittel | `finder.php`, `tests/performance_test.php` | Gemeldete 9 Abfragen galten nur für einen zweiten Aufruf; in einer neuen Anfrage 104 Abfragen bei 50 Kursen (Kontext je Kurs, Kontexte des Kurses in `get_fast_modinfo()`) | behoben (Rest des Kerns dokumentiert) | `context_helper::preload_from_record()` in `get_courses()`; Leistungstest als neue Anfrage mit Budget 15 plus eine Abfrage je Kurs; README und CHANGES berichtigt | grün: 10 zu 50 Abfragen |
| QA-F0.1.0-003 | S-003 | Zugriffskontrolle | mittel | `finder.php` | Manuelle Positionen ohne `gradereport/user:view` sichtbar, Link führt auf eine verbotene Seite | behoben | Recht je Kurs ohne zusätzliche Abfrage, manuelle Positionen ohne Recht ausgeschlossen; `finder_test::test_user_report_capability` | grün |
| QA-F0.1.0-004 | S-004 | Ausgabe | niedrig | `classes/local/listing.php` | `format_text()` im Systemkontext: Filter von Kurs und Aktivität wirken nicht wie dort (Purifier aktiv, kein XSS) | zurückgestellt (OP-7.F02) | Begründung im README: Kontext je Eintrag braucht Abfragen je Eintrag (bis 500 je Seite im Web Service), der Kern bietet kein Vorladen der Filter über Kurse | entfällt |
| QA-F0.1.0-005 | S-005, F-001 (Teil) | Doku | niedrig | 05 Abschnitt 9.1, 07 Abschnitt 4.1 | 05 und 07 führen das Plugin als P0 ohne Speicherung, es speichert die Präferenz `local_ltqfeedback_lastseen` (P1) | behoben | 05 und 07 auf P1 mit der Präferenz und Bezug zu US-E06-007 AK2; README angepasst | `check_all.py` grün |
| QA-F0.1.0-006 | F-001 (gemeinsam) | Doku | niedrig | Register, Screens 04 und 06 | Geplante Abweichungen nur im README: Link „Alle Rückmeldungen“ von der Aufgabenseite (Screen 04), Dialog und `aria-invalid` (Screen 06) | behoben | Register OP-7.F03 (Screen 04) und OP-7.A03 (Screen 06), in der Zeile von Inkrement 10 genannt | entfällt |
| QA-F0.1.0-007 | F-002 (gemeinsam) | Doku | niedrig | Register OP-7.N01, OP-7.G01; Berichte Inkrement 9 | Die Prüfung mit Screenreader von Hand gehörte zum Umfang von OP-7.N01 und OP-7.G01, beide sind nur mit dem CI-Lauf als erledigt markiert | behoben | Register und beide Block-Berichte sagen, dass die Prüfung nicht durchgeführt ist; verschoben nach OP-7.F04 (Inkremente 9 und 10) | entfällt |

## 5 Runden

- Runde 1 (2026-12-02): Erstlauf der Entwicklung, danach zwei unabhängige Reviews mit 7 Befunden zu diesem Plugin.
- Runde 2 (2026-12-02): Reparatur von QA-F0.1.0-001 bis -003, -005 bis -007 mit Regressionstests; Nachtest: PHPUnit beider Plugins und Regression, Behat ohne JavaScript, Dry-Run, phpcs, Abgleich der PHPDoc-Zeilen, axe per Playwright in drei Theme-Varianten und zwei Breiten, Screenshots, Deinstallation und frische Installation auf der Entwicklungs-Site, `docs/tools/check_all.py`, Suche nach Gedankenstrichen und unzulässigen Verweisen in allen neuen und geänderten Dateien (0 Treffer). Kern-APIs der Reparatur (`context_helper::preload_from_record()`, `get_capability_info()`, `gradereport/user:view`, `grade_categories.path`) in 5.1, 5.2 und 5.3 nachgesehen.
- Runde 3 (CI, 2026-12-02, PR 12): alle Prüfungen der Matrix einschließlich der JavaScript-Szenarien in `accessibility.feature` grün: 67 von 67 CI-Prüfungen im ersten Lauf in PR 12 (Commit 9439b24); ohne neuen Befund. OP-7.F01 erledigt.
- Runde 4 (Fehlerbehebung, 2026-12-22, PR 27): `finder_test::test_activity_visibility_and_availability` schlug seit dem 14.12.2026 auf allen sechs Einträgen der Matrix fehl (zuletzt Lauf auf `main`, Commit ed9d24e). Ursache im Test, nicht im Plugin: Die Datumsbedingung `availability_date` des Kerns vergleicht mit der echten Zeit, der Test sperrte die Aktivität aber mit dem eingefrorenen Testzeitpunkt (7.12.2026) plus einer Woche. Seit dem 14.12.2026 gilt die Aktivität deshalb als verfügbar. Reparatur: Die Bedingung nutzt `time() + WEEKSECS`. Nur Testcode, kein Produktcode, keine neue Version. Lokal ist nur die PHP-Syntax geprüft (keine lokale Moodle-Umgebung); der Nachtest ist der CI-Lauf von PR 27 und steht aus, weil der Lauf nicht startete (`startup_failure`, Ursache offen).

## 6 Risikoakzeptanzen

Keine offene Abweichung der Stufe mittel. Der zurückgestellte niedrige Befund QA-F0.1.0-004 ist als OP-7.F02 im Register.

## 7 Freigabe

Keine Freigabe: Inkrement 10, kein Release. Der CI-Lauf ist grün (Runde 3: 67 von 67 CI-Prüfungen grün im ersten Lauf in PR 12, Commit 9439b24, ohne neuen Befund, OP-7.F01 erledigt), der Merge ist erfolgt (PR 12). Die Vorabversion (Alpha) des Inkrements ist aus QA-Sicht erst nach der Risikoakzeptanz der Produktleitung zu OP-7.A02 (gemeinsames Inkrement mit `local_ltqassessment`) und nach erledigtem OP-7.F04 (Prüfung mit Screenreader) möglich; offene mittlere Abweichungen hat dieses Plugin selbst nicht.

Offene Punkte:

- OP-7.F01: erledigt (CI-Lauf mit den JavaScript-Szenarien und der Matrix 5.1 bis 5.3 grün in PR 12, 67 von 67 Prüfungen im ersten Lauf, Commit 9439b24, ohne neuen Befund).
- OP-7.F02: Filterkontext der Feedback-Texte (QA-F0.1.0-004).
- OP-7.F03: Link von der Aufgabenseite (Screen 04).
- OP-7.F04: Prüfung mit Screenreader von Hand, auch für Inkrement 9.
