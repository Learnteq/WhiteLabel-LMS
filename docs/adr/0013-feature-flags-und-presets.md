# ADR-0013: Feature-Flag- und Preset-Mechanismus der Suite

- Status: angenommen · Datum: 2026-11-14 · Stories: US-E14-004, US-E14-005, US-E14-006, US-E14-007, US-E14-008, US-E14-010, US-E14-011, US-E14-012, US-E19-014, US-E19-015, US-E19-016, US-E20-004, US-E22-001, US-E22-004 · Anforderungen: R-CC-02, R-FX-03, R-PROD-04, R-PROD-07, R-KI-02, R-OS-04 · Grundlage: [Gesamtarchitektur](../phase-5/01-gesamtarchitektur.md) Abschnitt 7, ADR-0006, ADR-0007, ADR-0008, ADR-0011
- Kontext:
  - Jede Funktion muss pro Instanz und, wo sinnvoll, pro Kategorie und Kurs schaltbar sein, ohne Datenverlust und ohne Fehler (R-CC-02). Konfigurationen sollen als JSON exportiert, importiert und per CLI ausgerollt werden (R-FX-03).
  - Fakten aus dem Kern (github.com/moodle/moodle, Zweig MOODLE_503_STABLE):
    - `local`-Plugins lassen sich nicht deaktivieren (public/lib/classes/plugininfo/base.php, `plugintype_supports_disabling()` liefert `false`). Ihre geplanten Tasks laufen deshalb immer: `task_base::is_component_enabled()` fragt `is_enabled()` des Plugins ab (public/lib/classes/task/task_base.php).
    - Der Hook-Manager ruft registrierte Callbacks ohne Prüfung auf, ob das Plugin aktiv ist, und ohne Ausnahmebehandlung (`dispatch()`, public/lib/classes/hook/manager.php). Einzelne Callbacks lassen sich nur über `$CFG->hooks_callback_overrides` in `config.php` abschalten.
    - Report-Builder-Datenquellen melden ihre Verfügbarkeit über die statische Methode `is_available()` (public/reportbuilder/classes/local/report/base.php).
    - `tool_admin_presets` exportiert und importiert XML und hat kein CLI-Skript (public/admin/tool/admin_presets/classes/local/action/export.php, kein Verzeichnis `cli/`).
    - `$CFG->forced_plugin_settings` erzwingt Plugin-Einstellungen aus `config.php` (config-dist.php). `add_to_config_log()` schreibt in das Konfigurationsprotokoll (public/lib/datalib.php).
  - Kontextpfade (`context::get_parent_context_ids()`, public/lib/classes/context.php) erlauben die Vererbung System, Kategorie, Unterkategorie, Kurs.
- Entscheidung:
  1. **Ein Flag-Dienst für die ganze Suite** in `local_ltqconsole` (Klasse `\local_ltqconsole\api\features`). Er ersetzt keine Kernmechanismen, sondern ergänzt sie dort, wo der Kern nicht schalten kann.
  2. **Deklaration.** Jedes Plugin meldet seine Feature-Schlüssel über den suite-eigenen Hook `\local_ltqconsole\hook\feature_registration` an. Schlüssel: `<komponente>` oder `<komponente>:<teilfunktion>`, z. B. `local_ltqreports:aggregation`. Pro Schlüssel werden deklariert: Standardwert, erlaubte Ebenen (Instanz, Kategorie, Kurs), Abhängigkeiten zu anderen Schlüsseln, Datenzähler für den Deaktivierungsdialog (US-E14-005 AK3), Kennzeichen „personenbezogene Auswertung“ (ADR-0007) und Paketzuordnung (US-E22-001).
  3. **Speicherung.** Tabelle `local_ltqconsole_flag` mit `feature`, `contextid`, `state` (1 an, 0 aus), `reason`, `usermodified`, `timemodified` und eindeutigem Schlüssel (`feature`, `contextid`). Ein fehlender Eintrag heißt „erben“. Die Instanzebene ist der Eintrag im Systemkontext. Freigaben nach ADR-0007 liegen in `local_ltqconsole_approval` (Rechtsgrundlage, Datum, verantwortliche Person, Dokumentverweis).
  4. **Auflösung.** Kurs, dann Kategorien von unten nach oben, dann Instanz, dann deklarierter Standard. Danach greifen Paketsperre und Abhängigkeiten: Ein Schlüssel ist nur wirksam, wenn das gebuchte Paket ihn erlaubt und alle vorausgesetzten Schlüssel wirksam sind. Die Ausnahmen je Schlüssel liegen in einem MUC-Anwendungscache, die Ergebnisse je Anfrage im Request-Cache. Ziel: höchstens 2 ms je Seitenaufruf bei 10.000 Kursen (US-E14-006 AK4).
  5. **Paketsperre ohne Admin-Zugriff.** Im SaaS setzt die Provisionierung die erlaubten Schlüssel über `$CFG->forced_plugin_settings['local_ltqconsole']['packagefeatures']`. Gesperrte Schlüssel erscheinen in der Konsole als „im Paket nicht enthalten“ und sind nicht schaltbar. Bei Self-Hosting ist die Liste leer, alle Schlüssel sind erlaubt. Dieselbe Technik sperrt Kern-KI (ADR-0006) und Prognosemodelle (ADR-0008) über Kern-Einstellungen.
  6. **Wirkung von „aus“.** Daten bleiben unberührt. Ausgeschaltet heißt:
     - keine Navigationseinträge, Blöcke, Hook-Ausgaben oder Seiten (Direktaufruf liefert eine Hinweisseite ohne Fehler),
     - geplante und Ad-hoc-Tasks beenden sich sofort ohne Wirkung,
     - Web-Service-Funktionen liefern einen definierten Fehler `featuredisabled`,
     - Report-Builder-Datenquellen melden `is_available() = false`,
     - Ereignis-Beobachter tun nichts,
     - der Privacy Provider bleibt immer aktiv, Export und Löschung funktionieren auch bei ausgeschaltetem Flag (US-E14-005 AK2).
     Für Plugintypen, die der Kern selbst schalten kann (`block`, `tiny`, MFA-Faktoren), setzt der Flag-Dienst auf Instanzebene zusätzlich den Kernschalter, damit Kern und Konsole übereinstimmen.
  7. **Preset-Format.** JSON nach einem versionierten Schema `ltq-preset` (Version 1.0). Inhalt: Metadaten mit Quellversion von Suite und Moodle, Feature-Zustände je Ebene, Plugin- und Kerneinstellungen, Theme-Tokens, Verweise auf Builder-Seiten und Sperren. Kategorien und Kurse werden über `idnumber` adressiert, nie über Datenbank-IDs. Ausgeschlossen sind Passwörter, Schlüssel, Web-Service-Tokens und personenbezogene Daten: Einstellungen vom Typ Passwort werden über den Einstellungsbaum erkannt, zusätzlich gilt eine Sperrliste (US-E14-007 AK1). Beim Import prüft eine zweite Sperrliste sicherheitskritische Einstellungen, und Paket-Presets der SaaS-Schicht sind signiert und werden in der CLI geprüft (Anforderungen N7, N8 aus ADR-0022). Das Theme-Token-Format ist dasselbe wie in US-E20-004.
  8. **Import.** Ablauf: Schema prüfen, Konflikte und Abhängigkeiten prüfen (US-E14-010 AK2), Plan als Differenz berechnen, in einer Datenbank-Transaktion anwenden, danach Caches leeren und Theme neu bauen. Unbekannte Einstellungen werden als „übersprungen“ gemeldet (US-E14-007 AK3). Ein zweiter Lauf meldet 0 Änderungen. Jede Änderung geht in das Konfigurationsprotokoll (`add_to_config_log()`) und löst ein Ereignis aus (US-E14-011).
  9. **CLI.** `tool_ltqpresets` liefert `cli/apply.php` mit `--file`, `--dry-run`, `--json` (US-E14-008) und `cli/export.php`. Exit-Codes: 0 erfolgreich, 1 Schemafehler, 2 Konflikt, 3 Fehler beim Anwenden mit Rückabwicklung. Die SaaS-Rollout-Orchestrierung ruft nur diese CLI auf, nie direkt die Datenbank.
  10. **Mitgelieferte Presets:** „souverän“ (US-E19-007, inkl. Kern-KI aus nach ADR-0006 und Prognosemodelle aus nach ADR-0008), „Jugendschutz“ (US-E19-016) und je ein Paket-Preset je SaaS-Paket. `tool_admin_presets` bleibt unverändert nutzbar; wir ergänzen es und verwenden nur dessen öffentliche Klassen.
- Alternativen:
  - (a) Kernschalter allein (Plugin aktivieren oder deaktivieren): für `local`-Plugins nicht vorhanden, keine Kategorie- oder Kursebene.
  - (b) Flags als Plugin-Einstellungen in `config_plugins`: keine Kontextebenen, Kursliste mit Abweichungen nicht abfragbar.
  - (c) Flags je Plugin selbst implementiert: uneinheitlich, keine zentrale Steuerkonsole (R-PROD-07).
  - (d) Kern-Format von `tool_admin_presets` (XML) erweitern: kein CLI, keine Flags, keine Kontextebenen; JSON-Export bleibt als Upstream-Vorschlag (R-OS-07).
  - (e) Deinstallieren statt Deaktivieren beim Paket-Downgrade: Datenverlust, widerspricht US-E22-004.
- Konsequenzen:
  - Alle Suite-Plugins hängen von `local_ltqconsole` ab und prüfen den Flag-Dienst an jedem Einstiegspunkt (Seite, Hook-Callback, Task, Web Service, Datenquelle, Beobachter). Ein gemeinsamer Vertragstest prüft das für jedes Plugin mit `DEBUG_DEVELOPER` (US-E14-004 AK2).
  - Paketwechsel im SaaS sind reine Preset-Anwendungen und damit idempotent, transaktional und nachvollziehbar.
  - Das Preset-Schema ist eine öffentliche Schnittstelle mit semantischer Versionierung. Ältere Schema-Versionen werden beim Import migriert.
