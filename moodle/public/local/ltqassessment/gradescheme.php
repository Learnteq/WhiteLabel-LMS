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
 * Grade scheme assistant of a course (US-E06-015): four steps, preview and undo of the last change.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ltqassessment\local\access;
use local_ltqassessment\local\gradescheme\applier;
use local_ltqassessment\local\gradescheme\gradebook;
use local_ltqassessment\local\gradescheme\preview;
use local_ltqassessment\local\gradescheme\snapshot;
use local_ltqassessment\local\gradescheme\wizard;

$courseid = required_param('id', PARAM_INT);
$step = optional_param('step', 1, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
access::require_manage_gradescheme($context);

$step = max(1, min(count(wizard::STEPS), $step));
$baseurl = new moodle_url('/local/ltqassessment/gradescheme.php', ['id' => $course->id]);
$PAGE->set_url(new moodle_url($baseurl, ['step' => $step]));
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));
$PAGE->add_body_class('local-ltqassessment-gradeschemepage');
$PAGE->navbar->add(get_string('gradescheme', 'local_ltqassessment'), $baseurl);
$setupurl = new moodle_url('/grade/edit/tree/index.php', ['id' => $course->id]);

if ($action === 'revert') {
    $snapshot = snapshot::get($course->id);
    if (!$snapshot) {
        redirect($baseurl);
    }
    // Grade letters only with the capability of the core for grade letters; without it they stay as they are.
    $canletters = has_capability('moodle/grade:manageletters', $context);
    if ($confirm && confirm_sesskey()) {
        applier::revert($course->id, $canletters);
        wizard::reset($course->id);
        redirect($baseurl, get_string('reverted', 'local_ltqassessment'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    $message = get_string('revertconfirm', 'local_ltqassessment', userdate($snapshot['time']));
    if (!$canletters && applier::letters_differ($course->id, $snapshot)) {
        $message .= ' ' . get_string('revertnoletters', 'local_ltqassessment');
    }
    $PAGE->set_title(get_string('revert', 'local_ltqassessment'));
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('revert', 'local_ltqassessment'));
    echo $OUTPUT->confirm(
        $message,
        new moodle_url($baseurl, ['action' => 'revert', 'confirm' => 1, 'sesskey' => sesskey()]),
        $baseurl
    );
    echo $OUTPUT->footer();
    die();
}

if ($action === 'restart') {
    require_sesskey();
    wizard::reset($course->id);
    redirect($baseurl);
}

$gradebook = new gradebook($course->id);
$items = $gradebook->get_items();
$scheme = wizard::get($course->id, $gradebook);
$stepname = wizard::STEPS[$step - 1];
$customdata = [
    'scheme' => $scheme,
    'items' => $items,
    'canletters' => has_capability('moodle/grade:manageletters', $context),
];
if ($stepname === 'preview') {
    $customdata['previewhtml'] = $OUTPUT->render_from_template(
        'local_ltqassessment/preview',
        preview::build($gradebook, $scheme, $context)
    );
}
$formclass = '\\local_ltqassessment\\form\\step_' . $stepname . '_form';
$form = new $formclass(new moodle_url($baseurl, ['step' => $step]), $customdata, 'post', '', [
    'class' => 'local-ltqassessment-stepform',
    'aria-labelledby' => 'local-ltqassessment-stepheading',
]);

$errors = [];
if ($form->is_cancelled()) {
    wizard::reset($course->id);
    redirect(new moodle_url('/course/view.php', ['id' => $course->id]));
}
if ($form->is_back()) {
    redirect(new moodle_url($baseurl, ['step' => $step - 1]));
}
if ($data = $form->get_data()) {
    $scheme = $form->update_scheme($scheme, $data);
    wizard::set($course->id, $scheme);
    if ($stepname !== 'preview') {
        redirect(new moodle_url($baseurl, ['step' => $step + 1]));
    }
    $errors = applier::apply($course->id, $scheme);
    if (!$errors) {
        wizard::reset($course->id);
        redirect($baseurl, get_string('applied', 'local_ltqassessment'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$steplabel = get_string('stepxofy', 'local_ltqassessment', (object) [
    'step' => $step,
    'total' => count(wizard::STEPS),
    'name' => get_string('step_' . $stepname, 'local_ltqassessment'),
]);
$PAGE->set_title($steplabel . moodle_page::TITLE_SEPARATOR . get_string('gradescheme', 'local_ltqassessment'));

$steps = [];
foreach (wizard::STEPS as $index => $name) {
    $steps[] = [
        'number' => $index + 1,
        'label' => get_string('step_' . $name, 'local_ltqassessment'),
        'done' => $index + 1 < $step,
        'current' => $index + 1 === $step,
    ];
}
$snapshot = snapshot::get($course->id);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('gradescheme', 'local_ltqassessment'));
echo html_writer::start_div('local-ltqassessment', ['id' => 'local-ltqassessment-gradescheme', 'role' => 'region',
    'aria-label' => get_string('gradescheme', 'local_ltqassessment')]);
echo html_writer::tag('p', s(get_string('gradescheme_intro', 'local_ltqassessment')), ['class' => 'local-ltqassessment-intro']);
if ($snapshot) {
    echo html_writer::start_div('local-ltqassessment-undo');
    echo html_writer::tag('p', s(get_string('revert_desc', 'local_ltqassessment', userdate($snapshot['time']))));
    echo $OUTPUT->single_button(
        new moodle_url($baseurl, ['action' => 'revert']),
        get_string('revert', 'local_ltqassessment'),
        'get'
    );
    echo html_writer::end_div();
}
echo $OUTPUT->render_from_template('local_ltqassessment/stepper', ['steps' => $steps]);
echo $OUTPUT->heading($steplabel, 3, 'local-ltqassessment-stepheading', 'local-ltqassessment-stepheading');
foreach ($errors as $message) {
    echo $OUTPUT->notification(s($message), \core\output\notification::NOTIFY_ERROR, false);
}
$form->display();
echo html_writer::tag(
    'p',
    html_writer::link($setupurl, get_string('gradebooksetup', 'grades')),
    ['class' => 'local-ltqassessment-setuplink']
);
echo html_writer::end_div();
echo $OUTPUT->footer();
