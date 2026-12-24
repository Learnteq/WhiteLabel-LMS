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
 * Setup wizard for the first configuration of an instance (US-E14-001).
 *
 * @package    local_ltqconsole
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqconsole\form\setup_form;
use local_ltqconsole\local\setup;

$url = new moodle_url('/local/ltqconsole/setup.php');
// Requires login and moodle/site:config; the form checks the sesskey.
admin_externalpage_setup('local_ltqconsole_setup', '', null, $url);
setup::opened();

$index = setup::step_to_show(optional_param('step', -1, PARAM_INT));
$stepurl = new moodle_url($url, ['step' => $index]);
$form = new setup_form($stepurl, ['step' => $index]);
$form->set_data(setup::values(setup::STEPS[$index]));

if ($form->is_cancelled()) {
    redirect(new moodle_url('/admin/search.php'));
}
if ($data = $form->get_data()) {
    try {
        setup::save($index, $data);
    } catch (moodle_exception $e) {
        redirect($stepurl, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }
    if ($index === count(setup::STEPS) - 1) {
        redirect(
            new moodle_url('/admin/search.php'),
            get_string('setupdone', 'local_ltqconsole'),
            null,
            \core\output\notification::NOTIFY_SUCCESS,
        );
    }
    redirect(new moodle_url($url, ['step' => $index + 1 < setup::current_step() ? $index + 1 : -1]));
}

// Progress and current step are part of the title and the heading, so screen readers announce them (AK4).
$title = get_string('setupprogress', 'local_ltqconsole', (object) [
    'step' => $index + 1,
    'total' => count(setup::STEPS),
    'name' => get_string('setupstep:' . setup::STEPS[$index], 'local_ltqconsole'),
]);
$PAGE->set_title($title);

$items = [];
foreach (setup::STEPS as $i => $step) {
    $name = get_string('setupstep:' . $step, 'local_ltqconsole');
    if ($i === $index) {
        $items[] = html_writer::tag('li', html_writer::tag('strong', $name), ['aria-current' => 'step']);
    } else if ($i <= setup::current_step()) {
        $items[] = html_writer::tag('li', html_writer::link(new moodle_url($url, ['step' => $i]), $name));
    } else {
        $items[] = html_writer::tag('li', $name, ['class' => 'text-muted']);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag('nav', html_writer::tag('ol', implode('', $items)), [
    'aria-label' => get_string('setupsteps', 'local_ltqconsole'),
]);
$form->display();
echo $OUTPUT->footer();
