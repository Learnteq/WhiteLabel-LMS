# ADR-0006: KI-Funktionen des Moodle-Kerns ohne KI-Paket deaktiviert und gesperrt

- Status: angenommen · Datum: 2026-11-14 · Stories: US-E19-014, US-E22-009, US-E26-001 · Anforderungen: R-KI-01, R-KI-02, R-KI-06, R-CC-01
- Kontext: Moodle bringt seit 4.5 ein AI Subsystem mit Providern und Placements im Kern mit. Ohne Gegenmaßnahme könnte ein Admin Kern-KI aktivieren, obwohl das KI-Paket nicht gebucht ist. Damit wären „KI standardmäßig aus“ und „KI nur als Add-on“ nicht garantiert. Umfang und Schalter je Version 5.0 bis 5.3 sind am Quellcode verifiziert (siehe Verifikation).
- Entscheidung: Ein Default-Preset deaktiviert alle Kern-Provider und -Placements. Im SaaS sind diese Einstellungen gesperrt (config.php-Forced-Settings), bis das KI-Add-on gebucht ist. Erst das KI-Paket schaltet sie gezielt frei. Das geschieht ohne Core-Hack, nur über Konfiguration und offizielle Admin-Einstellungen.
- Alternativen: (a) Kern-KI frei lassen: bricht R-KI-02 und das Paketmodell. (b) Kern-Code entfernen: verletzt Clean Core.
- Konsequenzen: Testlauf „ohne KI“ prüft, dass Kern-Placements nicht erscheinen. Bei Self-Hosting (Open Source) ist die Sperre ein Default, keine Zwangsmaßnahme.

## Verifikation 2026-11-14
- Bestätigt am Quellcode von Moodle 5.0 bis 5.3 (github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE): zwei Kern-Placements (courseassist, editor), vier Actions, Provider wachsend von drei (5.0) auf sieben (5.3). Ab Werk ist keine Provider-Instanz angelegt und kein Placement aktiv.
- Präzisierung der Entscheidung: Per config.php (`$CFG->forced_plugin_settings`) gesperrt werden die Placements `aiplacement_courseassist` und `aiplacement_editor` samt ihren Actions. Provider-Instanzen liegen in der Datenbank und sind nicht per config.php sperrbar; ohne aktives Placement löst der Kern aber keinen Aufruf aus. Eine Betriebsprüfung meldet aktive Provider-Instanzen in Instanzen ohne KI-Paket.
- Ab 5.3 gibt der Kernbericht `report_aiusage` Lehrenden Einblick in die KI-Nutzung einzelner Lernender; mit KI-Paket gilt dafür ADR-0007.
- Details, Belege und Preset-Werte: [OP-1.05](../offene-punkte/op-1.05-kern-ki-und-analytics.md).
