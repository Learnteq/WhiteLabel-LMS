<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Language strings of tool_ltqapidocs (German).
 *
 * @package    tool_ltqapidocs
 * @category   string
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['ajax'] = 'Aus den Seiten aufrufbar (AJAX)';
$string['backtotop'] = 'Zurück zur Liste der Komponenten';
$string['capabilities'] = 'Rechte';
$string['cli_help_openapi'] = 'Schreibt die OpenAPI-3.1-Beschreibung der Web Services der Suite (Komponenten, deren Plugin-Name mit ltq
beginnt), erzeugt aus den Definitionen des Kerns.

Optionen:
  --output=PFAD         Dokument in diese Datei statt auf die Standardausgabe schreiben.
  --component=NAME      Nur die Funktionen dieser Komponente, zum Beispiel tool_ltqexport.
  --check               Exit-Code 3, wenn einer Funktion Beschreibungen fehlen (0 undokumentierte Funktionen, US-E17-011 AK1).
  --include-custom-services
                        Auch die von der Administration angelegten und die deaktivierten Dienste nennen (x-ltq-services).
                        Nur für den internen Gebrauch: Die Namen können interne Informationen enthalten.
  --json                Ein JSON-Objekt im Format ltq-cli-result 1.0.0 schreiben.
  -h, --help            Diese Hilfe ausgeben.

Exit-Codes: 0 Erfolg, 3 undokumentierte Funktionen mit --check oder Datei nicht schreibbar, 4 ungültiger Aufruf.

Beispiel:
  php admin/tool/ltqapidocs/cli/openapi.php --check --output=/tmp/ltq-openapi.json --json';
$string['cli_summary'] = 'Funktionen: {$a->functions}. Undokumentierte Funktionen: {$a->undocumented}. Hinweise: {$a->hints}.';
$string['cli_unknowncomponent'] = 'Die Komponente {$a} gehört nicht zur Suite.';
$string['cli_unknownoption'] = 'Unbekannte Option: {$a}';
$string['cli_writefailed'] = 'Die Datei {$a} konnte nicht geschrieben werden.';
$string['cli_written'] = 'Geschrieben nach {$a}.';
$string['col_default'] = 'Standard';
$string['col_description'] = 'Beschreibung';
$string['col_name'] = 'Name';
$string['col_presence'] = 'Vorhanden';
$string['col_type'] = 'Typ';
$string['components'] = 'Komponenten';
$string['deprecated'] = 'Veraltet';
$string['deprecated_removal'] = 'Nicht vor {$a} entfernt.';
$string['deprecated_replacedby'] = 'Stattdessen {$a} verwenden.';
$string['deprecated_since'] = 'Seit {$a}.';
$string['deprecated_yes'] = 'Ja.';
$string['deprecatedlabel'] = 'Veraltet';
$string['download'] = 'OpenAPI-3.1-Beschreibung herunterladen (JSON)';
$string['errorsheading'] = 'Fehlende Beschreibungen:';
$string['feature_apidocs'] = 'Web-Service-Dokumentation';
$string['feature_apidocs_desc'] = 'Seite, Download und Web Service mit der OpenAPI-Beschreibung der Web Services der Suite. Die Kommandozeile bleibt verfügbar.';
$string['featuredisabled'] = 'Die Web-Service-Dokumentation ist ausgeschaltet.';
$string['featurekey'] = 'Feature-Schlüssel';
$string['functioncount'] = 'Funktionen: {$a}';
$string['hintsheading'] = 'Hinweise:';
$string['intro'] = 'Web-Service-Funktionen der Plugins der Suite auf dieser Website, gelesen aus den Definitionen des Kerns. Aufruf über das REST-Protokoll mit einem Token eines Dienstes, der die Funktion enthält. Die OpenAPI-Beschreibung enthält dieselben Angaben für Werkzeuge.';
$string['issue_ambiguousfeature'] = 'Die Komponente deklariert mehrere Feature-Schlüssel ({$a}); die Funktion nennt ihren Schlüssel nicht (ltqfeature oder LTQ_FEATURE).';
$string['issue_deprecatedmismatch'] = 'Die Metadaten kennzeichnen die Funktion als veraltet, aber die Funktion hat keine Abkündigungsmethode des Kerns.';
$string['issue_deprecatednoinfo'] = 'Veraltet ohne Version und Ersatz in den Metadaten (ltqdeprecated).';
$string['issue_invalid'] = 'Die Definition ist nicht lesbar: {$a}';
$string['issue_nodescription'] = 'Die Funktion hat keine Beschreibung in db/services.php.';
$string['issue_structnodesc'] = 'Liste oder Objekt ohne Beschreibung: {$a}';
$string['issue_unknownfeature'] = 'Der Feature-Schlüssel {$a} ist in der Steuerkonsole nicht deklariert.';
$string['issue_valuenodesc'] = 'Wert ohne Beschreibung: {$a}';
$string['listof'] = 'Liste von {$a}';
$string['loginrequired'] = 'Anmeldung nötig';
$string['ltqapidocs:view'] = 'Web-Service-Dokumentation der Suite ansehen';
$string['nocapabilities'] = 'Keine deklariert';
$string['nodescription'] = 'Keine Beschreibung.';
$string['nofeature'] = 'Keiner';
$string['nofunctions'] = 'Keine Funktion passt.';
$string['noparams'] = 'Keine Parameter.';
$string['noreturns'] = 'Kein Rückgabewert.';
$string['noservices'] = 'Keine';
$string['paramsof'] = 'Parameter von {$a}';
$string['personaldata'] = 'Personenbezogene Daten (Datenschutzangabe)';
$string['personaldata_unknown'] = 'Nicht angegeben';
$string['pluginname'] = 'Web-Service-Dokumentation';
$string['presence_always'] = 'Immer';
$string['presence_optional'] = 'Optional';
$string['presence_required'] = 'Pflicht';
$string['privacy:metadata'] = 'Die Web-Service-Dokumentation speichert keine personenbezogenen Daten. Sie wird aus dem Code der Plugins erzeugt.';
$string['returnsof'] = 'Rückgabewerte von {$a}';
$string['search'] = 'Funktionen suchen';
$string['search_help'] = 'Name, Komponente oder Beschreibung, zum Beispiel export.';
$string['searchbutton'] = 'Suchen';
$string['searchresult'] = 'Funktionen zu „{$a->query}“: {$a->count}.';
$string['services'] = 'Dienste';
$string['showall'] = 'Alle Funktionen anzeigen';
$string['since'] = 'Seit';
$string['summary'] = 'Funktionen: {$a->functions} in {$a->components} Komponenten. Undokumentierte Funktionen: {$a->undocumented}. Hinweise: {$a->hints}.';
$string['type'] = 'Typ';
