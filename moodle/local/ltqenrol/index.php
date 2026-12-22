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
 * Enrolment assistant of a course (US-E16-005): self enrolment with a key, guest access, cohort sync and course meta
 * link on one page.
 *
 * @package    local_ltqenrol
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_ltqenrol\local\access;
use local_ltqenrol\local\assistant;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/enrollib.php');

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
$context = context_course::instance($course->id);
$url = new moodle_url('/local/ltqenrol/index.php', ['id' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_pagelayout('admin');

require_login($course);
access::require_manage($context);

$title = get_string('pluginname', 'local_ltqenrol');
$PAGE->set_title($course->shortname . ': ' . $title);
$PAGE->set_heading($course->fullname);

$current = assistant::current($course);
$form = new \local_ltqenrol\form\assistant_form($url, ['course' => $course, 'selfrole' => $current['selfrole'] ?? 0]);
$form->set_data($current);
if ($form->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $course->id]));
}
if ($data = $form->get_data()) {
    $changes = assistant::apply($course, $data);
    if ($changes) {
        $lines = array_map(static fn($change) => get_string('change' . $change, 'local_ltqenrol'), $changes);
        redirect($url, implode(' ', $lines), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    redirect($url, get_string('nochanges', 'local_ltqenrol'), null, \core\output\notification::NOTIFY_INFO);
}

// Enrolment methods of the course as the core shows them, so that the page and the core can be compared at a glance.
$instances = [];
foreach (enrol_get_instances($course->id, false) as $instance) {
    if (!in_array($instance->enrol, assistant::METHODS, true) || !($plugin = enrol_get_plugin($instance->enrol))) {
        continue;
    }
    $instances[] = [
        'name' => $plugin->get_instance_name($instance),
        'enabled' => $instance->status == ENROL_INSTANCE_ENABLED,
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ltqenrol/overview', [
    'instances' => $instances,
    'hasinstances' => (bool) $instances,
    'hasmethods' => (bool) assistant::methods($course),
    'coreurl' => (new moodle_url('/enrol/instances.php', ['id' => $course->id]))->out(false),
]);
$form->display();
echo $OUTPUT->footer();
