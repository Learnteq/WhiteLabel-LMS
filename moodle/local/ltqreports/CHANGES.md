# Änderungen local_ltqreports

## 0.1.0 (unveröffentlicht)

Erste Vorabversion (Version 2026122305, MATURITY_ALPHA), Inkrement 28 der Phase 7. Nur die Teilfunktion Berichtsvorlagen (US-E10-001).

- Acht Vorlagen als JSON-Dateien: Kursabschluss je Kurs, Abschlussquote je Kurs, Abschluss je Kategorie, inaktive Teilnehmende 30 Tage, Einschreibungen je Zeitraum, Einschreibungen je Kurs, letzter Kurszugriff, eingeschrieben und nie im Kurs.
- Eine Vorlage erstellt einen gewöhnlichen eigenen Bericht des Report Builders; nur Datenquellen des Kerns, keine Änderung am Kern.
- Knopf „Berichtsvorlagen“ im Kopf der Seite „Eigene Berichte“ und Eintrag in der Website-Administration.
- Kein eigenes Recht: es gelten `moodle/reportbuilder:edit` und `moodle/reportbuilder:editall`.
- Tabelle `local_ltqreports_origin` (Herkunft je Bericht), aufgeräumt beim Löschen eines Berichts.
- Runde 2 (Review): Vorlagen „Abschlussquote je Kurs“ und „Abschluss je Kategorie“ zeigen zusätzlich die Zahl der Abschlüsse, Überschrift und Beschreibung des Anteils sagen, worauf er sich bezieht (Vorlagenversion 2); Aufräumen nach einer fehlerhaften Vorlage verdeckt den ersten Fehler nicht mehr; Prüfung der Aggregation auf einer Kopie und gegen gesperrte Aggregationen; ungültiger Sitzungsschlüssel wird gemeldet; Hinweis bei erreichter Höchstzahl an Berichten.
- Feature-Schlüssel `local_ltqreports` (harte Abhängigkeit `local_ltqconsole`), Privacy Provider `null_provider`.
- Tests: PHPUnit, Behat und Barrierefreiheit mit axe geschrieben; CI-Matrix mit sechs Einträgen. Bisher nicht ausgeführt (siehe QA-Bericht).
