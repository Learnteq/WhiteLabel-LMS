# Änderungen local_ltqassessment

## 0.1.0 (unveröffentlicht)

- Die Web Services nennen ihren geprüften Feature-Schlüssel (`ltqfeature`), damit die API-Beschreibung `x-ltq-feature` angibt (OP-7.D08).
- Bewertungs-Presets der Instanz (US-E06-003, US-E06-005, US-E06-008): Verwaltung für Administration (Liste, Anlegen, Bearbeiten, Löschen), Abschnitt „Bewertungs-Preset“ im Einstellungsformular von Aufgaben und Tests mit „Preset anwenden“ vor dem Speichern; Rastervorlage und Gewichtung 0 nach dem Speichern.
- Drei geteilte Rastervorlagen (Hausarbeit, Präsentation, Projekt) und fünf Presets ab Werk, darunter „Anonyme Prüfungsabgabe“ und „Selbsttest“.
- Notenschema-Assistent (US-E06-015) im Kursmenü: Schema, Zuordnung, Gewichte und Vorschau in vier Schritten, Notenbuchstaben (Hochschulnoten, IHK, Punkte 15 bis 0, bestanden/nicht bestanden), Prüfungen mit Nennung der Kategorie, Bestätigung vor dem Speichern, Rücknahme der letzten Änderung.
- Schreiben nur über Grades API, Notenbuchstaben und Advanced Grading des Kerns; keine Tabellen, Konfiguration in `config_plugins`.
- Web Service `local_ltqassessment_apply_gradescheme` (AJAX, Vorschau ohne `confirm`, Schreiben mit `confirm`, `featuredisabled`).
- Ereignisse `preset_applied`, `gradescheme_applied`, `gradescheme_reverted`.
- Feature-Flags `local_ltqassessment:presets` und `local_ltqassessment:gradescheme` (harte Abhängigkeit `local_ltqconsole`), Privacy Provider Muster P0, Deinstallation mit Entfernen der Flags und der unveränderten Rastervorlagen.
- Tests: PHPUnit einschließlich Vergleich mit der Berechnung des Kerns und Leistungstest, Behat ohne JavaScript und Barrierefreiheit mit axe; CI-Matrix mit sechs Einträgen.

Korrekturen nach dem Review (Runde 2): Rastervorlage nur mit `moodle/grade:managegradingforms`, Gewicht 0 nur mit `moodle/grade:manage` (QA-A0.1.0-001, -002), Gewicht 0 von Selbsttests bleibt beim Anwenden eines Notenschemas (QA-A0.1.0-003), Rücknahme der Notenbuchstaben nur mit `moodle/grade:manageletters` (QA-A0.1.0-004), Stand zum Rückgängigmachen als Datei im Kurskontext statt in `config_plugins` (QA-A0.1.0-008), Bestätigungstext der Rücknahme, `sesskey` für „Neu beginnen“, Vergleich der Notenbuchstaben ohne Rundung, Rechenweg mit allen Nachkommastellen, Texte in der Standardsprache der Website, Beschriftung der Gewichte maskiert.
