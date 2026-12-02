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
 * German strings of factor_ltqrecovery.
 *
 * @package    factor_ltqrecovery
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action:manage'] = 'Wiederherstellungscodes verwalten';
$string['codefield'] = 'Wiederherstellungscode';
$string['codeformat'] = 'Ein Wiederherstellungscode hat 12 Zeichen, zum Beispiel 7KQM-2WXR-H9TD. Bindestriche, Leerzeichen und Kleinbuchstaben spielen keine Rolle.';
$string['codelabel'] = 'Wiederherstellungscode {$a}';
$string['codesdone'] = 'Wenn Sie die Codes sicher aufbewahrt haben, wählen Sie Fertig. Die Codes werden nicht noch einmal angezeigt.';
$string['codesheading'] = 'Ihre {$a} neuen Wiederherstellungscodes';
$string['codeskeep'] = 'Jeder Code gilt einmal. Bewahren Sie die Codes an einem sicheren Ort auf, den Sie ohne Ihr anderes Anmeldeverfahren erreichen, zum Beispiel ausgedruckt oder in einem Passwortmanager. Alle früheren Codes sind nicht mehr gültig.';
$string['codesonce'] = 'Diese Codes werden nur jetzt angezeigt.';
$string['codespage'] = 'Wiederherstellungscodes';
$string['confirmation'] = 'Bestätigung';
$string['confirmheading'] = 'Bestätigen Sie, dass Sie es sind';
$string['copied'] = 'Die Codes wurden in die Zwischenablage kopiert.';
$string['copy'] = 'Codes kopieren';
$string['copyfailed'] = 'Die Codes konnten nicht kopiert werden. Markieren und kopieren Sie die Codes oder nutzen Sie Herunterladen.';
$string['currentpassword'] = 'Ihr aktuelles Kennwort';
$string['currentpassword_help'] = 'Zu Ihrer Sicherheit geben Sie das Kennwort Ihres Kontos erneut ein, bevor neue Wiederherstellungscodes erzeugt werden.';
$string['done'] = 'Fertig';
$string['download'] = 'Als Textdatei herunterladen';
$string['downloaded'] = 'Die Textdatei mit den Codes wurde zum Herunterladen angeboten.';
$string['error:busy'] = 'Die Wiederherstellungscodes werden gerade geändert. Versuchen Sie es gleich noch einmal.';
$string['error:expired'] = 'Diese Seite ist abgelaufen. Öffnen Sie die Seite der Wiederherstellungscodes erneut.';
$string['error:loggedinas'] = 'Während Sie als eine andere Person angemeldet sind, lassen sich keine Wiederherstellungscodes erzeugen. Nur die Person selbst kann ihre Codes erzeugen.';
$string['error:loginnotrecent'] = 'Ihre Anmeldung liegt zu lange zurück. Melden Sie sich ab und erneut an.';
$string['error:nootherfactor'] = 'Wiederherstellungscodes ersetzen ein anderes Anmeldeverfahren, wenn es verloren geht. Richten Sie zuerst eine Authenticator-App oder einen Sicherheitsschlüssel ein.';
$string['error:notconfirmed'] = 'Bestätigen Sie, dass Sie es sind, bevor neue Wiederherstellungscodes erzeugt werden.';
$string['error:toomanyattempts'] = 'Zu viele falsche Kennwörter. Melden Sie sich ab und erneut an, um Wiederherstellungscodes zu erzeugen.';
$string['error:wrongcode'] = 'Dieser Wiederherstellungscode ist nicht gültig oder wurde bereits verwendet.';
$string['error:wrongpassword'] = 'Das Kennwort ist nicht richtig.';
$string['eventcodesgenerated'] = 'Wiederherstellungscodes erzeugt';
$string['eventcodeused'] = 'Wiederherstellungscode verwendet';
$string['feature_recovery'] = 'Wiederherstellungscodes für die Mehr-Faktor-Authentifizierung';
$string['feature_recovery_desc'] = 'Personen können einmalige Wiederherstellungscodes erzeugen und sich mit einem davon anmelden, wenn ihr anderer Faktor verloren ist. Der Faktor muss zusätzlich in der Mehr-Faktor-Authentifizierung des Kerns aktiviert sein.';
$string['fileheading'] = 'Wiederherstellungscodes für {$a->site} ({$a->url}), erzeugt am {$a->time}. Jeder Code gilt einmal.';
$string['filename'] = 'wiederherstellungscodes';
$string['generate'] = 'Wiederherstellungscodes erzeugen';
$string['info'] = 'Einmalcodes für die Anmeldung, wenn Sie Ihre Authenticator-App oder Ihren Sicherheitsschlüssel verlieren.';
$string['intro'] = 'Mit Wiederherstellungscodes melden Sie sich an, wenn Ihr anderes Anmeldeverfahren nicht greifbar ist. Sie erhalten {$a} Codes; jeder Code gilt einmal. Sie werden nur einmal angezeigt und nur in einer nicht rückrechenbaren Form gespeichert.';
$string['logindesc'] = 'Geben Sie einen Ihrer Wiederherstellungscodes ein. Der Code ist danach verbraucht.';
$string['loginoption'] = 'Wiederherstellungscode verwenden';
$string['loginsubmit'] = 'Code prüfen';
$string['logintitle'] = 'Bestätigen Sie mit einem Wiederherstellungscode, dass Sie es sind';
$string['managefactor'] = 'Wiederherstellungscodes verwalten';
$string['manageinfo'] = '{$a->remaining} von {$a->total} Wiederherstellungscodes übrig.';
$string['message:codesgenerated:body'] = 'Für Ihr Konto bei {$a->site} wurden am {$a->time} neue Wiederherstellungscodes erzeugt (Adresse {$a->ip}). Alle früheren Codes sind nicht mehr gültig. Falls Sie das nicht waren, ändern Sie Ihr Kennwort und wenden Sie sich an den Support. Wiederherstellungscodes: {$a->url}';
$string['message:codesgenerated:subject'] = 'Neue Wiederherstellungscodes für Ihr Konto';
$string['message:codeused:body'] = 'Mit einem Wiederherstellungscode wurde sich am {$a->time} bei Ihrem Konto auf {$a->site} angemeldet (Adresse {$a->ip}). Es sind noch {$a->remaining} Codes übrig. Falls Sie das nicht waren, ändern Sie Ihr Kennwort, erzeugen Sie neue Codes und wenden Sie sich an den Support. Wiederherstellungscodes: {$a->url}';
$string['message:codeused:subject'] = 'Ein Wiederherstellungscode wurde für Ihr Konto verwendet';
$string['messageprovider:codesgenerated'] = 'Neue Wiederherstellungscodes für Ihr Konto';
$string['messageprovider:codeused'] = 'Verwendung eines Wiederherstellungscodes für Ihr Konto';
$string['notavailable'] = 'Wiederherstellungscodes sind auf dieser Website nicht verfügbar.';
$string['pluginname'] = 'Wiederherstellungscodes';
$string['print'] = 'Drucken';
$string['privacy:metadata'] = 'Das Plugin speichert selbst keine personenbezogenen Daten. Die gehashten Wiederherstellungscodes liegen in der Tabelle der Mehr-Faktor-Authentifizierung des Kerns (tool_mfa), deren Privacy Provider sie exportiert und löscht; Nachrichten zu Wiederherstellungscodes speichert das Mitteilungssystem des Kerns.';
$string['recentloginok'] = 'Sie haben sich gerade erst angemeldet. Ihre Anmeldung gilt als Bestätigung.';
$string['regenerate'] = 'Neue Wiederherstellungscodes erzeugen';
$string['regeneratewarning'] = 'Neue Codes ersetzen alle früheren Codes. Frühere Codes sind sofort ungültig.';
$string['relogin'] = 'Abmelden und erneut anmelden';
$string['reloginblocked'] = 'Zu viele falsche Kennwörter. Melden Sie sich ab und erneut an, um Wiederherstellungscodes zu erzeugen.';
$string['reloginneeded'] = 'Zu Ihrer Sicherheit lassen sich Wiederherstellungscodes nur innerhalb von {$a} nach der Anmeldung erzeugen. Melden Sie sich ab und erneut an; danach kommen Sie auf diese Seite zurück.';
$string['revokefactorconfirmation'] = '\'{$a}\' entfernen? Dieser Code ist danach nicht mehr verwendbar.';
$string['settings:codecount'] = 'Anzahl der Codes';
$string['settings:codecount_help'] = 'Anzahl der Wiederherstellungscodes in einem neuen Satz.';
$string['settings:description'] = 'Personen erzeugen einmalige Wiederherstellungscodes nach erneuter Bestätigung ihrer Identität und verwenden einen Code, wenn ihr anderer Faktor verloren ist. Codes werden nur als Hash gespeichert. Für das Erzeugen ist ein weiterer aktiver Faktor mit Eingabe nötig, die Codes sind also nur Ersatz. Mit dem Standardgewicht 100 genügt ein Code allein für die Anmeldung, auch für privilegierte Rollen.';
$string['settings:reauthwindow'] = 'Zeitfenster für eine frische Anmeldung';
$string['settings:reauthwindow_help'] = 'Konten ohne in Moodle gespeichertes Kennwort (zum Beispiel Single Sign-on) können Codes nur innerhalb dieser Zeit nach der Anmeldung erzeugen. Konten mit Kennwort geben es stattdessen erneut ein.';
$string['settings:shortdescription'] = 'Einmalige Wiederherstellungscodes für die Anmeldung, wenn ein anderer Faktor verloren ist.';
$string['settings:warnthreshold'] = 'Warnung ab verbleibenden Codes';
$string['settings:warnthreshold_help'] = 'Sind nur noch so viele Codes oder weniger übrig, sehen Personen eine Warnung und einen Link zum Erzeugen neuer Codes.';
$string['settings:weight_help'] = 'Gewicht eines Wiederherstellungscodes. Mit 100 (Standard) genügt ein Code allein für die Anmeldung, auch für privilegierte Rollen; die Codes ersetzen dann einen verlorenen Faktor vollständig. Mit einem kleineren Gewicht muss ein Code mit anderen Faktoren kombiniert werden.';
$string['setupfactor'] = 'Wiederherstellungscodes erzeugen';
$string['statusgenerated'] = 'Erzeugt am';
$string['statusnone'] = 'Sie haben noch keine Wiederherstellungscodes.';
$string['statusremaining'] = 'Übrige Codes';
$string['statusremainingvalue'] = '{$a->remaining} von {$a->total}';
$string['summarycondition'] = 'mit einem Wiederherstellungscode';
$string['warnfew'] = 'Nur noch {$a} Wiederherstellungscodes übrig. Erzeugen Sie neue Codes.';
$string['warnnone'] = 'Sie haben Ihren letzten Wiederherstellungscode verwendet. Erzeugen Sie neue Codes.';
$string['warnone'] = 'Nur noch 1 Wiederherstellungscode übrig. Erzeugen Sie neue Codes.';
