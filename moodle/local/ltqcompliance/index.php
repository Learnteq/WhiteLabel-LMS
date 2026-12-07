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
 * List of the rules of mandatory trainings (US-E11-001).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\rule;

$delete = optional_param('delete', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$url = new moodle_url('/local/ltqcompliance/index.php');
admin_externalpage_setup('local_ltqcompliance_rules', '', null, $url);
$context = context_system::instance();
require_capability('local/ltqcompliance:managerules', $context);
$PAGE->add_body_class('local-ltqcompliance-page');

if (!compat::feature_enabled()) {
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('rules', 'local_ltqcompliance'));
    echo $OUTPUT->notification(get_string('featureoffnotice', 'local_ltqcompliance'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    exit;
}

if ($delete) {
    $rule = rule::get($delete);
    if (!$rule) {
        throw new moodle_exception('invalidrecord', 'error');
    }
    if ($confirm && confirm_sesskey()) {
        rule::delete($delete);
        redirect($url, get_string('ruledeleted', 'local_ltqcompliance'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('rules', 'local_ltqcompliance'));
    echo $OUTPUT->confirm(
        get_string('deleteruleconfirm', 'local_ltqcompliance', format_string($rule->name, true, ['context' => $context])),
        new moodle_url($url, ['delete' => $delete, 'confirm' => 1, 'sesskey' => sesskey()]),
        $url
    );
    echo $OUTPUT->footer();
    exit;
}

$rules = rule::get_all();
$counts = [];
if ($rules) {
    [$in, $params] = $DB->get_in_or_equal(array_keys($rules), SQL_PARAMS_NAMED);
    $counts = $DB->get_records_sql_menu(
        "SELECT ruleid, COUNT(1) FROM {local_ltqcompliance_asg} WHERE ruleid {$in} GROUP BY ruleid",
        $params
    );
}
$courses = $rules ? $DB->get_records_list('course', 'id', array_column($rules, 'courseid'), '', 'id, fullname') : [];
$items = [];
foreach ($rules as $rule) {
    $count = (int) ($counts[$rule->id] ?? 0);
    $course = $courses[$rule->courseid] ?? null;
    $items[] = [
        'name' => format_string($rule->name, true, ['context' => $context]),
        'editurl' => (new moodle_url('/local/ltqcompliance/edit.php', ['id' => $rule->id]))->out(false),
        'idnumber' => $rule->idnumber,
        'course' => $course ? format_string($course->fullname, true, ['context' => $context]) : '',
        'enabled' => (bool) $rule->enabled,
        'assignments' => $count,
        'candelete' => $count === 0,
        'deleteurl' => (new moodle_url($url, ['delete' => $rule->id]))->out(false),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('rules', 'local_ltqcompliance'));
echo $OUTPUT->render_from_template('local_ltqcompliance/rules', [
    'addurl' => (new moodle_url('/local/ltqcompliance/edit.php'))->out(false),
    'hasrules' => !empty($items),
    'rules' => $items,
]);
echo $OUTPUT->footer();
