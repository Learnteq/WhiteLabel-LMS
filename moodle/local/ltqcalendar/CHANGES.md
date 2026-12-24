# Änderungen local_ltqcalendar

## 0.1.0 (unveröffentlicht)

- Kalender-Abo mit eigenem, ersetzbarem Schlüssel (US-E09-003, F-D16): Seite „Kalender abonnieren“ mit einmaliger Anzeige der Abo-Adresse, Knopf zum Kopieren und Anleitungen für Apple Kalender, Google Kalender, Outlook und Thunderbird; Erzeugen und Ersetzen ohne JavaScript.
- Link „In der Kalender-App abonnieren“ in der Kopfzeile des Kalenders des Kerns (Hook `core\hook\output\before_http_headers`), damit die Adresse in zwei Klicks erreichbar ist (AK1).
- Abruf `/local/ltqcalendar/export.php` im iCalendar-Format ohne Sitzung: Auswahl wie der Export des Kerns für „alle Termine“, Zeiten in UTC, Link zur Aktivität in der Beschreibung, Zeitraum aus den Einstellungen des Kerns (AK2).
- Tabelle `local_ltqcalendar_token` mit dem SHA-256 des Schlüssels; nach dem Ersetzen, bei gesperrtem Konto, ohne Recht und bei ausgeschaltetem Flag liefert die Adresse Status 404 ohne Daten (AK3).
- Web Service `local_ltqcalendar_reset_token`, Ereignis `token_reset`, Recht `local/ltqcalendar:subscribe`, Privacy Provider (Muster P2), Bereinigung beim Löschen des Kontos.
- Feature-Flag `local_ltqcalendar` auf Instanzebene (harte Abhängigkeit `local_ltqconsole`), Deinstallation mit Entfernen der Flags.
- Nach dem unabhängigen Review (Runde 2): Weiterleitung nach dem Erzeugen und Ersetzen, damit ein Neuladen der Seite die Adresse nicht erneut ersetzt; kein Abruf für Konten, deren Anmeldeverfahren ausgeschaltet ist; Status 404 statt eines leeren Kalenders, wenn die iCalendar-Bibliothek des Kerns die Ausgabe verweigert.
- Tests: PHPUnit und Behat (ohne JavaScript und Barrierefreiheit mit axe); CI-Matrix mit sechs Einträgen.
