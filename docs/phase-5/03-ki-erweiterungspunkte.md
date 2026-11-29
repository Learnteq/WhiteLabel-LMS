# Phase 5: Neutrale Erweiterungspunkte, KI-Paket und KI-Compliance

Stand: 2026-11-14 · Status: Entwurf zur Freigabe · Rolle: KI-, Lizenz- und Compliance-Architektur · Entscheidungen: [ADR-0016](../adr/0016-neutrale-erweiterungspunkte.md), [ADR-0017](../adr/0017-ki-paket-architektur.md) · Grundlage: ADR-0003 bis ADR-0008, ADR-0011, ADR-0013, [Theme und Builder](02-theme-und-builder.md), [Moodle-Versionsfakten](data/moodle-versionsfakten.md)

Kennzeichnung: **[F]** Fakt mit Beleg aus github.com/moodle/moodle (Abruf 2026-11-14), **[A]** Annahme, **[E]** Empfehlung bzw. Entscheidungsvorschlag. Rechtliche Einstufungen sind vorläufig und keine Rechtsberatung (OP-1.04).

## 1 Zusammenfassung

- **Das AI Subsystem des Kerns ist in 5.0 bis 5.3 strukturell gleich** (Manager, Provider, Placements, vier Actions, Aktionsregister, Richtlinienregister, Ratenlimits, vier Hooks). Abweichungen betreffen Kurs- und Aktivitätsschalter (ab 5.1), Fehlerklassen (ab 5.1), den Sichtbarkeitshinweis je Seite (ab 5.2), Token- und Kursspalten im Aktionsregister sowie den Kursbericht `report_aiusage` (ab 5.3) und die mitgelieferten Provider. main (6.0dev) ist im Subsystem identisch mit 5.3 [F].
- **Drei Kernfakten prägen die Architektur [F]:** (1) Neue Actions kann nur der Kern definieren, Plugins nutzen `generate_text`, `generate_image`, `summarise_text`, `explain_text`. (2) Vor der Ausführung einer Action gibt es keinen Hook und das Subsystem löst keine Events aus; der einzige Eingriffspunkt vor dem Modellaufruf ist `provider::is_request_allowed()`. (3) Der Kern speichert Prompt und Antwort jeder Text-Action dauerhaft und kennt keine Löschfrist.
- **ADR-0016:** 16 neutrale Erweiterungspunkte (EP-01 bis EP-16) in Theme und Suite, alle über Moodle-Hooks, Events, Web Services, Report Builder, TinyMCE-Plugins und Metadaten. Kein Erweiterungspunkt nennt KI. Jeder hat Stabilitätsstufe, Vertragstest und Test-Plugin ohne KI.
- **ADR-0017:** Das KI-Paket besteht aus 7 Komponenten mit Präfix `ltqai` (1 Basis-Plugin, 1 Provider, 4 Placements, 1 TinyMCE-Plugin). Es nutzt ausschließlich das AI Subsystem, prüft jede Anfrage über eine Freischaltkette mit 10 Gliedern, protokolliert pseudonymisiert, begrenzt Kosten im eigenen Provider, kennzeichnet über das neutrale Herkunftsfeld und lässt sich rückstandsfrei entfernen.
- **Neue Erkenntnisse mit Folgen für Stories:** US-E27-003 (Alt-Text) ist ohne neue Kern-Action nicht umsetzbar. US-E27-005 sollte nicht über das Kern-Placement laufen, weil der Kern die echte Nutzer-ID der Lernenden speichert (Konflikt mit US-E26-005/AK5). US-E27-008 ist nach Art. 6 Abs. 4 und Art. 49 Abs. 2 EU AI Act dokumentations- und registrierungspflichtig, auch wenn es nicht hochriskant ist (vorläufig).
- **Aufwand außerhalb des Phase-2-Backlogs (Schätzung):** neutrale Erweiterungspunkte im MVP 59 bis 91 PT, KI-Paket R2 und R3 zusätzlich 96 bis 145 PT, Compliance- und Upstream-Arbeiten 8 bis 14 PT (Abschnitt 12).

## 2 Faktenbasis: AI Subsystem im Kern

### 2.1 Bausteine in 5.3

Pfade in Zweig MOODLE_503_STABLE unter `public/ai/`, in MOODLE_500_STABLE unter `ai/`.

| Baustein | Klasse bzw. Ort | Aufgabe | Beleg |
|---|---|---|---|
| Manager | `core_ai\manager` | Einstieg `process_action()`, Providerwahl, Speicherung, Policy, Kontextprüfung | [F] `public/ai/classes/manager.php` |
| Action (Basis) | `core_ai\aiactions\base` mit `store()`, `get_basename()`, `get_system_instruction()` | Anfrageobjekt mit `contextid`, `userid`, Parametern | [F] `public/ai/classes/aiactions/base.php` |
| Actions | `generate_text`, `generate_image`, `summarise_text`, `explain_text` | einzige verfügbare Actions in 5.0 bis 6.0dev | [F] `public/ai/classes/aiactions/` in MOODLE_500_STABLE bis main |
| Antworten | `core_ai\aiactions\responses\response_<basename>` | Ergebnis je Action | [F] `public/ai/classes/aiactions/responses/` |
| Provider (Basis) | `core_ai\provider`, abstrakt `get_action_list()`; überschreibbar `is_request_allowed()`, `is_provider_configured()`, `add_authentication_headers()` | Provider-Instanz mit `config` und `actionconfig` | [F] `public/ai/classes/provider.php` |
| Prozessor | `core_ai\process_base::process()` ruft zuerst `is_request_allowed()`, dann abstrakt `query_ai_api()` | eigentlicher Modellaufruf je Provider und Action | [F] `public/ai/classes/process_base.php`, Zeile 53 |
| Placement (Basis) | `core_ai\placement`, abstrakt `get_action_list()`; `is_available_in_context()`, `get_actions_available()` | Ort in der Oberfläche, an dem Actions angeboten werden | [F] `public/ai/classes/placement.php` |
| Plugintypen | `aiprovider` (`public/ai/provider`), `aiplacement` (`public/ai/placement`) | Provider und Placements sind eigene Plugintypen | [F] `lib/components.json` (5.3) |
| Kern-Provider 5.3 | anthropic, awsbedrock, azureai, deepseek, gemini, ollama, openai | | [F] `public/ai/provider/` |
| Kern-Placements | `aiplacement_courseassist` (Zusammenfassen, Erklären), `aiplacement_editor` mit `tiny_aiplacement` (Text, Bild) | | [F] `public/ai/placement/`, `public/lib/editor/tiny/plugins/aiplacement/` |
| Hooks des Subsystems | `after_ai_action_settings_form_hook`, `after_ai_provider_form_hook` (Formularfelder ergänzen), `before_provider_deleted`, `before_provider_disabled` (stoppbar) | Erweiterung der Admin-Formulare, Veto beim Löschen und Deaktivieren | [F] `public/ai/classes/hook/` |
| Ausgabe des Kurs-Placements | Callbacks an `core\hook\output\before_footer_html_generation` und `after_http_headers` | Einblendung von Schaltflächen und Drawer `#ai-drawer` | [F] `public/ai/placement/courseassist/db/hooks.php`, `templates/drawer.mustache` |
| Datenhaltung | `ai_providers`, `ai_policy_register`, `ai_action_register`, `ai_action_generate_text`, `ai_action_generate_image`, `ai_action_summarise_text`, `ai_action_explain_text` | | [F] `public/lib/db/install.xml` |
| Ratenlimits | `core_ai\rate_limiter`, je Nutzer und global je Provider-Instanz, stündlich | | [F] `public/ai/classes/rate_limiter.php`, `provider::is_request_allowed()` |
| Berichte | Systemberichte `usage`, `policy_acceptance`; ab 5.3 `report_aiusage` (Kursebene) | | [F] `public/ai/classes/reportbuilder/local/systemreports/`, `public/report/aiusage/` |
| Verwaltung | Kategorie `ai` im Admin-Baum ohne Ausblende-Bedingung, Kategorie `aireports` unter Berichte | | [F] `public/admin/settings/top.php` Zeile 66, `public/admin/settings/ai.php` |

### 2.2 Ablauf einer Anfrage

```mermaid
sequenceDiagram
  autonumber
  participant P as Placement (Plugin)
  participant M as core_ai manager
  participant Pr as Provider-Instanz
  participant Pb as process_base
  participant API as Modell-Endpunkt
  participant DB as Kern-Tabellen ai_action_*
  P->>M: process_action(action mit contextid, userid, prompttext)
  M->>M: get_providers_for_actions (aktiv, konfiguriert, Action an)
  loop je Provider in Reihenfolge
    M->>Pb: new process_<action>(provider, action)
    Pb->>Pr: is_request_allowed(action)
    alt Limit erreicht
      Pr-->>Pb: Fehlerdetails
    else erlaubt
      Pb->>API: query_ai_api()
      API-->>Pb: Antwort
    end
    Pb-->>M: response
    M->>DB: store_action_result (Register und Inhalt in einer Transaktion)
  end
  M-->>P: response
```

[F] `manager::process_action()` und `store_action_result()` (Zweig MOODLE_503_STABLE, Pfad public/ai/classes/manager.php). Der Prozessor wird über den Namensraum des Providers gebildet (`<provider>\process_<action>`), die Antwortklasse fest als `core_ai\aiactions\responses\response_<action>`. Daraus folgt: Ein Plugin kann keine eigene Action einführen, die von Kern-Providern verarbeitet wird.

### 2.3 Abweichungen zwischen den Versionen

| Merkmal | 5.0 | 5.1 | 5.2 | 5.3 | main (6.0dev) | Beleg [F] |
|---|---|---|---|---|---|---|
| Manager, Actions, Placement- und Provider-Basis, 4 Hooks | ja | ja | ja | ja | ja | Hook-Klassen 5.0 und 5.3 byte-identisch; Pfad `ai/classes/hook/` bzw. `public/ai/classes/hook/` |
| Kern-Provider | azureai, ollama, openai | zusätzlich deepseek | zusätzlich awsbedrock, gemini | zusätzlich anthropic | wie 5.3 | Verzeichnis `ai/provider/` je Zweig |
| Schalter je Kurs `course.enableaitools` und je Aktivität `course_modules.enableaitools`, `enabledaiactions`; `manager::is_action_enabled_in_context()` | nein | ja | ja | ja | ja | `lib/db/install.xml`; UPGRADING.md des Subsystems, Abschnitt 5.1 (MDL-85738) |
| Fehlerklassen `core_ai\error\*` | nein | ja | ja | ja | ja | `public/ai/classes/error/` |
| `manager::get_placements_available_in_context()`, `get_enabled_placements()` | nein | ja | ja | ja | ja | `manager.php` je Zweig |
| Sichtbarkeitshinweis `moodle_page::set_ai_visibility_hint()` (nur Empfehlung an Placements) | nein | nein | ja | ja | ja | `public/lib/pagelib.php`; `public/ai/placement/UPGRADING.md` (MDL-87658) |
| `ai_action_register.prompttokens`, `completiontokens`, `courseid`; Aufgabe `backfill_action_courseid`; `manager::get_action_detail()` (bis 5.2 stehen die Tokenzahlen als `prompttokens`, `completiontoken` in den Tabellen `ai_action_generate_text`, `ai_action_summarise_text`, `ai_action_explain_text`) | nein | nein | nein | ja | ja | `public/lib/db/install.xml`; UPGRADING.md 5.3 (MDL-80893, MDL-89123) |
| Kursbericht `report_aiusage` | nein | nein | nein | ja | ja | `public/report/aiusage/` |
| Hook vor Ausführung einer Action, Events des Subsystems | nein | nein | nein | nein | nein | kein Hook in `process_action()`, kein Verzeichnis `classes/event` in `public/ai/` |
| Löschfrist für `ai_action_*` | nein | nein | nein | nein | nein | keine Aufgabe in `public/lib/db/tasks.php` |

### 2.4 Folgerungen aus den Fakten

| Nr. | Fakt | Folge für [PRODUKTNAME] |
|---|---|---|
| F1 | Placements gelten nur als aktiv, wenn `get_config('aiplacement_<name>', 'enabled') == 1`; `get_config()` berücksichtigt `$CFG->forced_plugin_settings` (`public/lib/classes/plugininfo/aiplacement.php`, `public/lib/moodlelib.php` Zeile 1034). | Die Kern-KI-Sperre nach ADR-0006 ist über erzwungene Einstellungen ohne Core-Hack möglich. |
| F2 | Das Formular für neue Provider-Instanzen bietet nur Provider-Plugins an, deren Einstellung `disabled` leer ist (`ai_provider_form.php`, `plugininfo\aiprovider::get_enabled_plugins()`). | Erzwungenes `disabled = 1` je Kern-Provider verhindert neue Instanzen (US-E19-014/AK2). |
| F3 | Der KI-Abschnitt in Kurs- und Aktivitätseinstellungen erscheint nur, wenn ein Placement verfügbar und eine Provider-Instanz aktiv ist (`public/course/edit_form.php` Zeile 418 ff., `public/course/moodleform_mod.php` Zeile 669 ff.). | Mit gesperrten Placements gibt es keine KI-Felder in Kursformularen. |
| F4 | Die Admin-Kategorie `ai` und die Berichtskategorie `aireports` werden immer angelegt. | Ohne Gegenmaßnahme bleibt für Site-Admins ein KI-Menüpunkt sichtbar. Lösung über EP-15 (Abschnitt 3.2). |
| F5 | Kein Hook vor der Ausführung, keine Events; `is_request_allowed()` ist öffentlich und nicht final. | Kontingente lassen sich nur im eigenen Placement vor dem Aufruf oder im eigenen Provider erzwingen. Kern-Placements umgehen eigene Kontingente, wenn sie Kern-Provider nutzen. |
| F6 | Neue Actions nur im Kern; `generate_text` nimmt nur `prompttext` an. | Funktionen mit Bildeingabe (Alt-Text, US-E27-003) brauchen eine neue Kern-Action (Upstream). Alle anderen Funktionen bilden sich auf `generate_text` oder `summarise_text` mit eigener Anweisung im Prompt ab. |
| F7 | Der Kern speichert `prompt` und `generatedcontent` je Text-Action dauerhaft; der Privacy Provider leert beim Löschen diese Felder, die Zeile im Register bleibt (`public/ai/classes/privacy/provider.php`, Löschmethoden ab Zeile 411, `SET prompt = ''`). | Datenminimierung muss vor dem Aufruf greifen. Löschfristen setzt das KI-Paket über die Privacy-API des Kerns durch, bis der Kern eine eigene Frist hat (Upstream). |
| F8 | `ai_action_register.userid` ist Pflicht und wird im Systembericht `usage` angezeigt. | Für Funktionen, deren Nutzung durch Lernende pseudonym bleiben muss (US-E26-005/AK5), darf die Action nicht mit der echten Nutzer-ID erzeugt werden. |
| F9 | Beim Deinstallieren eines Provider-Plugins löscht der Kern dessen Instanzen (`plugininfo\aiprovider::uninstall_cleanup()`). Register-Einträge bleiben. | Rückstandsfreiheit des Pakets braucht eine eigene Bereinigung der Inhalte (Abschnitt 7). |
| F10 | `provider::generate_userid()` bildet einen SHA-256-Hash aus Site-Kennung und Nutzer-ID für die Übergabe an Provider. Alle Kern-Provider mit `abstract_processor` (anthropic, azureai, deepseek, gemini, ollama, openai in 5.3; openai bereits in 5.0) übergeben diesen Hash an den Modell-Endpunkt, z. B. als Feld `user` (openai, ollama) bzw. `metadata.user_id` (anthropic) (Zweig MOODLE_503_STABLE, Pfade public/ai/provider/openai/classes/abstract_processor.php, public/ai/provider/anthropic/classes/process_generate_text.php). | Kern-Provider übertragen ein stabiles Pseudonym je Nutzer und Site an den Anbieter; das ist in der Drittlandbewertung (M4) zu berücksichtigen. Der eigene Provider überträgt keine Nutzerkennung, auch keinen Hash. |

## 3 Neutrale Erweiterungspunkte (ADR-0016)

### 3.1 Grundsätze

1. Erweiterungspunkte sind fachlich neutral benannt und dokumentiert. Weder Name, Payload, Sprachstring noch Dokumentation erwähnen KI. Statische CI-Prüfung nach ADR-0011.
2. Ohne Registrierung entsteht keine Ausgabe: kein Element, kein Abstand, keine leere Gruppe, kein Hinweis „nicht installiert“ (ADR-0004, US-E28-001/AK2, US-E28-009/AK2).
3. Fehler einer Erweiterung brechen die Seite nie (US-E28-001/AK3, US-E28-008/AK5). Weil der Hook-Manager Callbacks ohne Ausnahmebehandlung aufruft [F] (`public/lib/classes/hook/manager.php`, ADR-0013), sammeln die eigenen Hooks Beiträge als Fabrikfunktionen ein; der auslösende Code ruft jede Fabrik einzeln in `try`/`catch` auf und protokolliert den Fehler mit Komponentenname.
4. Jede Registrierung deklariert Komponente, Capability und Feature-Schlüssel. Ohne Capability wird sie abgewiesen (US-E28-008/AK3). Der Flag-Dienst (ADR-0013) wird vor jeder Ausgabe geprüft.
5. Kern-Mechanismen haben Vorrang. Eigene Hooks entstehen nur dort, wo der Kern keinen Punkt bietet.
6. Jeder Punkt hat ein Beispiel-Plugin `local_ltqexample` ohne KI-Bezug, das in der CI alle Punkte belegt (US-E28-011, ADR-0004).

### 3.2 Katalog

Alle Komponentennamen stehen im Namensregister der [Gesamtarchitektur](01-gesamtarchitektur.md), Abschnitt 4 (ADR-0011). Metadaten und Herkunftsfeld gehören zu `local_ltqcontent`; der frühere Arbeitsname `local_ltqmeta` entfällt (OP-5.K09, erledigt).

| ID | Name | Art | Payload und Vertrag | Stabilität | Stories |
|---|---|---|---|---|---|
| EP-01 | Ausgaberegionen des Themes `theme_ltq\hook\region_extend` | eigener Hook (Hooks API) | Eingabe: `region` (Aufzählung: `course_before_sections`, `course_after_sections`, `course_edit_tools`, `activity_before_main`, `activity_after_main`, `dashboard_top`, `editor_page_tools`, `admin_page_tools`), `context`, `pagetype`. Rückgabe je Callback: `add(component, priority, callable): renderable`. Ausgabe nur mit Inhalt; jede Region rendert als `<div data-ltq-region>` nur bei mindestens einem Beitrag. Ohne `theme_ltq` keine Ausgabe (Fallback: Kern-Hooks `before_footer_html_generation`, `after_standard_main_region_html_generation`). | stabil | US-E28-001 |
| EP-02 | Layout-Slots `theme_ltq\hook\slot_content` | eigener Hook | definiert in [Theme und Builder](02-theme-und-builder.md), Abschnitt 3.3: ersetzt die Kernausgabe eines Slots | stabil | US-E28-001, US-E13-004 |
| EP-03 | Blocktypen des Builders `local_ltqbuilder\hook\block_types` | eigener Hook | definiert in Theme und Builder, Abschnitt 6: Blockschema (JSON Schema), Template, Capability, Feature-Schlüssel; nicht verfügbare Typen erscheinen als „nicht verfügbarer Block“ (US-E28-009/AK3) | stabil | US-E28-009 |
| EP-04 | Editor-Aktionen | Kern: Plugintyp `tiny` | TinyMCE-Plugin mit eigener Schaltfläche oder Menüeintrag; Sichtbarkeit über `plugininfo::is_enabled()` des Plugins [F] (`public/lib/editor/tiny/plugins/aiplacement/classes/plugininfo.php` als Muster). Kein eigener Registrierungspunkt nötig. | Kern | US-E28-009 |
| EP-05 | Ereignis-Katalog | Kern: Events API (`\<komponente>\event\*`) plus generierter Katalog | Pflichtfelder je schreibender Aktion: `contextid`, `objectid`, `relateduserid` falls vorhanden, `other` mit dokumentiertem Schema; Katalog listet Klasse, Felder, Datenschutzrelevanz, „seit Version“ | stabil | US-E28-002 |
| EP-06 | Inhalts-API `local_ltqcontent`: `local_ltqcontent_get_course_structure`, `local_ltqcontent_get_content_text` | Kern: Web Services (`db/services.php`) und PHP-API `\local_ltqcontent\api\content` | Abschnitte, Aktivitäten (ID, Titel, Typ, Sichtbarkeit, Lernziele aus EP-08, Kompetenzkennungen aus EP-09), bereinigter Text je Inhalt; Rechteprüfung `require_capability` im Kontext; Protokoll mit Dienstnutzer, Funktion, Zeit | stabil | US-E28-003, US-E28-006 |
| EP-07 | Feldprofile `\local_ltqcontent\api\fieldprofile` | PHP-API und Admin-Oberfläche | Profil = Positivliste von Feldern je Dienstnutzer oder je aufrufender Komponente; `apply(profile, data)` entfernt alle nicht gelisteten Felder; Standardprofil „nur Inhalte“ ohne Namen, E-Mail, Nutzer-IDs, Bewertungen | stabil | US-E28-004 |
| EP-08 | Metadaten und Herkunft des Inhalts `local_ltqcontent` | PHP-API, Web Service, Report-Builder-Entität, Backup | Felder: Lernziel, Niveau, Dauer, Sprache, Lizenz, Herkunft (`provenance`) mit Wert, Verfahren (Freitext), geprüft von (Rolle), geprüft am, Zeitpunkt. Adressierung über `contextid`, `component`, `itemtype`, `itemid`. Anzeige der Herkunft neutral über EP-01, nur bei gesetztem Wert. Werteliste in Abschnitt 3.4. | stabil | US-E28-005 |
| EP-09 | Kompetenzkennungen | Kern `core_competency` über EP-06 | `idnumber` der Kompetenz und Kurzname des Rahmens; leere Liste ohne Fehler (US-E28-006/AK2) | stabil | US-E28-006 |
| EP-10 | xAPI-Ausgang | Drittplugin `logstore_xapi` plus `local_ltqxapi` | xAPI 1.0.3, Actor als mandantenspezifisches Pseudonym, Feldprofile aus EP-07 | stabil | US-E28-007 |
| EP-11 | Berichtsquellen der Audit-Zentrale `local_ltqaudit\hook\report_sources` | eigener Hook plus Kern-Report-Builder | Registrierung: `component`, `title` (Sprachstring), `capability` (Pflicht), `datasource` (Klasse unter `<komponente>\reportbuilder\datasource`, vom Kern per Namensraum gefunden [F] `public/reportbuilder/classes/manager.php` Zeile 137, `manager::get_report_datasources()`), Feature-Schlüssel. Fehler je Quelle isoliert („Bericht derzeit nicht verfügbar“). | stabil | US-E28-008 |
| EP-12 | Aufbewahrungskategorien `local_ltqaudit\hook\retention_categories` | eigener Hook | `component`, `category`, Standardfrist, Grenzen, Löschfunktion; Ergebnis im Löschprotokoll (US-E25-008) | stabil | US-E28-008, US-E25-008 |
| EP-13 | Feature-Registrierung `\local_ltqconsole\hook\feature_registration` | eigener Hook | nach ADR-0013, Entscheidung 2: Schlüssel, Standardwert, Ebenen, Abhängigkeiten, Datenzähler, Kennzeichen personenbezogen, Paketzuordnung; ergänzt um optionales Exportangebot für den Deinstallationsdialog | stabil | US-E28-010, US-E14-004, US-E14-005 |
| EP-14 | Erweiterungsübersicht `\local_ltqconsole\api\extensionpoints` | PHP-Schnittstelle `extension_point_describer` | jeder Erweiterungspunkt meldet Name, Version, Registrierungen (Plugin, Version, Status); Konsole zeigt auch „keine Registrierung“ | experimentell bis R2 | US-E28-010 |
| EP-15 | Ausblendbare Verwaltungsbereiche | Einstellung der Konsole, Preset-Wert | Liste von Knoten des Admin-Baums, die die Konsole beim Aufbau des Baums entfernt (`$ADMIN->prune()`, [F] Methode in `public/lib/adminlib.php`; Wirksamkeit aus `settings.php` eines local-Plugins [A], Spike). Allgemeiner Mechanismus; das Preset „souverän“ belegt ihn mit `ai` und `aireports`. | experimentell | US-E28-010, US-E19-014 |
| EP-16 | Persönliche Funktionspräferenzen | Kern: Nutzerpräferenzen und Callback `extend_navigation_user_settings` | Plugins ergänzen eigene Schalter in den Nutzereinstellungen; kein eigener Registrierungspunkt nötig | Kern | US-E28-001 |

### 3.3 Stabilitätsversprechen

| Stufe | Zusage | Prüfung |
|---|---|---|
| stabil | Signatur und Payload ändern sich nur abwärtskompatibel innerhalb einer Hauptversion der Suite. Entfernen erst nach mindestens einem Release mit Deprecation-Hinweis (US-E28-011/AK3). Gilt auf 5.0 bis 5.3 identisch. | Vertragstest je Punkt auf allen Zweigen der CI-Matrix (US-E28-011/AK2), Abgleich der Payload gegen eine eingecheckte Signaturdatei; Änderung ohne Deprecation-Notiz bricht den Build (US-E28-002/AK3). |
| experimentell | Kann sich mit jedem Nebenrelease ändern; Änderungen stehen im Changelog. | Vertragstest läuft, blockiert aber nicht. |
| Kern | Folgt der Deprecation-Policy von Moodle. Die Suite garantiert nur die Nutzung, nicht die Signatur. | Frühwarnlauf gegen main (US-E29-012). |

### 3.4 Werteliste „Herkunft des Inhalts“ (ADR-0005)

| Wert | Bedeutung | Abbildung [E] | Anzeige bei Lernenden |
|---|---|---|---|
| `manual` | von Menschen erstellt | keine Kennzeichnung nötig | keine |
| `imported` | aus Datei, Paket oder Fremdsystem übernommen | LOM `lifeCycle.contribute` mit Quelle | optional „Importiert aus …“ |
| `template` | aus Vorlage oder Starter-Site | LOM `relation` auf die Vorlage | keine |
| `machine` | maschinell erstellt und von einem Menschen geprüft | IPTC Digital Source Type `trainedAlgorithmicMedia` [A: Vokabular-URI in Phase 7 prüfen]; schema.org `creator` bleibt die prüfende Organisation | „Maschinell erstellt ([Verfahren]), geprüft von [Rolle] am [Datum]“ |
| `machine_edited` | maschinell erstellt und danach von Menschen wesentlich bearbeitet | IPTC `compositeWithTrainedAlgorithmicMedia` [A] | wie `machine` |

Die Anzeige rendert `local_ltqcontent` über EP-01 als Text mit Screenreader-Beschriftung. Der Text „Verfahren“ ist Inhalt, kein Code: Das KI-Paket setzt ihn (z. B. „KI-System, Modell [Name]“). Nach Deinstallation des Pakets bleiben Wert und Text erhalten (US-E26-009/AK4). Ob „Maschinell erstellt“ den Wortlaut von US-E26-007/AK1 („Mit KI erstellt“) ersetzen darf, ist rechtlich zu prüfen (OP-5.K05).

### 3.5 Abhängigkeiten

```mermaid
flowchart LR
  subgraph Kern[Moodle-Kern unverändert]
    hooks[Hooks API]
    ev[Events API]
    ws[Web Services]
    rb[Report Builder]
    tiny[TinyMCE-Plugintyp]
    ai[core_ai]
  end
  subgraph Suite[Theme und Suite ohne KI-Code]
    theme[theme_ltq EP-01 EP-02]
    builder[local_ltqbuilder EP-03]
    console[local_ltqconsole EP-13 EP-14 EP-15]
    content[local_ltqcontent EP-06 EP-07 EP-08]
    audit[local_ltqaudit EP-11 EP-12]
    example[local_ltqexample Testplugin]
  end
  subgraph Paket[KI-Paket ltqai, optional]
    aicore[local_ltqaicore]
    plc[aiplacement_ltqai*]
    prov[aiprovider_ltqaigateway]
    tinyai[tiny_ltqaiassist]
  end
  theme --> hooks
  builder --> hooks
  console --> hooks
  content --> ws
  audit --> rb
  example -.registriert.-> theme
  example -.registriert.-> audit
  example -.registriert.-> builder
  aicore -.registriert.-> console
  aicore -.registriert.-> audit
  aicore --> content
  plc -.registriert.-> theme
  plc --> ai
  prov --> ai
  tinyai --> tiny
```

Pfeile zeigen nur vom KI-Paket zur Suite und zum Kern, nie zurück. Durchgezogene Pfeile sind Aufrufe öffentlicher APIs, gestrichelte Pfeile Registrierungen über Hooks. Die Registrierung an Hooks der Suite funktioniert ohne harte Abhängigkeit, weil der Hook-Manager Hook-Klassen nicht auf Existenz prüft [F] (ADR-0011).

## 4 Komponenten des KI-Pakets (ADR-0017)

| Komponente | Typ | Inhalt | Stories | Release | Phase-2-Backlog |
|---|---|---|---|---|---|
| `local_ltqaicore` | local | Basis: Paketerkennung, Feature-Schlüssel je Funktion, Freischaltkette (Abschnitt 5), Payload-Minimierung, Audit-Log mit Pseudonym, Kontingente, Entwürfe und Freigabe, Kennzeichnung über EP-08, Provider-Register (Region, AV-Vertrag, Trainingsverzicht, Drittlandbestätigung über `after_ai_provider_form_hook`), DSFA- und VVT-Generator, Nutzerverzicht, KI-Kompetenz-Bedingung, Berichtsquelle für EP-11, Aufbewahrungskategorie für EP-12, Deinstallationsexport | US-E26-001 bis US-E26-012, US-E25-007 | R2 (US-E26-012 R3) | ki_basis 25, ki_audit 20, ki_governance 18, ki_kennzeichnung 18, ki_steuerung 15 |
| `aiprovider_ltqaigateway` | aiprovider | Provider für OpenAI-kompatible Endpunkte selbst gehosteter Open-Weight-Modelle in deutschen Rechenzentren; prüft in `is_request_allowed()` Kontingent und Freischaltung auch für Kern-Placements; überträgt keine Nutzerkennung; Region und Betreiber als Pflichtangaben | US-E26-003, US-E26-004, US-E26-006 | R2 | nein |
| `aiplacement_ltqaiauthor` | aiplacement | Autorenhilfe: Gliederungsentwurf, Quizfragen-Entwurf, Vereinfachen und Leichte Sprache, Übersetzungsentwurf; Bedienelemente über EP-01 (`course_edit_tools`) und EP-03 | US-E27-001, US-E27-002, US-E27-004, US-E27-014 | R2 (004, 014: R3) | ki_gliederung 10, ki_fragenentwurf 15 |
| `tiny_ltqaiassist` | tiny | Editor-Aktionen: Alt-Text-Vorschlag (blockiert bis Kern-Action mit Bildeingabe), Vereinfachen markierter Absätze; ruft Web Services von `aiplacement_ltqaiauthor` | US-E27-003, US-E27-004 | R3 | ki_alttext 15 |
| `aiplacement_ltqailearn` | aiplacement | Lernhilfe: Zusammenfassung von Lernmaterial, kursbezogener Lernbegleiter mit Quellenangabe; erzeugt Actions mit technischem Dienstkonto statt echter Nutzer-ID (F8) | US-E27-005, US-E27-006 | R2 (006: R3) | nein |
| `aiplacement_ltqaiteach` | aiplacement | Lehrhilfe: Zusammenfassung von Forendiskussionen, Feedback-Entwurf; eigener Datenschutz- und AI-Act-Status (ADR-0011, Schnittregel b) | US-E27-007, US-E27-008 | R3 | nein |
| `aiplacement_ltqaiadmin` | aiplacement | nur lesender Hilfeassistent auf Basis der Produktdokumentation, ohne schreibende Funktion und ohne Web Service mit Schreibzugriff | US-E27-015 | R3 | nein |

Abhängigkeiten: alle Paket-Komponenten hängen von `local_ltqaicore` ab, `local_ltqaicore` hängt von `local_ltqconsole` ab (Richtung zur Basis, ADR-0011). Die Kern-Placements `aiplacement_courseassist` und `aiplacement_editor` bleiben auch mit KI-Paket gesperrt, solange sie die Nutzer-ID der Lernenden speichern bzw. Bilder ohne Kennzeichnung erzeugen (Abschnitt 6.3). Nicht gebaut werden die Won't-Stories US-E27-009 bis US-E27-013; Abschnitt 8 enthält die Prüfungen, die das nachweisen.

## 5 Freischaltung und Prüfkette

Eine Funktion zeigt ein Bedienelement und darf eine Anfrage senden, wenn alle Glieder erfüllt sind. Fällt eines der Glieder 1 bis 8 aus, existiert kein Bedienelement (R-KI-06). Glied 9 führt zur Meldung „Kontingent erschöpft“ ohne Kauf- oder Upgrade-Angebot (US-E26-006/AK2).

| Nr. | Glied | Ebene | Mechanismus | Beleg bzw. Status |
|---|---|---|---|---|
| 1 | Paket gebucht | Mandant | `packagefeatures` über `forced_plugin_settings` (ADR-0013, Entscheidung 5) | [E] |
| 2 | Funktion freigeschaltet | Mandant, Kategorie, Kurs | Feature-Schlüssel `<placement>:<funktion>`, z. B. `aiplacement_ltqaiauthor:outline`, Auflösung Kurs vor Kategorie vor Instanz (ADR-0013) | [E] |
| 3 | Placement und Action im Kern aktiv, Provider verfügbar | Instanz | `manager::is_action_available()`, `is_action_enabled()` | [F] `manager.php` |
| 4 | Kurs- und Aktivitätsschalter des Kerns | Kurs, Aktivität | `manager::is_action_enabled_in_context()` ab 5.1; auf 5.0 entfällt das Glied, Glied 2 deckt die Kursebene ab | [F] ab MOODLE_501_STABLE; Weiche in `\local_ltqaicore\local\compat` per `method_exists` (ADR-0012) |
| 5 | Rolle | Kontext | Capability je Funktion, z. B. `aiplacement/ltqaiauthor:outline`; Einschränkung je Kategorie oder Kurs über Rollen-Overrides | [F] Muster `aiplacement/courseassist:summarise_text` |
| 6 | DSFA bestätigt, falls der Mandant das verlangt | Mandant | Bestätigung in `local_ltqaicore` (US-E26-010/AK3) | [E] |
| 7 | KI-Kompetenz-Nachweis, falls konfiguriert | Rolle | Kursabschluss als Bedingung (US-E26-012, R3) | [E] |
| 8 | Nutzerverzicht nicht gesetzt, Richtlinie bestätigt, Sichtbarkeitshinweis der Seite | Person, Seite | eigene Präferenz (EP-16), Kern-Richtlinienregister `ai_policy_register`, `get_ai_visibility_hint()` ab 5.2 | [F] `manager::get_user_policy_status()`, `pagelib.php` |
| 9 | Kontingent frei | Mandant, Funktion, Person | Prüfung in `local_ltqaicore` vor dem Aufruf und zusätzlich in `aiprovider_ltqaigateway::is_request_allowed()` | [F] Aufrufstelle `process_base.php` Zeile 53 |
| 10 | Payload minimiert | Anfrage | Positivliste je Funktion, Ersetzung von Namen und E-Mail-Adressen, Feldprofil EP-07 | [E] Abschnitt 6 |

## 6 Datenfluss und Minimierung

### 6.1 Diagramm

```mermaid
flowchart TD
  U[Person im Kurs] -->|Bedienelement nur bei Glied 1 bis 8 erfüllt| PL[Placement ltqai]
  PL --> G{Prüfkette local_ltqaicore}
  G -->|abgelehnt| LOGR[Audit-Log Status Limit oder abgelehnt]
  G -->|erlaubt| PB[Payload-Builder]
  SRC[(Kursinhalte über Inhalts-API EP-06)] -->|M1 nur Felder der Positivliste| PB
  PB -->|M2 Namen und E-Mail-Adressen durch Platzhalter ersetzen| PB2[minimierter Prompt]
  PB2 -->|M3 Action mit technischem Dienstkonto bei Lernhilfe| MGR[core_ai manager]
  MGR --> PRV[aiprovider_ltqaigateway]
  PRV -->|M4 keine Nutzerkennung, Kontingentprüfung| EP[(Modell-Endpunkt in DE, Learnteq-Cloud)]
  EP -->|M5 kein Training, keine Speicherung beim Provider laut AV-Vertrag| PRV
  PRV --> MGR
  MGR --> CORE[(ai_action_register und ai_action_generate_text)]
  MGR --> PL
  PL -->|Entwurf, editierbar, markiert| DR[(Entwurf in local_ltqaicore)]
  DR -->|M6 Freigabe durch Menschen| TGT[Zielobjekt im Kurs mit Herkunft machine EP-08]
  PL --> LOG[Audit-Log mit Pseudonym bei Lernhilfe]
  CORE -->|M7 nach Frist Inhalte leeren über Privacy-API| DEL[geleerte Felder, Metadaten bleiben bis Frist Audit-Log]
```

### 6.2 Minimierungsstufen

| Stufe | Maßnahme | Prüfung | Stories |
|---|---|---|---|
| M1 | Positivliste je Funktion; der Payload-Builder liest Inhalte ausschließlich über EP-06 und wendet ein Feldprofil nach EP-07 an. Beispiel Gliederung: Kurstitel, Lernziele, Abschnittstitel. | Unit-Test gegen deklarierte Feldliste je Funktion | US-E26-004/AK1, US-E27-002/AK3, US-E27-008/AK4, US-E27-014/AK1 |
| M2 | Ersetzung von Vor- und Nachnamen und E-Mail-Adressen eingeschriebener Kursmitglieder durch neutrale Platzhalter, Entfernung von Autorennamen | Unit-Test mit Testbeiträgen | US-E27-007/AK2, US-E27-007/AK4, US-E27-015/AK3 |
| M3 | Actions der Lernhilfe laufen unter einem technischen Dienstkonto je Mandant; das Audit-Log speichert ein gesalzenes Pseudonym. Policy und Verzicht prüft das Placement für die echte Person vor dem Aufruf. | PHPUnit: `ai_action_register.userid` enthält bei Lernhilfe nie die ID der Person | US-E26-005/AK5, US-E27-005/AK3, US-E27-006/AK3 |
| M4 | Eigener Provider ohne Nutzerkennung; Kern-Provider außerhalb der EU nur nach protokollierter Drittlandbestätigung. Kern-Provider senden einen stabilen SHA-256-Pseudonymwert je Nutzer und Site (F10); er wird bei der Freischaltung im Protokoll ausgewiesen und geht in Drittlandbewertung und Verarbeitungsverzeichnis ein (OP-5.FP02) | Code-Scan: kein HTTP-Aufruf an Modell-Endpunkte außerhalb von Provider-Klassen | US-E26-003/AK2, US-E26-003/AK3 |
| M5 | Aktivierung eines Providers nur mit bestätigtem AV-Vertrag und Trainingsverzicht | Behat | US-E26-004/AK2 |
| M6 | Keine Ausgabe wirkt ohne menschliche Freigabe auf Personen; Entwürfe verfallen nach 30 Tagen | Behat | US-E26-008 |
| M7 | Löschfrist: Prompt und Antwort in den Kern-Tabellen werden nach der Frist (Standard 30 Tage) über die öffentlichen Methoden des Kern-Privacy-Providers geleert, sofern keine Freigabe sie braucht; Audit-Log 180 Tage, einstellbar 30 bis 730 | PHPUnit mit Zeitreise | US-E26-004/AK3, US-E26-005/AK4 |

Annahme zu M7 [A]: Der Aufruf der Methoden von `core_ai\privacy\provider` außerhalb von `tool_dataprivacy` ist zulässig und hat keine Seiteneffekte auf andere Komponenten. Spike in Phase 7; parallel Upstream-Vorschlag einer Kern-Löschfrist (Phase 2, ki_audit).

### 6.3 Umgang mit den Kern-Placements

| Kern-Placement | Bewertung | Entscheidung [E] |
|---|---|---|
| `aiplacement_courseassist` (Zusammenfassen, Erklären) | speichert die echte Nutzer-ID Lernender (F8), keine Kennzeichnung im Drawer, Kontingente nur über den eigenen Provider | gesperrt; US-E27-005 über `aiplacement_ltqailearn`. Neubewertung, wenn der Kern Pseudonymisierung oder einen Hook vor der Ausführung bietet. Abweichung zu Phase 2 (dort Bewertung A). |
| `aiplacement_editor` mit `tiny_aiplacement` (Text, Bild) | Bilderzeugung ohne maschinenlesbare Kennzeichnung am Bild; Textgenerierung ohne Herkunftsfeld | gesperrt; Textfunktionen über `tiny_ltqaiassist`. Bilderzeugung nicht angeboten. |

## 7 Rückstandsfreie Deinstallation

```mermaid
flowchart LR
  A[Konsole, KI-Paket entfernen] --> B[Datenzähler und Exportangebot EP-13]
  B -->|Export Audit-Log CSV und JSON| C[Placements und Provider deaktivieren]
  C --> D[Inhalte paketeigener Kern-Einträge leeren, Auswahl über Spalte provider]
  D --> E[Kern-KI-Sperre per Preset wiederherstellen]
  E --> F[Deinstallation über den Kern, zuerst Placements, tiny, Provider, zuletzt local_ltqaicore]
  F --> G[Rückstandsprüfung]
```

- Reihenfolge und Ausführung über die Kern-Deinstallation (Oberfläche oder `admin/cli/uninstall_plugins.php` [F] im Wurzelverzeichnis aller Zweige). Der Kern entfernt Tabellen, Einstellungen, Capabilities, Aufgaben, Dateien und Provider-Instanzen (F9).
- Zeilen in `ai_action_register` und in den Action-Tabellen aus der Nutzung des Pakets sind Kerndaten in Kerntabellen; sie bleiben bei der Deinstallation von Provider und Placements bestehen, und die Spalte `provider` enthält `aiprovider_ltqaigateway` [F] ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 4). Ihr Inhalt wird vorher geleert (Schritt D). Weil die Privacy-API des Kerns nach Person oder Kontext auswählt, nicht nach Provider, leert das Paket die Inhaltsfelder der Action-Tabellen in einer eigenen Bereinigung für Zeilen mit diesem Provider. Die Metadatenzeilen bleiben als Nachweis der Kern-Nutzung und unterliegen den Kernregeln. Diese Abgrenzung muss rechtlich bestätigt werden (OP-5.K04).
- Übernommene Inhalte und das Herkunftsfeld bleiben (ADR-0005, US-E26-009/AK4).
- Rückstandsprüfung: keine Tabelle, kein `config_plugins`-Eintrag, keine Capability, keine Aufgabe, kein Hook-Callback, kein Web Service, keine Nutzerpräferenz und keine Datei mit Präfix `ltqai`; Kern-Placements und Kern-Provider wieder gesperrt; DOM-Vergleich mit Lauf A (Abschnitt 9).

## 8 EU-AI-Act-Einstufung je Funktion (vorläufig)

Rollen [A]: Learnteq ist für die Funktionen des KI-Pakets Anbieter eines KI-Systems (Art. 3 Nr. 3), weil es sie unter eigenem Namen bereitstellt. Kunden sind Betreiber (Art. 3 Nr. 4, Pflichten Art. 26). Pflichten für KI-Modelle mit allgemeinem Verwendungszweck (Art. 53) treffen die Modellanbieter, solange Learnteq Modelle nur unverändert betreibt. Art. 4 (KI-Kompetenz) gilt für beide Seiten. Geltungsbeginn der Pflichten nach Art. 50 und für Hochrisiko-Systeme nach Anhang III ist laut Art. 113 der 2. August 2026; mögliche Verschiebungen durch laufende Gesetzgebung sind juristisch zu prüfen (OP-5.K01).

| Funktion | Story | Einstufung (vorläufig) | Pflichten und Schutzmaßnahmen | Status |
|---|---|---|---|---|
| Governance-Funktionen (Aktivierung, Provider, Audit, Limits, DSFA, Verzicht, Kompetenz) | US-E26-001 bis US-E26-006, US-E26-009 bis US-E26-012 | kein KI-System bzw. minimales Risiko | unterstützen Art. 4, Art. 26 | geplant R2 |
| Kennzeichnung und Freigabe | US-E26-007, US-E26-008 | Schutzmaßnahme | setzt Art. 50 Abs. 2 (maschinenlesbare Kennzeichnung) um; Freigabe sichert Art. 6 Abs. 3 ab | geplant R2 |
| Gliederungsentwurf | US-E27-001 | minimales Risiko | Art. 50 Abs. 2 | geplant R2 |
| Quizfragen-Entwurf | US-E27-002 | minimales Risiko; keine Bewertung von Lernergebnissen, weil Fragen erst nach menschlichem Statuswechsel nutzbar sind | Art. 50 Abs. 2 | geplant R2 |
| Alt-Text-Vorschlag | US-E27-003 | minimales Risiko | Art. 50 Abs. 2; Ausnahme für unterstützende Standardbearbeitung möglich [A] | blockiert durch Kern (F6) |
| Vereinfachen und Leichte Sprache | US-E27-004 | minimales Risiko | Art. 50 Abs. 2 | geplant R3 |
| Zusammenfassung für Lernende | US-E27-005 | minimales Risiko | Art. 50 Abs. 2; Hinweis auf mögliche Fehler | geplant R2 |
| Lernbegleiter | US-E27-006 | begrenztes Risiko | Art. 50 Abs. 1 (Interaktion); keine Steuerung des Lernprozesses, sonst Anhang III Nr. 3 lit. b | geplant R3 |
| Forenzusammenfassung für Lehrende | US-E27-007 | minimales Risiko, keine Bewertung von Personen | Information Betroffener (Art. 13, 14 DSGVO), keine Stimmungsanalyse | geplant R3 |
| Feedback-Entwurf | US-E27-008 | Grenzfall Anhang III Nr. 3 lit. b; vorgesehen als vorbereitende Aufgabe nach Art. 6 Abs. 3 lit. d, ohne Profiling | Dokumentation der Einstufung vor Inverkehrbringen (Art. 6 Abs. 4) und Registrierung (Art. 49 Abs. 2); Art. 50 Abs. 2; nur nach Freigabe des Auftraggebers (R-KI-08) | Freigabe offen (OP-5.K02) |
| Übersetzungsentwurf | US-E27-014 | minimales Risiko | Art. 50 Abs. 2 | geplant R3 |
| Hilfeassistent für Admins | US-E27-015 | begrenztes Risiko | Art. 50 Abs. 1 | geplant R3 |
| Automatische Benotung | US-E27-009 | Hochrisiko Anhang III Nr. 3 lit. b | nicht gebaut | Won't |
| Prüfungsaufsicht | US-E27-010 | Hochrisiko Anhang III Nr. 3 lit. d | nicht gebaut | Won't |
| Emotions- und Aufmerksamkeitserkennung | US-E27-011 | verboten bei biometrischer Grundlage (Art. 5 Abs. 1 lit. f) | nicht gebaut | Won't |
| Zulassung, Einstufung, Lernpfadsteuerung | US-E27-012 | Hochrisiko Anhang III Nr. 3 lit. a bis c | nicht gebaut | Won't |
| Erkennung KI-generierter Abgaben | US-E27-013 | Nähe zu Anhang III Nr. 3 lit. d | nicht gebaut | Won't |
| Kern: Bilderzeugung im Editor | keine | minimales Risiko; Art. 50 Abs. 2 für synthetische Bilder | nicht angeboten (Abschnitt 6.3) | gesperrt |
| Kern: Prognosemodelle der Lernanalytics | US-E10-011 | möglicherweise Anhang III Nr. 3 | ADR-0008 | gesperrt |

Nachweis der Won't-Grenzen: Die Funktionsliste des Pakets ist eine deklarierte Datei je Placement (Action, Eingabefelder, Ausgabeart). Eine CI-Prüfung verbietet Eingabefelder aus Bewertungs-, Quiz-Versuchs-, Einschreibungs- und Abschlusstabellen sowie Ausgaben in Noten-, Punkt- und Bestanden-Felder (US-E27-009/AK1, US-E27-010/AK2, US-E27-012/AK1).

## 9 Testkonzept „ohne KI-Paket keine UI-Reste“

### 9.1 Läufe

```mermaid
flowchart LR
  A[Lauf A, Suite ohne KI-Paket, Preset souverän] --> R1{alle Tests grün und Rückstandsprüfung}
  B1[Lauf B Teil 1, KI-Paket installiert, alle Funktionen aus] --> R2{alle Tests grün und DOM identisch zu A}
  B2[Lauf B Teil 2, Funktionen an] --> R3{KI-Szenarien grün}
  B3[Lauf B Teil 3, Paket deinstalliert] --> R4{alle Tests grün und Rückstandsprüfung wie A}
  B1 --> B2 --> B3
```

Beide Läufe laufen über die volle Versionsmatrix nach ADR-0012 (US-E29-008/AK1). Lauf A ist ab MVP Pflicht und blockierend (US-E19-014, US-E28-011); Lauf B ab R2.

### 9.2 Prüfungen

| Nr. | Prüfung | Lauf | Methode | Stories |
|---|---|---|---|---|
| T1 | Keine Referenz auf `ltqai` und `core_ai` in Theme und Suite | A | statischer Scan in der CI (ADR-0011) | US-E29-008/AK2 |
| T2 | Kern-Provider und -Placements deaktiviert, keine Provider-Instanz, Aktivierung durch erzwungene Konfiguration verhindert | A | PHPUnit gegen `plugininfo\aiplacement::get_enabled_plugins()`, `plugininfo\aiprovider::get_enabled_plugins()`, Tabelle `ai_providers` | US-E19-014/AK1, AK2 |
| T3 | DOM-Scan auf allen Kernseiten KS-01 bis KS-30 und den Plugin-Seiten nach US-E18-010 | A, B1, B3 | Behat-Schritt mit Selektorliste: `#ai-drawer`, `.ai-drawer`, Template `aiplacement_courseassist/sparkles_icon` [F], Klassen `ltqai-`, Attribute `data-ltq-region` ohne Inhalt, Schaltflächen und Menüeinträge mit Sprachstrings aus `core_ai`, `aiplacement_*`, `tiny_aiplacement`, Komponenten `ltqai` | US-E26-001/AK3, US-E26-009/AK1 |
| T4 | Keine leeren Container und Abstände | A, B1 | normalisierter DOM-Vergleich je Kernseite gegen Referenz aus Lauf A, Abweichung bricht den Build | US-E28-001/AK2, US-E28-009/AK2 |
| T5 | Keine KI-Richtlinienbestätigung und kein KI-Abschnitt in Kurs- und Aktivitätsformularen | A, B1 | Behat auf Kurs- und Aktivitätseinstellungen (F3) | US-E19-014/AK3 |
| T6 | Kein KI-Eintrag im Admin-Baum für Mandanten-Admins | A, B3 | Behat auf Website-Administration, EP-15 | US-E26-009/AK1 |
| T7 | Kein Netzverkehr zu Modell-Endpunkten | A, B1 | Egress-Protokoll des Test-Proxys, erwartet 0 Anfragen | US-E26-001/AK2 |
| T8 | Rückstandsprüfung Datenbank und Dateien | B3 | Skript prüft Tabellen, `config_plugins`, `capabilities`, `task_scheduled`, `task_adhoc`, `external_functions`, `user_preferences`, `files` auf Präfix `ltqai`; Kern-KI-Sperre aktiv | US-E26-009/AK2, US-E29-010 |
| T9 | Inhalte und Herkunftsfeld bleiben nach Deinstallation | B3 | Behat mit freigegebenem Entwurf vor der Deinstallation | US-E26-009/AK4 |
| T10 | Registrierungspunkte mit Test-Plugin ohne KI | A | `local_ltqexample` an EP-01, EP-03, EP-11, EP-12, EP-13 | US-E28-008, US-E28-011 |
| T11 | Barrierefreiheit der KI-Oberflächen | B2 | axe-core 0 Verstöße serious und critical, Tastaturpfade | US-E27-014/AK4, US-E27-015/AK4 |
| T12 | Won't-Grenzen | B2 | Prüfung der deklarierten Funktionslisten (Abschnitt 8) | US-E27-009 bis US-E27-013 |

## 10 DSFA-Vorlage und Verarbeitungsverzeichnis

Der Generator in `local_ltqaicore` erzeugt je Mandant ein bearbeitbares Dokument (ODT und DOCX, US-E26-010/AK1). Automatisch befüllt [E] wird alles, was die Instanz kennt; der Rest sind Leitfragen.

| Abschnitt | Inhalt | Quelle der Befüllung |
|---|---|---|
| 1 Deckblatt und Versionsstand | Mandant, Verantwortlicher, DSB, Erstellungsdatum, Stand der aktiven Funktionen | Instanz, Zeitstempel der letzten Aktivierung (US-E26-010/AK2) |
| 2 Systematische Beschreibung (Art. 35 Abs. 7 lit. a DSGVO) | je aktiver Funktion: Zweck, Nutzergruppen, Datenkategorien, Felder der Positivliste (M1), Empfänger, Provider, Modell, Verarbeitungsort, Speicherfristen | Funktionsdeklaration, Provider-Register, Fristen |
| 3 Rechtsgrundlage | Auswahl je Zielgruppe (öffentliche Stelle, Hochschule, Schule, Unternehmen) mit Leitfragen | manuell |
| 4 Notwendigkeit und Verhältnismäßigkeit (lit. b) | Freiwilligkeit, Verzicht (US-E26-011), Alternativen ohne KI, Minimierung M1 bis M7 | teilweise automatisch |
| 5 Risiken für Rechte und Freiheiten (lit. c) | Fehlinformation, Diskriminierung, Profiling, Leistungs- und Verhaltenskontrolle, Drittlandübermittlung, Offenlegung im Prompt | Risikokatalog mit Bewertungsfeldern |
| 6 Abhilfemaßnahmen (lit. d) | TOM des Hostings, Pseudonymisierung, Freigabe, Kennzeichnung, Audit, Fristen, Rechtekonzept | automatisch aus Konfiguration |
| 7 EU AI Act | Einstufung je Funktion (Abschnitt 8), Transparenzhinweise, Art.-26-Pflichten des Betreibers, KI-Kompetenz | Tabelle aus der Funktionsdeklaration |
| 8 Mitbestimmung | Hinweis auf § 87 Abs. 1 Nr. 6 BetrVG bzw. Personalvertretungsrecht, Verweis auf Mitbestimmungspaket (ADR-0007) | Textbaustein |
| 9 Betroffeneninformation | Textbausteine für Datenschutzerklärung und Hinweise in Forum und Aufgabe (US-E27-007/AK3, US-E27-008/AK5) | Textbausteine je Funktion |
| 10 Ergebnis und Freigabe | Restrisiko, Konsultation der Aufsichtsbehörde ja oder nein, Unterschriften, Wiedervorlage | manuell; Bestätigung schaltet Glied 6 frei |
| Anhang VVT (Art. 30) | ein Baustein je Funktion; bei Kern-Providern mit Angabe des übertragenen Pseudonymwerts (F10, OP-5.FP02) | automatisch |

Annahmen [A]: Erzeugung über eine Bibliothek mit GPL-kompatibler Lizenz (Kandidat PHPWord; Lizenz in Phase 7 prüfen) oder über ein mitgeliefertes ODT-Template mit Platzhaltern. Die Texte prüft eine Juristin vor R2 (OP-5.K03). Eine Grundrechte-Folgenabschätzung nach Art. 27 EU AI Act ist nur bei Hochrisiko-Systemen nötig und deshalb nicht Teil der Vorlage.

## 11 Lizenzen

- Alle Komponenten des Pakets: GPL-3.0-or-later, REUSE, SBOM wie die Suite (R-OS-01, R-OS-05).
- Modelle werden nicht mit den Plugins ausgeliefert, sondern im Hosting betrieben. Bevorzugt werden Modelle mit OSI-kompatibler Lizenz (z. B. Apache-2.0); Modelle mit Nutzungsbeschränkungen nur nach Lizenzprüfung [E]. Der Kern-Provider ollama ist mit dem Modell „Llama 3.3“ vorbelegt [F] (`public/ai/provider/ollama/classes/aimodel/llama33.php`); dessen Lizenz ist eine eigene Community-Lizenz [A] und wird vor Einsatz geprüft (OP-5.K06).
- Inferenz-Server (z. B. vLLM, Ollama) laufen als eigene Dienste in der SaaS-Schicht; Lizenzangaben im SBOM der Plattform [A].
- Rechte an erzeugten Inhalten liegen beim Kunden; der AV-Vertrag schließt Training mit Kundendaten aus (US-E26-004/AK2).

## 12 Aufwände außerhalb des Phase-2-Backlogs

Schätzungen in Personentagen ohne QA-Aufschlag, wie in Phase 2.

| Baustein | Release | PT | Stories |
|---|---|---|---|
| EP-01 Ausgaberegionen mit Fehlerisolation und Vertragstest | MVP | 5 bis 8 | US-E28-001 |
| EP-05 Ereignis-Katalog: Generator, Signaturdatei, CI-Vertragstest | MVP | 6 bis 9 | US-E28-002 |
| EP-06, EP-07, EP-09 Inhalts-API mit Feldprofilen, Protokoll, Kompetenzkennungen | MVP | 14 bis 20 | US-E28-003, US-E28-004, US-E28-006 |
| EP-08 Metadaten und Herkunft: Datenmodell, Backup und Restore, Report-Builder-Entität, neutrale Anzeige, Werteliste | MVP | 14 bis 22 | US-E28-005 |
| EP-11, EP-12 Registrierung von Berichtsquellen und Aufbewahrungskategorien in der Audit-Zentrale | MVP | 5 bis 8 | US-E28-008 |
| EP-14 Erweiterungsübersicht, EP-15 ausblendbare Verwaltungsbereiche | MVP | 4 bis 7 | US-E28-010 |
| Entwicklerdoku, Beispiel-Plugin `local_ltqexample`, Vertragstest-Rahmen | MVP | 8 bis 12 | US-E28-011 |
| Lauf A der Doppel-CI: DOM-Referenz, Selektorliste, Egress-Prüfung | MVP | 3 bis 5 | US-E19-014, US-E29-008 |
| **Summe neutrale Erweiterungspunkte** | MVP | **59 bis 91** | |
| `aiprovider_ltqaigateway` | R2 | 10 bis 15 | US-E26-003, US-E26-006 |
| Lernhilfe Zusammenfassung über eigenes Placement | R2 | 6 bis 9 | US-E27-005 |
| Lauf B der Doppel-CI mit Deinstallation und Rückstandsprüfung | R2 | 8 bis 12 | US-E29-008, US-E26-009 |
| Vereinfachen und Leichte Sprache | R3 | 5 bis 8 | US-E27-004 |
| Übersetzungsentwurf mit Sprachfassung | R3 | 10 bis 15 | US-E27-014 |
| Lernbegleiter mit Abruf freigegebener Kursinhalte und Quellenangabe | R3 | 20 bis 30 | US-E27-006 |
| Forenzusammenfassung mit Namensersetzung | R3 | 8 bis 12 | US-E27-007 |
| Feedback-Entwurf (nur nach Freigabe des Auftraggebers) | R3 | 12 bis 18 | US-E27-008 |
| Hilfeassistent für Admins mit Dokumentationsindex | R3 | 12 bis 18 | US-E27-015 |
| Mehraufwand Freischaltkette und Pseudonym-Dienstkonto gegenüber ki_basis und ki_audit | R2 | 5 bis 8 | US-E26-002, US-E26-005 |
| **Summe KI-Paket** | R2, R3 | **96 bis 145** | |
| Juristische Prüfung DSFA-Texte und Kennzeichnungswortlaut | vor R2 | 3 bis 5 | US-E26-010, US-E26-007 |
| Einstufungsdokumentation Art. 6 Abs. 4 und Registrierung Art. 49 Abs. 2 | vor R3 | 2 bis 4 | US-E27-008 |
| Upstream-Vorschläge: Action mit Bildeingabe, Hook vor `process_action()`, Löschfrist, Pseudonymisierung | laufend | 3 bis 5 | US-E27-003, US-E26-006, US-E26-004 |
| **Summe Compliance und Upstream** | | **8 bis 14** | |

Hinweis: Die Zeilen zu Lauf A und Lauf B decken nur die KI-spezifischen Prüfungen ab; die CI-Matrix selbst ist Teil von US-E29-012. Der Backlog-Eintrag ki_alttext (15 PT) ruht, bis der Kern eine Action mit Bildeingabe hat.

## 13 Annahmen

| Nr. | Annahme | Prüfung |
|---|---|---|
| A1 | `$ADMIN->prune()` aus `settings.php` eines local-Plugins entfernt die Kategorien `ai` und `aireports` zuverlässig auf 5.0 bis 5.3 | Spike, Behat |
| A2 | Aufruf von Methoden des Kern-Privacy-Providers `core_ai` außerhalb von `tool_dataprivacy` ist zulässig | Spike, Rückfrage im Moodle-Forum |
| A3 | Ein technisches Dienstkonto als `userid` von Actions verletzt keine Kernannahme (Ratenlimit je Nutzer wird im eigenen Provider ersetzt) | Spike |
| A4 | `after_ai_provider_form_hook` erlaubt Zusatzfelder in fremden Provider-Formularen, deren Werte über einen eigenen Speicher gesichert werden | Spike |
| A5 | Rollenverteilung Anbieter und Betreiber nach Abschnitt 8 | juristische Prüfung |
| A6 | IPTC-Vokabular für die Herkunft | Abgleich in Phase 7 |

## 14 Offene Punkte

| ID | Punkt | Art | Verantwortlich |
|---|---|---|---|
| OP-5.K01 | Einstufungen nach EU AI Act, Rollen Anbieter und Betreiber, Geltungsbeginn | Recht | Compliance, extern |
| OP-5.K02 | Feedback-Entwurf (US-E27-008): Freigabe des Auftraggebers nach R-KI-08, sonst Won't | **Entscheidung Auftraggeber** | Auftraggeber |
| OP-5.K03 | DSFA-Vorlage und Betroffeneninformation juristisch prüfen | Recht | Compliance |
| OP-5.K04 | Verbleib der Metadatenzeilen in `ai_action_register` nach Deinstallation (Abschnitt 7); technisch geprüft (2026-11-23): Zeilen bleiben, Spalte `provider` trägt den Komponentennamen ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 4); rechtliche Bewertung offen | Recht, Datenschutz | DSB-Beratung |
| OP-5.K05 | Wortlaut der Kennzeichnung: „Maschinell erstellt“ als neutraler Kernwert statt „Mit KI erstellt“ (US-E26-007/AK1); offen bis Rechtsprüfung, Prüfpunkt RP-65 im Rechtsbriefing OP-1.04 | Recht, Story-Anpassung | Produktleitung |
| OP-5.K06 | Modellauswahl und Modelllizenzen für die Learnteq-Cloud; GPU-Kapazität | Lizenz, Betrieb | Lizenz, DevOps |
| OP-5.K07 | erledigt: Abweichung von Phase 2, US-E27-005 über eigenes Placement `aiplacement_ltqailearn` statt `aiplacement_courseassist`; Story-Hinweis angepasst | Story-Anpassung | Produktleitung |
| OP-5.K08 | erledigt bis auf Upstream-Vorschlag: US-E27-003 blockiert bis Kern-Action mit Bildeingabe, Story auf R3 verschoben; Upstream-Vorschlag einreichen | Upstream, Story-Anpassung | Moodle-Architekt |
| OP-5.K09 | erledigt: `local_ltqcontent` (mit Metadaten und Herkunftsfeld, ehemals Arbeitsname `local_ltqmeta`) und `local_ltqaudit` sind im Namensregister der Gesamtarchitektur bestätigt | Architektur | Chefarchitektur |
