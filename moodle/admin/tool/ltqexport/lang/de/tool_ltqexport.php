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
 * Language strings of tool_ltqexport (German).
 *
 * @package    tool_ltqexport
 * @category   string
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['additionalplugins'] = 'Elemente zusätzlicher Plugins, die bei der Wiederherstellung auf einer Website ohne sie übersprungen werden: {$a}';
$string['allcourses'] = 'Alle Kurse der Website';
$string['availableuntil'] = 'Verfügbar bis';
$string['backtoexports'] = 'Zurück zum Kursexport';
$string['category'] = 'Kategorie';
$string['cli_filemissing'] = 'Die Datei {$a} existiert nicht oder ist nicht lesbar.';
$string['cli_help_manifest'] = 'Schreibt das Manifest ltq-export-manifest 1.0.0 des Instanzteils eines Vollexports: Moodle-Release, PHP,
Datenbank und alle Plugins mit Version und Lizenz. Datenbank-Dump und Archiv von moodledata erstellt der Betrieb; ihre
Prüfsummen kommen mit --files hinzu.

Optionen:
  --files=PFAD[,PFAD]   Dateien des Betriebs (Datenbank-Dump, Archiv von moodledata), die mit SHA-256-Prüfsumme gelistet werden.
  --output=PFAD         Manifest in diese Datei statt in die Standardausgabe schreiben.
  --additional-only     Nur Plugins listen, die nicht zur Standarddistribution gehören.
  --json                Ein JSON-Objekt im Format ltq-cli-result 1.0.0 mit dem Manifest ausgeben.
  -h, --help            Diese Hilfe anzeigen.

Exit-Codes: 0 Erfolg, 3 Manifest nicht schreibbar, 4 ungültiger Aufruf.

Beispiel:
  php admin/tool/ltqexport/cli/manifest.php --files=/backup/db.sql.gz,/backup/moodledata.tar.gz --json';
$string['cli_unknownoption'] = 'Unbekannte Option: {$a}';
$string['cli_writefailed'] = 'Das Manifest konnte nicht nach {$a} geschrieben werden.';
$string['cli_written'] = 'Manifest nach {$a} geschrieben.';
$string['count_done'] = 'Exportiert: {$a}';
$string['count_failed'] = 'Mit Fehlern: {$a}';
$string['count_skipped'] = 'Übersprungen: {$a}';
$string['count_waiting'] = 'Wartend oder laufend: {$a}';
$string['course'] = 'Kurs';
$string['coursedeleted'] = 'Gelöschter Kurs (ID {$a})';
$string['courselist'] = 'Kurse';
$string['courselist_help'] = 'Ein Kurs je Zeile oder durch Kommas getrennt. Jeder Eintrag ist eine Kurs-ID, ein Kurzname oder eine Kurs-ID-Nummer. Sie brauchen das Recht zum Export in der Kategorie jedes Kurses.';
$string['courses'] = 'Kurse';
$string['download'] = 'Paket herunterladen';
$string['downloadedat'] = 'Am {$a} vollständig heruntergeladen.';
$string['error_nocourses'] = 'Die Auswahl enthält keinen Kurs.';
$string['error_nojob'] = 'Diesen Export gibt es nicht oder er gehört Ihnen nicht.';
$string['error_nopermissioncategory'] = 'Sie dürfen die Kurse dieser Kategorie nicht exportieren.';
$string['error_nopermissioncourses'] = 'Sie dürfen diese Kurse nicht exportieren: {$a}';
$string['error_nopermissionuserdata'] = 'Sie dürfen diese Kurse nicht mit Nutzerdaten exportieren: {$a}';
$string['error_request'] = 'Der Export konnte nicht gestartet werden: {$a}';
$string['error_scope'] = 'Wählen Sie eine Kategorie oder eine Liste von Kursen.';
$string['error_toomanycourses'] = 'Die Auswahl enthält {$a->count} Kurse. Ein Export kann höchstens {$a->max} Kurse enthalten; teilen Sie die Auswahl auf.';
$string['error_toomanyjobs'] = 'Sie haben bereits {$a} nicht beendete Exporte. Warten Sie, bis einer beendet ist.';
$string['error_unknowncategory'] = 'Diese Kategorie gibt es nicht.';
$string['error_unknowncourses'] = 'Zu diesen Einträgen gibt es keinen Kurs: {$a}';
$string['eventexportcompleted'] = 'Export beendet';
$string['eventexportdownloaded'] = 'Exportpaket heruntergeladen';
$string['eventexportstarted'] = 'Export gestartet';
$string['expireafterdownload'] = 'Nach dem ersten vollständigen Download löschen';
$string['expireafterdownload_desc'] = 'Ein Paket wird nur für einen vollständigen Download angeboten. Parallele Anfragen und Teilanfragen (Range) umgehen das nicht. Danach wird es nicht mehr angeboten und von der geplanten Aufgabe innerhalb von etwa zwei Stunden gelöscht, weil der Webserver es noch ausliefern kann (X-Sendfile, X-Accel-Redirect). Ein abgebrochener Download kann wiederholt werden. Sonst bleibt das Paket bis zum Ende seiner Verfügbarkeit erhalten.';
$string['expiresafterdownload_hint'] = 'Das Paket wird nach dem ersten vollständigen Download gelöscht. Bewahren Sie die Datei und ihre Prüfsumme sicher auf.';
$string['fail_backup'] = 'Die Sicherung ist fehlgeschlagen: {$a}';
$string['fail_nofile'] = 'Die Sicherung hat keine Datei erzeugt.';
$string['feature_export'] = 'Kursexport';
$string['feature_export_desc'] = 'Export vieler Kurse als Standard-Kurssicherungen (.mbz) mit Manifest und Prüfsummen, für die Portabilität der Daten.';
$string['featuredisabled'] = 'Der Kursexport ist ausgeschaltet.';
$string['filelifetime'] = 'Verfügbarkeit eines Pakets';
$string['filelifetime_desc'] = 'Zeit, nach der ein Paket gelöscht wird, höchstens 7 Tage.';
$string['filename'] = 'Dateiname';
$string['finished'] = 'Beendet';
$string['includesub'] = 'Unterkategorien';
$string['includesub_label'] = 'Kurse der Unterkategorien einbeziehen';
$string['intro'] = 'Exportieren Sie Kurse als Standard-Kurssicherungen (.mbz), die jede Moodle-Website wiederherstellen kann. Der Export läuft im Hintergrund, ein Kurs nach dem anderen; Sie können diese Seite verlassen und später zurückkommen. Das Ergebnis ist eine ZIP-Datei mit den Sicherungen und einem Manifest mit SHA-256-Prüfsummen.';
$string['itemscaption'] = 'Status der {$a} Kurse dieses Exports';
$string['jobid'] = 'Kennung';
$string['joblifetime'] = 'Aufbewahrung der Exportprotokolle';
$string['joblifetime_desc'] = 'Zeit, nach der das Protokoll eines Exports (wer welche Kurse wann exportiert hat) gelöscht wird, mindestens 30 Tage und höchstens ein Jahr. Die Pakete selbst werden viel früher gelöscht.';
$string['jobscaption'] = 'Ihre Exporte ({$a})';
$string['jobstarted'] = 'Der Export von {$a} Kursen wurde gestartet.';
$string['jobstatus'] = 'Exportstatus';
$string['jobsummary'] = 'Übersicht';
$string['ltqexport:export'] = 'Kurse als Kurssicherungen exportieren';
$string['ltqexport:exportuserdata'] = 'Kurse mit Nutzerdaten exportieren';
$string['manifestsha256'] = 'SHA-256 des Manifests';
$string['maxactivejobs'] = 'Nicht beendete Exporte je Person';
$string['maxactivejobs_desc'] = 'Anzahl der Exporte, die eine Person gleichzeitig laufen lassen darf.';
$string['maxcourses'] = 'Kurse je Export';
$string['maxcourses_desc'] = 'Größte Anzahl von Kursen in einem Export. Größere Auswahlen müssen aufgeteilt werden, damit ein Paket handhabbar bleibt.';
$string['message_done_body'] = 'Ihr Kursexport ist beendet: {$a->count} von {$a->total} Kursen wurden exportiert. Das Paket laden Sie hier herunter: {$a->url}';
$string['message_done_subject'] = 'Ihr Kursexport ist fertig';
$string['message_failed_body'] = 'Ihr Kursexport ist ohne Paket beendet: Keiner der {$a->total} Kurse konnte exportiert werden. Details: {$a->url}';
$string['message_failed_subject'] = 'Ihr Kursexport ist fehlgeschlagen';
$string['messageprovider:exportfinished'] = 'Kursexport beendet';
$string['newexport'] = 'Neuer Export';
$string['nojobs'] = 'Sie haben noch keinen Export gestartet.';
$string['note_nouserdata'] = 'Ohne Nutzerdaten exportiert: Die Sicherungseinstellungen der Website oder Ihre Rechte in diesem Kurs (moodle/backup:userinfo) erlauben keine Nutzerdaten.';
$string['note_settinglocked'] = 'Die Sicherungseinstellung {$a} ist von der Administration gesperrt und blieb unverändert.';
$string['notes'] = 'Hinweise';
$string['package'] = 'Paket';
$string['packagedownloadedexpired'] = 'Das Paket wurde am {$a} vollständig heruntergeladen und wird nicht mehr angeboten. Es wird in Kürze gelöscht. Starten Sie einen neuen Export, wenn Sie die Kurse noch einmal brauchen.';
$string['packageexpired'] = 'Das Paket ist am {$a} abgelaufen und nicht mehr verfügbar. Starten Sie einen neuen Export, wenn Sie die Kurse wieder brauchen.';
$string['packagefailed'] = 'Kein Kurs konnte exportiert werden, daher gibt es kein Paket. Die Tabelle nennt die Gründe.';
$string['packagesha256'] = 'SHA-256 des Pakets';
$string['percent'] = '{$a} %';
$string['pluginname'] = 'Kursexport';
$string['privacy:metadata:core_files'] = 'Das Paket eines Exports und die Kurssicherungen eines laufenden Exports werden als Dateien der Person gespeichert, die ihn gestartet hat.';
$string['privacy:metadata:core_message'] = 'Die Person, die einen Export gestartet hat, erhält eine Mitteilung, wenn er beendet ist.';
$string['privacy:metadata:job'] = 'Exportaufträge mit der Person, die sie gestartet hat.';
$string['privacy:metadata:job:kind'] = 'Art des Exports.';
$string['privacy:metadata:job:params'] = 'Auswahl des Exports: Kategorie oder Liste, Unterkategorien, Nutzerdaten.';
$string['privacy:metadata:job:status'] = 'Status des Exports.';
$string['privacy:metadata:job:timecreated'] = 'Zeitpunkt des Starts.';
$string['privacy:metadata:job:timedownloaded'] = 'Zeitpunkt des ersten vollständigen Downloads.';
$string['privacy:metadata:job:timeexpires'] = 'Ende der Verfügbarkeit des Pakets.';
$string['privacy:metadata:job:timefinished'] = 'Zeitpunkt des Endes.';
$string['privacy:metadata:job:userid'] = 'Person, die den Export gestartet hat.';
$string['privacy:metadata:job:uuid'] = 'Kennung des Exports.';
$string['progress'] = 'Fortschritt';
$string['progresstext'] = '{$a->finished} von {$a->total} Kursen beendet ({$a->percent} %). Status: {$a->status}.';
$string['runninghint'] = 'Der Export läuft im Hintergrund. Diese Seite zeigt den Fortschritt; Sie können sie verlassen und später zurückkommen. Am Ende erhalten Sie zusätzlich eine Mitteilung.';
$string['scope'] = 'Auswahl';
$string['scope_category'] = 'Kurse einer Kategorie';
$string['scope_help'] = 'Alle Kurse einer Kategorie (wahlweise mit Unterkategorien) oder eine Liste einzelner Kurse exportieren.';
$string['scope_list'] = 'Liste von Kursen';
$string['settings'] = 'Einstellungen des Kursexports';
$string['showresult'] = 'Der Export ist beendet. Ergebnis anzeigen.';
$string['size'] = 'Größe';
$string['skip_coursedeleted'] = 'Der Kurs wurde nach dem Start des Exports gelöscht.';
$string['skip_nobackupright'] = 'Ihnen fehlt das Recht, diesen Kurs zu sichern (moodle/backup:backupcourse).';
$string['skip_nodownloadright'] = 'Ihnen fehlt das Recht, Sicherungen dieses Kurses herunterzuladen (moodle/backup:downloadfile).';
$string['skip_nopermission'] = 'Sie haben das Recht zum Export dieses Kurses nicht mehr.';
$string['skip_nouser'] = 'Das Konto, das den Export gestartet hat, ist nicht mehr aktiv.';
$string['started'] = 'Gestartet';
$string['startexport'] = 'Export starten';
$string['status'] = 'Status';
$string['status_done'] = 'Fertig';
$string['status_expired'] = 'Abgelaufen';
$string['status_failed'] = 'Fehlgeschlagen';
$string['status_queued'] = 'In der Warteschlange';
$string['status_running'] = 'Läuft';
$string['status_skipped'] = 'Übersprungen';
$string['task_cleanup'] = 'Abgelaufene Kursexporte löschen';
$string['task_exportcourse'] = 'Einen Kurs exportieren';
$string['task_finalisejob'] = 'Einen Kursexport packen';
$string['userdata'] = 'Nutzerdaten';
$string['userdata_help'] = 'Ohne Nutzerdaten enthalten die Sicherungen nur die Inhalte der Kurse: Aktivitäten, Materialien, Dateien, Fragensammlungen, Einstellungen. Mit Nutzerdaten enthalten sie zusätzlich Teilnehmende, Abgaben, Bewertungen und Abschlüsse; sie enthalten dann personenbezogene Daten, die nur Personen mit dem Recht exportieren dürfen. Zusätzlich entscheiden Ihre Rechte in jedem Kurs.';
$string['userdata_label'] = 'Nutzerdaten einbeziehen (Teilnehmende, Abgaben, Bewertungen)';
$string['userdata_none'] = 'Ohne Nutzerdaten. Sie haben kein Recht, Nutzerdaten zu exportieren.';
$string['yourexports'] = 'Ihre Exporte';
