# tool_ltqapidocs: Dokumentation der Web Services und OpenAPI 3.1

Admin-Werkzeug für Moodle 5.1 bis 5.3 (ADR-0029). Es dokumentiert alle Web-Service-Funktionen der Plugin-Suite (Komponenten, deren Plugin-Name mit `ltq` beginnt) auf einer barrierefreien Admin-Seite und erzeugt daraus eine OpenAPI-3.1-Beschreibung mit den Erweiterungen `x-ltq-since`, `x-ltq-deprecated`, `x-ltq-feature` und `x-ltq-personal-data` (US-E17-011; 07, Abschnitt 6.3). Quelle sind ausschließlich die Definitionen der External API des Kerns.

Version 0.1.0 (2026121200), MATURITY_ALPHA. Harte Abhängigkeit: `local_ltqconsole` (Feature-Schlüssel `tool_ltqapidocs`, Feature-Schlüssel der übrigen Komponenten).

## Voraussetzungen und Installation

- Moodle 5.1, 5.2 oder 5.3 (`requires` 2025100600, `supported` [501, 503]).
- `local_ltqconsole` ab 2026113001.
- Ordner nach `admin/tool/ltqapidocs` kopieren und das Upgrade ausführen. Die Installation legt das Recht `tool/ltqapidocs:view` und den Web Service `tool_ltqapidocs_get_openapi` an; das Plugin hat keine Tabellen, Dateien oder Einstellungen.

## Einstiege und Rechte

| Einstieg | Recht |
|---|---|
| Website-Administration > Server > Web Services > Web-Service-Dokumentation (`/admin/tool/ltqapidocs/index.php`) | `tool/ltqapidocs:view` im Systemkontext (Archetyp Manager) |
| Download `download.php` (Datei `ltq-openapi.json`) | wie oben |
| Web Service `tool_ltqapidocs_get_openapi` (read, AJAX) | wie oben |
| Kommandozeile `cli/openapi.php` | Zugriff auf den Server |

## Seite

- Zusammenfassung mit Zahl der Funktionen und Komponenten, undokumentierten Funktionen und Hinweisen; Download-Link.
- Suche (Formular mit `role="search"`, sichtbares Label, ohne JavaScript): Name, Komponente oder Beschreibung; die Trefferzahl steht in einer Statusmeldung.
- Navigation je Komponente (`nav` mit Überschrift, Sprunglinks) und je Komponente ein Abschnitt mit Feature-Schlüssel.
- Je Funktion: Beschreibung, Typ, Rechte, AJAX, Anmeldung, Dienste, seit, veraltet, Feature-Schlüssel, personenbezogene Daten; fehlende Beschreibungen und Hinweise als Text; Tabellen der Parameter und Rückgabewerte mit `caption`, `scope`, verschachtelten Namen (`items[].id`) und fokussierbarem Scrollbereich für 320 Pixel.

## OpenAPI 3.1

- Je Funktion eine POST-Operation des REST-Protokolls des Kerns. Der Pfadschlüssel ist `/webservice/rest/server.php#<funktion>`: Der REST-Server nimmt die Funktion aus dem Feld `wsfunction`, OpenAPI verlangt eindeutige Pfade, und das Fragment wird nie gesendet. Das Formularschema enthält `wsfunction` als Konstante und `moodlewsrestformat`; verschachtelte Parameter mit `deepObject` (`name[key]`, `name[0]`). Token als Sicherheitsschema `wstoken` (apiKey).
- Parameter und Rückgaben als JSON Schema 2020-12: Typen nach `PARAM_*` (`x-ltq-param-type` nennt den Typ des Kerns), Pflichtfelder nach `VALUE_REQUIRED` bzw. bei Rückgaben alles außer `VALUE_OPTIONAL`, Standardwerte, geschlossene Objekte (`additionalProperties: false`, wie `validate_parameters()` und `clean_returnvalue()`), `null` nur bei Rückgaben mit `allownull`.
- Antworten: 200 mit `oneOf` aus Rückgabe und Fehlerobjekt `MoodleException` (der REST-Server antwortet auch bei Fehlern mit 200), 403 bei ausgeschalteten Web Services.
- Erweiterungen je Operation:

| Erweiterung | Quelle (Reihenfolge) |
|---|---|
| `x-ltq-since` | Schlüssel `ltqsince` der Funktion in `db/services.php`, Klassenkonstante `LTQ_SINCE`, sonst Release des Plugins |
| `x-ltq-deprecated` | `false`, oder bei `execute_is_deprecated()` des Kerns ein Objekt `since`, `replacedBy`, `removalNotBefore` aus `ltqdeprecated` bzw. `LTQ_DEPRECATED` (Schlüssel `since`, `replacedby`, `removal`); zusätzlich `deprecated: true` |
| `x-ltq-feature` | `ltqfeature` bzw. `LTQ_FEATURE` (die Funktion prüft diesen Schlüssel; nur dann sagt die Beschreibung den Fehler `featuredisabled` zu), sonst der Schlüssel der Komponente in `local_ltqconsole`, wenn sie genau einen deklariert (die Beschreibung sagt dann kein Verhalten zu), sonst `null`. Deklariert eine Komponente mehrere Schlüssel und nennt die Funktion keinen, wird nicht geraten: `null` und Hinweis `ambiguousfeature` |
| `x-ltq-personal-data` | `ltqpersonaldata` bzw. `LTQ_PERSONAL_DATA`, sonst der Privacy Provider der Komponente: `false` bei `null_provider`, `true` bei Metadaten, `null` ohne Provider |
| `x-ltq-component`, `x-ltq-type`, `x-ltq-capabilities`, `x-ltq-ajax`, `x-ltq-login-required`, `x-ltq-services` | Definition des Kerns und Tabelle der Dienste; `x-ltq-services` nennt im Download, im Web Service und in der Kommandozeile nur aktivierte eingebaute Dienste von Plugins (mit Komponente). Von der Administration angelegte und deaktivierte Dienste zeigt nur die Seite, die Kommandozeile mit `--include-custom-services`, weil ihre Namen interne Informationen tragen können |

Die Schlüssel `ltq*` in `db/services.php` ignoriert der Kern (`external_function_info()` und `external_update_descriptions()` lesen nur ihre eigenen Schlüssel). Das Dokument ist deterministisch (gleicher Code, gleiche Site, gleiche Bytes) und steht unter Apache-2.0 (OP-5, ADR-0024 Entscheidung 5). `info.version` ist die Suite-Version aus `tool_ltqmetrics/suiteversion`, sonst das Release dieses Plugins.

Geprüft mit `@redocly/cli` 1.34.3 (`lint`, empfohlene Regeln): gültig, einzige Warnung `no-server-example.com` für die lokale Adresse.

## US-E17-011: Akzeptanzkriterien

- **AK1 (0 undokumentierte Funktionen):** Eine Funktion gilt als undokumentiert, wenn ihr die Beschreibung in `db/services.php` fehlt, wenn ein Parameter oder Rückgabewert keine Beschreibung hat (ein Wert in einer beschriebenen Liste gilt als beschrieben) oder wenn der Kern die Definition nicht lesen kann. Eine benannte Liste oder ein Objekt ohne Beschreibung ist ein Hinweis, weil die Felder beschrieben sind. Der PHPUnit-Test `tests/local/documentation_test.php` prüft alle installierten Funktionen der Suite und schlägt mit der Liste der Lücken fehl; in der CI installiert der Eintrag MOODLE_503_STABLE mit PostgreSQL dafür alle Plugins der Suite mit Web Services als Zusatz-Plugins, sodass der Test dort die ganze Suite prüft (Nachweis mit dem ersten CI-Lauf, OP-7.D02). Für Pipelines außerhalb der CI und lokal: `php admin/tool/ltqapidocs/cli/openapi.php --check` (Exit-Code 3).
- **AK2 (Token mit eingeschränktem Dienst):** Verhalten des Kerns. `webservice_base_server::load_function_info()` lässt nur Funktionen des Dienstes des Tokens zu und lehnt andere mit `webservice_access_exception` (Fehlercode `accessexception`) ab, bevor die Funktion läuft. Protokolliert wird: ungültige Tokens mit dem Ereignis `webservice_login_failed`; abgelehnte Funktionsaufrufe schreibt der REST-Server ins Fehlerprotokoll des Servers (`error_log`, ab Debugging-Stufe MINIMAL); das Ereignis `webservice_function_called` entsteht nur bei zugelassenen Aufrufen. Nachweis: `tests/external/service_restriction_test.php`. Ein Ereignis im Moodle-Protokoll für abgelehnte Funktionen bietet der Kern nicht (offener Punkt).
- **AK3 (Versionierung):** Regel nach ADR-0024: kompatible Änderungen (neue optionale Parameter mit Standardwert, neue optionale Rückgabefelder) bleiben in derselben Funktion; eine inkompatible Änderung erzeugt eine neue Funktion mit Suffix `_v2`. Die alte Funktion bleibt mindestens einen LTS-Zyklus und mindestens 6 Monate erreichbar, meldet `execute_is_deprecated()` = `true` und deklariert `ltqdeprecated` mit `since`, `replacedby` und `removal`. Die OpenAPI-Beschreibung setzt `deprecated: true` und `x-ltq-deprecated`; fehlen die Metadaten, zeigt die Seite einen Hinweis. Neue Funktionen ab dem zweiten Release deklarieren `ltqsince`.
- **AK4 (Modul deaktiviert):** Gemeinsames Verhalten der Suite: bei ausgeschaltetem Feature-Schlüssel die Ausnahme `moodle_exception` mit dem Code `featuredisabled` (Komponente des Plugins oder `local_ltqconsole`) statt eines Serverfehlers. Diese Funktion und die Funktionen von `tool_ltqexport` halten sich daran und deklarieren `ltqfeature`. Die Bestandsaufnahme über alle Plugins steht im QA-Bericht; Korrigiert nach der Bestandsaufnahme (CI-Nachweis offen): `local_ltqexam_extend_session` (OP-7.D04), `local_ltqcontent_save_fieldprofile` (OP-7.D07). Die acht Funktionen in Komponenten mit mehreren Schlüsseln deklarieren ihren Schlüssel seit OP-7.D08 (CI-Nachweis offen).

## Kommandozeile

```
php admin/tool/ltqapidocs/cli/openapi.php [--output=/pfad/ltq-openapi.json] [--component=tool_ltqexport] [--check] [--json] [--include-custom-services]
```

Ohne Optionen schreibt der Befehl das Dokument auf die Standardausgabe. `--json` schreibt genau ein Objekt nach `ltq-cli-result` 1.0.0 (`schemaVersion`, `command` = `openapi`, `status`, `exitCode`, `runUuid`, `changes`, `skipped`, `messages`) mit `functions`, `undocumented`, `hints`, `problems`, `sha256` und dem Dokument (ohne `--output`). Exit-Codes nach ADR-0013: 0 Erfolg, 3 undokumentierte Funktionen mit `--check` oder Datei nicht schreibbar, 4 ungültiger Aufruf. Die Kommandozeile arbeitet auch bei ausgeschaltetem Feature-Schlüssel.

## Feature-Schlüssel und Datenschutz

- Feature-Schlüssel `tool_ltqapidocs` (nur Systemebene, Standard an). Aus: Seite, Download und Web Service melden „Die Web-Service-Dokumentation ist ausgeschaltet.“ (`featuredisabled`); die Kommandozeile bleibt verfügbar.
- Datenschutz P0: `null_provider`. Das Plugin speichert nichts; die Seite zeigt keine Daten der Site außer den Namen der Dienste.
- Weitergabe: Das heruntergeladene Dokument ist zur Weitergabe an Integratorinnen gedacht. Es enthält die Adresse der Website (`servers`) und die Namen der eingebauten Dienste, aber keine von der Administration angelegten Dienste. Vor der Weitergabe eines mit `--include-custom-services` erzeugten Dokuments die Dienstnamen prüfen.

## Versionsunterschiede (ADR-0012)

Die verwendeten Kern-APIs sind in 5.1, 5.2 und 5.3 vorhanden und für diesen Zweck gleich (geprüft gegen die Zweige im Kern-Repository): `core_external\external_api::external_function_info()` (5.3 ergänzt nur `allowcorsrequests`), `external_function_parameters`, `external_single_structure`, `external_multiple_structure`, `external_value`, `external_description` (`desc`, `required`, `default`, `allownull`), Tabellen `external_functions`, `external_services`, `external_services_functions`, `webservice_base_server` und `webservice/rest/server.php`, `core_privacy\local\metadata\null_provider` und `collection`, `core_plugin_manager`, `admin_externalpage` in der Kategorie `webservicesettings`, `send_file()`. Unterschiede je Site (Feature-Schlüssel, Privacy-Angaben, Releases, Suite-Version) beantwortet `classes/local/compat.php`.

## Tests

- PHPUnit (`tool_ltqapidocs_testsuite`, 28 Tests): mehrdeutige Feature-Schlüssel ohne Raten und Zusage von `featuredisabled` nur bei Deklaration, eigene Dienste nicht im weitergegebenen Dokument; Struktur 3.1 mit Pflichtfeldern und auflösbaren Verweisen, Erweiterungen und ihre Quellen, veraltete Funktionen, Abbildung auf JSON Schema, Prüfung auf fehlende Beschreibungen, Determinismus, Suche; 0 undokumentierte Funktionen der installierten Suite; Kommandozeile; Web Service mit Rechten, Anmeldung, Feature-Schlüssel; AK2 mit Token und eingeschränktem Dienst; Seite mit Escaping; Installation, Deinstallation, Sprachdateien, Privacy.
- Behat ohne JavaScript (`apidocs.feature`): Navigation, Suche, Download; Managerin und Person ohne Recht; Feature-Schlüssel aus.
- Behat mit JavaScript (`accessibility.feature`, nur in der CI): axe aus Sicht der Managerin, Suche, leere Suche, 320 Pixel, `theme_ltq` hell und dunkel.

## Abgrenzungen

- Dokumentiert werden die klassischen externen Funktionen. Die Routing-Schicht des Kerns (`/r.php`) nutzt die Suite im MVP nicht (ADR-0024).
- Die Signaturdateien je Funktion (07, Abschnitt 6.3, Zeile „Vertrag“) liegen nicht im Plugin, sondern in `tests/signatures/`; die CI prüft sie mit `.github/scripts/check-signatures.php` (nach gewollter Änderung `--update`). Der Vergleich gegen den letzten Release-Stand mit Prüfung auf kompatible Änderungen fehlt noch (OP-7.D06).
- Die Prüfung auf undokumentierte Funktionen deckt in den Einträgen für 5.1 und 5.2 nur die installierten Plugins ab (`local_ltqconsole` und dieses Plugin); über die ganze Suite läuft sie im Eintrag MOODLE_503_STABLE mit PostgreSQL (OP-7.D02). Eine Prüfung des Dokuments mit einem OpenAPI-Validator in der Pipeline steht aus (lokal `@redocly/cli`).
