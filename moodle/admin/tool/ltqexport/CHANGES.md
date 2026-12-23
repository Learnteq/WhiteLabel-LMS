# Änderungen tool_ltqexport

## 0.1.0 (unveröffentlicht)

Erste Vorabversion (Version 2026121200, MATURITY_ALPHA), Inkrement 14 der Phase 7.

- Massenexport von Kursen als Standard-Kurssicherung (.mbz) über die Backup-API des Kerns (US-E20-002): Auswahl per Kategorie (mit Unterkategorien, im System auch alle Kurse) oder Liste, ohne Nutzerdaten als Standard, mit Nutzerdaten nur mit eigenem Recht und dem Recht des Kerns.
- Je Kurs eine Ad-hoc-Aufgabe, Status je Kurs in `tool_ltqexport_item`, Fortschritt im Auftrag `tool_ltqexport_job`, übersprungene und fehlerhafte Kurse mit Grund, Packen durch die Aufgabe des letzten Kurses genau einmal unter einer Sperre (sonst Ad-hoc-Aufgabe `finalise_job`), Mitteilung am Ende.
- Statusseite mit Fortschrittsbalken, Zählern, Kurstabelle und Live-Region; Abfrage über den Web Service, ohne JavaScript per Neuladen.
- ZIP-Paket mit `manifest.json` nach `ltq-export-manifest` 1.0.0 (Schema-Datei) mit SHA-256 je Sicherung und Plugins außerhalb der Standarddistribution je Kurs; Download nur für die startende Person mit Recht, Ablauf nach höchstens 7 Tagen oder nach dem ersten vollständigen Download, Auftragsprotokoll 1 Jahr.
- Kommandozeile `cli/manifest.php` mit `--json` (ltq-cli-result 1.0.0) für den Instanzteil des Vollexports: Moodle, PHP, Datenbank, alle Plugins mit Version und Lizenz aus den Plugin-Metadaten, SHA-256 der Dateien des Operators.
- Web Services `tool_ltqexport_start_job` und `tool_ltqexport_get_jobs`, Ereignisse `export_started`, `export_completed`, `export_downloaded`, Privacy Provider (P2, P3), Beobachter für gelöschte Konten, geplante Aufgabe für Ablauf und Aufbewahrung, Feature-Schlüssel `tool_ltqexport`, Link in den Einstellungen der Kategorie.

Reparatur nach Review Runde 1 (ohne neue Versionsnummer, da unveröffentlicht):

- Wird ein Auftrag während der Sicherung gelöscht, wird die Sicherung bzw. das Paket gelöscht; die geplante Aufgabe löscht verwaiste Dateien.
- Download einmalig auch bei parallelen Anfragen und mit `Range`; Ablauf nach dem Download verzögert (eine Stunde), damit X-Sendfile und X-Accel-Redirect ausliefern können.
- Recht `moodle/backup:downloadfile` des Kerns beim Export und beim Download; Recht `tool/ltqexport:export` mit Risiko personenbezogene Daten.
- Ad-hoc-Aufgaben im Namen der startenden Person; hängende Aufträge enden mit Ereignis und Mitteilung; Aufbewahrung höchstens ein Jahr.
- Manifest mit `$schema`, ohne genaue PHP- und Datenbankversion im Kursexport, nur genutzte Zusatz-Plugins, `userData` je Datei, `reasonCodes`; Gründe werden bei der Anzeige übersetzt.
- `get_jobs`: gleicher Fehler für fremde und fehlende Aufträge, Adresse für Web-Service-Clients, beschriebene Liste `items`.
- Kategorieseite: Liste von Kursen mit JavaScript für Kategorie-Managerinnen (Feld `exportcategory`), Anmeldung vor dem Laden der Kategorie.
- Speicher je Kurs reduziert (`gc_collect_cycles()`), Messwerte berichtigt.
- US-E17-011 AK4 (OP-7.D07): `tool_ltqexport_start_job` prüft den Feature-Schlüssel, bevor die Kategorie geladen wird.
