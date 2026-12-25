# Änderungen tool_ltqpresets

## 0.2.0 (2026-12-23, nicht veröffentlicht)

- Einführungstour für das Dashboard (US-E01-005): vier übersetzte Schritte als Tour von `tool_usertours`, Feature-Schlüssel `tool_ltqpresets:onboardingtour` (Standard an) in der Steuerkonsole. Die Tour wird nach Installation oder Upgrade beim nächsten Cron-Lauf angelegt.
- Auf schmalen Bildschirmen machten die Texte für Screenreader in den Aktionslinks der Tabellen die Seite breiter als den Bildschirm; der Scrollbereich der Tabellen schließt sie jetzt ein. Keine Versionsänderung.

## 0.1.1 (2026-12-22, Inkrement 33, nicht veröffentlicht)

- Die Prüfregeln des Editors (`tiny_ltqa11yhint/rules`) stehen auf der Erlaubnisliste (OP-7.H02).
- Preset `self-registration-consent` 1.1.0: `deleteunconfirmed` = 24 Stunden (US-E16-004 AK1), mit Warnung vor der Löschung wartender Konten.
- Die Bestätigung auf der Kommandozeile und die Vorschau von Rückgängig nennen, was sich nicht zurückholen lässt.

## 0.1.0 (2026-12-03, Inkrement 5, Schritt 3a)

- Preset-Format `ltq-preset` 1.0.0 mit JSON Schema (`schema/ltq-preset-1.0.0.schema.json`): Metadaten, Kern- und Plugin-Einstellungen aus einer Erlaubnisliste, Plugin-Schalter, Feature-Flags von `local_ltqconsole` (System, Kategorie und Kurs über `idnumber`), Einstellungen von `theme_ltq`, optionale Abhängigkeiten.
- Validator mit verständlichen Fehlern und Hinweisen; Sperrliste für Geheimnisse (Passwortfelder, Namensmuster, Kernliste `adminpresets/sensiblesettings`, Wertmuster für Schlüssel und Tokens) und für sicherheitskritische Einstellungen, die nur in `config.php` gesetzt werden.
- Engine: Trockenlauf mit Diff, Anwenden in einer Transaktion mit Rückabwicklung, Protokoll je Lauf, Rückgängig des letzten Laufs, Ereignisse `preset_applied`, `preset_undone`, `preset_failed`, `preset_imported`, gezieltes Zurücksetzen von Caches.
- Export der aktuellen Konfiguration, Import mit Größenlimit (5 MB) und Tiefenlimit, Vergleich zweier Presets.
- CLI `list`, `show`, `validate`, `diff`, `apply`, `export`, `undo` mit `--json` (`ltq-cli-result` 1.0.0) und dokumentierten Exit-Codes.
- Verwaltungsseite unter Website-Administration mit Capability `tool/ltqpresets:manage`.
- Mitgelieferte Presets: Souverän, Jugendschutz, Selbstregistrierung mit Einwilligungen, Paket Starter, Professional und Enterprise.
- Hook `offonly_registration` für Funktionen, die ein Preset nur ausschalten darf; KI-Plugins des Kerns sind immer nur ausschaltbar.
- Privacy Provider mit Pseudonymisierung des Protokolls.

### Nach Review und Nachtest (QA-P0.1.0-001 bis 023)

- Zugriff nur mit `moodle/site:config`: Capability ohne Archetyp, Seite nur bei Website-Konfigurationsrecht, Prüfung zusätzlich in Engine und Import.
- Preset-Namen und andere Texte aus Dateien werden überall escapt; HTML in Namen, Beschreibungen und Begründungen wird abgewiesen.
- Schutz-Einstellungen nur in schützender Richtung, `hiddenuserfields` nur wachsend; `sessiontimeout`, `maxbytes` und `showuseridentity` von der Erlaubnisliste entfernt.
- Rückgängig stellt den genauen Filterzustand wieder her, prüft Nur-Ausschalten, Paket und Freigabe und protokolliert Folgeänderungen des Kerns (`registerauth`).
- CLI maskiert Geheimnisse in `show` und `diff`, `show` liefert bei ungültigen Dateien Exit-Code 1, „nichts rückgängig zu machen“ liefert Exit-Code 0.
- Signierte Presets (Ed25519, `trustedkeys`, `requiresignature`) für CLI und Import.
- Sperre für Anwenden und Rückgängig, Bestätigung an Prüfsumme und Zahl der Änderungen gebunden.
- Preset-Datei je Lauf (90 Tage), Aufräumaufgabe mit Pseudonymisierung nach 1095 Tagen, Ereignisse `preset_deleted` und `preset_exported`.
- Souverän 1.1.0 mit `tiny_premium` aus und ohne Log-Aufbewahrung; Jugendschutz 1.1.0 mit allen Standard-Profilfeldern; Paket-Presets 1.1.0 mit vollständigem Katalog.
- Warnungen für Änderungen, die Rückgängig nicht vollständig zurücknimmt; Protokoll mit Bezeichnungen und Klartextwerten; lokalisierte Schemafehler; sprachneutrale Markierung geschützter Werte; Protokollierung unerwarteter Fehler.
