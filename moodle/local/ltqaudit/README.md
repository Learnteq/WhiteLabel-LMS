# local_ltqaudit: Audit-Zentrale (Teilfunktion Sicherheitsprotokoll)

Lokales Plugin für Moodle 5.1 bis 5.3 (Epic E19, später E25). Version 0.1.0 enthält die MVP-Teilfunktion Sicherheitsprotokoll nach US-E19-010 (0.2.0 ergänzt die Prüferrolle, 0.3.0 das Änderungsprotokoll der Konfiguration, siehe unten): Anmeldungen, Rollen- und Rechteänderungen, Konfigurationsänderungen, Datenexporte sowie Konto- und Authentifizierungsereignisse werden in eine unveränderliche Tabelle geschrieben, im Format `ltq-seclog` 1.0.0 an das zentrale Logging weitergeleitet und nach der Fristregel der Kategorie Audit-Protokoll gelöscht. Registrierbare Berichtsquellen (US-E28-008) stehen weiter unten; die übrigen Funktionen der Audit-Zentrale aus E25 folgen in späteren Inkrementen.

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
| Website-Administration > Berichte > Änderungsprotokoll der Konfiguration (`changes.php`, ab 0.3.0) | `local/ltqaudit:viewsecuritylog` |
| Website-Administration > Berichte > Prüferinnen und Prüfer des Sicherheitsprotokolls (`auditors.php`, ab 0.2.0) | `local/ltqaudit:manageauditors` (RISK_PERSONAL, RISK_CONFIG, keinem Archetyp zugewiesen) |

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

## Prüferrolle mit befristetem Lesezugriff (US-E25-001, ab 0.2.0)

- Die Installation legt die Rolle „Prüferin/Prüfer“ an (Kurzname `ltqauditor`, nur Systemkontext, ohne Archetyp). Sie hat genau ein Recht: `local/ltqaudit:viewsecuritylog` (lesend). Einstellungen, Bewertungen und Nutzerdaten kann sie nicht ändern (AK1).
- Auf der Seite „Prüferinnen und Prüfer des Sicherheitsprotokolls“ erteilt die Instanz-Admin den Zugriff: Anmeldename des Kontos und „Zugriff bis“ (Vorschlag 14 Tage, höchstens 365 Tage). Die Seite zeigt aktive und beendete Zugriffe und widerruft einen Zugriff mit einem Knopf.
- Jede Erteilung ist eine Zeile in `local_ltqaudit_grant` und eine Rollenzuweisung des Kerns mit der Komponente `local_ltqaudit` und der Kennung der Erteilung. Eine neue Erteilung für dieselbe Person ersetzt die alte.
- Ist das Datum erreicht, endet der Zugriff beim nächsten Aufruf des Sicherheitsprotokolls oder des Web Service durch die Person, noch vor der Rechteprüfung, und spätestens mit der geplanten Aufgabe `expire_auditor_grants` (alle 15 Minuten) (AK2). Die Aufgabe schließt auch Erteilungen, deren Rollenzuweisung nicht mehr besteht, etwa nach der Löschung des Kontos.
- Maßgeblich für das Ende eines Zugriffs ist der eigene Eintrag `auditor_ended` (Akteur 0 bei Ablauf). Im Eintrag `role_unassigned` des Kerns steht als Akteur, wer die Anfrage ausgelöst hat: bei Ablauf über die geplante Aufgabe das Konto des Cron, bei Ablauf durch den eigenen Aufruf die Prüferin selbst.
- Protokoll (AK3): Erteilung und Ende stehen als eigene Einträge `local_ltqaudit:auditor_granted` und `local_ltqaudit:auditor_ended` in der Kategorie Rollen, zusätzlich zu den Ereignissen `role_assigned` und `role_unassigned` des Kerns. Jede Ansicht des Sicherheitsprotokolls durch eine Person mit aktiver Erteilung steht als `local_ltqaudit:log_viewed` in der Kategorie Exporte, mit Zahlen und der Art der Filter, ohne Filterwerte; Ansichten der Datenschutznachweise stehen getrennt als `local_ltqaudit:dataprotection_viewed`; Downloads und Abrufe über den Web Service werden wie bisher für alle Personen festgehalten.
- Keine andere Rolle darf die Prüferrolle zuweisen. Website-Admins können sie trotzdem von Hand zuweisen oder das Recht `local/ltqaudit:viewsecuritylog` einer anderen Rolle geben; beides hat dann keine Frist, ist eine bewusste Entscheidung der Instanz-Admin und steht im Sicherheitsprotokoll (OP-7.N27-02).

## Änderungsprotokoll der Konfiguration (US-E25-003, ab 0.3.0)

- Seite „Änderungsprotokoll der Konfiguration“ unter Website-Administration > Berichte (`changes.php`), Recht `local/ltqaudit:viewsecuritylog`. Sie ist eine Sicht auf das Sicherheitsprotokoll: je Änderung Zeitpunkt, Art, Einstellung, alter Wert, neuer Wert und Person (AK1). Der Filter „Art“ trennt Einstellungen, Feature-Flags, Rollen und Rechte sowie Plugins (AK2).
- **Einstellungen:** Das Sicherheitsprotokoll speichert weiterhin keine Werte. Alter und neuer Wert kommen beim Anzeigen aus dem Konfigurationslog des Kerns (`config_log`), auf das der Eintrag zeigt. Lange Werte werden auf 200 Zeichen gekürzt.
- **Geheimnisse (AK3):** Enthält der Name einer Einstellung `pass`, `pwd`, `secret`, `token`, `key`, `salt`, `credential`, `private` oder `signature`, zeigt die Seite keinen Wert, nur „geändert“. Dasselbe gilt, wenn im Konfigurationslog des Kerns schon Sternchen oder ein verschlüsselter Wert stehen (Passwort-Einstellungen jedes Namens). Ausgenommen von der Namensregel sind die Passwortregeln des Kerns und die Gültigkeit von Tokens (`PUBLIC_CORE_SETTINGS`, zum Beispiel `minpasswordlength`): das sind Regeln, keine Geheimnisse, und sie werden mit altem und neuem Wert gezeigt. Die Regel verbirgt im Zweifel zu viel. Der Kern speichert bei Passwort-Einstellungen ohnehin nur Sternchen; bei gewöhnlichen Textfeldern mit Schlüsseln steht der Wert aber im Konfigurationslog des Kerns und ist dort für Website-Admins sichtbar. Das Plugin ändert daran nichts.
- **Feature-Flags:** alter und neuer Zustand (an, aus, geerbt) aus dem Ereignis der Steuerkonsole, dazu Freigaben.
- **Rollen und Rechte:** Rolle, Recht, alte und neue Berechtigung; dazu angelegte, geänderte und gelöschte Rollen und die Erlaubnisse zum Zuweisen, Überschreiben, Wechseln und Sehen.
- **Plugins:** Der Kern hat kein Ereignis für Installation, Aktualisierung oder Deinstallation. Die geplante Aufgabe `detect_plugin_changes` (alle 15 Minuten) vergleicht die Versionen in der Datenbank mit dem zuletzt bekannten Stand (Einstellung `pluginsnapshot`) und schreibt die Einträge `local_ltqaudit:plugin_installed`, `plugin_updated` und `plugin_removed` (Kategorie Konfiguration). Der Eintrag trägt den Zeitpunkt des Bemerkens, keine Person und keine IP-Adresse; die Seite selbst löst den Vergleich nicht aus. Der erste Lauf speichert nur den Stand. Auch eine neue Version des Kerns erscheint als Aktualisierung von `core`.
- Einstellungen, die geändert wurden, während der Feature-Schlüssel aus war oder bevor das Plugin installiert war, stehen nur im Konfigurationslog des Kerns und fehlen auf dieser Seite. Dasselbe gilt für Änderungen während eines Upgrades und für Standardwerte, die die Kommandozeile setzt.
- Mit ausgeschaltetem Feature-Schlüssel wird nichts verglichen; Änderungen aus dieser Zeit erscheinen beim nächsten Vergleich mit dem Zeitpunkt des Bemerkens.
- Nicht im Änderungsprotokoll: Voreinstellungen von `tool_ltqpresets`, Wiederherstellungen und Web-Service-Dienste. Sie stehen weiter im Sicherheitsprotokoll.

## Datenschutznachweise (US-E25-004, ab 0.4.0)

Website-Administration > Berichte > Datenschutznachweise (`dataprotection.php`, Recht `local/ltqaudit:viewsecuritylog`, also auch für die Prüferrolle; jede Ansicht mit aktiver Erteilung wird protokolliert). Nur lesend, ohne eigene Tabelle. Ist der Feature-Schlüssel aus, zeigt die Seite nur den Hinweis.

- **Betroffenenanfragen** (AK1): Nummer, Typ, Status, Eingang, Erledigung, Dauer in angefangenen Tagen, Markierung über 30 Tage; 50 je Seite; keine Namen und keine Kommentare. Quelle ist `tool_dataprivacy_request`. Der Kern speichert kein Erledigungsdatum: als Erledigung gilt die letzte Änderung einer abgeschlossenen, abgelehnten oder abgebrochenen Anfrage. Bei abgelaufenen Exporten überschreibt der Kern diesen Zeitpunkt; Erledigung und Dauer sind dann „unbekannt“, die Markierung ebenfalls, außer selbst der Ablauf lag innerhalb von 30 Tagen. Löschungen erscheinen als Anfragen vom Typ Löschung; Löschungen nach Aufbewahrungsfristen (`admin/tool/dataprivacy/datadeletion.php`) sind nicht enthalten. Wird eine Anfrage im Kern erneut eingereicht (`resubmit_request()`), entsteht eine neue Anfrage: Die Frist von 30 Tagen beginnt dort neu, die ursprüngliche steht als abgelehnt mit ihrer eigenen Dauer im Bericht. Die Seite setzt voraus, dass `tool_dataprivacy` und `tool_policy` installiert sind.
- **Richtlinienversionen** (AK2, nur teilweise): je Version Status, Anlagedatum, erste und letzte Zustimmung und Anzahl der Zustimmungen (nur `status` 1). Einen Gültigkeitszeitraum speichert `tool_policy` nicht.
- **Privacy Provider** (AK3): jedes installierte Plugin mit „Privacy Provider vorhanden“ oder „fehlt“, fehlende zuerst, geprüft mit `\core_privacy\manager::component_is_compliant()`. Die ausführliche Ansicht des Kerns (`admin/tool/dataprivacy/pluginregistry.php`) bleibt den Datenschutzbeauftragten vorbehalten.

## Berichtsquellen registrieren (US-E28-008, EP-11)

Andere Plugins zeigen eigene Berichte in der Audit-Zentrale (Website-Administration > Berichte > Berichte der Audit-Zentrale, `sources.php`). Eine Quelle besteht aus zwei Teilen:

1. Ein Systembericht des Report Builders im eigenen Namensraum, abgeleitet von `\local_ltqaudit\reportbuilder\local\systemreports\source_report`, mit `initialise()` und Entitäten des Report Builders.
2. Ein Callback zum Hook `\local_ltqaudit\hook\report_sources` in `db/hooks.php`.

```php
public static function register(\local_ltqaudit\hook\report_sources $hook): void {
    $hook->add(
        new \lang_string('report_usage', 'local_ltqexample'),
        \local_ltqexample\reportbuilder\local\systemreports\usage::class,
        'local/ltqexample:view'
    );
}
```

- Ohne vorhandenes Recht, mit einer fremden Klasse oder einer Klasse, die nicht von `source_report` abgeleitet ist, wird die Registrierung mit einer Entwicklerwarnung abgewiesen.
- Sichtbar ist eine Quelle nur mit `local/ltqaudit:viewsecuritylog` und dem Recht der Quelle, beide im Systemkontext, und bei eingeschaltetem Feature-Schlüssel `local_ltqaudit` (sowie dem optionalen vierten Parameter, einem Feature-Schlüssel der Quelle). Die Prüfung ist in `source_report` final und gilt damit auch für Blättern, Filtern und Download. Die Prüferrolle hat das Recht der Quelle nicht von selbst.
- Berichtsparameter kommen vom Browser und sind nicht vertrauenswürdig. Die Quelle zeigt keine Daten, die ihr Recht nicht deckt, und stützt sich nicht auf den übergebenen Kontext.
- Wirft eine Quelle beim Laden einen Fehler, steht an ihrer Stelle „Bericht derzeit nicht verfügbar“; der Fehler wird mit dem Klassennamen protokolliert.
- Jede Ansicht durch eine Person mit aktiver Prüfer-Erteilung steht als `local_ltqaudit:source_viewed` im Sicherheitsprotokoll, ein Download als `local_ltqaudit:source_downloaded`.
- Nach der Deinstallation eines Plugins verschwinden Bericht und Menüpunkt, weil nichts Eigenes gespeichert wird. Der Kern legt je Systembericht eine technische Zeile in `reportbuilder_report` an, die stehen bleibt und nirgends angezeigt wird.
- Für frei zusammenstellbare Berichte im Report Builder liefert das Plugin zusätzlich eine `reportbuilder\datasource`-Klasse; diese findet der Kern selbst, und dort gelten die Rechte des Report Builders, nicht die der Audit-Zentrale.

## Web Service

`local_ltqaudit_get_security_log`: Filter `category`, `userid`, `timefrom`, `timeto`, `sinceid` (aufsteigend ab dieser ID, für Abrufe in Abständen), `page`, `perpage` (höchstens 500). Antwort `total` und `items` mit Kennungen, IP, Nutzlast (JSON) und Zeit. Prüft Kontext, Recht, Feature-Schlüssel (`featuredisabled`) und Kategorie. Jeder Abruf wird nach der Suche protokolliert (`local_ltqaudit:log_read`, Kategorie Datenexport), ein Abruf mit `sinceid` liefert daher den Eintrag des vorigen Abrufs mit.

## Datenschutz

Privacy Provider für `local_ltqaudit_seclog` und den externen Ort „zentrales Logging“. Export der Einträge, in denen die Person Akteur oder betroffen ist; die IP-Adresse nur bei Einträgen, in denen die Person selbst handelte (sonst ist es die Adresse einer anderen Person, etwa der Administration oder der Quelle einer fehlgeschlagenen Anmeldung). Eine Löschanfrage pseudonymisiert nach Muster P5: Akteur und betroffene Person werden auf 0 gesetzt, die Objektkennung von Einträgen über das Konto selbst (Objekttabelle `user`) wird entfernt, der Kontext des Kontos wird auf 0 gesetzt (auch nach Löschung des Kontos, ermittelt über die Einträge zu Anlage und Löschung), ein zufälliges Pseudonym `p-<16 Hex-Zeichen>` steht in der Nutzlast, die IP-Adresse bleibt bis zum Ende der Frist (berechtigtes Interesse an der Aufklärung von Sicherheitsvorfällen, Art. 6 Abs. 1 Buchst. f DSGVO; Abstimmung mit dem Datenschutz offen, OP-5.SP-01). Beim Löschen eines Kontos bleiben die Einträge mit der Kennung bestehen, bis die Frist abläuft oder eine Löschanfrage kommt. Bereits weitergeleitete Zeilen im zentralen Logging unterliegen dessen Aufbewahrung.

Ab 0.2.0 zusätzlich `local_ltqaudit_grant`: Export der Erteilungen, an denen die Person als Prüferin oder Prüfer, als erteilende oder als beendende Person beteiligt war (ohne die anderen Beteiligten). Eine Löschung beendet einen aktiven Zugriff der Person und lässt die Erteilung als Nachweis ohne die Person stehen (Muster P5).

## Deinstallation

Ab 0.2.0 verlieren zuerst alle Prüferinnen und Prüfer ihre Rollenzuweisung. Die Rolle `ltqauditor` bleibt ohne Rechte bestehen, wie die Rolle der Führungskräfte von `local_ltqteamview` (Entscheidung D7).

Entfernt die Tabellen, die Einstellungen und über `\local_ltqconsole\api\lifecycle::purge` die Konsolendaten des Feature-Schlüssels. Das Sicherheitsprotokoll wird dabei unwiderruflich gelöscht; nur bereits weitergeleitete Zeilen bleiben im zentralen Logging für dessen Frist (höchstens 30 Tage). Vor dem Löschen leitet das Plugin eine letzte Zeile `local_ltqaudit:log_uninstalled` weiter und schreibt die Zahl der gelöschten Einträge ins PHP-Fehlerprotokoll. Vor einer Deinstallation den Bericht als CSV sichern, wenn die Einträge noch gebraucht werden.

## Abweichungen von der Spezifikation

- EP-11 nennt für die Registrierung eine `datasource`-Klasse. Gebaut ist ein Systembericht: Eine Datenquelle lässt sich nur als gespeicherter eigener Bericht anzeigen, dessen Zugriff der Kern über Zielgruppen und `moodle/reportbuilder:view` regelt und nicht über das deklarierte Recht (US-E28-008 AK4). Die Komponente wird aus dem Callback bestimmt, der Feature-Schlüssel ist optional.
- Die Audit-Zentrale verlangt `local/ltqaudit:viewsecuritylog` statt eines eigenen Rechts `local/ltqaudit:view`. Der Web Service `local_ltqaudit_get_report_sources` und die Aufbewahrungskategorien (EP-12) sind nicht gebaut.
- Die Aufbewahrungsfrist steht in der Einstellung `retention`; die Tabelle `local_ltqaudit_retention` mit Fristregeln je Kategorie folgt mit US-E25-008 (R1.5).
- Ein Recht für alle Leseeinstiege, keinem Archetyp zugewiesen. Die Prüferrolle (US-E25-001) kommt mit 0.2.0; die weiteren Storys aus E25 (Stichtagsbericht, Änderungsprotokoll, Datenschutznachweise) folgen.
- US-E25-001 nennt die „Audit-Zentrale“; in 0.2.0 besteht sie aus dem Sicherheitsprotokoll. Weitere Bereiche bekommen eigene Leserechte, die die Rolle dann zusätzlich erhält.
- Das Feldprofil EP-07 wird im Web Service noch nicht angewandt; Ereignisse wie `purge_completed` folgen mit R1.5.
- Wiederherstellungen von Kursen stehen in der Kategorie Konfiguration, weil es keine eigene Kategorie gibt.
- Die Frist kann nicht unter 1095 Tage gesenkt werden, bis US-E25-008 Fristregeln mit Freigabe liefert; das Ausschalten des Feature-Schlüssels wird protokolliert, danach entstehen keine Einträge mehr (Entscheidung der Steuerkonsole, ADR-0007).
- Rollenzuweisungen werden in allen Kontexten erfasst, auch die automatischen bei Einschreibungen (`component` `enrol_*`); ob diese ausgelassen oder getrennt werden, entscheidet die Produktleitung (OP-7.Q03).
- Bei fehlgeschlagenen Web-Service-Anmeldungen steht als Akteur die Person der laufenden Sitzung (meist niemand), wie im Kern; das betroffene Konto ist im Ereignis nicht enthalten.
