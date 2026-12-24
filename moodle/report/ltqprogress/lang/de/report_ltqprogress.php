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
 * German strings of report_ltqprogress.
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['colcompletion'] = 'Abschluss';
$string['collastaccess'] = 'Letzter Zugriff auf den Kurs';
$string['colname'] = 'Teilnehmer/in';
$string['colopen'] = 'Offene Abgaben';
$string['completiondisabled'] = 'Die Abschlussverfolgung ist in diesem Kurs ausgeschaltet. Der Bericht zeigt nur offene Abgaben und den letzten Zugriff.';
$string['eventreportviewed'] = 'Bericht „Kursfortschritt“ angezeigt';
$string['feature_progress'] = 'Bericht „Kursfortschritt“';
$string['feature_progress_desc'] = 'Bericht in jedem Kurs für Lehrende: Abschlussquote, offene Abgaben und letzter Zugriff je Teilnehmer/in, mit Filter für inaktive Teilnehmende und einer Nachricht an mehrere Teilnehmende.';
$string['filterall'] = 'Alle Teilnehmenden';
$string['filterinactive'] = 'Inaktive Teilnehmende';
$string['filterlabel'] = 'Filter der Teilnehmenden';
$string['groupnotvisible'] = 'Diese Gruppe gehört nicht zum Kurs oder Sie dürfen sie nicht sehen.';
$string['inactive'] = 'inaktiv';
$string['inactivecount'] = 'Teilnehmende ohne Zugriff auf den Kurs seit mehr als {$a->days} Tagen: {$a->count}';
$string['intro'] = 'Abschlussquote, offene Abgaben und letzter Zugriff auf den Kurs für alle Teilnehmenden. Als inaktiv gilt, wer seit mehr als {$a} Tagen nicht auf den Kurs zugegriffen hat.';
$string['ltqprogress:view'] = 'Bericht „Kursfortschritt“ ansehen';
$string['message'] = 'Nachricht';
$string['messagerefused'] = 'Nicht gesendet, weil die Empfänger/innen keine Nachrichten von Ihnen annehmen: {$a}';
$string['messageselected'] = 'Nachricht an Ausgewählte';
$string['messagesent'] = 'Gesendete Nachrichten: {$a}';
$string['messagetitle'] = 'Nachricht an Teilnehmende';
$string['never'] = 'Nie';
$string['norecipients'] = 'Wählen Sie mindestens eine Person aus.';
$string['nottracked'] = 'Keine Aktivitäten mit Abschlussverfolgung';
$string['participantcount'] = 'Teilnehmende: {$a}';
$string['percentof'] = '{$a->percent} % ({$a->completed} von {$a->total} Aktivitäten)';
$string['pluginname'] = 'Kursfortschritt';
$string['privacy:metadata'] = 'Der Bericht „Kursfortschritt“ speichert keine personenbezogenen Daten. Er liest Einschreibungen, Aktivitätsabschluss, Abgaben und den letzten Zugriff des Kerns. Nachrichten versendet und speichert die Mitteilungsfunktion des Kerns.';
$string['recipients'] = 'Empfänger/innen';
$string['selectparticipant'] = '{$a} auswählen';
$string['sendmessage'] = 'Nachricht senden';
$string['tablecaption'] = 'Teilnehmende mit Abschlussquote, Zahl der offenen Abgaben und letztem Zugriff auf den Kurs';
