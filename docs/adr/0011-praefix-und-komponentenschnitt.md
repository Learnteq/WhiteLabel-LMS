# ADR-0011: Präfix „ltq“ und Komponentenschnitt der Plugin-Suite

- Status: angenommen · Datum: 2026-11-14 · Stories: US-E14-004, US-E14-009, US-E14-010, US-E28-001, US-E28-008, US-E28-009, US-E28-010, US-E29-010, US-E26-001 · Anforderungen: R-CC-01, R-CC-02, R-CC-03, R-KI-03, R-KI-05, R-OS-01, R-PROD-07 · Grundlage: Phase 2 (Eigenentwicklungs-Backlog), [Gesamtarchitektur](../phase-5/01-gesamtarchitektur.md)
- Kontext:
  - Phase 2 führt 48 Eigenentwicklungen für das MVP unter Arbeitsnamen (`neu:local_steuerkonsole`, `neu:theme_responsive`, `neu:local_wl_a11ystatement` usw.). Die Namen folgen keinem einheitlichen Präfix, mehrere Einträge sind reine Theme-Anteile, andere teilen sich eine fachliche Domäne.
  - Fakten aus dem Kern (github.com/moodle/moodle):
    - Plugin-Namen werden in `core_component::is_valid_plugin_name()` geprüft. Aktivitätsmodule dürfen keinen Unterstrich enthalten, andere Typen schon (Zweig MOODLE_500_STABLE, Pfad lib/classes/component.php).
    - Tabellennamen sind auf 53 Zeichen begrenzt (`NAME_MAX_LENGTH = 63 - PREFIX_MAX_LENGTH`, `PREFIX_MAX_LENGTH = 10`; Zweig MOODLE_500_STABLE, Pfad lib/xmldb/xmldb_table.php).
    - Plugins vom Typ `local` lassen sich im Kern nicht deaktivieren: `plugininfo\local` überschreibt `plugintype_supports_disabling()` nicht, die Basisklasse liefert `false` (Zweig MOODLE_503_STABLE, Pfade public/lib/classes/plugininfo/local.php und public/lib/classes/plugininfo/base.php).
    - Der Hook-Manager registriert Callbacks aus `db/hooks.php` über den Klassennamen als Zeichenkette und prüft nicht, ob die Hook-Klasse existiert (`add_component_callbacks()`, Zweig MOODLE_503_STABLE, Pfad public/lib/classes/hook/manager.php). Ein Plugin kann sich damit an Hooks eines optionalen Plugins anmelden, ohne von diesem abzuhängen.
  - Im Moodle-Plugin-Verzeichnis (3288 Plugins, Abruf 2026-11-14, Phase 2) existiert kein Plugin mit der Zeichenfolge „ltq“.
- Entscheidung:
  1. **Präfix und Namensschema.** Alle Eigenentwicklungen heißen `<plugintyp>_ltq<name>`. `<name>` besteht nur aus `[a-z0-9]`, enthält keinen weiteren Unterstrich und hat höchstens 16 Zeichen. Davon abgeleitet:
     - Tabellen: `<komponente>_<tabelle>`, z. B. `local_ltqconsole_flag`, höchstens 53 Zeichen.
     - Capabilities: `<typ>/ltq<name>:<recht>`, z. B. `local/ltqconsole:manageflags`. Der Platzhalter `local_[präfix]/featureflags:manage` in US-E14-004 AK4 wird damit zu `local/ltqconsole:manageflags`.
     - CSS-Klassen beginnen mit `ltq-`, JavaScript-Module mit dem Komponentennamen, Konfigurationswerte liegen unter dem Komponentennamen in `config_plugins`.
  2. **KI-Präfix.** Komponenten des KI-Pakets heißen `<plugintyp>_ltqai<name>`, z. B. `local_ltqaicore`. Kern-Komponenten der Suite dürfen keinen Namen führen, der mit `ltqai` beginnt. Eine statische CI-Prüfung stellt sicher, dass Theme und Kern-Plugins weder die Zeichenfolge `ltqai` noch Klassen aus `core_ai` referenzieren (ADR-0004).
  3. **Schnittregel.** Je fachlicher Domäne entsteht ein Plugin. Teilfunktionen sind Feature-Schlüssel innerhalb des Plugins (ADR-0013). Ein eigenes Plugin entsteht nur, wenn mindestens eines gilt:
     - (a) ein anderer Plugintyp ist technisch nötig (`block`, `report`, `tiny`, `factor`, `tool` für Admin-Werkzeuge mit CLI),
     - (b) eigener Datenschutz- oder Mitbestimmungsstatus, der eine Installation ohne die Funktion erlauben soll (z. B. `local_ltqteamview` nach ADR-0007),
     - (c) Abhängigkeit von einem optionalen Drittplugin (z. B. `local_ltqxapi` von `logstore_xapi`),
     - (d) eigener Paket- oder Release-Schnitt (KI-Paket, SaaS-Brücke `local_ltqplatform`),
     - (e) Veröffentlichung als eigenständiges Community-Plugin ist geplant (z. B. `local_ltqa11y`).
  4. **Basis und Abhängigkeitsrichtung.** `local_ltqconsole` ist die einzige harte Abhängigkeit der Suite-Plugins (`$plugin->dependencies`). Abhängigkeiten zeigen immer zur Basis, nie von ihr weg; zwischen Fach-Plugins gibt es nur weiche Kopplung über Hooks. Ausnahmen mit harter Abhängigkeit sind im Abhängigkeitsgraph der Gesamtarchitektur einzeln begründet. `theme_ltq` hängt nur von `theme_boost` ab und funktioniert ohne Suite.
  5. **Drittplugins und Upstream.** Gebündelte Drittplugins behalten ihren Namen. Upstream-Beiträge (z. B. `mod_customcert`, `tool_dynamic_cohorts`, Kern-Badges) erhalten keine eigene Komponente.
  6. **Ergebnis für das MVP:** 30 Komponenten der Suite statt 48 Arbeitsnamen. Die Zuordnung steht in der Gesamtarchitektur, Abschnitt 4.
- Alternativen:
  - (a) Ein einziges Sammel-Plugin `local_ltqsuite`: einfache Abhängigkeiten, aber keine getrennte Deinstallation (R-CC-03), und Blöcke, Berichte, Editor- und MFA-Erweiterungen brauchen ohnehin eigene Plugintypen.
  - (b) Ein Plugin je Phase-2-Eintrag (48 und mehr): höhere Kosten in CI-Matrix, Upgrade-Tests und Release-Verwaltung, dazu viele Querabhängigkeiten zwischen kleinen Plugins.
  - (c) Eine getrennte Bibliothek `local_ltqcore` neben der Konsole: sauberere Trennung von API und Oberfläche, aber zwei Pflicht-Plugins. Neu bewerten, wenn die Konsole über 15.000 Zeilen wächst oder die API von Dritten genutzt wird.
  - (d) Präfix „wl“ aus den Phase-2-Arbeitsnamen: zu allgemein, nicht markenneutral eindeutig.
- Konsequenzen:
  - Die Gesamtarchitektur führt das Namensregister. Neue Komponenten werden dort vor der ersten Zeile Code eingetragen.
  - CI prüft Namensschema, Abhängigkeitsrichtung, das KI-Präfix-Verbot und den Deinstallationstest je Komponente (US-E29-010).
  - Teilfunktionen innerhalb eines Plugins sind nur über Feature-Schlüssel schaltbar, nicht einzeln deinstallierbar. Das ist für Funktionen ohne eigenen Datenschutzstatus ausreichend.
