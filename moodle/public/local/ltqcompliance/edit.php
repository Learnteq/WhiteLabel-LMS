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
 * Create or change a rule with preview of the matching persons (US-E11-001 to US-E11-005).
 *
 * @package    local_ltqcompliance
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqcompliance\form\rule_form;
use local_ltqcompliance\local\compat;
use local_ltqcompliance\local\evaluator;
use local_ltqcompliance\local\rule;

$id = optional_param('id', 0, PARAM_INT);

$url = new moodle_url('/local/ltqcompliance/edit.php', $id ? ['id' => $id] : []);
admin_externalpage_setup('local_ltqcompliance_rules', '', null, $url);
$context = context_system::instance();
require_capability('local/ltqcompliance:managerules', $context);
$PAGE->add_body_class('local-ltqcompliance-page');
$returnurl = new moodle_url('/local/ltqcompliance/index.php');
$title = get_string($id ? 'editrulepage' : 'addrule', 'local_ltqcompliance');
$PAGE->set_title($title);

if (!compat::feature_enabled()) {
    echo $OUTPUT->header();
    echo $OUTPUT->heading($title);
    echo $OUTPUT->notification(get_string('featureoffnotice', 'local_ltqcompliance'), \core\output\notification::NOTIFY_INFO);
    echo $OUTPUT->footer();
    exit;
}

$existing = null;
if ($id) {
    $existing = rule::get($id);
    if (!$existing) {
        throw new moodle_exception('invalidrecord', 'error');
    }
}
$courselocked = $existing && rule::count_assignments((int) $existing->id) > 0;
$form = new rule_form($url, ['conditions' => $existing ? count($existing->conditions) : 0, 'courselocked' => $courselocked]);
if ($existing) {
    $form->set_rule(rule::export($existing));
}

$preview = null;
if ($form->is_cancelled()) {
    redirect($returnurl);
} else if ($form->no_submit_button_pressed()) {
    $submitted = $form->get_submitted_data();
    if ($submitted && optional_param('previewbutton', '', PARAM_RAW) !== '') {
        $data = rule_form::to_rule($submitted);
        $valid = (bool) $data->conditions;
        foreach ($data->conditions as $cond) {
            if (rule::validate_condition($cond) !== null) {
                $valid = false;
            }
        }
        $preview = $valid ? evaluator::count($data) : -1;
    }
} else if ($data = $form->get_data()) {
    $data->id = $id;
    if ($courselocked) {
        $data->courseid = (int) $existing->courseid;
    }
    $saved = rule::save(rule_form::to_rule($data), (int) $USER->id);
    redirect($returnurl, get_string(
        'rulesaved',
        'local_ltqcompliance',
        format_string($saved->name, true, ['context' => $context])
    ), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
if ($preview !== null) {
    $message = $preview < 0 ? get_string('previewinvalid', 'local_ltqcompliance')
        : get_string('previewcount', 'local_ltqcompliance', $preview);
    echo html_writer::div($OUTPUT->notification($message, $preview < 0 ? \core\output\notification::NOTIFY_WARNING
        : \core\output\notification::NOTIFY_INFO, false), 'local-ltqcompliance-preview', ['role' => 'status']);
}
$form->display();
echo $OUTPUT->footer();
