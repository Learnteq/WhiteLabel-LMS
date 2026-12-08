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
 * Individual change of the deadline of one assignment with a reason (US-E11-002 AK3).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqcompliance\form\extend_form;
use local_ltqcompliance\local\assignment;
use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\rule;

$id = required_param('id', PARAM_INT);

$url = new moodle_url('/local/ltqcompliance/extend.php', ['id' => $id]);
admin_externalpage_setup('local_ltqcompliance_assignments', '', null, $url);
$context = context_system::instance();
require_capability('local/ltqcompliance:manageassignments', $context);
$PAGE->add_body_class('local-ltqcompliance-page');
$returnurl = new moodle_url('/local/ltqcompliance/assignments.php');

if (!compat::feature_enabled()) {
    redirect($returnurl);
}
$asg = assignment::get($id);
if (!$asg || !in_array($asg->status, assignment::OPEN, true)) {
    redirect($returnurl, get_string('error:notopen', 'local_ltqcompliance'), null, \core\output\notification::NOTIFY_ERROR);
}
$user = core_user::get_user((int) $asg->userid, '*', MUST_EXIST);
$rule = rule::get((int) $asg->ruleid);

$form = new extend_form($url);
$form->set_data(['id' => $id, 'timedue' => (int) $asg->timedue ?: time()]);
if ($form->is_cancelled()) {
    redirect($returnurl);
} else if ($data = $form->get_data()) {
    assignment::extend($asg, (int) $data->timedue, (string) $data->reason, (int) $USER->id);
    redirect(
        $returnurl,
        get_string('deadlinechanged', 'local_ltqcompliance'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$title = get_string('extendtitle', 'local_ltqcompliance', (object) [
    'name' => fullname($user),
    'training' => $rule ? format_string($rule->name, true, ['context' => $context]) : '',
]);
$PAGE->set_title($title);
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag('p', get_string(
    'currentdeadline',
    'local_ltqcompliance',
    \local_ltqcompliance\local\report::date((int) $asg->timedue)
));
$form->display();
echo $OUTPUT->footer();
