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
 * Assessment presets of the instance: list and deletion.
 *
 * @package    local_ltqassessment
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ltqassessment\local\presets\repository;

$delete = optional_param('delete', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

admin_externalpage_setup('local_ltqassessment_presets');
$context = context_system::instance();
require_capability('local/ltqassessment:managepresets', $context);
$baseurl = new moodle_url('/local/ltqassessment/presets.php');

if ($delete) {
    $preset = repository::get($delete);
    if (!$preset) {
        redirect($baseurl);
    }
    if ($confirm && confirm_sesskey()) {
        repository::delete((int) $preset->id);
        redirect(
            $baseurl,
            get_string('presetdeleted', 'local_ltqassessment', format_string($preset->name)),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('presetdelete', 'local_ltqassessment'));
    echo $OUTPUT->confirm(
        get_string('presetdeleteconfirm', 'local_ltqassessment', format_string($preset->name)),
        new moodle_url($baseurl, ['delete' => $preset->id, 'confirm' => 1, 'sesskey' => sesskey()]),
        $baseurl
    );
    echo $OUTPUT->footer();
    die();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('presets', 'local_ltqassessment'));
echo html_writer::tag('p', s(get_string('presets_desc', 'local_ltqassessment')));
echo html_writer::div($OUTPUT->single_button(
    new moodle_url('/local/ltqassessment/preset.php'),
    get_string('presetadd', 'local_ltqassessment'),
    'get',
    ['type' => \core\output\single_button::BUTTON_PRIMARY]
), 'mb-3');

$presets = repository::get_all();
if (!$presets) {
    echo $OUTPUT->notification(get_string('nopresets', 'local_ltqassessment'), 'info', false);
    echo $OUTPUT->footer();
    die();
}
$table = new html_table();
$table->caption = get_string('presets', 'local_ltqassessment');
$table->captionhide = true;
$table->head = [
    get_string('presetname', 'local_ltqassessment'),
    get_string('presetmodname', 'local_ltqassessment'),
    get_string('presetdescription', 'local_ltqassessment'),
    get_string('actions'),
];
$table->attributes['class'] = 'generaltable local-ltqassessment-presets';
foreach ($presets as $preset) {
    $name = format_string($preset->name, true, ['context' => $context]);
    // The visible word starts the accessible name, the name of the preset follows for screen readers.
    $hidden = html_writer::span(' ' . $name, 'visually-hidden');
    $actions = html_writer::link(
        new moodle_url('/local/ltqassessment/preset.php', ['id' => $preset->id]),
        get_string('edit') . $hidden
    )
        . ' ' . html_writer::link(
            new moodle_url($baseurl, ['delete' => $preset->id]),
            get_string('delete') . $hidden,
            ['class' => 'ms-2']
        );
    $cells = [$name, get_string('modulename', 'mod_' . $preset->modname), s($preset->description), $actions];
    $row = new html_table_row();
    foreach ($cells as $index => $content) {
        $cell = new html_table_cell($content);
        $cell->attributes['data-label'] = $table->head[$index];
        $row->cells[] = $cell;
    }
    $table->data[] = $row;
}
echo html_writer::table($table);
echo $OUTPUT->footer();
