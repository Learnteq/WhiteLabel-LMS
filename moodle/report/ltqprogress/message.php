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
 * One message to several participants of the course report with the messaging of the core (US-E10-002 AK2).
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use report_ltqprogress\local\access;
use report_ltqprogress\local\messenger;

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);
$inactiveonly = optional_param('inactive', false, PARAM_BOOL);
$selected = optional_param_array('userids', null, PARAM_INT);
$recipientids = $selected ?? array_filter(explode(',', optional_param('recipients', '', PARAM_SEQUENCE)));

$course = get_course($courseid);
$context = context_course::instance($course->id);
$PAGE->set_url(new moodle_url('/report/ltqprogress/message.php', ['id' => $course->id]));
$PAGE->set_pagelayout('report');

require_login($course);
access::require_view($context);
if (empty($CFG->messaging)) {
    throw new moodle_exception('disabled', 'message');
}
require_capability('moodle/site:sendmessage', context_system::instance());
require_capability('moodle/course:bulkmessaging', $context);

$returnparams = ['id' => $course->id];
if ($inactiveonly) {
    $returnparams['inactive'] = 1;
}
$returnurl = new moodle_url('/report/ltqprogress/index.php', $returnparams);

// Only participants the person sees in the report can be recipients.
$recipients = messenger::recipients($course, $recipientids);
if (!$recipients) {
    redirect($returnurl, get_string('norecipients', 'report_ltqprogress'), null, \core\output\notification::NOTIFY_WARNING);
}
$viewfullnames = has_capability('moodle/site:viewfullnames', $context);
$names = array_map(static fn($user) => fullname($user, $viewfullnames), $recipients);

$form = new \report_ltqprogress\form\message_form($PAGE->url, ['names' => $names]);
$form->set_data([
    'id' => $course->id,
    'recipients' => implode(',', array_keys($recipients)),
    'inactive' => (int) $inactiveonly,
]);
if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $result = messenger::send($course, array_keys($recipients), trim($data->message));
    $message = get_string('messagesent', 'report_ltqprogress', $result['sent']);
    $type = \core\output\notification::NOTIFY_SUCCESS;
    if ($result['refused']) {
        $message .= ' ' . get_string('messagerefused', 'report_ltqprogress', implode(', ', array_map('s', $result['refused'])));
        $type = \core\output\notification::NOTIFY_WARNING;
    }
    redirect($returnurl, $message, null, $type);
}

$title = get_string('messagetitle', 'report_ltqprogress');
$PAGE->set_title($course->shortname . ': ' . $title);
$PAGE->set_heading($course->fullname);
$PAGE->navbar->add(get_string('pluginname', 'report_ltqprogress'), $returnurl);
$PAGE->navbar->add($title);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
$form->display();
echo $OUTPUT->footer();
