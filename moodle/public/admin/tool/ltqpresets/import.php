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
 * Import a preset file.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use core\output\notification;
use tool_ltqpresets\form\import_form;
use tool_ltqpresets\local\repository;

$url = new moodle_url('/admin/tool/ltqpresets/import.php');
admin_externalpage_setup('tool_ltqpresets', '', null, $url);
$index = new moodle_url('/admin/tool/ltqpresets/index.php');

$title = get_string('import', 'tool_ltqpresets');
$PAGE->set_title($title);
$PAGE->set_heading(get_string('pluginname', 'tool_ltqpresets'));
$PAGE->navbar->add($title);

$form = new import_form($url);
if ($form->is_cancelled()) {
    redirect($index);
}
if ($form->get_data()) {
    try {
        $imported = repository::import((string) $form->get_json(), (int) $USER->id, $form->get_signature());
    } catch (moodle_exception $e) {
        redirect($url, s($e->getMessage()), null, notification::NOTIFY_ERROR);
    }
    $preset = $imported['preset'];
    $message = get_string($imported['replaced'] ? 'import_replaced' : 'import_done', 'tool_ltqpresets', s($preset->get_name()));
    if ($imported['warnings']) {
        $message .= ' ' . get_string('import_warnings', 'tool_ltqpresets', count($imported['warnings']));
    }
    redirect(
        new moodle_url('/admin/tool/ltqpresets/preview.php', ['id' => $preset->get_id(), 'focus' => 1]),
        $message,
        null,
        notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag('p', get_string('nosecrets', 'tool_ltqpresets'));
$form->display();
echo $OUTPUT->footer();
