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
 * English language strings of local_ltqexam.
 *
 * @package    local_ltqexam
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['attemptnotrunning'] = 'The attempt is not running any more.';
$string['eventsessionextended'] = 'Session extended during a quiz attempt';
$string['exammode'] = 'Exam mode';
$string['extendfailed'] = 'The session could not be extended. Check the connection and try again.';
$string['extendsession'] = 'Extend session';
$string['feature_exam'] = 'Exam mode for quizzes';
$string['feature_exam_desc'] = 'Teachers can switch on an exam mode for quizzes: visible saving status, session protection until the end of the attempt and a warning before the session ends. No proctoring and no behaviour data.';
$string['formenabled'] = 'Exam mode';
$string['formenabled_help'] = 'In exam mode the attempt page shows when the answers were last saved and when saving failed. The session of the learner stays valid until the end of the attempt plus the chosen minutes, also without changing the page. 5 minutes before a session ends a warning with the button "Extend session" appears. The exam mode collects no data about tab changes, focus, camera, microphone or keystrokes.';
$string['formenabled_label'] = 'Show the saving status and protect the session during attempts';
$string['formextensionmin'] = 'Session protection after the end of the attempt';
$string['formextensionmin_help'] = 'Minutes after the end of the attempt (time limit or close date) during which the session is still kept, so that the last answers can be submitted. At most 10 minutes. For attempts without an end the learner can extend the session with the button in the warning.';
$string['formheader'] = 'Exam mode';
$string['formnoautosave'] = 'The automatic saving of quiz attempts is switched off on this site (setting "Auto-save frequency" of the quiz). Answers are then only saved when the learner changes the page. Ask the administration to switch it on.';
$string['formsaveinterval'] = 'Saving interval';
$string['formsaveinterval_help'] = 'At the latest after this time a changed answer is saved by the automatic saving of the quiz and the page shows "Saved at hh:mm".';
$string['invalidattempt'] = 'The quiz attempt does not exist.';
$string['logkind_extended'] = 'Session extended';
$string['logkind_warned'] = 'Session warning shown';
$string['ltqexam:configure'] = 'Configure the exam mode of quizzes';
$string['minutes'] = '{$a} minutes';
$string['noautoextension'] = 'The session of an attempt without an end is only extended with the button "Extend session".';
$string['notexammode'] = 'The quiz is not in exam mode.';
$string['notsaved'] = 'Not saved: connection lost';
$string['offline'] = 'Connection lost. New answers are saved as soon as the connection is back.';
$string['pending'] = 'Connection is back. Your answers are being saved.';
$string['pluginname'] = 'Exam mode';
$string['privacy:metadata:log'] = 'Log of the session protection during quiz attempts in exam mode: shown session warnings and session extensions. No answers and no behaviour data.';
$string['privacy:metadata:log:attemptid'] = 'Quiz attempt during which the warning was shown or the session was extended.';
$string['privacy:metadata:log:kind'] = 'Kind of the entry: warning shown or session extended.';
$string['privacy:metadata:log:timecreated'] = 'Time of the entry.';
$string['privacy:metadata:log:userid'] = 'Person of the attempt.';
$string['privacy:metadata:quiz'] = 'Exam mode settings of a quiz.';
$string['privacy:metadata:quiz:cmid'] = 'Quiz of the settings.';
$string['privacy:metadata:quiz:timemodified'] = 'Time of the last change of the settings.';
$string['privacy:metadata:quiz:usermodified'] = 'Person who changed the settings last.';
$string['protectionended'] = 'The time of the attempt has ended. The session cannot be extended any more.';
$string['reconnected'] = 'Connection is back.';
$string['retentiondays'] = 'Retention of the session log (days)';
$string['retentiondays_desc'] = 'Entries of the session log (warnings and extensions) are deleted after this number of days. Default 365 days.';
$string['savedat'] = 'Saved at {$a}';
$string['seconds'] = '{$a} seconds';
$string['sessionactive'] = 'Your session is valid until {$a}.';
$string['sessionexpired'] = 'Your session has ended. Answers saved so far are kept in the attempt. Log in again to continue.';
$string['sessionextended'] = 'Session extended until {$a}.';
$string['sessionprotected'] = 'Your session is kept during the attempt until {$a}, also without changing the page.';
$string['sessionwarning'] = 'Your session ends in {$a} minutes. Choose "Extend session" to continue working.';
$string['sessionwarnonly'] = 'Before your session ends you get a warning and can extend the session.';
$string['statusautosave'] = 'Your answers are saved automatically every {$a} seconds after a change.';
$string['statusnoautosave'] = 'Your answers are saved when you change the page.';
$string['statussummary'] = 'Your answers saved so far are kept in the attempt.';
$string['task_cleanup'] = 'Clean up the session log of the exam mode';
