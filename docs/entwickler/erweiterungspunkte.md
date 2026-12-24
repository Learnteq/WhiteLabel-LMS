# Erweiterungspunkte für Entwickler

Stand: 2026-12-23 · Story: US-E28-011 · Grundlage: [ADR-0016](../adr/0016-neutrale-erweiterungspunkte.md) (Status vorgeschlagen), [Phase 5, Abschnitt 3](../phase-5/03-ki-erweiterungspunkte.md) · Versionen: Moodle 5.1 bis 5.3 ([ADR-0029](../adr/0029-versionsmatrix-ohne-5-0-und-matrix-rueckfallweg.md))

Beschrieben sind nur Punkte, die im Code vorhanden sind. Verbindlich sind die Signaturen in [erweiterungspunkte-signaturen.json](erweiterungspunkte-signaturen.json); die Tabellen und Beispiele hier erklären sie.

## Stabilität

| Status | Zusage |
|---|---|
| stabil | Signatur und Payload ändern sich nur abwärtskompatibel innerhalb einer Hauptversion der Suite. Entfernen erst nach mindestens einem Release mit Deprecation-Hinweis. |
| experimentell | Kann sich mit jedem Nebenrelease ändern; Änderungen stehen im Changelog. |
| veraltet | Deprecation-Hinweis ist gesetzt, Entfernen ab dem folgenden Release möglich. |
| Kern | Folgt der Deprecation-Policy von Moodle. |
| nicht festgelegt | Die Dokumente ordnen dem Punkt keine Stufe zu. Keine Zusage, bis eine Entscheidung vorliegt. |

Zur Zeit ist kein Punkt experimentell oder veraltet.

## Beispiel-Plugin und Vertragstests

`local_ltqexample` liegt unter [devkit/local/ltqexample](../../devkit/local/ltqexample/db/hooks.php). Es ist ein Testwerkzeug und wird nicht ausgeliefert (das Installationsskript übernimmt nur `moodle/`). Zum Ausprobieren in einer Entwicklungsinstanz nach `local/ltqexample` kopieren. Es hat keine harten Abhängigkeiten, weil der Hook-Manager Callbacks fremder, nicht installierter Hooks nie aufruft.

Zwei Prüfungen:

1. `php docs/tools/check_extension_points.php` vergleicht ohne Moodle die Signaturen mit der eingecheckten Datei und meldet Hooks und Web Services, die hier nicht genannt sind.
2. PHPUnit `devkit/local/ltqexample/tests/contract_test.php` prüft die echten Registrierungen und die Inhalts-API auf allen Versionen der CI-Matrix.

## Übersicht

| ID | Punkt | Art | Status | Beispiel in `local_ltqexample` |
|---|---|---|---|---|
| EP-01 | `theme_ltq\hook\region_extend` | eigener Hook | nicht festgelegt | keines |
| EP-02 | `theme_ltq\hook\slot_content` | eigener Hook | stabil | `hook_callbacks::slot_content` |
| EP-03 | `local_ltqbuilder\hook\block_registration`, `local_ltqbuilder\block\base` | eigener Hook, Basisklasse | stabil | `hook_callbacks::block_types`, `builder\quote` |
| EP-04 | TinyMCE-Plugin (Plugintyp `tiny`) | Kern | Kern | keines |
| EP-05 | Ereignisse, `local_ltqconsole\event\documented` | Kern plus Schnittstelle | stabil | keines |
| EP-06, EP-09 | Inhalts-API mit Kompetenzkennungen | Web Services, PHP-API | stabil | Vertragstest |
| EP-07 | Feldprofile | PHP-API | stabil | Vertragstest |
| EP-08 | Metadaten und Herkunft, `local_ltqcontent\hook\provenance_values` | PHP-API, Web Services, eigener Hook | stabil | `hook_callbacks::provenance_values` |
| EP-11 | `local_ltqaudit\hook\report_sources` | eigener Hook | nicht festgelegt | keines |
| EP-13 | `local_ltqconsole\hook\feature_registration` | eigener Hook | stabil | `hook_callbacks::features` |
| EP-16 | Persönliche Funktionspräferenzen | Kern | Kern | keines |
| ohne | `local_ltqcompliance\api` | PHP-API | stabil (README des Plugins) | keines |
| ohne | `local_ltqteamview\api\relations` | PHP-API | stabil (README des Plugins) | keines |
| ohne | `block_ltqgrading\hook\source_registration` | eigener Hook | nicht festgelegt | `hook_callbacks::grading_sources` |
| ohne | `tool_ltqmetrics\hook\metrics_collection` | eigener Hook | nicht festgelegt | `hook_callbacks::metrics` |
| ohne | `tool_ltqpresets\hook\offonly_registration` | eigener Hook | nicht festgelegt | `hook_callbacks::offonly` |
| ohne | `local_ltqa11y\hook\known_limitations` | eigener Hook | nicht festgelegt | `hook_callbacks::known_limitations` |

## Registrierung an eigenen Hooks

In `db/hooks.php` des eigenen Plugins:

```php
$callbacks = [
    [
        'hook' => \local_ltqconsole\hook\feature_registration::class,
        'callback' => [\local_ltqexample\hook_callbacks::class, 'features'],
    ],
];
```

Ein Fehler in einem Callback darf die Seite nicht abbrechen. Wie weit die übrigen Beiträge erhalten bleiben, steht je Punkt unter "Fehlerverhalten".

## Die Punkte

### EP-01 Ausgaberegionen des Themes

- Signatur: `add(string $component, int $priority, callable $factory): void`. Bisher eine Region: `course_after_sections`.
- Fehlerverhalten: Jeder Beitrag wird einzeln erzeugt; ein Fehler entfernt nur diesen Beitrag.
- Rechte und Feature-Schlüssel prüft der Callback selbst.
- Status: nicht festgelegt. Tests: `theme/ltq/tests/hook/region_extend_test.php`.

### EP-02 Layout-Slots des Themes

- Signatur: `add_content(string $html, string $component, int $priority = 100): void`; lesbar `$hook->slot`, `$hook->page`.
- Slots: `frontpage` (Startseite) und `login` (Anmeldeseite, `CORE_MARKER` markiert die Stelle der Kernausgabe). Höhere Priorität steht vorn, leerer Inhalt wird ignoriert.
- Fehlerverhalten: Scheitert ein Callback, bleibt der ganze Slot leer und die Kernausgabe erscheint.
- Datenschutz: Der Aufrufer prüft Rechte und escaped selbst. Die Anmeldeseite und die Startseite sind ohne Anmeldung sichtbar; keine personenbezogenen Daten ausgeben.
- Status: stabil. Tests: `theme/ltq/tests/hook/slot_content_test.php`.

### EP-03 Blocktypen des Builders

- Signatur: `add_block_type(local_ltqbuilder\block\base $type): bool`.
- Pflichtmethoden der Basisklasse: `get_name()`, `get_version()`, `get_category()`, `get_props_schema()`, `export_for_template()`. Alle weiteren Methoden haben Vorgaben.
- Regeln: Name beginnt mit `<komponente>_`, Klasse liegt in dieser Komponente, Version mindestens 1, Kategorie aus `base::CATEGORIES`, Schema beschreibt ein Objekt. Template `<komponente>/block/<name>`.
- Fehlerverhalten: Jeder Callback hat eine eigene Fehlergrenze; ungültige Typen werden mit Entwicklermeldung abgewiesen.
- Datenschutz: Seiteninhalte sind je nach Seite ohne Anmeldung sichtbar. Dynamische Blöcke prüfen die Rechte der aufrufenden Person.
- Status: stabil. Tests: `local/ltqbuilder/tests/local/registry_test.php`.

### EP-04 Editor-Aktionen und EP-16 Persönliche Präferenzen

Beides sind Mechanismen des Moodle-Kerns ohne eigenen Registrierungspunkt der Suite: TinyMCE-Plugins des Plugintyps `tiny` (Sichtbarkeit über `plugininfo::is_enabled()`) und Nutzerpräferenzen mit dem Callback `extend_navigation_user_settings`. Status: Kern. Datenschutz: eigene Präferenzen und übertragene Editorinhalte gehören in den Privacy Provider des Plugins.

### EP-05 Ereignisse

- Signatur: Ereignisklassen `\<komponente>\event\*` der Events API. Klassen der Suite, die die Schnittstelle `local_ltqconsole\event\documented` umsetzen, liefern `get_other_schema(): array` und `get_catalog_info(): array`.
- Beispiel: Beobachter in `db/events.php` nach der Events API von Moodle.
- Datenschutz: `other` enthält nur Kennungen, Zahlen, Zustände und Schlüssel ([ADR-0024](../adr/0024-datenmodell-und-api-konventionen.md)).
- Status: stabil. Die einzelnen Ereignisklassen und ihre Schemas sind hier nicht aufgeführt und nicht in der Signaturdatei; sie werden gesondert geprüft.

### EP-06 und EP-09 Inhalts-API

- Web Services: `local_ltqcontent_get_course_structure` (`courseid`, `page`, `perpage`), `local_ltqcontent_get_content_text` (`courseid`, `cmids`, `page`, `perpage`). Externer Dienst `ltq_integration` (standardmäßig aus, nur freigegebene Nutzer).
- PHP-API: `\local_ltqcontent\api\content::get_course_structure($courseid, $page, $perpage, $component)` und `get_content_text()`.
- Kompetenzkennungen (EP-09) sind Teil der Antwort; ohne Kompetenzen ist die Liste leer.
- Beispiel:

```php
$result = \local_ltqcontent\api\content::get_course_structure($courseid, 0, 100, 'local_ltqexample');
```

- Datenschutz: Rechteprüfung `local/ltqcontent:read` im Kurs, Feldprofil filtert, jeder Abruf wird protokolliert. Ohne zugewiesenes Profil erhält eine Komponente nur Strukturfelder. Texte können Personenbezug enthalten, den Lehrende hineingeschrieben haben.
- Status: stabil. Tests: `local/ltqcontent/tests/external/external_test.php`.

### EP-07 Feldprofile

- Signatur: `fieldprofile::for_component(string $component): \stdClass`, `fieldprofile::apply($profile, array $data): array`, Katalog `fieldprofile::FIELDS`.
- Beispiel: `$data = fieldprofile::apply(fieldprofile::for_component('local_ltqexample'), $data);`
- Datenschutz: Positivliste. Nicht gelistete Felder werden entfernt; die Kennungen aus `fieldprofile::STRUCTURAL` bleiben immer.
- Status: stabil. Tests: `local/ltqcontent/tests/api/fieldprofile_test.php`.

### EP-08 Metadaten und Herkunft

- Web Services: `local_ltqcontent_get_metadata` (`contextid`), `local_ltqcontent_set_metadata` (`contextid`, `metadata`).
- PHP-API: `\local_ltqcontent\api\metadata` (`get()`, `set()`, `set_provenance()`), `\local_ltqcontent\api\provenance` (`values()`, `options()`).
- Hook: `add_value(string $value, string $title, bool $displayed = false, bool $requiresreview = false): bool`. `$title` ist ein Sprachstring der meldenden Komponente. Jeder Callback hat eine eigene Fehlergrenze.
- Report Builder: Datenquelle `local_ltqcontent\reportbuilder\datasource\content_metadata` (Mechanismus des Kerns, Status Kern).
- Beispiel: `$hook->add_value('example_converted', 'provenance_converted', displayed: true);`
- Datenschutz: Die prüfende Person wird nur als Rolle geführt. "Verfahren" und Lernziele sind Freitext; keine Namen eintragen.
- Status: stabil. Tests: `local/ltqcontent/tests/api/metadata_test.php`, `provenance_test.php`.

### EP-11 Berichtsquellen der Audit-Zentrale

- Signatur: `add(\lang_string $title, string $report, string $capability = '', ?string $feature = null): bool`.
- Fehlerverhalten: Ohne vorhandenes Recht oder mit fremder Klasse wird die Registrierung mit Entwicklerwarnung abgewiesen.
- Einzelheiten: README von `local_ltqaudit`.
- Status: nicht festgelegt. Tests: `local/ltqaudit/tests/local/sources_test.php`.

### EP-13 Feature-Schlüssel

- Signatur: `add_feature(string $key, bool $default = false, array $levels = [CONTEXT_SYSTEM], array $dependencies = [], string $title = '', string $description = '', bool $requiresapproval = false, ?callable $datacounter = null): bool`. Abfrage: `\local_ltqconsole\api\features::enabled($key, $context)`.
- Regeln: Schlüssel `<komponente>` oder `<komponente>:<teil>` der meldenden Komponente. Ein Schlüssel mit Freigabepflicht ist standardmäßig aus.
- Fehlerverhalten: Jeder Callback hat eine eigene Fehlergrenze.
- Beispiel: `$hook->add_feature('local_ltqexample', title: 'pluginname', description: 'feature_desc');`
- Datenschutz: Personenbezogene Auswertungen setzen `requiresapproval` ([ADR-0007](../adr/0007-personenbezogene-auswertungen.md)).
- Status: stabil. Tests: `local/ltqconsole/tests/features_test.php`.

### PHP-API Pflichtschulungen

- Signatur: `\local_ltqcompliance\api::get_validity(int $userid, int $courseid): ?array`, `get_team_assignments(array $userids, int $now): array` (seit 0.1.1).
- Beispiel: `$validity = \local_ltqcompliance\api::get_validity($userid, $courseid);`
- Datenschutz: personenbezogen. Die Methoden prüfen weder Recht noch Freigabe; das ist Aufgabe des Aufrufers.
- Status: stabil. Tests: `local/ltqcompliance/tests/local/team_test.php`, `assignment_test.php`.

### PHP-API Vorgesetztenbeziehung

- Signatur: `\local_ltqteamview\api\relations`, unter anderem `managers_of(int $userid): array`, `members_of(int $managerid): array`, `can_view_member(int $managerid, int $userid): bool` (seit 0.1.1). Vollständig in der Signaturdatei.
- Beispiel: `if (\local_ltqteamview\api\relations::can_view_member($USER->id, $userid)) { ... }`
- Datenschutz: personenbezogen. Kein Feature-Schlüssel wird geprüft; für Anzeigen `can_view_member()` verwenden und den eigenen Schlüssel prüfen.
- Status: stabil. Tests: `local/ltqteamview/tests/local/relations_test.php`.

### Quellen offener Bewertungen

- Signatur: `add_source(block_ltqgrading\local\source\source $source): bool`. Pflichtmethoden: `get_modname()`, `get_capability()`, `get_unit()`, `count_open()`, `get_grading_url()`.
- Regeln: eine Quelle je Aktivitätsmodul; nur aktivierte Module. Jeder Callback hat eine eigene Fehlergrenze.
- Beispiel: `$hook->add_source(new \local_ltqexample\grading\page_source());`
- Datenschutz: nur Anzahlen und Zeitpunkte liefern; Gruppenbeschränkungen beachten.
- Status: nicht festgelegt. Tests: `blocks/ltqgrading/tests/local/finder_test.php`.

### Metriken

- Signatur: `gauge(string $name, string $help, int|float $value, array $labels = []): bool`, `counter()` ebenso.
- Regeln: Name beginnt mit `ltq_`, Zähler enden auf `_total`, höchstens 5 Labels und 200 Reihen. Ein Fehler entfernt nur die Metriken dieser Komponente.
- Beispiel: `$hook->gauge('ltq_example_info', 'Example metric of the extension points.', 1);`
- Datenschutz: Personenbezogene Labelnamen und Werte werden abgewiesen; nur Aggregate melden.
- Status: nicht festgelegt. Tests: `admin/tool/ltqmetrics/tests/hook/metrics_collection_test.php`.

### Funktionen, die Presets nur ausschalten dürfen

- Signatur: `add_offonly(string $componentorkey): void`.
- Fehlerverhalten: Scheitert ein Callback, behandeln Presets alles als nur ausschaltbar.
- Beispiel: `$hook->add_offonly('local_ltqexample');`
- Datenschutz: keine personenbezogenen Daten.
- Status: nicht festgelegt. Tests: `admin/tool/ltqpresets/tests/local/hardening_test.php`.

### Bekannte Einschränkungen der Barrierefreiheit

- Signatur: `add_limitation(string $component, string $title, string $description, string $reason = 'noncompliance', string $alternative = ''): bool`; `get_lang(): string`.
- Fehlerverhalten: keine eigene Fehlergrenze je Callback; Auslösung nur, wenn eine Administratorin einen Vorschlag anfordert.
- Beispiel: `$hook->add_limitation('mod_example', 'Drag and drop task', 'The task needs a pointing device.');`
- Datenschutz: Die Texte erscheinen nach Prüfung in der öffentlichen Erklärung; keine Personen nennen.
- Status: nicht festgelegt. Tests: `local/ltqa11y/tests/local/statement_test.php`.

## Web Services

Name, Parameter, Rückgabestruktur, `type` und Capability jeder Funktion stehen in der Signaturdatei. `tool_ltqapidocs` erzeugt daraus in der Instanz eine OpenAPI-Beschreibung. Beispielaufruf (Token eines externen Dienstes):

```text
POST /webservice/rest/server.php
wstoken=<token>&wsfunction=local_ltqcontent_get_metadata&moodlewsrestformat=json&contextid=123
```

Stufe stabil haben nur die Funktionen, die Phase 5 als Erweiterungspunkt führt (EP-06, EP-08). Alle anderen sind in erster Linie Schnittstellen der eigenen Oberflächen: Status nicht festgelegt. Ein Beispiel-Plugin gibt es für sie nicht.

| Funktion | Art | Status | Datenschutz: Daten der Antwort oder Wirkung |
|---|---|---|---|
| `local_ltqcontent_get_course_structure` | lesen | stabil | Kursinhalte, gefiltert nach Feldprofil |
| `local_ltqcontent_get_content_text` | lesen | stabil | Texte der Aktivitäten, gefiltert nach Feldprofil |
| `local_ltqcontent_get_metadata` | lesen | stabil | Metadaten, Herkunft, prüfende Rolle |
| `local_ltqcontent_set_metadata` | schreiben | stabil | Metadaten eines Kurses oder einer Aktivität |
| `local_ltqcontent_save_fieldprofile` | schreiben | nicht festgelegt | Zuordnung von Profilen zu Personen und Diensten |
| `block_ltqgrading_get_items` | lesen | nicht festgelegt | offene Bewertungen der aufrufenden Person |
| `block_ltqnext_get_items` | lesen | nicht festgelegt | Fortschritt der aufrufenden Person |
| `local_ltqa11y_submit_report` | schreiben | nicht festgelegt | Barrieremeldung, auch ohne Konto; kann Kontaktdaten enthalten |
| `local_ltqa11y_update_report` | schreiben | nicht festgelegt | Status und Antwort an die meldende Person |
| `local_ltqassessment_apply_gradescheme` | schreiben | nicht festgelegt | Bewertungsschema eines Kurses |
| `local_ltqaudit_get_security_log` | lesen | nicht festgelegt | Sicherheitsprotokoll, personenbezogen |
| `local_ltqcalendar_reset_token` | schreiben | nicht festgelegt | neue Abo-Adresse der aufrufenden Person |
| `local_ltqconsole_search_settings` | lesen | nicht festgelegt | keine personenbezogenen Daten |
| `local_ltqpaths_apply_sequence` | schreiben | nicht festgelegt | Voraussetzungen der Aktivitäten eines Kurses |
| `report_ltqprogress_get_course_progress` | lesen | nicht festgelegt | Fortschritt der Lernenden eines Kurses, personenbezogen |
| `local_ltqbuilder_get_block_types` | lesen | nicht festgelegt | keine personenbezogenen Daten |
| `local_ltqbuilder_get_page` | lesen | nicht festgelegt | Seite mit Sperrinhaber |
| `local_ltqbuilder_acquire_lock` | schreiben | nicht festgelegt | Sperre mit Person |
| `local_ltqbuilder_release_lock` | schreiben | nicht festgelegt | Sperre mit Person |
| `local_ltqbuilder_save_draft` | schreiben | nicht festgelegt | Revision mit Person |
| `local_ltqbuilder_check_page` | lesen | nicht festgelegt | Prüfergebnis zur Seite |
| `local_ltqbuilder_publish_page` | schreiben | nicht festgelegt | Veröffentlichung mit Person |
| `local_ltqbuilder_restore_revision` | schreiben | nicht festgelegt | Revision mit Person |
| `local_ltqbuilder_get_preview_url` | lesen | nicht festgelegt | kurzlebige Adresse, an die Person gebunden |
| `local_ltqbuilder_get_revisions` | lesen | nicht festgelegt | Revisionen mit Personen |
| `local_ltqbuilder_compare_revisions` | lesen | nicht festgelegt | Unterschiede zweier Revisionen |
| `local_ltqbuilder_get_media` | lesen | nicht festgelegt | Dateien der Seite |
| `local_ltqcompliance_get_rules` | lesen | nicht festgelegt | Regeln, Bedingungen |
| `local_ltqcompliance_save_rule` | schreiben | nicht festgelegt | Regeln, Bedingungen |
| `local_ltqcompliance_preview_rule` | lesen | nicht festgelegt | Anzahl passender Personen |
| `local_ltqcompliance_get_my_assignments` | lesen | nicht festgelegt | Pflichtschulungen der aufrufenden Person |
| `local_ltqcompliance_get_assignments` | lesen | nicht festgelegt | Zuweisungen aller Personen, personenbezogen |
| `local_ltqcompliance_set_completion` | schreiben | nicht festgelegt | Abschluss einer Person |
| `local_ltqcompliance_remind_team` | schreiben | nicht festgelegt | Nachrichten an das eigene Team |
| `local_ltqconsole_get_features` | lesen | nicht festgelegt | keine personenbezogenen Daten |
| `local_ltqconsole_set_feature_state` | schreiben | nicht festgelegt | Schalterstellung mit Begründung |
| `local_ltqconsole_record_approval` | schreiben | nicht festgelegt | dokumentierte Freigabe |
| `local_ltqconsole_revoke_approval` | schreiben | nicht festgelegt | dokumentierte Freigabe |
| `local_ltqexam_extend_session` | schreiben | nicht festgelegt | Sitzung der aufrufenden Person |
| `local_ltqfeedback_get_my_feedback` | lesen | nicht festgelegt | Noten und Feedback der aufrufenden Person; auch im Dienst der mobilen App |
| `local_ltqplatform_get_limit_status` | lesen | nicht festgelegt | Nutzung der Paketgrenzen, Aggregate |
| `local_ltqplatform_request_exam_capacity` | schreiben | nicht festgelegt | Prüfungstermin eines Tests |
| `local_ltqsso_test_connection` | lesen | nicht festgelegt | keine Geheimnisse in der Antwort |
| `local_ltqteamview_get_team_status` | lesen | nicht festgelegt | Stand der Teammitglieder, personenbezogen |
| `local_ltqteamview_get_visibility` | lesen | nicht festgelegt | wer die Daten der Person sieht |
| `local_ltqtemplates_get_templates` | lesen | nicht festgelegt | Kursvorlagen |
| `local_ltqtemplates_create_course` | schreiben | nicht festgelegt | Kurs ohne Nutzerdaten |
| `local_ltqtemplates_publish_template` | schreiben | nicht festgelegt | Vorlage ohne Nutzerdaten |
| `local_ltqtemplates_get_job_status` | lesen | nicht festgelegt | Stand eines Auftrags |
| `tool_ltqapidocs_get_openapi` | lesen | nicht festgelegt | keine personenbezogenen Daten |
| `tool_ltqexport_start_job` | schreiben | nicht festgelegt | Export von Kursen |
| `tool_ltqexport_get_jobs` | lesen | nicht festgelegt | Exportaufträge der aufrufenden Person |

## Noch nicht vorhanden

Diese Punkte aus dem Katalog von ADR-0016 gibt es im Code nicht. Nicht darauf aufbauen.

| ID | Punkt |
|---|---|
| EP-10 | xAPI-Ausgang `local_ltqxapi` |
| EP-12 | Aufbewahrungskategorien `local_ltqaudit\hook\retention_categories` |
| EP-14 | Erweiterungsübersicht `local_ltqconsole\api\extensionpoints` |
| EP-15 | ausblendbare Verwaltungsbereiche |

## Änderungen

1. Eine Änderung an einem dokumentierten Punkt lässt die Prüfung in der CI fehlschlagen und zeigt alte und neue Zeile.
2. Bei Status stabil ist nur eine abwärtskompatible Änderung zulässig. Entfallen darf ein Punkt erst, wenn mindestens ein Release mit Deprecation-Hinweis (`@deprecated`, bei Web Services `execute_is_deprecated()`, Eintrag im Changelog) ausgeliefert wurde. Der Status hier wechselt dann auf veraltet.
3. Danach diese Seite anpassen und die Signaturdatei mit `php docs/tools/check_extension_points.php --update` neu schreiben.

Die Wartefrist aus Schritt 2 prüft kein Automat; sie gehört in das Review jeder Änderung an der Signaturdatei.
