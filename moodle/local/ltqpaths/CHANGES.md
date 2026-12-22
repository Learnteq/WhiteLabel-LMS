# Änderungen local_ltqpaths

## 0.1.0 (unveröffentlicht)

- Seite „Lernpfad-Assistent“ je Kurs (US-E07-004): Vorschau aller Aktivitäten mit geltender Voraussetzung und geplanter Änderung, Knopf „Linear freischalten“.
- Schreibt nur Voraussetzungen des Kerns (`availability_completion`, „vorherige Aktivität mit Abschlussverfolgung ist abgeschlossen“); keine Tabellen, keine eigenen Daten; die Deinstallation lässt die Voraussetzungen unverändert.
- Aktivitäten mit anderer Voraussetzung behalten sie; Ersetzen nur nach ausdrücklicher Auswahl.
- Web Service `local_ltqpaths_apply_sequence`.
- Recht `local/ltqpaths:manage` zusätzlich zu `moodle/course:manageactivities`; Eintrag in der Kursnavigation.
- Feature-Schlüssel `local_ltqpaths` (harte Abhängigkeit `local_ltqconsole`), Privacy Provider `null_provider`.
- Runde 2 nach einem Review (QA-PA0.1.0-001 bis -005): Testhilfe im Rechtetest ersetzt; ein erster Schritt mit Voraussetzung gilt als „behalten“ und verliert sie beim Ersetzen, damit ein erneuter Lauf nach dem Verschieben keinen Kreis erzeugt; nicht lesbare Voraussetzungen werden nie ohne Bestätigung überschrieben; Namen mit `&` in der Vorschau; `lib.php` ohne `MOODLE_INTERNAL`.
- Tests: PHPUnit, Behat und Barrierefreiheit mit axe geschrieben; CI-Matrix mit sechs Einträgen. Bisher nicht ausgeführt (siehe QA-Bericht).
