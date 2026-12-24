# Manuelle QA vor einem Major-Release

Gilt für `vX.0.0` und für Releases, die Login, Rechte, Zahlungen oder Datenmodell ändern. Die CI-Stufe full muss vorher grün sein. Ergebnis mit Datum und Namen im Release-Ticket festhalten.

## Vorbereitung

- [ ] Staging hat den Release-Kandidaten (`vX.0.0-rc.N`) und eine anonymisierte Kopie der Produktionsdaten
- [ ] Changelog und Migrationshinweise liegen vor
- [ ] Rollback-Plan steht: Wer entscheidet, welcher Befehl, wie lange dauert es

## Fachliche Prüfung

- [ ] Die fünf wichtigsten Abläufe aus Nutzersicht einmal komplett durchgespielt, je Rolle (Gast, Nutzer, Admin)
- [ ] Neue Funktionen gegen die Akzeptanzkriterien im Ticket geprüft
- [ ] 60 Minuten freies Testen mit Fokus auf Randfälle: leere Felder, lange Texte, Umlaute und Sonderzeichen, doppeltes Absenden, Zurück-Taste, abgelaufene Sitzung
- [ ] Desktop (Chrome, Firefox, Safari) und mindestens ein Smartphone

## Daten und Betrieb

- [ ] Upgrade vom aktuellen Produktionsstand auf Staging durchgeführt, ohne Fehler und mit Laufzeit notiert
- [ ] Backup erstellt und Wiederherstellung auf einer leeren Umgebung erfolgreich getestet
- [ ] Monitoring, Logs und Alarme zeigen auf Staging nach dem Upgrade nichts Auffälliges
- [ ] Moodle: Cron läuft, Caches geleert, geplante Aufgaben ohne Fehler, Plugin-Übersicht ohne Warnungen

## Sicherheit und Datenschutz

- [ ] Fremde Datensätze sind über geänderte IDs in URL oder API nicht erreichbar
- [ ] Neue Formulare und Uploads: Dateityp und Größe werden geprüft, Fehlermeldungen verraten keine Interna
- [ ] Neue personenbezogene Daten im Verarbeitungsverzeichnis ergänzt, Lösch- und Exportfunktion berücksichtigt sie
- [ ] Cookie-Banner und Einwilligungen unverändert korrekt
- [ ] ZAP-Bericht aus dem full-Lauf gelesen, offene Punkte bewertet

## Barrierefreiheit

- [ ] Kompletter Ablauf nur mit Tastatur möglich, Fokus sichtbar
- [ ] Stichprobe mit Screenreader (NVDA oder VoiceOver) auf den geänderten Seiten
- [ ] Zoom auf 200 % ohne abgeschnittene Inhalte

## Freigabe

- [ ] Offene Fehler bewertet: keine kritischen, bekannte kleine im Changelog
- [ ] Freigabe durch Projektleitung, beim Kunden falls vertraglich vereinbart
- [ ] Release-Fenster und Ansprechpartner für die ersten 48 Stunden festgelegt
