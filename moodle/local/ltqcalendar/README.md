# local_ltqcalendar: Kalender-Abo

Lernende und Lehrende abonnieren die Fristen und Termine aller ihrer Kurse in dem Kalender, den sie ohnehin nutzen (US-E09-003). Das Plugin ergänzt den Kalender des Kerns um eine eigene Abo-Adresse, deren Schlüssel die Person jederzeit selbst ersetzen kann. Ein neues Passwort beendet die Adresse, wie beim Export des Kerns. Der Kern leitet seinen Export-Schlüssel aus dem Passwort-Hash ab und kennt kein Zurücksetzen je Person (F-D16). Termine, Sichtbarkeit und Rechte kommen unverändert aus der Calendar API des Kerns.

Stand: Version 0.1.0, Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001) für den Feature-Schlüssel `local_ltqcalendar`.
- Ordner nach `public/local/ltqcalendar` kopieren und `php admin/cli/upgrade.php` ausführen. Keine Einstellungsseite.

## Aufruf

- **Kalender des Kerns:** Auf `/calendar/view.php` steht in der Kopfzeile der Seite der Link „In der Kalender-App abonnieren“ (Hook `core\hook\output\before_http_headers`, Kopfaktion der Seite). Er führt zur Seite des Abos (Klick 1).
- **Seite „Kalender abonnieren“:** `/local/ltqcalendar/index.php`. Der Knopf „Abo-Adresse erzeugen“ erzeugt die Adresse (Klick 2, AK1). Die Seite zeigt die Adresse in einem Feld mit Knopf „Adresse kopieren“ und Anleitungen für Apple Kalender, Google Kalender, Outlook und Thunderbird. Erzeugen und Ersetzen funktionieren ohne JavaScript; nur das Kopieren per Knopf braucht JavaScript, das Feld bleibt ohne JavaScript markierbar.
- **Abruf:** `/local/ltqcalendar/export.php?token=<Schlüssel>` liefert den Kalender im iCalendar-Format, ohne Sitzung.

Ohne Flag auf Instanzebene, für Gäste und ohne das Recht `local/ltqcalendar:subscribe` (Archetyp `user`, Systemkontext) fehlt der Link ohne Fehler; die Seite meldet `featuredisabled` bzw. die Rechte-Ausnahme des Kerns, und jede Abo-Adresse liefert keine Daten.

## Regeln

- **Schlüssel:** 32 Zufallsbytes aus `random_bytes()`, als 64 Hexadezimalzeichen. Die Tabelle `local_ltqcalendar_token` speichert nur den SHA-256 des Schlüssels. Deshalb zeigt die Seite die Adresse genau einmal, in der Antwort auf die Anfrage, die sie erzeugt hat. Wer die Adresse verlegt hat, erzeugt eine neue.
- **Ersetzen (AK3):** Ein neuer Schlüssel ersetzt den alten in derselben Transaktion. Die alte Adresse antwortet danach mit Status 404 und ohne Daten.
- **Abruf ohne Daten:** Dieselbe Antwort (404, kein Hinweis auf den Grund) bei fehlerhaftem, ersetztem oder unbekanntem Schlüssel, bei gelöschtem, gesperrtem oder nicht bestätigtem Konto, bei der Anmeldeart `nologin`, ohne das Recht und bei ausgeschaltetem Flag.
- **Inhalt (AK2):** dieselbe Auswahl wie der Export des Kerns für „alle Termine“: Termine der Person, ihrer Gruppen, ihrer Kurse, der Kursbereiche und der Website. Termine von Aktivitäten, die die Person nicht sehen darf (`cm_info::$uservisible`), fehlen. Zeitraum aus den Einstellungen des Kerns `calendar_exportlookback` und `calendar_exportlookahead` (Standard 5 Tage zurück, 365 Tage voraus).
- **Zeitzone:** Beginn und Ende stehen in UTC (`DTSTART`, `DTEND` mit `Z`); die Kalender-Anwendung zeigt sie in der Zeitzone des Geräts.
- **Link zur Aktivität:** steht als letzte Zeile in der Beschreibung des Termins, bei Aktivitäten die Adresse der Aktivität, sonst die Tagesansicht des Kalenders. Die iCalendar-Bibliothek des Kerns (Bennu) nimmt in der Eigenschaft `URL` nur `http` und kein `https` an (Zweig MOODLE_503_STABLE, Pfad public/lib/bennu/iCalendar_rfc2445.php), deshalb setzt das Plugin diese Eigenschaft nicht.
- **Letzter Abruf:** `timelastused` wird höchstens einmal je Stunde geschrieben. Das begrenzt die Last und die gespeicherte Genauigkeit.
- **Export des Kerns:** bleibt unverändert und unabhängig. Die Einstellung `enablecalendarexport` des Kerns schaltet nur den Export des Kerns; dieses Plugin schaltet der Feature-Schlüssel.

## Schnittstellen

- **Web Service** `local_ltqcalendar_reset_token` (Schreibzugriff, AJAX, Recht `local/ltqcalendar:subscribe`): erzeugt für die aufrufende Person eine neue Abo-Adresse und gibt `url` und `timecreated` zurück. Keine Parameter, immer nur die eigene Person.
- **Ereignis** `\local_ltqcalendar\event\token_reset` (crud `u`, Nutzerkontext, `relateduserid`): bei jeder neuen Adresse. Ohne `other`, ohne Schlüssel und ohne Hash.
- **Feature-Schlüssel** `local_ltqcalendar`: an als Standard, nur auf Instanzebene schaltbar, weil ein Abo zu einer Person gehört und alle ihre Kurse umfasst. Die Konsole zählt die gespeicherten Abos.

## Datenschutz

Privacy Provider nach Muster P2: eine Zeile je Person mit Hash des Schlüssels, Zeitpunkt der Erzeugung und Zeitpunkt des letzten Abrufs (auf die Stunde genau). Der Export enthält die beiden Zeitpunkte und nie den Hash. Eine Löschanfrage und das Löschen des Kontos (Ereignis `user_deleted`) entfernen die Zeile; die Adresse funktioniert danach nicht mehr. Die Termine selbst sind Daten des Kerns (`core_calendar`).

Die Abo-Adresse enthält den Schlüssel als Parameter, wie beim Export des Kerns, weil Kalender-Anwendungen nur eine Adresse abrufen können. Sie steht damit im Zugriffsprotokoll des Webservers. Die Antwort trägt `Cache-Control: no-store`, `X-Robots-Tag: noindex` und `Referrer-Policy: no-referrer`.

## Deinstallation

Der Kern entfernt Tabelle, Recht und Web Service; das Plugin entfernt die Flags der Steuerkonsole (`lifecycle::purge()`). Alle Abo-Adressen des Plugins liefern danach nichts mehr. Der Export des Kerns bleibt.

## Upstream

Das Zurücksetzen des Export-Schlüssels je Person ist als Vorschlag für den Kern vorbereitet (OP-5.DA-10). Übernimmt der Kern es, entfällt die Tabelle und das Plugin wird zurückgebaut.

## Tests

- PHPUnit: `tests/local/token_test.php` (Schlüssel, Hash, Ersetzen, Ereignis, letzter Abruf, Löschen des Kontos), `tests/local/feed_test.php` (Inhalt, Zeiten in UTC, Link, verborgene Aktivität, Zeitraum, Zugriff über den Schlüssel, gesperrte Konten, Flag, Recht), `tests/external/reset_token_test.php`, `tests/privacy/provider_test.php`, `tests/lifecycle_test.php` (Installation, Flag, Deinstallation, Link im Kalender).
- Behat: `tests/behat/subscribe.feature` (ohne JavaScript: zwei Klicks, einmalige Anzeige, Ersetzen, Flag aus, Gast), `tests/behat/accessibility.feature` (mit JavaScript und axe, auch bei 320 Pixeln, Kopieren).
- CI-Matrix mit sechs Einträgen (Moodle 5.1 bis 5.3, PostgreSQL und MariaDB).

Stand der Ausführung: siehe [QA-Bericht](../../../docs/qa/berichte/local_ltqcalendar-0.1.0-qa-bericht.md).
