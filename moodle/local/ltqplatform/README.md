# local_ltqplatform: Plattformanbindung (SaaS-Brücke)

Brücke zwischen einer SaaS-Instanz und der Plattform: Warnstufen der Paketgrenzen in der Instanz (US-E22-002), Anmeldung von Prüfungsterminen beim Kapazitätsplaner im Testformular (US-E23-014), Hinweise der Plattform für die Administration und Plattform-Metriken für `tool_ltqmetrics` (OP-7.M03). Das Plugin wird bei Selbsthosting nicht installiert; nichts im Kern oder in anderen Plugins hängt davon ab.

Stand: Version 0.1.0 (Inkrement 7, Schritt 3a), Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001), siehe Abschnitt Abhängigkeiten.
- **Weiche Abhängigkeit:** `tool_ltqmetrics`; ohne das Plugin fehlen nur die Plattform-Metriken.
- Ordner nach `public/local/ltqplatform` kopieren und `php admin/cli/upgrade.php` ausführen.

Ohne Werte der Plattform bleibt das Plugin wirkungslos: keine Grenzen, kein Abschnitt im Testformular, keine Hinweise. Die Feature-Flags sind eingeschaltet, wirken aber erst, wenn die Plattform Daten liefert.

## Einstellungen (07, Abschnitt 8.2)

Die Plattform setzt die Werte als erzwungene Einstellungen in `config.php`. **Nur erzwungene Werte wirken:** Werte in der Datenbank (etwa von einer Admin des Kunden mit `moodle/site:config` gespeichert) liest das Plugin nicht, damit niemand in der Instanz die Adresse des Planers umlenken und so das Instanz-Token abgreifen oder die Paketwerte ändern kann (QA-L0.1.0-004). Die Einstellungsseite zeigt die erzwungenen Werte nur an (ohne Eingabefelder, vom Token nur, ob es lesbar ist). Einzige Ausnahme ist die Behat-Testseite, die keine `config.php` der Plattform hat.

```php
$CFG->forced_plugin_settings['local_ltqplatform'] = [
    'instanceid' => '0f8fad5b-d9cb-469f-a165-70867728950e',
    'capacityapiurl' => 'https://capacity.platform.internal',
    'tokenfile' => '/run/secrets/ltq-instance-token',
    'portalurl' => 'https://portal.example.org/instances/0f8fad5b',
    'limits' => '{"schemaVersion":"1.0.0","limits":{"users":{"max":1000,"warnAt":[80,100]},"courses":{"max":500}}}',
    'notices' => '{"schemaVersion":"1.0.0","notices":[]}',
];
```

| Schlüssel | Inhalt |
|---|---|
| `instanceid` | UUID der Instanz in der Kontrollebene |
| `capacityapiurl` | Basisadresse der Kapazitäts-API `ltq-capacity` v1, nur `https://` ohne Zugangsdaten in der Adresse (07, Abschnitt 8.5). Weil die Adresse nur erzwungen gesetzt werden kann, überspringt der Aufruf die Host-Sperrliste des Kerns für clusterinterne Adressen. |
| `tokenfile` | Pfad zur eingehängten Datei mit dem Instanz-Token (erste nicht leere Zeile, höchstens 4 KiB). Das Token steht nie in Datenbank, Preset, Ausgabe, Log oder Export; die Einstellungsseite zeigt nur, ob es lesbar ist. |
| `portalurl` | HTTPS-Adresse der Paketverwaltung im Kundenportal (optional, in 07 Abschnitt 8.2 nachgetragen); Hinweis und Nutzungsseite verlinken dorthin |
| `limits` | Paketgrenzen nach `ltq-limits` 1.0 (07, Abschnitt 8.3) |
| `notices` | Hinweise der Plattform (Format unten) |
| `examthreshold` | Schwellwert der Prüfungsanmeldung aus der Paketdefinition, Standard 300 (US-E23-014) |
| `examleadhours` | angezeigte Vorlaufzeit aus der Paketdefinition, Standard 48 Stunden; geprüft wird sie vom Kapazitätsplaner |

`readonly` (Nur-Lese-Modus, 04 Abschnitt 5.5) ist in 0.1.0 nicht umgesetzt (Spike A-5.S06).

## Paketgrenzen und Warnstufen (US-E22-002)

- Die geplante Aufgabe `refresh_limits` (alle 10 Minuten) zählt Konten und Kurse, vergleicht sie mit `limits`, speichert erreichte Stufen in `local_ltqplatform_limit`, löst `\local_ltqplatform\event\limit_reached` aus und benachrichtigt einmal je neu erreichter Stufe im System und per E-Mail (Nachrichtenanbieter `limitwarning`, Empfänger: Website-Admins und Inhaber von `local/ltqplatform:viewlimits` im Systemkontext, je Empfänger in dessen Sprache und Zeitzone). Konnte keine Nachricht zugestellt werden (kein Empfänger, Fehler der Nachrichten-API), wiederholt der nächste Lauf die Benachrichtigung.
- Eine Stufe gilt erst als aufgehoben, wenn die Nutzung 5 Prozentpunkte darunter liegt (bei der Stufe 80 % also unter 75 %); eine um die Grenze pendelnde Nutzung meldet sich deshalb nicht bei jedem Lauf. Wird eine aufgehobene Stufe innerhalb von 7 Tagen nach der letzten Nachricht erneut erreicht, wird sie gespeichert und löst das Ereignis aus, aber keine neue Nachricht. Bei der Zählweise `active_month` fällt die Nutzung am Monatsanfang; eine im neuen Monat wieder erreichte Stufe meldet sich erneut, weil sie eine neue Abrechnungsperiode betrifft.
- Zählweise `count` für `users`: `accounts_not_suspended` (Standard: nicht gelöscht, nicht gesperrt, ohne Gast), `accounts` (nicht gelöscht) oder `active_month` (Zugriff im laufenden Kalendermonat, AK3). Damit wird eine Entscheidung zu OP-5.SD-06 ohne Codeänderung umgesetzt.
- Grenzen, die die Plattform misst (Speicher), tragen ihren Wert im Feld `used`, zum Beispiel `"storageGb": {"max": 200, "used": 150.5}`. Ohne `used` entfällt die Grenze in der Instanz.
- `warnAt` legt die Stufen fest (Standard `[80, 100]`, ganze Zahlen von 1 bis 1000). Eine Stufe gilt ab genau ihrem Prozentwert.
- **Hinweis (Banner):** Über den Hook `core\hook\output\before_standard_top_of_body_html_generation`, nur für `local/ltqplatform:viewlimits`, nie auf Seiten mit den Layouts `login`, `maintenance`, `embedded`, `popup`, `frametop`, `print`, `redirect`, `secure` und nicht für Gäste. Je Grenze ein Hinweis mit Nutzung, Link zur Seite „Paketnutzung“ und, falls gesetzt, zum Kundenportal; die höchste Stufe steht zuerst. „Ausblenden“ blendet die erreichte Stufe für die Person aus (Nutzerpräferenz `local_ltqplatform_dismissed`), bis eine höhere Stufe erreicht oder die Stufe nach dem Aufheben erneut erreicht wird. Das Ausblenden funktioniert ohne JavaScript über ein Formular.
- Ein kleines AMD-Modul (`local_ltqplatform/banner`) verschiebt den Hinweis in den Benachrichtigungsbereich der Seite (`#user-notifications`), weil der Anfang des Seitenkörpers unter der fixierten Navigationsleiste liegt. Ohne JavaScript bleibt er oben mit Abstand zur Leiste; läuft das Modul nicht (etwa nach einem Fehler eines anderen Moduls), erscheint er dort nach drei Sekunden.
- **Kosten je Seite:** Rechteprüfung, Feature-Flag aus dem Cache der Konsole und ein Zugriff auf den Anwendungscache `local_ltqplatform/status`. Ändert sich `limits` in `config.php`, erkennt der Hinweis das an einer Prüfsumme, baut den Stand aus der Tabelle (eine Abfrage) und plant eine Neuberechnung als Ad-hoc-Aufgabe ein; eine Seite zählt nie selbst.
- Seite „Paketnutzung“ (`/local/ltqplatform/limits.php`, Website-Administration, Plugins, Lokale Plugins, Plattformanbindung) mit Tabelle und „Jetzt berechnen“ (nur `moodle/site:config`).
- CLI für den Betreiber nach einem Paketwechsel:

```bash
php public/local/ltqplatform/cli/refresh.php --json
```

Ausgabe nach `ltq-cli-result` 1.0.0; Exit-Codes 0 (Erfolg), 1 (Problem in `limits`), 4 (ungültiger Aufruf).

## Prüfungsanmeldung im Testformular (US-E23-014)

- Abschnitt „Prüfungskapazität“ in den Einstellungen von Tests über die Callbacks `coursemodule_standard_elements`, `coursemodule_validation` und `coursemodule_edit_post_actions` (`lib.php`). Er erscheint nur für Tests, wenn `instanceid`, `capacityapiurl` und `tokenfile` gesetzt sind, das Flag `local_ltqplatform:examreservation` an ist und die Person `local/ltqplatform:reserveexam` hat (Standard: Lehrende mit Bearbeitungsrecht, Manager).
- Felder: Anmelden ja/nein, Beginn, Dauer in Minuten (1 bis 1440), erwartete Teilnehmende (ab Schwellwert, höchstens 100.000). Das Formular lehnt nur falsche Eingaben ab, nie die Antwort des Planers: Der Test bleibt immer speicherbar (AK2).
- **Unveränderte Werte** einer Anmeldung werden weder geprüft noch erneut gesendet, auch nicht nach einer Anhebung des Schwellwerts; das Speichern des Tests für eine andere Änderung (Name, Bewertung) ruft den Planer nicht auf und benachrichtigt nicht erneut. Nicht bestätigte Anmeldungen wiederholt nur die Aufgabe `sync_reservations`.
- **Sperre während der Prüfung:** Von 30 Minuten vor Beginn bis 30 Minuten nach dem Ende (dem Fenster, in dem die Plattform Kapazität vorhält) zeigt der Abschnitt nur den Stand und einen Hinweis; die Anmeldung lässt sich weder ändern noch zurückziehen, der Test bleibt speicherbar. Danach zeigt der Abschnitt den vergangenen Termin, das Kontrollkästchen ist aus, und ein neuer Termin kann angemeldet werden; ein vergangener Termin wird nicht storniert.
- **Drosselung:** Höchstens eine Anfrage je Test in 30 Sekunden. Eine Änderung kurz nach der letzten Anfrage wird gespeichert (Stand „nicht bestätigt“, Hinweis „noch nicht gesendet“) und von der Ad-hoc-Aufgabe `send_reservation` gesendet, ohne Nachricht an die Administration.
- Nach dem Speichern sendet die Instanz an `POST {capacityapiurl}/v1/instances/{instanceid}/exam-reservations` nur `reference` (zufällige UUID), `start`, `durationMinutes` und `participants` mit `Authorization: Bearer <Token>` (07, Abschnitt 8.5; ADR-0020 Nr. 6). Kurs, Test und Personen verlassen die Instanz nicht. Zeitlimit 5 Sekunden, keine Weiterleitungen.
- Antworten: 201 bestätigt (Reservierungs-ID), 409 abgelehnt mit höchster reservierbarer Zahl, frühestem Beginn und Grund (`leadtime`, `quota`, `capacity`), 401 oder 403 und alles andere „nicht bestätigt“. Eine Ablehnung oder fehlende Bestätigung erscheint als Benachrichtigung nach dem Speichern (Live-Region) und als Stand im Abschnitt; das Kontrollkästchen verweist per `aria-describedby` auf den Stand (`role="status"`). Die Administration erhält eine Nachricht (Anbieter `examcapacity`), bei gleichbleibendem Ergebnis nicht erneut.
- Die geplante Aufgabe `sync_reservations` (alle 15 Minuten) sendet nicht bestätigte Anmeldungen künftiger Prüfungen erneut, mit derselben Referenz.
- Änderung von Termin oder Anzahl storniert die alte Reservierung (`DELETE`, Ad-hoc-Aufgabe `cancel_reservation`) und sendet eine neue Referenz; Ausschalten zieht die Anmeldung zurück (Stand „zurückgezogen“). Storniert wird mit der Reservierungs-ID (`DELETE .../exam-reservations/{reservationId}`) oder, wenn eine Anfrage ohne eindeutige Antwort blieb (Zeitüberschreitung, Stand „angefragt“ oder „nicht bestätigt“), mit der Referenz (`DELETE .../exam-reservations?reference={uuid}`, Vertragsergänzung in 07 Abschnitt 8.5, OP-7.L02), damit beim Planer keine verwaiste Reservierung das Kontingent belegt. 200, 202, 204, 404 und 410 gelten als erledigt; sonst wiederholt der Aufgabenverwalter des Kerns.
- Löschen des Tests (`\core\event\course_module_deleted`) oder des Kurses (Hook `core_course\hook\before_course_deleted`) löscht die Anmeldung und storniert sie beim Planer. Die Aufgabe `cleanup` löscht Anmeldungen 90 Tage nach dem Ende der Prüfung, verwaiste Anmeldungen und aufgehobene Warnstufen nach einem Jahr (07, Abschnitt 5).
- Ereignisse `exam_capacity_requested` und `exam_capacity_answered` (07, Abschnitt 7.2).
- Die Deinstallation versucht, Reservierungen noch nicht vorbeigegangener Prüfungen beim Planer zu stornieren (höchstens 20, Abbruch beim ersten Fehler); ein Fehler verhindert die Deinstallation nicht.
- Auf der Behat-Testseite simuliert das Plugin den Planer (Einstellung `behatplanneranswer`: `confirm`, `reject`, `unreachable`); außerhalb von Behat wird sie nie gelesen.

## Hinweise der Plattform

Die Plattform liefert Hinweise in der Einstellung `notices`:

```json
{"schemaVersion": "1.0.0", "notices": [
  {"id": "release-2027-03", "date": "2027-03-01", "title": {"de": "Neuer Kurseditor", "en": "New course editor"},
   "body": {"de": "Der Kurseditor zeigt ...", "en": "The course editor shows ..."}, "url": "https://docs.example.org/release"}
]}
```

- Kennungen `[a-z0-9][a-z0-9._-]{0,39}` (Punkte erlaubt, etwa `release-5.3`), höchstens 20 Hinweise, Titel bis 200, Text bis 2.000 Zeichen, nur Klartext (Ausgabe escaped, Absätze durch Leerzeilen), Adressen nur HTTPS. Texte je Sprache mit Rückfall auf die Basissprache, Englisch und den ersten Text.
- Inhaber von `local/ltqplatform:viewnotices` sehen im Hinweisbereich die Zahl ungelesener Hinweise und lesen sie unter `/local/ltqplatform/notices.php`. „Als gelesen markieren“ speichert den Stand nur als Präferenz der Person (`local_ltqplatform_noticesread`), ohne Bericht über einzelne Personen (ADR-0007).
- **Erweiterbarkeit für US-E23-016 (R2):** Das Feld `audience` ist reserviert (0.1.0 kennt nur `admins`); Hinweise für alle Rollen, höchstens fünf je Rolle, Schließen per Escape mit Rückkehr des Fokus und das Abschalten durch die Admin folgen mit US-E23-016 (Kern-Nutzertouren oder eigener Dialog). Das Flag `local_ltqplatform:notices` schaltet die Hinweise schon jetzt ab.

## Plattform-Metriken (OP-7.M03)

Über den Hook `\tool_ltqmetrics\hook\metrics_collection` (in `db/hooks.php` registriert; ohne `tool_ltqmetrics` existiert die Hook-Klasse nicht und der Callback läuft nie):

| Metrik | Labels | Bedeutung |
|---|---|---|
| `ltq_limit_usage_ratio` | `limit` | Nutzung je gemessener Grenze als Verhältnis, 1 entspricht 100 % |
| `ltq_exam_reserved_participants` | `window_start` (volle Stunde, ISO 8601 UTC) | bestätigte Prüfungsteilnehmende der nächsten 7 Tage je Stunde des Beginns |

Keine Personen-, Kurs- oder Testbezüge; höchstens 3 plus 168 Reihen. Das Flag `local_ltqplatform:limits` schaltet die erste Metrik ab.

## Web Services (07, Abschnitt 6.2)

| Funktion | Typ | Recht | Dienst |
|---|---|---|---|
| `local_ltqplatform_get_limit_status` | lesen | `local/ltqplatform:viewlimits` (System) | AJAX |
| `local_ltqplatform_request_exam_capacity` | schreiben | `local/ltqplatform:reserveexam` (Modul, nur Tests) | AJAX |

Beide prüfen Kontext, Recht und Flag (`featuredisabled` der Konsole). Im MVP ruft die Plattform keine Web Services der Instanz auf (07, Abschnitt 6.1); Grenzen und Hinweise kommen als erzwungene Einstellungen, die Prüfungstermine per Aufruf an den Planer. Der Dienst `ltq_platform` für einen Dienstnutzer der Plattform bleibt für R2 reserviert und ist nicht angelegt.

## Feature-Flags (ADR-0013)

| Schlüssel | Ebenen | Standard |
|---|---|---|
| `local_ltqplatform:limits` | System | an |
| `local_ltqplatform:examreservation` | System, Kategorie, Kurs | an |
| `local_ltqplatform:notices` | System | an |

## Abhängigkeiten

Die Gesamtarchitektur nennt die Abhängigkeit zu `local_ltqconsole` hart; sie bleibt hart: Das Plugin wird nur im SaaS installiert, wo die Konsole zum MVP-Kern gehört; jede Funktion muss nach ADR-0013 über den Flag-Dienst schaltbar sein, die Web Services melden `featuredisabled` der Konsole, und die Deinstallation räumt Flags über `\local_ltqconsole\api\lifecycle::purge()` auf. Eine weiche Kopplung wie bei `tool_ltqmetrics` (das auch beim Selbsthosting läuft) brächte zweite Code-Pfade ohne Einsatzfall. `tool_ltqmetrics` ist weich gekoppelt.

## Datenschutz

- `local_ltqplatform_examres.userid` (anmeldende Person): Export im Modulkontext, Löschung setzt die Kennung auf 0, die Anmeldung bleibt für den Betrieb (07, Abschnitt 5); das Ereignis `user_deleted` tut dasselbe.
- Präferenzen `local_ltqplatform_dismissed` und `local_ltqplatform_noticesread`: Export als Nutzerpräferenz.
- Kapazitätsplaner als externer Ort deklariert (Referenz, Beginn, Dauer, Anzahl, ohne Personenbezug).
- `local_ltqplatform_limit` enthält keine Personendaten.

## Tests

```bash
vendor/bin/phpunit --testsuite local_ltqplatform_testsuite
vendor/bin/behat --config <behat.yml> --tags="@local_ltqplatform&&~@javascript"
```

Die Tests nehmen keine Zahlen aus den Standardwerten einer Moodle-Version an (Konten und Kurse werden relativ zum Bestand der Testseite gezählt) und setzen weder `theme_ltq` noch `tool_ltqmetrics` voraus; die Tests mit `tool_ltqmetrics` werden ohne das Plugin übersprungen. Die Szenarien mit `@javascript @accessibility` laufen in der CI. Die Szenarien setzen kein festes Datum, sondern übernehmen den vorgeschlagenen Beginn des Formulars (drei Tage voraus).

## Bekannte Grenzen in 0.1.0

- US-E22-002 AK2 (keine neuen Konten bei 100 %) ist in 0.1.0 **nicht erfüllt**, die Instanz warnt nur. 04 Abschnitt 9.2 weist die drei Stellschrauben (Selbstregistrierung aus, automatische Kontoanlage der Authentifizierungs-Plugins aus, `moodle/user:create` für Nicht-Admins verboten) `local_ltqplatform` zu. Geplant sind sie als Position „Erweiterung `local_ltqplatform`“ (04 Abschnitt 15: Sperre der Kontoanlage, US-E22-004) nach Spike A-5.S07, der klärt, ob damit alle Wege der Kontoanlage abgedeckt sind. Die Abweichung braucht die Risikoakzeptanz der Produktleitung (OP-7.L03).
- US-E22-002 AK3 (Abrechnung aktiver Nutzer im Portal) und US-E23-014 AK1 und AK3 (Pods, Update-Sperre) liegen in der Plattform.
- Die Anfrage an den Planer läuft beim Speichern synchron (höchstens 5 Sekunden, höchstens eine je Test in 30 Sekunden).
- Eine abgelehnte Anmeldung wird mit unveränderten Werten nicht erneut gesendet; Lehrende ändern Termin oder Anzahl.
- Die Stornierung über die Referenz setzt die Vertragsergänzung beim Planer voraus (OP-7.L02). Reservierungen, die die Deinstallation nicht stornieren konnte, bleiben bis zum Termin beim Planer; die Bereinigung liegt beim Betreiber (OP-7.L02).
- Wiederherstellung aus Sicherung und Duplizieren übernehmen keine Anmeldung.
- Der Nur-Lese-Modus (`readonly`) folgt nach Spike A-5.S06.
