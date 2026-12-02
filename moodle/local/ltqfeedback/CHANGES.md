# Änderungen local_ltqfeedback

## 0.1.0 (unveröffentlicht)

- Seite „Mein Feedback“ (US-E06-007): alle freigegebenen Bewertungen und Rückmeldungen der Person über alle Kurse, neueste zuerst, mit Kurs, Aktivität, Typ, Note als Text, Datum, Feedback-Text und Feedback-Dateien von Aufgaben; Filter nach Kurs und Zeitraum ohne JavaScript; Paginierung mit 50 Einträgen; Leerzustände.
- Aufruf über das Benutzermenü (Hook `core_user\hook\extend_user_menu`, ab 5.3 als Menüobjekt), über das eigene Profil (`myprofile_navigation`) und in der Moodle-App (`db/mobile.php`, US-E04-011).
- Regeln: keine Noten in verborgenen Notenkategorien (auch „verborgen bis“, auch bei Tests und Aufgaben, deren Positionen der Kern sichtbar lässt), manuelle Notenpositionen nur mit `gradereport/user:view`; nur aktive Einschreibungen, sichtbare Kurse mit `showgrades` und `moodle/grade:view`, keine verborgenen Notenpositionen und Noten (auch „verborgen bis“), Sichtbarkeit und Voraussetzungen der Aktivität, Bewertungsworkflow nur „freigegeben“, anonyme Bewertung erst nach dem Aufdecken, bewertende Person nur, wenn die Aufgabe sie zeigt; keine Namen anderer Lernender.
- Markierung „Neu“ als Text über den Zeitpunkt des letzten Besuchs (Nutzerpräferenz, Privacy Provider Muster P1).
- Web Service `local_ltqfeedback_get_my_feedback` (AJAX und App, nur eigene Daten, Filter, `perpage` Standard 50, höchstens 500, `featuredisabled`).
- Kein eigener Cache; Abfragen unabhängig von der Zahl der Bewertungen, mit der Zahl der Kurse wächst nur die Abfrage des Kerns für die Kursstruktur (in einer neuen Anfrage 10 Abfragen für 5 Kurse, 50 für 50 Kurse mit 500 Bewertungen).
- Feature-Flag `local_ltqfeedback` (harte Abhängigkeit `local_ltqconsole`), Deinstallation mit Entfernen der Flags und der Präferenz.
- Tests: PHPUnit einschließlich Leistungstest mit 50 Kursen, Behat ohne JavaScript und Barrierefreiheit mit axe; CI-Matrix mit sechs Einträgen.

Korrekturen nach dem Review (Runde 2): verborgene Notenkategorien (QA-F0.1.0-001), Kontexte der Kurse mit der Kursliste geladen und Leistungstest als neue Anfrage (QA-F0.1.0-002), `gradereport/user:view` für manuelle Positionen (QA-F0.1.0-003).
