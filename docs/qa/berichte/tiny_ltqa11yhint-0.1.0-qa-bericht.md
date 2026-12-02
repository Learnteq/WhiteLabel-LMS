# QA-Bericht tiny_ltqa11yhint 0.1.0

- Release: `tiny_ltqa11yhint` 0.1.0 (Version 2026121000, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 12, Schritt 3b (Must), kein Release · Datum: 2026-12-02
- Umfang: `moodle/lib/editor/tiny/plugins/ltqa11yhint` (neu, Unterplugin von `editor_tiny`), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `lib/editor/tiny/plugins/ltqa11yhint`, alle mit `local/ltqconsole`, PostgreSQL zusätzlich mit `theme/ltq`), Phase 7, Register offener Punkte; Stories US-E05-006 (AK1 durch den Kern, AK2, AK3) und US-E03-008 AK3; abgegrenzt: kursweiter Bericht (`local_ltqa11y`), Moodle-App
- Testumgebung: Moodle 5.3.1 (Build 20261112), PHP 8.3.6, PostgreSQL 17, PHPUnit 11.5; Behat nur als Dry-Run (alle Szenarien brauchen JavaScript, weil der Kern für `tiny_*`-Tags JavaScript erzwingt; kein lokaler WebDriver); phpcs moodle-extra, Abgleich der PHPDoc-Zeilen mit den Signaturen über ein Hilfsskript, Moodle-Grunt für `amd/build`, ESLint und Stylelint mit der Kern-Konfiguration; Playwright mit Chromium gegen die Entwicklungs-Site, axe-core 4.13.0 (Kern 5.3) und 4.10.3 (Kern 5.1) mit den Tags von `behat_accessibility`, Boost und `theme_ltq` hell und dunkel, 1280 und 320 Pixel; Leistungsmessung in Chromium mit CPU-Drosselung über CDP; Kern-Quellen der Zweige 5.1 bis 5.3 (TinyMCE 7.7.1, 8.2.2, 8.9.0)
- Verantwortlich: Entwicklung (Erstlauf Runde 1, Reparatur und Nachtest Runde 2), zwei unabhängige Reviews in Runde 1 (Sicherheit, Datenschutz und Leistung; Funktion, Testqualität, Barrierefreiheit und Doku), CI-Matrix (ausstehend), Produktleitung (Freigabe, Risikoakzeptanz)

## 1 Zusammenfassung

Freigabe: nein (Inkrement, kein Release). Merge-Bedingung: grüne CI der Matrix einschließlich aller Behat-Szenarien mit JavaScript (OP-7.H01). Alpha erst nach Risikoakzeptanz der Auslegung von US-E05-006 AK3 „Hinweis bleibt sichtbar“ (OP-7.H05) und nach dem Nutzertest (OP-7.H04) · Offene Befunde: kritisch 0, hoch 0, mittel 0 als Fehler (Rest aus QA-A0.1.0-002 als Abweichung zur Risikoakzeptanz), niedrig 1 teilweise behoben (QA-A0.1.0-004, Rest OP-7.H06)

- Runde 1 (Erstlauf der Entwicklung): Prüfregeln, Dialog, Statuszeile, Hinweis nach dem Speichern und „Nicht mehr anzeigen“ per Playwright nachgewiesen (12 Läufe, 0 Verstöße), PHPUnit 27 Tests; kein QA-Bericht angelegt (Befund QA-A0.1.0-003).
- Runde 1 (Reviews): 8 Befunde zu diesem Plugin und zur gemeinsamen Doku aus zwei Reviews (Sicherheit S-001, S-002; Funktion F-001 bis F-006), keine Duplikate: 3 mittel, 5 niedrig (QA-A0.1.0-001 bis -008).
- Runde 2 (Reparatur und Nachtest): 7 behoben (davon 1 mit offenem Punkt für die Risikoakzeptanz), 1 teilweise behoben mit offenem Punkt.

Kennzahlen Runde 1 zu Runde 2: PHPUnit 27 Tests, 123 Assertions (unverändert, die Reparatur betrifft nur JavaScript, Template und Doku); Behat-Dry-Run 13 zu 14 Szenarien, 159 zu 178 Schritte, 0 undefiniert; phpcs 0/0; 75 Funktionen mit 43 `@param`-Zeilen gegen die Signaturen, 1 zulässige Abweichung (`string[]` zu `array`, wie im gemergten Code); 51 Sprachschlüssel je Sprache, sortiert, gleich (`goto_label` jetzt verwendet); ESLint 0; Playwright 8 Läufe mit 24 axe-Prüfungen, 0 Verstöße.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | Plugininfo und Konfiguration an den Editor, Flag aus lädt nichts (Instanz, Kurs, Aktivität), Hinweis-Flag je Kategorie, Recht, Prüfregeln und Admin-Einstellung, Erkennung der Kernfunktionen, Hinweis nach dem Speichern (Summen, Grenzen, `sesskey`, Abbrechen, Gast, manipulierte Werte, Flag, Präferenz, Hook), Präferenz und Web-Service-Definition, Privacy Provider, Installation und Deinstallation | grün | 27 Tests, 123 Assertions | `vendor/bin/phpunit --testsuite tiny_ltqa11yhint_testsuite` |
| Integration | Regression aller Suiten einzeln | grün | `local_ltqsso` 46, `local_ltqconsole` 81, `tool_ltqpresets` 93, `theme_ltq` 287, `local_ltqtemplates` 44, `local_ltqexam` 43, `local_ltqplatform` 98 Tests | `--testsuite` je Plugin |
| End-to-End | Behat mit JavaScript nur in der CI (`check.feature` neu mit Tastenkürzel, Live-Region, Fokus nach „Zur Fundstelle“, ungültiger Prozentkodierung, Link mit `aria-hidden`-Inhalt, Verhalten nach dem Neuladen und auf den eigenen Hinweis eingeschränkten Negativprüfungen; `accessibility.feature`; `settings.feature`); lokal Dry-Run und Playwright | Dry-Run grün; CI ausstehend (OP-7.H01) | Dry-Run 14 Szenarien, 178 Schritte, 0 undefiniert; Playwright 8 Läufe | `--tags="@tiny_ltqa11yhint" --dry-run` |
| Statische Prüfung | phpcs moodle-extra; `@param` und `@return` gegen die Signaturen; `@` im Fließtext; Sprachdateien; Mustache-Beispielkontexte; ESLint; Stylelint; `amd/build` mit Moodle-Grunt; Gedankenstriche und Namen von Assistenzsystemen; `docs/tools/check_all.py` | grün | phpcs 0/0; 75 Funktionen, 43 Parameter, 1 zulässige Abweichung; 51 Schlüssel je Sprache; 0 Treffer; erneuter Build: nur `check` und `rules` geändert | Hilfsskripte, `npx grunt amd` |
| Statische Prüfung (CI) | moodle-plugin-ci in sechs Einträgen | ausstehend | Matrix geprüft: Pfad `lib/editor/tiny/plugins/ltqa11yhint`, alle mit `local/ltqconsole`, PostgreSQL mit `theme/ltq` | OP-7.H01 |
| Sicherheit und Datenschutz | keine Speicherung oder Übertragung von Inhalten oder Befunden je Person (nur die Zahl in der Sitzung), Ergebnisdialog über Mustache maskiert, Präferenz nur für das eigene Konto, Laden nur bei Flag an | grün (Review S bestätigt) | keine Befunde der Kategorie | Review, PHPUnit |
| Barrierefreiheit | axe auf Statuszeile, Ergebnisdialog und Benachrichtigung nach dem Speichern; Fokus im Dialog, Live-Region `role="status"`, Fokus im Editor nach „Zur Fundstelle“ (`id_page_ifr`), Namen der Schaltflächen „Zur Fundstelle: <Regel>“ | grün | 6 Läufe mit axe 4.13.0 (Boost hell, `theme_ltq` hell und dunkel; 1280 und 320 Pixel) und 2 mit axe 4.10.3 (Boost hell 1280, `theme_ltq` dunkel 320): 24 Prüfungen, 0 Verstöße, 0 Seitenfehler | Playwright |
| Performance | `checkContent()` aus `rules.js`, vier Inhalte, ohne und mit 4-facher CPU-Drosselung, drei Messreihen | teilweise (siehe 2.2) | höchstens 65,8 ms ohne Drosselung; mit Drosselung bei extrem langen Texten Maximum über 200 ms | Messskript, OP-7.H06 |

### 2.1 Playwright auf der Entwicklungs-Site (Runde 2)

Inhalt mit Überschriftensprung, zwei Kontrastfehlern, Bild ohne Alternativtext, Video ohne und mit Untertitelspur, Link nur mit dekorativem Bild, Tabelle ohne Kopfzellen, Bild `rabatt-50%.png`, Link nur mit `aria-hidden`-Inhalt und Link mit `svg aria-label="Home"`. Ergebnis in allen Läufen: Statuszeile „9“, Dialog über Strg+Umschalt+F9 mit Live-Region „Possible issues found: 9“, Fundstelle „Image rabatt-50%.png“ (früher Abbruch mit URIError), Link mit `aria-hidden`-Inhalt gemeldet, Link mit `svg aria-label` nicht gemeldet, Schaltflächen „Go to location: <Regel>“, nach „Zur Fundstelle“ Fokus im Editor-iframe und Markierung nicht im gespeicherten Inhalt, Speichern nach etwa 1 bis 1,6 Sekunden ohne Blockieren, Benachrichtigung auf der Zielseite und nach dem Neuladen nicht mehr (dokumentiertes Verhalten), im vollen Lauf „Nicht mehr anzeigen“ und Wiedereinschalten. Kontrollkästchen im Dialog 16 Pixel mit Beschriftung als Klickfläche (axe 4.10.3 und 4.13.0 ohne `target-size`-Verstoß, im README begründet). Screenshots: `design/screenshots/a11yhint-<theme>-<modus>-<breite>-{status,dialog}.png`. Testkonto, Testkurs, Theme und Präferenzen danach entfernt bzw. zurückgesetzt.

### 2.2 Leistung (Runde 2)

| Inhalt | Median / Maximum ohne Drosselung | Median / Maximum bei 4-facher Drosselung |
|---|---|---|
| 500 Absätze mit Links, 100 Bilder ohne Alternativtext | 2,0 / 6,0 ms | 6,7 / 23,6 ms |
| 500 Absätze mit Inline-Farbe #999 | 5,9 / 11,4 ms | 18,0 / 68,8 ms |
| Word-Einfügung: 5000 Spans mit `color` und `background` | 32,9 / 54,5 ms | 147,8 / 240,8 ms |
| verschachtelt: 2000 Absätze unter Inline-Farbe (10 000 Elemente) | 34,2 / 65,8 ms | 191,7 / 310,7 ms (vorher 269,5 / 439,2 ms) |

Die Ergebnisse der Kontrastprüfung sind vor und nach der Reparatur gleich (Vergleich mit hellem und dunklem Seitenhintergrund, Transparenz, Hintergrundbild, `font color`, `bgcolor`, großer Text).

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht anwendbar (Inkrement, kein Release-Kandidat).

## 4 Befunde

Runde 1: Erstlauf der Entwicklung ohne eigenen dokumentierten Befund. Zwei unabhängige Reviews: Sicherheit, Datenschutz und Leistung (S, Herkunft QA-A0.1.0-S-001, -S-002) und Funktion, Testqualität, Barrierefreiheit und Doku (F, Herkunft QA-A0.1.0-F-001 bis -F-006, davon F-006 zur gemeinsamen Doku). Keine Duplikate.

| ID | Herkunft | Testart | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|---|
| QA-A0.1.0-001 | S-001 | Robustheit | mittel | `amd/src/check.js`, US-E05-006 AK2 | `decodeURIComponent` ohne Fehlerbehandlung: ungültige Prozentkodierung in Bild-, Medien- oder Linkadressen (`rabatt-50%.png`) brach den Ergebnisdialog mit technischem Fehler ab | behoben | `basename()` mit `try`/`catch`, ungültige Kodierung bleibt wie geschrieben; Behat `check.feature` Szenario „Images without alternative text …“ mit `rabatt-50%.png` und Fundstelle | Playwright 8 von 8: Fundstelle „Image rabatt-50%.png“, 0 Seitenfehler; Behat in der CI |
| QA-A0.1.0-002 | F-001 | Abnahmekriterien / Doku | mittel | README, `classes/local/save_hint.php`, `classes/local/hook_callbacks.php`, US-E05-006 AK3 | Doku behauptete, die Benachrichtigung nach dem Speichern bleibe bis zum Schließen; sie erscheint einmalig. Auslegung von AK3 nicht als Abweichung geführt | behoben (Doku, Test); Auslegung als OP-7.H05 zur Risikoakzeptanz | README, PHPDoc: einmalige Benachrichtigung, danach Statuszeile im Editor; Begründung, warum keine dauerhafte Anzeige auf Zielseiten (keine gespeicherten Befunde, 07 und ADR-0007); Behat prüft nach dem Neuladen, dass der eigene Hinweis weg ist | Playwright 8 von 8: nach dem Neuladen 0 |
| QA-A0.1.0-003 | F-002 | Doku / QA-Prozess | mittel | `docs/qa/berichte/` | QA-Bericht fehlte | behoben | dieser Bericht; Phase-7-README und OP-7.H01 verlinken ihn | `check_all.py` grün |
| QA-A0.1.0-004 | S-002 | Leistung | niedrig | `amd/src/rules.js`, README | Messung nur mit flachen Absätzen; `backgroundLayers()` ging für jeden Text bis zur Wurzel, ohne Zwischenspeicher; Ziel unter 200 ms auf schwachen Geräten nicht belegt | teilweise behoben; Rest als OP-7.H06 | Stile und Hintergründe je Lauf zwischengespeichert (`backgroundLayers()` mit Cache je Element, Seitenhintergrund einmal je Lauf); Messung im README mit Word-Einfügung, verschachteltem Inhalt und 4-facher Drosselung; Ergebnisgleichheit geprüft. Offen: Maximum über 200 ms bei extrem langen Texten mit Drosselung, Messung auf echtem Gerät, gegebenenfalls Aufteilen der Prüfung | Messskript (Abschnitt 2.2) |
| QA-A0.1.0-005 | F-003 | Testqualität | niedrig | `tests/behat/check.feature`, `behat_tiny_ltqa11yhint.php` | Negativprüfung „.alert-warning should not exist“ nicht auf den eigenen Hinweis eingeschränkt; Tastenkürzel, Fokus nach „Zur Fundstelle“ und Live-Region nicht in Behat | behoben | Negativprüfungen über den Text des eigenen Hinweises im Bereich „page“; neues Szenario mit eigenen Schritten „I press the ltq a11yhint shortcut …“ (Strg+Umschalt+F9 über `behat_base::type_keys()`, weil der Kernschritt keine Funktionstasten kennt) und „the focus should be in the ltq a11yhint TinyMCE editor …“, Prüfung von `[data-region='summary']` | Dry-Run grün; Playwright bestätigt Tastenkürzel, Live-Region und Fokus; Behat in der CI |
| QA-A0.1.0-006 | F-004 | Fachliche Richtigkeit | niedrig | `amd/src/rules.js` (`linkName()`) | Inhalte mit `aria-hidden="true"` zählten als Linktext; `svg` und `role="img"` mit `aria-label` wurden nicht gewertet | behoben | `accessibleText()` überspringt `aria-hidden`, wertet `alt`, `aria-label` von `svg` und `role="img"` und `title` von `svg`; Behat mit `aria-hidden`-Link | Playwright: `aria-hidden`-Link gemeldet, `svg aria-label` nicht; Prüfskript mit 8 Fällen |
| QA-A0.1.0-007 | F-005 | Sprachstrings / Barrierefreiheit | niedrig | `templates/results.mustache`, Sprachdateien | `goto_label` unbenutzt, alle Schaltflächen gleich benannt | behoben | `aria-label` „Zur Fundstelle: <Regel>“ mit `goto_label` (beginnt mit dem sichtbaren Text, Label in Name), `aria-describedby` entfällt | Playwright: Namen je Befund, axe 0 Verstöße |
| QA-A0.1.0-008 | F-006 (gemeinsam) | Doku QA-Bericht | niedrig | `docs/qa/berichte/theme_ltq-0.1.0-qa-bericht.md`, Abschnitt 8.8 | Kernbefunde und in `theme_ltq` 0.1.3 Behobenes nicht getrennt | behoben | Aufzählung getrennt in „in `theme_ltq` mit 0.1.3 behoben“ und „nur Kern“ (OP-7.T09) | `check_all.py` grün |

## 5 Runden

- Runde 1 (2026-12-02): Erstlauf der Entwicklung (PHPUnit 27 Tests, Playwright 12 Läufe mit 0 Verstößen, frische Installation und Deinstallation), zwei unabhängige Reviews mit 8 Befunden (3 mittel, 5 niedrig).
- Runde 2 (2026-12-02): Reparatur aller mittleren Befunde mit Regressionstest (Behat in der CI, lokal per Playwright nachgestellt) bzw. Doku, niedrige Befunde behoben, einer teilweise mit offenem Punkt. Nachtest: PHPUnit beider Plugins und jede Regressions-Suite einzeln, Behat-Dry-Run, phpcs, Abgleich der PHPDoc-Zeilen, ESLint, Stylelint, `amd/build` mit Moodle-Grunt, axe per Playwright in drei Theme-Varianten, zwei Breiten und zwei axe-Versionen, Screenshots, Leistungsmessung mit Drosselung, Deinstallation und frische Installation auf der Entwicklungs-Site (Deinstallation: `config_plugins` 0, Präferenzen 0, Recht entfernt; Installation: `rules` mit allen sechs Regeln), `docs/tools/check_all.py`, Suche nach Gedankenstrichen und Namen von Assistenzsystemen (0 Treffer). Kern-APIs der Reparatur in 5.1, 5.2 und 5.3 nachgesehen: `behat_base::type_keys()` und `behat_keys` (Alias von `WebDriverKeys` mit `F9`), `execute_script()`, `evaluate_script()`, `spin()`, `get_reduced_timeout()`; Mustache-Helfer `str` mit Parameter. Ausgangszustand der Entwicklungs-Site wiederhergestellt (Theme Boost, Testkonto und Testkurs gelöscht).

## 6 Risikoakzeptanzen

Zur Risikoakzeptanz der Produktleitung vorgelegt (Abweichung der Stufe mittel, Alpha erst danach):

- OP-7.H05: US-E05-006 AK3 „ein Hinweis bleibt sichtbar“ ist ausgelegt als Statuszeile während des Schreibens und bei jedem erneuten Öffnen des Editors plus einmalige Benachrichtigung auf der Zielseite. Eine dauerhafte Anzeige auf Zielseiten bräuchte gespeicherte Befunde je Inhalt oder Person, die 07 und ADR-0007 ausschließen.

## 7 Freigabe

Keine Freigabe: Inkrement 12, kein Release, nicht committet. Merge-Bedingung ist ein grüner CI-Lauf der Matrix einschließlich aller Behat-Szenarien mit JavaScript (OP-7.H01). Die Vorabversion (Alpha) ist aus QA-Sicht erst nach der Risikoakzeptanz OP-7.H05 und nach dem Nutzertest (OP-7.H04) möglich; die Leistung auf schwachen Geräten (OP-7.H06) ist keine Freigabebedingung für Alpha.

Offene Punkte: OP-7.H01 bis OP-7.H06 im [Register offener Punkte](../../offene-punkte/README.md).
