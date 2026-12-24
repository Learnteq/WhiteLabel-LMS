# QA-Bericht theme_ltq 0.4.0

- Release: `theme_ltq` 0.4.0 (Version 2026122100, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503], Abhängigkeit `theme_boost`) · Art: Inkrement 21, Minor ohne Datenbankänderung, kein Release · Datum: 2026-12-09 · Stand: Runde 1 und Nachtest abgeschlossen; CI-Lauf ausstehend
- Umfang: `moodle/theme/ltq`: neues Partial `scss/ltq/_surfaces.scss` (Überarbeitung der Oberfläche nach [ADR-0030](../../adr/0030-visuelle-richtung-theme.md)), Liste der Partials in `classes/local/scss.php`, Version, README und CHANGES, neuer Test `tests/local/surfaces_styles_test.php`; Quellen: [README `theme_ltq`](../../../moodle/theme/ltq/README.md), [QA-Bericht 0.3.1](theme_ltq-0.3.1-qa-bericht.md), WCAG 2.2, axe-core 4.10; Basis: `main` 0277ed4
- Testumgebung: Moodle 5.2.6+ (MOODLE_502_STABLE), PHP 8.3, PostgreSQL 16, PHPUnit 11.5, Behat ohne JavaScript, phpcs moodle-extra, Stylelint 15 mit der Konfiguration von Moodle 5.2, Playwright mit Chromium und axe-core (WCAG 2.2 A und AA). Keine lokalen Läufe auf 5.1 und 5.3 (OP-7.Q05); diese prüft die CI.
- Verantwortlich: Entwicklung (Runde 1 mit Nachtest), CI-Matrix

## 1 Zusammenfassung

Freigabe: nein (Inkrement, kein Release). Merge-Bedingung: grüner CI-Lauf. Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 1 (QA-TH0.4.0-004, Kern). Offene Befunde aus 0.3.0 unverändert: QA-TH0.3.0-030 (Mustache-Lint T24, OP-7.W04), QA-TH0.3.0-018 (OP-7.W02).

- Runde 1: Bildschirmfotos vorher und nachher in hell und dunkel bei 1280 und 390 Pixel (Login, Dashboard, Meine Kurse, Kursseite, Bewertungen, Profil, Einstellungen, Forum, Aufgabe, Test, Textseite, Kalender, Website-Administration, Nutzerliste, Kurseinstellungen, Teilnehmende, Einstellungen des Themes), dazu Atkinson Hyperlegible mit 150 % Schriftgröße. Vier Befunde, drei behoben.
- Nachtest: PHPUnit `theme_ltq` 427 Tests, 3317 Assertions, 10 übersprungen (zweigabhängige Tests für 5.1 und 5.3); Behat ohne JavaScript 33 Szenarien, 359 Schritte; phpcs moodle-extra 0 Fehler, 0 Warnungen; Stylelint 0 Probleme; axe in hell und dunkel bei 1280 und 320 Pixel auf 11 Seiten: 0 Verstöße außer QA-TH0.4.0-004.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | `surfaces_styles_test` (Position des Partials mit und ohne Farbmodus des Kerns, Farben nur aus Tokens, `!important` nur gegen Inline-Stil und Utility-Klassen, Ersatz nur der erzeugten Kursmuster, Kontrastkorrekturen im kompilierten CSS, erzwungene Farben); übrige Tests des Themes | grün | 427 Tests, 3317 Assertions, 10 übersprungen | `--testsuite theme_ltq_testsuite` |
| Integration | Kompilierung mit Boost auf 5.2 (Theme, Tokens, Markenschicht), Atkinson und Schriftgröße 150 %, Farbmodus je Person | grün | 1 Zweig lokal | CI für 5.1 und 5.3 |
| End-to-End | Behat ohne JavaScript des Themes; Rundgang mit Playwright als Lernende und Admin | grün | 33 Szenarien, 359 Schritte; 34 Seitenansichten | lokal |
| Performance | CSS zusätzlich zu Boost (gzip -9, `get_css_content_from_scss()`) | grün | 22,6 KB, davon 2,4 KB neu; Budget 60 KB | README Budgets |
| Sicherheit | Nur SCSS ohne neue Eingaben, Einstellungen, Templates oder JavaScript; keine externen Ressourcen (`url()` nicht genutzt) | grün | keine neue Angriffsfläche | Review des Diffs |
| Barrierefreiheit | axe WCAG 2.2 A und AA, hell und dunkel, 1280 und 320 Pixel: Login, Dashboard, Meine Kurse, Kursseite, Bewertungen, Profil, Forum, Aufgabe, Test, Textseite, Kalender; horizontaler Bildlauf bei 320 Pixel | grün bis auf QA-TH0.4.0-004 | 44 Läufe, 0 Verstöße des Themes, hscroll 0 | lokal |
| Statische Prüfung | phpcs moodle-extra; Stylelint mit Konfiguration von Moodle; Gedankenstriche und verbotene Begriffe | grün | 0/0; 0 Probleme; 0 Treffer | Hilfsskripte |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht anwendbar (Inkrement, kein Release-Kandidat).

## 4 Befunde

| ID | Testart | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|
| QA-TH0.4.0-001 | Barrierefreiheit | hoch | `_surfaces.scss`, Kursindex | Dunkler Modus: aktueller Eintrag im Kursindex mit dunkler Schrift auf der dunklen Auswahlfläche, weil die Regel mit `#course-index` aus `_boost-dark.scss` die Textfarbe der früheren Primärfläche setzt; axe fand es nicht, weil keine Aktivitätsseite im Lauf war | behoben | Regel mit `#course-index` und Überschriftenfarbe; `test_contrast_fixes_compiled`; Aktivitätsseiten in den axe-Lauf aufgenommen | grün |
| QA-TH0.4.0-002 | Barrierefreiheit | mittel | `_surfaces.scss`, Editor | Dunkler Modus: Link „Build with TinyMCE“ auf der hellen Haut des Editors mit 1,69:1 (bestand schon vor 0.4.0); erster Versuch zu wenig spezifisch gegen die Linkfarbe aus `_boost-dark.scss` | behoben | Regel mit denselben Ausschlüssen wie `_boost-dark.scss`, neutral 700; `test_contrast_fixes_compiled` | grün |
| QA-TH0.4.0-003 | Statische Prüfung | niedrig | `_surfaces.scss` | Stylelint: 6 Fehler (Zeilenumbruch nach Doppelpunkt in mehrzeiligen Werten) und 12 Warnungen (Zeilenlänge der Verläufe) | behoben | Verläufe über Custom Properties je Variante, mehrzeilige Werte umgebrochen | grün |
| QA-TH0.4.0-005 | Statische Prüfung | niedrig | `_surfaces.scss`, erzwungene Farben | CI (Stylelint mit csstree des Zweigs 5.1): Systemfarbe `CanvasText` in `border` als ungültig gemeldet, lokal mit der Konfiguration von 5.2 nicht | behoben | `currentcolor`, im Modus erzwungener Farben ebenfalls die Textfarbe des Systems | CI |
| QA-TH0.4.0-004 | Barrierefreiheit | niedrig | Kern (TinyMCE in `editor_tiny`) | Profilseite: Ziehgriff der Statusleiste ohne `aria-valuenow`, Wortzähler ohne zugänglichen Namen, iframe ohne `title`; Auszeichnung des Kerns, nicht des Themes, auch mit Boost | offen, an den Kern zu melden | keiner im Theme (Clean Core) | entfällt |

## 5 Runden

- Runde 1 (2026-12-09): Erstlauf mit Bildschirmfotos, axe und Stylelint; Befunde 001 bis 004.
- Nachtest (2026-12-09): nach den Patches für 001 bis 003, alle Kennzahlen aus Abschnitt 1.
- CI-Runde (2026-12-09): Befund 005 im Job 5.1, behoben.

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe (Inkrement). Merge nach grünem CI-Lauf.

## Nachtrag 2026-12-24: Hintergrundbild der Login-Seite (0.5.0, US-E01-001, US-E15-004)

Quelle: Review zum Pull Request 68, Commit b989f59 und Gegenlesen dieses Commits gegen den Kern 5.1 und 5.3. Die Schweren sind nachträglich aus der Änderung eingestuft. PHPUnit, Behat, Lighthouse, axe und CI sind nicht gelaufen.

| ID | Schwere | Befund | Reparatur | Test | Stand |
|---|---|---|---|---|---|
| QA-TH0.5.0-001 | mittel | Die EXIF-Drehung von JPEG-Fotos wurde beim Umwandeln nicht angewendet | Bild vor dem Umwandeln aufrichten (b989f59) | `login_background_test::test_exif_orientation` | behoben, Nachtest offen |
| QA-TH0.5.0-002 | niedrig | Nach einer fehlgeschlagenen Umwandlung löste erneutes Speichern derselben Datei keinen neuen Versuch aus | Einstellung nach dem Fehlschlag leeren (b989f59) | `login_background_test::test_failed_conversion_is_retried` | behoben, Nachtest offen |
| QA-TH0.5.0-003 | niedrig | Die aufgerichtete Kopie in voller Auflösung lag im ohne Anmeldung ausgelieferten Dateibereich und blieb dort nach einem Abbruch durch fatalen Fehler liegen | eigener, nicht ausgelieferter Dateibereich, der vor jedem Lauf geleert wird | `login_background_test::test_leftover_work_file_removed` | behoben, Nachtest offen |
## Nachtrag 2026-12-24: Single Sign-on auf der Login-Seite (0.6.0, US-E01-002)

Quelle: Review des Zweigs `feature/login-sso-oben`, gegen den Kern 5.1 und 5.3 gelesen. Ausgeführt wurde nur `php -l`. PHPUnit, Behat, Lighthouse, axe und CI: nicht ausgeführt.

| ID | Schwere | Befund | Reparatur | Test | Stand |
|---|---|---|---|---|---|
| QA-TH0.6.0-001 | mittel | Jede Fehlerseite las den Parameter `id`; bei `?id[]=1` brach deshalb die Fehlerseite selbst ab | `id` erst lesen, wenn Skript und Fehlercode passen | `sso_login_test::test_outage_message_ignores_array_id` | behoben, Nachtest nicht ausgeführt |
| QA-TH0.6.0-002 | niedrig | Ab 5.3 erschien ein Anbietername wie „R&D“ in der Meldung als „R&amp;D“ (doppelt maskiert) | Name als reinen Text übergeben, die Maskierung macht `fatal_error()` des Kerns | `sso_login_test::test_outage_message` (schlägt vorher nur unter 5.3 fehl) | behoben, Nachtest nicht ausgeführt |
