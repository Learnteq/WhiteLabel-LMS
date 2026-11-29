# Phase 5: Prüfprotokoll der Faktenaussagen zum Moodle-Kern

Stand: 2026-11-14 · Status: abgeschlossen · Rolle: adversariale Faktenprüfung · Prüfgegenstand: [Architekturübersicht](00-architektur-uebersicht.md) bis [Aufwand und Releaseplan](08-aufwand-und-releaseplan.md), [ADR-0011](../adr/0011-praefix-und-komponentenschnitt.md) bis [ADR-0024](../adr/0024-datenmodell-und-api-konventionen.md), [Moodle-Versionsfakten](data/moodle-versionsfakten.md)

## 1 Vorgehen

- Prüfquelle ist ausschließlich der Quellcode von github.com/moodle/moodle in den Zweigen MOODLE_500_STABLE, MOODLE_501_STABLE, MOODLE_502_STABLE, MOODLE_503_STABLE und main (Abruf 2026-11-14). Geprüft wurde je Aussage, ob die genannte Klasse, Datei, Methode, Einstellung oder Konstante im genannten Zweig existiert und das Behauptete tut. Wo ein Dokument keinen Zweig nennt, wurden alle fünf Zweige geprüft.
- Klassenverweise wurden über den Namensraum auf den Dateipfad abgebildet (`core\x\y` auf lib/classes/x/y.php, `core_ai\x` auf ai/classes/x.php usw., ab 5.1 mit Präfix `public/`) und in den Dateibäumen aller fünf Zweige gesucht. Dateipfade und Template-Namen wurden ebenso abgeglichen. Methoden, Konstanten, Standardwerte und Zeilenangaben wurden im Dateiinhalt geprüft.
- Story-IDs wurden gegen die Story-Liste der Phase 1 geprüft, Anforderungs-IDs gegen die Anforderungs-Checkliste.
- Ergebnis je Aussage: **bestätigt** (Beleg gefunden, Aussage unverändert), **korrigiert** (Aussage im Dokument geändert, Abschnitt 3), **Annahme** (im Kern nicht prüfbar; im Dokument als Annahme gekennzeichnet oder mit externer Quelle belegt).

## 2 Ergebnis in Zahlen

| Bereich | geprüft | bestätigt | korrigiert | Annahme |
|---|---|---|---|---|
| Versionen, PHP, Datenbanken, public-Verzeichnis, Composer | 12 | 12 | 0 | 0 |
| Hooks API | 16 | 15 | 1 | 0 |
| Output API, Renderer, Templates, Bootstrap, Design System, React, Farbmodus | 20 | 18 | 2 | 0 |
| AI Subsystem | 20 | 17 | 3 | 0 |
| Report Builder | 5 | 4 | 1 | 0 |
| Betrieb, Sicherheit, Privacy, Datenmodell | 20 | 19 | 1 | 0 |
| Lizenzen genannter Werkzeuge und Komponenten | 6 | 2 | 0 | 4 |
| Story- und Anforderungs-IDs, Architekturregeln | 2 | 2 | 0 | 0 |
| **Summe** | **101** | **89** | **8** | **4** |

Story-IDs: 333 verschiedene IDs in Phase 5 und ADR-0011 bis ADR-0024, alle in der Story-Liste vorhanden. Anforderungs-IDs: 58 verschiedene, alle in der Checkliste vorhanden.

## 3 Korrekturen

| Nr. | Dokument | Bisherige Aussage | Befund im Kern | Beleg |
|---|---|---|---|---|
| K-01 | ADR-0012 (Kontext, Hooks API); 01, Abschnitt 9 (Kompatibilitätstabelle) | `hook\manager::is_deprecated_plugin_callback()` ist ab 5.1 entfernt | In 5.0 nutzbar (veraltet, `debugging()`), in 5.1 nur noch als Rumpf mit Attribut `deprecated(final: true)`, dessen Aufruf eine `coding_exception` auslöst; erst ab 5.2 entfernt | github.com/moodle/moodle, Zweig MOODLE_500_STABLE, Pfad lib/classes/hook/manager.php; Zweig MOODLE_501_STABLE, Pfade public/lib/classes/hook/manager.php und public/lib/classes/deprecation.php; Zweig MOODLE_502_STABLE, Pfad UPGRADING.md (Abschnitt 5.2) |
| K-02 | 01, Abschnitt 9; 02, Abschnitt 2 | Bootstrap in 5.1 und 5.2 „5.3.x“ bzw. „im Theme“, nicht einzeln geprüft [A] | Bootstrap 5.3.3 in 5.0, 5.1 und 5.2; 5.3.8 in 5.3 und main. Annahme durch Fakt ersetzt | github.com/moodle/moodle, Zweige MOODLE_501_STABLE und MOODLE_502_STABLE, Pfad public/theme/boost/thirdpartylibs.xml (Eintrag scss/bootstrap, Version 5.3.3); Zweig MOODLE_503_STABLE, Pfad lib/thirdpartylibs.xml (Eintrag bundles/bootstrap, Version 5.3.8) |
| K-03 | 02, Abschnitt 3.4 (Override T09 und Absatz „Nicht überschreibbar“) | `core/moremenu` als Override für die flache Primärnavigation in allen Zweigen | Ab 5.3 bindet `theme_boost/navbar` `core/primarymoremenu` ein; Primär- und Sekundärnavigation rendert die React-Komponente `core/nav/Nav` bzw. `core/nav/PrimaryNav`, `core/moremenu_children` bleibt nur als Fallback ohne JavaScript. Override T09 wirkt ab 5.3 nicht mehr auf die sichtbare Navigation; Risiko auf „hoch ab 5.3“ gesetzt, Anpassung ab 5.3 über Tokens und `primary_extend` | github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfade public/theme/boost/templates/navbar.mustache, public/lib/templates/primarymoremenu.mustache, public/lib/js/esm/src/nav/Nav.tsx, public/lib/js/esm/src/nav/PrimaryNav.tsx, UPGRADING.md (Abschnitt 5.3) |
| K-04 | 03, Abschnitt 2.4 (F10); ADR-0017 (Kontext, neuer Faktenpunkt) | `provider::generate_userid()` wird in den Prozessklassen von openai und ollama in 5.3 nicht verwendet | Die gemeinsame Klasse `abstract_processor` aller Kern-Provider (anthropic, azureai, deepseek, gemini, ollama, openai) ruft `generate_userid()` auf; der Hash wird als `user` (openai, ollama) bzw. `metadata.user_id` (anthropic) an den Modell-Endpunkt übertragen. Folge für die Drittlandbewertung (M4) ergänzt; die Entscheidung „eigener Provider ohne Nutzerkennung“ bleibt | github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfade public/ai/classes/provider.php, public/ai/provider/openai/classes/abstract_processor.php, public/ai/provider/ollama/classes/process_generate_text.php, public/ai/provider/anthropic/classes/process_generate_text.php; Zweig MOODLE_500_STABLE, Pfad ai/provider/openai/classes/abstract_processor.php |
| K-05 | 03, Abschnitt 2.4 (F7) | Privacy Provider leert die Felder „Zeile 520 ff.“ | Die Löschmethoden mit `SET prompt = ''` beginnen bei Zeile 411 | github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/ai/classes/privacy/provider.php |
| K-06 | 03, Abschnitt 2.3 (Token-Spalten) | Token- und Kursspalten in `ai_action_register` ab 5.3 | Bestätigt, präzisiert: Bis 5.2 stehen `prompttokens` und `completiontoken` in den Tabellen `ai_action_generate_text`, `ai_action_summarise_text`, `ai_action_explain_text`; 5.3 verlegt sie als `prompttokens`, `completiontokens` in `ai_action_register` und ergänzt `courseid` | github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad lib/db/install.xml bzw. public/lib/db/install.xml |
| K-07 | ADR-0016 (Kontext); 03, Abschnitt 3.2 (EP-11) | `get_report_datasources()` in public/reportbuilder/classes/local/helpers/report.php | Die Methode ist `core_reportbuilder\manager::get_report_datasources()`; die Suche über `core_component::get_component_classes_in_namespace(null, 'reportbuilder\datasource')` steht in Zeile 137 von manager.php | github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/reportbuilder/classes/manager.php |
| K-08 | 04, Abschnitt 4.4 (BigBlueButton) | Der Standardwert von `server_url` zeigt auf einen Testserver eines Drittanbieters | `server_url` und `shared_secret` sind ab Werk leer; die Konstante `DEFAULT_SERVER_URL` dient nur dazu, Zugangsdaten des Testservers als ungültig zu erkennen (`server_credentials_invalid()`). Die Empfehlung (Werte per erzwungener Einstellung setzen) bleibt | github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad mod/bigbluebuttonbn/classes/local/config.php bzw. public/mod/bigbluebuttonbn/classes/local/config.php |

## 4 Geprüfte Aussagen

### 4.1 Versionen, PHP, Datenbanken, public-Verzeichnis, Composer

| Nr. | Aussage (Fundstelle) | Ergebnis | Beleg |
|---|---|---|---|
| P-001 | Aktuelle Releases 5.0.12, 5.3.1 und 6.0dev (Versionsfakten, 04) | bestätigt | github.com/moodle/moodle, Zweig MOODLE_500_STABLE, Pfad version.php; Zweig MOODLE_503_STABLE, Pfad public/version.php; Zweig main, Pfad public/version.php |
| P-002 | PHP mindestens 8.2.0 für 5.0 und 5.1, 8.3.0 für 5.2 und 5.3 (Versionsfakten, ADR-0012, 06) | bestätigt | Zweig main, Pfad public/admin/environment.xml (Einträge 5.0 bis 5.3) |
| P-003 | PostgreSQL 14/15/16/17, MariaDB 10.11.0 bzw. 11.4.0, MySQL 8.4 als Untergrenzen (Versionsfakten, 06, ADR-0023) | bestätigt | Zweig main, Pfad public/admin/environment.xml |
| P-004 | Upgrade-Voraussetzung 4.2.3 für 5.0 und 5.1, 4.4 für 5.2 und 5.3 (06, ADR-0023) | bestätigt | Zweig main, Pfad public/admin/environment.xml (Attribut `requires`) |
| P-005 | Keine PHP-Obergrenze in environment.xml, composer.json und setuplib.php für 5.x (06, ADR-0023) | bestätigt | Zweig main, Pfad public/admin/environment.xml (Einschränkungen `restrict_php_version_*` nur bis 4.5); Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad composer.json (`"php": ">=8.2.0"` bzw. `">=8.3.0"`) |
| P-006 | Kern-CI fährt PHP 8.4 als „highest PHP supported version“, MySQL mit kleinster PHP-Version, PostgreSQL in der Mindestversion (06, ADR-0023) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfad .github/workflows/push.yml |
| P-007 | public-Verzeichnis ab 5.1, `"haspublicdir": true` in composer.json (ADR-0012, 02, 00) | bestätigt | Zweige MOODLE_501_STABLE bis main, Pfad composer.json; Zweig MOODLE_500_STABLE ohne Eintrag |
| P-008 | public/config.php lädt die config.php des Wurzelverzeichnisses (ADR-0012) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/config.php |
| P-009 | `$CFG->root` ab 5.1 (ADR-0012, 01) | bestätigt | Zweig MOODLE_501_STABLE, Pfad public/lib/setup.php; in Zweig MOODLE_500_STABLE, Pfad lib/setup.php nicht vorhanden |
| P-010 | Kommandozeilenskripte bleiben ab 5.1 unter admin/cli/ im Wurzelverzeichnis (04) | bestätigt | Zweige MOODLE_501_STABLE und MOODLE_503_STABLE, Pfad admin/cli/upgrade.php |
| P-011 | composer.json Typ `moodle-core`, `"provide": {"moodle/lms": "<Version>"}`, main noch `"5.3"` (ADR-0012, 00 K01) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfad composer.json |
| P-012 | `core\composer` als Laufzeitprüfung ab 5.3; ein Kernweg zur Plugin-Installation per Composer ist nicht belegt (ADR-0012) | bestätigt (zweiter Teil als Annahme gekennzeichnet) | Zweig MOODLE_503_STABLE, Pfad public/lib/classes/composer.php; in MOODLE_502_STABLE nicht vorhanden |

### 4.2 Hooks API

| Nr. | Aussage (Fundstelle) | Ergebnis | Beleg |
|---|---|---|---|
| P-013 | Ausgabe-Hooks `before_html_attributes`, `before_standard_head_html_generation`, `before_standard_top_of_body_html_generation`, `before_footer_html_generation`, `before_standard_footer_html_generation`, `after_standard_main_region_html_generation`, `before_http_headers`, `extend_url` ab 5.0 (01, 02, ADR-0016) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfad lib/classes/hook/output/ bzw. public/lib/classes/hook/output/ |
| P-014 | `before_requirejs_config` und `before_import_map_config` erst ab 5.3 (02, ADR-0012, ADR-0016) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/lib/classes/hook/output/; in MOODLE_502_STABLE nicht vorhanden |
| P-015 | `core\hook\email\before_email_to_user` und Listener `composer\composer_di` ab 5.3 (01, ADR-0012) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/lib/classes/hook/email/before_email_to_user.php, public/lib/classes/hook/composer/composer_di.php |
| P-016 | `admin_setting_notification`, `output\before_help_icon_rendered`, `core_user\hook\before_deletion_confirmation_html_generation` nur in main (01, 02, ADR-0012) | bestätigt | Zweig main, Pfade public/lib/classes/hook/admin_setting_notification.php, public/lib/classes/hook/output/before_help_icon_rendered.php, public/user/classes/hook/before_deletion_confirmation_html_generation.php |
| P-017 | 48 Hook-Klassen der Komponenten außerhalb von lib/classes/hook in 5.0 und 5.3 (ADR-0012) | bestätigt | Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Verzeichnisse */classes/hook/ |
| P-018 | Navigation `primary_extend`, `secondary_extend` ab 5.0 (01, 02) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfad lib/classes/hook/navigation/ bzw. public/lib/classes/hook/navigation/ |
| P-019 | `core_user\hook\extend_user_menu`, `extend_default_homepage`, `before_user_deleted`; Hook-Liste in user/classes/hook ohne Hook vor dem Anlegen (01, 04) | bestätigt | Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad user/classes/hook/ bzw. public/user/classes/hook/ |
| P-020 | `core_course\hook\after_form_definition`, `after_form_definition_after_data`, `after_form_validation`, `after_form_submission`, `after_course_created`, `before_course_deleted` (01) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfad course/classes/hook/ bzw. public/course/classes/hook/ |
| P-021 | `core_completion\hook\after_cm_completion_updated`, `core_enrol\hook\after_user_enrolled`, `before_user_enrolment_removed` (01) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfade completion/classes/hook/, enrol/classes/hook/ |
| P-022 | `core\hook\access\after_role_assigned`, `after_role_unassigned`, `core\hook\di_configuration`, `core\hook\after_config` (01) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfad lib/classes/hook/ |
| P-023 | `mod_quiz\hook\attempt_state_changed` (01) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfad mod/quiz/classes/hook/attempt_state_changed.php |
| P-024 | Hook-Manager ruft Callbacks per `call_user_func()` ohne Ausnahmebehandlung und ohne Prüfung, ob das Plugin aktiv ist (00, 03, ADR-0013, ADR-0016) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/lib/classes/hook/manager.php (`dispatch()`) |
| P-025 | Registrierung aus db/hooks.php über den Klassennamen als Zeichenkette ohne Existenzprüfung (ADR-0011) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/lib/classes/hook/manager.php (`add_component_callbacks()`) |
| P-026 | Callbacks über `$CFG->hooks_callback_overrides` abschaltbar (02, 05, ADR-0013) | bestätigt | Zweig MOODLE_500_STABLE, Pfad lib/classes/hook/manager.php; Zweig MOODLE_503_STABLE, Pfad public/lib/classes/hook/manager.php |
| P-027 | `get_hooks_deprecating_plugin_callback()` in allen Zweigen (01) | bestätigt | Zweig MOODLE_500_STABLE, Pfad lib/classes/hook/manager.php |
| P-028 | `is_deprecated_plugin_callback()` ab 5.1 entfernt (ADR-0012, 01) | korrigiert (K-01) | siehe K-01 |

### 4.3 Output API, Renderer, Templates, Bootstrap, Design System, React, Farbmodus

| Nr. | Aussage (Fundstelle) | Ergebnis | Beleg |
|---|---|---|---|
| P-029 | Bootstrap 5.3.3 in 5.0 unter theme/boost/scss/bootstrap (ADR-0012, 02) | bestätigt | Zweig MOODLE_500_STABLE, Pfad theme/boost/thirdpartylibs.xml |
| P-030 | Bootstrap in 5.1 und 5.2 (01, 02) | korrigiert (K-02) | siehe K-02 |
| P-031 | Bootstrap 5.3.8 als npm-Bundle in 5.3 (`"bootstrap": "^5.3.8"`) (ADR-0012, 02) | bestätigt | Zweig MOODLE_503_STABLE, Pfade package.json, lib/thirdpartylibs.xml |
| P-032 | bs4-compat.scss in allen Zweigen, in main mit Vermerk „Final deprecation in 6.0“ (MDL-84465) (02, ADR-0014) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfad theme/boost/scss/moodle/bs4-compat.scss bzw. public/theme/boost/scss/moodle/bs4-compat.scss |
| P-033 | Bootstrap-Mixins für Farbmodi in 5.0 bis 5.2 vorhanden (ADR-0012) | bestätigt | Zweig MOODLE_500_STABLE, Pfad theme/boost/scss/bootstrap/mixins/_color-mode.scss |
| P-034 | `@moodlehq/design-system` ^2.1, `react` und `react-dom` ^19.1 ab 5.2; Design System ^5.3.0 in 5.3 (ADR-0012, 02) | bestätigt | Zweige MOODLE_502_STABLE und MOODLE_503_STABLE, Pfad package.json |
| P-035 | MDS in 5.2 als SCSS-Tokens, in 5.3 zusätzlich CSS-Variablen und Komponenten (02, ADR-0014) | bestätigt | Zweig MOODLE_502_STABLE, Pfad public/theme/boost/scss/design-system/tokens/scss/; Zweig MOODLE_503_STABLE, Pfade lib/bundles/design-system/scss/tokens/_index_css_vars.scss, lib/bundles/design-system/js/components/ |
| P-036 | React 19.2.4 und Design System 5.3.0 als Bundle in 5.3 (02) | bestätigt | Zweig MOODLE_503_STABLE, Pfad lib/thirdpartylibs.xml |
| P-037 | React-Infrastruktur `react_autoinit` und `mustache_react_helper` ab 5.2 (02, ADR-0015, 00 K02) | bestätigt | Zweig MOODLE_502_STABLE, Pfade public/lib/js/esm/src/react_autoinit.ts, public/lib/classes/output/mustache_react_helper.php |
| P-038 | `core\output\react_component_renderable` (Interface) und `html_writer::react_component()` ab 5.3 (01, ADR-0012) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/lib/classes/output/react_component_renderable.php, public/lib/classes/output/html_writer.php |
| P-039 | `block_timeline` ab 5.3 in React ohne templates/ (02, ADR-0014) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/blocks/timeline/js/esm/; Zweig MOODLE_502_STABLE mit 18 Dateien unter public/blocks/timeline/templates/ |
| P-040 | Primär- und Sekundärnavigation ab 5.3 in React (ADR-0012) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/lib/js/esm/src/nav/Nav.tsx, PrimaryNav.tsx; UPGRADING.md |
| P-041 | Override `core/moremenu` für die Primärnavigation (02, T09) | korrigiert (K-03) | siehe K-03 |
| P-042 | Die übrigen 21 Template-Overrides T01 bis T22 existieren in 5.0 und 5.3 (02); `theme_boost/colour_mode_menu` nur ab 5.3 | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfade lib/templates/, theme/boost/templates/, course/templates/, course/format/templates/, blocks/myoverview/templates/ (ab 5.1 mit public/) |
| P-043 | `theme_boost\colour_mode` nur in 5.3 und main, mit `PREFERENCE = 'theme_boost_colourmode'`, Modi light, dark, auto (02, ADR-0012, ADR-0014) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/theme/boost/classes/colour_mode.php; in MOODLE_500_STABLE bis MOODLE_502_STABLE nicht vorhanden |
| P-044 | Einstellungen `enablecolourmodes` (experimentell, Standard 0) und `defaultcolourmode` (02, ADR-0012) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/theme/boost/settings.php |
| P-045 | Cookie Max-Age ein Jahr, SameSite=Lax; Umschalter nur für angemeldete Nicht-Gäste; Child-Themes über `$THEME->parents` (02) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/theme/boost/classes/colour_mode.php (`get_cookie_attributes()`, `can_choose_mode()`, `is_boost_theme()`) |
| P-046 | `data-bs-theme` über `before_html_attributes`, Auflösung „System folgen“ per Inline-Skript über `before_standard_head_html_generation` (02, ADR-0014) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/theme/boost/classes/hook_listener.php |
| P-047 | Noto Sans und Noto Sans JP lokal mit OFL 1.1 ab 5.3; Font Awesome 6.7.2 in allen Zweigen (02, ADR-0014) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/theme/boost/thirdpartylibs.xml, public/theme/boost/fonts/, lib/thirdpartylibs.xml; Zweig MOODLE_500_STABLE, Pfad theme/boost/thirdpartylibs.xml |
| P-048 | Boost-Layouts drawers, columns1, columns2, login, embedded, maintenance, secure (02) | bestätigt | Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad theme/boost/layout/ bzw. public/theme/boost/layout/ |

### 4.4 AI Subsystem

| Nr. | Aussage (Fundstelle) | Ergebnis | Beleg |
|---|---|---|---|
| P-049 | Nur vier Actions `generate_text`, `generate_image`, `summarise_text`, `explain_text` in 5.0 bis main (03, ADR-0017) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfad ai/classes/aiactions/ bzw. public/ai/classes/aiactions/ |
| P-050 | Kern-Provider: 5.0 azureai, ollama, openai; 5.1 zusätzlich deepseek; 5.2 zusätzlich awsbedrock, gemini; 5.3 zusätzlich anthropic; main wie 5.3 (03, Versionsfakten, ADR-0017) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfad ai/provider/ bzw. public/ai/provider/ |
| P-051 | Kern-Placements courseassist und editor in allen Zweigen (03, Versionsfakten) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfad ai/placement/ bzw. public/ai/placement/ |
| P-052 | Vier Hooks des Subsystems, darunter `before_provider_disabled` und `before_provider_deleted` (03, 01) | bestätigt | Zweige MOODLE_500_STABLE bis main, Pfad ai/classes/hook/ bzw. public/ai/classes/hook/ |
| P-053 | Fehlerklassen `core_ai\error\*` ab 5.1 (03) | bestätigt | Zweig MOODLE_501_STABLE, Pfad public/ai/classes/error/ (6 Dateien); in MOODLE_500_STABLE nicht vorhanden |
| P-054 | Keine Events des Subsystems (03, ADR-0017) | bestätigt | Zweige MOODLE_500_STABLE bis main, kein Verzeichnis ai/classes/event/ |
| P-055 | `manager::process_action()`, `store_action_result()`, Antwortklasse fest `core_ai\aiactions\responses\response_<action>`, Prozessor `process_<action>` im Provider-Namensraum (03, ADR-0017) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/ai/classes/manager.php |
| P-056 | `process_base::process()` ruft in Zeile 53 zuerst `is_request_allowed()` (03, 00) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/ai/classes/process_base.php |
| P-057 | `provider` mit abstraktem `get_action_list()`, öffentlichem, nicht finalem `is_request_allowed()`, `is_provider_configured()`, `add_authentication_headers()` (03) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/ai/classes/provider.php |
| P-058 | `is_action_enabled_in_context()`, `get_placements_available_in_context()`, `get_enabled_placements()` ab 5.1; `get_action_detail()` ab 5.3 (03) | bestätigt | Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE, Pfad ai/classes/manager.php bzw. public/ai/classes/manager.php |
| P-059 | Schalter `enableaitools` (Kurs, Aktivität) und `enabledaiactions` ab 5.1 (03, ADR-0017) | bestätigt | Zweige MOODLE_500_STABLE und MOODLE_501_STABLE, Pfad lib/db/install.xml bzw. public/lib/db/install.xml |
| P-060 | `moodle_page::set_ai_visibility_hint()` ab 5.2 (03, ADR-0017) | bestätigt | Zweig MOODLE_502_STABLE, Pfad public/lib/pagelib.php; in MOODLE_501_STABLE nicht vorhanden |
| P-061 | Token- und Kursspalten im Aktionsregister, Aufgabe `backfill_action_courseid` ab 5.3 (03, ADR-0017) | korrigiert, präzisiert (K-06) | siehe K-06; Zweig MOODLE_503_STABLE, Pfad public/ai/classes/task/backfill_action_courseid.php |
| P-062 | Kursbericht `report_aiusage` ab 5.3; Systemberichte `usage` und `policy_acceptance` (03, ADR-0006) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/report/aiusage/, public/ai/classes/reportbuilder/local/systemreports/ |
| P-063 | Admin-Kategorie `ai` ohne Ausblende-Bedingung (Zeile 66), anders als `badges`; Kategorie `aireports` unter Berichte (03, ADR-0016) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/admin/settings/top.php, public/admin/settings/ai.php |
| P-064 | `get_config()` berücksichtigt `$CFG->forced_plugin_settings` (Zeile 1034); Provider-Formular bietet nur Provider ohne Einstellung `disabled` an (03, ADR-0017) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/lib/moodlelib.php, public/lib/classes/plugininfo/aiprovider.php (`get_enabled_plugins()`, `uninstall_cleanup()`), public/ai/classes/form/ai_provider_form.php |
| P-065 | KI-Abschnitt in Kurs- und Aktivitätsformular nur mit verfügbarem Placement und aktiver Provider-Instanz (Zeilen 418 und 669 ff.) (03) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/course/edit_form.php, public/course/moodleform_mod.php |
| P-066 | Kurs-Placement hängt an `before_footer_html_generation` und `after_http_headers` (03) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/ai/placement/courseassist/db/hooks.php |
| P-067 | Kern-Provider übertragen keinen Nutzer-Hash (03, F10) | korrigiert (K-04) | siehe K-04 |
| P-068 | Privacy Provider leert `prompt` und Inhaltsfelder, Registerzeile bleibt (03, ADR-0017) | korrigiert, Zeilenangabe (K-05) | siehe K-05 |

### 4.5 Report Builder

| Nr. | Aussage (Fundstelle) | Ergebnis | Beleg |
|---|---|---|---|
| P-069 | `core_reportbuilder\datasource`, `system_report`, statisches `local\report\base::is_available()` (01, ADR-0013) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/reportbuilder/classes/datasource.php, public/reportbuilder/classes/system_report.php, public/reportbuilder/classes/local/report/base.php |
| P-070 | Datenquellen werden über den Namensraum `reportbuilder\datasource` gefunden (01) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/reportbuilder/classes/manager.php, Zeile 137 |
| P-071 | Fundstelle der Datenquellensuche in local/helpers/report.php (ADR-0016, 03 EP-11) | korrigiert (K-07) | siehe K-07 |
| P-072 | Ereignisse für Bericht, Zielgruppe, Zeitplan, aber keines für den Download (07, F-D09) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/reportbuilder/classes/event/ (10 Ereignisklassen, darunter `report_viewed`, keine Download-Klasse) |
| P-073 | Web Services `core_reportbuilder_list_reports`, `core_reportbuilder_retrieve_report` (07, F-D10) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/lib/db/services.php; Zweig MOODLE_500_STABLE, Pfad reportbuilder/classes/external/reports/retrieve.php |

### 4.6 Betrieb, Sicherheit, Privacy, Datenmodell

| Nr. | Aussage (Fundstelle) | Ergebnis | Beleg |
|---|---|---|---|
| P-074 | `upgrade.php` mit `--non-interactive`, `--is-pending` (Exit 2), `--is-maintenance-required` (Exit 2 bzw. 3), Abbruch `downgradedcore` (04, 00) | bestätigt | Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad admin/cli/upgrade.php |
| P-075 | `cron.php` mit `--keep-alive`, `--disable-wait`, `--enable`; `maintenance.php` mit `--enable`, `--enablelater`, `--disable`; `adhoc_task.php` mit `--execute`, `--keep-alive`, `--ignorelimits` (04) | bestätigt | Zweig MOODLE_503_STABLE, Pfade admin/cli/cron.php, admin/cli/maintenance.php, admin/cli/adhoc_task.php |
| P-076 | `task_adhoc_concurrency_limit` in `get_next_adhoc_task()` (04) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/lib/classes/task/manager.php |
| P-077 | config-dist.php: `xsendfile`, `dboptions['readonly']`, `postgres_lock_factory`, `session_redis_encrypt`, geteilte `tempdir`, `cachedir`, `backuptempdir`, knotenlokales `localcachedir`, `sslproxy`, `adhoctaskagewarn` 10 Minuten und `adhoctaskageerror` 4 Stunden, `alternative_file_system_class` (04, 00, ADR-0018) | bestätigt | Zweig MOODLE_503_STABLE, Pfad config-dist.php |
| P-078 | Kern-Cache-Stores apcu, file, redis, session, static in 5.0 und 5.3 (04) | bestätigt | Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad cache/stores/ bzw. public/cache/stores/ |
| P-079 | `tool_installaddon`, `tool_replace`, `repository_nextcloud`, `tool_generator` mit `maketestplan.php` und `testplan.template.jmx` (04) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/admin/tool/installaddon, public/admin/tool/replace, public/repository/nextcloud, public/admin/tool/generator |
| P-080 | `quiz/autosaveperiod` Standard 60 Sekunden (04) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/mod/quiz/settings.php |
| P-081 | `\core\session\manager::kill_user_sessions()` (04) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/lib/classes/session/manager.php |
| P-082 | BigBlueButton-Standardwert zeigt auf Testserver (04) | korrigiert (K-08) | siehe K-08 |
| P-083 | Inline-Skripte über `html_writer::script()` ohne Nonce, u. a. `M.cfg` mit `sesskey` und `jsenabled` (02, 05, ADR-0022) | bestätigt | Zweig MOODLE_503_STABLE, Pfad public/lib/classes/output/requirements/page_requirements_manager.php |
| P-084 | Keine CSP-Einstellung im Kern (05, ADR-0022) | bestätigt | Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad admin/settings/security.php bzw. public/admin/settings/security.php |
| P-085 | `\core\encryption` mit libsodium, `secretdataroot`, `nokeygeneration`; `passwordpeppers` mit Entropieprüfung (05, ADR-0022) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/lib/classes/encryption.php, public/lib/classes/authentication/password.php, config-dist.php |
| P-086 | `loglifetime` Standard 0; MathJax von cdn.jsdelivr.net; Push über `https://messages.moodle.net` (05, ADR-0022) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/admin/tool/log/store/standard/settings.php, public/message/output/airnotifier/classes/manager.php (`AIRNOTIFIER_PUBLICURL`); Zweig MOODLE_500_STABLE, Pfad filter/mathjaxloader/settings.php |
| P-087 | Kernlizenz `GPL-3.0-or-later` in composer.json; Lizenzverteilung in thirdpartylibs.xml (51 MIT, 10 BSD, 10 Apache, 1 Apache 2.0, 4 LGPL, 3 PHP, 3 GPL, 1 MPL, 1 BSD/LGPL) (05, ADR-0021) | bestätigt | Zweig MOODLE_503_STABLE, Pfade composer.json, public/lib/thirdpartylibs.xml |
| P-088 | axe-core 4.10.2 in 5.0, 4.13.0 in 5.3, MPL 2.0 (06) | bestätigt | Zweig MOODLE_500_STABLE, Pfad lib/thirdpartylibs.xml; Zweig MOODLE_503_STABLE, Pfad public/lib/thirdpartylibs.xml |
| P-089 | Plugin-Namensregel: Aktivitätsmodule ohne Unterstrich, andere Typen mit; Tabellennamen höchstens 53, Feldnamen 63, `char` 1333 Zeichen (ADR-0011, ADR-0024, 07) | bestätigt | Zweig MOODLE_500_STABLE, Pfade lib/classes/component.php (`is_valid_plugin_name()`), lib/xmldb/xmldb_table.php; Zweig MOODLE_503_STABLE, Pfad public/lib/xmldb/xmldb_field.php |
| P-090 | `local`-Plugins nicht deaktivierbar (`plugintype_supports_disabling()` liefert `false`, nicht überschrieben); `task_base::is_component_enabled()` (ADR-0011, ADR-0013, 01) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/lib/classes/plugininfo/base.php, public/lib/classes/plugininfo/local.php, public/lib/classes/task/task_base.php |
| P-091 | DDL ohne Fremdschlüssel-Constraints (`$foreign_keys = false`, von keinem Generator überschrieben) (07, ADR-0024) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/lib/ddl/sql_generator.php, public/lib/ddl/postgres_sql_generator.php, public/lib/ddl/mysql_sql_generator.php |
| P-092 | Router lädt API-Routen aus `<komponente>\route\api`; Dataformats csv, excel, html, json, ods, pdf; Bewertungsexport ods, txt, xls, xml; IMS-CC-Konverter; xAPI nur eingehend; Kalender-Token per `sha1()` mit `calendar_exportsalt`; MFA- und Sprachanpassungstabellen; `backup_local_plugin`; 14 Kern-Ereignisse (07, ADR-0024) | bestätigt | Zweig MOODLE_503_STABLE, Pfade public/lib/classes/router/route_loader.php, public/dataformat/, public/grade/export/, public/backup/converter/imscc11/lib.php, public/backup/cc/cc_lib/cc_convert_moodle2.php, public/lib/xapi/classes/handler.php, public/calendar/lib.php, public/admin/tool/mfa/db/install.xml, public/admin/tool/customlang/db/install.xml, public/backup/moodle2/backup_local_plugin.class.php, public/lib/classes/event/; Zweig MOODLE_500_STABLE, Pfad dataformat/ |
| P-093 | Behat-Generator kennt `user preferences` ab 5.0 (06) | bestätigt | Zweig MOODLE_500_STABLE, Pfad lib/behat/classes/behat_core_generator.php |

### 4.7 Lizenzen genannter Werkzeuge und Komponenten

| Nr. | Aussage (Fundstelle) | Ergebnis | Beleg |
|---|---|---|---|
| P-094 | Lizenzen im Kern mitgelieferter Bibliotheken (Bootstrap MIT, React MIT, Font Awesome MIT bzw. OFL, Noto OFL 1.1, axe-core MPL 2.0) (02, 05, 06) | bestätigt | Zweig MOODLE_503_STABLE, Pfade lib/thirdpartylibs.xml, public/lib/thirdpartylibs.xml, public/theme/boost/thirdpartylibs.xml |
| P-095 | Lizenzen der Betriebskomponenten (Valkey, CloudNativePG, Ceph, OpenBao, Grafana, Loki, Forgejo, Lago, Zammad u. a.) (ADR-0019, 04) | Annahme | in ADR-0019 als „Lizenz (Annahme)“ und in 04 als A-5.S01 gekennzeichnet; Prüfung über SBOM und Allowlist |
| P-096 | Lizenzen der Werkzeuge für SBOM, Scans und SAST (05, Abschnitte 6 und 7.5) | Annahme | in 05 als „Lizenz [A]“ bzw. „[A: Lizenzen]“ gekennzeichnet |
| P-097 | Lizenzen der CI- und Testwerkzeuge (06, Abschnitt 15); moodle-plugin-ci ist kein Bestandteil des Kerns | Annahme | in 06 als A-Q06 gekennzeichnet; Angaben zu moodle-plugin-ci mit Quelle github.com/moodlehq/moodle-plugin-ci, nicht im Kern prüfbar |
| P-098 | Lizenzangaben des KI-Pakets und der SaaS-Schicht (GPL-3.0-or-later, AGPL-3.0-or-later, Apache-2.0) sind Festlegungen, keine Fakten über Dritte (03, 05, ADR-0020, ADR-0021) | bestätigt | Empfehlungen [E], konsistent mit composer.json des Kerns (Zweig MOODLE_503_STABLE) |
| P-099 | Valkey-Kompatibilität von `\core\session\redis` und `cachestore_redis` (04, 00) | Annahme | im Kern nicht belegbar; als A-5.S02 gekennzeichnet |

### 4.8 Story-IDs, Anforderungs-IDs, Architekturregeln

| Nr. | Prüfung | Ergebnis | Beleg |
|---|---|---|---|
| P-100 | Alle 333 Story-IDs und 58 Anforderungs-IDs existieren | bestätigt | Story-Liste der Phase 1, Anforderungs-Checkliste |
| P-101 | Clean Core, KI-Trennung, ADR-0001 bis ADR-0010: keine Lösung ändert Kerndateien; Kern-KI-Sperre nur über `forced_plugin_settings` (ADR-0006); Theme und Kern-Plugins referenzieren weder `ltqai` noch `core_ai` (nur Schicht 4 nutzt das AI Subsystem); KI-Beiträge nur über neutrale Registrierung (ADR-0004, ADR-0016); Präfixe `ltq` und `ltqai` ohne weiteren Unterstrich im Komponentennamen (ADR-0011) | bestätigt | 00, 01 (Schichtenregel und Namensregister), 03, ADR-0011, ADR-0016, ADR-0017; Mechanismen belegt in P-024, P-025, P-064 |

## 5 Offene Punkte aus der Prüfung

| Nr. | Punkt | Empfehlung |
|---|---|---|
| OP-5.FP01 | Ab 5.3 lässt sich die Primär- und Sekundärnavigation nicht mehr per Mustache-Override gestalten (K-03). Betroffen sind US-E02-004 und Teile von T01. | Im Theme-Spike prüfen, ob Tokens und `primary_extend` die Story auf 5.3 erfüllen; sonst Upstream-Vorschlag für Konfigurierbarkeit der React-Navigation. |
| OP-5.FP02 | Kern-Provider übertragen einen Nutzer-Hash an den Modell-Endpunkt (K-04). | In der Drittlandbewertung und im Verarbeitungsverzeichnis des KI-Pakets aufnehmen; beim Freischalten von Kern-Providern im Protokoll ausweisen. |
