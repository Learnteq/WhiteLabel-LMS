# QA-Bericht block_ltqgrading 0.1.0

- Release: `block_ltqgrading` 0.1.0 (Version 2026120700, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 9, Schritt 3b (Lernen und Lehren, Must), kein Release · Datum: 2026-12-02
- Umfang: `moodle/blocks/ltqgrading` (neu), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `blocks/ltqgrading`), Phase 7, Register offener Punkte, Screenshots `design/screenshots/grading-*.png`; Story US-E02-006 (Lehrenden-Dashboard mit offenen Bewertungen)
- Testumgebung: Moodle 5.3.1 (Build 20261112), PHP 8.3.6, PostgreSQL 17.12, PHPUnit 11.5.56, Behat ohne JavaScript (kein lokaler WebDriver), phpcs mit Standard moodle-extra, Abgleich der PHPDoc-Zeilen mit den Signaturen über ein Hilfsskript (der PHPDoc-Prüfer der CI ist lokal nicht verfügbar), Playwright mit Chromium und axe-core aus `lib/behat/axe` mit den Tags von `behat_accessibility`; Entwicklungs-Site mit Boost und `theme_ltq` (Nutzer-Theme), Hell und Dunkel (Farbmodus des Kerns), 1280 und 320 Pixel; Kern-Quellen der Zweige 5.1 bis 5.3 aus dem Kern-Repository
- Verantwortlich: Entwicklung (Erstlauf Runde 1), zwei unabhängige Reviews (Security, Datenschutz und Leistung mit Nachstellung in PHPUnit-Proben; Funktion, Testqualität, Barrierefreiheit und Doku mit Playwright), Entwicklung (Reparatur und Nachtest Runde 2), CI-Matrix (folgt, OP-7.G01), Produktleitung (Freigabe, Risikoakzeptanz)

## 1 Zusammenfassung

Freigabe: nein (Inkrement, kein Release; CI-Lauf und Risikoakzeptanz zu US-E02-006 AK2 ausstehend) · Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 1 (QA-G0.1.0-003, zurückgestellt als OP-7.G04) · Runde 1: 9 Befunde zu diesem Plugin aus zwei Reviews (Security 3 und ein gemeinsamer, Funktion 5 einschließlich zweier gemeinsamer mit `block_ltqnext`), nach Zusammenführen der Duplikate 8 (1 mittel, 7 niedrig); Runde 2: 6 behoben, 1 teilweise behoben mit Rest als offener Punkt, 1 begründet zurückgestellt

Die wichtigsten Reparaturen:

- **Cache folgt Rechte-, Gruppen- und Kontoänderungen (QA-G0.1.0-001, mittel).** Overrides, Rollendefinitionen, gelöschte Gruppen, Gruppierungsänderungen und geänderte Konten (Sperrung) setzen Stempel je Kurs oder leeren über der Kursebene alle Einträge; der Zustand des Feature-Flags je Kurs steht in der Signatur. Alle vier im Review nachgestellten Fälle sind Regressionstests.
- **Zählung wie im Kern (QA-G0.1.0-005, -006).** Bei Aufgaben mit Punktbewertung gilt eine Abgabe mit Feedback ohne Note wie im Kern als bewertet; Teamabgaben ohne aktiv eingeschriebenes, nicht gesperrtes Mitglied zählen nicht mehr.
- **Datenvolumen (QA-G0.1.0-002).** Die Forenquelle fasst Beiträge zuerst je Forum und Person zusammen und prüft Einschreibung, Rolle und Gruppen danach je Person statt je Beitrag. Gemessen auf PostgreSQL 17 mit 300 Teilnehmenden, 900 Abgaben und 25.000 Beiträgen: 5 Abfragen, 29 ms. Die im Review offene „siebte Abfrage“ war das Record-Set für die Kontexte, das auf PostgreSQL als drei Anweisungen zählt (Cursor); es ist durch eine Anweisung ersetzt, ohne Block-Cache sind es jetzt 5 statt 7 Abfragen.

Kennzahlen Runde 1 zu Runde 2: PHPUnit `block_ltqgrading` 33 zu 37 Tests (163 zu 185 Assertions); Regression `block_ltqnext` 67/249, `local_ltqconsole` 81/447, `local_ltqcontent` 98/943, `local_ltqplatform` 98/511, `tool_ltqmetrics` 48/549 (1 übersprungen), `tool_ltqpresets` 93/1.002, `theme_ltq` 139/2.172, `local_ltqbuilder` 210/1.349 grün. Behat ohne JavaScript 7 Szenarien, 132 Schritte; Dry-Run beider Blöcke 25 Szenarien, 373 Schritte, 0 undefiniert. phpcs moodle-extra 0 Fehler, 0 Warnungen; Abgleich aller 323 Funktionen beider Blöcke (277 `@param`-Zeilen) mit den Signaturen 0 Abweichungen. axe: 32 Läufe beider Blöcke in Boost und `theme_ltq`, Hell und Dunkel, 1280 und 320 Pixel, 0 Verstöße, kein waagerechtes Scrollen. Deinstallation (0,75 Sekunden für beide Blöcke) und Installation ohne Fehler. Sprachdateien je 25 Schlüssel, identisch und sortiert. `check_all.py` ohne Befund.

## 2 Ergebnisse je Testart (Q-REL-00)

Stand Runde 2. Kennzahlen der Runde 1 in Klammern.

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | Quellen (Aufgaben mit Punkt- und Skalenbewertung, Feedback ohne Note, weitere Versuche, Teamabgaben auch ohne aktives Mitglied, Tests, Foren), Rechte, Sichtbarkeit, Gruppen, Sortierung, Zustände, Hook, Cache (Ereignisse, Stempel, Override im Modul, gelöschte Gruppe, gesperrtes Konto, Flag je Kurs, Rollendefinition), Ausgabe, Privacy, Lebenszyklus | grün | 37 Tests, 185 Assertions (33, 163) | `vendor/bin/phpunit --testsuite block_ltqgrading_testsuite` |
| Integration | Web Service (eigene Daten, Paginierung 50/500, Gäste, Flag), `open.php`, Regression aller Plugins der Suite | grün | `block_ltqnext` 67/249, `local_ltqconsole` 81/447, `local_ltqcontent` 98/943, `local_ltqplatform` 98/511, `tool_ltqmetrics` 48/549 (1 übersprungen), `tool_ltqpresets` 93/1.002, `theme_ltq` 139/2.172, `local_ltqbuilder` 210/1.349 | `--testsuite` je Plugin |
| End-to-End | Behat ohne JavaScript: Dashboard; mit JavaScript (CI): `accessibility.feature`; Playwright auf der Entwicklungs-Site; Deinstallation und Installation | grün ohne JavaScript; mit JavaScript folgt in CI (OP-7.G01) | 7 Szenarien, 132 Schritte (7, 132); Dry-Run beider Blöcke 25 Szenarien, 373 Schritte, 0 undefiniert | `vendor/bin/behat --tags="@block_ltqgrading&&~@javascript"`, `--dry-run` |
| Statische Prüfung | phpcs moodle-extra; Abgleich `@param` mit Signatur; Sprachdateien; Suche nach Gedankenstrichen und Namen von Assistenzsystemen | grün | phpcs 0/0; 323 Funktionen, 277 `@param`, 0 Abweichungen; 25 Schlüssel je Sprache; 0 Treffer | Hilfsskripte, `docs/tools/check_all.py` |
| Performance | Abfragen bei 5 und 50 Kursen; Volumen je Aktivität | grün (PostgreSQL); MariaDB offen (OP-7.G03) | ohne Block-Cache 5 zu 5 Abfragen (22,3 zu 247,3 ms), mit Cache 1 zu 1 (Runde 1: 7 zu 7); Volumen 5 Abfragen, 29 ms (Aufgaben 6 ms, Foren 21 ms) | `BLOCK_LTQGRADING_PERF=1`, Probe (Abschnitt 2.3) |
| Sicherheit und Barrierefreiheit | Nachstellungen der Reviews als Tests (Override im Modul, gelöschte Gruppe des Tutors, gesperrte Person, Flag je Kurs); axe; Tastatur; keine Namen von Teilnehmenden | grün | axe 16 Läufe für diesen Block, 0 Verstöße; Linktext ohne Namen von Teilnehmenden | `design/screenshots/grading-*.png` |

### 2.1 Playwright auf der Entwicklungs-Site (Runde 2)

Testdaten: eine Lehrende in zwei Kursen mit vier offenen Abgaben in drei Aufgaben (zwei mit abgelaufener Frist), Block auf dem eigenen Dashboard. Theme über das Nutzer-Theme, Farbmodus über die Nutzerpräferenz des Kerns, User Tours vor jedem axe-Lauf geschlossen.

| Fall | erwartet | Ergebnis |
|---|---|---|
| Block in Boost und `theme_ltq`, Hell und Dunkel, 1280 und 320 Pixel | 0 Verstöße, kein waagerechtes Scrollen | 8 Läufe auf den Block und 8 auf die ganze Seite, 0 Verstöße, 0 Pixel |
| Linktext des ersten Eintrags | Aktivität, Zahl, Kurs, Typ, älteste Abgabe, Frist, keine Namen | „Projektskizze, 2 submissions to grade, Course Projektmanagement, Assignment, Oldest submission …, Due date passed …“ |
| `details` für weitere Einträge | mit Enter bedienbar | bei drei Einträgen nicht vorhanden (erst ab sechs); Tastatur in Behat `accessibility.feature` („Further activities open with the keyboard“, CI) |

### 2.2 Deinstallation und Installation (Entwicklungs-Site)

Gemeinsam mit `block_ltqnext`, siehe [QA-Bericht `block_ltqnext` 0.1.0](block_ltqnext-0.1.0-qa-bericht.md), Abschnitt 2.2: Deinstallation in 0,75 Sekunden ohne Fehler, Flags der Konsole, Recht, Web Service und Beobachter entfernt; Installation in 0,07 Sekunden mit beiden MUC-Definitionen; Ausgangszustand danach wiederhergestellt.

### 2.3 Volumen (PostgreSQL 17)

Probe in der Laufzeitkopie (danach entfernt): ein Kurs mit 300 Teilnehmenden, 3 Aufgaben mit je 300 Abgaben, 5 bewertete Foren mit je 5.000 Beiträgen, `ANALYZE`. `finder::build()` ohne Block-Cache: 5 Abfragen (Kurse, Kontexte, Aufgaben, Foren; Tests ohne Kandidaten), 29,0 ms, Wiederholungen 28,7 bis 32,0 ms, 2.400 offene Einträge in 8 Aktivitäten. Zählabfrage Aufgaben 6,4 ms, Foren 21,2 ms. MariaDB ist lokal nicht verfügbar (OP-7.G03).

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht durchlaufen, weil Inkrement und kein Release-Kandidat.

## 4 Befunde

Runde 1: Erstlauf der Entwicklung ohne eigenen Befund. Zwei unabhängige Reviews: Security, Datenschutz und Leistung (S) mit 3 Befunden zu diesem Plugin und einem gemeinsamen (QA-N0.1.0-S-005), Funktion, Testqualität, Barrierefreiheit und Doku (F) mit 3 Befunden zu diesem Plugin und zwei gemeinsamen. Zusammengeführt: QA-N0.1.0-S-005 und QA-G0.1.0-F-004 (Paginierung). Die gemeinsamen Befunde stehen in beiden Berichten.

Eine Gegenprobe mit zurückgenommenen Änderungen war nicht möglich, weil der Stand vor der Reparatur nicht versioniert ist (Plugin noch nicht eingecheckt). Die neuen Tests prüfen jeweils genau den in den Reviews nachgestellten Fehlerfall; der angepasste Test `finder_test::test_grades_and_further_attempts` erwartete vorher das vom Kern abweichende Verhalten (Feedback ohne Note offen) und schlug nach der Reparatur zunächst fehl.

| ID | Testart | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|
| QA-G0.1.0-001 (S-001) | Sicherheit, Datenschutz | mittel | `db/events.php`, `classes/observer.php`, `classes/local/finder.php` | Stempel und Eintrag reagierten nicht auf Overrides, Rollendefinitionen, gelöschte Gruppen, Gruppierungen, gesperrte Konten und das Flag je Kurs oder Kursbereich: Name und Zahl nicht mehr bewertbarer Aktivitäten oder fremder Gruppen blieben bis 5 Minuten sichtbar | behoben | Beobachter `access_changed` für `capability_assigned`, `capability_unassigned`, `group_deleted`, `grouping_group_assigned`, `grouping_group_unassigned` (Stempel des Kurses, über der Kursebene `store::purge()`); `user_updated` setzt die Stempel aller Kurse der Person (eine Abfrage) und löscht ihren Eintrag; Flag je Kurs in `finder::signature()`. `role_capabilities_updated` ist im Kern veraltet; Rollendefinitionen lösen `capability_assigned` im Systemkontext aus. Tests `store_test::test_rights_groups_accounts_and_feature` (Fälle a bis d), `test_role_definition_removes_all_entries`; `compat::update_user()` für 5.3 und davor | grün |
| QA-G0.1.0-002 (S-002) | Leistung | niedrig | `classes/local/source/forum.php`, `classes/local/finder.php` | Leistungstest maß nur die Kursanzahl, nicht das Datenvolumen; Forenquelle prüfte Einschreibung, Rolle und Gruppen je Beitrag; eine der 7 Abfragen nicht benannt; MariaDB nicht geprüft | teilweise behoben; Rest OP-7.G03 | Forenquelle aggregiert zuerst je Forum und Person (nur Beiträge nach der letzten Bewertung), Bedingungen danach je Person; Kontexte mit einer Anweisung statt Record-Set (auf PostgreSQL drei Anweisungen, das war die siebte Abfrage). Volumenprobe dokumentiert (Abschnitt 2.3, README). Bestehende Forentests (`test_forum_grading`, getrennte Gruppen) unverändert grün | 5 statt 7 Abfragen; 29 ms mit 25.000 Beiträgen |
| QA-G0.1.0-003 (S-003) | Clean Core | niedrig | `classes/local/sources.php`, `classes/local/compat.php` | Hook `source_registration` wird nicht über `\core\hook\manager::dispatch()` ausgelöst, sondern über `get_callbacks_for_hook()` mit eigenem Aufruf der Rückrufe | zurückgestellt (OP-7.G04) | Begründung: Die Fehlergrenze je Rückruf ist eine dokumentierte Anforderung des Blocks (eine fehlerhafte Quelle eines anderen Plugins darf die übrigen nicht verhindern); `dispatch()` bricht beim ersten Fehler ab. `local_ltqconsole` löst `feature_registration` auf demselben Weg aus und ist so in QA freigegeben; die Umstellung soll für die Suite einheitlich erfolgen. `get_callbacks_for_hook()` ist eine öffentliche Methode des Hook-Managers in 5.1 bis 5.3, gekapselt in `compat::hook_callbacks()`. README Abschnitt Abgrenzungen | entfällt |
| QA-G0.1.0-004 (F-001) | Doku | niedrig | `README.md`, `CHANGES.md` / US-E02-006 AK2 | „Ein Klick öffnet die Bewertungsansicht der ersten offenen Abgabe“ ohne Einschränkung, obwohl Foren nur die Forumsseite öffnen (2 Klicks) | behoben | README Zeile 3 und CHANGES: „bei Aufgaben und Tests; Foren öffnen die Forumsseite mit dem Bewerter des Kerns (zweiter Klick, OP-7.G02)“ | Durchsicht |
| QA-G0.1.0-005 (F-002) | Funktion | niedrig | `classes/local/source/assign.php` | `g.grade = -1` galt für alle Aufgaben; der Kern zählt eine nicht gesetzte Bewertung nur bei Skalenbewertung als offen. Bei Punktbewertung zählte eine Abgabe mit Feedback ohne Note als offen | behoben | Bedingung `(a.grade < 0 AND g.grade = :notset)` wie `assign::count_submissions_need_grading_with_groups()`; README Tabelle „Was als offen zählt“. Tests `finder_test::test_feedback_without_grade` (Vergleich mit dem Kern für Punkt- und Skalenbewertung), angepasst `test_grades_and_further_attempts` | grün |
| QA-G0.1.0-006 (F-003) | Funktion | niedrig | `classes/local/source/assign.php` | Teamabgaben zählten weiter, wenn alle Mitglieder ausgetragen oder gesperrt waren | behoben | Teamzweig verlangt ein Mitglied der Gruppe mit aktiver Einschreibung, nicht gesperrt und ohne Bewertungsrolle; für das Standardteam (Gruppe 0) eine solche Person ohne Gruppe im Kurs. Test `finder_test::test_team_without_active_members` | grün |
| QA-G0.1.0-007 (F-004, gemeinsam mit QA-N0.1.0-S-005) | Konvention | niedrig | `classes/external/get_items.php` / 07 Abschnitt 6.3, ADR-0024 | `perpage` Standard 20 und höchstens 50 statt 50 und 500 | behoben | `PERPAGE_DEFAULT` 50, `MAX_PERPAGE` 500, README. Test `get_items_test::test_invalid_parameters` (500 zulässig, 501 abgelehnt) | grün |
| QA-G0.1.0-008 (F-005, gemeinsam) | Doku | niedrig | `docs/offene-punkte/README.md` | Stand des Registers nicht fortgeschrieben; beim Forum (damals OP-7.N03) fehlte, dass es eine AK-Abweichung der Stufe mittel mit nötiger Risikoakzeptanz ist | behoben | Stand 2026-12-02; Forum als OP-7.G02 „offen (Risikoakzeptanz der Produktleitung für die Abweichung von US-E02-006 AK2 ausstehend)“; OP-7.N03 verweist darauf; Punkte je Plugin als OP-7.G01 ff. | Durchsicht |
| QA-G0.1.0-009 (CI) | Testqualität | niedrig | `tests/behat/accessibility.feature`, `tests/behat/behat_block_ltqgrading.php` | Sichtbarkeitsschritte ohne Bereich trafen den gleichnamigen Link der Zeitleiste des Kerns, Szenario rot in allen 6 Einträgen der Matrix | behoben | Sichtbarkeit nur im Block „To grade“; eigener Schritt prüft zusätzlich das Attribut `open` | Runde 3 (CI) |

## 5 Runden

- Runde 1 (2026-12-01): Erstlauf der Entwicklung, ohne eigenen Befund (PHPUnit 33/163, Behat 7/132, axe 0 Verstöße).
- Review (2026-12-01): zwei unabhängige Reviews mit Nachstellungen in PHPUnit-Proben und Playwright, zu diesem Plugin 9 Befunde einschließlich der gemeinsamen, zusammengeführt 8 (1 mittel, 7 niedrig).
- Runde 2 (2026-12-02): Reparatur von 6 Befunden mit Regressionstests bzw. Dokumentation, einer teilweise (Rest OP-7.G03), einer begründet zurückgestellt (OP-7.G04); vollständiger Nachtest wie bei `block_ltqnext` (PHPUnit beider Blöcke und Regression, Behat ohne JavaScript und Dry-Run, phpcs, Abgleich jeder `@param`-Zeile, axe per Playwright, Deinstallation und Installation, `check_all.py`, Suche nach Gedankenstrichen und Namen von Assistenzsystemen: 0 Treffer). Kern-APIs der Reparatur in 5.1, 5.2 und 5.3 geprüft: Ereignisse `capability_assigned`, `capability_unassigned`, `group_deleted`, `grouping_group_assigned`, `grouping_group_unassigned`, `user_updated`; `enrol_get_all_users_courses()`; `\core\user::update_user()` nur in 5.3 (`user_update_user()` dort veraltet, Feature Detection in `compat.php`, nur in Tests); Spalte `assign.grade` (negativ bei Skala). Ausgangszustand der Entwicklungs-Site danach wiederhergestellt.
- Runde 3 (CI, 2026-12-02, PR 11): Szenario „Further activities open with the keyboard“ in `accessibility.feature` in allen sechs Einträgen der Matrix rot (Commit 801bbec). Erste Annahme (Chrome wertet Inhalte geschlossener `details`-Elemente als sichtbar) mit Commit a92287b widerlegt: Nach dem Öffnen galt der Link als unsichtbar. Ursache: Die Sichtbarkeitsschritte suchten den Link „Task 6“ auf der ganzen Seite; der Block „Zeitleiste“ des Kerns auf dem Dashboard zeigt dieselbe Aufgabe (Fälligkeit morgen), Behat prüfte je nach Ladezustand dessen Link. Der Block selbst war richtig (Liste geschlossen, axe ohne Verstoß). Befund QA-G0.1.0-009 (Testqualität, niedrig): behoben, die Sichtbarkeit wird nur noch im Block „To grade“ geprüft, dazu der Schritt `the further activities of the ltq grading block are open|closed`, der das Attribut `open` liest. Dry-Run ohne undefinierten Schritt, phpcs ohne Befund. Abschluss mit dem nächsten CI-Lauf.

## 6 Risikoakzeptanzen

Kein offener mittlerer Befund aus den Reviews. Ausstehend ist die Risikoakzeptanz für die bekannte AK-Abweichung US-E02-006 AK2 bei Foren (OP-7.G02, Stufe mittel nach `qa-prozess.md`): Der Bewerter des ganzen Forums ist im Kern ein Dialog ohne eigene URL; der Eintrag öffnet die Forumsseite, die Bewertung braucht dort einen zweiten Klick. Aufgaben und Tests öffnen die Bewertungsansicht in einem Klick. Kein Datenrisiko; Frist: nächstes Minor-Release, höchstens 30 Tage, oder Upstream-Vorschlag eines Parameters der Forumsseite. Unterschrift der Produktleitung: ausstehend.

## 7 Freigabe

Keine Freigabe: Inkrement 9, kein Release. Voraussetzung für den Merge: CI-Lauf mit den JavaScript-Szenarien und der Matrix 5.1 bis 5.3 (OP-7.G01). Die Vorabversion (Alpha) ist aus QA-Sicht erst mit der Entscheidung der Produktleitung zu OP-7.G02 möglich (Risikoakzeptanz nach `qa-prozess.md`, wie bei OP-7.L03).

### Offene Punkte

- OP-7.G01: CI-Lauf `block_ltqgrading` 0.1.0 (JavaScript-Szenarien, Matrix 5.1 und 5.2, MariaDB, Screenreader von Hand).
- OP-7.G02: Forum in 1 Klick, Risikoakzeptanz für die Abweichung von US-E02-006 AK2 ausstehend (bis Runde 1 OP-7.N03).
- OP-7.G03: Volumen auf MariaDB mit EXPLAIN.
- OP-7.G04: Auslösen des Hooks `source_registration` über `dispatch()`, Entscheidung für die Suite zusammen mit `local_ltqconsole`.
