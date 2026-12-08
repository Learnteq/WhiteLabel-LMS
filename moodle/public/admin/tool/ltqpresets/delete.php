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
 * Delete an imported preset.
 *
 * @package    tool_ltqpresets
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use core\output\notification;
use core\output\single_button;
use tool_ltqpresets\local\repository;

$id = required_param('id', PARAM_ALPHANUMEXT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$url = new moodle_url('/admin/tool/ltqpresets/delete.php', ['id' => $id]);
admin_externalpage_setup('tool_ltqpresets', '', null, $url);
$index = new moodle_url('/admin/tool/ltqpresets/index.php');

$record = repository::get_import_record($id);
if (!$record) {
    throw new moodle_exception('error_presetnotfound', 'tool_ltqpresets', $index, s($id));
}
if ($confirm) {
    require_sesskey();
    repository::delete($id);
    redirect($index, get_string('delete_done', 'tool_ltqpresets', s($record->name)), null, notification::NOTIFY_SUCCESS);
}

$title = get_string('delete_title', 'tool_ltqpresets', s($record->name));
$PAGE->set_title(get_string('delete_title', 'tool_ltqpresets', $record->name));
$PAGE->set_heading(get_string('pluginname', 'tool_ltqpresets'));
$PAGE->navbar->add($title);

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
$continue = new single_button(
    new moodle_url($url, ['confirm' => 1, 'sesskey' => sesskey()]),
    get_string('delete'),
    'post',
    single_button::BUTTON_DANGER
);
echo $OUTPUT->confirm(
    get_string('delete_confirm', 'tool_ltqpresets', s($record->name)),
    $continue,
    $index,
    ['confirmtitle' => $title, 'headinglevel' => 3]
);
echo $OUTPUT->footer();
