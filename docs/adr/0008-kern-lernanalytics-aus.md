# ADR-0008: Prognosemodelle der Moodle-Lernanalytics ab Werk aus

- Status: angenommen · Datum: 2026-11-14 · Stories: US-E10-011, US-E10-012 (Won't), US-E27-012 (Won't) · Anforderungen: R-KI-07, R-KI-08, R-DS-01
- Kontext: Moodle Analytics enthält Prognosemodelle, z. B. „Studierende mit Abbruchrisiko“. Solche Prognosen über Lernende können unter Anhang III Nr. 3 EU AI Act fallen (vorläufig) und widersprechen „Mensch entscheidet“.
- Entscheidung: Prognosemodelle sind in allen Presets deaktiviert, im SaaS gesperrt. Deskriptive Berichte (Fortschritt, Abschluss) bleiben verfügbar. Eine Reaktivierung erfolgt nur nach ausdrücklicher Freigabe des Auftraggebers mit Einstufung.
- Alternativen: Modelle als Opt-in anbieten (Compliance-Last beim Kunden, Haftungsrisiko).
- Konsequenzen: Wir verkaufen „Erklärbare Berichte statt Black-Box-Prognosen“ als Vorteil.

## Verifikation 2026-11-14
- Bestätigt am Quellcode von Moodle 5.0 bis 5.3 (github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE, Pfad lib/db/analytics.php, in allen Zweigen identisch): Das Prognosemodell „Studierende mit Abbruchrisiko“ (`course_dropout`) wird deaktiviert und ohne Zeitaufteilung angelegt. Vier regelbasierte Modelle sind aktiviert, laufen aber nicht, solange `enableanalytics` = 0 ist (Default ab Werk).
- Dauerhafte Sperre im Preset: `$CFG->enableanalytics = 0;`, `analytics/onlycli` = 1 erzwungen, Scheduled Tasks `\tool_analytics\task\train_models` und `\tool_analytics\task\predict_models` deaktiviert. Die Modelle werden bei jedem Upgrade neu angelegt; die Sperre wirkt trotzdem.
- Zwei regelbasierte Modelle (keine Prognose) erzeugen personenbezogene Hinweise zu Lernenden; bei einer Reaktivierung gilt ADR-0007.
- Details, Belege und Preset-Werte: [OP-1.05](../offene-punkte/op-1.05-kern-ki-und-analytics.md).
