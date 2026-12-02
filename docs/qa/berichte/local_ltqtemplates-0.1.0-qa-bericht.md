# QA-Bericht local_ltqtemplates 0.1.0

- Release: `local_ltqtemplates` 0.1.0 (Version 2026120900, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 11, Schritt 3b (Lernen und Lehren, Must), kein Release · Datum: 2026-12-02
- Umfang: `moodle/local/ltqtemplates` (neu), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `local/ltqtemplates`, alle mit `local/ltqconsole`, PostgreSQL zusätzlich mit `theme/ltq`), Phase 7, Register offener Punkte, Unterlagen zum Usability-Test `docs/qa/usability/US-E05-001-ak3.md`, Screenshots `design/screenshots/templates-*.png`; Stories US-E05-001 (Kurs aus Vorlage erstellen) und US-E05-002 (Vorlagenbibliothek pflegen); abgegrenzt: Abschnittsvorlagen (Screen 05), Herkunftsfeld von `local_ltqcontent`
- Testumgebung: Moodle 5.3.1 (Build 20261112), PHP 8.3.6, PostgreSQL 17.12, PHPUnit 11.5.56, Behat ohne JavaScript (kein lokaler WebDriver), phpcs mit Standard moodle-extra, Abgleich der PHPDoc-Zeilen mit den Signaturen über ein Hilfsskript (der PHPDoc-Prüfer der CI ist lokal nicht verfügbar), Playwright mit Chromium und axe-core aus `lib/behat/axe` mit den Tags von `behat_accessibility`; Entwicklungs-Site mit Boost und `theme_ltq`, Hell und Dunkel, 1280 und 320 Pixel; Kern-Quellen der Zweige 5.1 bis 5.3 aus dem Kern-Repository
- Verantwortlich: Entwicklung (Erstlauf Runde 1), zwei unabhängige Reviews (Security, Datenschutz und Leistung mit temporären Proben; Funktion, Testqualität, Barrierefreiheit und Doku mit Playwright), Entwicklung (Reparatur und Nachtest Runde 2), CI-Matrix (Runde 3, PR 13), Produktleitung (Freigabe, Risikoakzeptanz)

## 1 Zusammenfassung

Freigabe: Merge erfolgt (PR 13, CI-Lauf grün nach 3 CI-Runden, OP-7.T01 erledigt); Inkrement, kein Release; Alpha erst nach Risikoakzeptanz der offenen mittleren Abweichung des Inkrements (OP-7.E02, `local_ltqexam`) und nach dem Usability-Test zu US-E05-001 AK3 (OP-7.T02) · Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 3 (QA-T0.1.0-006 und -008 teilweise behoben, Rest als OP-7.T07 und OP-7.T08; QA-T0.1.0-010 als OP-7.T05) · Runde 3 (CI): 3 Befunde (QA-T0.1.0-013 bis -015, 1 niedrig, 2 mittel), alle behoben, danach 79 von 79 CI-Prüfungen grün in PR 13 nach 3 CI-Runden (Commit 1a258e8) · Runde 1: 15 Befunde zu diesem Plugin aus zwei Reviews (Security 6 und der Teil von QA-E0.1.0-S-004; Funktion 7 und der Teil des gemeinsamen F-006), nach Zusammenführen der Duplikate (S-001 mit F-001, S-003 mit F-007, S-004 mit F-006) 12 (1 hoch, 3 mittel, 8 niedrig) · Runde 2: 9 behoben, 2 teilweise behoben mit offenem Punkt, 1 begründet zurückgestellt

Die wichtigsten Reparaturen:

- **Freigabe getrennt vom Veröffentlichen (QA-T0.1.0-001, hoch).** Wer eine Vorlage für eine Kategorie freigibt, braucht `local/ltqtemplates:manage` im Kontext dieser Kategorie, für „Alle Kategorien“ im Systemkontext. Geprüft wird jede hinzukommende oder wegfallende Kategorie und bei Status „Freigegeben“ jede Kategorie der Vorlage, in `publisher::publish()` (Formular und Web Service), in der Bearbeitung und bei „Freigeben“ in der Bibliothek. Das Formular bietet nur diese Kategorien an; ohne Freigaberecht nur „Entwurf“ mit dem Hinweis, dass die Freigabe bei der Kategorieverwaltung liegt. Nachstellung des Angriffs auf der Entwicklungs-Site: Eine Managerin nur im Kurs erhält für `categoryids` [0], eine fremde und die eigene Kategorie jeweils `nopermissions`; ein Entwurf ohne Kategorie wird gespeichert und erscheint nirgends.
- **Gesperrte Sicherungseinstellungen bleiben gesperrt (QA-T0.1.0-002, mittel).** Nur die Einstellungen mit Nutzerdaten werden gegen eine Sperre ausgeschaltet; Inhaltseinstellungen werden nur eingeschaltet, wenn sie nicht gesperrt sind, und das Formular nennt die ausgeschlossenen Inhalte.
- **Startvorlagen ohne leere Aktivitäten für Lernende (QA-T0.1.0-003, mittel).** Tests und Feedbacks ohne Fragen sind in den Quellkursen und damit in jedem erzeugten Kurs für Lernende verborgen; die Beschreibung jeder Startvorlage fordert zum Ergänzen auf. Ob Beispielfragen folgen, entscheidet die Produktleitung (OP-7.T06).
- **Unterlagen zum Usability-Test (QA-T0.1.0-004, mittel).** Aufgabenblatt, Startzustand, Messpunkte, Abbruchkriterien, Protokoll- und Auswertungsvorlage liegen in `docs/qa/usability/US-E05-001-ak3.md`; OP-7.T02 ist damit zu Recht „vorbereitet“.

Kennzahlen Runde 1 zu Runde 2: PHPUnit `local_ltqtemplates` 36 zu 43 Tests (585 zu 761 Assertions); Regression aller 13 Suiten einzeln grün (Abschnitt 2.3). Behat ohne JavaScript beider Plugins 14 Szenarien, 226 Schritte (13, 207), davon dieses Plugin 8 Szenarien, 135 Schritte; Dry-Run 29 Szenarien, 403 Schritte, 0 undefiniert (28, 383). phpcs moodle-extra 0 Fehler, 0 Warnungen; Abgleich aller 354 Funktionen beider Plugins (289 `@param`-Zeilen) mit den Signaturen 0 Abweichungen. axe für dieses Plugin: 36 Läufe in Boost und `theme_ltq` Hell und Dunkel, 1280 und 320 Pixel, 0 Verstöße, kein waagerechtes Scrollen.

## 2 Ergebnisse je Testart (Q-REL-00)

Stand Runde 3. Kennzahlen der Runde 1 in Klammern; Runde 3 ist der CI-Lauf von PR 13.

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | Veröffentlichen und Versionen, Freigaberecht je Kategorie (Managerin nur im Kurs, Managerin der Kategorie, Administration), gesperrte Inhaltseinstellungen, Dateien ohne Personenbezug, Aufbewahrung der Versionen, Zugriff auf Vorschaubilder (Entwurf, fremde Kategorie, Gast, nicht angemeldet), sichere Einstellungen der Wiederherstellung (Override, Selbsteinschreibung mit Schlüssel, Metakurs, `restore_general_*` auf „immer“), Kurs aus Vorlage, Startvorlagen (verborgene Tests und Feedbacks), Hinweis im Kursformular, Navigation, Privacy, Beobachter, Lebenszyklus, Leistung | grün | 43 Tests, 761 Assertions (36, 585) | `vendor/bin/phpunit --testsuite local_ltqtemplates_testsuite` |
| Integration | Web Services (`publish_template` mit Freigaberecht und Entwurf ohne Kategorie, gleiche Meldung für unbekannte und fremde Kurse in `publish_template` und `get_job_status`), Regression aller Plugins der Suite | grün | siehe Abschnitt 2.3 | `--testsuite` je Plugin |
| End-to-End | Behat ohne JavaScript (`templates.feature`: Managerin der Kategorie sieht nur Kategorie A, neues Szenario Entwurf durch Managerin nur im Kurs, Schaltflächen auf den eigenen Bereich eingeschränkt); mit JavaScript nur in der CI (`accessibility.feature`); Playwright; Deinstallation und frische Installation | grün (ohne JavaScript lokal, mit JavaScript in CI PR 13, Matrix 5.1 bis 5.3) | 8 Szenarien, 135 Schritte; beide Plugins 14 Szenarien, 226 Schritte; Dry-Run 29 Szenarien, 403 Schritte, 0 undefiniert | `vendor/bin/behat --tags="@local_ltqtemplates&&~@javascript"`, `--dry-run` |
| Statische Prüfung | phpcs moodle-extra; Abgleich `@param` mit Signatur; fehlendes PHPDoc, `@` im Fließtext, generische Typen; Sprachdateien; Suche nach Gedankenstrichen und Namen von Assistenzsystemen; `docs/tools/check_all.py` | grün | phpcs 0/0; 0 Abweichungen; 100 Schlüssel je Sprache (94), sortiert, gleich; 0 Treffer | Hilfsskripte |
| Statische Prüfung (CI) | moodle-plugin-ci in sechs Einträgen (5.1 bis 5.3, PostgreSQL mit `theme/ltq` und `local/ltqconsole`, MariaDB mit `local/ltqconsole`) | grün | 79 von 79 CI-Prüfungen grün in PR 13 nach 3 CI-Runden (Commit 1a258e8); sechs Einträge, alle mit `local/ltqconsole` | `.github/workflows/moodle-ci.yml` |
| Performance | Auswahl bei 10 und 100 Vorlagen; Vorschaubild mit Rechteprüfung | grün | Leistungstest unverändert grün (feste Abfragezahl der Auswahl); Vorschaubild nutzt `available_templates()` mit den Caches des Kerns | `LOCAL_LTQTEMPLATES_PERF=1` |
| Sicherheit und Barrierefreiheit | Nachstellung der Angriffe (Freigabe durch Managerin nur im Kurs für alle, fremde und eigene Kategorie; unbekannter und fremder Kurs); Regressionstests scheitern nachweislich gegen den alten Code (Probe in der Installationskopie: 3 von 3 rot); axe | grün | Angriff: 3-mal `nopermissions`, Entwurf ohne Kategorie gespeichert; beide Kurse `requireloginerror`; axe 36 Läufe, 0 Verstöße | `design/screenshots/templates-*.png` |

### 2.1 Playwright auf der Entwicklungs-Site (Runde 2)

Testdaten: Kategorie A mit einer Kurserstellerin, ein Quellkurs mit einer Managerin nur im Kurs, die fünf frisch installierten Startvorlagen. Theme über die Website-Einstellung, Farbmodus über die Nutzerpräferenz, Kursindex und Blockleiste geschlossen, User Tours vor jedem axe-Lauf als erledigt markiert, axe erst nach Abschluss der Übergänge. Je Theme-Variante (Boost hell, `theme_ltq` Hell und Dunkel) und Breite (1280, 320 Pixel), je Bereich `#region-main` und ganze Seite:

| Seite | erwartet | Ergebnis |
|---|---|---|
| Kurs aus Vorlage erstellen (Kurserstellerin, Karten der Startvorlagen) | 0 Verstöße, kein waagerechtes Scrollen | 0 Verstöße, 0 Pixel (Screenshot `templates-create-*`) |
| Als Vorlage veröffentlichen (Managerin nur im Kurs: keine Kategorieauswahl, Hinweis, Status nur „Entwurf“) | 0 Verstöße | 0 Verstöße, 0 Pixel (Screenshot `templates-publish-*`) |
| Vorlagenbibliothek (Administration) | 0 Verstöße | 0 Verstöße, 0 Pixel (Screenshot `templates-library-*`) |

Zusammen 36 Läufe, 0 Verstöße. Die Prüfung der Kursseiten und Aktivitäten der aus den Startvorlagen erzeugten Kurse (Runde 1: 116 Seiten, 0 Verstöße in Boost und `theme_ltq` hell; `theme_ltq` dunkel siehe OP-7.T03) ist durch die Reparatur nur insofern berührt, als Tests und Feedbacks jetzt für Lernende verborgen sind; die Seiten selbst sind unverändert. Nachtrag 2026-12-02: OP-7.T03 ist mit `theme_ltq` 0.1.3 erledigt; die Kurse der Startvorlagen wurden dafür in `theme_ltq` dunkel geprüft, und die Behat-Szenarien der Startvorlagen-Kurse in `accessibility.feature` laufen seitdem zusätzlich in `theme_ltq` hell und dunkel ([QA-Bericht `theme_ltq`, Abschnitt 8](theme_ltq-0.1.0-qa-bericht.md#8-release-013-fehlerbehebung-op-7t03)).

### 2.2 Deinstallation und Installation (Entwicklungs-Site)

Gemeinsam mit `local_ltqexam`, zweimal: (1) Deinstallation über `admin/cli/uninstall_plugins.php` ohne Fehler, danach keine Tabellen `local_ltqtemplates_tpl`, `_ver`, `_cat`, `_use`, keine Einträge in `config_plugins`, keine Dateien, Rechte, Web Services oder Aufgaben der Komponente; Installation über `admin/cli/upgrade.php` (neue Einstellung `keepversions` 10), die Ad-hoc-Aufgabe meldet „5 starter templates available“ und nutzt die vorhandenen Quellkurse weiter. (2) Für eine wirklich frische Installation die fünf Quellkurse gelöscht, erneut deinstalliert und installiert: fünf neue Quellkurse, 13 von 13 Tests und Feedbacks verborgen, fünf freigegebene Startvorlagen. Ausgangszustand wiederhergestellt: 12 Kurse, 2 Kategorien, 5 Vorlagen (Startvorlagen mit neuen IDs), Theme Boost; Testdaten (Kategorie, zwei Kurse, drei Personen, Entwurfsvorlage aus der Angriffsnachstellung) entfernt.

### 2.3 Regression

Jede Suite einzeln nach allen Änderungen:

| Suite | Ergebnis |
|---|---|
| `local_ltqtemplates` | 43 Tests, 761 Assertions, grün |
| `local_ltqexam` | 43/365, grün |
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

Runde 1: Erstlauf der Entwicklung ohne eigenen Befund. Zwei unabhängige Reviews: Security, Datenschutz und Leistung (S) mit 6 Befunden (QA-T0.1.0-S-001 bis -S-006) und dem Teil von QA-E0.1.0-S-004 zu den Web Services; Funktion, Testqualität, Barrierefreiheit und Doku (F) mit 7 Befunden (QA-T0.1.0-F-001 bis -F-007) und dem Teil des gemeinsamen QA-E0.1.0-F-006 (Schaltflächen in Behat). Zusammengeführt: S-001 mit F-001 (Freigabe ohne Kategorierecht), S-003 mit F-007 (Vorschaubilder), S-004 mit F-006 (Personenbezug in Dateien).

| ID | Herkunft | Testart | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|---|
| QA-T0.1.0-001 | S-001, F-001 | Zugriffskontrolle | hoch | `local/repository.php`, `local/publisher.php`, `form/template_form.php`, `edit.php`, `index.php`, `external/publish_template.php`, US-E05-001, US-E05-002 AK1, AK4 | Freigabe für alle oder fremde Kategorien mit `manage` nur im Kurs; Formular ohne Rechtefilter | behoben | `access::can_release_to()`, `require_release()`, `require_release_change()`, `releasable_categories()`, `category_options()`; Prüfung in `publish()`, `edit.php`, `index.php` (release, Schaltfläche nur mit Recht), Web Service nach `validate_context`; Formular mit gefilterter Auswahl und Validierung; `publisher_test::test_release_needs_category_right`, `external_test::test_publish_template`, Behat „A manager of a single course saves a draft…“ und Auswahl in Szenario 1 | grün; Angriff auf der Entwicklungs-Site abgewiesen |
| QA-T0.1.0-002 | S-002 | Konfigurationssicherheit | mittel | `local/publisher.php` | Veröffentlichen entsperrt gesperrte Inhaltseinstellungen der Sicherung und erzwingt Inhalte | behoben | `USERDATA_SETTINGS` (gegen Sperre aus) und `CONTENT_SETTINGS` (nur ohne Sperre an), `locked_content_settings()` mit Hinweis im Formular; `publisher_test::test_backup_respects_locked_content_settings` (`backup_general_files` 0 gesperrt bleibt 0, `users` 1 gesperrt wird 0) | grün |
| QA-T0.1.0-003 | F-002 | Didaktik / Abnahmekriterien | mittel | `local/starter/installer.php`, `definitions.php`, US-E05-002 Hinweis | Tests und Feedbacks der Startvorlagen ohne Fragen und Items; Abschluss nicht erreichbar, Pflichttest nicht bestehbar, ohne Hinweis | behoben (Alternative aus dem Review) | Tests und Feedbacks verborgen (`EMPTY_TYPES`), Hinweis in der Beschreibung jeder Startvorlage, README; `starter_test::test_empty_activities_hidden` (Quellkurs und erzeugter Kurs); Entscheidung über Beispielfragen als OP-7.T06 | grün; frische Installation 13 von 13 verborgen |
| QA-T0.1.0-004 | F-003 (gemeinsam) | Doku / Register | mittel | `docs/offene-punkte/README.md`, README beider Plugins, US-E05-001 AK3 | OP-7.T02 „vorbereitet“ ohne Unterlagen; README ohne Verweise auf OP-7.T01 bis T04 | behoben | `docs/qa/usability/US-E05-001-ak3.md`; README-Abschnitte „Abgrenzungen und offene Punkte“ (Teil `local_ltqexam` dort als QA-E0.1.0-012) | `check_all.py` grün |
| QA-T0.1.0-005 | S-003, F-007 | Zugriffskontrolle Dateien | niedrig | `lib.php` | Vorschaubilder von Entwürfen und fremden Vorlagen für alle Angemeldeten einschließlich Gästen | behoben | `access::can_view_preview()` (keine Gäste, nur verwendbare oder pflegbare Vorlagen); `publisher_test::test_preview_access` | grün |
| QA-T0.1.0-006 | S-004, F-006 | Datenschutz | niedrig | `local/publisher.php`, Privacy Provider | Dateien der Bereiche `version` und `preview` mit `userid`; Autorennamen in MBZ und erzeugten Kursen; 0 statt Pseudonym | teilweise behoben | Versionsdatei und Vorschaubild ohne `userid` und Autor (`save_preview()` statt `file_save_draft_area_files()`); Metadaten `core_files` und README; `publisher_test::test_files_without_user_reference`. Offen: Autorennamen aus dem Quellkurs in MBZ und erzeugten Kursen (wie Kurskopie des Kerns) als OP-7.T07; 0 statt Pseudonym in OP-7.T04 | grün |
| QA-T0.1.0-007 | S-005 | Defense in Depth | niedrig | `local/creator.php` | Sichere Einstellungen der Wiederherstellung nicht ausdrücklich gesetzt | behoben | `SAFE_RESTORE_SETTINGS` (`users`, `enrolments` nie, `role_assignments`, `permissions`, `comments`, `userscompletion`, `logs`, `grade_histories`, `xapistate`), Abbruch bei gesperrtem anderem Wert; `creator_test::test_restore_without_overrides_and_enrolments` | grün |
| QA-T0.1.0-008 | S-006 | Ressourcen / Aufbewahrung | niedrig | `local/publisher.php` | Jede Version dauerhaft als MBZ gespeichert, Sicherung synchron im Request | teilweise behoben | Einstellung `keepversions` (Standard 10), `prune_versions()` löscht ältere Dateien, Versionseintrag bleibt als Herkunft; `publisher_test::test_prune_versions`. Offen: Sicherung als Ad-hoc-Aufgabe (OP-7.T08), synchrone Ausführung im README begründet | grün |
| QA-T0.1.0-009 | F-004 | Rechte-Standard | niedrig | `db/access.php`, US-E05-002 Persona | Kursautorinnen können mit den Standardrollen nicht veröffentlichen, ohne Begründung | behoben (begründet) | README: Archetyp nur Manager wegen `RISK_XSS` und `RISK_CONFIG`, Zuweisung in der Kategorie (auch über `tool_ltqpresets`), Freigabe an die Kategorie gebunden (QA-T0.1.0-001) | entfällt |
| QA-T0.1.0-010 | F-005 | Abgleich Design | niedrig | Screen 05 | Leerzustand der Kursseite mit Vorlagenwahl und Herkunftsangabe fehlen ohne Abgrenzung | zurückgestellt (dokumentiert) | README „Abgrenzungen“, Register OP-7.T05 mit Erweiterungspunkt (Theme-Override oder Ausgabe-Hook) | entfällt |
| QA-T0.1.0-011 | QA-E0.1.0-S-004 (Teil `local_ltqtemplates`) | Informationspreisgabe | niedrig | `external/publish_template.php`, `external/get_job_status.php` | `get_course()` vor `validate_context` verrät die Existenz von Kursen | behoben | `get_record(IGNORE_MISSING)` und einheitlich `require_login_exception`; Kategorien erst nach `validate_context` geprüft; `external_test::test_publish_template`, `::test_get_job_status` | grün; Entwicklungs-Site: beide `requireloginerror` |
| QA-T0.1.0-012 | QA-E0.1.0-F-006 (gemeinsam, Teil `local_ltqtemplates`) | Testqualität | niedrig | `tests/behat/templates.feature` | „I press …“ ohne Bereich für Publish, Continue, Save changes, Create course, Save and display | behoben | `I click on "…" "button" in the "…" "region"` (`local-ltqtemplates-publish`, `-create`, `-edit`, `region-main`) | Behat grün, Dry-Run grün |
| QA-T0.1.0-013 | CI PR 13, Runde 3 | Codestil (Stylelint) | niedrig | `styles.css` | `display: grid !important`, `align-items: stretch !important` und ein von csstree als ungültig gemeldeter Wert von `grid-template-columns`; Stylelint der CI meldet 3 Fehler | behoben | Raster ersetzt durch Flex-Basis `flex: 1 1 16rem` auf den Karten und `gap` am Container, ohne `!important` | Stylelint mit der Kern-Konfiguration 0 Fehler |
| QA-T0.1.0-014 | CI PR 13, Runde 3 | Testqualität und Barrierefreiheit | mittel | `tests/behat/accessibility.feature`, `tests/behat/behat_local_ltqtemplates.php` | Das Szenario zu AK3 prüfte als Administrator. Seit QA-T0.1.0-003 sind Tests und Feedback der Startvorlagen verborgen; der Kursindex des Kerns zeigt verborgene Aktivitäten für Bearbeitende abgeblendet (#6a737b auf #e9ecef, 4,07:1, axe `color-contrast` serious) in allen 30 Läufen der Matrix. Die Abblendung stammt aus Boost (Kern), nicht aus dem Plugin | behoben (Test); Kernbefund als offener Punkt | Schritt prüft nun aus Sicht einer eingeschriebenen lernenden Person alle für sie sichtbaren Aktivitäten (AK3 betrifft den erzeugten Kurs für Lernende); Kontrast der abgeblendeten Einträge im Kursindex für Bearbeitende als OP-7.T09 an `theme_ltq` übergeben | Dry-Run 0 undefiniert; CI grün (PR 13, Commit 1a258e8) |
| QA-T0.1.0-015 | CI PR 13, Runde 3 (Commit 02f141b) | Barrierefreiheit | mittel | `classes/local/starter/installer.php` | In Moodle 5.1 (Boost) meldet axe auf den Abstimmungen der Startvorlagen `target-size` (serious): die Optionsfelder der senkrechten Darstellung sind 13 px groß und haben nur 21 px Abstand zueinander (WCAG 2.2, 2.5.8). In 5.2 und 5.3 grün | behoben | Abstimmungen der Startvorlagen waagerecht (`display` 0): der Beschriftungstext trennt die Felder; Regressionstest `starter_test::test_choices_are_horizontal`. Senkrechte Abstimmungen in Boost 5.1 bleiben ein Kernbefund (OP-7.T09) | PHPUnit grün; CI grün (PR 13, Commit 1a258e8) |

## 5 Runden

- Runde 1 (2026-12-02): Erstlauf der Entwicklung, danach zwei unabhängige Reviews mit 12 Befunden zu diesem Plugin nach Zusammenführen (Kennzahlen der Reviews: PHPUnit 36 Tests, 585 Assertions; Behat beider Plugins 13 Szenarien, 207 Schritte; Dry-Run 28 Szenarien, 383 Schritte; phpcs 0/0; axe 58 Seiten der Startvorlagen-Kurse in Boost mit den Tags des Kerns 0 Verstöße).
- Runde 2 (2026-12-02): Reparatur aller Befunde der Stufen hoch und mittel mit Regressionstests; niedrige Befunde behoben, zwei teilweise mit offenem Punkt (OP-7.T07, OP-7.T08), einer zurückgestellt (OP-7.T05). Die Regressionstests der Befunde QA-T0.1.0-001 und -002 scheitern in der Installationskopie gegen den alten Code (3 von 3 Tests rot) und sind mit dem Patch grün. Nachtest: PHPUnit beider Plugins und jede Regressions-Suite einzeln, Behat ohne JavaScript, Dry-Run, phpcs, Abgleich der PHPDoc-Zeilen, axe per Playwright in drei Theme-Varianten und zwei Breiten, Screenshots, Nachstellung der Angriffe, Deinstallation und frische Installation auf der Entwicklungs-Site, `docs/tools/check_all.py`, Suche nach Gedankenstrichen und Namen von Assistenzsystemen in allen neuen und geänderten Dateien (0 Treffer). Kern-APIs der Reparatur (`core_course_category::make_categories_list()` mit Capability, Einstellungen von `backup_root_task` und `restore_root_task` einschließlich `permissions` und `enrolments`, `backup::ENROL_NEVER`, `file_storage::create_file_from_storedfile()`, `require_login_exception`) in 5.1, 5.2 und 5.3 nachgesehen.
- Runde 3 (CI, PR 13, Commit b560446): Matrix 5.1 bis 5.3 rot in local/ltqtemplates mit zwei Ursachen, QA-T0.1.0-013 (Stylelint) und QA-T0.1.0-014 (axe im Kursindex für Bearbeitende, Kernbefund OP-7.T09). Beide behoben (Commit 02f141b). Im zweiten Lauf nur noch 5.1 rot: QA-T0.1.0-015 (`target-size` der Abstimmungen in Boost 5.1), behoben; in 5.1 erscheint die abgeblendete Schrift auf dem markierten Eintrag des Kursindex zudem mit 1,11:1 (#6a737b auf #0f6cbf). Dritter Lauf grün: 79 von 79 CI-Prüfungen grün in PR 13 nach 3 CI-Runden (Commit 1a258e8), ohne neuen Befund; gemergt mit PR 13. OP-7.T01 erledigt.

## 6 Risikoakzeptanzen

Keine offene Abweichung der Stufe mittel in diesem Plugin. Offen ohne Abweichungsbefund: der Nachweis von US-E05-001 AK3 durch den Usability-Test (OP-7.T02, Unterlagen fertig); fällt der Median über 15 Minuten aus, ist das eine Abweichung der Stufe mittel und braucht die Risikoakzeptanz der Produktleitung. Zur Entscheidung vorgelegt (keine Freigabebedingung): Beispielfragen in Startvorlagen (OP-7.T06), Autorennamen in Sicherungen (OP-7.T07).

## 7 Freigabe

Keine Freigabe: Inkrement 11, kein Release. Der CI-Lauf ist grün (Runde 3: 79 von 79 CI-Prüfungen grün in PR 13 nach 3 CI-Runden (Commit 1a258e8); Befunde QA-T0.1.0-013 bis -015 behoben, OP-7.T01 erledigt), der Merge ist erfolgt (PR 13). Die Vorabversion (Alpha) des Inkrements ist aus QA-Sicht erst nach der Risikoakzeptanz der offenen mittleren Abweichung QA-E0.1.0-002 (OP-7.E02, `local_ltqexam`) und nach dem Usability-Test zu US-E05-001 AK3 (OP-7.T02) möglich.

Offene Punkte:

- OP-7.T01: erledigt (CI-Lauf mit den JavaScript-Szenarien und der Matrix 5.1 bis 5.3 grün in PR 13, 79 von 79 Prüfungen nach 3 CI-Runden, Commit 1a258e8).
- OP-7.T02: Usability-Test zu US-E05-001 AK3 (vorbereitet).
- OP-7.T03: Kontrast von Abschlussstatus und „Nicht bewertet“ in `theme_ltq` dunkel. Nachtrag 2026-12-02: erledigt mit `theme_ltq` 0.1.3.
- OP-7.T04: Abgleich von 07, Abschnitt 4.7 (Ergänzungen, 0 statt Pseudonym, Aufbewahrung der Versionen).
- OP-7.T05: Screen 05 (Leerzustand der Kursseite, Herkunftsangabe).
- OP-7.T06: Beispielfragen in Startvorlagen.
- OP-7.T07: Autorennamen in Sicherungen und erzeugten Kursen.
- OP-7.T08: Sicherung als Ad-hoc-Aufgabe.
