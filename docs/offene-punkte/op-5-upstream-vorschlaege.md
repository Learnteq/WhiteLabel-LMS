# OP-5: Entwürfe für Upstream-Vorschläge an Moodle HQ und Plugin-Maintainer

Stand: 2026-11-23 · Status: vorbereitet (Entwürfe fertig, Einreichung erst nach Freigabe durch die Produktleitung und nach Duplikatprüfung im Tracker) · Verantwortlich: Moodle-Architekt (Kern), Produktleitung (logstore_xapi)

Bezug: OP-5.MA-06 (`phase-5/01-gesamtarchitektur.md`), OP-5.K08 (`phase-5/03-ki-erweiterungspunkte.md`, ADR-0017), OP-5.FP01 (`phase-5/09-pruefprotokoll.md`, K-03), OP-5.DA-10 und OP-5.DA-05 (`phase-5/07-datenmodell-und-schnittstellen.md`), OP-2.03 (`offene-punkte/op-2.03-maintainer-kontakte.md`), ADR-0010 (Maintainer-Kooperation statt Fork), ADR-0013 (Feature-Flags und Presets).

## Methode und Quellenlage

- Kernprüfung am Quellcode im öffentlichen Repository github.com/moodle/moodle, Zweige MOODLE_500_STABLE, MOODLE_503_STABLE und main, Stand 2026-11-23. Ab 5.1 liegt der Webroot unter `public/`; Pfade in 5.0 beginnen ohne dieses Präfix.
- logstore_xapi: Quellcode von github.com/davidpesce/moodle-logstore_xapi, Zweig master, Commit 0920065 vom 2026-10-29 (Release 5.4.0, `version.php`). Der Klon über github.com/xAPI-vle/moodle-logstore_xapi zeigt denselben Commit (git ls-remote auf beide Adressen, 2026-11-23).
- Duplikatprüfung: Der Moodle-Tracker ist aus der Arbeitsumgebung gesperrt. Pull Requests auf github.com/moodle/moodle sind nicht Teil des Moodle-Prozesses und wurden daher nicht als Beleg gewertet. Eine allgemeine Websuche je Thema (Stand 2026-11-23) ergab keinen Tracker-Eintrag, der das jeweilige Anliegen erkennbar abdeckt; das ist kein Nachweis. **Für jeden Kernvorschlag gilt: Duplikatprüfung im Tracker vor Einreichung nötig.** Für logstore_xapi wurde die Issue-Suche von GitHub genutzt.
- Aufwandsangaben in Personentagen (PT) sind Schätzungen (Annahme), sofern nicht auf ein bestehendes Dokument verwiesen wird. Sie umfassen Patch, Tests (PHPUnit, bei Oberfläche Behat), `UPGRADING.md`-Eintrag und eine Review-Runde.
- Einreichungsweg Kern: Tracker-Eintrag (Typ „Improvement“ bzw. „New Feature“) mit Patch auf einem öffentlichen Zweig. Einreichungsweg Plugin: GitHub-Issue, danach Pull Request nach Zusage des Maintainers (ADR-0010).

## Übersicht

| Nr. | OP | Vorschlag | Adressat | Fehlt im Kern bzw. Plugin (geprüft) | Aufwandsangebot | Abhängige Stories | Blockiert uns? |
|---|---|---|---|---|---|---|---|
| 1 | OP-5.MA-06 | JSON-Export und -Import sowie CLI für Admin-Presets | Moodle HQ | ja, in 5.0, 5.3 und main | 8 PT | US-E14-007, US-E14-008 | nein, `tool_ltqpresets` (ADR-0013) |
| 2 | OP-5.MA-06 | Hook zur Zeilen-Nachbearbeitung im Report Builder | Moodle HQ | ja, in 5.0, 5.3 und main | 5 PT | US-E10-004, US-E10-005 | nein, Unterdrückung in der Abfrage (A-5.D05) |
| 3 | OP-5.MA-06 | Stoppbarer Hook vor `core_ai`-Aktionen | Moodle HQ | ja, in 5.0, 5.3 und main | 3 PT | US-E26-006, US-E26-004 | nein, eigener Provider (ADR-0017) |
| 4 | OP-5.K08 | Kern-Action `describe_image` mit Bildeingabe | Moodle HQ | ja, in 5.0, 5.3 und main | 12 PT | US-E27-003 | ja, US-E27-003 (R3) |
| 5 | OP-5.FP01 | Erweiterungspunkte der React-Navigation (bedingt) | Moodle HQ | teilweise | 4 PT | US-E02-004, US-E02-012 | nur falls der Theme-Spike eine Lücke zeigt |
| 6 | OP-5.DA-10 | Ereignis beim Download eines Berichts | Moodle HQ | ja, in 5.0, 5.3 und main | 2 PT | US-E10-005 | nein, eigener Download-Einstieg |
| 7 | OP-5.DA-10 | Kalender-Export-Token je Nutzer zurücksetzen | Moodle HQ | ja, in 5.0, 5.3 und main | 4 PT | US-E09-003 | nein, `local_ltqcalendar_token` |
| 8 | OP-5.DA-05 | Registrierung externer Transformer in logstore_xapi | Maintainer logstore_xapi | ja, Release 5.4.0 | 4 PT | US-E28-007, OP-5.DA-06 (Profil `ltq-compliance`) | ja, Profil `ltq-compliance` (R2) |
| 9 | OP-5.DA-05 | Pseudonym-Option in logstore_xapi | Maintainer logstore_xapi | ja, Release 5.4.0 | 3 PT (OP-2.03) | US-E28-007 AK2 | Entwurf liegt in OP-2.03, Abschnitt 3 |

Gesamtangebot Kern (Nr. 1 bis 7): 38 PT, davon 4 PT bedingt (Nr. 5). Plugin (Nr. 8 und 9): 7 PT. Für die KI-Vorschläge (Nr. 3 und 4) liegt in `phase-5/03-ki-erweiterungspunkte.md` ein Sammelposten von 3 bis 5 PT; dieser deckt nach der Kernprüfung nur den Hook (Nr. 3), nicht die neue Action (Nr. 4) mit eigener Tabelle, Privacy-Provider und Provider-Prozessoren.

Empfohlene Reihenfolge der Einreichung: Nr. 4 und Nr. 8 zuerst (sie blockieren Stories), danach Nr. 3, 6 und 7 (kleine, gut abgrenzbare Patches), dann Nr. 1 und 2. Nr. 5 nur nach dem Theme-Spike.

## 1. OP-5.MA-06 (a): JSON-Export, JSON-Import und CLI für Admin-Presets

**Befund (Fakt)**
- `core_adminpresets\manager::download_preset()` schreibt ausschließlich XML über `xml_writer`, `import_preset(string $xmlcontent, ...)` liest ausschließlich XML über `simplexml_load_string()` (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/admin/presets/classes/manager.php). Die Oberfläche bietet nur `download_xml()` (Pfad public/admin/tool/admin_presets/classes/local/action/export.php).
- `tool_admin_presets` hat kein Verzeichnis `cli/`, in `public/admin/cli/` gibt es kein Preset-Skript (Zweige MOODLE_500_STABLE, MOODLE_503_STABLE und main, `ls-tree`).
- Der einzige nicht interaktive Weg ist `$CFG->setsitepresetduringinstall`, und zwar nur während der Installation und nur mit Kern-Preset-Namen oder XML-Datei (Zweig MOODLE_503_STABLE und main, Pfad config-dist.php, Abschnitt 18).

**Begründung:** Wir brauchen JSON und CLI für versionierte, reviewbare Konfiguration und für idempotente Rollouts (R-FX-03, ADR-0013). Unser eigenes Format `ltq-preset` deckt das ab; ein Kernformat würde den Teil „Kerneinstellungen und Plugin-Zustände“ standardisieren, den wir sonst selbst auf die öffentlichen Klassen von `core_adminpresets` abbilden. ADR-0013, Alternative (d), sieht diesen Vorschlag ausdrücklich vor.

**Nutzen für die Community:** Konfiguration als Code für alle Betreiber (Git-Review, CI, Container-Deployments), Anwenden eines Presets nach der Installation ohne Browser, maschinenlesbares Format für Vergleich zweier Sites.

**Betroffene Kern-Pfade:** public/admin/presets/classes/manager.php, public/admin/tool/admin_presets/classes/local/action/export.php und import.php, public/admin/tool/admin_presets/classes/form/export_form.php und import_form.php, neu public/admin/tool/admin_presets/cli/.

**Entwurf Tracker-Eintrag (Englisch)**

> **Summary:** Admin presets: JSON export/import and CLI scripts
>
> **Description:**
> Site admin presets can currently only be downloaded and imported as XML (core_adminpresets\manager::download_preset() and import_preset()), and only through the web interface. The only non-interactive path is $CFG->setsitepresetduringinstall, which works at install time only.
>
> Many sites manage configuration as code (version control, review, container based deployments). For them a preset that can be exported, diffed and applied from the command line would remove manual steps and make configuration changes reproducible.
>
> Proposal:
> 1. Add a JSON representation of a preset with the same content as the XML one (preset metadata, ADMIN_SETTINGS per plugin with the existing attributes, PLUGINS with enabled state) and a "format" version field. XML stays the default and remains fully supported.
> 2. manager: add export_preset_json(int $presetid): string and import_preset_json(string $json, ?string $name = null): array, sharing the existing validation of import_preset().
> 3. UI: a format selector on the export page; the import form accepts .xml and .json.
> 4. CLI in admin/tool/admin_presets/cli/: export.php (--id or --name, --format=xml|json, --file), import.php (--file, --name), apply.php (--id or --name, --dry-run printing the list of changes as returned by apply_preset(..., simulate: true)). Non-zero exit codes on validation errors.
> 5. Sensitive settings keep the existing exclusion rules of the export.
>
> We can provide the patch with PHPUnit tests for both formats and for the CLI scripts, plus an UPGRADING.md note. Estimated effort on our side: 8 person-days.
>
> Duplicate check: we could not search the tracker before filing; please link any existing issue.

**Kurzfassung (Deutsch):** JSON als zweites Format neben XML mit identischem Inhalt, dazu drei CLI-Skripte (Export, Import, Anwenden mit Trockenlauf). XML bleibt Standard, die Ausschlussregeln für sensible Einstellungen bleiben unverändert.

**Aufwandsangebot:** 8 PT (Annahme).

**Abhängigkeit in unseren Stories:** US-E14-007 (Presets als JSON), US-E14-008 (Presets per CLI). Keine Blockade: `tool_ltqpresets` liefert beides selbst (ADR-0013, Entscheidungen 7 bis 9). Bei Übernahme upstream kann `tool_ltqpresets` den Kernteil delegieren; das Schema `ltq-preset` bleibt wegen Flags, Kontextebenen und Theme-Tokens bestehen.

## 2. OP-5.MA-06 (b): Zeilen-Nachbearbeitung im Report Builder

**Befund (Fakt)**
- `core_reportbuilder\table\base_report_table::query_db()` übergibt das Recordset der SQL-Abfrage direkt an die Tabelle (`$this->rawdata`); einen Erweiterungspunkt zwischen Abfrage und Ausgabe gibt es nicht (github.com/moodle/moodle, Zweige MOODLE_500_STABLE, MOODLE_503_STABLE und main, Pfad public/reportbuilder/classes/table/base_report_table.php bzw. reportbuilder/... in 5.0).
- Nachbearbeitung ist nur je Spalte möglich (`column::add_callback()`, `format_value()`, Pfad public/reportbuilder/classes/local/report/column.php) und sieht dabei nur die eigene Zeile, nicht die Gruppe.
- Weder `public/reportbuilder/classes/` noch `public/lib/classes/hook/` enthalten einen Hook des Report Builders (Zweige MOODLE_503_STABLE und main, `ls-tree`).

**Begründung:** Aggregations-Berichte mit Mindestgruppengröße (k-Schwelle) müssen Zeilen mit zu kleinen Gruppen unterdrücken oder zusammenfassen, und zwar gleich in Ansicht, Download und Web Service. Heute geht das nur über die Abfrage der eigenen Datenquelle (A-5.D05). Für Kern-Datenquellen oder Berichte anderer Plugins ist keine Schwelle durchsetzbar.

**Nutzen für die Community:** Datenschutzschwellen, Rundung oder Maskierung für alle Datenquellen ohne eigene Kopie der Datenquelle; nützlich für Hochschulen und öffentliche Träger (in Phase 2 genannt: RWTH, `local_learning_analytics`, `dataprivacy_threshold`).

**Betroffene Kern-Pfade:** public/reportbuilder/classes/table/base_report_table.php (`query_db()`), public/reportbuilder/classes/table/custom_report_table.php, public/reportbuilder/classes/external/ (Abruf über Web Service), neu public/reportbuilder/classes/hook/.

**Entwurf Tracker-Eintrag (Englisch)**

> **Summary:** Report builder: hook to post-process report rows before output
>
> **Description:**
> Report rows go straight from the SQL recordset to the table (base_report_table::query_db()). Column callbacks can format a single value but cannot see other rows. There is no supported way for a plugin to apply a rule to the whole result set, for example suppressing aggregated rows whose group is smaller than a minimum size (k-anonymity threshold), which many institutions require for learning analytics.
>
> Proposal:
> - a new hook \core_reportbuilder\hook\after_rows_retrieved, dispatched once per page of rows (and once per chunk while downloading), carrying the report persistent, the report context, the source class, the column list and an iterable of raw rows;
> - callbacks may drop rows or replace values; the hook documents that callbacks must not run queries per row;
> - the same hook runs for the web view, downloads, scheduled reports and the external functions, so a rule applies everywhere;
> - total row counts are recalculated only when a callback changed the number of rows.
>
> We can provide the patch with PHPUnit tests covering view, download and the web service, plus UPGRADING.md notes. Estimated effort on our side: 5 person-days. We are open to a narrower design (for example an aggregation threshold option on the report itself) if HQ prefers that.
>
> Duplicate check: we could not search the tracker before filing; please link any existing issue.

**Kurzfassung (Deutsch):** Ein Hook nach dem Abruf der Zeilen, der für Ansicht, Download, Zeitplan und Web Service gleich wirkt. Plugins können Zeilen entfernen oder Werte ersetzen, z. B. für eine Mindestgruppengröße.

**Aufwandsangebot:** 5 PT (Annahme).

**Abhängigkeit in unseren Stories:** US-E10-004 (Aggregation mit Mindestgruppengröße), US-E10-005 (Export und Berichts-API, AK „Mindestgruppengröße gilt auch für die API“). Keine Blockade: Unterdrückung in der Abfrage der eigenen Datenquelle (A-5.D05).

## 3. OP-5.MA-06 (c): Hook vor `core_ai`-Aktionen

**Befund (Fakt)**
- `core_ai\manager::process_action()` wählt die Provider und ruft `call_action_provider()` auf, ohne vorher einen Hook auszulösen (github.com/moodle/moodle, Zweige MOODLE_500_STABLE, MOODLE_503_STABLE und main, Pfad public/ai/classes/manager.php bzw. ai/classes/manager.php in 5.0).
- Die einzigen Hook-Aufrufe im Manager sind `before_provider_deleted` und `before_provider_disabled`; beide sind stoppbar und werten `isPropagationStopped()` aus (Zweig MOODLE_503_STABLE, Pfad public/ai/classes/manager.php). Die Hook-Klassen liegen unter public/ai/classes/hook/; ein Verzeichnis `classes/event` gibt es in `public/ai/` nicht.

**Begründung:** Kontingente je Mandant und Datenminimierung müssen vor dem Modellaufruf greifen. Heute geht das nur in einem eigenen Provider (ADR-0017, Entscheidung 3). Ein stoppbarer Hook würde dieselbe Kontrolle für alle Provider erlauben, auch für Kern-Provider.

**Nutzen für die Community:** Kosten- und Nutzungsgrenzen, Prompt-Filter und Audit für alle Sites, ohne Provider zu forken; Muster folgt den vorhandenen stoppbaren Hooks des Subsystems.

**Betroffene Kern-Pfade:** public/ai/classes/manager.php (`process_action()`), neu public/ai/classes/hook/before_ai_action_processed.php (Name als Vorschlag), public/ai/classes/aiactions/responses/response_base.php (Fehlerantwort), Sprachdatei public/lang/en/ai.php.

**Entwurf Tracker-Eintrag (Englisch)**

> **Summary:** AI subsystem: stoppable hook before an action is processed
>
> **Description:**
> core_ai\manager::process_action() selects providers and calls them without any extension point. Sites that need per-tenant quotas, prompt filtering or an additional audit step must currently implement their own provider, which duplicates provider code and does not cover the core providers.
>
> The subsystem already uses stoppable hooks (before_provider_deleted, before_provider_disabled). We propose the same pattern for actions:
> - new hook \core_ai\hook\before_ai_action_processed with the action (read access to configuration, context id, user id) and the list of selected providers;
> - callbacks may stop propagation with a reason string; process_action() then returns the usual failed response for the action with that reason and does not call any provider;
> - the refused attempt is stored in ai_action_register like other failed actions, so reports stay complete;
> - optionally an after_ai_action_processed hook with the response, for audit.
>
> We can provide the patch with PHPUnit tests and UPGRADING.md notes. Estimated effort on our side: 3 person-days.
>
> Duplicate check: we could not search the tracker before filing; please link any existing issue.

**Kurzfassung (Deutsch):** Ein stoppbarer Hook vor jedem Provider-Aufruf nach dem Muster der vorhandenen Provider-Hooks, mit regulärer Fehlerantwort und Eintrag im Aktionsregister; optional ein Hook danach für Audit.

**Aufwandsangebot:** 3 PT (Annahme; liegt im Sammelposten 3 bis 5 PT aus `phase-5/03-ki-erweiterungspunkte.md`).

**Abhängigkeit in unseren Stories:** US-E26-006 (Kosten- und Nutzungslimits pro Mandant), US-E26-004 (Datenminimierung). Keine Blockade: eigener Provider (ADR-0017).

## 4. OP-5.K08: Kern-Action `describe_image` mit Bildeingabe

**Befund (Fakt)**
- Der Kern kennt nur die Actions `explain_text`, `generate_image`, `generate_text` und `summarise_text` mit den Antwortklassen unter `aiactions/responses/` (github.com/moodle/moodle, Zweige MOODLE_500_STABLE, MOODLE_503_STABLE und main, Pfad public/ai/classes/aiactions/ bzw. ai/classes/aiactions/ in 5.0). Eine Action mit Bildeingabe gibt es auch in main nicht.
- `generate_text` nimmt nur `contextid`, `userid` und `prompttext` an (Zweig MOODLE_503_STABLE, Pfad public/ai/classes/aiactions/generate_text.php); der OpenAI-Prozessor sendet nur Textnachrichten (Pfad public/ai/provider/openai/classes/process_generate_text.php).
- Je Action gibt es eine Kindtabelle `ai_action_<action>` (Zweig MOODLE_503_STABLE, Pfad public/lib/db/install.xml: `ai_action_generate_image`, `ai_action_generate_text`, `ai_action_summarise_text`, `ai_action_explain_text`).
- Ein Plugin kann keine Action einführen, die Kern-Provider verarbeiten: Die Antwortklasse ist fest `core_ai\aiactions\responses\response_<action>`, der Prozessor wird als `<provider>\process_<action>` gebildet (`process_action()` und `call_action_provider()`, Pfad public/ai/classes/manager.php; Befund P-055 in `phase-5/09-pruefprotokoll.md`).

**Begründung:** Alternativtext-Vorschläge (US-E27-003) brauchen ein Bild als Eingabe. ADR-0017 schließt Modellaufrufe außerhalb des AI Subsystems aus; ein Nachbau im eigenen Plugin ist daher nicht vorgesehen.

**Nutzen für die Community:** Barrierefreiheit (WCAG 1.1.1) für alle Moodle-Sites: Alt-Text-Vorschläge im Editor, in der Mediathek und für Bestandsinhalte; Grundlage auch für Bildbeschreibungen in Fragen. Die meisten Provider im Kern bieten Modelle mit Bildeingabe an (Annahme, je Provider beim Patch zu prüfen).

**Betroffene Kern-Pfade:** neu public/ai/classes/aiactions/describe_image.php und public/ai/classes/aiactions/responses/response_describe_image.php, public/lib/db/install.xml und public/lib/db/upgrade.php (neue Tabelle `ai_action_describe_image`), public/ai/classes/privacy/provider.php, neue Prozessoren `process_describe_image.php` in mindestens public/ai/provider/openai/classes/ und public/ai/provider/ollama/classes/, Sprachdateien.

**Entwurf Tracker-Eintrag (Englisch)**

> **Summary:** AI subsystem: new action "describe_image" (image input, text output) for alt text suggestions
>
> **Description:**
> All current AI actions take text only (generate_text, summarise_text, explain_text) or produce an image (generate_image). There is no action that accepts an image. Placements and plugins therefore cannot offer alternative text suggestions through the AI subsystem, although this is one of the most requested accessibility uses of AI, and plugins cannot add such an action themselves because response and processor classes are resolved inside core_ai.
>
> Proposal:
> - new action \core_ai\aiactions\describe_image with contextid, userid, the image as a stored_file (or file content plus mime type), an optional instruction text, a maximum length and the target language;
> - response \core_ai\aiactions\responses\response_describe_image with the generated description, model and token counts as in the other responses;
> - table ai_action_describe_image storing file hash, mime type, maximum length, response and token counts; the image itself is not stored by the subsystem; privacy provider extended accordingly;
> - processors for openai and ollama in the first step, other providers can follow; providers without vision models simply do not declare the action;
> - limits on file size and accepted mime types as action settings, so admins control what is sent to the provider;
> - no placement change in this issue; editor integration can be a follow-up.
>
> We can provide the patch with PHPUnit tests (action, response, storage, privacy, both processors with mocked HTTP), language strings and UPGRADING.md notes. Estimated effort on our side: 12 person-days.
>
> Duplicate check: we could not search the tracker before filing; please link any existing issue.

**Kurzfassung (Deutsch):** Neue Kern-Action mit Bild als Eingabe und Text als Ausgabe, eigene Tabelle ohne Speicherung des Bildes, Privacy-Erweiterung, zunächst Prozessoren für zwei Provider. Die Editor-Integration ist bewusst nicht Teil des Vorschlags.

**Aufwandsangebot:** 12 PT (Annahme).

**Abhängigkeit in unseren Stories:** US-E27-003 (Alt-Text-Vorschlag, R3) ist bis zur Übernahme blockiert; Backlog-Eintrag ki_alttext (15 PT) ruht (`phase-5/08-aufwand-und-releaseplan.md`). Frühester Nutzen: die erste Moodle-Version mit der Action; ältere Versionen bleiben ohne Funktion (Versionsweiche wie bei den anderen Kernhooks).

## 5. OP-5.FP01: Erweiterungspunkte der React-Navigation ab 5.3 (bedingt)

**Befund (Fakt)**
- Ab 5.3 rendert `core/nav/Nav` die Sekundärnavigation und über den Alias `core/nav/PrimaryNav` die Primärnavigation (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfade public/lib/js/esm/src/nav/Nav.tsx, public/lib/js/esm/src/nav/PrimaryNav.tsx, public/lib/templates/primarymoremenu.mustache, UPGRADING.md Abschnitt 5.3). In main liegen dieselben zwei Dateien.
- Die Props sind `items`, `morelabel`, `istablist`, `navbarstyle`, `measuredclass` und `navlabel`; je Knoten u. a. `forceintomoremenu`, aber kein Merkmal, das einen Eintrag vor dem Überlauf in „Mehr“ schützt (Pfad public/lib/js/esm/src/nav/Nav.tsx; Export in public/lib/classes/navigation/output/more_menu.php, `export_node_for_react()`). Der Überlauf nimmt Einträge vom Ende der Liste (`rest.slice(visibleCount)`).
- Die Knoten selbst lassen sich serverseitig weiter über die Hooks `primary_extend` und `secondary_extend` ändern (Befund P-018 in `phase-5/09-pruefprotokoll.md`).

**Bewertung:** US-E02-004 (höchstens 5 Einträge, `aria-current`) ist mit `primary_extend` und Tokens erreichbar; OP-5.FP01 ist im Register mit Nachweis im Theme-Spike erledigt. Eine konkrete Lücke ist für US-E02-012 AK2 zu erwarten: Angeheftete Einträge sollen auch auf schmalen Bildschirmen außerhalb von „Mehr“ bleiben; die Reihenfolge vor dem Rendern hilft nur, solange Platz ist (Annahme, im Theme-Spike zu prüfen). Der Vorschlag wird nur eingereicht, wenn der Spike diese oder eine andere Lücke bestätigt.

**Nutzen für die Community:** Themes können wichtige Navigationseinträge auf allen Breiten sichtbar halten, ohne die React-Komponente zu ersetzen; bisherige Anpassungen per Mustache-Override, die ab 5.3 nicht mehr wirken, bekommen einen unterstützten Ersatz.

**Betroffene Kern-Pfade:** public/lib/js/esm/src/nav/Nav.tsx (Überlauflogik), public/lib/classes/navigation/output/more_menu.php (`export_node_for_react()`), public/lib/classes/navigation/navigation_node.php (neues Merkmal), Sprachdateien unverändert.

**Entwurf Tracker-Eintrag (Englisch)**

> **Summary:** React navigation (core/nav/Nav): allow nodes to stay out of the "More" menu
>
> **Description:**
> Since 5.3 the primary and secondary navigation are rendered by core/nav/Nav. Mustache overrides of core/moremenu no longer affect the visible navigation, which is expected. Themes can still change nodes through the primary_extend and secondary_extend hooks, and a node can be forced into "More" (forceintomoremenu), but there is no way to keep an important node visible: the overflow always moves nodes from the end of the list into "More".
>
> Proposal:
> - a node property keepoutofmoremenu (name open for discussion), exported by more_menu::export_node_for_react() and respected by the overflow calculation in Nav.tsx: such nodes are moved into "More" only when nothing else is left to move;
> - documentation of the supported customisation points of the React navigation (hooks, node properties, design tokens) in UPGRADING.md.
>
> We can provide the patch with Jest or Behat coverage for narrow and wide viewports. Estimated effort on our side: 4 person-days.
>
> Duplicate check: we could not search the tracker before filing; please link any existing issue.

**Kurzfassung (Deutsch):** Ein Knotenmerkmal, das einen Eintrag möglichst lange außerhalb von „Mehr“ hält, plus Dokumentation der unterstützten Anpassungswege. Einreichung nur bei bestätigter Lücke im Theme-Spike.

**Aufwandsangebot:** 4 PT (Annahme).

**Abhängigkeit in unseren Stories:** US-E02-012 (angeheftete Einträge, AK2), mittelbar US-E02-004. Keine Blockade für das MVP.

## 6. OP-5.DA-10 (a): Ereignis beim Download eines Berichts

**Befund (Fakt)**
- Der Report Builder hat die Ereignisse `audience_created`, `audience_deleted`, `audience_updated`, `report_created`, `report_deleted`, `report_updated`, `report_viewed`, `schedule_created`, `schedule_deleted` und `schedule_updated`, aber kein Download-Ereignis (github.com/moodle/moodle, Zweige MOODLE_500_STABLE, MOODLE_503_STABLE und main, Pfad public/reportbuilder/classes/event/ bzw. reportbuilder/classes/event/ in 5.0). Damit ist F-D09 bestätigt, auch für main.
- `report_viewed` wird nur in public/reportbuilder/view.php und in public/reportbuilder/classes/external/reports/view.php ausgelöst; public/reportbuilder/download.php löst für Custom und System Reports kein Ereignis aus (Zweig MOODLE_503_STABLE).

**Begründung:** Exporte personenbezogener Berichte sollen protokolliert werden (Exportprotokoll nach US-E10-005, Tabelle `local_ltqreports_explog`). Ohne Kernereignis braucht jedes Plugin einen eigenen Download-Einstieg, und Downloads über die Kernseite bleiben unprotokolliert.

**Nutzen für die Community:** Nachvollziehbarkeit von Datenabflüssen im Standardprotokoll für alle Sites (DSGVO-Rechenschaftspflicht), auswertbar mit vorhandenen Log-Werkzeugen.

**Betroffene Kern-Pfade:** neu public/reportbuilder/classes/event/report_downloaded.php, public/reportbuilder/download.php, public/lang/en/reportbuilder.php.

**Entwurf Tracker-Eintrag (Englisch)**

> **Summary:** Report builder: trigger an event when a report is downloaded
>
> **Description:**
> The report builder triggers report_viewed when a report is viewed (reportbuilder/view.php and the view external function), but reportbuilder/download.php triggers no event, neither for custom nor for system reports. Downloads are the main way personal data leaves the site, and administrators currently cannot see them in the logs.
>
> Proposal:
> - new event \core_reportbuilder\event\report_downloaded (crud r, edulevel other), objectid = report id, other = download format, report type (custom or system), source class and, for system reports, the component and area;
> - triggered in download.php after the permission checks and before output starts;
> - no personal data in "other"; the row count is not included because the download is streamed.
>
> We can provide the patch with PHPUnit tests. Estimated effort on our side: 2 person-days.
>
> Duplicate check: we could not search the tracker before filing; please link any existing issue.

**Kurzfassung (Deutsch):** Ein neues Ereignis `report_downloaded` in download.php nach der Rechteprüfung, mit Format, Berichtstyp und Quelle, ohne personenbezogene Daten.

**Aufwandsangebot:** 2 PT (Annahme).

**Abhängigkeit in unseren Stories:** US-E10-005 (Exportprotokoll). Keine Blockade: Protokoll im eigenen Download-Einstieg (A-5.D05). Bei Übernahme protokolliert `local_ltqreports` über einen Beobachter auch Kern-Downloads.

## 7. OP-5.DA-10 (b): Kalender-Export-Token je Nutzer zurücksetzen

**Befund (Fakt)**
- `calendar_get_export_token()` liefert `sha1($user->id . <Passwort-Hash aus der Tabelle user> . $CFG->calendar_exportsalt)` (github.com/moodle/moodle, Zweige MOODLE_500_STABLE, MOODLE_503_STABLE und main, Pfad public/calendar/lib.php bzw. calendar/lib.php in 5.0). Eine Funktion zum Zurücksetzen gibt es nicht. Damit ist F-D16 bestätigt, auch für main.
- Der Token ändert sich je Nutzer nur mit einem Passwortwechsel; für alle Nutzer gleichzeitig nur über die Einstellung `calendar_exportsalt` (Zweig MOODLE_503_STABLE, Pfad public/admin/settings/appearance.php).
- public/calendar/export_execute.php vergleicht den Token mit `==` und akzeptiert zusätzlich einen Token aus Benutzername und Passwort-Hash (Zweig MOODLE_503_STABLE).
- Annahme: Bei Konten mit externer Anmeldung (z. B. SSO), deren lokaler Passwort-Hash sich nie ändert, ist der Token damit praktisch dauerhaft. Am Code der Authentifizierungs-Plugins nicht geprüft.

**Begründung:** Eine geteilte oder durchgesickerte Abo-URL muss die betroffene Person selbst ungültig machen können (US-E09-003), ohne Passwortwechsel und ohne alle Abos der Site zu brechen. Heute lösen wir das mit einer eigenen Token-Tabelle (`local_ltqcalendar_token`).

**Nutzen für die Community:** Selbstbedienung bei kompromittierten Kalender-URLs; gleiche Logik wie das Zurücksetzen von Sicherheitsschlüsseln für Web Services (public/user/managetoken.php).

**Betroffene Kern-Pfade:** public/calendar/lib.php (`calendar_get_export_token()`), public/calendar/export_execute.php, public/calendar/export.php, Nutzereinstellung über `user_preferences`, public/calendar/classes/privacy/provider.php.

**Entwurf Tracker-Eintrag (Englisch)**

> **Summary:** Calendar export: allow users to reset their export token without changing the password
>
> **Description:**
> The calendar export token is sha1(user id . password hash . calendar_exportsalt). A user can only invalidate a leaked subscription URL by changing the password; for accounts that log in through an external authentication method the local password hash may never change. Admins can only reset all tokens of the site at once by changing calendar_exportsalt.
>
> Proposal:
> - a per-user random secret stored as a user preference (for example calendar_exporttokensecret), created on first use;
> - calendar_get_export_token() includes this secret instead of the password hash; during a transition period export_execute.php also accepts the old token, so existing subscriptions keep working until the user resets;
> - a "Reset" action on the calendar export page with a confirmation, which replaces the secret and therefore invalidates all existing subscription URLs of that user;
> - compare tokens with hash_equals();
> - privacy provider: the preference is exported and deleted like other preferences.
>
> We can provide the patch with PHPUnit and Behat tests and UPGRADING.md notes. Estimated effort on our side: 4 person-days.
>
> Duplicate check: we could not search the tracker before filing; please link any existing issue.

**Kurzfassung (Deutsch):** Ein zufälliges Geheimnis je Nutzer statt des Passwort-Hashes im Token, Schaltfläche „Zurücksetzen“ auf der Exportseite, Übergangszeit für bestehende Abos, zeitkonstanter Vergleich.

**Aufwandsangebot:** 4 PT (Annahme).

**Abhängigkeit in unseren Stories:** US-E09-003 (Kalender abonnieren). Keine Blockade: `local_ltqcalendar_token`; bei Übernahme upstream entfällt die Tabelle (`phase-5/07-datenmodell-und-schnittstellen.md`, Abschnitt zu `local_ltqcalendar`).

## 8. OP-5.DA-05 (a): Registrierung externer Transformer in logstore_xapi

**Befund (Fakt, Release 5.4.0, Commit 0920065)**
- Die Zuordnung Ereignis zu Transformer ist eine feste Liste in `src/transformer/get_event_function_map.php`; gefiltert wird nur auf vorhandene Ereignisklassen.
- `src/transformer/handler.php` bildet den Funktionsnamen fest als `\src\transformer\events\<name>`. Andere Plugins können weder Ereignisse anmelden noch Transformer liefern; die Suche nach `hook`, `callback`, `get_plugins_with_function` und `component_callback` in `src/`, `classes/`, `lib.php` und `db/` ergab keinen Treffer.
- Fehlgeschlagene Statements liegen in eigenen Tabellen (`logstore_xapi_failed_log`, `db/install.xml`). Damit ist A-5.D02 am Code bestätigt.
- Issue #911 (offen, vom Maintainer am 2026-10-24 angelegt) plant für 6.0, den Code unter den Namensraum `logstore_xapi\` in autoladbare Klassen zu verschieben, und nennt Drittcode, der `src\transformer\...` direkt aufruft. Das ist der passende Zeitpunkt für einen Registrierungsweg.
- Frühere Anfrage: #49 „Listen for custom Moodle Events“ (2016, geschlossen), Drittentwickler mussten Dateien im Plugin selbst ergänzen.
- Duplikatprüfung: GitHub-Issue-Suche im Repository nach „transformer“ (59 Treffer, erste 30 gesichtet), „plugin events“ (73 Treffer, erste 30 gesichtet) und „custom events“ (6 Treffer); kein Issue zu einem Registrierungsweg für Transformer.

**Begründung:** Das Profil `ltq-compliance` (R2) braucht Statements für Ereignisse unserer eigenen Plugins (Phase 5, Auslieferung xAPI; OP-5.DA-06). Ohne Registrierungsweg müssten wir logstore_xapi forken, was ADR-0010 ausschließt.

**Nutzen für die Community:** Jedes Plugin kann xAPI-Statements für seine eigenen Ereignisse liefern, ohne Änderungen am Logstore; der Maintainer muss Transformer für Drittplugins nicht selbst pflegen.

**Abgleich mit OP-2.03:** OP-2.03, Abschnitt 3, enthält den Kontaktentwurf zur Pseudonym-Option (Nr. 9) und nennt den Registrierungsweg nicht. Der folgende Entwurf ist ein eigenes Issue. Empfehlung: beide Issues am selben Tag einreichen und im Pseudonym-Issue auf dieses verweisen, damit der Maintainer einen Ansprechpartner sieht; Anrede und Vorstellung stehen bereits im Entwurf von OP-2.03 und werden hier nicht wiederholt.

**Entwurf GitHub-Issue (Englisch)**

> **Title:** Let other plugins register transformers for their own events (ideally as part of the 6.0 namespace move, #911)
>
> Hello David,
>
> following up on our issue about a pseudonymous actor: the event map in src/transformer/get_event_function_map.php is a fixed list, and handler.php resolves transformers in \src\transformer\events\ only. A plugin that defines its own events cannot get statements for them without changing logstore_xapi (see also #49).
>
> Since #911 plans to move the transformers into autoloaded classes under logstore_xapi\ for 6.0, this might be a good moment to add a small registration point:
> - a hook, for example \logstore_xapi\hook\transformer_registration, where a plugin adds "event class => transformer class" pairs;
> - a transformer interface with one method that receives the existing $config and $event and returns statements, so registered transformers use the same defaults (apply_statement_defaults), anonymisation and statement ids as built-in ones;
> - built-in transformers keep precedence for core events; a registered transformer for an event that already has one is ignored with a debugging message;
> - the settings page lists registered events like the built-in ones, so routes and filters apply unchanged.
>
> We would be happy to provide this as a PR on top of your #911 work, with PHPUnit tests and a short developer guide, about four person-days. If you prefer a different shape, we will follow your direction.
>
> Kind regards,
> Learnteq UG

**Kurzfassung (Deutsch):** Ein Hook, über den Plugins Paare aus Ereignisklasse und Transformer-Klasse anmelden, mit gemeinsamer Schnittstelle, Vorrang der eingebauten Transformer und gleicher Behandlung bei Voreinstellungen, Anonymisierung und Statement-IDs. Angebot als PR auf Basis der Umstellung aus #911.

**Aufwandsangebot:** 4 PT (Annahme).

**Abhängigkeit in unseren Stories:** US-E28-007 (xAPI an LRS) und das Profil `ltq-compliance` (R2, Story nach OP-5.DA-06). Das MVP sendet nur Kernereignisse und ist nicht blockiert.

## 9. OP-5.DA-05 (b): Pseudonym-Option in logstore_xapi

Kein neuer Entwurf. Der Entwurf steht in `offene-punkte/op-2.03-maintainer-kontakte.md`, Abschnitt 3 (Angebot ca. 3 PT). Prüfung am 2026-11-23, Release 5.4.0: Der Abschnitt „Actor identification“ in `settings.php` enthält `mbox`, `send_name`, `send_username`, `account_homepage` und `anonymousevents`; eine pseudonyme Kennung gibt es weiterhin nicht. Der Entwurf in OP-2.03 ist damit unverändert gültig.

## Offene Fragen

| Nr. | Frage | Zuständig |
|---|---|---|
| F1 | Duplikatprüfung im Moodle-Tracker für Nr. 1 bis 7 vor Einreichung (Tracker aus der Arbeitsumgebung gesperrt) | Moodle-Architekt |
| F2 | Freigabe der Aufwandsangebote (Kern 38 PT, davon 4 PT bedingt; Plugin 7 PT) und Einordnung in den Releaseplan; der Sammelposten von 3 bis 5 PT in `phase-5/03-ki-erweiterungspunkte.md` deckt Nr. 4 nicht | Produktleitung |
| F3 | Welche Provider bieten Modelle mit Bildeingabe, und mit welchen Providern beginnt der Patch zu Nr. 4 (Vorschlag openai und ollama)? | KI-Rolle |
| F4 | Bestätigt der Theme-Spike die Lücke für US-E02-012 AK2 (Nr. 5)? Ohne Lücke entfällt der Vorschlag | Frontend, Phase 7 |
| F5 | Bleibt der Kalender-Token bei Konten mit externer Anmeldung dauerhaft gleich (Annahme in Nr. 7)? | Moodle-Architekt |
| F6 | Zeitplan des Maintainers für 6.0 (#911), weil Nr. 8 darauf aufsetzt | Produktleitung |
