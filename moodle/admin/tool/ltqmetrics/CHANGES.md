# Änderungen tool_ltqmetrics

## 0.2.0 (unveröffentlicht)

Version 2026122300, Inkrement 32 der Phase 7 (US-E19-014 AK5, ADR-0006). Ohne Datenbankänderung und ohne Upgrade-Schritt.

- Neuer Sammler `coreai`: `ltq_core_ai_provider_instances` (Provider-Instanzen des AI Subsystems im Kern nach Zustand), `ltq_core_ai_placement_enabled` (je Placement) und `ltq_core_ai_placements_enabled` (Zahl der eingeschalteten Placements). Gezählt wird nur; Namen und Konfiguration der Instanzen werden nicht gelesen.
- README: Beispielregel `LtqCoreAiWithoutPackage` für die Betriebsprüfung auf Instanzen ohne KI-Paket.
- Tests: PHPUnit `collectors_test::test_coreai` geschrieben, bisher nicht ausgeführt.
## 0.1.0 (2026-12-04, Inkrement 6, Schritt 3a)

- Endpunkt `metrics.php` im Prometheus-Textformat 0.0.4 ohne Sitzung: standardmäßig aus, Bearer-Token aus Datei (`tokenfile`, nur `config.php`) oder verschlüsselter Einstellung, zeitkonstanter Vergleich, optionale Erlaubnisliste von Netzen, Statuscodes 404, 405, 403, 401, 503 und 500 ohne Inhalt, `Cache-Control: no-store`.
- Metriken ohne Personenbezug: Build- und Plugin-Versionen, Cron (letzter Start, letzter Erfolg, Alter), geplante Aufgaben mit Fehlern, Adhoc-Warteschlange (Länge, Alter, fehlgeschlagen, laufend, geplant), Konten und aktive Konten (1, 7, 30 Tage), Kurse nach Sichtbarkeit, Wartungsmodus, ausstehendes Upgrade, Feature-Flags der Steuerkonsole (weiche Kopplung), Status je Sammler.
- Zwischenspeicher je Sammler im MUC mit eigener Dauer, geplante Aufgabe `refresh_metrics` jede Minute, Fehlergrenze je Sammler, begrenzte Kardinalität.
- Hook `metrics_collection` für Metriken anderer Plugins mit Prüfung von Namen, Typen, Labels und Werten.
- Einstellungsseite und Diagnose-Seite unter Server, Metrik-Endpunkt; Diagnose nur mit `moodle/site:config`.
- CLI `cli/metrics.php` mit `--refresh`, `--check`, `--json` und Exit-Codes nach ADR-0013.
- Privacy Provider `null_provider`.
- CI-Matrix mit sechs Einträgen (PostgreSQL mit `theme_ltq` und `local_ltqconsole`, MariaDB ohne Zusätze).
- Nach Review und Nachtest (Runde 2, QA-M0.1.0-001 bis -017):
  - Interner Listener für den Abruf im Cluster dokumentiert (eigener Metrik-Port, Host von `wwwroot`), weil der Kern Anfragen mit abweichendem Host vor dem Plugin umleitet; neue Einstellung `listeneronly` (Server-Variable `LTQMETRICS_LISTENER`), NetworkPolicy nur auf den Metrik-Port, Sperre im öffentlichen Server-Block.
  - Reihenfolge der Prüfungen: 404, 403, 401, erst danach 405 und 503.
  - Token-Datei mit zwei Zeilen für die Rotation; Counter `ltq_metrics_auth_failures_total{reason}` für abgewiesene Abrufe; Header `Authorization` auch aus `getallheaders()`.
  - `ltq_users_active` an volle Stunden gebunden, einmal je Stunde erhoben, Werte unter 5 als 0.
  - `ltq_plugin_info` mit allen Zusatz-Plugins (Label `source`), dazu `ltq_plugin_info_truncated`.
  - Ausgaben von Sammlern und Beiträgern werden abgefangen und verworfen (Sammler gilt als fehlgeschlagen); abgewiesene Werte ohne Debug-Ausgabe, Gründe als Hinweise in Diagnose und CLI; Hinweis bei Sammlern über 2 Sekunden; Fehlschläge nur 15 Sekunden zwischengespeichert.
  - Hook: Label-Namen auch als Teil längerer Namen gesperrt, Label-Werte ohne Leerraum, Namen der Plattform nur von `local_ltqplatform`.
  - Diagnose bei 320 Pixel Breite ohne waagerechtes Scrollen, Tabellen als benannte, fokussierbare Bereiche.
  - CLI-Beispiele mit `public/`.
