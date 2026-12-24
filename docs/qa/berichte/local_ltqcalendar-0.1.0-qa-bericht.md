# QA-Bericht local_ltqcalendar 0.1.0

- Release: `local_ltqcalendar` 0.1.0 (Version 2026122200, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement 22, Schritt 3c (Steuern und Nachweise, Must, R1.5), kein Release · Datum: 2026-12-22
- Umfang: `moodle/local/ltqcalendar` (neu), CI-Workflow `.github/workflows/moodle-ci.yml` (sechs Einträge für `local/ltqcalendar`), Phase 7, Register offener Punkte; Story US-E09-003 (Termine im eigenen Kalender abonnieren), Befund F-D16 aus Phase 5 (Export-Schlüssel des Kerns nicht je Person rücksetzbar)
- Testumgebung: keine. Auf dem Entwicklungsrechner dieser Runde gibt es weder eine Moodle-Installation noch eine Datenbank; die CI startet seit dem 2026-12-21 nicht (`startup_failure` ohne Jobs, OP-7.N22-02). Verfügbar war nur PHP 8.4.28 auf der Kommandozeile.
- Verantwortlich: Entwicklung (Runde 1). Reviews, CI-Matrix und Produktleitung stehen aus.

## 1 Zusammenfassung

Freigabe: nein. Offene Befunde: kritisch 0, hoch 0, mittel 0, niedrig 0 (ein Hinweis offen). Diese Zahlen sagen nichts über die Qualität aus, weil bisher kein Test gelaufen ist. Ausgeführt ist nur die Syntaxprüfung aller PHP-Dateien und der Abgleich der Sprachschlüssel. PHPUnit, Behat, axe, phpcs, PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, Leistung und Sicherheitsprüfung sind **nicht gelaufen**. Der Merge ist erst nach grüner CI und den beiden Reviews möglich (OP-7.N22-CI, OP-7.N22-01).

Die Kern-Schnittstellen, die das Plugin nutzt, sind am Quelltext des Kerns in den Zweigen MOODLE_501_STABLE und MOODLE_503_STABLE gelesen, nicht ausgeführt:

- public/calendar/export_execute.php (in beiden Zweigen gleich): Auswahl der Termine für „alle Termine“, Aufruf von `calendar_get_legacy_events()`, Prüfung `uservisible`, Aufbau der iCalendar-Einträge; das Plugin übernimmt diese Schritte.
- public/calendar/lib.php: `calendar_get_export_token()` (F-D16 bestätigt), `calendar_event::__get()` und `get_description()`.
- public/lib/bennu/iCalendar_rfc2445.php: Die Eigenschaft `URL` nimmt nur die Schemata `ftp`, `http`, `ldap` und weitere an, nicht `https`. Deshalb steht der Link zur Aktivität in der Beschreibung des Termins.
- public/lib/bennu/iCalendar_components.php: ein Kalender ohne Termine ist gültig (`VERSION` hat einen Standardwert).
- public/lib/classes/hook/output/before_http_headers.php, public/lib/classes/output/core_renderer.php (`header()` löst den Hook vor der Ausgabe aus, `full_header()` liest die Kopfaktionen) und public/lib/pagelib.php (`add_header_action()`), in beiden Zweigen vorhanden.
- public/lib/amd/src/copy_to_clipboard.js: Das Modul muss von der Seite geladen werden; die Seite lädt es.
- public/lib/testing/generator/data_generator.php: `create_event()` prüft das Recht der aktuellen Person; die Testbasis legt Termine als Administrator an.

## 2 Ergebnisse je Testart (Q-REL-00)

| Testart | Umfang | Ergebnis | Kennzahlen | Protokoll |
|---|---|---|---|---|
| Unit | PHPUnit `token_test`, `feed_test`, `reset_token_test`, `provider_test`, `lifecycle_test` (27 Testmethoden, eine mit vier Datensätzen) | nicht gelaufen | keine | keine Testumgebung, OP-7.N22-CI |
| Integration | CI-Matrix: Moodle 5.1 bis 5.3 mit PostgreSQL 17 (mit `theme_ltq` und `local_ltqconsole`) und MariaDB 11.4 (mit `local_ltqconsole`) | nicht gelaufen | keine | CI startet nicht, OP-7.N22-02 |
| End-to-End | Behat `subscribe.feature` (4 Szenarien ohne JavaScript), `accessibility.feature` (2 Szenarien mit JavaScript und axe) | nicht gelaufen | keine | OP-7.N22-CI |
| Performance | kein eigener Leistungstest; der Abruf kostet so viel wie der Export des Kerns | nicht gelaufen | keine | OP-7.N22-04 |
| Sicherheit | Review des eigenen Codes durch die Entwicklung (kein unabhängiges Review), siehe Abschnitt 2.1 | nur Durchsicht | keine | OP-7.N22-01 |
| Statisch | `php -l` für alle 26 PHP-Dateien; Sprachschlüssel Englisch und Deutsch gleich und sortiert; alle Schlüssel der Vorlage vorhanden; Zeilenlänge höchstens 132 Zeichen | grün | 26 Dateien, 0 Fehler | lokal, PHP 8.4.28 |

### 2.1 Durchsicht Sicherheit und Datenschutz (Entwicklung, ohne Ausführung)

- Der Schlüssel hat 256 Bit aus `random_bytes()`; gespeichert wird nur der SHA-256. Ein Abzug der Datenbank gibt keine gültige Adresse preis.
- Die Suche nach dem Schlüssel läuft über den Hash und einen eindeutigen Index, nicht über einen Zeichenvergleich des Schlüssels.
- Der Abruf gibt für jeden Ablehnungsgrund dieselbe Antwort (404, gleicher Text). Unterschiede in der Antwortzeit zwischen unbekanntem Schlüssel und gesperrtem Konto sind nicht gemessen.
- Erzeugen und Ersetzen brauchen POST, `sesskey`, Anmeldung, Flag und Recht; der Web Service handelt nur für die aufrufende Person.
- Die Seite zeigt die Adresse nur in der Antwort auf die erzeugende Anfrage, nicht in einer Weiterleitung und nicht in der Adresszeile.
- Das Ereignis und der Datenschutz-Export enthalten weder Schlüssel noch Hash (durch Tests abgedeckt, nicht gelaufen).
- Offen: keine Begrenzung der Abrufe je Adresse. Der Abruf ist so teuer wie der Export des Kerns, der ebenfalls keine Begrenzung hat (OP-7.N22-04).

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft. Inkremente sind Vorabversionen; die Release-Tore laufen erst für den Release-Kandidaten (Phase 7).

## 4 Befunde

| ID | Testart | Schwere | Komponente / Story | Beschreibung | Status | Patch / Regressionstest | Nachtest |
|---|---|---|---|---|---|---|---|
| QA-CA0.1.0-002 | Review | niedrig | `local_ltqcalendar` / US-E09-003 AK3 | Die neue Adresse erschien direkt in der Antwort auf die POST-Anfrage. Ein Neuladen der Seite wiederholte das Ersetzen und machte die eben kopierte Adresse ungültig | behoben | Weiterleitung, Adresse einmalig aus der Sitzung; `subscribe.feature`, Szenario „The address is shown only once and can be replaced“ mit Neuladen | steht aus (OP-7.N22-CI) |
| QA-CA0.1.0-003 | Review | niedrig | `local_ltqcalendar` / US-E09-003 AK3 | Konten, deren Anmeldeverfahren ausgeschaltet ist, können sich nicht anmelden, der Abruf lieferte aber weiter | behoben | `access::can_retrieve()` prüft `is_enabled_auth()`; `feed_test::test_resolve_user_refuses_locked_accounts`, Datensatz „authentication plugin switched off“ | steht aus (OP-7.N22-CI) |
| QA-CA0.1.0-004 | Review | niedrig | `local_ltqcalendar` / US-E09-003 AK2 | Verweigert die iCalendar-Bibliothek des Kerns die Ausgabe, antwortete der Abruf mit Status 200 und leerem Inhalt. Kein Eingang gefunden, der das auslöst | behoben | `export.php` antwortet mit Status 404; kein automatischer Test, weil der Fall nicht herstellbar ist | steht aus (OP-7.N22-04, Abruf über HTTP) |
| QA-CA0.1.0-005 | Review | Hinweis | `local_ltqcalendar` / Behat | `accessibility.feature` erwartet die Meldung nach dem Kopieren. Das Modul des Kerns zeigt sie nur, wenn der Browser das Schreiben in die Zwischenablage erlaubt. Ob Chrome in der CI das erlaubt, ist offen | offen | mit dem ersten CI-Lauf prüfen | steht aus (OP-7.N22-CI) |
| QA-CA0.1.0-001 | Durchsicht | Hinweis | `local_ltqcalendar` / US-E09-003 AK2 | Die iCalendar-Bibliothek des Kerns lehnt `https` in der Eigenschaft `URL` ab. Der Link zur Aktivität steht deshalb in der Beschreibung. Kein Fehler des Plugins; Kandidat für einen Upstream-Hinweis | umgangen | `feed_test::test_own_events_with_time_and_link` prüft den Link in der Beschreibung | steht aus (OP-7.N22-CI) |

## 5 Runden

- Runde 1 (2026-12-22): Entwicklung ohne Testlauf. Ausgeführt: `php -l` für alle PHP-Dateien, Abgleich der Sprachschlüssel, Abgleich der genutzten Kern-Schnittstellen mit dem Quelltext der Zweige 5.1 und 5.3. Nicht ausgeführt: alles Übrige (Abschnitt 2).
- Runde 2 (2026-12-23): ein unabhängiges Review des Codes gegen den Quelltext des Kerns in den Zweigen 5.1 und 5.3 (5.2 nicht gelesen), ohne Ausführung. Ergebnis: kein Befund, der einen Test der CI brechen würde; drei niedrige Befunde behoben (QA-CA0.1.0-002 bis -004), ein Hinweis offen (QA-CA0.1.0-005). Nachtest: nur `php -l`; PHPUnit und Behat stehen weiter aus. Das zweite Review (Funktion, Barrierefreiheit, Doku) steht aus.

## 6 Risikoakzeptanzen

Keine.

## 7 Freigabe

Keine Freigabe: Inkrement 22, kein Release. Der Branch ist nicht gemergt. Bedingungen für den Merge: grüner CI-Lauf der sechs Einträge (OP-7.N22-CI), zwei unabhängige Reviews mit Reparatur und Nachtest (OP-7.N22-01).

### Nicht getestet

- alle PHPUnit-Tests und alle Behat-Szenarien des Plugins, auf allen Zweigen und Datenbanken
- phpcs (moodle-extra), PHPDoc-Prüfung, Mustache-Lint, Plugin-Validierung, `savepoints`
- Installation, Upgrade und Deinstallation auf einer Site
- die Kopfaktion im Kalender mit Boost und mit `theme_ltq`, hell und dunkel, bei 1280 und 320 Pixeln; Screenshots fehlen
- der Abruf über HTTP (Kopfzeilen, Status 404) und das Abo in echten Kalender-Anwendungen (Apple Kalender, Google Kalender, Outlook, Thunderbird); die Anleitungen der Seite sind nicht an den Anwendungen geprüft
- Screenreader und Tastatur von Hand
- Leistung des Abrufs bei vielen Kursen und Terminen

### Offene Punkte

- OP-7.N22-CI: CI-Lauf für `local_ltqcalendar` 0.1.0.
- OP-7.N22-01: zwei unabhängige Reviews.
- OP-7.N22-02: CI startet nicht (`startup_failure`).
- OP-7.N22-03: Anteil von `theme_ltq` an US-E09-003.
- OP-7.N22-04: Nachweise von Hand, Leistung und Begrenzung der Abrufe.

## Nachtrag 2026-12-22: zweites Review (Funktion, Testqualität, Barrierefreiheit)

Statisch gegen den Code und den Moodle-Kern, ohne Ausführung; nicht jede Datei gelesen (Sprachdateien und Doku weitgehend ausgenommen).

- **Berichtigung (2026-12-23):** Der gemeldete kritische Befund (private Termine aller Personen im Feed) war falsch: Das letzte Argument des Aufrufs ist das Limit, nicht die Kategorie. Die darauf beruhende Änderung hätte den Feed auf einen Termin begrenzt und ist zurückgenommen; der Aufruf steht wieder wie zuvor. Der zusätzlich geprüfte Bereichstermin im Test bleibt. Hinweis: Wie beim Kern-Export "alle" enthält der Feed die Termine aller für die Person sichtbaren Kursbereiche. PHPUnit nicht gelaufen.
