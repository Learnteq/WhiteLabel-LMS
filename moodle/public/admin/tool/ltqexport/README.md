# tool_ltqexport: Kursexport und Manifest für die Portabilität

Admin-Werkzeug für Moodle 5.1 bis 5.3 (ADR-0029). Es exportiert viele Kurse als Standard-Kurssicherung (.mbz) über die Backup-API des Kerns, im Hintergrund je Kurs als Ad-hoc-Aufgabe, und liefert sie als ein ZIP-Paket mit Manifest `ltq-export-manifest` 1.0.0 und SHA-256-Prüfsummen (US-E20-002). Für den Vollexport der Instanz schreibt die Kommandozeile das Manifest des Instanzteils (US-E20-001 AK2); Datenbank-Dump und moodledata sichert der Operator.

Version 0.1.0 (2026121200), MATURITY_ALPHA. Harte Abhängigkeit: `local_ltqconsole` (Feature-Schlüssel `tool_ltqexport`, dokumentierte Ereignisse).

## Voraussetzungen und Installation

- Moodle 5.1, 5.2 oder 5.3 (`requires` 2025100600, `supported` [501, 503]).
- `local_ltqconsole` ab 2026113001.
- Ordner nach `admin/tool/ltqexport` kopieren und das Upgrade ausführen. Die Installation legt die Tabellen `tool_ltqexport_job` und `tool_ltqexport_item` an, die geplante Aufgabe `cleanup_exports` (stündlich), den Mitteilungsanbieter `exportfinished` und die Web Services.
- Der Export läuft über Ad-hoc-Aufgaben: Cron muss laufen (in der Plattform mit KEDA nach der Länge der Warteschlange, `tool_ltqmetrics`).

## Rechte und Einstiege

| Einstieg | Recht |
|---|---|
| Website-Administration > Kurse > Kursexport (`/admin/tool/ltqexport/index.php`) | `tool/ltqexport:export` im Systemkontext (Archetyp Manager, Risiko personenbezogene Daten) |
| Kategorie > Weitere > Kursexport (`index.php?categoryid=…`, Link über `extend_navigation_category_settings`) | `tool/ltqexport:export` in der Kategorie |
| Statusseite `job.php?id=…` | nur die Person, die den Export gestartet hat, solange sie das Recht in allen Kategorien des Auftrags hat |
| Download des Pakets | wie Statusseite, zusätzlich `moodle/backup:downloadfile` des Kerns in jedem exportierten Kurs |
| Export mit Nutzerdaten | zusätzlich `tool/ltqexport:exportuserdata` (Risiko personenbezogene Daten, Archetyp Manager wie `moodle/backup:userinfo` im Kern) und in jedem Kurs `moodle/backup:userinfo` des Kerns |
| Website-Administration > Kurse > Einstellungen des Kursexports | Website-Konfiguration |

In jedem Kurs prüft der Export bei der Ausführung `moodle/backup:backupcourse` und `moodle/backup:downloadfile` des Kerns: Das Paket verlässt den Server wie ein Download einer Kernsicherung, und Administrationen entziehen `moodle/backup:downloadfile` gezielt, damit Sicherungen den Server nicht verlassen. Ein Kurs ohne diese Rechte wird übersprungen und in der Tabelle genannt; wird das Recht nach dem Export entzogen, ist das Paket nicht mehr herunterladbar. `tool/ltqexport:exportuserdata` vergibt der Archetyp Manager bewusst, wie der Kern `moodle/backup:userinfo`; ohne `moodle/backup:userinfo` im Kurs entfernt der Kern die Nutzerdaten trotzdem.

Der Massenexport ist eine Verwaltungsaufgabe (Kategorie oder System). Kursautorinnen (Persona P03 der Story) sichern einzelne Kurse mit dem Backup des Kerns oder brauchen das Recht in der Kategorie; ein Export „eigene Kurse“ auf Kursebene ist nicht umgesetzt (OP-7.X08).

## Ablauf (US-E20-002)

1. **Auswahl:** „Kurse einer Kategorie“ (wahlweise mit Unterkategorien; im Systemkontext auch „Alle Kurse der Website“) oder „Liste von Kursen“ (je Zeile oder durch Kommas getrennt Kurs-ID, Kurzname oder ID-Nummer). Unbekannte Einträge, Kurse ohne Recht, leere Auswahl, mehr als `maxcourses` Kurse und zu viele laufende Exporte werden am Feld gemeldet. Nur normale Auswahlfelder, kein Autocomplete.
2. **Nutzerdaten:** Standard ohne. Ohne Nutzerdaten schaltet der Export die Sicherungseinstellungen mit Nutzerdaten (`users`, `anonymize`, `role_assignments`, `userscompletion`, `logs`, `grade_histories`, `comments`, `xapistate`) aus, auch wenn die Administration sie gesperrt hat (wie die Kurskopie des Kerns). Mit Nutzerdaten schaltet er Teilnehmende, Rollen, Abschlüsse, Bewertungsverläufe, Kommentare und xAPI-Zustand ein, soweit die Administration sie nicht gesperrt hat; Logs bleiben, wie die Administration sie eingestellt hat. Inhaltseinstellungen (Aktivitäten, Blöcke, Dateien, Filter, Termine, Fragensammlung, Gruppen, Kompetenzen, Zusatzfelder, Inhaltsspeicher, alte Kursdateien, Badges) werden eingeschaltet, wenn sie nicht gesperrt sind; eine gesperrte Einstellung steht als Hinweis beim Kurs.
3. **Start:** Der Auftrag legt je Kurs ein Element an und stellt je Kurs eine Ad-hoc-Aufgabe `export_course` in die Warteschlange, im Namen der startenden Person (`set_userid()`, wie die asynchrone Sicherung des Kerns): Cron führt die Sicherung als diese Person aus, und der Kern protokolliert `course_backup_created` für sie. Konten, die gelöscht oder gesperrt sind, bricht der Kern selbst ab. Die Seite wartet auf keine Sicherung und leitet sofort zur Statusseite. Das Auswahlfeld der Kategorie heißt `exportcategory`, damit es nicht mit dem Seitenparameter `categoryid` der Kategorieseite kollidiert (mit JavaScript schaltete `hideIf` sonst beide ab).
4. **Fortschritt:** Die Statusseite zeigt Status, Fortschritt als Zahl und als natives `progress`-Element, die Zahl der exportierten, übersprungenen, fehlerhaften und wartenden Kurse und je Kurs Status, Größe und Hinweise (100 Kurse je Seite). Das Modul `tool_ltqexport/status` fragt alle 5 Sekunden `tool_ltqexport_get_jobs` ab und aktualisiert die Live-Region (`role="status"`) nur bei geändertem Text; nach dem Ende erscheint ein Link „Ergebnis anzeigen“. Ohne JavaScript zeigt Neuladen den aktuellen Stand.
5. **Packen:** Die Aufgabe des letzten Kurses packt unter einer Sperre und genau einmal die Sicherungen unter `courses/` mit `manifest.json` in eine ZIP-Datei im Dateibereich `tool_ltqexport/export` (Systemkontext, Element = Auftrag). Die Sicherungen werden aus dem Sicherungsbereich des Kurses in den Bereich `tool_ltqexport/course` des Auftrags verschoben, damit die Kurssicherungen des Kurses unverändert bleiben, und nach dem Packen gelöscht. Ist die Sperre belegt oder scheitert das Packen, übernimmt die Ad-hoc-Aufgabe `finalise_job`. Die Person erhält eine Mitteilung (`exportfinished`).
6. **Download:** Nur über `pluginfile.php` (Web-Service-Clients mit Token: `webservice/pluginfile.php`) mit Prüfung von Person, Rechten, Feature-Schlüssel und Verfügbarkeit. Ereignis `export_downloaded`. Mit `expireafterdownload` (Standard) beansprucht eine Anfrage den Download vor dem Senden unter einer Sperre: parallele Anfragen erhalten „Datei nicht gefunden“. Ein `Range`-Kopf wird dann entfernt, der Kern sendet immer die ganze Datei, sodass Teilanfragen den Ablauf nicht umgehen. Ein vom Browser abgebrochener Download gibt den Anspruch zurück. Das Paket wird danach nicht mehr angeboten, aber nicht in derselben Anfrage gelöscht, weil der Webserver es mit `$CFG->xsendfile` (X-Accel-Redirect, X-Sendfile) erst nach dem Ende der Anfrage liest: Die geplante Aufgabe löscht es eine Stunde nach dem Download (`job::DOWNLOAD_GRACE`). Ohne `expireafterdownload` zählt nur ein Download ohne `Range` als vollständig.
7. **Ablauf:** Pakete laufen nach `filelifetime` ab (Standard und höchstens 7 Tage, 05 Abschnitt 9.5); die geplante Aufgabe löscht sie und setzt den Status „Abgelaufen“. Der Auftrag bleibt `joblifetime` lang (Standard 1 Jahr) als Protokoll.

Fehlerfälle: Ein nach dem Start gelöschter Kurs, ein fehlendes Recht oder ein deaktiviertes Konto führen zu „Übersprungen“ mit Grund; eine Ausnahme der Sicherung zu „Fehlerhaft“ mit kurzer Meldung ohne Serverpfade. Gründe und Hinweise werden als Sprachschlüssel gespeichert und erst bei der Anzeige in der Sprache der lesenden Person übersetzt (Manifest: englischer Text und `reasonCodes`). Ein Auftrag ohne exportierten Kurs endet als „Fehlgeschlagen“ ohne Paket. Wird ein Auftrag gelöscht, während seine Sicherung läuft (Konto gelöscht, Datenschutzanfrage, Aufbewahrung), löscht der Export die Sicherung statt sie abzulegen; ebenso ein Paket, das nach der Löschung entsteht. Die geplante Aufgabe löscht zusätzlich Dateien des Plugins, zu denen es keinen Auftrag mehr gibt, packt Aufträge, deren Kurse alle beendet sind, nach einer Stunde erneut an und beendet Aufträge, die nach 7 Tagen nicht fertig sind, als fehlgeschlagen (mit Ereignis `export_completed` und Mitteilung).

## Manifest `ltq-export-manifest` 1.0.0 (07, Abschnitt 9.3)

Schema: `schema/ltq-export-manifest-1.0.0.schema.json` (JSON Schema 2020-12). Inhalt eines Kursexports:

- `$schema` (`ltq-export-manifest/1.0.0/schema.json`, Basis-URI folgt mit OP-5.DA-02), `schemaVersion`, `createdAt` (UTC), `kind` = `coursebackup`, `job` (`uuid`, `scope`, `userData` wie beantragt), `personalData` (wahr, sobald eine Sicherung tatsächlich Nutzerdaten enthält), `expiresAt`.
- `source`: `moodleRelease` (z. B. 5.3.1), `moodleVersion`, `suiteVersion` (aus der erzwungenen Einstellung `tool_ltqmetrics/suiteversion` der Plattform, sonst `unknown`), `php` (Haupt- und Nebenversion), `database` (Familie des Kerns, z. B. `postgres`), `plugins` (im Kursexport nur die zusätzlichen Plugins, die die exportierten Kurse nutzen). Die genaue PHP-Version (`phpVersion`), die Version des Datenbankservers (`databaseVersion`) und alle Plugins stehen nur im Manifest des Instanzteils (Kommandozeile, Operator), weil Kurspakete auch an Personen ohne Rechte auf der Website gehen.
- `files[]`: `path` (`courses/course-<id>-<Kurzname>.mbz`), `format` `application/vnd.moodle.backup`, `schema` `moodle-backup`, `schemaVersion` (Release des Sicherungsformats, z. B. 5.3), `size`, `sha256`, `course` (`id`, `shortname`, `fullname`, `idnumber`), `userData` (Wert der Sicherungseinstellung `users` nach der Sicherung, also nach den Prüfungen des Kerns) und `additionalPlugins`: Kursformat, Aktivitäten und Blöcke von Plugins außerhalb der Standarddistribution mit Anzahl. Diese Elemente überspringt eine Website ohne die Plugins beim Wiederherstellen (US-E20-002 AK3); das Manifest nennt sie vorher.
- `skipped[]`: übersprungene und fehlerhafte Kurse mit Status, Grund (englisch) und `reasonCodes` (stabile Schlüssel, z. B. `skip_nobackupright`).

Ein PHPUnit-Test prüft Kurs- und Instanz-Manifest gegen die Schema-Datei.

`tool_ltqexport_job.sha256` ist die Prüfsumme des Manifests; die Statusseite zeigt zusätzlich die Prüfsumme des ganzen Pakets. Prüfen nach dem Download: `sha256sum` des ZIP mit der Statusseite vergleichen, danach jede `.mbz` mit `manifest.json`.

## Kommandozeile: Manifest des Instanzteils (US-E20-001 AK2)

```
php admin/tool/ltqexport/cli/manifest.php [--files=/pfad/db.sql.gz,/pfad/moodledata.tar.gz] [--output=/pfad/manifest.json] [--additional-only] [--json]
```

- Schreibt das Manifest mit `kind` = `instance`, allen Plugins mit `version`, `release`, `license`, `licenseSource` und `standard`, und mit `--files` je Datei des Operators Name, Medientyp, Größe und SHA-256.
- Lizenz je Plugin aus den Plugin-Metadaten: Standarddistribution GPL-3.0-or-later (`core`); sonst Feld `license` einer `composer.json` im Plugin (`composer`), sonst das Tag `@license` im Dateikommentar von `version.php` als SPDX-Ausdruck (`versionfile`, z. B. „GNU GPL v3 or later“ zu `GPL-3.0-or-later`), sonst `NOASSERTION` (`none`).
- `--json` schreibt genau ein Objekt nach `ltq-cli-result` 1.0.0 (`schemaVersion`, `command` = `manifest`, `status`, `exitCode`, `runUuid`, `changes` = 1 bei geschriebener Datei, `skipped`, `messages`) mit `manifest` und `sha256` des Manifests (07, Abschnitt 8.2). Exit-Codes nach ADR-0013: 0 Erfolg, 3 Manifest nicht schreibbar, 4 ungültiger Aufruf (unbekannte Option, fehlende Datei).
- Die Kommandozeile läuft auch bei ausgeschaltetem Feature-Schlüssel: der Exit muss immer möglich sein.

## Exit mit dem Operator (07, Abschnitt 9; US-E20-001, US-E20-005)

1. Kunde oder Portal stößt den Vollexport an; der Operator (`ltq-operator`) setzt die Instanz in den Wartungs- oder Nur-Lese-Modus (`local_ltqplatform/readonly`).
2. Operator erstellt den Datenbank-Dump (`pg_dump` bzw. `mariadb-dump`) und das Archiv von moodledata (ohne `cache`, `localcache`, `sessions`, `temp`, `trashdir`).
3. Operator ruft `php admin/tool/ltqexport/cli/manifest.php --files=<dump>,<archiv> --output=<ziel>/manifest.json --json` auf und wertet nur Exit-Code und JSON aus.
4. Operator verschlüsselt das Paket und stellt es mit Prüfsumme im Portal bereit (AK1: innerhalb von 4 Stunden bis 50 GB; AK3: Ablauf nach 7 Tagen oder einmaligem Download). Diese Schritte liegen außerhalb des Plugins (OP-7.X03).
5. Einspielen nach Exit-Handbuch auf einer Standard-Umgebung mit offiziellen Moodle- und Plugin-Paketen in den Versionen aus dem Manifest. Wer nur Kurse mitnimmt, nutzt den Kursexport dieses Plugins; jede `.mbz` lässt sich mit dem Restore des Kerns wiederherstellen.

## Web Services (07, Abschnitt 6.2)

| Funktion | Typ | Recht | Parameter | Rückgabe |
|---|---|---|---|---|
| `tool_ltqexport_start_job` | write | `tool/ltqexport:export` in der Kategorie bzw. im System, bei Listen in der Kategorie jedes Kurses; mit `userdata` zusätzlich `tool/ltqexport:exportuserdata` | `kind` (nur `coursebackup`), `categoryid` (0 = alle Kurse), `includesubcategories`, `courseids` (statt Kategorie), `userdata` | `id`, `uuid`, `status`, `itemcount` |
| `tool_ltqexport_get_jobs` | read | `tool/ltqexport:export`; nur eigene Aufträge | `id` (0 = alle eigenen), `includeitems`, `page`, `perpage` (Standard 50, höchstens 500) | `total`, `items[]` mit Status, Fortschritt, Zählern, Prüfsummen, `fileurl` (nur solange verfügbar; als Web Service mit Token eine Adresse über `webservice/pluginfile.php`, die das Token als Parameter braucht und einen Dienst mit erlaubtem Datei-Download; aus der Browser-Sitzung `pluginfile.php`), Zeiten, optional `courses[]` mit Grund (`message` in der Sprache der Person, `messagecodes`) und `userdata` je Kurs |

Beide prüfen Anmeldung und Kontext mit `validate_context()`, danach die Rechte und den Feature-Schlüssel (Fehler `featuredisabled`). `get_jobs` prüft zuerst den Systemkontext und den Feature-Schlüssel und erst dann den Auftrag; ein fremder und ein fehlender Auftrag ergeben denselben Fehler `error_nojob`, sodass sich Auftrags-IDs und Kategorien fremder Aufträge nicht erraten lassen. Die Kategorieseite verlangt die Anmeldung, bevor sie die Kategorie lädt. In `db/services.php` deklarieren beide Funktionen `ltqfeature` (für das OpenAPI-Dokument von `tool_ltqapidocs`). Ungültige Auswahlen enden mit `invalid_parameter_exception`, fehlende Rechte mit `required_capability_exception`.

## Ereignisse (07, Abschnitt 7)

| Ereignis | CRUD | `other` | Audit-Kategorie |
|---|---|---|---|
| `\tool_ltqexport\event\export_started` | c | `jobuuid`, `kind`, `itemcount` | export |
| `\tool_ltqexport\event\export_completed` | u | `jobuuid`, `status`, `filecount`, `sha256` | export |
| `\tool_ltqexport\event\export_downloaded` | r | `jobuuid` | export |

Alle implementieren `\local_ltqconsole\event\documented` (JSON Schema von `other`, keine personenbezogenen Daten in `other`).

## Datenschutz und Aufbewahrung (P2, P3; 05, Abschnitt 9.5)

- Gespeichert: der Auftrag mit der startenden Person, Auswahl, Status und Zeiten; das Paket und während des Laufs die Sicherungen als Dateien der Person.
- Privacy Provider: Kontext ist der Systemkontext. Der Export listet Aufträge und Pakete (Name, Größe, Prüfsumme), nicht deren Inhalt: Ein Paket ist eine Kopie von Kursen, keine Angabe über die Person, und ein Paket mit Nutzerdaten enthält Daten anderer Personen. Die Löschung entfernt Aufträge, Elemente und Dateien der Person; ebenso der Beobachter für gelöschte Konten.
- Fristen: Pakete höchstens 7 Tage (oder bis eine Stunde nach dem ersten vollständigen Download), Aufträge 1 Jahr (einstellbar von 30 Tagen bis 1 Jahr). Dateien ohne Auftrag löscht die geplante Aufgabe stündlich.
- Pakete mit Nutzerdaten werden nur an die startende Person ausgeliefert, nie öffentlich verlinkt.

## Einstellungen

| Einstellung | Standard | Bedeutung |
|---|---|---|
| `filelifetime` | 7 Tage | Verfügbarkeit eines Pakets, 1 Stunde bis 7 Tage |
| `expireafterdownload` | an | Paket nur für einen vollständigen Download anbieten und eine Stunde danach löschen |
| `joblifetime` | 365 Tage | Aufbewahrung der Auftragsprotokolle, 30 Tage bis 1 Jahr |
| `maxcourses` | 500 | Kurse je Auftrag |
| `maxactivejobs` | 3 | nicht beendete Aufträge je Person |

Feature-Schlüssel `tool_ltqexport` (nur Systemebene, Standard an, Datenzähler: verfügbare Pakete). Aus: Start, Status, Download und Web Services melden „Der Kursexport ist ausgeschaltet.“; laufende Aufgaben beenden ihre Arbeit, die Aufbewahrung löscht weiter, die Kommandozeile bleibt verfügbar.

## Leistung und Grenzen

Gemessen in `tests/performance_test.php` (PostgreSQL 17, PHP 8.3, Moodle 5.3.1, Kurse mit Seite, Forum mit Beitrag, Datei und einer eingeschriebenen Person; Ausgabe mit `TOOL_LTQEXPORT_PERF=1`):

| Messung | 10 Kurse | 100 Kurse |
|---|---|---|
| Start (Prüfung, Auftrag, Elemente, Ad-hoc-Aufgaben) | 28 Abfragen | 209 Abfragen (rund 2 je Kurs; seit der Aufgabe im Namen der Person eine Abfrage mehr je Kurs), 71 ms |
| Statusseite | 4 Abfragen | 4 Abfragen |
| Web Service `get_jobs` (ein Auftrag) | 2 Abfragen | 2 Abfragen |
| Export durch die Ad-hoc-Aufgaben | | rund 290 ms und 781 Abfragen je Kurs (Backup-API), 100 Sicherungen in einem Paket (836 KB) |
| Speicher während des Exports (alle Aufgaben in einem Prozess) | | Spitze plus 15,6 MB, danach plus 13,9 MB (rund 138 KB je Kurs; vor `gc_collect_cycles()` nach jeder Sicherung 19,2 und 17,5 MB) |

Die früher genannten Werte „Spitze plus 3 bis 6 MB, danach plus 1,7 MB“ waren nicht reproduzierbar (QA-X0.1.0-009). Der Test prüft jetzt höchstens 512 KB verbleibenden Speicher je Kurs. Bei 500 Kursen in einem Cron-Prozess bleiben rund 70 MB (OP-7.X05).

Die Oberfläche blockiert nie: Start und Statusseite haben eine feste bzw. linear kleine Zahl von Abfragen, die Sicherungen laufen in Cron-Prozessen und parallel, wenn mehrere Cron-Läufer arbeiten. Grenzen (OP-7.X05): Das ZIP-Paket entsteht im Dateispeicher des Kerns (während des Packens bis zum doppelten Platz der Sicherungen; die Sicherungen werden erneut komprimiert), höchstens `maxcourses` Kurse je Auftrag, kein Abbrechen eines laufenden Auftrags in der Oberfläche. Für sehr große Kurse (mehrere GB) zählen Zeitlimit und Speicher der Cron-Prozesse; die Backup-API arbeitet dateibasiert.

## Wiederherstellung (US-E20-002 AK2, AK3)

`tests/local/restore_test.php` stellt exportierte Sicherungen mit der Restore-API des Kerns in einen neuen Kurs wieder her: alle Kernaktivitäten (Seite, Forum, Datei), Abschnitte, Seiteninhalt und Dateien sind vollständig, ohne Nutzerdaten keine Forenbeiträge und Einschreibungen. Eine Aktivität eines fehlenden Plugins (simuliert durch ein nicht installiertes Modul in `moodle_backup.xml`) wird übersprungen, die Wiederherstellung endet mit Status „fertig“, die übrigen Aktivitäten kommen zurück, und das Manifest nannte das Plugin vorher in `additionalPlugins`. Der Restore des Kerns nennt übersprungene Aktivitäten nicht und setzt dafür kein Signal: `restore_plan_builder` prüft `plugin_supports()` und lässt `restore_plan::is_missing_modules()` falsch (5.1 bis 5.3 gleich, im Test belegt). Nachweis für „das Protokoll listet die übersprungenen Elemente“ (AK3) ist daher das Manifest des Exports; die Abweichung steht unter OP-7.X09. Der Rundlauf gegen eine Standard-Instanz ohne Suite-Plugins läuft nach 07, Abschnitt 9.4 in Ring 2 der CI (OP-7.X04).

## Versionsunterschiede (ADR-0012)

Alle verwendeten Kern-APIs bestehen unverändert in 5.1, 5.2 und 5.3 (geprüft gegen die Zweige im Kern-Repository): `backup_controller` mit `backup::TYPE_1COURSE`, `FORMAT_MOODLE`, `INTERACTIVE_NO`, `MODE_GENERAL`, `backup_setting::NOT_LOCKED`, `restore_controller`, `backup_general_helper::get_backup_information()`, `\core\task\adhoc_task` und `manager::queue_adhoc_task()`, `\core\task\scheduled_task`, `get_file_packer('application/zip')->archive_to_storage()`, `send_stored_file()` mit `dontdie`, `\core\lock\lock_config::get_lock_factory()`, `core_plugin_manager::standard_plugins_list()`, `core_course_category::get_all_children_ids()` und `make_categories_list()`, `\core\uuid::generate()`, `\core\message\message`, `core_external\external_api`, `extend_navigation_category_settings`, `admin_setting_configduration::set_max_duration()`, die Behat-Schritte aus `behat_download` (`following … in the … should download a file that`), `behat_general` (`I run all adhoc tasks`). Unterschiede je Site (Feature-Schlüssel, Standard-Plugins, Release, Version der Suite, Uhr) beantwortet `classes/local/compat.php`.

## Tests

- PHPUnit (`tool_ltqexport_testsuite`, 62 Tests): Regressionstests der Review-Befunde in `tests/local/regression_test.php` (Löschung während der Sicherung, verwaiste Dateien, Range und parallele Anfragen, verzögerter Ablauf mit X-Accel-Redirect, Recht `moodle/backup:downloadfile`, Aufgaben im Namen der Person, Manifest ohne Serverdetails und gegen das Schema, Risiko des Rechts, gleiche Fehler für fremde und fehlende Aufträge, Adresse für Web-Service-Clients, übersetzte Gründe, hängender Auftrag mit Ereignis, Feldname der Kategorie); Ablauf mit Ad-hoc-Aufgaben, Manifest und Prüfsummen, übersprungene Kurse, fehlendes Backup-Recht, Nutzerdaten, Fortschritt, einmaliges Packen; Rechte und Auswahl; Download nur für Berechtigte, Ablauf nach Download und nach 7 Tagen, Aufbewahrung, Reparatur und hängende Aufträge; Wiederherstellung; Kommandozeile mit `--json`; Web Services mit Rechten und `validate_context`; Ereignisse; Privacy; Statusseite und Escaping; Installation, Deinstallation, Feature-Schlüssel, Navigation, Sprachdateien; Leistung mit 100 Kursen.
- Behat ohne JavaScript (`export.feature`): Export einer Kategorie mit Fortschritt, Download und Ablauf; Kategorie-Managerin mit Liste, ohne Nutzerdaten und fremdem Kurs; übersprungener Kurs und Feature-Schlüssel aus.
- Behat mit JavaScript (`accessibility.feature`, nur in der CI): axe auf Start- und Statusseite (wartend, beendet, 320 Pixel) aus Sicht der Kategorie-Managerin, Einstellungen als Admin, `theme_ltq` hell und dunkel.
- Lokal ersatzweise Playwright gegen die Entwicklungs-Site mit axe 4.13.0 (5.3) und 4.10.3 (5.1).

## Abgrenzungen und offene Punkte

- US-E20-003 (Datensätze Nutzer, Einschreibungen, Bewertungen, Abschlüsse, Zertifikate als CSV und JSON, Open Badges 3.0) ist R1.5 und nicht enthalten (OP-7.X02). Die Tabellen (`kind`, `itemtype` `dataset`) und das Manifest-Schema (`kind` `datasets`, `rows`) sind vorbereitet.
- US-E20-001: nur der Instanzteil (Manifest); Dump, Archiv, Verschlüsselung und Portal sind Aufgabe von Operator und Portal (OP-7.X03).
- Rundlauftest gegen eine Standard-Instanz ohne Suite in Ring 2 (OP-7.X04); Grenzen großer Pakete (OP-7.X05); CI-Lauf (OP-7.X01); Usability-Test (OP-7.X07); Export auf Kursebene für Kursautorinnen (OP-7.X08); Protokoll übersprungener Elemente beim Restore (OP-7.X09).
- Abweichungen vom Datenmodell in 07, Abschnitt 4.8 (Änderung 2026-12-02): `timedownloaded` am Auftrag, `filesize` und `plugins` am Element, Elementstatus zusätzlich `queued` und `running`.
