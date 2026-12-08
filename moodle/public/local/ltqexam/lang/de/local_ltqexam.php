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
 * German language strings of local_ltqexam.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['attemptnotrunning'] = 'Der Versuch läuft nicht mehr.';
$string['eventsessionextended'] = 'Sitzung während eines Testversuchs verlängert';
$string['exammode'] = 'Prüfungsmodus';
$string['extendfailed'] = 'Die Sitzung konnte nicht verlängert werden. Prüfen Sie die Verbindung und versuchen Sie es erneut.';
$string['extendsession'] = 'Sitzung verlängern';
$string['feature_exam'] = 'Prüfungsmodus für Tests';
$string['feature_exam_desc'] = 'Lehrende können für Tests einen Prüfungsmodus einschalten: sichtbarer Speicherstatus, Sitzungsschutz bis zum Ende des Versuchs und eine Warnung vor Ablauf der Sitzung. Keine Aufsicht per Kamera und keine Verhaltensdaten.';
$string['formenabled'] = 'Prüfungsmodus';
$string['formenabled_help'] = 'Im Prüfungsmodus zeigt die Versuchsseite, wann die Antworten zuletzt gespeichert wurden und wann das Speichern fehlgeschlagen ist. Die Sitzung der Lernenden bleibt bis zum Ende des Versuchs plus der gewählten Minuten gültig, auch ohne Seitenwechsel. 5 Minuten vor Ablauf einer Sitzung erscheint eine Warnung mit der Schaltfläche „Sitzung verlängern“. Der Prüfungsmodus erhebt keine Daten zu Tabwechsel, Fokus, Kamera, Mikrofon oder Tastenanschlägen.';
$string['formenabled_label'] = 'Speicherstatus anzeigen und Sitzung während der Versuche schützen';
$string['formextensionmin'] = 'Sitzungsschutz nach Ende des Versuchs';
$string['formextensionmin_help'] = 'Minuten nach dem Ende des Versuchs (Zeitbegrenzung oder Testschluss), in denen die Sitzung noch erhalten bleibt, damit die letzten Antworten abgegeben werden können. Höchstens 10 Minuten. Bei Versuchen ohne Ende verlängern Lernende die Sitzung mit der Schaltfläche in der Warnung.';
$string['formheader'] = 'Prüfungsmodus';
$string['formnoautosave'] = 'Die automatische Speicherung von Testversuchen ist auf dieser Website ausgeschaltet (Einstellung „Häufigkeit der automatischen Speicherung“ des Tests). Antworten werden dann nur beim Seitenwechsel gespeichert. Bitten Sie die Administration, sie einzuschalten.';
$string['formsaveinterval'] = 'Speicherintervall';
$string['formsaveinterval_help'] = 'Spätestens nach dieser Zeit speichert die automatische Speicherung des Tests eine geänderte Antwort, und die Seite zeigt „Gespeichert um hh:mm“.';
$string['invalidattempt'] = 'Der Testversuch existiert nicht.';
$string['logkind_extended'] = 'Sitzung verlängert';
$string['logkind_warned'] = 'Sitzungswarnung angezeigt';
$string['ltqexam:configure'] = 'Prüfungsmodus von Tests einstellen';
$string['minutes'] = '{$a} Minuten';
$string['noautoextension'] = 'Die Sitzung eines Versuchs ohne Ende wird nur mit der Schaltfläche „Sitzung verlängern“ verlängert.';
$string['notexammode'] = 'Der Test ist nicht im Prüfungsmodus.';
$string['notsaved'] = 'Nicht gespeichert: Verbindung unterbrochen';
$string['offline'] = 'Verbindung unterbrochen. Neue Antworten werden gespeichert, sobald die Verbindung wieder besteht.';
$string['pending'] = 'Verbindung wiederhergestellt. Ihre Antworten werden gespeichert.';
$string['pluginname'] = 'Prüfungsmodus';
$string['privacy:metadata:log'] = 'Protokoll des Sitzungsschutzes während Testversuchen im Prüfungsmodus: angezeigte Sitzungswarnungen und Sitzungsverlängerungen. Keine Antworten und keine Verhaltensdaten.';
$string['privacy:metadata:log:attemptid'] = 'Testversuch, in dem die Warnung angezeigt oder die Sitzung verlängert wurde.';
$string['privacy:metadata:log:kind'] = 'Art des Eintrags: Warnung angezeigt oder Sitzung verlängert.';
$string['privacy:metadata:log:timecreated'] = 'Zeitpunkt des Eintrags.';
$string['privacy:metadata:log:userid'] = 'Person des Versuchs.';
$string['privacy:metadata:quiz'] = 'Einstellungen des Prüfungsmodus eines Tests.';
$string['privacy:metadata:quiz:cmid'] = 'Test der Einstellungen.';
$string['privacy:metadata:quiz:timemodified'] = 'Zeitpunkt der letzten Änderung der Einstellungen.';
$string['privacy:metadata:quiz:usermodified'] = 'Person, die die Einstellungen zuletzt geändert hat.';
$string['protectionended'] = 'Die Zeit des Versuchs ist abgelaufen. Die Sitzung kann nicht mehr verlängert werden.';
$string['reconnected'] = 'Verbindung wiederhergestellt.';
$string['retentiondays'] = 'Aufbewahrung des Sitzungsprotokolls (Tage)';
$string['retentiondays_desc'] = 'Einträge des Sitzungsprotokolls (Warnungen und Verlängerungen) werden nach dieser Anzahl von Tagen gelöscht. Standard 365 Tage.';
$string['savedat'] = 'Gespeichert um {$a}';
$string['seconds'] = '{$a} Sekunden';
$string['sessionactive'] = 'Ihre Sitzung ist gültig bis {$a}.';
$string['sessionexpired'] = 'Ihre Sitzung ist abgelaufen. Bisher gespeicherte Antworten bleiben im Versuch erhalten. Melden Sie sich erneut an, um weiterzuarbeiten.';
$string['sessionextended'] = 'Sitzung verlängert bis {$a}.';
$string['sessionprotected'] = 'Ihre Sitzung bleibt während des Versuchs bis {$a} erhalten, auch ohne Seitenwechsel.';
$string['sessionwarning'] = 'Ihre Sitzung läuft in {$a} Minuten ab. Wählen Sie „Sitzung verlängern“, um weiterzuarbeiten.';
$string['sessionwarnonly'] = 'Vor Ablauf Ihrer Sitzung erhalten Sie eine Warnung und können die Sitzung verlängern.';
$string['statusautosave'] = 'Ihre Antworten werden nach einer Änderung alle {$a} Sekunden automatisch gespeichert.';
$string['statusnoautosave'] = 'Ihre Antworten werden beim Seitenwechsel gespeichert.';
$string['statussummary'] = 'Ihre bisher gespeicherten Antworten bleiben im Versuch erhalten.';
$string['task_cleanup'] = 'Sitzungsprotokoll des Prüfungsmodus bereinigen';
