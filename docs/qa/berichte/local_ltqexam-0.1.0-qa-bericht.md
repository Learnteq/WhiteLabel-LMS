# QA-Bericht local_ltqexam 0.1.0

- Release: `local_ltqexam` 0.1.0 (Version 2026120900, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 11, Schritt 3b (Lernen und Lehren, Must), kein Release · Datum: 2026-12-02
- Umfang: `moodle/local/ltqexam` (neu), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `local/ltqexam`, alle mit `local/ltqconsole`, PostgreSQL zusätzlich mit `theme/ltq`), Phase 7, Register offener Punkte, Screenshots `design/screenshots/exam-*.png`; Story US-E06-016 (Prüfungsmodus mit Sitzungsschutz und sichtbarer Speicherung); abgegrenzt: Proctoring und Verhaltensdaten (ADR-0007, Vision `oekosystem.md`)
- Testumgebung: Moodle 5.3.1 (Build 20261112), PHP 8.3.6, PostgreSQL 17.12, PHPUnit 11.5.56, Behat ohne JavaScript (kein lokaler WebDriver), phpcs mit Standard moodle-extra, Abgleich der PHPDoc-Zeilen mit den Signaturen über ein Hilfsskript (der PHPDoc-Prüfer der CI ist lokal nicht verfügbar), Moodle-Grunt für `amd/build`, Playwright mit Chromium und axe-core aus `lib/behat/axe` mit den Tags von `behat_accessibility`; Entwicklungs-Site mit Boost und `theme_ltq`, Hell und Dunkel, 1280 und 320 Pixel; Kern-Quellen der Zweige 5.1 bis 5.3 aus dem Kern-Repository
- Verantwortlich: Entwicklung (Erstlauf Runde 1), zwei unabhängige Reviews (Security, Datenschutz und Leistung mit temporären Proben; Funktion, Testqualität, Barrierefreiheit und Doku mit Playwright), Entwicklung (Reparatur und Nachtest Runde 2), CI-Matrix (Runde 3, PR 13), Produktleitung (Freigabe, Risikoakzeptanz)

## 1 Zusammenfassung

Freigabe: Merge erfolgt (PR 13, CI-Lauf grün, OP-7.E01 erledigt); Inkrement, kein Release; Alpha erst nach Risikoakzeptanz der offenen mittleren Abweichung QA-E0.1.0-002 (OP-7.E02) · Runde 3 (CI): ohne neuen Befund zu diesem Plugin, 79 von 79 CI-Prüfungen grün in PR 13 nach 3 CI-Runden (Commit 1a258e8); die Befunde der CI-Runden betrafen `local_ltqtemplates` (QA-T0.1.0-013 bis -015) · Offene Befunde: kritisch 0, hoch 0, mittel 1 (QA-E0.1.0-002, Abweichung von US-E06-016 AK4, Risikoakzeptanz ausstehend), niedrig 1 (QA-E0.1.0-010, zurückgestellt) · Runde 1: 12 Befunde zu diesem Plugin aus zwei Reviews (Security 5, Funktion 6, davon einer gemeinsam mit `local_ltqtemplates`; dazu der gemeinsame Doku-Befund zu den Verweisen im README), nach Zusammenführen 12 (0 hoch, 2 mittel, 10 niedrig) · Runde 2: 10 behoben, 1 mit dokumentierter AK-Abweichung offen, 1 begründet zurückgestellt

Die wichtigsten Reparaturen:

- **Wiederholte Verlängerungen begrenzt (QA-E0.1.0-001, mittel).** Der Server fragt vor jeder Verlängerung die Restzeit der Sitzung beim Kern ab (`\core\session\manager::time_remaining()`, in 5.1 bis 5.3 vorhanden). Endet die Sitzung nicht in höchstens 7 Minuten (5 Minuten Warnzeit, 1 Minute Vorlauf, 1 Minute Toleranz), antwortet der Dienst `notneeded` ohne Berührung der Sitzung, ohne Protokoll und ohne Ereignis. Zusätzlich hält das Protokoll für beide Arten höchstens einen Eintrag je Versuch in 5 Minuten, das Ereignis `session_extended` kommt nur mit einem neuen Eintrag. Nachstellung des Angriffs auf der Entwicklungs-Site: 51 Aufrufe mit `reason=manual` ergeben 51-mal `notneeded`, 0 Protokolleinträge, 0 Ereignisse (vorher 51 und 51).
- **Warnung nur bei bald endender Sitzung (QA-E0.1.0-003) und zum richtigen Zeitpunkt (QA-E0.1.0-007).** Der Server protokolliert `warned` nur bei höchstens 6 Minuten Restzeit; der Browser zeigt die Warnung erst bei höchstens 5 Minuten Restzeit und nutzt den Vorlauf von 1 Minute nur für die automatische Verlängerung im Schutzfenster. Gemessen: Warnung nach 130 Sekunden bei einem Timeout von 420 Sekunden, Text „Your session ends in 5 minutes“.
- **Keine Aufzählung von Versuchs-IDs (QA-E0.1.0-005).** Der Versuch wird nur mit der Kennung der angemeldeten Person geladen; fremde und unbekannte Versuche erhalten dieselbe Meldung `invalidattempt` vor jeder weiteren Prüfung. Der Fehlercode `notownattempt` entfällt.
- **Schutzfenster höchstens 10 Minuten (QA-E0.1.0-004)** wie in AK2, auch für gespeicherte oder wiederhergestellte größere Werte.
- **Weniger Abfragen auf Versuchsseiten (QA-E0.1.0-006).** Statt eines zweiten `quiz_attempt` mit Fragennutzung lädt das Plugin den Versuchsdatensatz und `mod_quiz\quiz_settings` (`get_access_manager()->get_end_time()`). Gemessen: Statuskasten 6 Abfragen, Ermitteln des laufenden Versuchs 4 Abfragen gegenüber 9 für `quiz_attempt::create()`.

Kennzahlen Runde 1 zu Runde 2: PHPUnit `local_ltqexam` 39 zu 43 Tests (196 zu 365 Assertions); Regression aller 13 Suiten einzeln grün (Abschnitt 2.3). Behat ohne JavaScript beider Plugins 14 Szenarien, 226 Schritte (13, 207); Dry-Run 29 Szenarien, 403 Schritte, 0 undefiniert (28, 383). phpcs moodle-extra 0 Fehler, 0 Warnungen; Abgleich aller 354 Funktionen beider Plugins (289 `@param`-Zeilen) mit den Signaturen 0 Abweichungen. axe für dieses Plugin: 18 Läufe in Boost und `theme_ltq` Hell und Dunkel, 1280 und 320 Pixel, 0 Verstöße.

## 2 Ergebnisse je Testart (Q-REL-00)

Stand Runde 3. Kennzahlen der Runde 1 in Klammern; Runde 3 ist der CI-Lauf von PR 13.

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | Sitzungsschutz (Schutzfenster, Testschluss, Minuten, Versuche ohne Ende, Warnung, fremde Versuche, Status, Flag, Rechte und Kontext, Vorschau), Begrenzung wiederholter Verlängerungen (50 Aufrufe: 1 Berührung, 1 Eintrag, 1 Ereignis), Lücke im Protokoll bei kurzem Timeout, Warnung nur bei bald endender Sitzung, Höchstwert des Schutzfensters, Ereignis, Formular, Ausgabe-Hooks, Privacy, Aufgabe, Lebenszyklus, Leistung | grün | 43 Tests, 365 Assertions (39, 196) | `vendor/bin/phpunit --testsuite local_ltqexam_testsuite` |
| Integration | Web Service `local_ltqexam_extend_session` (eigener Versuch, Definition, ungültige Eingaben, fremde und unbekannte Versuche mit derselben Meldung, Flag), Regression aller Plugins der Suite | grün | siehe Abschnitt 2.3 | `--testsuite` je Plugin |
| End-to-End | Behat ohne JavaScript (`exam_mode.feature`, Schritte zu Schaltflächen auf `region-main` eingeschränkt); mit JavaScript nur in der CI (`accessibility.feature`, Timeout 300 Sekunden, Warnung nach dem Verlängern verborgen); Playwright auf der Entwicklungs-Site; Deinstallation und frische Installation | grün (ohne JavaScript lokal, mit JavaScript in CI PR 13, Matrix 5.1 bis 5.3) | beide Plugins 14 Szenarien, 226 Schritte (13, 207); Dry-Run 29 Szenarien, 403 Schritte, 0 undefiniert | `vendor/bin/behat --tags="@local_ltqexam&&~@javascript"`, `--dry-run` |
| Statische Prüfung | phpcs moodle-extra; Abgleich `@param` mit Signatur; fehlendes PHPDoc, `@` im Fließtext, generische Typen; Sprachdateien; Suche nach Gedankenstrichen und Namen von Assistenzsystemen; `docs/tools/check_all.py`; `amd/build` mit Moodle-Grunt (ESLint ohne Befund) | grün | phpcs 0/0; 0 Abweichungen; 52 Schlüssel je Sprache (52; `notownattempt` entfernt, `sessionactive` neu), sortiert, gleich; 0 Treffer | Hilfsskripte, `npx grunt amd` |
| Statische Prüfung (CI) | moodle-plugin-ci in sechs Einträgen (5.1 bis 5.3, PostgreSQL mit `theme/ltq` und `local/ltqconsole`, MariaDB mit `local/ltqconsole`) | grün | 79 von 79 CI-Prüfungen grün in PR 13 nach 3 CI-Runden (Commit 1a258e8); sechs Einträge, alle mit `local/ltqconsole` | `.github/workflows/moodle-ci.yml` |
| Performance | Abfragen von Statuskasten und Web Service bei 2 und 40 Versuchen und Protokolleinträgen; andere Seiten | grün | andere Seiten 0 Abfragen; Statuskasten 6, Ermitteln des Versuchs 4 gegenüber 9 für das volle Versuchsobjekt (vorher 14 zusätzliche); Web Service 10 bei warmen Caches (Review: 28 je Aufruf) | `performance_test` |
| Sicherheit und Barrierefreiheit | Nachstellung der Angriffe (51 Verlängerungen, Warnungen mit großer Restzeit, fremde und unbekannte Versuchs-IDs); Regressionstests scheitern nachweislich gegen den alten Code (Probe in der Installationskopie); axe | grün | Angriff: 51 `notneeded`, 5 Warnungen ohne Eintrag, 0 neue Einträge und Ereignisse; axe 18 Läufe, 0 Verstöße | `design/screenshots/exam-*.png` |

### 2.1 Playwright auf der Entwicklungs-Site (Runde 2)

Testdaten: ein Kurs mit einem Test mit Zeitbegrenzung (90 Minuten) und einem ohne Ende, beide im Prüfungsmodus mit Speicherintervall 15 Sekunden; eine lernende Person. Theme über die Website-Einstellung, Farbmodus über die Nutzerpräferenz, Kursindex und Blockleiste geschlossen, User Tours vor jedem axe-Lauf als erledigt markiert, axe erst nach Abschluss der Übergänge.

| Fall | erwartet | Ergebnis |
|---|---|---|
| Statuskasten auf der Versuchsseite (Bereich und ganze Seite), je Theme-Variante und Breite | 0 Verstöße | 0 Verstöße; bei 320 Pixel 4 Pixel waagerechtes Scrollen der Kernseite (`.row`, Navigation des Kerns), auch ohne Prüfungsmodus; der Kasten selbst bricht um |
| Warnung bei Timeout 300 Sekunden, Test ohne Ende | Warnung „Your session ends in 5 minutes“ sofort, 0 Verstöße; Enter auf „Extend session“ verbirgt die Warnung | wie erwartet, „Session extended until …“ (Screenshot `exam-warning-*`) |
| Zeitlogik bei Timeout 420 Sekunden, Keepalive des Kerns blockiert | Test mit Ende: keine Warnung, automatische Verlängerung bei höchstens 6 Minuten Restzeit; Test ohne Ende: Warnung bei höchstens 5 Minuten | Test mit Ende: Verlängerung nach 65 und 126 Sekunden, keine Warnung, 1 Protokolleintrag (Lücke 5 Minuten); Test ohne Ende: Warnung nach 130 Sekunden |
| Angriff: 51 Aufrufe `manual`, 5 Aufrufe `warning` bei Timeout 8 Stunden; fremde und unbekannte ID | keine Wirkung, gleiche Meldung | 51 `notneeded`, 5 `recorded` ohne Eintrag, 0 neue Einträge und Ereignisse; beide IDs `invalidattempt` |

Zusammen 18 axe-Läufe (Bereich und Seite des Statuskastens, Warnung) in Boost hell, `theme_ltq` hell und dunkel bei 1280 und 320 Pixel, 0 Verstöße.

### 2.2 Deinstallation und Installation (Entwicklungs-Site)

Gemeinsam mit `local_ltqtemplates`: Deinstallation über `admin/cli/uninstall_plugins.php` ohne Fehler; danach keine Tabellen `local_ltqexam_quiz` und `local_ltqexam_log`, keine Einträge in `config_plugins`, keine Rechte, Web Services oder geplanten Aufgaben der Komponente. Frische Installation über `admin/cli/upgrade.php` mit den Standardwerten (`retentiondays` 365). Nach dem Löschen des Testkurses entfernte die geplante Aufgabe `cleanup` die verwaisten Einstellungen und Protokolleinträge (0 und 0). Ausgangszustand wiederhergestellt: Theme Boost, `sessiontimeout` 28800, `quiz/autosaveperiod` 60, 12 Kurse, 2 Kategorien, 5 aktive Personen.

### 2.3 Regression

Jede Suite einzeln nach allen Änderungen:

| Suite | Ergebnis |
|---|---|
| `local_ltqexam` | 43 Tests, 365 Assertions, grün |
| `local_ltqtemplates` | 43/761, grün |
| `local_ltqconsole` | 81/447, grün |
| `local_ltqcontent` | 98/943, grün |
| `local_ltqplatform` | 98/511, grün |
| `tool_ltqmetrics` | 48/557 (1 übersprungen), grün |
| `tool_ltqpresets` | 93/1.002, grün |
| `theme_ltq` | 139/2.172, grün |
| `local_ltqbuilder` | 210/1.349, grün |
| `block_ltqnext` | 67/249, grün |
| `block_ltqgrading` | 37/185, grün |
| `local_ltqfeedback` | 54/246, grün |
| `local_ltqassessment` | 38/314, grün |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht durchlaufen, weil Inkrement und kein Release-Kandidat.

## 4 Befunde

Runde 1: Erstlauf der Entwicklung ohne eigenen Befund. Zwei unabhängige Reviews: Security, Datenschutz und Leistung (S) mit 5 Befunden zu diesem Plugin (QA-E0.1.0-S-001 bis -S-005; der Teil von S-004 zu `local_ltqtemplates` steht dort als QA-T0.1.0-011), Funktion, Testqualität, Barrierefreiheit und Doku (F) mit 5 Befunden (QA-E0.1.0-F-001 bis -F-005), dem gemeinsamen Befund F-006 (Schaltflächen in Behat; Teil `local_ltqtemplates` dort als QA-T0.1.0-012) und dem gemeinsamen Doku-Befund QA-T0.1.0-F-003 (Verweise auf offene Punkte im README; Hauptteil dort als QA-T0.1.0-004). Duplikate gab es für dieses Plugin nicht.

| ID | Herkunft | Testart | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|---|
| QA-E0.1.0-001 | S-001 | Missbrauchsschutz | mittel | `local/session_guard.php`, `local/log.php`, US-E06-016 AK2 | Wiederholte Verlängerungen unbegrenzt: jeder Aufruf schreibt Protokoll und Ereignis (51 Aufrufe, 51 Einträge, 28 Abfragen je Aufruf) | behoben | Restzeit der Sitzung über `compat::session_time_remaining()` (Kern `time_remaining()`), Status `notneeded`; Lücke von 5 Minuten für beide Arten im Protokoll, Ereignis nur mit neuem Eintrag; `session_guard_test::test_repeated_extensions_are_limited`, `::test_extension_log_has_a_gap` | grün; Angriff auf der Entwicklungs-Site ohne Wirkung |
| QA-E0.1.0-002 | F-001 | Abnahmekriterien | mittel | US-E06-016 AK4, 05 Abschnitt 9.3, 07 Abschnitt 4.10 | Abweichung von AK4 (Protokoll mit `userid` nach 07) und Widerspruch 05 zu 07 (Speicherbestätigungen) nur im Entwicklungsbericht, README überschrieb den Abschnitt mit „(AK4)“ | offen (dokumentiert) | README Abschnitt „Abgrenzungen und offene Punkte“, Register OP-7.E02, Zeile von Inkrement 11 | Risikoakzeptanz ausstehend |
| QA-E0.1.0-003 | S-002 | Integrität des Protokolls | niedrig | `local/session_guard.php` | `reason=warning` steuert der Client; `warned` jederzeit im laufenden Versuch | behoben | Eintrag nur bei höchstens 6 Minuten Restzeit; `session_guard_test::test_warning_needs_a_session_that_ends_soon` | grün; 5 Warnungen mit großer Restzeit ohne Eintrag |
| QA-E0.1.0-004 | S-003 | Spezifikationstreue | niedrig | `local/quiz_settings.php`, US-E06-016 AK2 | Schutzfenster bis 30 Minuten einstellbar, AK2 nennt Ende plus 10 Minuten | behoben | `EXTENSIONMINS` [5, 10], `MAX_EXTENSIONMIN`, `extension_minutes()` begrenzt auch gespeicherte und wiederhergestellte Werte; Hilfetext, README, CHANGES; `session_guard_test::test_extension_minutes_are_limited`, Formular- und Lebenszyklustests angepasst | grün |
| QA-E0.1.0-005 | S-004 (Teil `local_ltqexam`) | Informationspreisgabe | niedrig | `local/session_guard.php` | Reihenfolge der Prüfungen verrät Existenz und Kurs fremder Versuche | behoben | Laden mit `userid` der angemeldeten Person, sonst `invalidattempt` vor `validate_context`; `notownattempt` entfernt; `session_guard_test::test_foreign_attempt`, `extend_session_test::test_foreign_attempt_and_course` (gleiche Meldung) | grün; auf der Entwicklungs-Site beide `invalidattempt` |
| QA-E0.1.0-006 | S-005 | Leistung | niedrig | `local/page.php`, `local/session_guard.php`, `local/compat.php` | Zweites vollständiges `quiz_attempt` mit Fragennutzung je Seitenaufruf (14 zusätzliche Abfragen) | behoben | Versuchsdatensatz und `mod_quiz\quiz_settings::create()`, `compat::attempt_end_time($quizobj, $attempt, $now)`; `performance_test::test_queries_do_not_grow` vergleicht mit `quiz_attempt::create()` (ohne absolute Zahlen) | grün: 4 statt 9 Abfragen |
| QA-E0.1.0-007 | F-002 | Abnahmekriterien | niedrig | `amd/src/exam.js`, US-E06-016 AK2 | Warnung 6 statt 5 Minuten vor Ablauf | behoben | Warnung bei Restzeit höchstens `warnseconds`, Vorlauf nur für `extend('auto')`; Build mit Moodle-Grunt; README-Zitat an den echten Text angeglichen | Playwright: „5 minutes“, Zeitpunkt 130 Sekunden bei 420 |
| QA-E0.1.0-008 | F-003 | Doku | niedrig | `README.md` | Aussagen zur längsten Sitzungsdauer und zur Ablehnung nach Versuchsende gelten nur für Versuche mit Ende; Keepalive des Kerns nicht erwähnt | behoben | Abschnitt „Warum die Sitzungssicherheit nicht sinkt“ präzisiert (mit und ohne Ende, Keepalive im Abstand `sessiontimeout`/10) | entfällt |
| QA-E0.1.0-009 | F-004 | Doku | niedrig | `README.md`, Abschnitt für Lehrende | Pfad zu den Überschreibungen falsch; Warnungen lösen kein Ereignis aus | behoben | Schritt 3: Sekundärnavigation „Überschreibungen“ („Overrides“, „Add user override“, im Kern 5.3 geprüft); Schritt 6: Verlängerungen als Ereignis, Warnungen nur im Sitzungsprotokoll | entfällt |
| QA-E0.1.0-010 | F-005 | Testqualität | niedrig | `tests/behat/accessibility.feature` | Behat-Szenarien beweisen die Zeitlogik nicht | teilweise behoben, Rest zurückgestellt | Timeout 300 Sekunden (Warnung sofort), nach dem Verlängern „should not see "Your session ends in"“; Zeitpunkt der Warnung, automatische Verlängerung und gestopptes Keepalive mit Playwright nachgewiesen (Abschnitt 2.1). Zurückgestellt: eigene Behat-Szenarien mit mehreren Minuten Wartezeit; Begründung: Laufzeit der CI, die Logik ist im Browser gemessen und serverseitig durch PHPUnit abgedeckt | Dry-Run grün |
| QA-E0.1.0-011 | F-006 (gemeinsam, Teil `local_ltqexam`) | Testqualität | niedrig | `tests/behat/exam_mode.feature` | „I press "Finish attempt ..."“ und „I press "Save and return to course"“ ohne Bereich; „Finish attempt ...“ steht auch im Navigationsblock | behoben | `I click on "…" "button" in the "region-main" "region"` | Behat grün, Dry-Run grün |
| QA-E0.1.0-012 | QA-T0.1.0-F-003 (gemeinsam, Teil `local_ltqexam`) | Doku | niedrig | `README.md` | README verweist nicht auf OP-7.E01 (und OP-7.E02) | behoben | Abschnitt „Abgrenzungen und offene Punkte“ mit OP-7.E01 und OP-7.E02 | entfällt |

## 5 Runden

- Runde 1 (2026-12-02): Erstlauf der Entwicklung, danach zwei unabhängige Reviews mit 12 Befunden zu diesem Plugin (Kennzahlen der Reviews: PHPUnit 39 Tests, 196 Assertions; Behat beider Plugins 13 Szenarien, 207 Schritte; Dry-Run 28 Szenarien, 383 Schritte; phpcs 0/0).
- Runde 2 (2026-12-02): Reparatur aller Befunde außer der AK-Abweichung QA-E0.1.0-002 und dem Rest von QA-E0.1.0-010, mit Regressionstests für alle Befunde der Stufen hoch und mittel; die Regressionstests der Sicherheitsbefunde scheitern in der Installationskopie gegen den alten Code (4 von 4 Tests rot) und sind mit dem Patch grün. Nachtest: PHPUnit beider Plugins und jede Regressions-Suite einzeln, Behat ohne JavaScript, Dry-Run, phpcs, Abgleich der PHPDoc-Zeilen, `amd/build` mit Moodle-Grunt, axe per Playwright in drei Theme-Varianten und zwei Breiten, Screenshots, Zeitlogik und Angriffe auf der Entwicklungs-Site, Deinstallation und frische Installation, `docs/tools/check_all.py`, Suche nach Gedankenstrichen und Namen von Assistenzsystemen in allen neuen und geänderten Dateien (0 Treffer). Kern-APIs der Reparatur (`\core\session\manager::time_remaining()`, `touch_session()`, `mod_quiz\quiz_settings::create()`, `get_access_manager()`, `access_manager::get_end_time()`) in 5.1, 5.2 und 5.3 nachgesehen.
- Runde 3 (CI, 2026-12-02, PR 13): alle Prüfungen der Matrix einschließlich der JavaScript-Szenarien in `accessibility.feature` grün: 79 von 79 CI-Prüfungen grün in PR 13 nach 3 CI-Runden (Commit 1a258e8). Die Läufe 1 und 2 waren nur wegen `local_ltqtemplates` rot (QA-T0.1.0-013 bis -015); zu diesem Plugin kein neuer Befund. OP-7.E01 erledigt.

## 6 Risikoakzeptanzen

QA-E0.1.0-002 (US-E06-016 AK4): Abweichung der Stufe mittel ohne Datenrisiko über das Datenmodell aus 07 hinaus. Begründung: Das Protokoll `local_ltqexam_log` mit Person, Versuch, Art und Zeit ist der Nachweis des Sitzungsschutzes nach 07, Abschnitt 4.10 (Muster P2, Aufbewahrung 365 Tage, keine Verhaltensdaten nach ADR-0007); ohne Personenbezug wäre es für Rückfragen einer Person zu ihrem Versuch wertlos. Widerspruch: 05, Abschnitt 9.3 nennt „Speicherbestätigungen“, die 07 ausschließt; umgesetzt ist 07. Entscheidung der Produktleitung ausstehend (OP-7.E02), Frist: vor Freigabe der Vorabversion.

## 7 Freigabe

Keine Freigabe: Inkrement 11, kein Release. Der CI-Lauf ist grün (Runde 3: 79 von 79 CI-Prüfungen grün in PR 13 nach 3 CI-Runden (Commit 1a258e8), ohne neuen Befund zu diesem Plugin, OP-7.E01 erledigt), der Merge ist erfolgt (PR 13). Die Vorabversion (Alpha) ist aus QA-Sicht erst mit der Risikoakzeptanz der Produktleitung zu QA-E0.1.0-002 (OP-7.E02) möglich.

Offene Punkte:

- OP-7.E01: erledigt (CI-Lauf mit den JavaScript-Szenarien und der Matrix 5.1 bis 5.3 grün in PR 13, 79 von 79 Prüfungen nach 3 CI-Runden, Commit 1a258e8).
- OP-7.E02: Risikoakzeptanz der Abweichung von US-E06-016 AK4 und Angleichung von 05 und 07.
