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
 * Course report "Course progress" (US-E10-002): completion rate, open submissions and last access per participant.
 *
 * @package    report_ltqprogress
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use report_ltqprogress\local\access;
use report_ltqprogress\local\collector;
use report_ltqprogress\local\messenger;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

$courseid = required_param('id', PARAM_INT);
$inactiveonly = optional_param('inactive', false, PARAM_BOOL);
$page = optional_param('page', 0, PARAM_INT);

$course = get_course($courseid);
$context = context_course::instance($course->id);
$params = ['id' => $course->id];
if ($inactiveonly) {
    $params['inactive'] = 1;
}
$url = new moodle_url('/report/ltqprogress/index.php', $params);
$PAGE->set_url($url);
$PAGE->set_pagelayout('report');

require_login($course);
access::require_view($context);

$title = get_string('pluginname', 'report_ltqprogress');
$PAGE->set_title($course->shortname . ': ' . $title);
$PAGE->set_heading($course->fullname);

// The core checks the group: with separate groups a person without access to all groups gets one of the own groups.
$groupid = (int) groups_get_course_group($course, true);
$all = collector::rows($course, $groupid, $inactiveonly);
$total = count($all);
$page = max(0, min($page, (int) floor(max(0, $total - 1) / collector::PERPAGE)));
$rows = array_slice($all, $page * collector::PERPAGE, collector::PERPAGE, true);

\report_ltqprogress\event\report_viewed::create(['context' => $context])->trigger();
\core\report_helper::save_selected_report($course->id, $url);

echo $OUTPUT->header();
\core\report_helper::print_report_selector($title);
echo $OUTPUT->render(new \report_ltqprogress\output\report(
    $course,
    $rows,
    $total,
    (bool) $inactiveonly,
    (new completion_info($course))->is_enabled() == COMPLETION_ENABLED,
    messenger::can_message($context),
    (string) groups_print_course_menu($course, $url, true),
    $total > collector::PERPAGE ? $OUTPUT->paging_bar($total, $page, collector::PERPAGE, $url) : ''
));
echo $OUTPUT->footer();
