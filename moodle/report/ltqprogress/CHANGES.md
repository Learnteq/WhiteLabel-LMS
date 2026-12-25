# Änderungen report_ltqprogress

## 0.1.0 (unveröffentlicht)

- Kursreport „Kursfortschritt“ für Lehrende (US-E10-002): Tabelle der Teilnehmenden mit Abschlussquote, Zahl der offenen Abgaben und letztem Zugriff auf den Kurs; 50 Personen je Seite; Gruppenmenü des Kerns.
- Filter „Inaktive Teilnehmende“ (kein Zugriff seit mehr als 14 Tagen) und Nachricht an ausgewählte Teilnehmende über die Mitteilungsfunktion des Kerns, ohne JavaScript bedienbar.
- Zugriff mit `report/ltqprogress:view` und `moodle/course:viewparticipants`; Eintrag unter den Berichten des Kurses.
- Web Service `report_ltqprogress_get_course_progress`, Ereignis `report_viewed`, Privacy Provider (Muster P0, keine eigenen Daten).
- Feature-Schlüssel `report_ltqprogress` auf Instanzebene (harte Abhängigkeit `local_ltqconsole`), Deinstallation mit Entfernen der Flags.
- Tests: PHPUnit und Behat (ohne JavaScript und Barrierefreiheit mit axe); CI-Matrix mit sechs Einträgen.
- Der Feature-Schlüssel ist ab Werk aus (OP-7.N23-03): Der Bericht zeigt letzten Zugriff und Inaktivität je Person und wird je Instanz bewusst eingeschaltet. Instanzen ohne gespeicherten Zustand verlieren den Bericht, bis er in der Steuerkonsole eingeschaltet wird.

Korrekturen nach dem Review (Runde 2): entfernter Aufruf `save_selected_report()` (QA-RP0.1.0-001), Behat-Szenarien für den Abschluss und für Teilnehmende (QA-RP0.1.0-002, -003), Maskierung der Namen in der Meldung (QA-RP0.1.0-004).
