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
 * English strings of report_ltqprogress.
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['colcompletion'] = 'Completion';
$string['collastaccess'] = 'Last access to the course';
$string['colname'] = 'Participant';
$string['colopen'] = 'Open submissions';
$string['completiondisabled'] = 'Completion tracking is off in this course. The report shows open submissions and the last access only.';
$string['eventreportviewed'] = 'Course progress report viewed';
$string['feature_progress'] = 'Course progress report';
$string['feature_progress_desc'] = 'Report in every course for teachers: completion rate, open submissions and last access per participant, with a filter for inactive participants and a message to several participants.';
$string['filterall'] = 'All participants';
$string['filterinactive'] = 'Inactive participants';
$string['filterlabel'] = 'Filter of the participants';
$string['groupnotvisible'] = 'This group does not belong to the course or you may not see it.';
$string['inactive'] = 'inactive';
$string['inactivecount'] = 'Participants without access to the course for more than {$a->days} days: {$a->count}';
$string['intro'] = 'Completion rate, open submissions and last access to the course for every participant. A participant counts as inactive without access to the course for more than {$a} days.';
$string['ltqprogress:view'] = 'View the course progress report';
$string['message'] = 'Message';
$string['messagerefused'] = 'Not sent, because the recipients do not accept messages from you: {$a}';
$string['messageselected'] = 'Message selected participants';
$string['messagesent'] = 'Messages sent: {$a}';
$string['messagetitle'] = 'Message to participants';
$string['never'] = 'Never';
$string['norecipients'] = 'Select at least one participant.';
$string['nottracked'] = 'No activities with completion tracking';
$string['participantcount'] = 'Participants: {$a}';
$string['percentof'] = '{$a->percent} % ({$a->completed} of {$a->total} activities)';
$string['pluginname'] = 'Course progress';
$string['privacy:metadata'] = 'The course progress report stores no personal data. It reads enrolments, activity completion, submissions and the last access of the core. Messages are sent and stored by the messaging of the core.';
$string['recipients'] = 'Recipients';
$string['selectparticipant'] = 'Select {$a}';
$string['sendmessage'] = 'Send message';
$string['tablecaption'] = 'Participants with completion rate, number of open submissions and last access to the course';
