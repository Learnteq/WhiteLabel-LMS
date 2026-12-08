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
 * German strings of local_ltqaudit.
 *
 * @package    local_ltqaudit
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['actor'] = 'Akteur';
$string['affected'] = 'Betroffene Person';
$string['allcategories'] = 'Alle Kategorien';
$string['category'] = 'Kategorie';
$string['category:auth'] = 'Konten und Authentifizierung';
$string['category:config'] = 'Konfiguration';
$string['category:export'] = 'Datenexporte';
$string['category:login'] = 'Anmeldung';
$string['category:role'] = 'Rollen und Rechte';
$string['context'] = 'Kontext';
$string['details'] = 'Details';
$string['downloadcsv'] = 'Gefilterte Einträge als CSV herunterladen';
$string['event'] = 'Ereignis';
$string['event:logdownloaded'] = 'Sicherheitsprotokoll als CSV heruntergeladen';
$string['event:logread'] = 'Sicherheitsprotokoll über den Web Service gelesen';
$string['event:usersuspended'] = 'Konto gesperrt';
$string['event:userunsuspended'] = 'Kontosperre aufgehoben';
$string['feature_seclog'] = 'Sicherheitsprotokoll';
$string['feature_seclog_desc'] = 'Protokolliert Anmeldungen, Änderungen an Rollen und Rechten, Konfigurationsänderungen, Datenexporte sowie Änderungen an Konten und Authentifizierung in einem Protokoll, das Administratorinnen und Administratoren nicht ändern oder löschen können, und leitet jeden Eintrag an das zentrale Logging weiter (US-E19-010).';
$string['featuredisabled'] = 'Das Sicherheitsprotokoll ist in der Steuerkonsole ausgeschaltet.';
$string['featureoffnotice'] = 'Das Sicherheitsprotokoll ist in der Steuerkonsole ausgeschaltet. Es werden keine neuen Einträge aufgezeichnet; vorhandene Einträge bleiben bis zum Ende der Aufbewahrungsfrist erhalten.';
$string['filtercategory'] = 'Kategorie';
$string['filterdatefrom'] = 'Von (Datum)';
$string['filterdateto'] = 'Bis (Datum)';
$string['filterip'] = 'IP-Adresse';
$string['filterip_help'] = 'Genaue Adresse oder der Anfang mit Punkt oder Doppelpunkt am Ende, zum Beispiel 192.0.2.';
$string['filters'] = 'Sicherheitsprotokoll filtern';
$string['filteruser'] = 'Konto';
$string['filteruser_help'] = 'Anmeldename, E-Mail-Adresse oder ID; „id:“ vor einer Zahl sucht nur nach der ID. Zeigt Einträge, in denen das Konto handelte oder betroffen war.';
$string['forward'] = 'Weiterleitung an das zentrale Logging';
$string['forward:errorlog'] = 'PHP-Fehlerprotokoll';
$string['forward:none'] = 'Keine Weiterleitung (die Tabelle ist die einzige Quelle)';
$string['forward:stderr'] = 'Standardfehlerausgabe des PHP-Prozesses (Standard der Plattform)';
$string['forward:syslog'] = 'Syslog (Facility auth, Kennung ltq-seclog)';
$string['forward_desc'] = 'Jeder Eintrag wird zusätzlich als eine Zeile im Format ltq-seclog 1.0.0 (JSON Lines) nur mit numerischen IDs, ohne Namen, geschrieben. Auf der Plattform übernimmt Fluent Bit die Standardfehlerausgabe. Selbst betriebene Instanzen können ein anderes Ziel wählen oder die Weiterleitung abschalten. Eine fehlgeschlagene Weiterleitung blockiert die Anfrage nie.';
$string['ip'] = 'IP-Adresse';
$string['logcaption'] = 'Einträge des Sicherheitsprotokolls, neueste zuerst';
$string['loginas'] = 'in einer Sitzung „Anmelden als“';
$string['ltqaudit:viewsecuritylog'] = 'Sicherheitsprotokoll ansehen und herunterladen';
$string['nobody'] = 'keine Angabe';
$string['noentries'] = 'Keine Einträge entsprechen den Filtern.';
$string['noip'] = 'keine (Kommandozeile oder Aufgabe)';
$string['nopurges'] = 'Noch kein Löschlauf.';
$string['origin'] = 'Herkunft: {$a}';
$string['personwithid'] = '{$a->name} (ID {$a->id})';
$string['pluginname'] = 'Audit-Zentrale';
$string['privacy:export:actor'] = 'Akteur';
$string['privacy:export:affected'] = 'Betroffene Person';
$string['privacy:metadata:centrallogging'] = 'Jeder Eintrag des Sicherheitsprotokolls wird als Zeile an das zentrale Logging der Plattform weitergeleitet, das ihn 7 Tage mit vollständiger und bis zu 30 Tage mit gekürzter IP-Adresse aufbewahrt.';
$string['privacy:metadata:centrallogging:actor'] = 'ID der handelnden Person';
$string['privacy:metadata:centrallogging:event'] = 'Name des Ereignisses';
$string['privacy:metadata:centrallogging:ip'] = 'IP-Adresse der Anfrage';
$string['privacy:metadata:centrallogging:related'] = 'ID der betroffenen Person';
$string['privacy:metadata:centrallogging:ts'] = 'Zeitpunkt des Ereignisses';
$string['privacy:metadata:seclog'] = 'Sicherheitsprotokoll zur Aufklärung von Sicherheitsvorfällen (US-E19-010). Aufbewahrung bis zum Fristende (Standard drei Jahre); eine Löschanfrage ersetzt jeden Bezug auf die Person (Akteur, betroffene Person, Kontokennung und Kontokontext) durch ein Pseudonym.';
$string['privacy:metadata:seclog:actorid'] = 'Handelnde Person';
$string['privacy:metadata:seclog:category'] = 'Kategorie des Ereignisses';
$string['privacy:metadata:seclog:contextid'] = 'Kontext des Ereignisses';
$string['privacy:metadata:seclog:eventname'] = 'Name des Ereignisses';
$string['privacy:metadata:seclog:ip'] = 'IP-Adresse der Anfrage';
$string['privacy:metadata:seclog:payload'] = 'Kennungen und Zustände des Ereignisses ohne Namen';
$string['privacy:metadata:seclog:relateduserid'] = 'Betroffene Person';
$string['privacy:metadata:seclog:timecreated'] = 'Zeitpunkt des Ereignisses';
$string['pseudonym'] = 'Pseudonym {$a}';
$string['purgecutoff'] = 'Gelöscht wurden Einträge vor';
$string['purgedeleted'] = 'Anzahl gelöscht';
$string['purgelog'] = 'Löschprotokoll';
$string['purgerule'] = '{$a} Tage';
$string['purgerulecolumn'] = 'Fristregel';
$string['purgestatus'] = 'Ergebnis';
$string['purgestatus:done'] = 'Erledigt';
$string['purgestatus:failed'] = 'Fehlgeschlagen';
$string['purgetime'] = 'Zeitpunkt des Laufs';
$string['retention'] = 'Aufbewahrung des Sicherheitsprotokolls';
$string['retention_desc'] = 'Ältere Einträge löscht eine tägliche geplante Aufgabe; jeder Lauf wird ohne Inhalt der gelöschten Einträge im Löschprotokoll festgehalten, und jede Änderung dieser Einstellung wird mit altem und neuem Wert protokolliert. Standard und Minimum drei Jahre (Kategorie Audit-Protokoll), höchstens zehn Jahre.';
$string['securitylog'] = 'Sicherheitsprotokoll';
$string['show'] = 'Anzeigen';
$string['summary'] = '{$a->total} Einträge entsprechen den Filtern. Einträge werden {$a->days} Tage aufbewahrt und können nicht geändert oder gelöscht werden.';
$string['task:purge'] = 'Einträge des Sicherheitsprotokolls nach Ablauf der Frist löschen';
$string['time'] = 'Zeitpunkt';
$string['unknownuser'] = 'unbekanntes Konto (ID {$a})';
$string['userambiguous'] = 'Die Zahl im Feld Konto ist der Anmeldename eines Kontos und die ID eines anderen Kontos, daher werden keine Einträge angezeigt. Für die Suche nach der ID „id:“ vor die Zahl setzen oder die E-Mail-Adresse eingeben.';
$string['usernotfound'] = 'Kein Konto passt zum Wert im Feld Konto, daher werden keine Einträge angezeigt.';
