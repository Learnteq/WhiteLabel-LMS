# OP-1.05: KI-Subsystem und Lernanalytics im Moodle-Kern 5.0 bis 5.3

Stand: 2026-11-14 · Status: verifiziert am Quellcode, Laufzeittest offen · Bezug: ADR-0006, ADR-0008, R-KI-01, R-KI-02, R-KI-06, R-KI-07, R-KI-08, R-CC-01

## Methode und Quellenlage
- Primärquelle ist der Quellcode von Moodle im öffentlichen Repository github.com/moodle/moodle, Zweige MOODLE_500_STABLE (5.0.12), MOODLE_501_STABLE (5.1.9), MOODLE_502_STABLE (5.2.5) und MOODLE_503_STABLE (5.3.1), jeweils Build 20261112, abgerufen am 2026-11-14.
- Ab 5.1 liegt der Webroot im Unterverzeichnis `public/`. Pfade in 5.0 beginnen ohne dieses Präfix (z. B. `ai/...` statt `public/ai/...`).
- Release Notes, Nutzerdokumentation und Tracker von Moodle waren aus der Arbeitsumgebung nicht erreichbar. Die Aussagen stützen sich daher auf Code, `version.php`, `db/access.php`, Einstellungsdateien, `lib/plugins.json` und die mitgelieferten `UPGRADING.md`. Verhalten der Oberfläche ist daraus abgeleitet und im Laufzeittest zu bestätigen (siehe Offene Fragen).

## Ergebnis
1. **KI-Subsystem:** In allen vier Zweigen gibt es die Placements `aiplacement_courseassist` und `aiplacement_editor` (mit der Editor-Brücke `tiny_aiplacement`) sowie vier Actions: Text erzeugen, Bild erzeugen, Text zusammenfassen, Text erklären. Die Zahl der Provider wächst je Version: 5.0 drei (Azure AI, Ollama, OpenAI), 5.1 vier (plus DeepSeek), 5.2 sechs (plus AWS Bedrock, Gemini), 5.3 sieben (plus Anthropic).
2. **Ab Werk:** Eine Neuinstallation legt keine Provider-Instanz an. Placements gelten nur als aktiv, wenn `aiplacement_<name>/enabled` den Wert 1 hat; ohne Eintrag sind sie aus. Kern-KI ist damit ab Werk wirkungslos, kann aber von jeder Person mit `moodle/site:config` eingeschaltet werden.
3. **Sperre per config.php:** Placements und ihre Actions lassen sich über `$CFG->forced_plugin_settings` sperren, weil `get_config()` erzwungene Werte vor der Datenbank liefert. Provider-Instanzen liegen dagegen in der Tabelle `ai_providers` und sind **nicht** per config.php sperrbar. Die Sperre in ADR-0006 hält daher nur über die Placements. Die Provider-Seite braucht eine zusätzliche Betriebsprüfung.
4. **Neu in 5.1:** KI-Werkzeuge lassen sich je Kurs (`course.enableaitools`) und je Aktivität (`course_modules.enableaitools`, `enabledaiactions`) abschalten. Ohne Eintrag (NULL) gelten sie als erlaubt. **Neu in 5.3:** Kursbezogener KI-Nutzungsbericht `report_aiusage` mit Einsicht für Lehrende in die Nutzung einzelner Lernender; das berührt ADR-0007.
5. **Lernanalytics:** Alle vier Zweige liefern dieselben fünf Kernmodelle (`lib/db/analytics.php` ist identisch). Das Prognosemodell „Studierende mit Abbruchrisiko“ (`course_dropout`) wird ohne Zeitaufteilung und deaktiviert angelegt. Vier regelbasierte Modelle sind aktiviert, aber die Analytics sind global ab Werk aus (`enableanalytics` = 0). Seit 5.0 gibt es nur noch das Backend `mlbackend_python`; `mlbackend_php` ist entfernt.

## (a) KI-Subsystem je Zweig

| Merkmal | 5.0 | 5.1 | 5.2 | 5.3 |
|---|---|---|---|---|
| Provider (`aiprovider_*`) | azureai, ollama, openai | + deepseek | + awsbedrock, gemini | + anthropic |
| Placements (`aiplacement_*`) | courseassist, editor | gleich | gleich | gleich |
| Actions (`core_ai\aiactions\*`) | explain_text, generate_image, generate_text, summarise_text | gleich | gleich | gleich |
| KI je Kurs und Aktivität abschaltbar | nein | ja | ja | ja |
| Fehlerbehandlung `core_ai\error\*` | nein | ja | ja | ja |
| Kursbezogener Nutzungsbericht `report_aiusage` | nein | nein | nein | ja |
| Token-Zählung im Aktionsregister | in Kindtabellen | gleich | gleich | in `ai_action_register` mit `courseid` |

Zum Vergleich: 4.5 enthält die Provider openai und azureai sowie dieselben zwei Placements (github.com/moodle/moodle, Zweig MOODLE_405_STABLE, Pfad lib/plugins.json).

**Capabilities (alle Zweige gleich):**

| Capability | Kontext | Archetypen mit Erlaubnis |
|---|---|---|
| `aiplacement/courseassist:summarise_text` | Kurs | manager, editingteacher, teacher, student |
| `aiplacement/courseassist:explain_text` | Kurs | manager, editingteacher, teacher, student |
| `aiplacement/editor:generate_text` | Kurs | manager, editingteacher, teacher, student |
| `aiplacement/editor:generate_image` | Kurs | manager, editingteacher, teacher, student |
| `moodle/ai:acceptpolicy`, `moodle/ai:fetchpolicy`, `moodle/ai:fetchanyuserpolicystatus` | System | user |
| `moodle/ai:viewaipolicyacceptancereport`, `moodle/ai:viewaiusagereport` | System | manager |
| `report/aiusage:view` (nur 5.3) | Kurs | teacher, editingteacher, manager |
| `report/aiusage:viewown` (nur 5.3) | Kurs | student |

**Policy-Zustimmung:** Nutzende bestätigen eine KI-Nutzungsrichtlinie einmalig. Die Zustimmung landet in der Tabelle `ai_policy_register` und im Cache `core/ai_policy`. Ein Bericht zur Zustimmung (`ai/policy_acceptance_report.php`) und ein Nutzungsbericht (`ai/usage_report.php`) stehen in der Berichtskategorie „KI-Berichte“.

**Schalter und ihre Sperrbarkeit:**

| Schalter | Speicherort | Default ab Werk | Per config.php sperrbar |
|---|---|---|---|
| Placement aktiv (`aiplacement_courseassist/enabled`, `aiplacement_editor/enabled`) | config_plugins | kein Eintrag, gilt als aus | ja, `forced_plugin_settings` |
| Action im Placement (`aiplacement_editor/generate_text` usw.) | config_plugins | kein Eintrag, gilt als an | ja, `forced_plugin_settings` |
| Provider-Instanz aktiv | Tabelle `ai_providers`, Feld `enabled` | keine Instanz vorhanden | nein |
| Action je Provider-Instanz | `ai_providers.actionconfig` (JSON) | je Instanz | nein |
| Provider-Plugin `aiprovider_<name>/disabled` | config_plugins | kein Eintrag | technisch ja, aber ohne Wirkung auf den Aufruf (Manager prüft nur Instanzen) |
| KI je Kurs `course.enableaitools` (ab 5.1) | Tabelle `course` | NULL, gilt als an | nein |
| KI je Aktivität `course_modules.enableaitools`, `enabledaiactions` (ab 5.1) | Tabelle `course_modules` | NULL | nein |
| Rechte der Placements | Rollendefinitionen | siehe Capabilities | nein, aber per Admin-Preset und Rollenimport setzbar |

**Wirkungskette:** Eine Action läuft nur, wenn (1) das Placement aktiv ist, (2) die Action im Placement nicht abgeschaltet ist, (3) die Person die Placement-Capability im Kontext hat, (4) ab 5.1 Kurs und Aktivität KI nicht abgeschaltet haben und (5) mindestens eine aktive, konfigurierte Provider-Instanz die Action anbietet. Die Webservices des Editor-Placements prüfen (1) bis (3) vor dem Aufruf (`utils::is_html_editor_placement_action_available`). Wird (1) erzwungen auf 0 gesetzt, ist jede Kern-KI-Action unerreichbar, auch wenn ein Admin eine Provider-Instanz anlegt.

## (b) Lernanalytics je Zweig

| Modell (Target) | Typ | Zeitaufteilung ab Werk | Aktiviert ab Werk |
|---|---|---|---|
| `core_course\analytics\target\course_dropout` („Studierende mit Abbruchrisiko“) | Prognose, trainiert (Machine Learning) | keine | nein |
| `core_course\analytics\target\no_teaching` | regelbasiert (`based_on_assumptions`) | single_range | ja |
| `core_user\analytics\target\upcoming_activities_due` | regelbasiert | upcoming_week | ja |
| `core_course\analytics\target\no_access_since_course_start` | regelbasiert | one_month_after_start | ja |
| `core_course\analytics\target\no_recent_accesses` | regelbasiert | past_month | ja |

Weitere Targets (`course_completion`, `course_competencies`, `course_gradetopass`, `course_enrolments`) sind als Klassen vorhanden, aber nicht als Modell vorinstalliert. Die Modelle werden bei jeder Installation und jedem Upgrade über `upgrade_component_updated()` angelegt oder aktualisiert, unabhängig davon, ob Analytics aktiv ist.

**Abschaltwege:**

| Schalter | Default | Wirkung | Per config.php sperrbar |
|---|---|---|---|
| `enableanalytics` (Erweiterte Funktionen) | 0 | Train- und Predict-Tasks brechen sofort ab, Einstellungsseiten der Analytics erscheinen nicht | ja, `$CFG->enableanalytics = 0;` |
| `analytics/onlycli` | 1 | Training und Vorhersage nur über CLI, nicht aus der Oberfläche | ja, `forced_plugin_settings['analytics']` |
| Scheduled Tasks `\tool_analytics\task\train_models`, `\tool_analytics\task\predict_models` | aktiv, stündlich zufällige Stunde | Ausführung | ja, `$CFG->scheduled_tasks` mit `disabled` = 1 |
| Modell-Flag `analytics_models.enabled` | siehe Tabelle oben | einzelnes Modell | nein (Datenbank, CLI `admin/tool/analytics/cli/enable_model.php` nur zum Einschalten) |
| Admin-Presets „Starter“ und „Full“ des Kerns | setzen beide `enableanalytics` = 0 | | |

Hinweis: `core_analytics\manager::is_analytics_enabled()` liefert `true`, wenn `$CFG->enableanalytics` gar nicht gesetzt ist. Der Default 0 greift nur, weil die Installation die Admin-Defaults schreibt. Das Erzwingen in config.php schließt diese Lücke.

## Belegtabelle

Alle Pfade: github.com/moodle/moodle, abgerufen 2026-11-14. „5.1 bis 5.3“ bedeutet Pfad mit Präfix `public/`.

| Aussage | Zweig | Pfad |
|---|---|---|
| Versionsstände 5.0.12, 5.1.9, 5.2.5, 5.3.1 | 500 bis 503 | version.php (5.0), public/version.php (5.1 bis 5.3) |
| Provider- und Placement-Liste je Version | 500 bis 503 | lib/plugins.json, Schlüssel `aiprovider`, `aiplacement` |
| Ordner der Provider | 503 | public/ai/provider/{anthropic,awsbedrock,azureai,deepseek,gemini,ollama,openai}/version.php |
| Ordner der Provider | 500 | ai/provider/{azureai,ollama,openai}/version.php |
| Vier Actions | 500 bis 503 | ai/classes/aiactions/{explain_text,generate_image,generate_text,summarise_text}.php |
| Placement aktiv nur bei `enabled` = 1 | 503 | public/lib/classes/plugininfo/aiplacement.php, `is_plugin_enabled()` |
| Manager nutzt nur aktive Placements | 501 bis 503 | public/ai/classes/manager.php, `get_enabled_placements()` |
| Placement-Action ohne Eintrag gilt als aktiv | 503 | public/ai/classes/manager.php, `is_action_enabled()` |
| Provider-Aufruf nur über aktive, konfigurierte Instanzen | 503 | public/ai/classes/manager.php, `get_providers_for_actions()`, `process_action()` |
| Provider-Plugin-Flag `disabled` nur in Plugin-Übersicht | 503 | public/lib/classes/plugininfo/aiprovider.php, `get_enabled_plugins()` |
| Provider-Instanzen in Tabelle `ai_providers` | 503 | public/lib/db/install.xml |
| Keine Provider-Instanz bei Neuinstallation, Anlage nur beim Upgrade aus 4.5-Konfiguration | 503 | public/lib/db/upgrade.php, public/lib/db/upgradelib.php `upgrade_convert_ai_providers_to_instances()` |
| Anlage neuer Instanzen bietet alle installierten Provider an | 503 | public/ai/configure.php |
| `get_config()` liefert erzwungene Plugin-Werte | 503 | public/lib/moodlelib.php, `get_config()` |
| Forced Settings für Kern und Plugins | 503 | config-dist.php, Abschnitt 8 „FORCED SETTINGS“ |
| Admin-Seiten Provider, Placements, KI-Berichte | 500 bis 503 | admin/settings/ai.php |
| Placement-Capabilities | 500 bis 503 | ai/placement/courseassist/db/access.php, ai/placement/editor/db/access.php |
| Capabilities `moodle/ai:*` | 500 bis 503 | lib/db/access.php |
| Policy-Zustimmung | 500 bis 503 | ai/classes/manager.php `user_policy_accepted()`, ai/classes/external/set_policy_status.php |
| Berichte zu Zustimmung und Nutzung | 500 bis 503 | ai/policy_acceptance_report.php, ai/usage_report.php |
| KI je Kurs und Aktivität | 501 bis 503 | public/ai/classes/manager.php `is_ai_tools_enabled_in_course()`, `get_enabled_actions_in_course_module()`; public/course/edit_form.php |
| Felder `enableaitools`, `enabledaiactions` | 503 | public/lib/db/install.xml |
| Änderungen 5.0, 5.1, 5.3 im KI-Subsystem | 503 | public/ai/UPGRADING.md |
| Kursbezogener Nutzungsbericht und Rechte | 503 | public/report/aiusage/db/access.php, public/report/aiusage/version.php |
| Editor-Webservice prüft Placement und Recht | 503 | public/ai/placement/editor/classes/utils.php, public/ai/placement/editor/classes/external/generate_text.php |
| Fünf Kernmodelle, identisch 5.0 bis 5.3 | 500 bis 503 | lib/db/analytics.php |
| Modell wird nur mit `enabled` aktiviert | 503 | public/analytics/classes/manager.php `create_declared_model()` |
| Modelle werden bei Installation und Upgrade angelegt | 503 | public/lib/upgradelib.php `upgrade_component_updated()` |
| `enableanalytics` Default 0 | 500, 503 | admin/settings/subsystems.php |
| `is_analytics_enabled()` liefert true ohne Wert | 503 | public/analytics/classes/manager.php |
| `analytics/onlycli` Default 1 | 500, 503 | admin/settings/analytics.php |
| Tasks prüfen `enableanalytics` | 503 | public/admin/tool/analytics/classes/task/train_models.php, predict_models.php |
| Task-Definitionen | 500, 503 | admin/tool/analytics/db/tasks.php |
| Admin-Presets setzen `enableanalytics` = 0 | 503 | public/admin/presets/classes/helper.php `create_default_presets()` |
| Nur noch `mlbackend_python`, Entfernen von `mlbackend_php` | 500 bis 503 | lib/mlbackend/python/version.php; public/lib/db/upgrade.php (Schritt 2025030600.06) |
| Override von Scheduled Tasks per config.php | 503 | config-dist.php, `$CFG->scheduled_tasks` |

## Folgen für ADR-0006
- Annahme bestätigt: Der Kern bringt in 5.0 bis 5.3 ein KI-Subsystem mit Providern und Placements mit. Die Zahl der Provider steigt mit jeder Version. Das Preset muss deshalb neue Provider nicht einzeln kennen, solange die Sperre über die Placements läuft.
- Präzisierung: Gesperrt werden die **Placements** und ihre Actions per config.php. Provider-Instanzen sind nicht per config.php sperrbar. Ohne aktives Placement erzeugen sie aber keinen Aufruf aus dem Kern.
- Zusatzmaßnahme: Eine Betriebsprüfung meldet jede Instanz mit `ai_providers.enabled` = 1 in Instanzen ohne KI-Paket. Das ist eine Prüfung im Monitoring, kein Core-Hack.
- Neue Pflicht ab 5.3: `report_aiusage` gibt Lehrenden Einblick in die KI-Nutzung einzelner Lernender. Mit gebuchtem KI-Paket ist das nach ADR-0007 freizugeben oder `report/aiusage:view` per Rollenpreset zu entziehen.
- Testlauf „ohne KI“ (Konsequenz in ADR-0006) prüft zusätzlich: kein KI-Abschnitt im Kursformular, keine KI-Schaltflächen im TinyMCE, Webservice `aiplacement_editor_generate_text` liefert Fehler.

## Folgen für ADR-0008
- Annahme bestätigt: Der Kern liefert das Prognosemodell „Studierende mit Abbruchrisiko“ (`course_dropout`). Es ist ab Werk deaktiviert und ohne Zeitaufteilung. Training braucht `mlbackend_python` mit eigenem Python-Dienst.
- Vier regelbasierte Modelle sind ab Werk aktiviert, laufen aber nicht, solange `enableanalytics` = 0 ist. Zwei davon (`no_recent_accesses`, `no_access_since_course_start`) erzeugen personenbezogene Hinweise zu Lernenden an Lehrende. Sie sind keine Prognose, fallen aber unter ADR-0007.
- Dauerhaft aus: `enableanalytics` = 0 erzwingen, `onlycli` = 1 erzwingen, beide Tasks deaktivieren. Damit wirkt die Sperre auch, wenn ein Upgrade Modelle neu anlegt.

## Konfigurationswerte für das Default-Preset

Für config.php jeder SaaS-Instanz ohne KI-Paket:

```php
// ADR-0006: Kern-KI gesperrt.
$CFG->forced_plugin_settings['aiplacement_courseassist'] = [
    'enabled' => 0,
    'summarise_text' => 0,
    'explain_text' => 0,
];
$CFG->forced_plugin_settings['aiplacement_editor'] = [
    'enabled' => 0,
    'generate_text' => 0,
    'generate_image' => 0,
];

// ADR-0008: Lernanalytics dauerhaft aus.
$CFG->enableanalytics = 0;
$CFG->forced_plugin_settings['analytics'] = ['onlycli' => 1];
$CFG->scheduled_tasks = [
    '\tool_analytics\task\train_models' => ['disabled' => 1],
    '\tool_analytics\task\predict_models' => ['disabled' => 1],
];
```

Hinweise:
- Wenn config.php bereits `$CFG->forced_plugin_settings` oder `$CFG->scheduled_tasks` setzt, sind die Einträge zusammenzuführen, nicht zu überschreiben.
- Das KI-Paket entfernt nur die beiden `aiplacement_*`-Blöcke (oder setzt `enabled` = 1 gezielt je Placement) und legt Provider-Instanzen über die offizielle Oberfläche an.
- Betriebsprüfung ohne KI-Paket: Anzahl Datensätze in `ai_providers` mit `enabled` = 1 muss 0 sein; Anzahl in `analytics_models` mit `trained` = 1 muss 0 sein.
- Self-Hosting: Dieselben Werte stehen als Vorlage in der Installationsanleitung, sind dort aber Default, keine Zwangsmaßnahme (ADR-0006, Konsequenzen).

## Offene Fragen
1. Zeigt die Placement-Verwaltung bei erzwungenem `enabled` = 0 den Schalter als gesperrt an, oder ändert ein Klick nur den Datenbankwert ohne Wirkung? Laufzeittest auf 5.0 und 5.3 nötig.
2. Bietet der Kern einen Weg, das Anlegen von Provider-Instanzen ohne Codeänderung zu unterbinden (etwa über eine Capability statt `moodle/site:config`)? Im Code ist keiner erkennbar. Falls Kunden-Admins keine Site-Admins sind, entfällt das Risiko.
3. Release Notes 5.0 bis 5.3 bleiben ungelesen, weil die Moodle-Seiten nicht erreichbar sind. Die Aussagen stützen sich auf Code und `UPGRADING.md`. Für 5.2 enthält `public/ai/UPGRADING.md` keinen Abschnitt; die neuen Provider sind nur über `lib/plugins.json` belegt.
4. Weitere KI-Nutzungen außerhalb von `ai/` (etwa in Aktivitätsmodulen) wurden nur über die Plugin-Liste geprüft, nicht per Volltextsuche im ganzen Kern.
