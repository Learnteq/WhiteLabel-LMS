# report_ltqprogress

Kursreport „Kursfortschritt“ für Lehrende (US-E10-002). Teil der Learnteq-Suite für Moodle 5.1 bis 5.3, Lizenz GPL-3.0-or-later.

Stand: 0.1.0 (Alpha, unveröffentlicht). Es ist noch kein Test gelaufen, siehe [QA-Bericht](../../../docs/qa/berichte/report_ltqprogress-0.1.0-qa-bericht.md).

## Funktion

- Tabelle aller Teilnehmenden eines Kurses mit Abschlussquote in Prozent, Zahl der offenen Abgaben und Datum des letzten Zugriffs auf den Kurs (AK1).
- Filter „Inaktive Teilnehmende“: wer seit mehr als 14 Tagen nicht auf den Kurs zugegriffen hat. Wer den Kurs nie geöffnet hat, gilt als inaktiv, sobald die Einschreibung älter als 14 Tage ist (AK2).
- Sammelaktion: eine Nachricht an die ausgewählten Teilnehmenden über die Mitteilungsfunktion des Kerns, ohne JavaScript bedienbar (AK2).
- Zugriff nur mit `report/ltqprogress:view` und `moodle/course:viewparticipants`; sonst die Berechtigungsfehlermeldung des Kerns (AK3).
- Erreichbar in zwei Klicks von der Kursseite: „Berichte“, dann „Kursfortschritt“ (AK4).
- Web Service `report_ltqprogress_get_course_progress`, Ereignis `\report_ltqprogress\event\report_viewed`.

## Regeln der Berechnung

| Spalte | Regel |
|---|---|
| Teilnehmende | aktiv Eingeschriebene mit `moodle/course:isincompletionreports`, wie in den Berichten des Kerns. Bei getrennten Gruppen sehen Lehrende ohne `moodle/site:accessallgroups` nur die Mitglieder der eigenen Gruppen. |
| Abschluss | abgeschlossene Aktivitäten geteilt durch alle Aktivitäten mit Abschlussverfolgung, abgerundet. „Abgeschlossen“ und „Abgeschlossen (bestanden)“ zählen, „nicht bestanden“ nicht. Ohne Abschlussverfolgung bleibt die Spalte leer. |
| Offene Abgaben | sichtbare Aufgaben (`mod_assign`), die eine Abgabe erwarten, deren Abgabezeitraum begonnen hat, die die Person wegen Gruppe, Gruppierung oder Profilfeld erreichen kann und die sie nicht eingereicht hat. Ein Entwurf ist keine Abgabe. Bei Teamabgaben zählt die Abgabe des Teams. |
| Letzter Zugriff | letzter Zugriff auf den Kurs aus `user_lastaccess`. |

## Grenzen

- Die Abschlussquote rechnet für alle Teilnehmenden mit derselben Zahl von Aktivitäten. Aktivitäten, die eine Person wegen einer Voraussetzung nicht sieht, zählen mit.
- Fristverlängerungen, Überschreibungen und weitere Versuche von `mod_assign` werden nicht ausgewertet; die Fälligkeit spielt für „offen“ keine Rolle.
- Die Grenze von 14 Tagen ist fest.
- Die Tabelle zeigt 50 Personen je Seite; die Auswahl für die Nachricht gilt je Seite. Der Web Service liefert alle Zeilen ohne Seiten.
- Der Bericht ist regelbasiert und enthält keine Prognose (ADR-0008).

## Datenschutz

Das Plugin speichert keine personenbezogenen Daten (Muster P0). Nachrichten versendet und speichert die Mitteilungsfunktion des Kerns. Ob der Bericht mit letztem Zugriff und Inaktivität eine Mitbestimmung auslöst, entscheidet der Betreiber; der Feature-Schlüssel `report_ltqprogress` schaltet den Bericht für die Instanz aus.

## Abhängigkeiten

- `local_ltqconsole` (hart): Feature-Schlüssel `report_ltqprogress`, ab Werk aus (der Bericht zeigt letzten Zugriff und Inaktivität je Person, OP-7.N23-03), nur auf Instanzebene.

## Tests

- PHPUnit: `tests/local/collector_test.php`, `tests/local/messenger_test.php`, `tests/external/get_course_progress_test.php`, `tests/lifecycle_test.php`.
- Behat: `tests/behat/report.feature`, `tests/behat/accessibility.feature` (JavaScript, axe).
