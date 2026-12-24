# Änderungen local_ltqterms

## 0.1.0 (unveröffentlicht)

- Seite „Terminologie“ in der Website-Administration unter Sprache (US-E15-006): Terminologie-Satz aktivieren und entfernen, Liste der ersetzten Texte mit Zustand, Liste der unverändert gelassenen Texte, Prüfliste neuer Texte mit den Begriffen des Satzes.
- Satz „Corporate“ für Deutsch und Englisch mit acht zentralen Zeichenketten des Kerns.
- Texte im lokalen Sprachpaket des Kerns; Sprachpakete unverändert; bestehende Anpassungen werden nicht überschrieben; Entfernen löscht nur eigene, unveränderte Anpassungen.
- Tabelle `local_ltqterms_owned`, Ereignis `terminology_updated`, Recht `local/ltqterms:manage`, Feature-Schlüssel `local_ltqterms` (harte Abhängigkeit `local_ltqconsole`), Privacy Provider `null_provider`, Deinstallation mit Entfernen der eigenen Anpassungen.
- Tests: PHPUnit und Behat ohne JavaScript sowie Barrierefreiheit mit axe geschrieben; CI-Matrix mit sechs Einträgen. Bisher nicht ausgeführt (siehe QA-Bericht).
- Nicht enthalten: E-Mail-Vorlagen (US-E15-005), Export im Preset.

Korrekturen nach dem Review (Runde 2, Nachtest nicht gelaufen): Index der Tabelle auf die Grenze des Kerns gekürzt (das Plugin ließ sich sonst nicht installieren), `aria-label` der Tabelle maskiert, Test ohne Aufruf einer veralteten Zeichenkette, ungespeicherte Änderungen in der Arbeitskopie der Sprachanpassung bleiben unberührt, Behat-Schritt für die Fenstergröße in der auf 5.1 gültigen Form.
