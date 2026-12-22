# Phase 5: Datenmodell und Schnittstellen

Stand: 2026-11-14 · Verantwortlich: Datenarchitektur · Status: Entwurf zur Freigabe mit dem Phasenergebnis 5

Dieses Dokument beschreibt das Datenmodell der Eigenentwicklungen im MVP, die Privacy-Metadaten je Tabelle, den Web-Service-Katalog, den Event-Katalog, die Schnittstellen zur SaaS-Schicht und die Datenportabilität je Datenart. Zugehörige Entscheidung: [ADR-0024](../adr/0024-datenmodell-und-api-konventionen.md) (Datenmodell- und API-Konventionen). Es baut auf der [Gesamtarchitektur](01-gesamtarchitektur.md) (Namensregister, Abschnitt 4), [Theme und Builder](02-theme-und-builder.md) (Builder-Datenmodell, Abschnitt 5), [Erweiterungspunkte und KI-Paket](03-ki-erweiterungspunkte.md) (EP-05 bis EP-12), [SaaS und Betrieb](04-saas-und-betrieb.md) und [Open Source, Security, Privacy](05-open-source-security-privacy.md) (Privacy-Muster P0 bis P5, Abschnitt 9) auf.

## 0 Lesart

- **[F] Fakt:** im Moodle-Kern belegt. Zitiert als „github.com/moodle/moodle, Zweig X, Pfad Y“ (Abruf 2026-11-14). Pfade ab 5.1 beginnen mit `public/`, in 5.0 fehlt dieses Präfix.
- **[A] Annahme:** nicht belegt, wird bis zum genannten Zeitpunkt geprüft. Alle Annahmen stehen in Abschnitt 13.
- **[E] Empfehlung:** Entscheidung oder Vorschlag der Datenarchitektur.
- Komponentennamen nach dem Namensregister der Gesamtarchitektur (ADR-0011). Stories per ID, Anforderungen per `R-xx-nn`. Aufwände in Personentagen (PT) als Schätzung ohne QA-Zuschlag (ca. 30 %) und ohne Design.
- Tabellen- und Feldnamen sind Vorschläge für Phase 7. Verbindlich sind die Konventionen aus ADR-0024; Feldlisten dürfen sich in der Implementierung ändern, solange Privacy-Metadaten und Katalog mitgezogen werden.

## 1 Zusammenfassung

1. **41 Tabellen in 15 Komponenten, 15 Komponenten ohne eigene Tabelle.** Wo der Kern Daten hält (Kurse, Bewertungen, Abschlüsse, Rollen, Report-Builder-Berichte, Sprachanpassungen, MFA-Faktoren), liest die Suite sie und legt keine Kopie an. Eigene Tabellen entstehen nur für Zustände, die der Kern nicht kennt: Feature-Flags, Preset-Läufe, Builder-Seiten, Pflichtschulungen mit Stichtagshistorie, Audit-Änderungen über die Logfrist hinaus, Kursvorlagen-Versionen, Exportaufträge, Prüfungsreservierungen.
2. **Konventionen nach ADR-0024:** Tabellen `<komponente>_<objekt>`, höchstens 53 Zeichen [F]; Standardfelder `id`, `timecreated`, `timemodified`, `usermodified`; Fremdschlüssel werden in `install.xml` deklariert, der Kern legt aber keine Constraints an [F], deshalb räumen Beobachter auf `user_deleted`, `course_deleted` und ein Konsistenz-Task auf. Jedes JSON-Feld trägt eine Schemaversion.
3. **Stichtagsfähigkeit als Datenmodell, nicht als Logauswertung.** Pflichtschulungen führen eine Historientabelle mit Gültigkeitszeitraum, die Audit-Zentrale ein unveränderliches Änderungsprotokoll. Beides überlebt die 365-Tage-Frist des Standardlogs (05, Abschnitt 9.5) und beantwortet US-E25-002 und US-E25-003 ohne Logstore.
4. **Web-Service-Katalog mit 70 Funktionen** im Dienst `ltq_integration` für Drittsysteme und als AJAX-Funktionen ohne Dienst; der Dienst `ltq_platform` ist für R2 reserviert. Versioniert wird nicht im Namen: kompatible Änderungen bleiben in derselben Funktion, inkompatible erzeugen eine neue Funktion mit Suffix `_v2`, die alte wird über die Kern-Methode `execute_is_deprecated()` abgekündigt [F].
5. **Event-Katalog mit 58 Ereignissen.** Jedes Ereignis deklariert ein JSON Schema für `other`, die Datenschutzrelevanz und „seit Version“. Personenbezogene Klartexte stehen nie in `other`.
6. **SaaS-Schnittstellen ohne Lizenzschlüssel:** Provisionierung über CLI und erzwungene Einstellungen in `config.php`, Paketrechte und Limits als JSON nach Schema `ltq-limits`, Monitoring über den Prometheus-Endpunkt von `tool_ltqmetrics` ohne Personenbezug, Kapazitäts-API als einzige ausgehende Verbindung. Im MVP ruft die SaaS-Schicht keine Web Services der Instanz auf.
7. **Portabilität „Kernformat vor Eigenformat“:** Kurse als MBZ, Nutzer als CSV im Format von `tool_uploaduser`, Bewertungen über die Kern-Exporte, Konfiguration als `ltq-preset`, Branding als ZIP mit `tokens`-JSON und Builder-Seiten. Eigene Formate haben ein veröffentlichtes JSON Schema und einen Rundlauftest in CI.
8. **Neuer Aufwand außerhalb des Phase-2-Backlogs und der übrigen Phase-5-Dokumente: 21 PT (Spanne 15 bis 32) im MVP**, 10 PT (8 bis 15) in R2 (Abschnitt 12).

## 2 Faktenbasis aus dem Moodle-Kern

| Nr. | Fakt | Beleg (github.com/moodle/moodle) | Folge für das Datenmodell |
|---|---|---|---|
| F-D01 | Tabellennamen höchstens 53 Zeichen (`NAME_MAX_LENGTH = 63 - PREFIX_MAX_LENGTH`), Feldnamen höchstens 63 Zeichen, `char` höchstens 1333 Zeichen | Zweig MOODLE_503_STABLE, Pfade public/lib/xmldb/xmldb_table.php und public/lib/xmldb/xmldb_field.php | Namensregel in ADR-0024, längere Texte als `text` |
| F-D02 | Der DDL-Generator legt keine Fremdschlüssel-Constraints an (`$foreign_keys = false`, von keinem Datenbank-Generator überschrieben); deklarierte Fremdschlüssel erzeugen nur Indizes | Zweig MOODLE_503_STABLE, Pfade public/lib/ddl/sql_generator.php, public/lib/ddl/postgres_sql_generator.php, mysql_sql_generator.php | Referenzielle Integrität ist Aufgabe der Komponente (Beobachter, Konsistenz-Task) |
| F-D03 | `\core\persistent` mit `define_properties()` existiert | Zweig MOODLE_500_STABLE, Pfad lib/classes/persistent.php | Persistenzschicht der Suite, kein eigenes ORM |
| F-D04 | Events: Pflichtfelder `crud`, `edulevel`, `objecttable`; `validate_data()`, `get_objectid_mapping()`, `get_other_mapping()` für Restore, `is_deprecated()` | Zweig MOODLE_503_STABLE, Pfad public/lib/classes/event/base.php; `is_deprecated()` auch Zweig MOODLE_500_STABLE, Pfad lib/classes/event/base.php | Event-Konventionen und Deprecation ohne Eigenbau |
| F-D05 | Externe Funktionen: Methode `execute` als Standard, Felder `type`, `ajax`, `loginrequired`, `readonlysession`, `services`, `capabilities` in `db/services.php`; Abkündigung über Methode `<methode>_is_deprecated()` | Zweig MOODLE_503_STABLE, Pfade public/lib/external/classes/external_api.php und public/lib/upgradelib.php; `_is_deprecated` auch Zweig MOODLE_500_STABLE | Versionierungsregel ohne Versionsnummer im Namen |
| F-D06 | Der Kern-Router lädt API-Routen aus dem Namensraum `<komponente>\route\api` und hat eine OpenAPI-Beschreibung (`schema\specification`) | Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfade lib/classes/router/route_loader.php bzw. public/lib/classes/router/route_loader.php und public/lib/classes/router/schema/specification.php | Option für 6.0, im MVP nicht genutzt (A-5.D03) |
| F-D07 | Privacy-Metadaten über `collection::add_database_table()`, `add_subsystem_link()`, `add_external_location_link()`, `add_user_preference()` | Zweig MOODLE_503_STABLE, Pfad public/privacy/classes/local/metadata/collection.php | Privacy-Metadaten je Tabelle (Abschnitt 5) |
| F-D08 | `add_to_config_log()` schreibt in `config_log` (Felder `userid`, `timemodified`, `plugin`, `name`, `value`, `oldvalue`) und löst `\core\event\config_log_created` aus | Zweig MOODLE_503_STABLE, Pfade public/lib/datalib.php und public/lib/db/install.xml; Ereignis auch Zweig MOODLE_500_STABLE | Audit-Änderungsprotokoll speist sich aus dem Kern-Ereignis |
| F-D09 | Report Builder hat Ereignisse für Bericht, Zielgruppe und Zeitplan, aber kein Ereignis für den Download | Zweig MOODLE_503_STABLE, Pfad public/reportbuilder/classes/event/ | Exportprotokoll in `local_ltqreports` braucht eigenen Einstiegspunkt (A-5.D05) |
| F-D10 | Web Services `core_reportbuilder_list_reports` und `core_reportbuilder_retrieve_report` existieren | Zweig MOODLE_503_STABLE, Pfad public/lib/db/services.php; Klasse auch Zweig MOODLE_500_STABLE, Pfad reportbuilder/classes/external/reports/retrieve.php | Berichts-API nach US-E10-005 ohne Eigenbau |
| F-D11 | Dataformat-Plugins `csv`, `excel`, `html`, `json`, `ods`, `pdf` | Zweige MOODLE_500_STABLE (dataformat/) und MOODLE_503_STABLE (public/dataformat/) | Exportformate der Suite über Kern-Dataformats |
| F-D12 | Bewertungsexport über `gradeexport` `ods`, `txt`, `xls`, `xml` | Zweig MOODLE_503_STABLE, Pfad public/grade/export/ | Bewertungen ohne Eigenformat |
| F-D13 | Nutzer-Massendownload `admin/user/user_bulk_download.php` und Import `tool_uploaduser` | Zweig MOODLE_503_STABLE, Pfade public/admin/user/user_bulk_download.php und public/admin/tool/uploaduser | Nutzer-CSV im Importformat des Kerns |
| F-D14 | IMS Common Cartridge: Import-Konverter `imscc1` und `imscc11`; die Bibliothek `cc_convert_moodle2` für die Gegenrichtung liegt im Kern | Zweig MOODLE_503_STABLE, Pfade public/backup/converter/imscc11/lib.php und public/backup/cc/cc_lib/cc_convert_moodle2.php | IMS-CC-Export nur, soweit der Kern ihn anbietet (A-5.D01) |
| F-D15 | `core_xapi\handler` verarbeitet eingehende Statements zu Ereignissen (`statement_to_event()`); ein Ausgang an ein LRS ist im Kern nicht enthalten | Zweig MOODLE_503_STABLE, Pfad public/lib/xapi/classes/handler.php | xAPI-Ausgang über `logstore_xapi` und `local_ltqxapi` |
| F-D16 | Kalender-Export-Token ist `sha1(userid . Passwort-Hash . calendar_exportsalt)` und lässt sich je Nutzer nur über einen Passwortwechsel ändern | Zweig MOODLE_503_STABLE, Pfad public/calendar/lib.php, `calendar_get_export_token()` | Eigene Token-Tabelle in `local_ltqcalendar` |
| F-D17 | MFA-Faktoren speichern in den Kerntabellen `tool_mfa` (`userid`, `factor`, `secret`, `label`, `createdfromip`, `revoked`) und `tool_mfa_secrets` | Zweig MOODLE_503_STABLE, Pfad public/admin/tool/mfa/db/install.xml | `factor_ltqrecovery` ohne eigene Tabelle |
| F-D18 | Sprachanpassungen liegen in `tool_customlang` und `tool_customlang_components` | Zweig MOODLE_503_STABLE, Pfad public/admin/tool/customlang/db/install.xml | `local_ltqterms` merkt sich nur, welche Anpassungen es angelegt hat |
| F-D19 | `local`-Plugins nehmen über `backup_local_plugin` an Kurs-Backups teil | Zweig MOODLE_503_STABLE, Pfad public/backup/moodle2/backup_local_plugin.class.php | Metadaten und Vorlagenherkunft wandern mit dem Kurs (Abschnitt 9) |
| F-D20 | Kern-Ereignisse `user_created`, `user_updated`, `user_deleted`, `course_deleted`, `course_category_deleted`, `course_completed`, `course_module_completion_updated`, `cohort_member_added`, `role_assigned`, `capability_assigned`, `capability_unassigned`, `role_capabilities_updated`, `user_loggedin`; `role_capabilities_updated` ist in 5.0 bis 5.3 veraltet (`is_deprecated()`) und wird in Rollenverwaltung und accesslib.php nicht ausgelöst | Zweig MOODLE_503_STABLE, Pfad public/lib/classes/event/; Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE, Pfad lib/classes/event/role_capabilities_updated.php (ab 5.1 mit Präfix public/) | Beobachter für Pflichtschulungen, Aufräumen und Audit |

## 3 Konventionen im Überblick

Verbindlich ist [ADR-0024](../adr/0024-datenmodell-und-api-konventionen.md). Kurzfassung für die Lektüre der folgenden Abschnitte:

| Thema | Regel [E] |
|---|---|
| Tabellenname | `<komponente>_<objekt>`, Singular, nur `[a-z0-9_]`, höchstens 53 Zeichen; Kürzel nur aus der Liste in ADR-0024 (`asg`, `cond`, `hist`, `ver`, `tpl`, `res`) |
| Pflichtfelder | `id` (Sequenz), `timecreated`; bei änderbaren Datensätzen `timemodified` und `usermodified` |
| Zeit | Unix-Zeit in `int(10)` wie der Kern, keine Datums-Typen der Datenbank |
| Verweise | auf Kontexte über `contextid`, wo eine Hierarchie zählt; auf Kerntabellen über deren `id`; Fremdschlüssel in `install.xml` deklariert (Index), Integrität über Beobachter und Konsistenz-Task (F-D02) |
| Portable Kennungen | Objekte, die exportiert oder per Preset adressiert werden, tragen `uuid` (RFC 9562, Version 4) und, wo Menschen sie pflegen, `idnumber` |
| JSON in Tabellen | nur in `text`-Feldern, nur nach registriertem Schema (Abschnitt 10), Schemaversion im Dokument oder in einem eigenen Feld; keine Abfragen über JSON-Inhalte |
| Unveränderliche Tabellen | Protokolle, Revisionen und Historien werden nur angehängt; Korrektur durch neuen Eintrag; Löschung nur durch Fristablauf oder Privacy-Löschung |
| Status | Zeichenketten aus einer dokumentierten Aufzählung (`char(20)`), keine Zahlencodes |
| Kerndaten | lesen statt kopieren; Kopien nur für Stichtage und Nachweise, die den Kern überdauern müssen |

## 4 Datenmodell der Eigenentwicklungen im MVP

### 4.1 Übersicht

Privacy-Muster nach 05, Abschnitt 9.1. Phase-2-Einträge nach Gesamtarchitektur, Abschnitt 4.

| Komponente | Tabellen | Kerndaten, die genutzt werden | Privacy-Muster | Phase 2 |
|---|---|---|---|---|
| `local_ltqconsole` | `local_ltqconsole_flag`, `local_ltqconsole_approval` | `context`, `config_plugins`, `config_log` | P2, P5 | local_steuerkonsole u. a. |
| `tool_ltqpresets` | `tool_ltqpresets_run`, `tool_ltqpresets_change` | `config`, `config_plugins`, `files` | P2 | local_presets |
| `local_ltqbuilder` | `local_ltqbuilder_page`, `local_ltqbuilder_revision`, `local_ltqbuilder_lock`, `local_ltqbuilder_starter` (R2: `local_ltqbuilder_template`) | `context`, `files` | P2, P5 | local_builder |
| `local_ltqcompliance` | `local_ltqcompliance_rule`, `local_ltqcompliance_cond`, `local_ltqcompliance_asg`, `local_ltqcompliance_hist`, `local_ltqcompliance_notice` | `user`, `user_info_data`, `cohort_members`, `role_assignments`, `course_completions`, `enrol`, `user_enrolments` | P2, P5 | local_pflichtschulungen |
| `local_ltqaudit` | `local_ltqaudit_grant`, `local_ltqaudit_change`, `local_ltqaudit_seclog`, `local_ltqaudit_export`, `local_ltqaudit_retention`, `local_ltqaudit_purge` | `config_log`, `logstore_standard_log`, `role_assignments` | P2, P5 | local_auditzentrale, local_securitylog |
| `local_ltqtemplates` | `local_ltqtemplates_tpl`, `local_ltqtemplates_ver`, `local_ltqtemplates_cat`, `local_ltqtemplates_use` | `course`, `course_categories`, `files`, Backup-API | P2 | local_wl_coursetemplates |
| `local_ltqreports` | `local_ltqreports_origin`, `local_ltqreports_explog` | `reportbuilder_report`, `reportbuilder_audience`, `reportbuilder_schedule` | P2, P5 | local_berichtsvorlagen, local_aggregation_mindestgruppe, local_berichtsexport_log |
| `tool_ltqexport` | `tool_ltqexport_job`, `tool_ltqexport_item` | Backup-API, `files` | P2, P3 | tool_bulkbackup, local_datenexport |
| `local_ltqplatform` | `local_ltqplatform_examres`, `local_ltqplatform_limit` | `course_modules`, `user` | P1, P2 | neu (Gesamtarchitektur) |
| `local_ltqcontent` | `local_ltqcontent_meta`, `local_ltqcontent_profile`, `local_ltqcontent_profmap` | `context`, `competency`, `external_services` | P1, P3 | neu (Gesamtarchitektur) |
| `local_ltqxapi` | `local_ltqxapi_pseudonym`, `local_ltqxapi_lrs` | Tabellen von `logstore_xapi` | P2, P4 | xapi_lrs_datenschutz |
| `local_ltqcalendar` | `local_ltqcalendar_token` | `event` | P2 | local_kalenderabo |
| `local_ltqexam` | `local_ltqexam_quiz`, `local_ltqexam_log` | `quiz_attempts`, `course_modules` | P2 | local_pruefungsmodus |
| `local_ltqa11y` | `local_ltqa11y_statement`, `local_ltqa11y_report` | keine | P2 | local_wl_a11ystatement |
| `local_ltqterms` | `local_ltqterms_owned`, `local_ltqterms_mail` | `tool_customlang` | P0 | neu (Gesamtarchitektur) |
| `theme_ltq`, `block_ltqnext`, `tiny_ltqa11yhint` | keine | Nutzerpräferenzen | P1 | Theme-Einträge, block_alsnaechstes, tiny_wl_a11yhint |
| `local_ltqfeedback` | keine | Kerndaten lesend; Nutzerpräferenz `local_ltqfeedback_lastseen` (Zeitpunkt des letzten Besuchs, Markierung „Neu“ nach US-E06-007 AK2) | P1 | local_meinfeedback |
| `factor_ltqrecovery` | keine | `tool_mfa` (F-D17) | P2 über Kern (A-5.D04) | factor_recoverycodes |
| `local_ltqassessment` | keine | Bewertungsbuch, Notenbuchstaben und Advanced Grading schreibend über Kern-APIs; Presets in `config_plugins`; Stand zum Rückgängigmachen des Notenschemas als Datei im Kurskontext (File API, Bereich `snapshot`, ohne Noten und Person) | P0 | local_assessmentpresets, local_notenschema |
| `block_ltqgrading`, `local_ltqpaths`, `local_ltqsso`, `local_ltqenrol`, `local_ltqteamview`, `report_ltqprogress`, `tool_ltqmetrics`, `tool_ltqapidocs`, `local_ltqpdfua` | keine | Kerndaten lesend, Konfiguration in `config_plugins` | P0 (`local_ltqteamview` P3 mit Verknüpfungen zu `core_role`, `core_user`, `profilefield` und `core_message`, Anfrage-Schnittstellen ohne eigene Daten) | jeweilige Einträge |

Abweichung zu 05, Abschnitt 9.3: `local_ltqcontent` bleibt P0 nur, weil Metadaten keine `usermodified`-Spalte tragen und der Abruf der Inhalts-API über ein Ereignis im Kernlog protokolliert wird (P3). `local_ltqreports` speichert keine Empfängerregeln mehr selbst, sondern nutzt die Zielgruppen des Report Builders [E]; das Exportprotokoll bleibt P2, P5.

### 4.2 Gesamtbild

Das Diagramm zeigt die Eigentabellen nur mit ihren Beziehungen zu Kerntabellen und untereinander. Felder stehen in 4.3 bis 4.10.

```mermaid
erDiagram
  context ||--o{ local_ltqconsole_flag : "contextid"
  context ||--o{ local_ltqconsole_approval : "contextid"
  context ||--o{ local_ltqbuilder_page : "contextid"
  context ||--o{ local_ltqcontent_meta : "contextid"
  user ||--o{ local_ltqcompliance_asg : "userid"
  course ||--o{ local_ltqcompliance_rule : "courseid"
  local_ltqcompliance_rule ||--o{ local_ltqcompliance_cond : "ruleid"
  local_ltqcompliance_rule ||--o{ local_ltqcompliance_asg : "ruleid"
  local_ltqcompliance_asg ||--o{ local_ltqcompliance_hist : "asgid"
  local_ltqcompliance_asg ||--o{ local_ltqcompliance_notice : "asgid"
  local_ltqbuilder_page ||--o{ local_ltqbuilder_revision : "pageid"
  local_ltqbuilder_page ||--o| local_ltqbuilder_lock : "pageid"
  tool_ltqpresets_run ||--o{ tool_ltqpresets_change : "runid"
  local_ltqtemplates_tpl ||--o{ local_ltqtemplates_ver : "tplid"
  local_ltqtemplates_tpl ||--o{ local_ltqtemplates_cat : "tplid"
  local_ltqtemplates_ver ||--o{ local_ltqtemplates_use : "verid"
  course_categories ||--o{ local_ltqtemplates_cat : "categoryid"
  course ||--o| local_ltqtemplates_use : "courseid"
  user ||--o{ local_ltqaudit_grant : "userid"
  user ||--o{ local_ltqaudit_change : "actorid"
  user ||--o{ local_ltqaudit_seclog : "actorid"
  tool_ltqexport_job ||--o{ tool_ltqexport_item : "jobid"
  reportbuilder_report ||--o| local_ltqreports_origin : "reportid"
  reportbuilder_report ||--o{ local_ltqreports_explog : "reportid"
  course_modules ||--o{ local_ltqplatform_examres : "cmid"
  course_modules ||--o| local_ltqexam_quiz : "cmid"
  quiz_attempts ||--o{ local_ltqexam_log : "attemptid"
  user ||--o| local_ltqcalendar_token : "userid"
  user ||--o| local_ltqxapi_pseudonym : "userid"
  local_ltqcontent_profile ||--o{ local_ltqcontent_profmap : "profileid"
  external_services ||--o{ local_ltqcontent_profmap : "subjectid"
```

### 4.3 Steuerkonsole und Presets

```mermaid
erDiagram
  local_ltqconsole_flag {
    int id PK
    char feature "Schlüssel nach ADR-0013, z. B. local_ltqreports:aggregation"
    int contextid FK "System, Kategorie oder Kurs"
    int state "1 an, 0 aus; kein Eintrag heißt erben"
    char reason
    int usermodified FK
    int timecreated
    int timemodified
  }
  local_ltqconsole_approval {
    int id PK
    char feature
    int contextid FK
    char legalbasis "z. B. Betriebsvereinbarung, Einwilligung"
    char responsible "Funktion oder Name der verantwortlichen Stelle"
    char documentref
    int approvedat
    int revokedat "leer solange gültig"
    text scope "JSON-Liste der sichtbaren Felder (US-E19-015 AK2)"
    int usermodified FK
    int timecreated
    int timemodified
  }
  tool_ltqpresets_run {
    int id PK
    char uuid UK
    char action "plan, import, export"
    char origin "ui, cli, ws"
    char processid "Prozesskennung bei CLI und Rollout (US-E14-011)"
    char schemaversion "z. B. 1.0.0"
    char presetname
    char sha256 "Prüfsumme der Preset-Datei"
    int dryrun
    char status "planned, applied, failed, rolledback"
    int changecount
    int skippedcount
    text summary "JSON ltq-preset-runsummary 1.x"
    int userid FK
    int timecreated
    int timefinished
  }
  tool_ltqpresets_change {
    int id PK
    int runid FK
    char kind "feature, config, token, page, lock"
    char target "z. B. local_ltqreports:aggregation@category:idnumber"
    text oldvalue
    text newvalue
    char result "applied, skipped, conflict"
  }
  tool_ltqpresets_run ||--o{ tool_ltqpresets_change : "runid"
```

- Eindeutiger Schlüssel `local_ltqconsole_flag (feature, contextid)` nach ADR-0013. Index auf `feature` für die Auflösung je Schlüssel (Gesamtarchitektur, Abschnitt 7.3).
- `tool_ltqpresets_change.oldvalue` und `newvalue` enthalten nie Werte von Passwort-Einstellungen oder Einträgen der Sperrliste (US-E14-007 AK1); stattdessen steht dort die feste, sprachneutrale Markierung `[protected]` (angezeigt als „[geschützt]“ bzw. „[protected]“; Änderung 2026-12-01, QA-P0.1.0-023). Die Preset-Datei selbst liegt im Dateibereich `tool_ltqpresets/run` mit `itemid = run.id` und läuft nach 90 Tagen ab [E]; umgesetzt in `tool_ltqpresets` 0.1.0 mit der täglichen Aufgabe `cleanup_runs`, die nach 3 Jahren auch `userid` aus Läufen und Importen entfernt. Umsetzung 0.1.0 abweichend vom Modell oben: `action` apply oder undo, `status` applied, failed oder undone, Trockenläufe werden nicht gespeichert, importierte Presets liegen in `tool_ltqpresets_preset`.
- Kern-Einstellungen, die ein Preset ändert, landen zusätzlich in `config_log` (F-D08). `tool_ltqpresets_change` ist die Klammer über einen Lauf, `config_log` bleibt die Kernquelle je Einstellung.

### 4.4 Builder

Felder und Zweck stehen in [Theme und Builder](02-theme-und-builder.md), Abschnitt 5.2. Ergänzungen nach ADR-0024: Primärschlüssel `id` auch für `local_ltqbuilder_lock`, eindeutige Schlüssel und Fremdschlüssel wie folgt.

```mermaid
erDiagram
  local_ltqbuilder_page {
    int id PK
    char uuid UK
    int contextid FK
    char kind "frontpage, landing, login, dashboard, coursehome"
    char slug
    char lang
    char visibility "public, loggedin, role"
    int publishedrevid FK
    int draftrevid FK
    char provenance "Werte nach ADR-0005"
    int usermodified FK
    int timecreated
    int timemodified
  }
  local_ltqbuilder_revision {
    int id PK
    int pageid FK
    char schemaversion "ltq-page, SemVer"
    text document "JSON nach Schema ltq-page"
    char status "draft, published, archived, scheduled"
    text checkresult "JSON der Prüfregeln"
    char checksum "SHA-256 des Dokuments"
    int userid FK
    int restoredfrom FK
    int publishfrom
    int publishuntil
    int timecreated
  }
  local_ltqbuilder_lock {
    int id PK
    int pageid FK "eindeutig"
    int userid FK
    int timeacquired
    int timeexpires
  }
  local_ltqbuilder_starter {
    int id PK
    char starterkey UK
    char version
    text manifest "JSON ltq-starter, Liste angelegter Objekte"
    int usermodified FK
    int installedat
  }
  local_ltqbuilder_page ||--o{ local_ltqbuilder_revision : "pageid"
  local_ltqbuilder_page ||--o| local_ltqbuilder_lock : "pageid"
```

Eindeutiger Schlüssel `local_ltqbuilder_page (contextid, kind, slug, lang)`. Medien liegen in der File API (Komponente `local_ltqbuilder`, Bereich `media`, `itemid = page.id`).

### 4.5 Pflichtschulungen

```mermaid
erDiagram
  local_ltqcompliance_rule {
    int id PK
    char uuid UK
    char idnumber UK "für Presets und Export"
    char name
    text description
    int courseid FK
    int enabled
    int priority
    char matchmode "all, any"
    char duemode "afterassign, afterhire, fixed"
    int dueoffsetdays
    int duedate
    char hirefield "Kurzname des Profilfelds Eintrittsdatum"
    int recurmonths "0 heißt kein Zyklus"
    char recurbase "completion, duedate"
    char reminderdays "z. B. 14,7,1"
    text escalation "JSON ltq-compliance-escalation 1.x"
    int usermodified FK
    int timecreated
    int timemodified
  }
  local_ltqcompliance_cond {
    int id PK
    int ruleid FK
    int groupno "Bedingungsgruppe, innerhalb UND"
    char source "profile, cohort, role"
    char field "Profilfeld-Kurzname"
    char operator "eq, neq, in, contains"
    char value
    int cohortid FK
    int roleid FK
  }
  local_ltqcompliance_asg {
    int id PK
    int ruleid FK
    int userid FK
    int courseid FK
    int cycle "1 für Erstzuweisung, dann fortlaufend"
    char status "assigned, inprogress, completed, overdue, expired, withdrawn"
    int timeassigned
    int timedue
    int timecompleted
    int timeexpires
    int timewithdrawn
    char completionsource "course, manual, import"
    char evidencecomponent "z. B. mod_customcert"
    int evidenceitemid
    int timemodified
  }
  local_ltqcompliance_hist {
    int id PK
    int asgid FK
    int userid FK "redundant für Privacy-Abfragen"
    char status
    int timedue
    int timeexpires
    int validfrom
    int validto "leer für aktuellen Stand"
    char cause "rule, cron, completion, recert, withdraw, manual"
    int usermodified FK
  }
  local_ltqcompliance_notice {
    int id PK
    int asgid FK
    char kind "reminder, escalation1, escalation2"
    int offsetdays
    int recipientid FK
    int timesent
  }
  local_ltqcompliance_rule ||--o{ local_ltqcompliance_cond : "ruleid"
  local_ltqcompliance_rule ||--o{ local_ltqcompliance_asg : "ruleid"
  local_ltqcompliance_asg ||--o{ local_ltqcompliance_hist : "asgid"
  local_ltqcompliance_asg ||--o{ local_ltqcompliance_notice : "asgid"
```

Schlüssel und Indizes: eindeutig `asg (ruleid, userid, cycle)`, Index `asg (status, timedue)` für Erinnerung und Eskalation, Index `hist (asgid, validfrom)` und `hist (userid, validfrom)`, eindeutig `notice (asgid, kind, offsetdays, recipientid)` gegen Doppelversand (US-E11-004 AK2).

```mermaid
stateDiagram-v2
  [*] --> assigned: Regel trifft zu (US-E11-001 AK1)
  assigned --> inprogress: erste Aktivität im Kurs
  assigned --> overdue: Frist überschritten (US-E11-002 AK2)
  inprogress --> overdue: Frist überschritten
  assigned --> completed: Kursabschluss
  inprogress --> completed: Kursabschluss
  overdue --> completed: Kursabschluss
  completed --> expired: Zyklus abgelaufen (US-E11-003 AK1), neuer Zyklus mit cycle + 1
  assigned --> withdrawn: Regel trifft nicht mehr zu (US-E11-001 AK2)
  inprogress --> withdrawn: Regel trifft nicht mehr zu
  overdue --> withdrawn: Regel trifft nicht mehr zu
  withdrawn --> [*]
  expired --> [*]
```

- **Stichtag (US-E25-002 AK1):** Jede Statusänderung schließt den laufenden Historieneintrag (`validto`) und öffnet einen neuen. Der Stand an Stichtag `S` ist `validfrom <= S AND (validto IS NULL OR validto > S)`. Die Abfrage ist eine Report-Builder-Datenquelle der Komponente, die sich über EP-11 in der Audit-Zentrale registriert.
- **Rezertifizierung (US-E11-003 AK2):** Ein neuer Zyklus ist eine neue Zeile in `asg`; die alte Zeile bleibt mit Status `expired` und Nachweisverweis erhalten. Das Zertifikat bleibt in `mod_customcert` (Nachweis über `evidencecomponent`, `evidenceitemid`).
- **Führungskraft (US-E11-005, US-E16-014):** Die Zuordnung liegt im Kern-Profil (benutzerdefiniertes Profilfeld aus der Nutzerquelle) und wird nicht kopiert [A, Festlegung im Spike zu `local_pflichtschulungen`]. Eskalation ist ab Werk aus (ADR-0007).
- **Vorbehalt:** Der Phase-2-Spike prüft `tool_muprog` und `tool_mucertify` für Zyklen und Rezertifizierung. Fällt er positiv aus, ersetzt ein Adapter die Tabellen `asg` und `notice`; `rule`, `cond` und `hist` bleiben (OP-5.DA-04).

### 4.6 Audit-Zentrale

```mermaid
erDiagram
  local_ltqaudit_grant {
    int id PK
    int userid FK "Prüferin"
    int roleid FK
    int contextid FK
    int timestart
    int timeend "Pflicht, US-E25-001 AK2"
    char reason
    int grantedby FK
    int timecreated
    int timerevoked
  }
  local_ltqaudit_change {
    int id PK
    char category "setting, feature, role, capability, plugin, preset"
    char component
    char name
    int contextid FK
    text oldvalue
    text newvalue
    int actorid FK
    char origin "ui, cli, ws, preset, upgrade"
    char processid
    int timecreated
  }
  local_ltqaudit_seclog {
    int id PK
    char eventname
    char category "login, role, config, export, auth"
    int actorid FK
    int relateduserid FK
    int contextid FK
    char ip
    text payload "JSON ltq-seclog 1.x ohne Klartextnamen"
    char prevhash "R2 Hash-Kette, im MVP leer"
    int timecreated
  }
  local_ltqaudit_export {
    int id PK
    char uuid UK
    char reporttype
    text filters "JSON"
    char format "pdfa, csv"
    char filename
    char sha256 "Index für die Verifikationsseite"
    int rowcount
    int userid FK
    int timecreated
  }
  local_ltqaudit_retention {
    int id PK
    char component
    char category
    int days
    int mindays
    int maxdays
    int usermodified FK
    int timemodified
  }
  local_ltqaudit_purge {
    int id PK
    char component
    char category
    char rule "z. B. 365 Tage"
    int cutoff
    int deleted "Anzahl"
    char status "done, failed"
    int timestarted
    int timefinished
  }
```

- `local_ltqaudit_change` wird aus Beobachtern gefüllt: `config_log_created` (F-D08) für Einstellungen, eigene Ereignisse der Konsole und von `tool_ltqpresets` für Flags und Presets, `capability_assigned`, `capability_unassigned`, `role_assigned` für Rollen (F-D20) und der Upgrade-Lauf für Plugins. Damit gilt US-E25-003 auch nach Ablauf der 365 Tage des Standardlogs. Werte von Passwort-Einstellungen werden maskiert [E]. `capability_assigned` enthält den alten Wert (`other.oldpermission`), `capability_unassigned` nicht; nur dafür liest der Beobachter den alten Wert aus einem Abzug (A-5.D06).
- `local_ltqaudit_seclog` und `local_ltqaudit_change` sind unveränderlich: keine Schreib-Web-Services, keine Oberfläche zum Ändern, Löschung nur über `local_ltqaudit_purge` nach Fristregel (US-E19-010 AK2, US-E25-008).
- `local_ltqaudit_export.sha256` beantwortet die Verifikationsseite (US-E25-006 AK2): Eingabe der Prüfsumme liefert Zeitpunkt, Erstellerin und Berichtstyp, nie den Inhalt.
- Eindeutiger Schlüssel `retention (component, category)`; Aufbewahrungskategorien anderer Plugins kommen über EP-12.

### 4.7 Kursvorlagen

```mermaid
erDiagram
  local_ltqtemplates_tpl {
    int id PK
    char uuid UK
    char idnumber UK
    char name
    text description
    int descriptionformat
    text previewalt "Alternativtext des Vorschaubilds"
    char status "draft, published, retired"
    int currentversion
    int sourcecourseid FK "leer nach Löschung des Quellkurses"
    int usermodified FK
    int timecreated
    int timemodified
  }
  local_ltqtemplates_ver {
    int id PK
    int tplid FK
    int version
    text changelog
    char moodlerelease "Kernversion beim Erzeugen"
    char sha256 "Prüfsumme der MBZ-Datei"
    int sectioncount
    int activitycount
    int userid FK
    int timecreated
  }
  local_ltqtemplates_cat {
    int id PK
    int tplid FK
    int categoryid FK "0 = alle Kategorien"
    int includesub
  }
  local_ltqtemplates_use {
    int id PK
    int tplid FK
    int verid FK
    int courseid FK "eindeutig"
    int userid FK
    int timecreated
  }
  local_ltqtemplates_tpl ||--o{ local_ltqtemplates_ver : "tplid"
  local_ltqtemplates_tpl ||--o{ local_ltqtemplates_cat : "tplid"
  local_ltqtemplates_ver ||--o{ local_ltqtemplates_use : "verid"
```

- Jede Version ist eine unveränderliche MBZ-Datei im Dateibereich `local_ltqtemplates/version` (`itemid = ver.id`); Vorschaubild im Bereich `preview`. Eine neue Version ändert erzeugte Kurse nicht (US-E05-002 AK2).
- Eindeutig `ver (tplid, version)` und `cat (tplid, categoryid)`. Ist `local_ltqcontent` installiert, setzt die Kurserzeugung die Herkunft `template` mit Verweis auf `uuid` und Version (ADR-0005).
- Stand `local_ltqtemplates` 0.1.0 (OP-7.T04): Die Kurserzeugung ist synchron, `get_job_status` arbeitet mit der Kurs-ID; das Löschen einer Vorlage hat kein eigenes Ereignis; die Einstellung `keepversions` (Standard 10, 0 bewahrt alle) entfernt die Sicherungsdateien älterer Versionen.

### 4.8 Berichte, Export und Plattform

```mermaid
erDiagram
  local_ltqreports_origin {
    int id PK
    int reportid FK "eindeutig, reportbuilder_report"
    char templatekey
    int templateversion
    int timecreated
  }
  local_ltqreports_explog {
    int id PK
    int reportid FK
    char reporttype "custom, system"
    char format "csv, ods, excel, json, pdf"
    int rowcount
    int aggregated
    int mingroupsize
    char origin "ui, ws, schedule"
    int userid FK
    int timecreated
  }
  tool_ltqexport_job {
    int id PK
    char uuid UK
    char kind "coursebackup, users, enrolments, grades, completions, certificates, compliance, preset, branding"
    text params "JSON"
    char status "queued, running, done, failed, expired"
    int progress
    int itemcount
    int filecount
    char sha256 "Prüfsumme des Manifests"
    int userid FK
    int timecreated
    int timestarted
    int timefinished
    int timeexpires
    int timedownloaded
  }
  tool_ltqexport_item {
    int id PK
    int jobid FK
    char itemtype "course, dataset"
    int itemid
    char status "queued, running, done, skipped, failed"
    char message
    char filename
    char sha256
    int filesize
    text plugins "JSON"
    int timefinished
  }
  local_ltqplatform_examres {
    int id PK
    char uuid UK "Referenz an den Kapazitätsplaner"
    int cmid FK
    int timestart
    int duration "Minuten"
    int participants
    char status "requested, confirmed, rejected, unconfirmed, cancelled"
    char remoteid
    int maxallowed
    int earliest
    char message
    int userid FK
    int timecreated
    int timemodified
  }
  local_ltqplatform_limit {
    int id PK
    char limitkey "users, courses, storage"
    int level "80 oder 100"
    int value
    int limitvalue
    int timereached
    int timenotified
    int timecleared
  }
  tool_ltqexport_job ||--o{ tool_ltqexport_item : "jobid"
```

- Berichtsvorlagen sind JSON-Dateien im Code von `local_ltqreports`; ein erzeugter Bericht ist ein normaler Report-Builder-Bericht (US-E10-001 AK2). `origin` merkt sich nur die Herkunft für spätere Vorlagenupdates.
- `tool_ltqexport_item` macht Fortschritt und übersprungene Elemente je Kurs sichtbar (US-E20-002 AK1, AK3). Exportdateien liegen 7 Tage im Bereich `tool_ltqexport/export` (05, Abschnitt 9.5). Änderung 2026-12-02 (`tool_ltqexport` 0.1.0): `timedownloaded` hält den ersten vollständigen Download fest (Ablauf nach einmaligem Download, US-E20-001 AK3); `filesize` und `plugins` (Plugins außerhalb der Standarddistribution je Kurs, deren Elemente eine Website ohne sie beim Wiederherstellen überspringt) speisen Statusseite und Manifest; der Elementstatus kennt zusätzlich `queued` und `running`. `params` enthält Auswahl, Nutzerdaten, Kontext und Kategorien des Auftrags sowie nach dem Packen Name, Größe und SHA-256 des Pakets.
- `local_ltqplatform_examres` enthält den Kursmodulbezug nur in der Instanz. An den Kapazitätsplaner gehen `uuid`, Zeitfenster und Anzahl (Abschnitt 8.5). Eindeutig `limit (limitkey, level)`.

### 4.9 Inhalte, Metadaten und xAPI

```mermaid
erDiagram
  local_ltqcontent_meta {
    int id PK
    int contextid FK
    char component
    char itemtype
    int itemid
    text objective
    char level
    int durationmin
    char lang
    char license "Kurzname aus der Lizenzliste des Kerns"
    char provenance "manual, imported, template, machine, machine_edited"
    char provenancemethod "Freitext, kein Personenbezug"
    char reviewerrole "Rolle, keine Person"
    int timereviewed
    int usermodified FK "letzte ändernde Person"
    int timecreated
    int timemodified
  }
  local_ltqcontent_profile {
    int id PK
    char shortname UK
    char name
    text fields "JSON-Liste erlaubter Felder"
    int isdefault
    int usermodified FK
    int timecreated
    int timemodified
  }
  local_ltqcontent_profmap {
    int id PK
    int profileid FK
    char subjecttype "service, component, user"
    int subjectid "external_services.id oder user.id"
    char subjectname "Komponentenname"
    int timecreated
  }
  local_ltqxapi_pseudonym {
    int id PK
    int userid FK "eindeutig"
    char pseudonym UK "zufällige UUID"
    int timecreated
  }
  local_ltqxapi_lrs {
    int id PK
    char endpointhost
    char location "eu, third"
    int avvconfirmed
    int identifiable "Klarnamen aktiv, US-E28-007 AK2"
    int confirmedby FK
    int timeconfirmed
  }
  local_ltqcontent_profile ||--o{ local_ltqcontent_profmap : "profileid"
```

- Eindeutig `meta (component, itemtype, itemid)`. Metadaten nehmen über `backup_local_plugin` an Kurs-Backups teil (F-D19) und überleben damit Export und Restore.
- Das Pseudonym ist zufällig und nur über `local_ltqxapi_pseudonym` auf eine Person rückführbar. Löschung des Kontos löscht die Zeile; Statements im LRS sind danach nicht mehr zuordenbar (Nichtverkettung, 05 Abschnitt 9.6). `local_ltqxapi_lrs` ist eine Historie der Bestätigungen nach US-E28-007 AK4 und wird nur angehängt.
- Der Puffer für nicht erreichbare LRS (US-E28-007 AK3) liegt in den Tabellen von `logstore_xapi` (A-5.D02).

### 4.10 Weitere Komponenten

```mermaid
erDiagram
  local_ltqcalendar_token {
    int id PK
    int userid FK "eindeutig"
    char tokenhash "SHA-256, Token selbst nur in der URL"
    int timecreated
    int timelastused
  }
  local_ltqexam_quiz {
    int id PK
    int cmid FK "eindeutig"
    int enabled
    int saveinterval "Sekunden"
    int extensionmin "Minuten nach Versuchsende"
    int usermodified FK
    int timemodified
  }
  local_ltqexam_log {
    int id PK
    int attemptid FK
    int userid FK
    char kind "warned, extended"
    int timecreated
  }
  local_ltqa11y_statement {
    int id PK
    int version
    char lang
    char status "draft, published"
    text content "JSON ltq-a11y-statement 1.x"
    int usermodified FK
    int timecreated
    int timemodified
    int timepublished
  }
  local_ltqa11y_report {
    int id PK
    char reference UK "Vorgangsnummer"
    char url
    char pagetype
    text description
    char contactname "optional"
    char contactemail "optional"
    char lang "Sprache des Formulars, für Antworten"
    int userid FK "0 bei anonymer Meldung"
    char status "new, inprogress, resolved, rejected"
    text resolution
    int usermodified FK
    int timecreated
    int timemodified
    int timeresolved
  }
  local_ltqterms_owned {
    int id PK
    char lang
    char componentname
    char stringid
    int timecreated
  }
  local_ltqterms_mail {
    int id PK
    char mailkey
    char lang
    char subject
    text body
    int bodyformat
    int usermodified FK
    int timemodified
  }
```

- `local_ltqcalendar_token` ersetzt den Kern-Token nicht, sondern ergänzt eine eigene Abo-URL, deren Token sich ohne Passwortwechsel zurücksetzen lässt (F-D16, US-E09-003). Wird die Rücksetzung upstream übernommen, entfällt die Tabelle (Phase 2).
- `local_ltqexam_log` speichert nur Warnungen und Verlängerungen, keine Speichervorgänge und keine Verhaltensdaten (05, Abschnitt 9.3). Den Speicherstand liefert der Testversuch des Kerns.
- `local_ltqterms_owned` erlaubt die saubere Entfernung eigener Anpassungen bei Deinstallation (Gesamtarchitektur, Abschnitt 8.3). Eindeutig `owned (lang, componentname, stringid)` und `mail (mailkey, lang)`.

### 4.11 Mengengerüst (Annahme)

Für eine Instanz der Größe M (1.000 aktive Nutzer, 10 Pflichtschulungen je Person, 3 Jahre Aufbewahrung) [A, Kalibrierung mit Testdaten DS-01 bis DS-07 aus 06]:

| Tabelle | Zeilen nach 3 Jahren | Treiber |
|---|---|---|
| `local_ltqcompliance_asg` | ca. 30.000 | 10 Schulungen x 1.000 Personen x 3 Zyklen |
| `local_ltqcompliance_hist` | ca. 120.000 | ca. 4 Statuswechsel je Zuweisung |
| `local_ltqcompliance_notice` | ca. 90.000 | 3 Erinnerungen je Zuweisung |
| `local_ltqaudit_change` | ca. 50.000 | Konfiguration, Rollen, Presets |
| `local_ltqaudit_seclog` | ca. 1.200.000 | Anmeldungen und sicherheitsrelevante Ereignisse |
| `local_ltqbuilder_revision` | höchstens 50 je Seite plus veröffentlichte der letzten 90 Tage | ADR-0015 |

Alle Werte liegen weit unter Größen, die Partitionierung oder eigene Archivtabellen nötig machen. `local_ltqaudit_seclog` erhält einen Index auf `timecreated` für den Löschlauf.

## 5 Privacy-Metadaten je Tabelle

Jede Zeile wird im Privacy Provider der Komponente mit `add_database_table()` deklariert (F-D07); Sprachstrings je Feld heißen `privacy:metadata:<tabelle>:<feld>`. Spalte „Löschantrag“: Verhalten bei Löschung eines Kontos oder Kontexts über die Privacy API. Fristen nach 05, Abschnitt 9.3 und 9.5.

| Tabelle | Personenbezogene Felder | Zweck | Muster | Export | Löschantrag | Regelfrist |
|---|---|---|---|---|---|---|
| `local_ltqconsole_flag` | `usermodified` | Nachvollziehbarkeit von Schaltvorgängen | P2 | ja | `usermodified` auf 0 setzen, Flag bleibt | solange Flag besteht |
| `local_ltqconsole_approval` | `responsible`, `usermodified` | Nachweis der Freigabe nach ADR-0007 | P5 | ja | Pseudonym statt Name, Nachweis bleibt | Widerruf plus 3 Jahre |
| `tool_ltqpresets_run` | `userid` | Nachweis von Konfigurationsänderungen | P2, P5 | ja | Pseudonym | 3 Jahre |
| `tool_ltqpresets_change` | keine (Werte sind Konfiguration) | Änderungsdetail | P0 | nein | entfällt | wie Lauf |
| `local_ltqbuilder_page` | `usermodified` | Bearbeitungsnachweis | P2 | ja | 0 setzen | solange Seite besteht |
| `local_ltqbuilder_revision` | `userid` | Urheberschaft je Revision | P2, P5 | ja | Pseudonym für Urheber (OP-5.T09) | nach ADR-0015 |
| `local_ltqbuilder_lock` | `userid` | Bearbeitungssperre | P2 | ja | Zeile löschen | bis Ablauf der Sperre |
| `local_ltqbuilder_starter` | `usermodified` | Installationsnachweis | P2 | ja | 0 setzen | solange installiert |
| `local_ltqcompliance_rule` | `usermodified` | Verantwortung für Regeln | P2 | ja | 0 setzen | solange Regel besteht |
| `local_ltqcompliance_cond` | keine | Regeldefinition | P0 | nein | entfällt | wie Regel |
| `local_ltqcompliance_asg` | `userid`, Zeitpunkte, Status, Nachweisverweis | Pflichtschulungsnachweis | P2, P5 | ja | im Vertragsverhältnis Pseudonym bis Fristende, danach löschen; Fristregel durch Kunden | 3 Jahre nach Ablauf (Standard) |
| `local_ltqcompliance_hist` | `userid`, `usermodified`, Status | Stichtagsnachweis | P5 | ja | wie `asg` | wie `asg` |
| `local_ltqcompliance_notice` | `recipientid`, `timesent` | Nachweis von Erinnerung und Eskalation | P2, P5 | ja | löschen mit `asg` | wie `asg` |
| `local_ltqaudit_grant` | `userid`, `grantedby`, `reason` | befristeter Prüferzugang | P5 | ja | Pseudonym | 3 Jahre nach Ende |
| `local_ltqaudit_change` | `actorid` | Änderungsprotokoll (US-E25-003) | P5 | ja | Pseudonym | 3 Jahre |
| `local_ltqaudit_seclog` | `actorid`, `relateduserid`, `ip` | Sicherheitsprotokoll (US-E19-010) | P5 | ja | Pseudonym, IP bleibt bis Frist | 3 Jahre |
| `local_ltqaudit_export` | `userid` | Verifikation von Prüfberichten | P5 | ja | Pseudonym | 3 Jahre |
| `local_ltqaudit_retention` | `usermodified` | Fristverwaltung | P2 | ja | 0 setzen | solange gültig |
| `local_ltqaudit_purge` | keine | Löschprotokoll | P0 | nein | entfällt | 3 Jahre |
| `local_ltqtemplates_tpl` | `usermodified` | Verantwortung für Vorlagen | P2 | ja | 0 setzen | solange Vorlage besteht |
| `local_ltqtemplates_ver` | `userid` | Urheber der Version | P2 | ja | 0 setzen | solange Version besteht |
| `local_ltqtemplates_cat` | keine | Freigabe für Kategorien | P0 | nein | entfällt | wie Vorlage |
| `local_ltqtemplates_use` | `userid` | Herkunft eines Kurses | P2 | ja | 0 setzen | solange Kurs besteht |
| `local_ltqreports_origin` | keine | Vorlagenbezug | P0 | nein | entfällt | wie Bericht |
| `local_ltqreports_explog` | `userid` | Exportprotokoll (US-E10-005) | P2, P5 | ja | Pseudonym | 3 Jahre |
| `tool_ltqexport_job` | `userid`, Exportdateien (P3, Dateibereich) | Exportauftrag | P2, P3 | ja | Auftrag löschen, Dateien löschen | Dateien 7 Tage, Auftrag 1 Jahr |
| `tool_ltqexport_item` | keine | Exportfortschritt | P0 | nein | mit Auftrag | wie Auftrag |
| `local_ltqplatform_examres` | `userid` | Prüfungsanmeldung | P2 | ja | 0 setzen | 90 Tage nach Termin |
| `local_ltqplatform_limit` | keine | Limitwarnungen | P0 | nein | entfällt | 1 Jahr |
| `local_ltqcontent_meta` | `usermodified` (`reviewerrole` ist eine Rolle) | Metadaten und Herkunft | P1 | ja | 0 setzen | solange Objekt besteht |
| `local_ltqcontent_profile`, `local_ltqcontent_profmap` | `usermodified`; `subjectid` beim Typ `user` | Feldprofile und ihre Zuordnung an Dienstnutzer | P1 | ja | `usermodified` auf 0; Zuordnung bleibt, bis das Konto gelöscht wird | solange gültig |
| `local_ltqxapi_pseudonym` | `userid`, `pseudonym` | Zuordnung für xAPI (US-E28-007 AK2) | P2, P4 | ja | Zeile löschen | bis Kontolöschung |
| `local_ltqxapi_lrs` | `confirmedby` | Nachweis Standort und AVV | P5 | ja | Pseudonym | 3 Jahre |
| `local_ltqcalendar_token` | `userid`, `tokenhash`, `timelastused` | Kalender-Abo | P2 | ja (ohne Token) | Zeile löschen | bis Rücksetzung oder Kontolöschung |
| `local_ltqexam_quiz` | `usermodified` | Prüfungseinstellung | P2 | ja | 0 setzen | solange Aktivität besteht |
| `local_ltqexam_log` | `userid`, `kind`, `timecreated` | Nachweis Sitzungsschutz | P2 | ja | Zeile löschen | 1 Jahr |
| `local_ltqa11y_statement` | `usermodified` | Verantwortung für Erklärung | P2 | ja | 0 setzen | solange gültig |
| `local_ltqa11y_report` | `userid`, `contactname`, `contactemail`, `description`, `lang`, `pagetype`, `url` | Barrieremeldung (US-E18-006) | P2 | ja | erledigte eigene Meldungen löschen; offene: Kontoverknüpfung, Kontaktdaten und Beschreibung (mittelbar Gesundheitsdaten) löschen, Seite und Status anonym behalten; Zuordnung über die E-Mail-Adresse nur für Meldungen ohne Konto und bestätigte Konten | 2 Jahre nach Erledigung; nie erledigte Meldungen 2 Jahre nach Eingang |
| `local_ltqterms_owned`, `local_ltqterms_mail` | `usermodified` (nur `mail`) | Texte je Mandant | P0 bzw. P2 | ja (`mail`) | 0 setzen | solange gültig |

Dateibereiche (P3 über `add_subsystem_link('core_files')`): `tool_ltqpresets/run`, `local_ltqbuilder/media`, `local_ltqtemplates/version`, `local_ltqtemplates/preview`, `tool_ltqexport/export`, `local_ltqaudit/export`. Externe Ziele (P4 über `add_external_location_link()`): `local_ltqxapi` (LRS mit `pseudonym`, Verb, Objekt, Zeit), `local_ltqplatform` (Kapazitätsplaner mit Zeitfenster und Anzahl, ohne Personenbezug, daher nur als Hinweis deklariert), `local_ltqaudit` (Weiterleitung des Sicherheitsprotokolls an das zentrale Logging der Plattform, Abschnitt 8.6).

**Prüfung [E]:** Eine statische CI-Prüfung liest `db/install.xml` jeder Komponente und schlägt fehl, wenn ein Feld mit Namen `userid`, `usermodified`, `*userid`, `actorid`, `recipientid`, `grantedby`, `confirmedby`, `ip`, `contact*` oder `email` nicht in `get_metadata()` steht oder eine Tabelle ohne Deklaration bleibt. Ergänzt den Privacy-Testrahmen aus 05, Abschnitt 12.

## 6 Web-Service-Katalog

### 6.1 Dienste

| Dienst (Kurzname) | Zweck | Freischaltung | Funktionen |
|---|---|---|---|
| `ltq_integration` | Drittsysteme und Automatisierung (US-E17-011, US-E10-005, US-E28-003) | aus; Admin aktiviert, legt Dienstnutzer mit Token an und ordnet ein Feldprofil zu (EP-07) | alle Funktionen der Spalte „Dienst = I“ |
| keiner (nur AJAX) | Oberflächen der Suite | Sitzung mit `sesskey` | Funktionen mit „Dienst = A“ |
| `ltq_platform` | reserviert für R2 (delegierter Support US-E24-007, Neuerungshinweise US-E23-016) | nur im SaaS, Dienstkonto aus der Provisionierung | im MVP leer |

**[E]** Im MVP ruft die SaaS-Schicht keine Web Services der Instanz auf. Alles, was Provisionierung und Betrieb brauchen, läuft über CLI, erzwungene Einstellungen und den Metrik-Endpunkt (Abschnitt 8). Das hält den Dienst `ltq_platform` bis R2 ohne Angriffsfläche.

### 6.2 Funktionen je Komponente

Typ `r` lesend, `w` schreibend. Capabilities ohne Quellenangabe sind Vorschläge dieses Dokuments [E]; die Namen der Konsole, der Presets und des Builders stammen aus Gesamtarchitektur, Abschnitt 7.4, und Theme und Builder, Abschnitt 5.6. Jede Funktion prüft zusätzlich den Flag-Dienst und liefert bei ausgeschaltetem Flag den Fehler `featuredisabled` (ADR-0013).

| Funktion | Typ | Capability (Kontext) | Dienst | Stories |
|---|---|---|---|---|
| `local_ltqconsole_get_features` | r | `local/ltqconsole:view` (System, Kategorie, Kurs) | A, I | US-E14-004, US-E14-006 |
| `local_ltqconsole_set_feature_state` | w | `local/ltqconsole:manageflags` | A, I | US-E14-004, US-E14-005, US-E14-006 |
| `local_ltqconsole_get_feature_impact` | r | `local/ltqconsole:manageflags` | A | US-E14-005, US-E22-004 |
| `local_ltqconsole_record_approval` | w | `local/ltqconsole:approve` (System) | A | US-E19-015 |
| `local_ltqconsole_revoke_approval` | w | `local/ltqconsole:approve` | A | US-E19-015 |
| `local_ltqconsole_search_settings` | r | `local/ltqconsole:view` | A | US-E14-002, US-E14-003 |
| `local_ltqconsole_get_extension_points` | r | `local/ltqconsole:view` | A | US-E28-010 |
| `local_ltqconsole_get_event_catalog` | r | `local/ltqconsole:view` | A, I | US-E28-002 |
| `tool_ltqpresets_export_preset` | r | `tool/ltqpresets:export` (System) | A, I | US-E14-007 |
| `tool_ltqpresets_plan_import` | r | `tool/ltqpresets:import` | A, I | US-E14-007, US-E14-010 |
| `tool_ltqpresets_apply_preset` | w | `tool/ltqpresets:import` | A, I | US-E14-007, US-E22-001 |
| `tool_ltqpresets_get_runs` | r | `tool/ltqpresets:import` | A, I | US-E14-011, US-E25-003 |
| `local_ltqbuilder_get_block_types` | r | `local/ltqbuilder:edit` | A | US-E13-002, US-E28-009 |
| `local_ltqbuilder_get_page` | r | `local/ltqbuilder:edit` | A, I | US-E13-001 |
| `local_ltqbuilder_save_draft` | w | `local/ltqbuilder:edit` | A | US-E13-001, US-E13-007 |
| `local_ltqbuilder_acquire_lock` | w | `local/ltqbuilder:edit` | A | US-E13-008 |
| `local_ltqbuilder_release_lock` | w | `local/ltqbuilder:edit` | A | US-E13-008 |
| `local_ltqbuilder_check_page` | r | `local/ltqbuilder:edit` | A | US-E13-009, US-E18-007 |
| `local_ltqbuilder_render_preview` | r | `local/ltqbuilder:edit` | A | US-E13-010 |
| `local_ltqbuilder_publish_page` | w | `local/ltqbuilder:publish` | A | US-E13-008 |
| `local_ltqbuilder_restore_revision` | w | `local/ltqbuilder:publish` | A | US-E13-007 |
| `local_ltqbuilder_export_pages` | r | `local/ltqbuilder:managetemplates` (System) | A, I | US-E20-004 |
| `local_ltqbuilder_import_pages` | w | `local/ltqbuilder:managepages` | A, I | US-E20-004 |
| `local_ltqcompliance_get_rules` | r | `local/ltqcompliance:managerules` (System, Kategorie) | A, I | US-E11-001 |
| `local_ltqcompliance_save_rule` | w | `local/ltqcompliance:managerules` | A, I | US-E11-001, US-E11-002, US-E11-003, US-E11-004, US-E11-005 |
| `local_ltqcompliance_preview_rule` | r | `local/ltqcompliance:managerules` | A | US-E11-001 |
| `local_ltqcompliance_get_my_assignments` | r | `local/ltqcompliance:viewown` (System) | A | US-E11-002, US-E11-004, US-E11-007 |
| `local_ltqcompliance_get_assignments` | r | `local/ltqcompliance:viewall`; Parameter `asof` für Stichtag | A, I | US-E11-008, US-E25-002 |
| `local_ltqcompliance_set_completion` | w | `local/ltqcompliance:manageassignments` | A, I | US-E11-002, US-E20-003 |
| `local_ltqteamview_get_team_status` | r | `local/ltqteamview:view` plus wirksame Freigabe (ADR-0007), je Person `local/ltqteamview:viewmember` im Nutzerkontext | A | US-E10-003, US-E11-006 |
| `local_ltqteamview_get_visibility` | r | `local/ltqteamview:viewvisibility`, Schlüssel `local_ltqteamview:transparency` | A | US-E10-013, US-E19-015 |
| `local_ltqaudit_grant_auditor` | w | `local/ltqaudit:manageauditors` (System) | A | US-E25-001 |
| `local_ltqaudit_revoke_auditor` | w | `local/ltqaudit:manageauditors` | A | US-E25-001 |
| `local_ltqaudit_get_report_sources` | r | `local/ltqaudit:view` | A | US-E28-008 |
| `local_ltqaudit_get_change_log` | r | `local/ltqaudit:view` | A, I | US-E25-003, US-E14-011 |
| `local_ltqaudit_get_security_log` | r | `local/ltqaudit:viewsecuritylog` | A, I | US-E19-010 |
| `local_ltqaudit_export_report` | w | `local/ltqaudit:export` | A, I | US-E25-006, US-E25-002 |
| `local_ltqaudit_verify_export` | r | `local/ltqaudit:verify` | A, I | US-E25-006 |
| `local_ltqaudit_get_retention` | r | `local/ltqaudit:view` | A | US-E25-008 |
| `local_ltqaudit_set_retention` | w | `local/ltqaudit:manageretention` | A | US-E25-008 |
| `local_ltqaudit_get_purge_log` | r | `local/ltqaudit:view` | A, I | US-E25-008 |
| `local_ltqtemplates_get_templates` | r | `local/ltqtemplates:use` (Kategorie) | A, I | US-E05-001 |
| `local_ltqtemplates_create_course` | w | `local/ltqtemplates:use` und `moodle/course:create` (Kategorie) | A, I | US-E05-001 |
| `local_ltqtemplates_publish_template` | w | `local/ltqtemplates:manage` (Kurs, Kategorie) | A | US-E05-002 |
| `local_ltqtemplates_get_job_status` | r | `local/ltqtemplates:use` | A, I | US-E05-001 |
| `local_ltqreports_get_templates` | r | `moodle/reportbuilder:edit` (Kern) | A | US-E10-001 |
| `local_ltqreports_create_from_template` | w | `moodle/reportbuilder:edit` (Kern) | A, I | US-E10-001 |
| `local_ltqreports_get_export_log` | r | `local/ltqreports:viewexportlog` | A, I | US-E10-005 |
| `report_ltqprogress_get_course_progress` | r | `report/ltqprogress:view` (Kurs) | A, I | US-E10-002 |
| `tool_ltqexport_start_job` | w | `tool/ltqexport:export` (System, Kategorie für Kurse) | A, I | US-E20-002, US-E20-003 |
| `tool_ltqexport_get_jobs` | r | `tool/ltqexport:export` | A, I | US-E20-002, US-E20-003 |
| `local_ltqcontent_get_course_structure` | r | `local/ltqcontent:read` und Sichtrecht im Kurs; Feldprofil | I | US-E28-003, US-E28-006 |
| `local_ltqcontent_get_content_text` | r | wie oben | I | US-E28-003, US-E28-004 |
| `local_ltqcontent_get_metadata` | r | `local/ltqcontent:read` | A, I | US-E28-005 |
| `local_ltqcontent_set_metadata` | w | `local/ltqcontent:editmetadata` (Kurs, Modul) | A, I | US-E28-005 |
| `local_ltqcontent_save_fieldprofile` | w | `local/ltqcontent:managefieldprofiles` (System) | A | US-E28-004 |
| `local_ltqplatform_get_limit_status` | r | `local/ltqplatform:viewlimits` (System) | A | US-E22-002 |
| `local_ltqplatform_request_exam_capacity` | w | `local/ltqplatform:reserveexam` (Modul) | A | US-E23-014 |
| `local_ltqcalendar_reset_token` | w | `local/ltqcalendar:subscribe` (System, eigener Nutzer) | A | US-E09-003 |
| `local_ltqexam_extend_session` | w | `mod/quiz:attempt` (Kern) im laufenden Versuch | A | US-E06-016 |
| `local_ltqa11y_submit_report` | w | keine; `loginrequired` falsch, Einmal-Token, Ratenbegrenzung je Netzwerk (A-5.D07) | A | US-E18-006 |
| `local_ltqa11y_update_report` | w | `local/ltqa11y:managereports` | A | US-E18-006 |
| `local_ltqxapi_confirm_lrs` | w | `local/ltqxapi:manage` (System) | A | US-E28-007 |

Weitere AJAX-Funktionen der Blöcke und Sichten (`block_ltqnext_get_items` für US-E02-001 und US-E03-001, `block_ltqgrading_get_items` für US-E02-006, `local_ltqfeedback_get_my_feedback` für US-E06-007, `local_ltqassessment_apply_gradescheme` für US-E06-015, `local_ltqpaths_apply_sequence` für US-E07-004, `local_ltqterms_save_mail_template` für US-E15-005, `local_ltqsso_test_connection` für US-E16-001 und US-E16-002, `tool_ltqapidocs_get_openapi` für US-E17-011) folgen denselben Regeln. Zusammen 70 Funktionen.

Bewusst ohne Web Service: Wiederherstellungscodes (`factor_ltqrecovery`, nur Formular mit erneuter Anmeldung), Bearbeitung von Sicherheits- und Änderungsprotokoll, Deinstallation. Berichtsdaten liefert der Kern über `core_reportbuilder_retrieve_report` (F-D10); die Mindestgruppengröße wirkt dort, weil die Aggregations-Datenquelle die Unterdrückung bereits in der Abfrage vornimmt (US-E10-004 AK2, A-5.D05).

### 6.3 Fehler, Paginierung, Dokumentation

| Thema | Regel [E] |
|---|---|
| Fehlercodes | Kern-Ausnahmen (`required_capability_exception`, `invalid_parameter_exception`) unverändert; eigene Codes als `moodle_exception` mit Komponente und festem Schlüssel: `featuredisabled`, `packagerestricted`, `approvalrequired`, `locked`, `conflict`, `schemaversionunsupported`, `limitreached` |
| Paginierung | Parameter `page` (ab 0) und `perpage` (Standard 50, höchstens 500); Rückgabe `total` und `items`. Für unveränderliche Protokolle zusätzlich `sinceid` für inkrementellen Abruf |
| Zeiten | Unix-Zeit in Sekunden, Zeitzone UTC; Darstellung ist Sache des Clients |
| Feldprofile | Funktionen mit Personenbezug wenden das Feldprofil des Dienstes vor der Rückgabe an (EP-07); Standardprofil „nur Inhalte“ |
| Dokumentation | `tool_ltqapidocs` erzeugt OpenAPI 3.1 aus den Beschreibungen des Kerns mit Erweiterungen `x-ltq-since`, `x-ltq-deprecated`, `x-ltq-feature`, `x-ltq-personal-data` (US-E17-011 AK1) |
| Vertrag | Je Funktion eine Signaturdatei (Parameter, Rückgabe, Typ, Capability). CI vergleicht gegen den letzten Release-Stand und lässt nur kompatible Änderungen zu (ADR-0024, Punkt 3) |

## 7 Event-Katalog

### 7.1 Aufbau eines Eintrags

Jede Ereignisklasse implementiert zusätzlich zur Kernbasis die Schnittstelle `\local_ltqconsole\event\documented` [E] mit zwei statischen Methoden: `get_other_schema()` liefert ein JSON Schema für `other`, `get_catalog_info()` liefert Datenschutzrelevanz, Audit-Kategorie und „seit Version“. Der Katalog-Generator aus EP-05 erzeugt daraus die Datei `events.json` nach Schema `ltq-events`. Beispiel eines Katalogeintrags:

```json
{
  "class": "\\local_ltqcompliance\\event\\assignment_completed",
  "component": "local_ltqcompliance",
  "crud": "u",
  "edulevel": "participating",
  "objecttable": "local_ltqcompliance_asg",
  "relateduserid": "required",
  "other": {
    "$schema": "https://json-schema.org/draft/2020-12/schema",
    "type": "object",
    "required": ["ruleidnumber", "cycle", "timecompleted"],
    "properties": {
      "ruleidnumber": { "type": "string", "maxLength": 100 },
      "cycle": { "type": "integer", "minimum": 1 },
      "timecompleted": { "type": "integer" },
      "timeexpires": { "type": ["integer", "null"] }
    },
    "additionalProperties": false
  },
  "personaldata": true,
  "auditcategory": "compliance",
  "xapi": "ltq-compliance/completed",
  "since": "1.0.0",
  "deprecated": null
}
```

Regeln [E]: `other` enthält nur Kennungen, Zahlen, Zustände und Schlüssel, keine Namen, E-Mail-Adressen oder Freitexte von Personen. `validate_data()` prüft im Entwicklermodus gegen das Schema. Ereignisse mit Objekt implementieren `get_objectid_mapping()`, Ereignisse mit IDs in `other` zusätzlich `get_other_mapping()` (F-D04), damit Restore und Logexport konsistent bleiben.

### 7.2 Ereignisse je Komponente

Spalten: crud nach Kern (`c`, `r`, `u`, `d`), edulevel `T` Lehren, `P` Teilnehmen, `O` sonstiges; „Person“ heißt `relateduserid` gesetzt oder personenbezogene Wirkung; „Audit“ nennt die Kategorie in `local_ltqaudit_change` bzw. im Sicherheitsprotokoll.

| Ereignis | crud | edu | `other` (Kernfelder) | Person | Audit | Stories |
|---|---|---|---|---|---|---|
| `local_ltqconsole\event\feature_state_updated` | u | O | `feature`, `oldstate`, `newstate`, `level` | nein | feature | US-E14-004, US-E25-003 |
| `local_ltqconsole\event\approval_recorded` | c | O | `feature`, `legalbasis` | nein | feature | US-E19-015 |
| `local_ltqconsole\event\approval_revoked` | u | O | `feature` | nein | feature | US-E19-015 |
| `local_ltqconsole\event\package_features_changed` | u | O | `added`, `removed` (Schlüssellisten) | nein | feature | US-E22-001, US-E22-004 |
| `tool_ltqpresets\event\preset_applied` | u | O | `runuuid`, `presetid`, `presetversion`, `schemaversion`, `origin`, `processid`, `changecount`, `skippedcount` | nein | preset | US-E14-007, US-E14-008, US-E14-011 |
| `tool_ltqpresets\event\preset_undone` | u | O | `runuuid`, `undonerunuuid`, `presetid`, `origin`, `changecount` | nein | preset | US-E14-007, US-E14-011 |
| `tool_ltqpresets\event\preset_failed` | u | O | `runuuid`, `presetid`, `origin`, `exitcode` | nein | preset | US-E14-008 |
| `tool_ltqpresets\event\preset_imported` | c | O | `presetid`, `presetversion`, `sha256`, `replaced` | nein | preset | US-E14-007 |
| `tool_ltqpresets\event\preset_deleted` | d | O | `presetid`, `presetversion`, `sha256` | nein | preset | US-E14-007 |
| `tool_ltqpresets\event\preset_exported` | r | O | `type` (configuration, preset), `presetid`, `presetversion`, `schemaversion`, `origin` | nein | preset | US-E14-007 |
| `local_ltqbuilder\event\page_created` | c | O | `pageuuid`, `kind`, `slug` | nein | nein | US-E13-001 |
| `local_ltqbuilder\event\revision_created` | c | O | `pageuuid`, `revisionid`, `schemaversion` | nein | nein | US-E13-007 |
| `local_ltqbuilder\event\page_published` | u | O | `pageuuid`, `revisionid` | nein | setting | US-E13-008 |
| `local_ltqbuilder\event\page_unpublished` | u | O | `pageuuid` | nein | setting | US-E13-008 |
| `local_ltqbuilder\event\revision_restored` | c | O | `pageuuid`, `revisionid`, `restoredfrom` | nein | setting | US-E13-007 |
| `local_ltqbuilder\event\page_deleted` | d | O | `pageuuid`, `kind` | nein | setting | US-E13-001 |
| `local_ltqbuilder\event\starter_installed` | c | O | `starterkey`, `version` | nein | setting | US-E12-007 |
| `local_ltqbuilder\event\pages_imported` | c | O | `pagecount`, `schemaversion` | nein | setting | US-E20-004 |
| `local_ltqcompliance\event\rule_created` | c | O | `ruleidnumber` | nein | compliance | US-E11-001 |
| `local_ltqcompliance\event\rule_updated` | u | O | `ruleidnumber`, `changedfields` | nein | compliance | US-E11-001, US-E11-002 |
| `local_ltqcompliance\event\rule_deleted` | d | O | `ruleidnumber` | nein | compliance | US-E11-001 |
| `local_ltqcompliance\event\assignment_created` | c | O | `ruleidnumber`, `cycle`, `timedue` | ja | compliance | US-E11-001, US-E11-002 |
| `local_ltqcompliance\event\assignment_withdrawn` | u | O | `ruleidnumber`, `cycle` | ja | compliance | US-E11-001 |
| `local_ltqcompliance\event\assignment_overdue` | u | O | `ruleidnumber`, `cycle`, `timedue` | ja | compliance | US-E11-002 |
| `local_ltqcompliance\event\assignment_completed` | u | P | `ruleidnumber`, `cycle`, `timecompleted`, `timeexpires` | ja | compliance | US-E11-003, US-E11-007 |
| `local_ltqcompliance\event\assignment_expired` | u | O | `ruleidnumber`, `cycle` | ja | compliance | US-E11-003 |
| `local_ltqcompliance\event\reminder_sent` | c | O | `ruleidnumber`, `offsetdays` | ja | nein | US-E11-004 |
| `local_ltqcompliance\event\escalation_sent` | c | O | `ruleidnumber`, `level`, `recipientcount` | ja | compliance | US-E11-005 |
| `local_ltqteamview\event\team_status_viewed` | r | O | `teamsize`, `via` (`view`, `ws`) | ja (Einzelansicht: `relateduserid`) | compliance | US-E10-003, US-E10-013 |
| `local_ltqteamview\event\member_access_denied` | r | O | `action` (`view`, `ws`) | ja | compliance | US-E10-003 |
| `local_ltqteamview\event\relations_imported` | u | O | `rows`, `created`, `changed`, `removed`, `errors` | nein | role | US-E16-014 |
| `local_ltqaudit\event\auditor_granted` | c | O | `timeend` | ja | role | US-E25-001 |
| `local_ltqaudit\event\auditor_expired` | u | O | keine | ja | role | US-E25-001 |
| `local_ltqaudit\event\report_exported` | c | O | `exportuuid`, `reporttype`, `format`, `sha256` | nein | export | US-E25-006 |
| `local_ltqaudit\event\export_verified` | r | O | `exportuuid`, `result` | nein | export | US-E25-006 |
| `local_ltqaudit\event\retention_updated` | u | O | `component`, `category`, `olddays`, `newdays` | nein | setting | US-E25-008 |
| `local_ltqaudit\event\purge_completed` | d | O | `component`, `category`, `deleted`, `cutoff` | nein | setting | US-E25-008 |
| `local_ltqtemplates\event\template_published` | c | O | `tpluuid`, `version` | nein | nein | US-E05-002 |
| `local_ltqtemplates\event\template_version_created` | c | O | `tpluuid`, `version` | nein | nein | US-E05-002 |
| `local_ltqtemplates\event\template_retired` | u | O | `tpluuid` | nein | nein | US-E05-002 |
| `local_ltqtemplates\event\course_created_from_template` | c | T | `tpluuid`, `version` | nein | nein | US-E05-001 |
| `local_ltqreports\event\report_created_from_template` | c | O | `templatekey`, `templateversion` | nein | nein | US-E10-001 |
| `local_ltqreports\event\report_exported` | r | O | `reporttype`, `format`, `rowcount`, `aggregated` | nein | export | US-E10-005, US-E10-004 |
| `report_ltqprogress\event\report_viewed` | r | T | keine | nein | nein | US-E10-002 |
| `tool_ltqexport\event\export_started` | c | O | `jobuuid`, `kind`, `itemcount` | nein | export | US-E20-002, US-E20-003 |
| `tool_ltqexport\event\export_completed` | u | O | `jobuuid`, `status`, `filecount`, `sha256` | nein | export | US-E20-002, US-E20-003 |
| `tool_ltqexport\event\export_downloaded` | r | O | `jobuuid` | nein | export | US-E20-003, US-E19-010 |
| `local_ltqcontent\event\metadata_updated` | u | T | `component`, `itemtype`, `provenance`, `previousprovenance` | nein | nein | US-E28-005 |
| `local_ltqcontent\event\content_retrieved` | r | O | `function`, `serviceid`, `itemcount` | nein | nein | US-E28-003 |
| `local_ltqcontent\event\fieldprofile_updated` | u | O | `shortname` | nein | setting | US-E28-004 |
| `local_ltqxapi\event\lrs_confirmed` | c | O | `endpointhost`, `location`, `identifiable` | nein | setting | US-E28-007 |
| `local_ltqplatform\event\limit_reached` | c | O | `limitkey`, `level`, `value`, `limitvalue` | nein | nein | US-E22-002 |
| `local_ltqplatform\event\exam_capacity_requested` | c | T | `reservationuuid`, `participants`, `timestart`, `duration` | nein | nein | US-E23-014 |
| `local_ltqplatform\event\exam_capacity_answered` | u | T | `reservationuuid`, `status`, `maxallowed` | nein | nein | US-E23-014 |
| `local_ltqcalendar\event\token_reset` | u | P | keine | ja | nein | US-E09-003 |
| `local_ltqexam\event\session_extended` | u | P | `attemptid`, `minutes` | ja | nein | US-E06-016 |
| `local_ltqa11y\event\statement_published` | u | O | `version`, `lang` | nein | nein | US-E18-005 |
| `local_ltqa11y\event\barrier_reported` | c | P | `reference`, `pagetype` | nein | nein | US-E18-006 |
| `local_ltqa11y\event\barrier_report_updated` | u | O | `reference`, `status` | nein | nein | US-E18-006 |
| `local_ltqterms\event\mail_template_updated` | u | O | `mailkey`, `lang` | nein | setting | US-E15-005 |
| `factor_ltqrecovery\event\codes_generated` | c | O | `count` | ja | auth | US-E16-006 |
| `factor_ltqrecovery\event\code_used` | u | O | `remaining` | ja | auth | US-E16-006 |

Summe: 58 Ereignisse. Keine Ereignisse für reine Lesezugriffe auf eigene Daten (Dashboard, Blöcke), damit das Standardlog nicht wächst (R-PERF-01, Datensparsamkeit).

### 7.3 Genutzte Kern-Ereignisse

| Kern-Ereignis (F-D20, F-D08) | Beobachter | Wirkung |
|---|---|---|
| `user_created`, `user_updated`, `cohort_member_added`, `role_assigned` | `local_ltqcompliance` | Regel-Neuberechnung für die Person als Ad-hoc-Task (US-E11-001 AK1) |
| `course_completed` | `local_ltqcompliance` | Zuweisung abschließen, Historie fortschreiben |
| `user_deleted` | alle Komponenten mit P2 | Aufräumen nach Privacy-Tabelle (Abschnitt 5), weil keine Fremdschlüssel-Constraints greifen (F-D02) |
| `course_deleted`, `course_category_deleted` | `local_ltqcompliance`, `local_ltqtemplates`, `local_ltqconsole`, `local_ltqcontent`, `local_ltqbuilder` | Regeln deaktivieren statt löschen, Flags und Metadaten des Kontexts entfernen, Vorlagen behalten (`sourcecourseid` leeren) |
| `config_log_created`, `capability_assigned`, `capability_unassigned` | `local_ltqaudit` | Eintrag in `local_ltqaudit_change` (US-E25-003) |
| `user_loggedin`, `role_assigned`, `config_log_created` | `local_ltqaudit` (Teilfunktion Security-Log) | Eintrag in `local_ltqaudit_seclog` binnen 1 Minute (US-E19-010 AK1) |

Alle Beobachter prüfen zuerst den Flag-Dienst und arbeiten nur mit Kennungen. Aufwendige Folgen laufen als Ad-hoc-Task, damit das auslösende Ereignis nicht verzögert wird.

## 8 Schnittstellen zur SaaS-Schicht

### 8.1 Übersicht

```mermaid
flowchart LR
  subgraph K[Kontrollebene]
    portal[Portal und Kontroll-API]
    op[ltq-operator]
    planer[Kapazitätsplaner]
    mon[Prometheus und Loki]
  end
  subgraph I[Instanz]
    cfg[config.php mit erzwungenen Einstellungen]
    cli[Kern-CLI und tool_ltqpresets cli]
    plat[local_ltqplatform]
    metrics[tool_ltqmetrics Endpunkt]
    audit[local_ltqaudit Security-Log]
    exp[tool_ltqexport cli]
  end
  op -->|S1 Werte rendern| cfg
  op -->|S1 Jobs im Pod| cli
  op -->|S2 Paket und Limits| cfg
  cfg --> plat
  mon -->|S3 Abruf mit Token| metrics
  plat -->|S4 einzige ausgehende Verbindung| planer
  audit -->|S5 JSON Lines auf stderr| mon
  op -->|S6 Exportjob| exp
```

| Nr. | Schnittstelle | Richtung | Format und Schema | Stories |
|---|---|---|---|---|
| S1 | Provisionierung, Setup, Upgrade | Kontrollebene zu Instanz | CLI mit Exit-Codes und JSON-Ausgabe `ltq-cli-result`; erzwungene Einstellungen in `config.php` | US-E21-003, US-E21-006, US-E23-004 |
| S2 | Paketrechte und Limits | Kontrollebene zu Instanz | `packagefeatures` (JSON-Liste) und `limits` (JSON nach `ltq-limits`) als erzwungene Einstellungen | US-E22-001, US-E22-002, US-E22-003, US-E22-004 |
| S3 | Monitoring | Instanz zu Kontrollebene (Abruf) | Prometheus-Textformat, Metriken mit Präfix `ltq_` | US-E23-001, US-E23-006, US-E23-010 |
| S4 | Kapazitäts-API | Instanz zu Kontrollebene (Aufruf) | HTTPS, JSON nach `ltq-capacity` v1, Instanz-Token | US-E23-014 |
| S5 | Weiterleitung Sicherheitsprotokoll | Instanz zu Logging | JSON Lines nach `ltq-seclog` | US-E19-010, US-E23-008 |
| S6 | Vollexport und Exit | Kontrollebene zu Instanz | Exportpaket mit `ltq-export-manifest` | US-E20-001, US-E20-005 |

Es gibt keinen Lizenzschlüssel und keine Funktion, die eine Instanz bei fehlender Verbindung zur Kontrollebene einschränkt (R-OS-04, R-OS-09). Ohne SaaS-Schicht sind `packagefeatures` und `limits` leer: alle Funktionen sind erlaubt, keine Limits gelten.

### 8.2 S1 Provisionierung

Der Operator rendert `config.php` aus den Werten der Ressource `LtqInstance` (04, Abschnitt 5). Einstellungen der Suite, die der Betrieb setzt, stehen ausschließlich in `$CFG->forced_plugin_settings` [F, config-dist.php; ADR-0013]:

| Komponente | Schlüssel | Inhalt | Quelle |
|---|---|---|---|
| `local_ltqconsole` | `packagefeatures` | JSON-Liste erlaubter Feature-Schlüssel, leer = alle | Paketdefinition (04, Abschnitt 9.1) |
| `local_ltqplatform` | `instanceid` | UUID der Instanz aus der Kontrollebene | `LtqInstance` |
| `local_ltqplatform` | `limits` | JSON nach `ltq-limits` (8.3) | Paketdefinition |
| `local_ltqplatform` | `capacityapiurl` | Basis-URL des Kapazitätsplaners | Plattform |
| `local_ltqplatform` | `tokenfile` | Pfad zur eingehängten Secret-Datei mit Instanz-Token; das Token steht nie in Datenbank oder Preset | OpenBao |
| `local_ltqplatform` | `readonly` | `0` oder `1`, Nur-Lese-Modus nach Vertragsende (04, Abschnitt 5.5) | Deprovisionierung |
| `local_ltqplatform` | `portalurl` | HTTPS-Adresse der Paketverwaltung im Kundenportal (optional; Änderung 2026-12-01, `local_ltqplatform` 0.1.0) | Plattform |
| `local_ltqplatform` | `notices` | Hinweise der Plattform für die Administration (Format im README von `local_ltqplatform`; Änderung 2026-12-01) | Plattform |
| `local_ltqplatform` | `examthreshold`, `examleadhours` | Schwellwert und angezeigte Vorlaufzeit der Prüfungsanmeldung (US-E23-014; Änderung 2026-12-01) | Paketdefinition |
| `tool_ltqmetrics` | `tokenfile` | Pfad zum Abruf-Token des Metrik-Endpunkts | OpenBao |

CLI-Vertrag [E]: Jedes CLI-Skript der Suite (`tool_ltqpresets/cli/apply.php`, `cli/export.php`, `tool_ltqexport/cli/manifest.php`, `local_ltqconsole/cli/features.php`) unterstützt `--json` und schreibt dann genau ein JSON-Objekt nach `ltq-cli-result` auf stdout: `{"schemaVersion":"1.0.0","command":"...","status":"ok|error","exitCode":0,"runUuid":"...","changes":12,"skipped":0,"messages":[...]}`. Exit-Codes nach ADR-0013 (0 bis 4; Code 4 für ungültige Aufrufe seit der Änderung vom 2026-12-01). Der Operator wertet nur Exit-Code und JSON aus, nie Textausgaben.

### 8.3 S2 Paketrechte und Limits

Beispiel `limits` nach Schema `ltq-limits` 1.0:

```json
{
  "schemaVersion": "1.0.0",
  "package": { "name": "professional", "version": 3 },
  "limits": {
    "users": { "max": 1000, "count": "accounts_not_suspended", "warnAt": [80, 100] },
    "courses": { "max": 500, "warnAt": [80, 100] },
    "storageGb": { "max": 200, "warnAt": [80, 100], "enforcedBy": "platform" }
  }
}
```

- `local_ltqplatform` berechnet Nutzer- und Kurszahl in der Instanz und schreibt Warnstufen nach `local_ltqplatform_limit` (US-E22-002 AK1). Bei 100 % Nutzer greifen die Stellschrauben aus 04, Abschnitt 9.2. Speicher misst die Plattform, weil moodledata außerhalb der Datenbank liegt.
- Die Zählweise (`count`) ist ein Feld des Schemas, damit eine Entscheidung zu OP-5.SD-06 ohne Codeänderung umgesetzt wird.
- Paketwechsel ändern nur diese Werte und wenden das Paket-Preset per CLI an; Daten bleiben unberührt (US-E22-004).

### 8.4 S3 Monitoring

Endpunkt `admin/tool/ltqmetrics/metrics.php` (bzw. unter `public/` ab 5.1), Abruf nur mit Bearer-Token und nur aus dem Monitoring-Namespace (NetworkPolicy). Werte werden von einem geplanten Task berechnet und im MUC gehalten; der Abruf fragt die Datenbank nicht ab [E].

Änderung 2026-12-01 (Umsetzung in `tool_ltqmetrics` 0.1.0, nach Review Runde 2):

- **Aktualität:** Jeder Sammler hat eine eigene Zwischenspeicherdauer (15 bis 300 Sekunden, aktive Konten eine Stunde). Ist ein Wert abgelaufen, weil der Cron steht, erhebt der Abruf ihn neu, damit der Endpunkt den Stillstand meldet und die KEDA-Skalierung nicht vom Cron abhängt.
- **Abrufweg:** Der Kern leitet Anfragen, deren Host nicht zu `wwwroot` passt, vor dem Plugin um (303). Prometheus fragt deshalb einen internen Listener des Web-Pods auf einem eigenen Metrik-Port (9180) ab, der nur den Endpunkt bedient, den Host von `wwwroot` setzt und die Server-Variable `LTQMETRICS_LISTENER=1` übergibt. Die NetworkPolicy öffnet nur diesen Port für den Monitoring-Namespace; der öffentliche Server-Block sperrt den Pfad; mit `listeneronly` beantwortet das Plugin nur Anfragen über den Listener.
- **Token:** je Instanz aus OpenBao (`tokenfile`), bis zu zwei Zeilen für die Rotation (aktuelles und nächstes Token).
- **Reihenfolge der Antworten:** 404 (aus, kein Token, nicht über den Listener), 403 (Erlaubnisliste), 401 (Token), erst danach 405 und 503.
- Die vollständige Liste mit Labels und Kardinalität steht im README des Plugins. Die Tabelle unten zeigt den umgesetzten Stand; Ergänzungen gegenüber der ursprünglichen Tabelle sind mit „neu“ markiert.

| Metrik | Typ | Labels | Bedeutung | Stories |
|---|---|---|---|---|
| `ltq_build_info` | gauge (1) | `moodle_version`, `moodle_release`, `moodle_branch`, `php_version`, `db_type`, `db_version`, `theme`, `suite_version` | Versionsmatrix (Labels ergänzt) | US-E23-006 |
| `ltq_plugin_info` | gauge (1) | `component`, `version`, `release`, `source` (`suite`, `addon`) | Inventar je Plugin: Plugins der Suite und alle Plugins, die keine Standard-Plugins des Kerns sind; höchstens 200 (`release` und `source` ergänzt) | US-E23-006, US-E29-002 |
| `ltq_plugin_info_truncated` | gauge | keine | Plugins jenseits der Grenze (neu) | US-E23-006 |
| `ltq_users_accounts` | gauge | `state` (`active`, `suspended`) | Konten | US-E22-002, US-E22-008 |
| `ltq_users_active` | gauge | `window` (`1d`, `7d`, `30d`) | aktive Nutzer, Fenster ab voller Stunde, einmal je Stunde erhoben, Werte unter 5 als 0 (`7d` ergänzt) | US-E22-008 |
| `ltq_courses` | gauge | `visible` | Kurse | US-E22-002 |
| `ltq_cron_last_start_timestamp_seconds` | gauge | keine | letzter Start des Crons (neu) | US-E23-001 |
| `ltq_cron_last_success_timestamp_seconds` | gauge | keine | letzter erfolgreicher Abschluss einer geplanten Aufgabe | US-E23-001 |
| `ltq_cron_last_success_age_seconds` | gauge | keine | Alter dieses Abschlusses, -1 wenn nie (neu) | US-E23-001 |
| `ltq_scheduled_task_failures` | gauge | keine | geplante Aufgaben mit Fehler im letzten Lauf (neu) | US-E23-001 |
| `ltq_task_failures` | gauge | `component` | dasselbe je Komponente (geplante Aufgaben) | US-E23-001 |
| `ltq_adhoc_queue_length` | gauge | keine | wartende Ad-hoc-Tasks gesamt (Label `component` in eigene Familie verschoben) | US-E23-010 |
| `ltq_adhoc_queue_length_by_component` | gauge | `component` | wartende Ad-hoc-Tasks je Komponente, höchstens 50 (neu) | US-E23-010 |
| `ltq_adhoc_oldest_age_seconds` | gauge | keine | Alter der ältesten Aufgabe | US-E23-010 |
| `ltq_adhoc_failed`, `ltq_adhoc_running`, `ltq_adhoc_scheduled` | gauge | keine | fehlgeschlagene, laufende, später geplante Ad-hoc-Tasks (neu) | US-E23-010 |
| `ltq_maintenance_mode` | gauge | `mode` (`web`, `cli`) | Wartungsmodus (neu) | US-E23-001 |
| `ltq_upgrade_pending` | gauge | keine | Code neuer als Datenbank (neu) | US-E23-006 |
| `ltq_feature_enabled` | gauge | `feature` | Instanzwert der Flags (nur mit `local_ltqconsole`) | US-E22-001 |
| `ltq_limit_usage_ratio` | gauge | `limit` | Auslastung je Limit, nur von `local_ltqplatform` über den Hook `metrics_collection` | US-E22-002 |
| `ltq_exam_reserved_participants` | gauge | `window_start` (Stunde) | angemeldete Prüfungsteilnehmende der nächsten 7 Tage, nur von `local_ltqplatform` über den Hook | US-E23-014 |
| `ltq_metrics_collector_up`, `ltq_metrics_collector_duration_seconds`, `ltq_metrics_collected_timestamp_seconds`, `ltq_metrics_rejected_samples` | gauge | `collector` | Zustand der Sammler des Endpunkts (neu) | US-E23-001 |
| `ltq_metrics_auth_failures_total` | counter | `reason` (`address`, `token`) | abgewiesene Abrufe (neu) | US-E23-001 |

Labels enthalten nie Namen, E-Mail-Adressen, Nutzer-IDs, Kurs- oder Testnamen (US-E23-001 AK4, 05 Abschnitt 9.4). Der Hook `metrics_collection` weist Label-Namen ab, die auf Personen oder einzelne Datensätze zeigen, auch als Teil längerer Namen, sowie Label-Werte mit Leerraum, `@`, IP-Adressen oder numerischen Kennungen.

### 8.5 S4 Kapazitäts-API

Ablauf in 04, Abschnitt 8.3. Vertrag `ltq-capacity` v1 [E]:

```json
{
  "request": {
    "method": "POST",
    "path": "/v1/instances/{instanceid}/exam-reservations",
    "body": { "reference": "uuid", "start": "2027-03-01T08:00:00Z", "durationMinutes": 90, "participants": 450 }
  },
  "responses": {
    "201": { "reservationId": "string", "status": "confirmed" },
    "409": { "status": "rejected", "maxParticipants": 300, "earliestStart": "2027-03-03T08:00:00Z", "reason": "leadtime|quota|capacity" },
    "401": { "status": "error", "reason": "token" }
  }
}
```

`reference` ist die `uuid` aus `local_ltqplatform_examres`; Kurs, Test und Person verlassen die Instanz nicht. Stornierung über `DELETE` auf denselben Pfad mit Reservierungs-ID. Zeitüberschreitung nach 5 Sekunden führt zum Status `unconfirmed` (04, Abschnitt 8.3).

Änderung 2026-12-01 (Review von `local_ltqplatform` 0.1.0, QA-L0.1.0-003 und -004) [E]:

- `local_ltqplatform` liest alle Werte aus 8.2 nur aus `forced_plugin_settings`; in der Datenbank gespeicherte Werte wirken nicht. `capacityapiurl` muss `https://` sein.
- Stornierung über die Referenz: `DELETE /v1/instances/{instanceid}/exam-reservations?reference={uuid}` storniert eine Reservierung, die der Planer unter dieser Referenz angelegt hat, auch wenn die Antwort auf `POST` die Instanz nicht erreicht hat (Zeitüberschreitung). Antworten wie bei der Stornierung mit Reservierungs-ID: 204 storniert, 404 keine Reservierung unter der Referenz. Der Planer muss `reference` dafür eindeutig je Instanz speichern (OP-7.L02).

### 8.6 S5 Weiterleitung Sicherheitsprotokoll

`local_ltqaudit` schreibt jeden Eintrag in `local_ltqaudit_seclog` und zusätzlich eine Zeile nach `ltq-seclog` 1.0 auf stderr des PHP-Prozesses; Fluent Bit übernimmt sie nach Loki (04, Abschnitt 12):

```json
{"schemaVersion":"1.0.0","ts":"2027-03-01T08:00:00Z","instance":"uuid","event":"\\core\\event\\role_assigned","category":"role","actor":42,"related":77,"context":1,"ip":"192.0.2.10","requestId":"..."}
```

Nur numerische Kennungen der Instanz, keine Namen. Die IP folgt der Logregel der Plattform (7 Tage voll, danach gekürzt). Ohne Plattform (Selbsthosting) ist die Weiterleitung abschaltbar, die Tabelle bleibt die Quelle.

### 8.7 S6 Vollexport und Exit

Der Vollexport nach US-E20-001 ist ein Job des Operators (04, Abschnitt 15.1): Datenbank-Dump im Format der Datenbank, Archiv von moodledata, Manifest und Prüfsummen. Der Beitrag der Instanz ist `tool_ltqexport/cli/manifest.php`, das den Instanzteil des Manifests erzeugt: Moodle-Release, PHP-Version, Datenbanktyp, Plugin-Liste mit Version und Lizenz (US-E20-001 AK2), dazu aktuelles Preset und Branding-Paket als eigenständige Dateien (9.3). Lizenzangaben stammen aus der SBOM des Releases (A-5.D08).

## 9 Datenportabilität

### 9.1 Grundsätze

1. **Kernformat vor Eigenformat.** Wo der Kern ein Export- und Importformat hat, wird es genutzt; die Suite liefert nur Bündelung, Massenablauf und Manifest.
2. **Lesbar ohne [PRODUKTNAME].** Jede Datenart liegt in mindestens einem offenen, ohne Moodle lesbaren Format vor (CSV in UTF-8, JSON, PDF/A, ODS) und, wo sinnvoll, in einem Format, das eine Standard-Moodle-Instanz wieder einliest (MBZ, CSV von `tool_uploaduser`).
3. **Dokumentiertes Schema.** Eigene CSV- und JSON-Formate haben ein JSON Schema bzw. eine CSV-Spaltenbeschreibung im Register (Abschnitt 10) und eine Versionsangabe im Manifest.
4. **Prüfsummen.** Jede Datei eines Exportpakets erhält SHA-256 im Manifest (US-E20-001 AK1, US-E25-006 AK1).
5. **Keine Konvertierung in Fremdformate anderer LMS** über das hinaus, was der Kern kann (US-E20-010 ist Won't).

### 9.2 Exportformate je Datenart

| Datenart | Format(e) | Werkzeug | Wiedereinlesen | Stories |
|---|---|---|---|---|
| Kurse | MBZ (Moodle-Backup) | Kern-Backup, Massenablauf `tool_ltqexport` | Kern-Restore in Standard-Moodle gleicher oder neuerer Version; Eigenplugin-Inhalte werden übersprungen und protokolliert | US-E20-002 |
| Kurse (Austausch) | IMS Common Cartridge, soweit der Kern exportiert | Kern (F-D14) | Import über Kern-Konverter `imscc1`, `imscc11` | US-E20-002 (A-5.D01) |
| Fragen | Moodle XML, GIFT (Kern); QTI ab R2 | Kern-Fragenbank; `qformat_ltqqti` | Kern-Import; QTI-Import R2 | US-E17-006 |
| Nutzer | CSV im Spaltenformat von `tool_uploaduser`; JSON nach `ltq-dataset-users` | `tool_ltqexport` über Kern-Dataformat (F-D11), Kern-Massendownload (F-D13) | `tool_uploaduser` ohne Umformung | US-E20-003 |
| Einschreibungen | CSV und JSON (`ltq-dataset-enrolments`: Kurs-`shortname` bzw. `idnumber`, Nutzer-`username`, Methode, Rolle, Zeitraum) | `tool_ltqexport` | Kern-Upload mit Einschreibespalten von `tool_uploaduser` | US-E20-003 |
| Bewertungen | Kern-Bewertungsexport ODS, TXT (CSV), XLS, XML (F-D12); JSON `ltq-dataset-grades` mit Endnoten | Kern, Massenablauf `tool_ltqexport` | Kern-Bewertungsimport CSV bzw. XML | US-E20-003 (AK2: 100 % Übereinstimmung der Endnoten) |
| Abschlüsse | CSV und JSON `ltq-dataset-completions` | `tool_ltqexport` | Lesbar; Wiedereinlesen über Kurs-Backup mit Nutzerdaten | US-E20-003 |
| Zertifikate | PDF je Ausstellung plus CSV/JSON `ltq-dataset-certificates` (Prüfcode, Ausstellung, Gültig bis) | `tool_ltqexport` mit `mod_customcert` | Lesbar, Prüfcodes bleiben in der Kursdatensicherung | US-E20-003, US-E08-002, US-E11-007 |
| Pflichtschulungen | JSON `ltq-compliance-export` (Regeln über `idnumber`, Zuweisungen, Historie) und CSV je Tabelle | `tool_ltqexport`, Regeln zusätzlich im Preset | Regeln per Preset; Nachweise lesend | US-E20-003, US-E25-002 |
| Audit und Nachweise | PDF/A und CSV mit SHA-256 | `local_ltqaudit` | Verifikation über Prüfsumme | US-E25-006 |
| Kompetenzrahmen | CSV des Kerns | `tool_lpimportcsv` (Kern) | Kern-Import | US-E28-006 |
| Konfiguration | JSON `ltq-preset` | `tool_ltqpresets` (UI, CLI, Web Service) | Preset-Import, idempotent | US-E14-007, US-E14-008 |
| Branding | ZIP `ltq-branding`: `tokens.json` (`tokens` 1.x), Logos und Bilder, Builder-Seiten (`ltq-page`), Starter-Site-Einstellungen, Manifest | `theme_ltq` und `local_ltqbuilder` | Import in frische Instanz mit öffentlichem Theme, visuelle Abweichung unter 1 % | US-E20-004 |
| Builder-Seiten | ZIP mit `page.json` und Medien (Teil von Branding) | `local_ltqbuilder` | Import, unbekannte Blocktypen bleiben erhalten | US-E20-004, US-E13-001 |
| Kursvorlagen | MBZ je Version plus `manifest.json` | `local_ltqtemplates` | Kern-Restore, Vorlagenimport | US-E05-002 |
| Lernaktivitäten (Statements) | xAPI 1.0.3 im LRS des Kunden | `logstore_xapi` und `local_ltqxapi` | Daten liegen beim Kunden | US-E28-007 |
| Logs | CSV, ODS, JSON über Kern-Logbericht | Kern | lesend | US-E20-001 |
| Gesamte Instanz | Datenbank-Dump, moodledata-Archiv, Manifest | Operator mit `tool_ltqexport/cli/manifest.php` | Exit-Handbuch, Exit-Test je Release | US-E20-001, US-E20-005 |

### 9.3 Exportpaket und Manifest

Jeder Export von `tool_ltqexport` und der Vollexport tragen ein Manifest nach `ltq-export-manifest` 1.0 [E]:

```json
{
  "schemaVersion": "1.0.0",
  "createdAt": "2027-03-01T08:00:00Z",
  "kind": "datasets",
  "source": {
    "moodleRelease": "5.3.1",
    "suiteVersion": "1.0.0",
    "php": "8.3",
    "database": "postgres",
    "plugins": [ { "component": "local_ltqcompliance", "version": "2027030100", "license": "GPL-3.0-or-later" } ]
  },
  "files": [
    { "path": "users.csv", "format": "text/csv", "schema": "ltq-dataset-users", "schemaVersion": "1.0.0", "rows": 5000, "sha256": "..." },
    { "path": "grades.json", "format": "application/json", "schema": "ltq-dataset-grades", "schemaVersion": "1.0.0", "rows": 41230, "sha256": "..." }
  ],
  "personalData": true,
  "expiresAt": "2027-03-08T08:00:00Z"
}
```

Exportpakete mit Personenbezug werden nur über `pluginfile` mit Capability-Prüfung oder, beim Vollexport, verschlüsselt im Portal ausgeliefert (US-E20-001 AK1).

Änderung 2026-12-02 (`tool_ltqexport` 0.1.0, Review Runde 1), kompatibel innerhalb von 1.0.0: Jedes Manifest trägt `"$schema"` (bis OP-5.DA-02 relativ `ltq-export-manifest/1.0.0/schema.json`). Im Kursexport (`kind` `coursebackup`) nennt `source.plugins` nur die zusätzlichen Plugins der exportierten Kurse, ohne genaue PHP- und Datenbankversion; `phpVersion` und `databaseVersion` stehen nur im Manifest des Instanzteils. `files[]` hat je Kurssicherung `userData` (tatsächlich enthaltene Nutzerdaten nach den Prüfungen des Kerns), `personalData` ist wahr, sobald eine Datei Nutzerdaten enthält; `skipped[]` hat `reasonCodes` (stabile Schlüssel) neben dem englischen `reason`.

### 9.4 Rundlauftests

| Test | Ablauf | Kriterium |
|---|---|---|
| Nutzer | Export CSV, Import mit `tool_uploaduser` in leere Instanz | gleiche Anzahl, gleiche Profilfelder |
| Bewertungen | Export, Vergleich mit `grade_grades` der Quelle | Endnoten 100 % gleich (US-E20-003 AK2) |
| Kurse | MBZ-Export, Restore in Standard-Moodle ohne Suite | Kernaktivitäten vollständig, Protokoll der übersprungenen Elemente (US-E20-002 AK2, AK3) |
| Konfiguration | Preset-Export, Import in leere Instanz, erneuter Export | keine Differenz (US-E14-007 AK2) |
| Branding | Paketexport, Import, Screenshot-Vergleich | Abweichung unter 1 % (US-E20-004 AK2) |
| Pflichtschulungen | JSON-Export gegen Stichtagsbericht | gleiche Zustände zu drei Stichtagen |

Die Tests laufen nächtlich in Ring 2 der CI (06, Abschnitt 3.3) auf 5.0 und 5.3.

## 10 JSON-Formate und Schemaversionen

Register der öffentlichen Formate [E]. Alle Schemata im Dialekt JSON Schema 2020-12, veröffentlicht unter `[SCHEMA-BASIS]/<format>/<version>/schema.json` (OP-5.DA-02). Dateien tragen `"$schema"` mit dieser URI und `"schemaVersion"` nach SemVer.

| Format | Version | Eigentümer | Inhalt | Festgelegt in |
|---|---|---|---|---|
| `ltq-preset` | 1.0.0 | `tool_ltqpresets` | Flags, Einstellungen, Tokens, Seitenverweise, Sperren | ADR-0013 |
| `tokens` | 1.x | `theme_ltq` | Design-Tokens; DTCG ab R2 | 02, Abschnitt 4.1 |
| `ltq-page` | 1.0.0 | `local_ltqbuilder` | Seitendokument mit Blöcken und Blockversionen | ADR-0015, 02 Abschnitt 5.3 |
| `ltq-starter` | 1.0.0 | `local_ltqbuilder` | Starter-Site-Paket und Objektliste | 02, Abschnitt 7 |
| `ltq-branding` | 1.0.0 | `theme_ltq` | Manifest des Branding-Pakets | dieses Dokument, 9.2 |
| `ltq-export-manifest` | 1.0.0 | `tool_ltqexport` | Manifest aller Exporte | dieses Dokument, 9.3 |
| `ltq-dataset-users`, `-enrolments`, `-grades`, `-completions`, `-certificates` | 1.0.0 | `tool_ltqexport` | Datensätze der Portabilität | dieses Dokument, 9.2 |
| `ltq-compliance-export` | 1.0.0 | `local_ltqcompliance` | Regeln, Zuweisungen, Historie | dieses Dokument, 4.5 |
| `ltq-compliance-escalation` | 1.0.0 | `local_ltqcompliance` | Eskalationsstufen im Regelfeld | dieses Dokument, 4.5 |
| `ltq-a11y-statement` | 1.1.0 | `local_ltqa11y` | Inhalt der Barrierefreiheitserklärung; 1.1.0 ergänzt optional `service` (§ 14 mit Anlage 3 BFSG), Marktüberwachungsbehörde in `enforcement` und `formats` (§ 4 BITV 2.0), 1.0.0 bleibt lesbar | dieses Dokument, 4.10 |
| `ltq-events` | 1.0.0 | `local_ltqconsole` | Event-Katalog | dieses Dokument, 7.1 |
| `ltq-seclog` | 1.0.0 | `local_ltqaudit` | weitergeleitete Sicherheitseinträge | dieses Dokument, 8.6 |
| `ltq-limits` | 1.0.0 | `local_ltqplatform` | Paketlimits | dieses Dokument, 8.3 |
| `ltq-capacity` | v1 (API) | Kontroll-API | Kapazitätsreservierung | dieses Dokument, 8.5 |
| `ltq-cli-result` | 1.0.0 | alle CLI-Skripte | Ergebnis eines CLI-Aufrufs | dieses Dokument, 8.2 |
| `ltq-preset-runsummary` | 1.0.0 | `tool_ltqpresets` | Zusammenfassung eines Laufs | dieses Dokument, 4.3 |

Lese- und Schreibregeln (ADR-0024, Punkt 5): Schreiben immer in der aktuellen Version. Lesen gleicher Hauptversion direkt, unbekannte Felder werden ignoriert und gemeldet. Ältere Hauptversionen über eine Kette von Migrationsfunktionen. Neuere Hauptversionen werden mit `schemaversionunsupported` abgewiesen. Eine Hauptversion wird mindestens zwei Hauptreleases der Suite lang gelesen.

## 11 xAPI-Profil

**Fakten und Ausgangslage:** Der Kern verarbeitet xAPI nur eingehend (F-D15). Der Ausgang läuft über das Drittplugin `logstore_xapi` mit `local_ltqxapi` (EP-10). US-E28-007 verlangt xAPI 1.0.3 für „Aktivität abgeschlossen“ und „Kurs abgeschlossen“ mit pseudonymem Actor.

**Profil [E]:**

| Element | Festlegung |
|---|---|
| Version | xAPI 1.0.3 (US-E28-007 AK1). xAPI 2.0 erst, wenn `logstore_xapi` und gängige LRS es unterstützen [A] |
| Actor | immer `account` mit `homePage` = `wwwroot` der Instanz und `name` = Pseudonym aus `local_ltqxapi_pseudonym`; Klarname und E-Mail nur nach ausdrücklicher Aktivierung (US-E28-007 AK2) |
| Verben | bevorzugt aus dem ADL-Vokabular und dem cmi5-Profil (z. B. `completed`, `passed`, `failed`, `attempted`) [A: IRIs in Phase 7 gegen die veröffentlichten Vokabulare prüfen] |
| Kernereignisse | Abbildung durch `logstore_xapi` unverändert; Abweichungen werden upstream gemeldet |
| Suite-Profil `ltq-compliance` | nur für Pflichtschulungen: `assigned`, `completed` (ADL), `expired`, `overdue`; Objekt ist die Regel (`idnumber`) mit Kurs als Kontextaktivität; Ergebnis mit `timeexpires` als Erweiterung. IRIs unter `[XAPI-BASIS]/profile/ltq-compliance` (OP-5.DA-02) |
| Ausschlüsse | keine Statements aus Prüfungsmodus, Sitzungsschutz, Team-Sicht, Audit oder Seitenaufrufen; keine Verhaltens- oder Emotionsdaten (R-KI-07, ADR-0007) |
| Profilbeschreibung | JSON-LD nach der xAPI-Profiles-Spezifikation, versioniert nach SemVer, im selben Register wie Abschnitt 10 [A: Spezifikationsstand in Phase 7 prüfen] |
| Auslieferung | MVP: nur Kernereignisse nach US-E28-007. Das Profil `ltq-compliance` folgt in R2 und braucht eine Story (OP-5.DA-06) sowie einen Weg, Transformer in `logstore_xapi` zu registrieren (A-5.D02, OP-5.DA-05) |

## 12 Aufwände außerhalb des Phase-2-Backlogs

Nicht enthalten, weil bereits geschätzt: Datenmodelle, Web Services, Ereignisse und Privacy Provider der einzelnen Komponenten (jeweilige Phase-2-Einträge, `local_ltqcontent` aus [Erweiterungspunkte und KI-Paket](03-ki-erweiterungspunkte.md) Abschnitt 12, `local_ltqplatform` und `local_ltqterms` aus Gesamtarchitektur Abschnitt 11), Preset-Schema 1.0 (Gesamtarchitektur, 8 PT), Builder-Schema (Theme und Builder, Abschnitt 9), Ereignis-Katalog-Generator und Vertragstests der Erweiterungspunkte (03, Abschnitt 12), OpenAPI-Ausgabe (`tool_ltqapidocs`, 15 PT Phase 2), Privacy-Testrahmen und Verzeichnis-Generator (05, Abschnitt 12), Vollexport und Exit-Test (04, Abschnitt 15.1).

| Baustein | Inhalt | Stories | Rel. | PT (Spanne) |
|---|---|---|---|---|
| Datenmodell-Prüfungen in CI | statischer Abgleich `install.xml` gegen Namensregeln, Standardfelder, Längen und gegen `get_metadata()` (Abschnitt 5) | US-E19-006, US-E29-010 | MVP | 3 (2 bis 5) |
| Gemeinsamer Schemadienst | Register, Validierung nach JSON Schema 2020-12, Migrationskette, Fehlermeldungen; genutzt von Branding, Export, Compliance, Limits, CLI-Ergebnis | US-E14-007, US-E20-004, US-E20-003 | MVP | 5 (4 bis 8) |
| Web-Service-Vertrag | Signaturdatei je Funktion, Prüfung kompatibler Änderungen, Deprecation-Regel, gemeinsame Fehlercodes und Paginierung | US-E17-011 | MVP | 4 (3 bis 6) |
| Portabilitäts-Manifest und Rundlauftests | `ltq-export-manifest`, Datensatz-Schemata, sechs Rundlauftests aus 9.4 | US-E20-002, US-E20-003, US-E20-004 | MVP | 6 (4 bis 9) |
| Datenwörterbuch | generierte Entwicklerdoku aus `install.xml`, Privacy-Metadaten, Event- und Web-Service-Katalog | US-E29-015, US-E17-011 | MVP | 3 (2 bis 4) |
| **Summe MVP** | | | | **21 (15 bis 32)** |
| xAPI-Profil `ltq-compliance` | Profil JSON-LD, Transformer (bevorzugt upstream in `logstore_xapi`), Validierung | US-E28-007 (Erweiterung, Story fehlt) | R2 | 8 (6 bis 12) |
| Spike Kern-Router für REST | Bewertung von `route\api` mit Token-Authentifizierung für 6.0 (A-5.D03) | US-E17-011 | R2 | 2 (2 bis 3) |
| **Summe R2** | | | | **10 (8 bis 15)** |

## 13 Annahmen

| ID | Annahme | Prüfung bis |
|---|---|---|
| A-5.D01 | widerlegt (2026-11-23): Das Kurs-Backup bietet in 5.0 bis 5.3 die Option „IMS Common Cartridge 1.1“ (`imscc11_export_converter` mit `cc_convert_moodle2`); umgewandelt werden nur basiclti, folder, forum, label, lti, page, quiz, resource, url, ohne Nutzerdaten, Filter und Blöcke ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 3.1) | Phase 7, Spike 1 PT (Qualität des Pakets) |
| A-5.D02 | bestätigt (2026-11-23): `logstore_xapi` puffert fehlgeschlagene Statements in `logstore_xapi_failed_log` (Löschung nach `failedloglifetime`); die Transformer-Zuordnung ist ein festes Array ohne Registrierungsweg ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 3.2) | Kontakt nach OP-2.03 |
| A-5.D03 | teilweise widerlegt (2026-11-23): Der Kern-Router (F-D06) kennt in 5.0 bis 5.2 nur Cookie-Anmeldung; 5.3 bringt persönliche Zugriffstoken mit Scopes und OAuth2 über `league/oauth2-server`. Ob das für Drittsysteme `core_external` gleichwertig ist, bleibt offen ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 3.3) | R2, Spike |
| A-5.D04 | teilweise bestätigt (2026-11-23): Wiederherstellungscodes lassen sich in `tool_mfa` speichern (je Code eine Zeile); der Privacy Provider von `tool_mfa` deckt sie ab. Die Kern-Faktoren hashen nicht; `factor_ltqrecovery` speichert `secret` selbst als Hash ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 3.4) | Phase 7 |
| A-5.D05 | bestätigt (2026-11-23) am Code: `core_reportbuilder_retrieve_report` liefert die Zeilen über `custom_report_table_view::query_db()`, also so, wie die Abfrage sie erzeugt; Unterdrückung in der Abfrage wirkt damit auch im Web Service. Für den Exportzeitpunkt gibt es keinen Kern-Hook (F-D09); das Protokoll entsteht im eigenen Download-Einstieg ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 3.5) | Phase 7, Spike 2 PT |
| A-5.D06 | teilweise widerlegt (2026-11-23): `capability_assigned` enthält alten und neuen Wert, `capability_unassigned` nur die Capability; nur für das Entfernen liest der Beobachter den alten Wert aus einem Abzug ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 3.6) | erledigt |
| A-5.D07 | teilweise bestätigt (2026-11-23): AJAX-Funktionen mit `loginrequired = false` sind über lib/ajax/service-nologin.php anonym nutzbar; der Kern hat keine allgemeine Ratenbegrenzung, sie ist ohne externe Dienste selbst zu bauen (Annahme) ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 3.7) | Phase 7, Security-Review |
| A-5.D08 | Die Lizenz je Plugin ist aus der SBOM des Releases maschinenlesbar ermittelbar. Stand 2026-11-23: Moodle selbst liefert kein Lizenzfeld je Plugin (nur `@license` in Dateiköpfen, thirdpartylibs.xml ohne SPDX); Ermittlung über Scanner ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 3.8) | Phase 7, mit 05 Abschnitt 6 |
| A-5.D09 | Mengengerüst in 4.11 | Lasttest-Daten Phase 7 |

## 14 Offene Punkte

| ID | Punkt | Art | Verantwortlich |
|---|---|---|---|
| OP-5.DA-01 | teilweise erledigt: Komponentenname `local_ltqcontent` statt Arbeitsname `local_ltqmeta` bestätigt (OP-5.K09). Offen: Tabellennamen dieses Dokuments beim Anlegen der Repositories in das Namensregister übernehmen | Architektur | Chefarchitektur |
| OP-5.DA-02 | Basis-URI für JSON-Schemata und xAPI-IRIs: dauerhafte, markenneutrale Domain festlegen (`[SCHEMA-BASIS]`, `[XAPI-BASIS]`); bis dahin Platzhalter | **geschäftsstrategisch, Entscheidung Auftraggeber** | Auftraggeber |
| OP-5.DA-03 | Lizenz der Schemadateien: Empfehlung CC0-1.0 wie Manifeste und Referenzdaten (05, Abschnitt 4.1), damit Dritte Importe ohne Lizenzpflichten bauen; mit ADR-0021 abstimmen | Lizenz | Lizenz, Chefarchitektur |
| OP-5.DA-04 | Ergebnis des Phase-2-Spikes zu `tool_muprog` und `tool_mucertify` in das Datenmodell der Pflichtschulungen übernehmen (4.5) | Architektur | Moodle-Architekt |
| OP-5.DA-05 | Upstream-Vorschlag an `logstore_xapi`: Registrierung externer Transformer und Pseudonym-Option (Bezug OP-2.03) | Community | Produktleitung |
| OP-5.DA-06 | Story für xAPI-Statements aus Pflichtschulungen anlegen oder das Profil `ltq-compliance` verwerfen | Story-Pflege | Produktleitung |
| OP-5.DA-07 | Fristen der Pflichtschulungsnachweise (Standard 3 Jahre nach Ablauf) und Pseudonymisierung statt Löschung im laufenden Arbeitsverhältnis rechtlich bestätigen (Bezug OP-5.SP-01) | Recht | Compliance |
| OP-5.DA-08 | Zählweise der Nutzerlimits im Schema `ltq-limits` nach Entscheidung OP-5.SD-06 festschreiben | **geschäftsstrategisch** | Auftraggeber |
| OP-5.DA-09 | Anonyme Barrieremeldung: Spam-Schutz ohne externe Dienste (Ratenbegrenzung, Rätselaufgabe aus dem Kern) entscheiden | Produkt, Security | Produktleitung, Security-Lead |
| OP-5.DA-10 | Upstream-Vorschlag: Download-Ereignis im Report Builder (F-D09), Rücksetzung des Kalender-Tokens je Nutzer (F-D16) | Community | Moodle-Architekt |
| OP-5.DA-11 | Annahmen A-5.D01 bis A-5.D09 prüfen; Desk-Prüfung erledigt (2026-11-23): A-5.D02, A-5.D05 bestätigt, A-5.D04, A-5.D07 teilweise, A-5.D01 widerlegt, A-5.D03, A-5.D06 teilweise widerlegt, A-5.D08, A-5.D09 offen ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md)) | Prüfung | Datenarchitektur, Phase 7 |

## 15 Nächster Schritt

Freigabe von ADR-0024 mit dem Phasenergebnis 5. Danach legt Phase 7 das Schema-Register und den Schemadienst in `local_ltqconsole` an, ergänzt `ltq-devkit` um die Vorlage für `install.xml`, Privacy-Metadaten, dokumentierte Ereignisse und Signaturdateien und beginnt mit den Tabellen von `local_ltqconsole` und `tool_ltqpresets`.
