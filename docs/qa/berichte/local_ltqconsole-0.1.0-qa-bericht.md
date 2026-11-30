# QA-Bericht local_ltqconsole 0.1.0

- Release: 0.1.0 (Version 2026113001, MATURITY_ALPHA) · Art: Inkrement 1 der Steuerkonsole, kein Release · Datum: 2026-11-30
- Umfang: `moodle/local/ltqconsole` (Flag-Dienst, Hook `feature_registration`, Freigaben nach ADR-0007, Web Services, Steuerkonsole, Privacy Provider); Stories US-E14-004, US-E14-005, US-E14-006, US-E19-015
- Testumgebung: Moodle 5.3.1 (Build 20261112), PHP 8.3.6, PostgreSQL 17.12, PHPUnit 11.5.56, phpcs mit Standard moodle-extra; kein WebDriver, daher kein Behat-Lauf
- Verantwortlich: QA-Engineer (Review Runde 1), Entwicklung (Reparatur Runde 2), Produktleitung (Freigabe)

## 1 Zusammenfassung

Freigabe: Merge in main und Vorabversion 0.1.0 (Alpha) freigegeben; kein Produktiv-Release · Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 3 (QA-0.1.0-011, -012, -013 zurückgestellt), 2 niedrige teilweise behoben (QA-0.1.0-010, -016)

Alle Befunde der Stufen hoch und mittel aus Runde 1 sind behoben und haben Regressionstests. PHPUnit: 81 Tests, 447 Assertions, alle grün (vorher 54 Tests, 332 Assertions). phpcs moodle-extra: 0 Fehler, 0 Warnungen. Die Sperre des Releases nach `qa-prozess.md` wegen QA-0.1.0-001 ist aufgehoben. Für ein Release fehlen der Behat-Lauf, die Matrix 5.1 und 5.2 sowie MariaDB/MySQL in CI und die manuelle Screenreader-Prüfung.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | `features_test`, `console_page_test`, `events_test`, `privacy/provider_test`: Auflösung, Paketsperre, Freigaben, Deklarationen, Escaping, Ereignisse, Privacy | grün | 81 Tests, 447 Assertions, 0 Fehler, 0 übersprungen; 27 neue Testfälle aus 18 neuen Testmethoden (10 Fälle per Data Provider für `packagefeatures`) | `vendor/bin/phpunit --testsuite local_ltqconsole_testsuite` |
| Integration | Datenbank (eindeutiger Index, Erst-Insert unter Konflikt, Upgrade-Schritt), MUC (versionierter Anwendungscache, Request-Cache), Hooks API (Fixture-Hooks, Fehlergrenze, fehlende Abhängigkeit), Web Services (Kontextvalidierung, Capabilities), Kern-Ereignisse (Kurs löschen, `delete_full`, `delete_move`), Installation und Deinstallation | grün | `external_test` 17, `lifecycle_test` 8 Tests; `uninstall_plugin()` entfernt genau die 2 Tabellen, Capabilities, Einstellungen und Web-Service-Beschreibungen; Upgrade 2026113000 auf 2026113001 auf der Entwicklungsinstanz mit `admin/cli/check_database_schema.php`: "Database structure is ok."; Gegenprobe `core_cache_testsuite` 111 Tests grün | PHPUnit wie oben, `admin/cli/upgrade.php --non-interactive` |
| End-to-End | 7 Feature-Dateien, 14 Szenarien (neu: `category_level.feature` 2, `approvals.feature` 2; angepasst: `permissions.feature`) | geschrieben, Ausführung ausstehend | Gherkin-Syntax mit `@cucumber/gherkin` geparst, 0 Fehler; jeder neue Schritt per grep in `lib/tests/behat/behat_general.php`, `behat_forms.php` und `behat_navigation.php` belegt | kein WebDriver erreichbar |
| Performance | Flag-Auflösung `enabled()` mit 10.010 gespeicherten Ausnahmen eines Schlüssels, 10 Kurse in zwei Kategorieebenen, 10.000 Aufrufe | grün | ohne Request-Cache: Mittel 0,31 ms, p50 0,29 ms, p95 0,43 ms, p99 0,49 ms, Max 2,74 ms; mit Request-Cache: Mittel 0,0014 ms; erstes Laden aus der Datenbank 18,6 ms. Ziel US-E14-006 AK4 (2 ms) eingehalten. Dauertest `test_resolution_time_with_many_course_exceptions` (`@group ltq_performance`, 1.000 Ausnahmen, Grenze 2 ms) | Messlauf im PHPUnit-Umfeld, einzelner Lauf, kein Lastprofil |
| Sicherheit | Review Runde 1 (17 Befunde), statische Prüfung phpcs moodle-extra, Sichtprüfung: `require_sesskey` und Capability bei jeder schreibenden Aktion, nur Platzhalter in SQL, Ausgaben maskiert | grün | 0 offene Befunde hoch oder mittel; Nachweis gegen die Angriffe aus QA-0.1.0-004 (Freigabe nur mit Kategorierecht) und QA-0.1.0-009 (Markup im Titel) als Regressionstest; kein SAST-Werkzeug außer phpcs, kein DAST | Review-Befunde unten |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht durchlaufen, weil Inkrement und kein Release-Kandidat. Die Tore werden mit dem ersten Release-Kandidaten der Suite geprüft.

## 4 Befunde

| ID | Testart | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|
| QA-0.1.0-001 | Unit | hoch | `api/features.php` / US-E22-001, 07 Abschnitt 8.2 | `packagefeatures` wurde an Komma und Leerraum zerlegt statt als JSON-Liste gelesen; `[]` sperrte alle Features | behoben | `read_package()` mit `json_decode(..., JSON_THROW_ON_ERROR)`, leer oder `[]` erlaubt alle, ungültig sperrt alle mit Debug-Meldung, Ergebnis je Request statisch; README angepasst. Tests `test_package_features_json_list` (10 Fälle), `test_package_setting_is_read_once_per_request`, `test_package_restriction` auf JSON umgestellt | grün |
| QA-0.1.0-002 | Integration | mittel | `api/features.php`, MUC / ADR-0007 | Veralteter Stand im Anwendungscache nach parallelem Schreiben, auch bei widerrufener Freigabe | behoben | Generation je Schlüssel (`generation:<key>`, steigend), Lesen mit `get_versioned()`, Schreiben mit `set_versioned()`; `invalidate()` erhöht die Generation; verlorene Generation startet neu. Tests `test_stale_cache_entry_after_revocation_is_ignored`, `test_stale_cache_entry_is_ignored_after_generation_was_lost` | grün |
| QA-0.1.0-003 | Integration | mittel | `api/features.php`, `external/revoke_approval.php` / US-E19-015 | Widerruf von Freigaben gelöschter Kontexte scheiterte mit `dml_missing_record_exception` | behoben | `IGNORE_MISSING` mit Rückfall auf den Systemkontext für Ereignis, Kontextvalidierung und Capability. Tests `test_revoke_approval_after_category_was_deleted`, `test_revoke_approval_of_deleted_course` | grün |
| QA-0.1.0-004 | Sicherheit | mittel | `external/record_approval.php`, `approvals.php` / US-E19-015, 07 Abschnitt 6.2 | `record_approval` ging mit `approve` nur auf Kategorieebene; Freigabeseite ohne Kontext | behoben | zusätzlich `require_capability('local/ltqconsole:approve', context_system::instance())`; Spalte "Kontext" mit Link, gelöschte Kontexte als "Gelöschter Kontext". Test `test_record_approval_requires_approve_capability_on_instance_level` | grün |
| QA-0.1.0-005 | Unit | mittel | `db/install.xml`, `persistent/approval.php`, Formular, Web Service, Privacy / US-E19-015 AK2 | Feld "Umfang der sichtbaren Felder" fehlte | behoben | Feld `scope` (TEXT, JSON-Liste) mit `db/upgrade.php` (2026113001), Formularfeld "Sichtbare Felder" (Pflicht, Prüfung der Kennungen), Parameter `scope` im Web Service, Privacy-Metadaten und Export, Spalte auf der Freigabeseite; 07 Abschnitt 4.3 nachgezogen. Tests `test_record_approval_stores_visible_fields`, `test_approval_form_parses_visible_fields`, `test_get_metadata` erweitert, Behat `approvals.feature` | grün (Behat ausstehend) |
| QA-0.1.0-006 | Integration | mittel | `api/features.php` / US-E14-004 | Gleichzeitiger Erst-Insert verletzte den eindeutigen Index | behoben | `save_flag()`: bei `dml_write_exception` Datensatz neu lesen und aktualisieren (Transaktion bleibt durch Savepoint nutzbar). Test `test_parallel_first_insert_updates_the_existing_entry` (weist die Ablehnung durch den Index nach und dann die Wiederholung als Update) | grün |
| QA-0.1.0-007 | Unit, Integration | mittel | Tests / US-E14-004, US-E14-006 | Fehlende Negativ- und Lebenszyklustests | behoben | neu: `delete_full` (`test_delete_full_removes_flags_of_the_whole_branch`), `delete_move` (`test_delete_move_keeps_flags_of_moved_children`), Widerruf nach Kontextlöschung, Erst-Insert, veralteter Cache, JSON-Paketliste, Freigabe nur mit Kategorierecht, Modulkontext (`test_set_feature_state_rejects_module_context`), Leistung (`@group ltq_performance`), Deinstallation (`test_uninstall_removes_tables_capabilities_and_settings`). `index.php` ohne sesskey ist durch `require_sesskey()` abgesichert und nicht per PHPUnit prüfbar | grün |
| QA-0.1.0-008 | End-to-End | mittel | Behat / US-E14-006 AK1, AK2; US-E19-015 | Keine Szenarien für Kategorieebene und Freigaben | behoben | `category_level.feature` (Kategorie A aus, Unterkategorie und Kurs geprüft, Kategorie B an, Abweichungsliste mit Kontext und Link), `approvals.feature` (erfassen, einschalten, widerrufen, wirkungslos; ungültige Feldkennung) | geschrieben, Lauf ausstehend |
| QA-0.1.0-009 | Sicherheit | niedrig | `output/console_page.php`, `index.php`, `amd/src/console.js` | Titel fremder Komponenten ungeschützt im Bestätigungsdialog | behoben | `s($title)` vor `get_string()` in Konsole und Bestätigung ohne JavaScript; im AMD-Modul Maskierung des Titels über `textContent`; Build neu erzeugt. Test `test_title_with_markup_is_escaped_in_confirmation` (gemockter Sprachstring mit `<img onerror>`) | grün |
| QA-0.1.0-010 | Barrierefreiheit | niedrig | `templates/console.mustache`, `index.php`, AMD | Doppelte Zustandsansage, Fokusverlust nach dem Schalten | teilweise behoben | Schalter mit `aria-labelledby` auf die Titelzelle, Zustandstext `aria-hidden`; Rücksprung per Anker `#<domid>-switch` und Fokus im AMD-Modul. Deaktivierte Schalter haben immer einen Hinweis über `aria-describedby` (nicht schaltbar heißt Paketsperre oder fehlende Freigabe, beide mit Hinweis). Test: Assertion auf `aria-labelledby` in `test_title_with_markup_is_escaped_in_confirmation`, Behat `keyboard.feature` | Unit grün; manuelle Screenreader-Prüfung offen |
| QA-0.1.0-011 | Spezifikation | niedrig | `hook/feature_registration.php` / ADR-0013, US-E22-001 | Paketzuordnung je Schlüssel fehlt | zurückgestellt | Paketsperre wirkt über `packagefeatures`; die Paketzuordnung je Schlüssel kommt mit US-E22-001 (Paketdefinition der SaaS-Schicht) | entfällt |
| QA-0.1.0-012 | Nachweis | niedrig | `api/features.php` / ADR-0007, US-E19-015 AK2 | `usermodified` wird beim Widerruf überschrieben; verweigerte Aktivierung nicht protokolliert | zurückgestellt | Nachweis von Erfassung und Widerruf über die Ereignisse `approval_recorded` und `approval_revoked` im Logstore (`userid`). Felder `recordedby`/`revokedby` und ein Ereignis `feature_activation_denied` brauchen eine Erweiterung des Event-Katalogs 07 Abschnitt 7.2 und kommen mit US-E25-003 | entfällt |
| QA-0.1.0-013 | Privacy | niedrig | `event/approval_recorded.php`, Formular | Freitext `legalbasis` in `other`; `responsible` könnte Namen enthalten | zurückgestellt | `legalbasis` in `other` ist im Event-Katalog 07 Abschnitt 7.2 so festgelegt und enthält die Art der Rechtsgrundlage, keine Personendaten (Hilfetext). Hilfetext zu `responsible` verlangt eine Funktionsbezeichnung. Widerspruch 07 Abschnitt 5 ("Pseudonym statt Name") zur Vorgabe "Funktionsbezeichnung" ist als offener Punkt der Dokumentation vermerkt | entfällt |
| QA-0.1.0-014 | Spezifikation | niedrig | `index.php` / US-E14-004 AK4 | Ablehnung als `accessdenied` statt `required_capability_exception` | behoben | `require_login()` und `require_capability('local/ltqconsole:view', context_system::instance())` vor `admin_externalpage_setup()`. Regressionstest: Behat `permissions.feature` prüft die Meldung "Sorry, but you do not currently have permissions to do that (View the control console)." | geschrieben, Lauf ausstehend |
| QA-0.1.0-015 | Clean Core | niedrig | `api/features.php` | Laden der Testfixture ohne Existenzprüfung | behoben | `file_exists()` vor `require_once`; Distributionen ohne `tests/` überspringen den Schritt. Kein automatischer Test, weil `BEHAT_SITE_RUNNING` in PHPUnit nicht gesetzt werden kann; Code-Review | Review |
| QA-0.1.0-016 | Performance | niedrig | `output/console_page.php` | N+1 beim Laden der Kontexte der Abweichungsliste, keine Paginierung, keine Bereinigung verwaister Einträge | teilweise behoben | `context_helper::preload_contexts_by_id()` lädt alle Kontexte in einer Abfrage. Test `test_deviations_load_contexts_in_one_query` (6 Abweichungen: höchstens 8 statt 13 Lesezugriffe). Offen: Kursnamen je Eintrag, Paginierung, Bereinigung verwaister Flags (Backlog) | grün |
| QA-0.1.0-017 | Unit | niedrig | `api/features.php` / US-E14-004 AK2 | Debug-Meldung bei jeder Auflösung, wenn eine Abhängigkeit auf ein nicht installiertes Plugin zeigt | behoben | Unbekannte Abhängigkeit gilt still als nicht erfüllt; die Konsole zeigt sie als fehlende Voraussetzung. Fixture `hooks_optional.php`, Test `test_dependency_on_missing_plugin_is_not_met_silently` | grün |
| QA-0.1.0-018 | Integration (Mustache-Lint) | mittel | `templates/console.mustache` | `role="switch"` auf `<button>` ist laut HTML-Validator unzulässig | behoben | Toggle-Button mit `aria-pressed`; Unit- und Behat-Tests angepasst |
| QA-0.1.0-019 | Barrierefreiheit (axe, Behat) | hoch | `templates/console.mustache` | Badge mit weißer Schrift auf `#ced4da`, Kontrast 1,49:1 | behoben | `text-bg-success` bzw. `text-bg-secondary` (Textfarbe passend zum Hintergrund) |
| QA-0.1.0-020 | End-to-End (Behat) | hoch | `lang/*/local_ltqconsole.php` | Formularüberschrift und Absende-Button gleich benannt („Record approval“), Behat und Screenreader treffen den Aufklapp-Link statt des Buttons; Freigaben ließen sich so nicht erfassen | behoben | Überschrift „New approval“ bzw. „Neue Freigabe“; Behat `approvals.feature` lokal grün |
| QA-0.1.0-021 | End-to-End (Behat) | mittel | `tests/behat/permissions.feature` | Szenarien riefen Fehlerseiten direkt auf; Moodle-Behat wertet Ausnahmen als Testfehler | behoben | Prüfung über fehlende Navigationseinträge; Rechteprüfung der Web Services bleibt in PHPUnit |
| QA-0.1.0-022 | Integration (Grunt) | mittel | `amd/build/*` | Build mit Ersatzwerkzeug erzeugt, weicht vom Moodle-Grunt ab | behoben | Neu gebaut mit Moodle-Grunt aus der Lockfile-Version |

## 5 Runden

- Runde 1 (2026-11-30): Erstlauf als Review. PHPUnit 54 Tests, 332 Assertions grün; phpcs 0/0; 17 Befunde (1 hoch, 7 mittel, 9 niedrig). Release blockiert wegen QA-0.1.0-001.
- Runde 2 (2026-11-30): Nachtest nach Patches für QA-0.1.0-001 bis -010 und -014 bis -017. PHPUnit 81 Tests, 447 Assertions grün; Gegenprobe `core_cache_testsuite` 111 Tests grün; phpcs moodle-extra 0 Fehler, 0 Warnungen; Upgrade-Schritt und Datenbankschema auf der Entwicklungsinstanz geprüft; Installation (PHPUnit-Init) und Deinstallation (`uninstall_plugin()`, Tabellenliste vor und nach) per PHPUnit-Test; AMD-Modul mit ESLint geprüft und neu gebaut; Gherkin der 7 Feature-Dateien geparst. Behat nicht ausgeführt.
- Runde 3 (2026-11-30): erster CI-Lauf (moodle-plugin-ci, Moodle 5.3, MariaDB 11.4, Chrome). Mustache-Lint, Grunt und Behat rot: 14 Szenarien, 5 fehlgeschlagen. Neue Befunde QA-0.1.0-018 bis -022, alle behoben. Lokaler Nachtest: PHPUnit 81 Tests grün, phpcs 0/0, Behat ohne JavaScript 4 Szenarien grün. Nachtest der JavaScript-Szenarien und der Matrix 5.1 bis 5.3 in der CI.
- Runde 4 (2026-11-30): CI-Nachtest auf Commit d29721a. Alle 6 Kombinationen (Moodle 5.1, 5.2, 5.3 x PostgreSQL 17 und MariaDB 11.4, PHP 8.2 bis 8.4) grün: PHP-Lint, moodle-cs, PHPDoc, Validierung, Savepoints, Mustache-Lint, Grunt, PHPUnit, Behat mit Chrome einschließlich JavaScript-Szenarien und axe-Prüfung. Dokumentationsprüfung grün. Keine offenen Befunde der Stufen kritisch, hoch oder mittel; offen bleiben nur die zurückgestellten niedrigen Befunde QA-0.1.0-011 bis -013 sowie die Teile von -010 (manuelle Screenreader-Prüfung) und -016 (Paginierung).

## 6 Risikoakzeptanzen

Keine. Es sind keine Befunde der Stufe mittel offen.

## 7 Freigabe

Keine Freigabe: Inkrement 1, kein Release. Grundlage für den späteren Freigabebericht (US-E19-013/AK4) ist dieser Bericht mit einer weiteren Runde.

### Offene Punkte

- Behat-Lauf aller 14 Szenarien, einschließlich `@accessibility` (axe), sobald ein WebDriver verfügbar ist.
- Testmatrix in CI: Moodle 5.1 und 5.2 (ADR-0029, `$plugin->supported = [501, 503]`) sowie MariaDB und MySQL; das Erst-Insert-Verhalten bei Indexkonflikt in Transaktionen dort nachweisen.
- Manuelle Prüfung mit Screenreader (NVDA, VoiceOver) für Schalter, Bestätigungsdialog und Rücksprung nach dem Schalten.
- Lastprofil der Flag-Auflösung mit einem verteilten Cache-Store (Redis) statt Datei-Store.
- Zurückgestellte Befunde QA-0.1.0-011, -012, -013 und Rest von -016 (Paginierung, Bereinigung verwaister Flags) im Backlog.
- Dokumentation: Widerspruch 07 Abschnitt 5 ("Pseudonym statt Name" für `responsible`) zur Vorgabe "Funktionsbezeichnung" klären.

### Nächste Schritte

1. Behat-Lauf in CI mit WebDriver; Ergebnisse als Runde 3 in diesem Bericht.
2. CI-Matrix 5.1, 5.2, 5.3 mit PostgreSQL, MariaDB und MySQL aufsetzen.
3. Backlog-Tickets für QA-0.1.0-011, -012, -013 und -016 (Rest) anlegen; -012 zusammen mit US-E25-003.
4. Inkrement 2 der Steuerkonsole (Presets) auf dem korrigierten Flag-Dienst aufbauen.
