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
 * Handling of one report of a barrier: details, status, answer and notification of the reporting person (US-E18-006).
 *
 * @package    local_ltqa11y
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqa11y\local\report;

$id = required_param('id', PARAM_INT);
$url = new moodle_url('/local/ltqa11y/manage.php', ['id' => $id]);
admin_externalpage_setup('local_ltqa11y_reports', '', null, $url);
$context = context_system::instance();
require_capability('local/ltqa11y:managereports', $context);

$item = report::get($id);
if (!$item) {
    throw new moodle_exception('reportnotfound', 'local_ltqa11y');
}
$listurl = new moodle_url('/local/ltqa11y/reports.php');
$canreply = !empty($item->contactemail) || !empty($item->userid);
$form = new \local_ltqa11y\form\manage_form($url, ['canreply' => $canreply]);
$form->set_data(['id' => $item->id, 'status' => $item->status, 'resolution' => (string) $item->resolution]);

if ($form->is_cancelled()) {
    redirect($listurl);
} else if ($data = $form->get_data()) {
    report::update(
        (int) $item->id,
        $data->status,
        (string) $data->resolution,
        $canreply && !empty($data->notify),
        (int) $USER->id
    );
    redirect(
        $listurl,
        get_string('reportupdated', 'local_ltqa11y', $item->reference),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$PAGE->navbar->add($item->reference);
$format = get_string('strftimedatetime', 'langconfig');
$rows = [
    [get_string('reference', 'local_ltqa11y'), s($item->reference)],
    [get_string('received', 'local_ltqa11y'), userdate((int) $item->timecreated, $format)],
];
$pageurl = report::clean_page_url((string) $item->url);
$rows[] = [get_string('reportpage', 'local_ltqa11y'), $pageurl !== ''
    ? html_writer::link($pageurl, s($pageurl), ['class' => 'local-ltqa11y-break'])
    : get_string('pageunknown', 'local_ltqa11y')];
if (!empty($item->pagetype)) {
    $rows[] = [get_string('pagetype', 'local_ltqa11y'), s($item->pagetype)];
}
$rows[] = [get_string('reportdescription', 'local_ltqa11y'), nl2br(s(report::description_text($item)), false)];
if (!empty($item->userid)) {
    $reporter = core_user::get_user((int) $item->userid);
    $rows[] = [get_string('reportaccount', 'local_ltqa11y'), $reporter
        ? html_writer::link(new moodle_url('/user/profile.php', ['id' => $reporter->id]), s(fullname($reporter)))
        : get_string('anonymous', 'local_ltqa11y')];
} else {
    $rows[] = [get_string('reportaccount', 'local_ltqa11y'), get_string('anonymous', 'local_ltqa11y')];
}
if (!empty($item->contactname)) {
    $rows[] = [get_string('reportcontactname', 'local_ltqa11y'), s($item->contactname)];
}
if (!empty($item->contactemail)) {
    $rows[] = [get_string('reportcontactemail', 'local_ltqa11y'), html_writer::link(
        'mailto:' . $item->contactemail,
        s($item->contactemail)
    )];
}
if ($item->timeresolved) {
    $rows[] = [get_string('completed', 'local_ltqa11y'), userdate((int) $item->timeresolved, $format)];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('reportheading', 'local_ltqa11y', s($item->reference)));
$html = '';
foreach ($rows as [$label, $value]) {
    $html .= html_writer::tag('dt', $label) . html_writer::tag('dd', $value);
}
echo html_writer::tag('dl', $html, ['class' => 'local-ltqa11y-details']);
echo $OUTPUT->heading(get_string('handling', 'local_ltqa11y'), 3);
$form->display();
echo $OUTPUT->footer();
