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
 * Language strings of local_ltqteamview (German).
 *
 * @package    local_ltqteamview
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['cachedef_hasteam'] = 'Ob eine Person Teammitglieder hat (Hauptnavigation)';
$string['compliancelink'] = 'Team an Pflichtschulungen erinnern (Team-Compliance)';
$string['datatype:completionstate'] = 'Abschlussstatus je dienstlich zugewiesener Schulung (offen, in Bearbeitung, abgeschlossen, überfällig)';
$string['datatype:compliancemembership'] = 'Dein Name in der Liste des Teams, ohne Status oder Frist deiner Pflichtschulungen';
$string['datatype:compliancestate'] = 'Status und Frist deiner Pflichtschulungen';
$string['datatype:compliancestateonly'] = 'Status deiner Pflichtschulungen, ohne Frist';
$string['datatype:duedate'] = 'Frist je dienstlich zugewiesener Schulung';
$string['datatype:escalation'] = 'Anzahl deiner überfälligen Pflichtschulungen, ohne Kursnamen';
$string['datatype:membership'] = 'Dein Name in der Liste des Teams';
$string['deadline'] = 'Frist';
$string['dutyenrolmethods'] = 'Einschreibemethoden dienstlicher Schulungen';
$string['dutyenrolmethods_desc'] = 'Kurse mit Abschlussverfolgung, in die eine Person über eine dieser Methoden eingeschrieben ist, gelten als durch das Bildungsmanagement zugewiesene Schulungen. Selbsteinschreibung, Gastzugang und Einschreibung gegen Bezahlung zählen nie. Pflichtschulungen aus local_ltqcompliance zählen immer.';
$string['error:ambiguousmanager'] = 'Die ID-Nummer oder der Abgleichswert der Führungskraft gehört zu mehr als einem Konto';
$string['error:ambiguousperson'] = 'Die ID-Nummer der Person gehört zu mehr als einem Konto';
$string['error:columncount'] = 'Die Zeile hat mehr Spalten als die Kopfzeile';
$string['error:duplicaterow'] = 'Die Person steht schon in einer früheren Zeile';
$string['error:emptyperson'] = 'Die ID-Nummer der Person ist leer';
$string['error:fieldunlocked'] = 'Das Profilfeld der Führungskraft ist nicht gesperrt. Personen könnten es selbst ändern; es wird keine Führungskraft abgeleitet.';
$string['error:file'] = 'Die Datei konnte nicht gelesen werden: {$a}';
$string['error:idnumberunlocked'] = 'Die ID-Nummer ist nicht in jeder Authentifizierungsart gesperrt. Personen könnten sie selbst ändern; der Import ist nicht möglich.';
$string['error:managernovalue'] = 'Das Konto der Führungskraft hat keinen Wert in der Spalte, über die Führungskräfte gefunden werden (Einstellung „Wert im Profilfeld“)';
$string['error:managersuspended'] = 'Das Konto der Führungskraft ist gesperrt';
$string['error:matchunsafe'] = 'Personen können die Spalte ändern, über die die Führungskraft gefunden wird (Anmeldename bei eingeschalteter Selbstregistrierung, ID-Nummer nicht gesperrt oder dieselbe E-Mail-Adresse für mehrere Konten erlaubt); es wird keine Führungskraft abgeleitet.';
$string['error:missingcolumns'] = 'Die Datei braucht die Spalten personalnummer und personalnummer_fuehrungskraft (oder idnumber und manageridnumber).';
$string['error:nofield'] = 'In den Einstellungen ist kein Profilfeld der Führungskraft gewählt.';
$string['error:norole'] = 'In den Einstellungen ist keine Rolle der Führungskräfte gewählt.';
$string['error:selfassignment'] = 'Person und Führungskraft sind dasselbe Konto';
$string['error:toolarge'] = 'Die Datei ist größer als 5 MB.';
$string['error:unknownmanager'] = 'Kein Konto mit der ID-Nummer der Führungskraft';
$string['error:unknownperson'] = 'Kein Konto mit der ID-Nummer der Person';
$string['event:member_access_denied'] = 'Zugriff auf eine Person außerhalb des Teams verweigert';
$string['event:relations_imported'] = 'Führungskräfte importiert';
$string['event:team_status_viewed'] = 'Team-Status angesehen';
$string['feature_relations'] = 'Führungskräfte aus Profilfeld und Import';
$string['feature_relations_desc'] = 'Leitet die Rolle der Führungskraft im Nutzerkontext jeder mitarbeitenden Person aus dem gesperrten Profilfeld (Single Sign-on, Verzeichnis oder Administration) und aus dem CSV-Import ab, stündlich und nach jeder Änderung. Zeigt niemandem Daten; Team-Sicht und Eskalation haben eigene Schlüssel. Der Entzug bei Sperrung läuft immer. Das Ausschalten entfernt alle abgeleiteten Zuweisungen; manuelle Zuweisungen bleiben.';
$string['feature_teamview'] = 'Team-Sicht für Führungskräfte';
$string['feature_teamview_desc'] = 'Führungskräfte sehen Abschlussstatus und Frist der dienstlich zugewiesenen Schulungen ihrer direkten Mitarbeitenden, nur die Felder der Freigabe. Personenbezogene Auswertung für Dritte: braucht eine dokumentierte Freigabe (Betriebsvereinbarung, § 87 Abs. 1 Nr. 6 BetrVG).';
$string['feature_transparency'] = 'Wer sieht meine Lerndaten';
$string['feature_transparency_desc'] = 'Seite im Benutzermenü und im Profil, die jeder Person zeigt, welche Führungskräfte und Rollen welche ihrer Lerndaten sehen, und ein Hinweis bei Änderungen.';
$string['featuredisabled'] = 'Diese Funktion ist ausgeschaltet.';
$string['filter:all'] = 'Alle Status';
$string['filter:apply'] = 'Anzeigen';
$string['filter:status'] = 'Status anzeigen';
$string['import'] = 'Führungskräfte importieren';
$string['import:actions'] = 'Prüfen oder importieren';
$string['import:apply'] = 'Importieren';
$string['import:delimiter'] = 'Trennzeichen';
$string['import:encoding'] = 'Kodierung';
$string['import:file'] = 'CSV-Datei';
$string['import:file_help'] = 'Eine CSV-Datei mit Kopfzeile und den Spalten personalnummer (ID-Nummer der Person) und personalnummer_fuehrungskraft (ID-Nummer der Führungskraft); idnumber und manageridnumber werden ebenfalls angenommen. Eine leere zweite Spalte entfernt die Führungskraft. Höchstens 5 MB.';
$string['import:preview'] = 'Prüfen ohne Import';
$string['importintro'] = 'Der Import schreibt die Führungskraft in das gesperrte Profilfeld jeder Person und leitet die Rollenzuweisung sofort ab. Prüfen Sie die Datei zuerst: Die Prüfung schreibt nichts.';
$string['ltqteamview:managerelations'] = 'Führungskräfte importieren und prüfen';
$string['ltqteamview:view'] = 'Team-Sicht nutzen';
$string['ltqteamview:viewmember'] = 'Dienstliche Schulungen eines Teammitglieds sehen';
$string['ltqteamview:viewvisibility'] = 'Sehen, wer die eigenen Lerndaten sieht';
$string['managerfield'] = 'Profilfeld der Führungskraft';
$string['managerfield_desc'] = 'Gesperrtes eigenes Profilfeld mit Anmeldename, ID-Nummer oder E-Mail-Adresse der Führungskraft. Nur gesperrte Felder werden angeboten; Single Sign-on, Verzeichnis oder Administration füllen es.';
$string['managermatch'] = 'Wert im Profilfeld';
$string['managermatch_desc'] = 'Spalte des Kontos der Führungskraft, die das Profilfeld enthält. Die ID-Nummer wird nur genutzt, wenn jede Authentifizierungsart sie sperrt, die E-Mail-Adresse nur, wenn mehrere Konten sie nicht teilen dürfen.';
$string['managerroleid'] = 'Rolle der Führungskräfte';
$string['managerroleid_desc'] = 'Rolle im Nutzerkontext der mitarbeitenden Person, die eine Person zur Führungskraft macht. Die Installation legt die Rolle mit dem Kurznamen ltqlinemanager an, benannt in der Sprache der Installation („Führungskraft“ oder „Line manager“); umbenennen lässt sie sich unter Rollen verwalten. Stellen Sie local_ltqcompliance auf die Quelle „Rolle“ mit derselben Rolle, damit beide eine Quelle nutzen.';
$string['message:visibilitychanged:body'] = 'Was deine Führungskraft von deinen Lerndaten sieht, hat sich geändert. Den aktuellen Stand findest du auf der Seite „Wer sieht meine Lerndaten“: {$a}';
$string['message:visibilitychanged:subject'] = 'Änderung: Wer sieht deine Lerndaten';
$string['messageprovider:visibilitychanged'] = 'Änderung dessen, was Führungskräfte von meinen Lerndaten sehen';
$string['myteam'] = 'Mein Team';
$string['nocourses'] = 'Keine dienstlichen Schulungen';
$string['nodue'] = 'Keine Frist';
$string['nofields'] = 'Die Freigabe macht keine Lerndaten sichtbar. Die Team-Sicht nennt nur die Personen deines Teams.';
$string['nomanager'] = 'Keine Führungskraft sieht deine Lerndaten';
$string['nomatch'] = 'Keine Schulung hat diesen Status.';
$string['noteam'] = 'Du hast kein Team. Die Team-Sicht zeigt nur Personen, deren Führungskraft du bist.';
$string['notinteam'] = 'Diese Person gehört nicht zu deinem Team. Es werden keine Daten angezeigt.';
$string['origin'] = 'Zugewiesen über';
$string['origin:compliance'] = 'Pflichtschulung';
$string['origin:enrolment'] = 'Bildungsmanagement';
$string['person'] = 'Person';
$string['pluginname'] = 'Team-Sicht';
$string['privacy:metadata:core_message'] = 'Hinweise auf Änderungen dessen, was Führungskräfte sehen, werden über das Nachrichtensystem versendet.';
$string['privacy:metadata:core_role'] = 'Die Führungskraft ist eine Rollenzuweisung des Kerns im Nutzerkontext der mitarbeitenden Person (Komponente local_ltqteamview bei abgeleiteten Zuweisungen).';
$string['privacy:metadata:core_user'] = 'Das Profilfeld nennt den Anmeldenamen, die ID-Nummer oder die E-Mail-Adresse des Kontos der Führungskraft.';
$string['privacy:metadata:profilefield'] = 'Die Führungskraft wird aus einem eigenen Profilfeld gelesen und dorthin geschrieben; die Werte exportieren und löschen die Profilfeld-Plugins.';
$string['relationsdisabled'] = 'Ableitung und Import von Führungskräften sind ausgeschaltet (Feature-Schlüssel local_ltqteamview:relations).';
$string['relationsheading'] = 'Führungskräfte';
$string['relationsheading_desc'] = 'Wer wessen Führungskraft ist, ist eine Rollenzuweisung im Nutzerkontext der mitarbeitenden Person. Das Plugin leitet sie aus dem gesperrten Profilfeld ab; manuelle Zuweisungen durch Admins gelten daneben weiter.';
$string['report:applied'] = 'Ergebnis des Imports';
$string['report:caption'] = 'Fehlerhafte Zeilen: {$a}';
$string['report:changed'] = 'Führungskraft geändert: {$a}';
$string['report:created'] = 'Führungskraft neu: {$a}';
$string['report:download'] = 'Fehlerhafte Zeilen als CSV herunterladen';
$string['report:errors'] = 'Fehlerhafte Zeilen: {$a}';
$string['report:line'] = 'Zeile';
$string['report:manager'] = 'ID-Nummer der Führungskraft';
$string['report:person'] = 'ID-Nummer der Person';
$string['report:preview'] = 'Ergebnis der Prüfung (nichts geschrieben)';
$string['report:reason'] = 'Grund';
$string['report:removed'] = 'Führungskraft entfernt: {$a}';
$string['report:rows'] = 'Zeilen: {$a}';
$string['report:unchanged'] = 'Unverändert: {$a}';
$string['report:valid'] = 'Gültige Zeilen: {$a}';
$string['revokemanual'] = 'Manuelle Zuweisungen bei Sperrung entfernen';
$string['revokemanual_desc'] = 'Wird das Konto einer Führungskraft gesperrt, werden ihre abgeleiteten Zuweisungen immer entfernt. Mit dieser Einstellung auch ihre manuellen Zuweisungen der Rolle in Nutzerkontexten. Nach einer Reaktivierung entstehen abgeleitete Zuweisungen im nächsten Lauf neu, manuelle nicht.';
$string['role:description'] = 'Führungskraft der Person, in deren Nutzerkontext die Rolle zugewiesen ist. Öffnet nur die Team-Sicht (local/ltqteamview:viewmember).';
$string['role:name'] = 'Führungskraft';
$string['showwholeteam'] = 'Ganzes Team anzeigen';
$string['state'] = 'Status';
$string['status:assigned'] = 'Offen';
$string['status:completed'] = 'Abgeschlossen';
$string['status:inprogress'] = 'In Bearbeitung';
$string['status:overdue'] = 'Überfällig';
$string['statuscaption'] = 'Prüfungen der Zuordnung von Führungskräften';
$string['statuscheck'] = 'Prüfung';
$string['statuscompliance'] = 'local_ltqcompliance nutzt dieselbe Rolle';
$string['statuscompliancewarning'] = 'Nein: Quelle der Führungskräfte in local_ltqcompliance auf „Rolle“ mit der Rolle dieses Plugins stellen, sonst gelten zwei Quellen.';
$string['statusderived'] = 'Abgeleitete Zuweisungen';
$string['statusintro'] = 'Stand der einen Quelle für Führungskräfte. Änderungen wirken nach jeder Anmeldung und Änderung eines Kontos und spätestens mit der stündlichen Synchronisation.';
$string['statusmanual'] = 'Manuelle Zuweisungen';
$string['statuspage'] = 'Führungskräfte: Status';
$string['statusrelations'] = 'Ableitung eingeschaltet';
$string['statusretired'] = 'Werte gelöschter Führungskräfte, die erst nach einem Import mit dieser Führungskraft an neue Konten gebunden werden';
$string['statussource'] = 'Profilfeld nutzbar';
$string['statusunresolved'] = 'Personen mit einem Wert, der kein eindeutiges aktives Konto nennt';
$string['statusvalue'] = 'Ergebnis';
$string['summary'] = 'Team im Überblick';
$string['summarysuppressed'] = 'Die Zahlen je Status erscheinen ab {$a} Personen.';
$string['task:derive'] = 'Führungskraft einer Person ableiten';
$string['task:notify'] = 'Personen über Änderungen der Team-Sicht informieren';
$string['task:sync'] = 'Führungskräfte synchronisieren';
$string['teamcaption'] = 'Dienstliche Schulungen deines Teams ({$a} Personen)';
$string['teamdisabled'] = 'Die Team-Sicht ist nicht eingeschaltet. Sie braucht eine dokumentierte Freigabe in der Steuerkonsole.';
$string['teamheading'] = 'Team-Sicht';
$string['teamheading_desc'] = 'Die Team-Sicht zeigt nur Abschlussstatus und Frist dienstlich zugewiesener Schulungen, keine Bewertungen, Versuche oder Zugriffszeiten. Welche der beiden Felder erscheinen, legt die Freigabe in der Steuerkonsole fest.';
$string['teamintro'] = 'Dienstliche Schulungen der Personen, deren Führungskraft du bist: Pflichtschulungen und Kurse, die das Bildungsmanagement zugewiesen hat. Selbst gewählte Kurse erscheinen nicht, ebenso keine Bewertungen, Versuche oder Zugriffszeiten.';
$string['training'] = 'Schulung';
$string['transparencydisabled'] = 'Diese Seite ist ausgeschaltet.';
$string['view:complianceteam'] = 'Team-Compliance (Pflichtschulungen)';
$string['view:escalation'] = 'Eskalation überfälliger Pflichtschulungen';
$string['view:teamview'] = 'Team-Sicht';
$string['visibility:admins'] = 'Administration';
$string['visibility:adminsintro'] = 'Personen mit Administrationsrechten für die Website können alle Daten der Plattform öffnen, auch deine. Anzahl: {$a}';
$string['visibility:approval'] = 'Rechtsgrundlage der Team-Sicht: {$a->legalbasis}, freigegeben am {$a->date}.';
$string['visibility:data'] = 'Was sie sehen';
$string['visibility:managers'] = 'Deine Führungskräfte';
$string['visibility:notseen'] = 'Führungskräfte sehen keine Bewertungen, Einzelversuche, Zugriffszeiten und keine selbst gewählten Kurse.';
$string['visibility:role'] = '{$a->name}: {$a->count} Personen';
$string['visibility:roles'] = 'Bildungsmanagement';
$string['visibility:rolesintro'] = 'Personen mit diesen Rollen sehen den Stand aller Pflichtschulungen, auch deiner:';
$string['visibility:uncertain'] = 'Ob eine Führungskraft deine Pflichtschulungen sieht, lässt sich hier nicht feststellen. Frag bitte beim Bildungsmanagement nach.';
$string['visibilityintro'] = 'Diese Seite zeigt, wer welche deiner Lerndaten sieht. Sie ist immer aktuell.';
$string['whoseesmydata'] = 'Wer sieht meine Lerndaten';
