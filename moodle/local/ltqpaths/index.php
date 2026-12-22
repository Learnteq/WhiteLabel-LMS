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
 * Learning path assistant of a course (US-E07-004): preview of the path and one button to set it.
 *
 * @package    local_ltqpaths
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_ltqpaths\local\access;
use local_ltqpaths\local\sequencer;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
$context = context_course::instance($course->id);
$url = new moodle_url('/local/ltqpaths/index.php', ['id' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');

require_login($course);
access::require_manage($context);

$title = get_string('pluginname', 'local_ltqpaths');
$PAGE->set_title($course->shortname . ': ' . $title);
$PAGE->set_heading($course->fullname);

$problems = sequencer::problems($course);
$plan = sequencer::plan($course, false);
$kept = count(array_filter($plan, static fn(array $entry): bool => $entry['action'] === sequencer::ACTION_KEEP));

$form = new \local_ltqpaths\form\path_form($url, ['restricted' => $kept]);
$form->set_data(['id' => $course->id]);
if ($form->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $course->id]));
}
if (!$problems && ($data = $form->get_data())) {
    $result = sequencer::apply($course, !empty($data->overwrite));
    redirect($url, get_string('applied', 'local_ltqpaths', $result), null, \core\output\notification::NOTIFY_SUCCESS);
}

$modinfo = get_fast_modinfo($course->id);
$names = array_column($plan, 'name', 'cmid');
$rows = [];
foreach ($plan as $index => $entry) {
    $current = '';
    if ($entry['restricted']) {
        $info = new \core_availability\info_module($modinfo->get_cm($entry['cmid']));
        $full = $info->get_full_information($modinfo);
        $current = $full ? \core_availability\info::format_info($full, $course) : '';
    }
    $first = $entry['prerequisite'] === null && $entry['action'] === sequencer::ACTION_REPLACE;
    $rows[] = [
        'position' => $index + 1,
        'name' => format_string($entry['name'], true, ['context' => $context]),
        'type' => get_string('modulename', $entry['modname']),
        'tracked' => $entry['tracked'],
        'restricted' => $entry['restricted'],
        'current' => $current,
        'planned' => get_string(
            'action_' . $entry['action'] . ($first ? 'first' : ''),
            'local_ltqpaths',
            $entry['prerequisite'] === null ? '' : format_string($names[$entry['prerequisite']], true, ['context' => $context])
        ),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ltqpaths/preview', [
    'rows' => $rows,
    'hasrows' => (bool) $rows,
    'problems' => array_map(static fn(string $problem): string => get_string('problem_' . $problem, 'local_ltqpaths'), $problems),
    'hasproblems' => (bool) $problems,
    'haskept' => $kept > 0,
]);
if (!$problems) {
    $form->display();
}
echo $OUTPUT->footer();
