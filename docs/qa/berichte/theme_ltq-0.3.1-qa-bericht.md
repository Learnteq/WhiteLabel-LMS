# QA-Bericht theme_ltq 0.3.1

- Release: `theme_ltq` 0.3.1 (Version 2026122002, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503], Abhängigkeit `theme_boost`) · Art: Inkrement 20, Patch ohne Datenbankänderung, kein Release · Datum: 2026-12-08 · Stand: Review, Reparatur und Nachtest abgeschlossen, nicht committet; CI-Lauf ausstehend (OP-7.N20-CI)
- Umfang: `moodle/theme/ltq`: Regel für den Namen der gewählten Datei in der Dateiauswahl (`.filepicker-container > a`, `.filepicker-filename > a`) in `scss/ltq/_base.scss`, unterstrichen in hellem und dunklem Modus (OP-7.Z17); README und CHANGES; neuer Test `tests/local/filepicker_styles_test.php`; zusammen mit [`local_ltqteamview` 0.1.1](local_ltqteamview-0.1.1-qa-bericht.md) (Umgehung in `styles.css` entfernt), [`local_ltqcompliance` 0.1.1](local_ltqcompliance-0.1.1-qa-bericht.md) und [`local_ltqconsole` 0.1.1](local_ltqconsole-0.1.1-qa-bericht.md); Quellen: [README `theme_ltq`](../../../moodle/theme/ltq/README.md), [QA-Bericht 0.3.0](theme_ltq-0.3.0-qa-bericht.md), [QA-Bericht `local_ltqteamview` 0.1.0](local_ltqteamview-0.1.0-qa-bericht.md), `docs/offene-punkte/README.md` (OP-7.Z17), WCAG 2.2 Erfolgskriterium 1.4.1, axe-core Regel `link-in-text-block`; Basis: Kopf a64be1c
- Testumgebung: Moodle 5.2.6+ (MOODLE_502_STABLE), PHP 8.3, PostgreSQL 16, PHPUnit 11.5, Behat ohne JavaScript (kein WebDriver), phpcs moodle-extra. Keine lokalen Läufe auf 5.1 und 5.3 (OP-7.Q05); die Einträge 5.1, 5.3 und MariaDB sowie die axe-Läufe mit JavaScript prüft die CI (OP-7.N20-CI).
- Verantwortlich: Entwicklung (Runde 1, Nachtest Runde 2), zwei unabhängige Reviews (Review A und B, gemeinsam für Inkrement 20), CI-Matrix (OP-7.N20-CI)

## 1 Zusammenfassung

Freigabe: nein (Inkrement, kein Release). Merge-Bedingung: grüner CI-Lauf (OP-7.N20-CI). Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0. Offene Befunde aus 0.3.0 unverändert: QA-TH0.3.0-030 (Mustache-Lint T24, OP-7.W04), QA-TH0.3.0-018 (OP-7.W02).

- Runde 1 (Entwicklung): Regel im Partial `base`, damit sie in allen Zweigen und Farbmodi gilt; der Kern unterstreicht den Link in Boost bereits über `a:not(.btn)` mit ausreichendem Kontrast, daher bestand der Befund nur mit `theme_ltq`. Kennzahlen am Ende von Runde 1: PHPUnit 421 Tests, 3289 Assertions, 10 übersprungen.
- Runde 2 (Reviews): Review A und B haben die Regel, die Selektoren beider Quellen der Dateiauswahl (`core_renderer::render_file_picker()` und `lib/form/filepicker.js`) und das Entfernen der Umgehung in `local_ltqteamview` geprüft: keine Befunde zu diesem Plugin. Keine Reparatur nötig.
- Nachtest Runde 2 (lokal, Moodle 5.2.6+, frische Initialisierung): PHPUnit `theme_ltq` 421 Tests, 3289 Assertions, 10 übersprungen (zweigabhängige Tests für 5.1 und 5.3, wie in 0.3.0); Behat ohne JavaScript 33 Szenarien, 359 Schritte; Dry-Run 33 Szenarien, 442 Schritte, 0 undefiniert; phpcs moodle-extra 0 Fehler, 0 Warnungen.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | `filepicker_styles_test::test_rule_in_base_partial` (Partial `base` in allen Zweigen kompiliert, Regel mit beiden Selektoren und `text-decoration: underline` ohne Präfix des Farbmodus), `filepicker_styles_test::test_compiled_css` (Regel im kompilierten CSS des laufenden Zweigs, keine andere Regel entfernt die Unterstreichung in der Dateiauswahl oder im dunklen Modus); übrige Tests des Themes unverändert | grün | 421 Tests, 3289 Assertions, 10 übersprungen | `--testsuite theme_ltq_testsuite` |
| Integration | Regression `local_ltqteamview` (Umgehung entfernt) und weiterer Suiten je einzeln, siehe QA-Bericht `local_ltqconsole` 0.1.1 Abschnitt 5 | grün | `local_ltqteamview` 60 Tests | `--testsuite` je Plugin |
| End-to-End | Behat ohne JavaScript des Themes; axe-Szenarien mit JavaScript (darunter Importseite von `local_ltqteamview` in hell und dunkel) nur als Dry-Run | grün (ohne JavaScript), ausstehend (mit JavaScript) | 33 Szenarien, 359 Schritte; Dry-Run 33 Szenarien, 442 Schritte | OP-7.N20-CI |
| Barrierefreiheit | Unterstreichung des Dateinamens unabhängig von der Farbe (WCAG 2.2 Erfolgskriterium 1.4.1, axe `link-in-text-block`) | grün (Test der Regel), Nachweis mit axe in der CI | PHPUnit wie oben | OP-7.N20-CI |
| Statische Prüfung | phpcs moodle-extra einschließlich Tests; Gedankenstriche und verbotene Begriffe | grün | phpcs 0/0; 0 Treffer | Hilfsskripte |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht anwendbar (Inkrement, kein Release-Kandidat).

## 4 Befunde

Keine Befunde (QA-TH0.3.1: 0). Review A und B ohne Befund zu diesem Plugin.

## 5 Runden

- Runde 1 (2026-12-08): Entwicklung und Erstlauf, lokal auf Moodle 5.2.
- Runde 2 (2026-12-08): Reviews A und B für Inkrement 20 ohne Befund zum Theme, Nachtest lokal auf Moodle 5.2.6+ mit PostgreSQL 16.
- CI-Runde 1: ausstehend (OP-7.N20-CI), Merge-Bedingung.

## 6 Risikoakzeptanzen

Keine neuen. Die Risikoakzeptanzen und offenen Punkte aus 0.3.0 gelten weiter (OP-7.W02, OP-7.W04). Lokal nur Moodle 5.2 (OP-7.Q05); der axe-Nachweis der Dateiauswahl mit `theme_ltq` erfolgt in der CI.

## 7 Freigabe

Keine Freigabe: Inkrement 20, Review, Reparatur und Nachtest abgeschlossen, nicht committet; CI-Lauf ausstehend (OP-7.N20-CI). OP-7.Z17 gilt erst mit CI-Lauf und Merge als erledigt.

Offene Punkte: OP-7.N20-CI, OP-7.W02, OP-7.W04 im [Register offener Punkte](../../offene-punkte/README.md).

Quellen: WCAG 2.2, Erfolgskriterium 1.4.1 „Use of Color“ (https://www.w3.org/TR/WCAG22/#use-of-color); axe-core Regel `link-in-text-block` (https://dequeuniversity.com/rules/axe/4.10/link-in-text-block); Moodle Developer Docs „Themes“ (https://moodledev.io/docs/apis/plugintypes/theme).
