# local_ltqaudit: Audit-Zentrale (Teilfunktion Sicherheitsprotokoll)

Lokales Plugin für Moodle 5.1 bis 5.3 (Epic E19, später E25). Version 0.1.0 enthält nur die MVP-Teilfunktion Sicherheitsprotokoll nach US-E19-010: Anmeldungen, Rollen- und Rechteänderungen, Konfigurationsänderungen, Datenexporte sowie Konto- und Authentifizierungsereignisse werden in eine unveränderliche Tabelle geschrieben, im Format `ltq-seclog` 1.0.0 an das zentrale Logging weitergeleitet und nach der Fristregel der Kategorie Audit-Protokoll gelöscht. Die übrigen Funktionen der Audit-Zentrale (registrierbare Berichtsquellen, Änderungsprotokoll, Prüferzugänge, US-E25-001 bis 008, US-E28-008) folgen in späteren Inkrementen.

Version 0.1.0 (2026121800), MATURITY_ALPHA. Harte Abhängigkeit: `local_ltqconsole` ab 2026113001 (Feature-Schlüssel, Bereinigung bei der Deinstallation). Schwache Abhängigkeiten nur über Feature Detection in `classes/local/compat.php` und `classes/local/catalogue.php`: `local_ltqplatform` (Instanzkennung im weitergeleiteten Eintrag), Ereignisse von `tool_mfa`, `tool_ltqpresets`, `tool_ltqexport`, `factor_ltqrecovery` und `local_ltqsso` (Beobachter auf nicht installierte Klassen bleiben wirkungslos).

Quellen: Story und Akzeptanzkriterien `docs/phase-1/stories-E16-E29-betrieb.md` (US-E19-010), Datenmodell, Privacy-Metadaten (Muster P5) und Web-Service-Katalog `docs/phase-5/07-datenmodell-und-schnittstellen.md` (Abschnitte 4 bis 6), Weiterleitung `ltq-seclog` ebenda Abschnitt 8.6, Aufbewahrung `docs/phase-5/05-open-source-security-privacy.md` (Kategorie Audit-Protokoll, US-E25-008), Events API des Kerns (Basisklasse `public/lib/classes/event/base.php` in 5.1 bis 5.3; die Entwicklerdokumentation auf moodledev.io hat keine Seite dazu), Hooks API (https://moodledev.io/docs/5.1/apis/core/hooks).

## Voraussetzungen und Installation

- Moodle 5.1, 5.2 oder 5.3 (`requires` 2025100600, `supported` [501, 503]).
- Ordner nach `local/ltqaudit` kopieren und das Upgrade ausführen. Die Installation legt zwei Tabellen an (`local_ltqaudit_seclog`, `local_ltqaudit_purge`), eine geplante Aufgabe (`purge_security_log`, täglich um 3 Uhr), ein Recht und einen Web Service.
- Feature-Schlüssel in der Steuerkonsole (ADR-0007): `local_ltqaudit` (Standard an, Systemebene). Ist er aus, werden keine neuen Einträge geschrieben; ausgenommen ist das Ausschalten des Schlüssels selbst, das noch protokolliert wird. Der Bericht zeigt dann nur einen Hinweis, der Web Service lehnt Abrufe mit der Meldung `featuredisabled` ab; die vorhandenen Einträge bleiben erhalten und werden weiter nach der Frist gelöscht.
- Ereignisse aus Installation und Upgrade sowie Standardwerte, die ein CLI-Lauf erstmals setzt, werden nicht protokolliert (sonst entstünden bei der Installation über 1000 Einträge ohne Aussagekraft).

## Rechte und Einstiege

| Einstieg | Recht |
|---|---|
| Website-Administration > Berichte > Sicherheitsprotokoll (`index.php`, Filter und CSV-Export) | `local/ltqaudit:viewsecuritylog` (RISK_PERSONAL, keinem Archetyp zugewiesen; Website-Admins haben es immer) |
| Website-Administration > Plugins > Lokale Plugins > Audit-Zentrale (Weiterleitung, Aufbewahrung) | Website-Konfiguration |
| Web Service `local_ltqaudit_get_security_log` (lesend, AJAX) | `local/ltqaudit:viewsecuritylog` im Systemkontext |

## Erfasste Ereignisse

| Kategorie | Ereignisse |
|---|---|
| Anmeldung | Anmeldung, Abmeldung, fehlgeschlagene Anmeldung (mit Grund; das angegriffene Konto steht als betroffene Person, Akteur ist niemand), Anmelden als, fehlgeschlagene Web-Service-Anmeldung, MFA bestanden und nicht bestanden (Grund als Code `lockout`, `factor`, `notenoughfactors` oder `other`) |
| Rollen und Rechte | Rollenzuweisung und Rücknahme (in allen Kontexten, auch durch Einschreibungen), Rolle angelegt, geändert, gelöscht, Recht gesetzt und entfernt, Zuweisungs-, Überschreibungs-, Wechsel- und Sichtbarkeitsregeln, Web-Service-Dienste angelegt, geändert, gelöscht, berechtigte Personen hinzugefügt und entfernt |
| Konfiguration | jede Änderung einer Einstellung (nur Plugin und Name, kein Wert; nur bei den eigenen Einstellungen `retention` und `forward` alter und neuer Wert), Wiederherstellung von Kursen, Feature-Schlüssel und Freigaben der Steuerkonsole, Presets angewandt, zurückgenommen, importiert, gelöscht |
| Datenexport | Kurssicherung durch Personen (allgemein und asynchron; automatische Sicherungen, Import und Kopie nicht), Bewertungsexporte aller Formate, Fragenexport (Format und Fragenkategorie), Massenexport gestartet, abgeschlossen, heruntergeladen, Preset-Export, CSV-Download und Abruf des Sicherheitsprotokolls selbst über den Web Service (Art der Filter und Anzahl, keine Filterwerte) |
| Konten und Authentifizierung | Konto angelegt, gelöscht, gesperrt, entsperrt, Meldung „Das war ich nicht“ des E-Mail-Faktors (`factor_email`, das Konto wird danach je nach Einstellung gesperrt), Passwort geändert, Passwortrichtlinie verletzt, Token angelegt und versendet, MFA-Faktor eingerichtet, widerrufen, gelöscht, Wiederherstellungscodes erzeugt und verwendet, SSO-Konfiguration geändert und zurückgesetzt |

Jeder Eintrag enthält Ereignisname, Kategorie, Akteur (in einer Sitzung „Anmelden als“ die tatsächlich angemeldete Person, Kennzeichen `loginas`), betroffene Person, Kontext, IP-Adresse (leer bei CLI und Aufgaben), Zeitpunkt und eine Nutzlast. Die Nutzlast enthält nur Kennungen und freigegebene Felder des Ereignisses, deren Werte einem engen Muster entsprechen (Zahlen, Wahrheitswerte, kurze Kennungen); Klartextnamen, E-Mail-Adressen, Passwörter und Einstellungswerte werden nie gespeichert. Die Sperrung eines Kontos erkennt das Plugin über den Hook `core_user\hook\before_user_updated` (in 5.1, 5.2 und 5.3 vorhanden) und das Ereignis `user_updated`; protokolliert wird erst, wenn der gespeicherte Zustand die Änderung bestätigt. Sperrungen, die direkt in die Datenbank geschrieben werden (zum Beispiel durch `factor_email`), erkennt der Hook nicht; für `factor_email` steht dafür das Ereignis `unauth_email` im Protokoll.

## Unveränderlichkeit und Aufbewahrung (US-E19-010 AK2)

- Es gibt keine Oberfläche und keinen Web Service zum Ändern oder Löschen von Einträgen.
- Die geplante Aufgabe löscht Einträge, die älter sind als die Aufbewahrungsfrist (Einstellung `retention`, Standard und Minimum 1095 Tage, höchstens 3650 Tage), in Blöcken von höchstens 5000 Einträgen je Anweisung (begrenzte Abfrage, nachgewiesen mit 70000 fälligen Einträgen in `performance_test`). Jede Änderung von `retention` und `forward` wird mit altem und neuem Wert protokolliert. Jeder Lauf wird in `local_ltqaudit_purge` mit Regel (zum Beispiel `P1095D`), Stichtag, Anzahl und Ergebnis festgehalten und im Bericht unter „Löschprotokoll“ angezeigt; das Löschprotokoll selbst wird 1095 Tage aufbewahrt.
- Kryptografischer Manipulationsschutz (Hash-Verkettung, Spalte `prevhash`) folgt mit US-E25-010 (R2); die Spalte bleibt bis dahin leer.

## Weiterleitung `ltq-seclog` 1.0.0

Jeder Eintrag wird zusätzlich als eine JSON-Zeile weitergeleitet (Einstellung `forward`): stderr des PHP-Prozesses (Standard, für Fluent Bit nach Loki), PHP-Fehlerprotokoll, syslog (Facility `LOG_AUTH`, Kennung `ltq-seclog`) oder aus. Felder in dieser Reihenfolge: `schemaVersion`, `ts` (UTC, ISO 8601), `instance`, `event`, `category`, `actor`, `related`, `context`, `ip`, `requestId` (aus dem Kopf `X-Request-ID`, bereinigt). Das JSON-Schema liegt unter `schema/ltq-seclog-1.0.0.schema.json`. Eine fehlgeschlagene Weiterleitung bricht die Aktion nie ab und wird einmal je Anfrage im PHP-Fehlerprotokoll vermerkt; der Eintrag in der Tabelle bleibt in jedem Fall. Unter php-fpm landet stderr der Worker nur mit `catch_workers_output = yes` im Pool im Protokoll des Dienstes; ohne diese Einstellung gehen weitergeleitete Zeilen und Meldungen auf stderr still verloren. In Behat-Läufen wird nicht weitergeleitet.

## Bericht

Filter nach Kategorie, Konto (Anmeldename, eindeutige E-Mail-Adresse oder ID, `id:` vor einer Zahl sucht nur nach der ID; ist eine Zahl Anmeldename eines Kontos und ID eines anderen, zeigt der Bericht einen Hinweis statt Einträgen; zeigt Einträge, in denen das Konto handelte oder betroffen war), IP-Adresse (genau oder Anfang mit Punkt oder Doppelpunkt, ohne Unterscheidung der Groß- und Kleinschreibung; die genaue Suche nutzt den Index auf `ip`, die Suche nach dem Anfang auf PostgreSQL nur mit Sortierfolge C) und Zeitraum (ganze Tage in der Zeitzone der ansehenden Person, auch an Tagen mit Zeitumstellung). 50 Einträge je Seite, neueste zuerst. Jeder CSV-Download wird selbst protokolliert (Kategorie Datenexport). Der CSV-Export enthält nur Kennungen und die Zeit in UTC; Textwerte, die mit =, +, -, @, Tabulator oder Wagenrücklauf beginnen, erhalten einen vorangestellten Apostroph.

## Web Service

`local_ltqaudit_get_security_log`: Filter `category`, `userid`, `timefrom`, `timeto`, `sinceid` (aufsteigend ab dieser ID, für Abrufe in Abständen), `page`, `perpage` (höchstens 500). Antwort `total` und `items` mit Kennungen, IP, Nutzlast (JSON) und Zeit. Prüft Kontext, Recht, Feature-Schlüssel (`featuredisabled`) und Kategorie. Jeder Abruf wird nach der Suche protokolliert (`local_ltqaudit:log_read`, Kategorie Datenexport), ein Abruf mit `sinceid` liefert daher den Eintrag des vorigen Abrufs mit.

## Datenschutz

Privacy Provider für `local_ltqaudit_seclog` und den externen Ort „zentrales Logging“. Export der Einträge, in denen die Person Akteur oder betroffen ist; die IP-Adresse nur bei Einträgen, in denen die Person selbst handelte (sonst ist es die Adresse einer anderen Person, etwa der Administration oder der Quelle einer fehlgeschlagenen Anmeldung). Eine Löschanfrage pseudonymisiert nach Muster P5: Akteur und betroffene Person werden auf 0 gesetzt, die Objektkennung von Einträgen über das Konto selbst (Objekttabelle `user`) wird entfernt, der Kontext des Kontos wird auf 0 gesetzt (auch nach Löschung des Kontos, ermittelt über die Einträge zu Anlage und Löschung), ein zufälliges Pseudonym `p-<16 Hex-Zeichen>` steht in der Nutzlast, die IP-Adresse bleibt bis zum Ende der Frist (berechtigtes Interesse an der Aufklärung von Sicherheitsvorfällen, Art. 6 Abs. 1 Buchst. f DSGVO; Abstimmung mit dem Datenschutz offen, OP-5.SP-01). Beim Löschen eines Kontos bleiben die Einträge mit der Kennung bestehen, bis die Frist abläuft oder eine Löschanfrage kommt. Bereits weitergeleitete Zeilen im zentralen Logging unterliegen dessen Aufbewahrung.

## Deinstallation

Entfernt die Tabellen, die Einstellungen und über `\local_ltqconsole\api\lifecycle::purge` die Konsolendaten des Feature-Schlüssels. Das Sicherheitsprotokoll wird dabei unwiderruflich gelöscht; nur bereits weitergeleitete Zeilen bleiben im zentralen Logging für dessen Frist (höchstens 30 Tage). Vor dem Löschen leitet das Plugin eine letzte Zeile `local_ltqaudit:log_uninstalled` weiter und schreibt die Zahl der gelöschten Einträge ins PHP-Fehlerprotokoll. Vor einer Deinstallation den Bericht als CSV sichern, wenn die Einträge noch gebraucht werden.

## Abweichungen von der Spezifikation

- Die Aufbewahrungsfrist steht in der Einstellung `retention`; die Tabelle `local_ltqaudit_retention` mit Fristregeln je Kategorie folgt mit US-E25-008 (R1.5).
- Ein Recht für alle Leseeinstiege, keinem Archetyp zugewiesen (Prüferrollen folgen mit US-E25).
- Das Feldprofil EP-07 wird im Web Service noch nicht angewandt; Ereignisse wie `purge_completed` folgen mit R1.5.
- Wiederherstellungen von Kursen stehen in der Kategorie Konfiguration, weil es keine eigene Kategorie gibt.
- Die Frist kann nicht unter 1095 Tage gesenkt werden, bis US-E25-008 Fristregeln mit Freigabe liefert; das Ausschalten des Feature-Schlüssels wird protokolliert, danach entstehen keine Einträge mehr (Entscheidung der Steuerkonsole, ADR-0007).
- Rollenzuweisungen werden in allen Kontexten erfasst, auch die automatischen bei Einschreibungen (`component` `enrol_*`); ob diese ausgelassen oder getrennt werden, entscheidet die Produktleitung (OP-7.Q03).
- Bei fehlgeschlagenen Web-Service-Anmeldungen steht als Akteur die Person der laufenden Sitzung (meist niemand), wie im Kern; das betroffene Konto ist im Ereignis nicht enthalten.
