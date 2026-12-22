# Änderungen report_ltqprogress

## 0.1.0 (unveröffentlicht)

- Kursreport „Kursfortschritt“ für Lehrende (US-E10-002): Tabelle der Teilnehmenden mit Abschlussquote, Zahl der offenen Abgaben und letztem Zugriff auf den Kurs; 50 Personen je Seite; Gruppenmenü des Kerns.
- Filter „Inaktive Teilnehmende“ (kein Zugriff seit mehr als 14 Tagen) und Nachricht an ausgewählte Teilnehmende über die Mitteilungsfunktion des Kerns, ohne JavaScript bedienbar.
- Zugriff mit `report/ltqprogress:view` und `moodle/course:viewparticipants`; Eintrag unter den Berichten des Kurses.
- Web Service `report_ltqprogress_get_course_progress`, Ereignis `report_viewed`, Privacy Provider (Muster P0, keine eigenen Daten).
- Feature-Schlüssel `report_ltqprogress` auf Instanzebene (harte Abhängigkeit `local_ltqconsole`), Deinstallation mit Entfernen der Flags.
- Tests: PHPUnit und Behat (ohne JavaScript und Barrierefreiheit mit axe); CI-Matrix mit sechs Einträgen.
