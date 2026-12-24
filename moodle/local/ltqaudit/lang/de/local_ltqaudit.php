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
$string['auditor:active'] = 'Aktive Zugriffe';
$string['auditor:add'] = 'Zugriff erteilen';
$string['auditor:ended'] = 'Beendet am';
$string['auditor:endedaccess'] = 'Beendete Zugriffe';
$string['auditor:error:expirypast'] = 'Das Ende des Zugriffs muss in der Zukunft liegen.';
$string['auditor:error:expirytoolate'] = 'Der Zugriff darf höchstens {$a} Tage dauern.';
$string['auditor:error:usernotfound'] = 'Kein aktives Konto hat diesen Anmeldenamen.';
$string['auditor:expires'] = 'Zugriff bis';
$string['auditor:granted'] = 'Lesezugriff auf das Sicherheitsprotokoll und die Datenschutznachweise für {$a->name} bis {$a->date} erteilt.';
$string['auditor:grantedby'] = 'Erteilt von';
$string['auditor:grantedon'] = 'Erteilt am';
$string['auditor:intro'] = 'Prüferinnen und Prüfer lesen das Sicherheitsprotokoll und die Datenschutznachweise und können nichts ändern. Ihr Zugriff endet von selbst an dem Datum, das Sie festlegen. Jede Ansicht und jeder Download wird im Sicherheitsprotokoll festgehalten.';
$string['auditor:none'] = 'Zurzeit hat niemand Zugriff als Prüferin oder Prüfer.';
$string['auditor:person'] = 'Person';
$string['auditor:reason'] = 'Grund';
$string['auditor:reason:expired'] = 'Datum erreicht';
$string['auditor:reason:removed'] = 'Rollenzuweisung entfernt';
$string['auditor:reason:replaced'] = 'Durch neue Erteilung ersetzt';
$string['auditor:reason:revoked'] = 'Widerrufen';
$string['auditor:revoke'] = 'Zugriff von {$a} widerrufen';
$string['auditor:revoked'] = 'Zugriff widerrufen.';
$string['auditor:unknown'] = 'Gelöschtes Konto';
$string['auditor:username'] = 'Anmeldename';
$string['auditor:username_help'] = 'Der Anmeldename des Kontos der Prüferin oder des Prüfers auf dieser Website. Das Konto muss vorhanden und aktiv sein.';
$string['auditors'] = 'Prüferinnen und Prüfer des Sicherheitsprotokolls';
$string['category'] = 'Kategorie';
$string['category:auth'] = 'Konten und Authentifizierung';
$string['category:config'] = 'Konfiguration';
$string['category:export'] = 'Datenexporte';
$string['category:login'] = 'Anmeldung';
$string['category:role'] = 'Rollen und Rechte';
$string['change:changed'] = 'geändert';
$string['change:empty'] = '(leer)';
$string['change:filter'] = 'Anzeigen';
$string['change:intro'] = 'Änderungen an Einstellungen, Feature-Flags, Rollen und Plugins aus dem Sicherheitsprotokoll. Die Werte von Einstellungen stammen aus dem Konfigurationslog der Website. Werte von Passwörtern, Schlüsseln und Tokens werden nie angezeigt: bei einer solchen Einstellung steht nur „geändert“.';
$string['change:kind'] = 'Art';
$string['change:kind:all'] = 'Alle Änderungen';
$string['change:kind:feature'] = 'Feature-Flags';
$string['change:kind:plugin'] = 'Plugins';
$string['change:kind:role'] = 'Rollen und Rechte';
$string['change:kind:setting'] = 'Einstellungen';
$string['change:new'] = 'Neuer Wert';
$string['change:none'] = 'Für diese Auswahl sind keine Änderungen festgehalten.';
$string['change:notinstalled'] = '(nicht installiert)';
$string['change:notrecorded'] = '(nicht festgehalten)';
$string['change:notset'] = '(nicht gesetzt)';
$string['change:old'] = 'Alter Wert';
$string['change:person'] = 'Person';
$string['change:pluginnote'] = 'Plugins: Die Website bemerkt eine Installation, Aktualisierung oder Entfernung innerhalb von 15 Minuten. Der Eintrag trägt den Zeitpunkt des Bemerkens und keine Person.';
$string['change:role'] = 'Rolle {$a}';
$string['change:state:inherit'] = 'geerbt';
$string['change:state:off'] = 'aus';
$string['change:state:on'] = 'an';
$string['change:subject'] = 'Einstellung';
$string['change:total'] = 'Änderungen: {$a}';
$string['change:valuegone'] = '(Wert nicht mehr vorhanden)';
$string['changes'] = 'Änderungsprotokoll der Konfiguration';
$string['context'] = 'Kontext';
$string['dataprotection'] = 'Datenschutznachweise';
$string['dataprotection:acceptances'] = 'Zustimmungen';
$string['dataprotection:completed'] = 'Erledigung';
$string['dataprotection:component'] = 'Komponente';
$string['dataprotection:created'] = 'Angelegt';
$string['dataprotection:days'] = 'Bearbeitungsdauer in Tagen';
$string['dataprotection:firstaccepted'] = 'Erste Zustimmung';
$string['dataprotection:id'] = 'Nummer';
$string['dataprotection:lastaccepted'] = 'Letzte Zustimmung';
$string['dataprotection:noentries'] = 'Keine Einträge.';
$string['dataprotection:none'] = 'keine';
$string['dataprotection:open'] = 'offen';
$string['dataprotection:overdue'] = 'Über 30 Tage';
$string['dataprotection:plugin'] = 'Plugin';
$string['dataprotection:policies'] = 'Richtlinienversionen';
$string['dataprotection:policiesnote'] = 'Moodle speichert nicht, von wann bis wann eine Version galt. Gezeigt werden der heutige Status, das Anlagedatum und die erste und letzte Zustimmung; sie ersetzen keinen Gültigkeitszeitraum.';
$string['dataprotection:policy'] = 'Richtlinie';
$string['dataprotection:provider:missing'] = 'Privacy Provider fehlt';
$string['dataprotection:provider:present'] = 'Privacy Provider vorhanden';
$string['dataprotection:providers'] = 'Privacy Provider';
$string['dataprotection:providersnote'] = 'Prüfung der Privacy API des Moodle-Kerns für jedes installierte Plugin. Ein unvollständiger Provider gilt als fehlend.';
$string['dataprotection:received'] = 'Eingang';
$string['dataprotection:requests'] = 'Betroffenenanfragen';
$string['dataprotection:requestsnote'] = 'Anfragen aus dem Moodle-Datenschutzwerkzeug, neueste zuerst. Die Dauer zählt angefangene Tage, bei offenen Anfragen bis heute. Als Erledigung gilt die letzte Änderung der abgeschlossenen Anfrage; bei abgelaufenen Exporten überschreibt Moodle diesen Zeitpunkt, er ist dann unbekannt.';
$string['dataprotection:state:active'] = 'aktiv';
$string['dataprotection:state:archived'] = 'archiviert';
$string['dataprotection:state:draft'] = 'Entwurf';
$string['dataprotection:status'] = 'Status';
$string['dataprotection:table'] = 'Tabelle der Datenschutznachweise';
$string['dataprotection:total'] = 'Anzahl der Einträge: {$a}';
$string['dataprotection:type'] = 'Typ';
$string['dataprotection:unknown'] = 'unbekannt';
$string['dataprotection:version'] = 'Version';
$string['details'] = 'Details';
$string['downloadcsv'] = 'Gefilterte Einträge als CSV herunterladen';
$string['event'] = 'Ereignis';
$string['event:auditorended'] = 'Zugriff einer Prüferin oder eines Prüfers beendet';
$string['event:auditorgranted'] = 'Zugriff für eine Prüferin oder einen Prüfer erteilt';
$string['event:dataprotectionviewed'] = 'Datenschutznachweise von einer Prüferin oder einem Prüfer angesehen';
$string['event:logdownloaded'] = 'Sicherheitsprotokoll als CSV heruntergeladen';
$string['event:logread'] = 'Sicherheitsprotokoll über den Web Service gelesen';
$string['event:logviewed'] = 'Sicherheitsprotokoll von einer Prüferin oder einem Prüfer angesehen';
$string['event:plugininstalled'] = 'Plugin installiert';
$string['event:pluginremoved'] = 'Plugin entfernt';
$string['event:pluginupdated'] = 'Plugin oder Kern aktualisiert';
$string['event:sourcedownloaded'] = 'Bericht der Audit-Zentrale von einer Prüferin oder einem Prüfer heruntergeladen';
$string['event:sourceviewed'] = 'Bericht der Audit-Zentrale von einer Prüferin oder einem Prüfer angesehen';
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
$string['ltqaudit:manageauditors'] = 'Zugriff von Prüferinnen und Prüfern auf das Sicherheitsprotokoll erteilen und widerrufen';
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
$string['privacy:metadata:grant'] = 'Erteilungen der Prüferrolle: wer von wann bis wann Lesezugriff auf das Sicherheitsprotokoll hatte und wer ihn erteilt und beendet hat. Beendete Erteilungen bleiben als Nachweis ohne Frist; nach der Löschung eines Kontos bleiben sie ohne die Person.';
$string['privacy:metadata:grant:endedby'] = 'Person, die den Zugriff beendet hat';
$string['privacy:metadata:grant:endreason'] = 'Grund für das Ende des Zugriffs';
$string['privacy:metadata:grant:grantedby'] = 'Person, die den Zugriff erteilt hat';
$string['privacy:metadata:grant:timecreated'] = 'Zeitpunkt der Erteilung';
$string['privacy:metadata:grant:timeended'] = 'Zeitpunkt des Endes';
$string['privacy:metadata:grant:timeexpires'] = 'Datum, an dem der Zugriff von selbst endet';
$string['privacy:metadata:grant:userid'] = 'Person mit dem Zugriff';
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
$string['role:description'] = 'Liest das Sicherheitsprotokoll und die Datenschutznachweise bis zum Datum der Erteilung und kann nichts ändern. Die Rolle wird auf der Seite „Prüferinnen und Prüfer des Sicherheitsprotokolls“ zugewiesen, nicht von Hand.';
$string['role:name'] = 'Prüferin/Prüfer';
$string['securitylog'] = 'Sicherheitsprotokoll';
$string['show'] = 'Anzeigen';
$string['source:unavailable'] = 'Bericht derzeit nicht verfügbar';
$string['source:unknown'] = 'Diese Berichtsquelle gibt es nicht.';
$string['sources'] = 'Berichte der Audit-Zentrale';
$string['summary'] = '{$a->total} Einträge entsprechen den Filtern. Einträge werden {$a->days} Tage aufbewahrt und können nicht geändert oder gelöscht werden.';
$string['task:detectpluginchanges'] = 'Installierte, aktualisierte und entfernte Plugins bemerken';
$string['task:expireauditors'] = 'Zugriff von Prüferinnen und Prüfern beenden, deren Datum erreicht ist';
$string['task:purge'] = 'Einträge des Sicherheitsprotokolls nach Ablauf der Frist löschen';
$string['time'] = 'Zeitpunkt';
$string['unknownuser'] = 'unbekanntes Konto (ID {$a})';
$string['userambiguous'] = 'Die Zahl im Feld Konto ist der Anmeldename eines Kontos und die ID eines anderen Kontos, daher werden keine Einträge angezeigt. Für die Suche nach der ID „id:“ vor die Zahl setzen oder die E-Mail-Adresse eingeben.';
$string['usernotfound'] = 'Kein Konto passt zum Wert im Feld Konto, daher werden keine Einträge angezeigt.';
