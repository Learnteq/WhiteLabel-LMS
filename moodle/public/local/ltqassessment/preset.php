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
 * Create or edit an assessment preset of the instance.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqassessment\form\preset_form;
use local_ltqassessment\local\presets\repository;

$id = optional_param('id', 0, PARAM_INT);

admin_externalpage_setup('local_ltqassessment_presets', '', ['id' => $id], new moodle_url('/local/ltqassessment/preset.php'));
$context = context_system::instance();
require_capability('local/ltqassessment:managepresets', $context);
$listurl = new moodle_url('/local/ltqassessment/presets.php');

$preset = $id ? repository::get($id) : null;
if ($id && !$preset) {
    throw new moodle_exception('error_presetnotfound', 'local_ltqassessment', $listurl);
}
$title = $preset ? get_string('presetedit', 'local_ltqassessment', format_string($preset->name))
    : get_string('presetadd', 'local_ltqassessment');
$PAGE->set_title($title);
$PAGE->navbar->add($title);

$form = new preset_form(new moodle_url('/local/ltqassessment/preset.php', ['id' => $id]));
if ($form->is_cancelled()) {
    redirect($listurl);
}
if (!$form->is_submitted()) {
    $form->set_data($preset ? preset_form::from_preset($preset)
        : ['modname' => 'assign'] + repository::default_settings('assign') + repository::default_settings('quiz'));
}
if ($data = $form->get_data()) {
    $saved = repository::save(preset_form::to_preset($data));
    redirect(
        $listurl,
        get_string('presetsaved', 'local_ltqassessment', format_string($saved->name)),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
$form->display();
echo $OUTPUT->footer();
